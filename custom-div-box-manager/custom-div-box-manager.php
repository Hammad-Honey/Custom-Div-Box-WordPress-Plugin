<?php
/**
 * Plugin Name: Custom Div Box Manager
 * Plugin URI: https://example.com/custom-div-box-manager
 * Description: A WordPress plugin to create, manage, and display custom div boxes with images, titles, and descriptions in a responsive grid layout.
 * Version: 1.0.0
 * Author: Your Name
 * Author URI: https://example.com
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: custom-div-box-manager
 * Domain Path: /languages
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// Define plugin constants
define('CDBM_PLUGIN_URL', plugin_dir_url(__FILE__));
define('CDBM_PLUGIN_PATH', plugin_dir_path(__FILE__));
define('CDBM_VERSION', '1.0.0');

/**
 * Main plugin class
 */
class CustomDivBoxManager {
    
    /**
     * Constructor
     */
    public function __construct() {
        add_action('init', array($this, 'init'));
        register_activation_hook(__FILE__, array($this, 'activate'));
        register_deactivation_hook(__FILE__, array($this, 'deactivate'));
    }
    
    /**
     * Initialize the plugin
     */
    public function init() {
        // Load text domain
        load_plugin_textdomain('custom-div-box-manager', false, dirname(plugin_basename(__FILE__)) . '/languages');
        
        // Include required files
        $this->include_files();
        
        // Initialize classes
        new CDBM_Admin();
        new CDBM_Frontend();
        
        // Enqueue scripts and styles
        add_action('admin_enqueue_scripts', array($this, 'admin_enqueue_scripts'));
        add_action('wp_enqueue_scripts', array($this, 'frontend_enqueue_scripts'));
    }
    
    /**
     * Include required files
     */
    private function include_files() {
        require_once CDBM_PLUGIN_PATH . 'includes/class-admin.php';
        require_once CDBM_PLUGIN_PATH . 'includes/class-frontend.php';
        require_once CDBM_PLUGIN_PATH . 'includes/class-database.php';
    }
    
    /**
     * Enqueue admin scripts and styles
     */
    public function admin_enqueue_scripts($hook) {
        if (strpos($hook, 'custom-div-box-manager') !== false) {
            wp_enqueue_media();
            wp_enqueue_style('cdbm-admin-style', CDBM_PLUGIN_URL . 'assets/css/admin.css', array(), CDBM_VERSION);
            wp_enqueue_script('cdbm-admin-script', CDBM_PLUGIN_URL . 'assets/js/admin.js', array('jquery', 'media-upload'), CDBM_VERSION, true);
            
            wp_localize_script('cdbm-admin-script', 'cdbm_ajax', array(
                'ajax_url' => admin_url('admin-ajax.php'),
                'nonce' => wp_create_nonce('cdbm_nonce'),
                'strings' => array(
                    'select_image' => __('Select Image', 'custom-div-box-manager'),
                    'use_image' => __('Use Image', 'custom-div-box-manager'),
                    'remove_image' => __('Remove Image', 'custom-div-box-manager'),
                )
            ));
        }
    }
    
    /**
     * Enqueue frontend scripts and styles
     */
    public function frontend_enqueue_scripts() {
        // Ensure theme styles are loaded before plugin styles
        $dependencies = array();
        
        // Add theme stylesheet as dependency if it exists
        if (wp_is_block_theme()) {
            $theme_handle = wp_get_theme()->get_stylesheet() . '-style';
            if (wp_style_is($theme_handle, 'registered')) {
                $dependencies[] = $theme_handle;
            }
        } else {
            // For classic themes, try common theme handles
            $theme_handles = array('wp-block-library', 'theme-style', 'style');
            foreach ($theme_handles as $handle) {
                if (wp_style_is($handle, 'registered')) {
                    $dependencies[] = $handle;
                    break;
                }
            }
        }
        
        wp_enqueue_style('cdbm-frontend-style', CDBM_PLUGIN_URL . 'assets/css/frontend.css', $dependencies, CDBM_VERSION);
        wp_enqueue_script('cdbm-frontend-script', CDBM_PLUGIN_URL . 'assets/js/frontend.js', array('jquery'), CDBM_VERSION, true);
        
        // Add inline styles for better theme integration
        $this->add_theme_integration_styles();
    }
    
    /**
     * Add inline styles for theme integration
     */
    private function add_theme_integration_styles() {
        // Add CSS custom properties that inherit from theme
        $inline_css = '
            .cdbm-container {
                --cdbm-bg-fallback: var(--wp--preset--color--background, var(--theme-background, #ffffff));
                --cdbm-text-fallback: var(--wp--preset--color--text, var(--theme-text, #000000));
                --cdbm-heading-fallback: var(--wp--preset--color--heading, var(--theme-heading, var(--wp--preset--color--text, #000000)));
                --cdbm-border-fallback: var(--wp--preset--color--border, var(--theme-border, transparent));
            }
        ';
        
        wp_add_inline_style('cdbm-frontend-style', $inline_css);
    }
    
    /**
     * Plugin activation
     */
    public function activate() {
        // Include required files for activation
        require_once CDBM_PLUGIN_PATH . 'includes/class-database.php';
        
        // Create database table if needed
        CDBM_Database::create_tables();
        
        // Set default options
        if (!get_option('cdbm_div_boxes')) {
            update_option('cdbm_div_boxes', array());
        }
        
        // Flush rewrite rules
        flush_rewrite_rules();
    }
    
    /**
     * Plugin deactivation
     */
    public static function deactivate() {
        if (!current_user_can('activate_plugins')) {
            return;
        }
        
        // Only flush rewrite rules, don't delete any data
        flush_rewrite_rules();
    }
}

// Initialize the plugin
new CustomDivBoxManager();
