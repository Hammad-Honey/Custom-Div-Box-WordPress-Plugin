<?php
/**
 * Admin interface class for Custom Div Box Manager
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

class CDBM_Admin {
    
    /**
     * Constructor
     */
    public function __construct() {
        add_action('admin_menu', array($this, 'add_admin_menu'));
        add_action('wp_ajax_cdbm_save_box', array($this, 'ajax_save_box'));
        add_action('wp_ajax_cdbm_delete_box', array($this, 'ajax_delete_box'));
        add_action('wp_ajax_cdbm_get_box', array($this, 'ajax_get_box'));
        add_action('save_post', array($this, 'save_divbox'));
    }
    
    /**
     * Add admin menu
     */
    public function add_admin_menu() {
        add_menu_page(
            __('Div Box Manager', 'custom-div-box-manager'),
            __('Div Box Manager', 'custom-div-box-manager'),
            'manage_options',
            'custom-div-box-manager',
            array($this, 'admin_page'),
            'dashicons-layout',
            30
        );
        
        add_submenu_page(
            'custom-div-box-manager',
            __('All Div Boxes', 'custom-div-box-manager'),
            __('All Div Boxes', 'custom-div-box-manager'),
            'manage_options',
            'custom-div-box-manager',
            array($this, 'admin_page')
        );
        
        add_submenu_page(
            'custom-div-box-manager',
            __('Add New Div Box', 'custom-div-box-manager'),
            __('Add New Div Box', 'custom-div-box-manager'),
            'manage_options',
            'custom-div-box-manager-add',
            array($this, 'add_edit_page')
        );
    }
    
    /**
     * Main admin page
     */
    public function admin_page() {
        $boxes = CDBM_Database::get_div_boxes();
        ?>
        <div class="wrap">
            <h1 class="wp-heading-inline"><?php _e('Div Box Manager', 'custom-div-box-manager'); ?></h1>
            <a href="<?php echo admin_url('admin.php?page=custom-div-box-manager-add'); ?>" class="page-title-action">
                <?php _e('Add New', 'custom-div-box-manager'); ?>
            </a>
            <hr class="wp-header-end">
            
            <?php if (empty($boxes)): ?>
                <div class="notice notice-info">
                    <p><?php _e('No div boxes found. <a href="' . admin_url('admin.php?page=custom-div-box-manager-add') . '">Create your first div box</a>!', 'custom-div-box-manager'); ?></p>
                </div>
            <?php else: ?>
                <div class="cdbm-boxes-list">
                    <?php foreach ($boxes as $box): ?>
                        <div class="cdbm-box-item" data-id="<?php echo esc_attr($box['id']); ?>">
                            <div class="cdbm-box-preview">
                                <div class="cdbm-preview-image">
                                    <?php if (!empty($box['image_url'])): ?>
                                        <img src="<?php echo esc_url($box['image_url']); ?>" alt="<?php echo esc_attr($box['title']); ?>">
                                    <?php else: ?>
                                        <div class="cdbm-no-image"><?php _e('No Image', 'custom-div-box-manager'); ?></div>
                                    <?php endif; ?>
                                </div>
                                <div class="cdbm-preview-content">
                                    <h3><?php echo esc_html($box['title']); ?></h3>
                                    <p><?php echo esc_html(wp_trim_words($box['description'], 20)); ?></p>
                                    <div class="cdbm-meta">
                                        <span><?php echo date('M j, Y', strtotime($box['created_at'])); ?></span>
                                    </div>
                                </div>
                            </div>
                            <div class="cdbm-box-actions">
                                <button type="button" class="button button-primary cdbm-edit-box" data-id="<?php echo esc_attr($box['id']); ?>">
                                    <?php _e('Edit', 'custom-div-box-manager'); ?>
                                </button>
                                <button type="button" class="button button-link-delete cdbm-delete-box" data-id="<?php echo esc_attr($box['id']); ?>">
                                    <?php _e('Delete', 'custom-div-box-manager'); ?>
                                </button>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
            
            <!-- Edit Modal -->
            <div id="cdbm-edit-modal" class="cdbm-modal" style="display: none;">
                <div class="cdbm-modal-content">
                    <div class="cdbm-modal-header">
                        <h2><?php _e('Edit Div Box', 'custom-div-box-manager'); ?></h2>
                        <button type="button" class="cdbm-modal-close">&times;</button>
                    </div>
                    <div class="cdbm-modal-body">
                        <form id="cdbm-edit-form">
                            <input type="hidden" id="cdbm-edit-id" name="id" value="">
                            
                            <table class="form-table">
                                <tr>
                                    <th scope="row">
                                        <label for="cdbm-edit-image"><?php _e('Image', 'custom-div-box-manager'); ?></label>
                                    </th>
                                    <td>
                                        <div class="cdbm-image-upload">
                                            <div class="cdbm-image-preview" id="cdbm-edit-image-preview"></div>
                                            <input type="hidden" id="cdbm-edit-image-id" name="image_id" value="">
                                            <input type="hidden" id="cdbm-edit-image-url" name="image_url" value="">
                                            <button type="button" class="button cdbm-select-image" id="cdbm-edit-select-image">
                                                <?php _e('Select Image', 'custom-div-box-manager'); ?>
                                            </button>
                                            <button type="button" class="button cdbm-remove-image" id="cdbm-edit-remove-image" style="display: none;">
                                                <?php _e('Remove Image', 'custom-div-box-manager'); ?>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                                <tr>
                                    <th scope="row">
                                        <label for="cdbm-edit-title"><?php _e('Title', 'custom-div-box-manager'); ?></label>
                                    </th>
                                    <td>
                                        <input type="text" id="cdbm-edit-title" name="title" class="regular-text" required>
                                    </td>
                                </tr>
                                <tr>
                                    <th scope="row">
                                        <label for="cdbm-edit-description"><?php _e('Description', 'custom-div-box-manager'); ?></label>
                                    </th>
                                    <td>
                                        <textarea id="cdbm-edit-description" name="description" rows="5" class="large-text" required></textarea>
                                    </td>
                                </tr>
                            </table>
                        </form>
                    </div>
                    <div class="cdbm-modal-footer">
                        <button type="button" class="button button-primary" id="cdbm-save-edit">
                            <?php _e('Save Changes', 'custom-div-box-manager'); ?>
                        </button>
                        <button type="button" class="button cdbm-modal-close">
                            <?php _e('Cancel', 'custom-div-box-manager'); ?>
                        </button>
                    </div>
                </div>
            </div>
        </div>
        <?php
    }
    
    /**
     * Add/Edit page
     */
    public function add_edit_page() {
        $box_id = isset($_GET['id']) ? sanitize_text_field($_GET['id']) : '';
        $box = $box_id ? CDBM_Database::get_div_box($box_id) : null;
        
        if ($box_id && !$box) {
            wp_die(__('Div box not found.', 'custom-div-box-manager'));
        }
        
        $title = $box_id ? __('Edit Div Box', 'custom-div-box-manager') : __('Add New Div Box', 'custom-div-box-manager');
        ?>
        <div class="wrap">
            <h1><?php echo $title; ?></h1>
            
            <div class="cdbm-add-edit-container">
                <div class="cdbm-form-section">
                    <form id="cdbm-form" method="post">
                        <?php wp_nonce_field('cdbm_save_box', 'cdbm_nonce'); ?>
                        <input type="hidden" id="cdbm-id" name="id" value="<?php echo $box ? esc_attr($box['id']) : ''; ?>">
                        
                        <table class="form-table">
                            <tr>
                                <th scope="row">
                                    <label for="cdbm-image"><?php _e('Image', 'custom-div-box-manager'); ?></label>
                                </th>
                                <td>
                                    <div class="cdbm-image-upload">
                                        <div class="cdbm-image-preview" id="cdbm-image-preview">
                                            <?php if ($box && !empty($box['image_url'])): ?>
                                                <img src="<?php echo esc_url($box['image_url']); ?>" alt="<?php echo esc_attr($box['title']); ?>">
                                                <button type="button" class="cdbm-image-remove">&times;</button>
                                            <?php endif; ?>
                                        </div>
                                        <input type="hidden" id="cdbm-image-id" name="image_id" value="<?php echo $box ? esc_attr($box['image_id']) : ''; ?>">
                                        <input type="hidden" id="cdbm-image-url" name="image_url" value="<?php echo $box ? esc_url($box['image_url']) : ''; ?>">
                                        <button type="button" class="button cdbm-select-image" id="cdbm-select-image">
                                            <?php _e('Select Image', 'custom-div-box-manager'); ?>
                                        </button>
                                        <button type="button" class="button cdbm-remove-image" id="cdbm-remove-image" style="<?php echo $box && !empty($box['image_url']) ? '' : 'display: none;'; ?>">
                                            <?php _e('Remove Image', 'custom-div-box-manager'); ?>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            <tr>
                                <th scope="row">
                                    <label for="cdbm-title"><?php _e('Title', 'custom-div-box-manager'); ?></label>
                                </th>
                                <td>
                                    <input type="text" id="cdbm-title" name="title" class="regular-text" value="<?php echo $box ? esc_attr($box['title']) : ''; ?>" required>
                                    <p class="description"><?php _e('The title will be displayed as H2 heading.', 'custom-div-box-manager'); ?></p>
                                </td>
                            </tr>
                            <tr>
                                <th scope="row">
                                    <label for="cdbm-description"><?php _e('Description', 'custom-div-box-manager'); ?></label>
                                </th>
                                <td>
                                    <textarea id="cdbm-description" name="description" rows="5" class="large-text" required><?php echo $box ? esc_textarea($box['description']) : ''; ?></textarea>
                                </td>
                            </tr>
                        </table>
                        
                        <p class="submit">
                            <input type="submit" class="button button-primary" name="save" value="<?php echo $box_id ? __('Update Div Box', 'custom-div-box-manager') : __('Add Div Box', 'custom-div-box-manager'); ?>">
                            <a href="<?php echo admin_url('admin.php?page=custom-div-box-manager'); ?>" class="button">
                                <?php _e('Cancel', 'custom-div-box-manager'); ?>
                            </a>
                        </p>
                    </form>
                </div>
                
                <div class="cdbm-preview-section">
                    <h3><?php _e('Live Preview', 'custom-div-box-manager'); ?></h3>
                    <div class="cdbm-live-preview" id="cdbm-live-preview">
                        <div class="cdbm-preview-card">
                            <div class="cdbm-preview-image">
                                <div class="cdbm-no-image"><?php _e('No Image Selected', 'custom-div-box-manager'); ?></div>
                            </div>
                            <div class="cdbm-preview-content">
                                <h2 class="cdbm-preview-title"><?php _e('Your Title Here', 'custom-div-box-manager'); ?></h2>
                                <p class="cdbm-preview-description"><?php _e('Your description will appear here...', 'custom-div-box-manager'); ?></p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <?php
        
        // Handle form submission
        if (isset($_POST['save']) && wp_verify_nonce($_POST['cdbm_nonce'], 'cdbm_save_box')) {
            $this->save_box();
        }
    }
    
    /**
     * Save box data
     */
    private function save_box() {
        $data = array(
            'id' => sanitize_text_field($_POST['id']),
            'title' => sanitize_text_field($_POST['title']),
            'description' => sanitize_textarea_field($_POST['description']),
            'image_id' => absint($_POST['image_id']),
            'image_url' => esc_url_raw($_POST['image_url']),
        );
        
        $box_id = CDBM_Database::save_div_box($data);
        
        if ($box_id) {
            wp_redirect(admin_url('admin.php?page=custom-div-box-manager&updated=1'));
            exit;
        } else {
            add_action('admin_notices', array($this, 'save_error_notice'));
        }
    }
    
    /**
     * AJAX save box
     */
    public function ajax_save_box() {
        check_ajax_referer('cdbm_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_die('Unauthorized');
        }
        
        $data = array(
            'id' => sanitize_text_field($_POST['id']),
            'title' => sanitize_text_field($_POST['title']),
            'description' => sanitize_textarea_field($_POST['description']),
            'image_id' => absint($_POST['image_id']),
            'image_url' => esc_url_raw($_POST['image_url']),
        );
        
        $box_id = CDBM_Database::save_div_box($data);
        
        if ($box_id) {
            wp_send_json_success(array('id' => $box_id, 'message' => __('Box saved successfully!', 'custom-div-box-manager')));
        } else {
            wp_send_json_error(array('message' => __('Error saving box.', 'custom-div-box-manager')));
        }
    }
    
    /**
     * AJAX delete box
     */
    public function ajax_delete_box() {
        check_ajax_referer('cdbm_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_die('Unauthorized');
        }
        
        $box_id = sanitize_text_field($_POST['box_id']);
        $result = CDBM_Database::delete_div_box($box_id);
        
        if ($result) {
            wp_send_json_success(array('message' => __('Box deleted successfully!', 'custom-div-box-manager')));
        } else {
            wp_send_json_error(array('message' => __('Error deleting box.', 'custom-div-box-manager')));
        }
    }
    
    /**
     * AJAX get box
     */
    public function ajax_get_box() {
        check_ajax_referer('cdbm_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_die('Unauthorized');
        }
        
        $box_id = sanitize_text_field($_POST['box_id']);
        $box = CDBM_Database::get_div_box($box_id);
        
        if ($box) {
            wp_send_json_success($box);
        } else {
            wp_send_json_error(array('message' => __('Box not found.', 'custom-div-box-manager')));
        }
    }
    
    /**
     * Save divbox data
     */
    public function save_divbox($post_id) {
        if (!current_user_can('edit_post', $post_id)) {
            return;
        }

        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
            return;
        }

        // Verify nonce
        if (!isset($_POST['cdbm_nonce']) || !wp_verify_nonce($_POST['cdbm_nonce'], 'cdbm_save_divbox')) {
            return;
        }

        // Sanitize and save fields
        if (isset($_POST['cdbm_description'])) {
            $description = wp_kses_post($_POST['cdbm_description']);
            update_post_meta($post_id, '_cdbm_description', $description);
        }
    }
}
