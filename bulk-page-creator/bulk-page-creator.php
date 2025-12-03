<?php
/*
Plugin Name: Bulk Content Creator
Plugin URI: https://infinus.ca
Description: Allows you to create new content in batches, instead of individually
Version: 2.0
Author: Infinus Technology
Author URI: https://infinus.ca

Based on Bulk Page Creator, by Davan Lev of Solid Code, https://solid-code.co.uk
Last updated May of 2022, this serves as a continuation of that plugin.

This program is free software; you can redistribute it and/or modify
it under the terms of the GNU General Public License, version 2, as 
published by the Free Software Foundation.

This program is distributed in the hope that it will be useful,
but WITHOUT ANY WARRANTY; without even the implied warranty of
MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
GNU General Public License for more details.

You should have received a copy of the GNU General Public License
along with this program; if not, write to the Free Software
Foundation, Inc., 51 Franklin St, Fifth Floor, Boston, MA  02110-1301  USA
*/

if ( ! defined( 'ABSPATH' ) ) {
    exit('no access'); // disable direct access
}

if (!class_exists("sc_bulk_page_creator")) {
	class sc_bulk_page_creator{
		//Empty class
	}
	
	//initialize the class to a variable
	$sc_bpc_var = new sc_bulk_page_creator();
	
	//Actions and Filters	
	if (isset($sc_bpc_var)) {
		//Add Actions
		add_action('admin_menu', 'sc_bpc_page');
		if(isset($_GET['page']) && $_GET['page']=='sc_bpc_page'){
			add_action('admin_print_scripts', 'sc_bpc_scripts');
			add_action('admin_print_styles', 'sc_bpc_styles');
		}
		// AJAX actions
		add_action('wp_ajax_sc_bpc_get_posts', 'sc_bpc_get_posts_ajax');
		add_action('wp_ajax_sc_bpc_get_content', 'sc_bpc_get_content_ajax');
	}
	
	function sc_bpc_page(){
		//add the options page for this plugin
		add_options_page('Bulk Page Creator','Bulk Content Creator','manage_options','sc_bpc_page','sc_bpc_page_create');
	}
	
	function sc_bpc_scripts(){
		wp_register_script('sc-bpc-js', plugins_url('my-script.js', __FILE__), array('jquery'));
		wp_enqueue_script('sc-bpc-js');
		wp_localize_script('sc-bpc-js', 'scBpcAjax', array(
			'ajax_url' => admin_url('admin-ajax.php'),
			'nonce' => wp_create_nonce('sc_bpc_ajax_nonce')
		));
	}
	
	function sc_bpc_styles(){
		wp_register_style('sc-bpc-css',plugins_url('my-style.css', __FILE__));
		wp_enqueue_style('sc-bpc-css');
	}
	
	// AJAX handler to get posts for parent dropdown
	function sc_bpc_get_posts_ajax(){
		check_ajax_referer('sc_bpc_ajax_nonce', 'nonce');
		
		if(!current_user_can('manage_options')) {
			wp_send_json_error('Unauthorized');
		}
		
		$post_type = isset($_POST['post_type']) ? sanitize_text_field($_POST['post_type']) : 'page';
		
		$args = array(
			'post_type' => $post_type,
			'post_status' => array('draft', 'publish'),
			'posts_per_page' => -1,
			'orderby' => 'menu_order',
			'order' => 'ASC'
		);
		
		$posts = get_posts($args);
		$options = '<option value="">(No Parent)</option>';
		
		foreach($posts as $post) {
			$options .= '<option value="' . esc_attr($post->ID) . '">' . esc_html($post->post_title) . '</option>';
		}
		
		wp_send_json_success(array('options' => $options));
	}
	
	// AJAX handler to get content from existing post
	function sc_bpc_get_content_ajax(){
		check_ajax_referer('sc_bpc_ajax_nonce', 'nonce');
		
		if(!current_user_can('manage_options')) {
			wp_send_json_error('Unauthorized');
		}
		
		$post_id = isset($_POST['post_id']) ? intval($_POST['post_id']) : 0;
		
		if($post_id) {
			$post = get_post($post_id);
			if($post) {
				wp_send_json_success(array('content' => $post->post_content));
			}
		}
		
		wp_send_json_error('Post not found');
	}
	
	function sc_bpc_page_create(){
		if(!current_user_can('manage_options')) exit('Restricted');

		if(isset($_POST['sc-pages']) && $_POST['sc-pages']!=''){
			
			check_admin_referer('sc-bulkpagecreator'); //check nonce

			//form submitted
			if(preg_match_all('/(\d+\|(-|new)?\d+\|[^\|]*\|[^\|]*\|[^\n]*)/',$_POST['sc-pages'],$match_pg)){
				$newpage = array();
				foreach($match_pg[0] as $pg_res){
					if(preg_match('/((\d+)\|((-|new)?\d+)\|([^\|]*)\|([^\|]*)\|(.*))/',$pg_res,$rres)){
						$parent = -1;
						if($rres[4]=='new'){
							$parent = $newpage[str_ireplace('new','',$rres[3])];
						}else{
							$parent = $rres[3];
						}
						if($parent==-1) $parent = 0;
						
						$pcontent = '';
						if($_POST['pcontent']=='2'){
							$pcontent = str_ireplace('[pagetitle]','<h1>' . sanitize_text_field(htmlentities($rres[5])) . '</h1>',wp_kses_post($_POST['sc-pages-content']));
						} elseif($_POST['pcontent']=='3' && !empty($_POST['copy_from_id'])){
							// Copy content from existing post
							$source_post = get_post(intval($_POST['copy_from_id']));
							if($source_post){
								$pcontent = $source_post->post_content;
							}
						}
						
						//sanitize type
						$posttype = 'publish';
						if(isset($_POST['posttype']) && preg_match('#^(draft|publish)$#', $_POST['posttype'])){
							$posttype = $_POST['posttype'];
						}
						
						// Get post type from form
						$selected_post_type = isset($_POST['selected_post_type']) ? sanitize_text_field($_POST['selected_post_type']) : 'page';
						
						// Validate post type exists
						if(!post_type_exists($selected_post_type)){
							$selected_post_type = 'page';
						}

						$params = array( 
							'post_type' => $selected_post_type,
							'post_status' => $posttype,
							'post_parent' => ($selected_post_type === 'page' || is_post_type_hierarchical($selected_post_type)) ? $parent : 0,
							'post_title' => sanitize_text_field(rtrim($rres[5])),
							'post_content' => $pcontent
						);
						
						// Only add page_template for pages
						if($selected_post_type === 'page'){
							$params['page_template'] = sanitize_text_field(rtrim($rres[6]));
						}
						
						global $wpdb;
						if($selected_post_type === 'page'){
							$params['menu_order'] = $wpdb->get_var($wpdb->prepare("SELECT MAX(menu_order)+1 AS menu_order FROM {$wpdb->posts} WHERE post_type=%s", $selected_post_type));
						}

						$newpage[$rres[2]] = wp_insert_post($params);
					}
				}
				
				echo '<script type="text/javascript">window.location=\'options-general.php?page=sc_bpc_page&saved=1\';</script>';
			}
		}
		
		// Get all public post types
		$post_types = get_post_types(array('public' => true), 'objects');
		?>
		<div class="wrap" id="sc-bpc-div">
			<?php if(isset($_GET['saved']) && $_GET['saved']=='1'){ ?>
				<div id="setting-error-settings_updated" class="updated settings-error"><p><strong>Settings saved.</strong></p></div>
			<?php } ?>
			<h2>Bulk Content Creator</h2>
			<p>Use the form below to add pages, posts, or custom post types to the site. You can also remove items you added and eventually just click on "Update Site" to bulk execute and create all content on site.</p>
			
			<h3>Content Type</h3>
			<select id="selected_post_type" name="selected_post_type">
				<?php foreach($post_types as $pt_slug => $pt_obj): ?>
					<option value="<?php echo esc_attr($pt_slug); ?>"><?php echo esc_html($pt_obj->labels->name); ?></option>
				<?php endforeach; ?>
			</select>
			
			<h3>Existing Content</h3>
			<div id="existing-content-container">
				<!-- Will be populated via AJAX -->
			</div>
			
			<h3>Add New Content</h3>
			<p>
			<input type="checkbox" id="multiPages" name="multiPages" checked="checked" /> Multiple Items mode<br />
			<small>allows you to create multiple items by separating them with a comma; I.E. test1,test2,test3 - will create three items (do not leave any spaces).</small>
			</p>
			<?php $templates = get_page_templates(); ?>
			<table>
				<tr>
					<td>Title</td>
					<td id="parent-label">Parent</td>
					<td id="template-header" style="display:none;">Template</td>
					<td>&nbsp;</td>
				</tr>
				<tr>
					<td><input size="50" type="text" id="sc-page-name" name="sc-page-name" /></td>
					<td id="page_ids">
						<!-- Will be populated via AJAX -->
					</td>
					<td id="template-cell" style="display:none;">
						<select id="page_template" name="page_template">
							<option value="">Default</option>
							<?php foreach ( $templates as $template_name => $template_filename ): ?>
								<option value="<?php echo esc_attr($template_filename); ?>"><?php echo esc_html($template_name); ?></option>
							<?php endforeach; ?>
						</select>
					</td>
					<td><input onclick="sc_add_page();" type="button" class="button-secondary" value="Add Item" /></td>
				</tr>
			</table>
			
			<form id="sc-add-pages" name="sc-add-pages" method="post" action="?page=sc_bpc_page">
				<?php wp_nonce_field( 'sc-bulkpagecreator' ); ?>
				<input type="hidden" id="selected_post_type_hidden" name="selected_post_type" value="page" />
				<textarea id="sc-pages" name="sc-pages" style="display:none;"></textarea>
				<p>When you are ready to commit your changes to the site just click the button below...</p>
				<select id="pcontent" name="pcontent">
					<option value="1">Create Empty Items</option>
					<option value="2">Set Content for All Items</option>
					<option value="3">Copy Content from Existing Item</option>
				</select><br /><br />
				
				<div id="copy-from-container" style="display:none;">
					<p>Select an item to copy content from:</p>
					<select id="copy_from_id" name="copy_from_id">
						<option value="">-- Select Item --</option>
					</select><br />
				</div>
				
				Status: <select id="posttype" name="posttype">
					<option value="publish">Published</option>
					<option value="draft">Draft</option>
				</select><br /><br />
				<div id="sc-pages-content-div" style="display:none;">
					<p>
						You can specify default content for all items in the text area below.<br />
						You can also use the [pagetitle] short code to add a H1 (header) tag with the individual item title...
					</p>
					<textarea cols="60" rows="5" id="sc-pages-content" name="sc-pages-content"></textarea><br /><br />
				</div>
				<input type="submit" class="button-primary" value="Update Site" />
			</form>
		</div>
		<?php
	}
}
?>