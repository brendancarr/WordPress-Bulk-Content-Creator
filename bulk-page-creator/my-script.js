var pageid = 0;
var currentPostType = 'page';

jQuery(document).ready(function($){
    // Initialize
    updatePostTypeUI();
    loadExistingContent();
    
    // Handle post type change
    $('#selected_post_type').on('change', function(){
        currentPostType = $(this).val();
        $('#selected_post_type_hidden').val(currentPostType);
        updatePostTypeUI();
        loadExistingContent();
        loadParentDropdown();
        loadCopyFromDropdown();
    });
    
    // Handle content option change
    $('#pcontent').on('change', function(){
        var val = $(this).val();
        if(val == '1'){
            $('#sc-pages-content-div').hide();
            $('#copy-from-container').hide();
        } else if(val == '2'){
            $('#sc-pages-content-div').show();
            $('#copy-from-container').hide();
        } else if(val == '3'){
            $('#sc-pages-content-div').hide();
            $('#copy-from-container').show();
        }
    });
    
    // Handle enter key
    $('#sc-page-name, #page_ids').on('keypress', function(event){
        if(event.which == 13){
            event.preventDefault();
            if($('#sc-page-name').val() != ''){
                sc_add_page();
            }
        }
    });

    // Handle form submission
    $('form#sc-add-pages').on('submit', function(e){
        if($('#sc-page-name').val().length > 0) {
            e.preventDefault();
            sc_add_page();
            return false;
        }
        return true;
    });
});

function updatePostTypeUI(){
    var $ = jQuery;
    var postType = $('#selected_post_type').val();
    var postTypeObj = $('#selected_post_type option:selected').text();
    
    // Update labels
    if(postType === 'page'){
        $('#parent-label').text('Parent');
        $('#template-header').show();
        $('#template-cell').show();
    } else {
        // Check if post type is hierarchical
        $.ajax({
            url: scBpcAjax.ajax_url,
            type: 'POST',
            data: {
                action: 'sc_bpc_get_posts',
                post_type: postType,
                nonce: scBpcAjax.nonce
            },
            success: function(response){
                if(response.success && response.data.options){
                    // If we got parent options, show parent dropdown
                    $('#parent-label').text('Parent');
                } else {
                    $('#parent-label').text('Parent (Not Available)');
                }
            }
        });
        $('#template-header').hide();
        $('#template-cell').hide();
    }
}

function loadExistingContent(){
    var $ = jQuery;
    var postType = $('#selected_post_type').val();
    
    $.ajax({
        url: scBpcAjax.ajax_url,
        type: 'POST',
        data: {
            action: 'sc_bpc_get_posts',
            post_type: postType,
            nonce: scBpcAjax.nonce
        },
        success: function(response){
            if(response.success && response.data.options){
                var posts = response.data.options;
                var html = '<ul class="sc-pages">';
                
                // Parse options and create list
                var $temp = $('<div>').html(posts);
                $temp.find('option').each(function(){
                    var val = $(this).val();
                    var text = $(this).text();
                    if(val !== ''){
                        html += '<li class="page-item-' + val + '">' + text + '</li>';
                    }
                });
                
                html += '</ul>';
                $('#existing-content-container').html(html);
            } else {
                $('#existing-content-container').html('<p>No existing content found.</p>');
            }
        }
    });
}

function loadParentDropdown(){
    var $ = jQuery;
    var postType = $('#selected_post_type').val();
    
    $.ajax({
        url: scBpcAjax.ajax_url,
        type: 'POST',
        data: {
            action: 'sc_bpc_get_posts',
            post_type: postType,
            nonce: scBpcAjax.nonce
        },
        success: function(response){
            if(response.success && response.data.options){
                $('#page_ids').html('<select id="page_id" name="page_id">' + response.data.options + '</select>');
            } else {
                $('#page_ids').html('<select id="page_id" name="page_id"><option value="">(No Parent)</option></select>');
            }
        }
    });
}

function loadCopyFromDropdown(){
    var $ = jQuery;
    var postType = $('#selected_post_type').val();
    
    $.ajax({
        url: scBpcAjax.ajax_url,
        type: 'POST',
        data: {
            action: 'sc_bpc_get_posts',
            post_type: postType,
            nonce: scBpcAjax.nonce
        },
        success: function(response){
            if(response.success && response.data.options){
                $('#copy_from_id').html('<option value="">-- Select Item --</option>' + response.data.options);
            }
        }
    });
}

function sc_add_page(){
    var $ = jQuery;
    var chkfrm = '';
    if($('#sc-page-name').val() == '') chkfrm += 'Please enter a title\n';
    
    if(chkfrm == ''){
        if($('#multiPages').is(':checked')){
            if($('#sc-page-name').val().match(/,/)){
                //add multiple items
                var pageNames = $('#sc-page-name').val().split(",");
                for(var ipnames = 0; ipnames < pageNames.length; ipnames++){
                    $('#sc-page-name').val(pageNames[ipnames]);
                    sc_add_page();
                }
                //exit the process
                return false;
            }
        }
        
        var parent = $('#page_id').val() || '';
        var template = $('#page_template').val() || '';
        var template_text = $('#page_template option[value="'+ template +'"]').text() || '';
        var postType = $('#selected_post_type').val();
        
        if(parent == ''){
            parent = -1;
            $('#existing-content-container ul.sc-pages').append('<li class="page-item-new' + pageid + '">' + $('#sc-page-name').val() + (template != '' ? ' (' + template_text + ')' : '') + ' <a href="javascript:sc_del_page(' + pageid + ');">Remove</a></li>');
            $('#page_id').append('<option value="new' + pageid + '">' + $('#sc-page-name').val() + '</option>');
        } else {
            var parentname = $('#page_id option[value=' + parent + ']').html();
            var parentspace = '&nbsp;&nbsp;&nbsp;';
            if(parentname && parentname.match(/&nbsp;/g)){
                var nums = parentname.match(/&nbsp;/g).length;
                for(var inums = 0; inums < nums; inums++){
                    parentspace += '&nbsp;';
                }
            }
            $('li.page-item-' + parent).append('<li class="page-item-new' + pageid + '">' + $('#sc-page-name').val() + (template != '' ? ' (' + template_text + ')' : '') + ' <a href="javascript:sc_del_page(' + pageid + ');">Remove</a></li>');
            $('#page_id option[value=' + parent + ']').after('<option class="p_' + parent + '" value="new' + pageid + '">' + parentspace + $('#sc-page-name').val() + '</option>');
        }
        
        $('#sc-pages').val($('#sc-pages').val() + pageid + '|' + parent + '|' + $('#sc-page-name').val() + '|' + postType + '|' + template + '\n');
                
        //reset the form
        pageid++;
        $('#sc-page-name').val('');
        $('#page_id').prop('selectedIndex', 0);
    } else {
        alert(chkfrm);
    }
    
    return false;
}

function sc_del_page(pageid){
    var $ = jQuery;
    $('li.page-item-new' + pageid).remove();
    $('#page_id option[value=new' + pageid + ']').remove();
    $('#page_id option.p_new' + pageid).remove();
    
    var maintext = $('#sc-pages').val();
    //remove the item
    maintext = maintext.replace(new RegExp(pageid + '\\|[^\\n]*\\n', "i"), "");
    //remove the children
    maintext = maintext.replace(new RegExp('\\d*\\|new' + pageid + '\\|[^\\n]*\\n', "i"), "");
    $('#sc-pages').val(maintext);
}