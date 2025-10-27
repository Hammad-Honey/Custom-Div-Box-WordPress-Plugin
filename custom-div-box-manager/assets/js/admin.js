/**
 * Admin JavaScript for Custom Div Box Manager
 */

jQuery(document).ready(function($) {
    'use strict';
    
    let mediaUploader;
    
    // Image upload functionality
    $('.cdbm-select-image').on('click', function(e) {
        e.preventDefault();
        
        const button = $(this);
        const preview = button.siblings('.cdbm-image-preview');
        const imageIdInput = button.siblings('input[name="image_id"]');
        const imageUrlInput = button.siblings('input[name="image_url"]');
        const removeButton = button.siblings('.cdbm-remove-image');
        
        // If the uploader object has already been created, reopen the dialog
        if (mediaUploader) {
            mediaUploader.open();
            return;
        }
        
        // Create the media frame
        mediaUploader = wp.media({
            title: cdbm_ajax.strings.select_image,
            button: {
                text: cdbm_ajax.strings.use_image
            },
            multiple: false,
            library: {
                type: 'image'
            }
        });
        
        // When a file is selected, run a callback
        mediaUploader.on('select', function() {
            const attachment = mediaUploader.state().get('selection').first().toJSON();
            
            // Update preview
            preview.html('<img src="' + attachment.url + '" alt="' + attachment.alt + '">');
            
            // Update form inputs
            imageIdInput.val(attachment.id);
            imageUrlInput.val(attachment.url);
            
            // Show remove button
            removeButton.show();
            
            // Update live preview
            updateLivePreview();
        });
        
        // Open the uploader dialog
        mediaUploader.open();
    });
    
    // Remove image functionality
    $('.cdbm-remove-image, .cdbm-image-remove').on('click', function(e) {
        e.preventDefault();
        
        const button = $(this);
        const preview = button.closest('.cdbm-image-upload').find('.cdbm-image-preview');
        const imageIdInput = button.closest('.cdbm-image-upload').find('input[name="image_id"]');
        const imageUrlInput = button.closest('.cdbm-image-upload').find('input[name="image_url"]');
        const removeButton = button.closest('.cdbm-image-upload').find('.cdbm-remove-image');
        
        // Clear preview
        preview.html('<div class="cdbm-no-image">' + cdbm_ajax.strings.select_image + '</div>');
        
        // Clear form inputs
        imageIdInput.val('');
        imageUrlInput.val('');
        
        // Hide remove button
        removeButton.hide();
        
        // Update live preview
        updateLivePreview();
    });
    
    // Live preview update
    function updateLivePreview() {
        const title = $('#cdbm-title').val();
        const description = $('#cdbm-description').val();
        const imageUrl = $('#cdbm-image-url').val();
        const imageId = $('#cdbm-image-id').val();
        
        // Update preview title
        $('.cdbm-preview-title').text(title || 'Your Title Here');
        
        // Update preview description
        $('.cdbm-preview-description').text(description || 'Your description will appear here...');
        
        // Update preview image
        const previewImage = $('.cdbm-live-preview .cdbm-preview-image');
        if (imageUrl && imageId) {
            previewImage.html('<img src="' + imageUrl + '" alt="' + title + '">');
        } else {
            previewImage.html('<div class="cdbm-no-image">No Image Selected</div>');
        }
    }
    
    // Live preview on input change
    $('#cdbm-title, #cdbm-description').on('input', updateLivePreview);
    
    // Modal functionality
    $('.cdbm-edit-box').on('click', function(e) {
        e.preventDefault();
        
        const boxId = $(this).data('id');
        
        // Show loading
        $(this).prop('disabled', true).text('Loading...');
        
        // Get box data
        $.ajax({
            url: cdbm_ajax.ajax_url,
            type: 'POST',
            data: {
                action: 'cdbm_get_box',
                box_id: boxId,
                nonce: cdbm_ajax.nonce
            },
            success: function(response) {
                if (response.success) {
                    const box = response.data;
                    
                    // Populate modal form
                    $('#cdbm-edit-modal #cdbm-edit-id').val(box.id);
                    $('#cdbm-edit-modal #cdbm-edit-title').val(box.title);
                    $('#cdbm-edit-modal #cdbm-edit-description').val(box.description);
                    $('#cdbm-edit-modal #cdbm-edit-image-id').val(box.image_id);
                    $('#cdbm-edit-modal #cdbm-edit-image-url').val(box.image_url);
                    
                    // Update image preview
                    const preview = $('#cdbm-edit-modal .cdbm-image-preview');
                    if (box.image_url) {
                        preview.html('<img src="' + box.image_url + '" alt="' + box.title + '">');
                        $('#cdbm-edit-modal .cdbm-remove-image').show();
                    } else {
                        preview.html('<div class="cdbm-no-image">' + cdbm_ajax.strings.select_image + '</div>');
                        $('#cdbm-edit-modal .cdbm-remove-image').hide();
                    }
                    
                    // Show modal
                    $('#cdbm-edit-modal').show();
                } else {
                    alert('Error loading box data: ' + response.data.message);
                }
            },
            error: function() {
                alert('Error loading box data.');
            },
            complete: function() {
                // Reset button
                $('.cdbm-edit-box[data-id="' + boxId + '"]').prop('disabled', false).text('Edit');
            }
        });
    });
    
    // Modal close
    $('.cdbm-modal-close').on('click', function() {
        $('#cdbm-edit-modal').hide();
    });
    
    // Click outside modal to close
    $(document).on('click', function(e) {
        if ($(e.target).hasClass('cdbm-modal')) {
            $('#cdbm-edit-modal').hide();
        }
    });
    
    // Save edit form
    $('#cdbm-save-edit').on('click', function(e) {
        e.preventDefault();
        
        const form = $('#cdbm-edit-form');
        const formData = form.serialize();
        
        $(this).prop('disabled', true).text('Saving...');
        
        $.ajax({
            url: cdbm_ajax.ajax_url,
            type: 'POST',
            data: formData + '&action=cdbm_save_box&nonce=' + cdbm_ajax.nonce,
            success: function(response) {
                if (response.success) {
                    $('#cdbm-edit-modal').hide();
                    location.reload(); // Refresh to show updated data
                } else {
                    alert('Error saving box: ' + response.data.message);
                }
            },
            error: function() {
                alert('Error saving box.');
            },
            complete: function() {
                $('#cdbm-save-edit').prop('disabled', false).text('Save Changes');
            }
        });
    });
    
    // Delete box
    $('.cdbm-delete-box').on('click', function(e) {
        e.preventDefault();
        
        if (!confirm('Are you sure you want to delete this div box? This action cannot be undone.')) {
            return;
        }
        
        const boxId = $(this).data('id');
        const boxItem = $(this).closest('.cdbm-box-item');
        
        $(this).prop('disabled', true).text('Deleting...');
        
        $.ajax({
            url: cdbm_ajax.ajax_url,
            type: 'POST',
            data: {
                action: 'cdbm_delete_box',
                box_id: boxId,
                nonce: cdbm_ajax.nonce
            },
            success: function(response) {
                if (response.success) {
                    boxItem.fadeOut(300, function() {
                        $(this).remove();
                        
                        // Check if no boxes left
                        if ($('.cdbm-box-item').length === 0) {
                            $('.cdbm-boxes-list').html('<div class="notice notice-info"><p>No div boxes found. <a href="' + window.location.href.replace('custom-div-box-manager', 'custom-div-box-manager-add') + '">Create your first div box</a>!</p></div>');
                        }
                    });
                } else {
                    alert('Error deleting box: ' + response.data.message);
                }
            },
            error: function() {
                alert('Error deleting box.');
            },
            complete: function() {
                $('.cdbm-delete-box[data-id="' + boxId + '"]').prop('disabled', false).text('Delete');
            }
        });
    });
    
    // Image upload for edit modal
    $('#cdbm-edit-modal .cdbm-select-image').on('click', function(e) {
        e.preventDefault();
        
        const button = $(this);
        const preview = button.siblings('.cdbm-image-preview');
        const imageIdInput = button.siblings('input[name="image_id"]');
        const imageUrlInput = button.siblings('input[name="image_url"]');
        const removeButton = button.siblings('.cdbm-remove-image');
        
        // If the uploader object has already been created, reopen the dialog
        if (mediaUploader) {
            mediaUploader.open();
            return;
        }
        
        // Create the media frame
        mediaUploader = wp.media({
            title: cdbm_ajax.strings.select_image,
            button: {
                text: cdbm_ajax.strings.use_image
            },
            multiple: false,
            library: {
                type: 'image'
            }
        });
        
        // When a file is selected, run a callback
        mediaUploader.on('select', function() {
            const attachment = mediaUploader.state().get('selection').first().toJSON();
            
            // Update preview
            preview.html('<img src="' + attachment.url + '" alt="' + attachment.alt + '">');
            
            // Update form inputs
            imageIdInput.val(attachment.id);
            imageUrlInput.val(attachment.url);
            
            // Show remove button
            removeButton.show();
        });
        
        // Open the uploader dialog
        mediaUploader.open();
    });
});
