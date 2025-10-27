<?php
/**
 * Frontend display class for Custom Div Box Manager
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

class CDBM_Frontend {
    
    /**
     * Constructor
     */
    public function __construct() {
        add_shortcode('div_box', array($this, 'div_box_shortcode'));
        add_action('widgets_init', array($this, 'register_widget'));
    }
    
    /**
     * Register widget
     */
    public function register_widget() {
        register_widget('CDBM_Widget');
    }
    
    /**
     * Div box shortcode
     */
    public function div_box_shortcode($atts) {
        $atts = shortcode_atts(array(
            'columns' => '3',
            'show_description' => 'true',
            'limit' => '',
        ), $atts, 'div_box');
        
        // Validate columns
        $columns = absint($atts['columns']);
        if ($columns < 1 || $columns > 3) {
            $columns = 3;
        }
        
        // Validate show_description
        $show_description = filter_var($atts['show_description'], FILTER_VALIDATE_BOOLEAN);
        
        // Get limit
        $limit = !empty($atts['limit']) ? absint($atts['limit']) : null;
        
        return $this->render_div_boxes($columns, $show_description, $limit);
    }
    
    /**
     * Render div boxes
     */
    public function render_div_boxes($columns = 3, $show_description = true, $limit = null) {
        $boxes = CDBM_Database::get_div_boxes();
        
        if (empty($boxes)) {
            return '<p>' . __('No div boxes found.', 'custom-div-box-manager') . '</p>';
        }
        
        // Apply limit if specified
        if ($limit && count($boxes) > $limit) {
            $boxes = array_slice($boxes, 0, $limit);
        }
        
        // Add theme-aware classes for better integration
        $theme_classes = $this->get_theme_integration_classes();
        
        $output = '<div class="cdbm-container cdbm-columns-' . esc_attr($columns) . ' ' . esc_attr($theme_classes) . '">';
        
        foreach ($boxes as $box) {
            $output .= $this->render_single_box($box, $show_description);
        }
        
        $output .= '</div>';
        
        return $output;
    }
    
    /**
     * Render single div box
     */
    private function render_single_box($box, $show_description = true) {
        $output = '<div class="cdbm-box-item" data-id="' . esc_attr($box['id']) . '">';
        
        $output .= '<div class="cdbm-box-card">';
        
        // Image section (top 30% of card)
        $output .= '<div class="cdbm-box-image">';
        if (!empty($box['image_url'])) {
            $output .= '<img src="' . esc_url($box['image_url']) . '" alt="' . esc_attr($box['title']) . '" loading="lazy">';
        } else {
            $output .= '<div class="cdbm-no-image">' . __('No Image', 'custom-div-box-manager') . '</div>';
        }
        $output .= '</div>';
        
        // Content section
        $output .= '<div class="cdbm-box-content">';
        
        // Title (H2)
        if (!empty($box['title'])) {
            $output .= '<h2 class="cdbm-box-title">' . esc_html($box['title']) . '</h2>';
        }
        
        // Description
        if ($show_description && !empty($box['description'])) {
            $output .= '<div class="cdbm-box-description">' . wp_kses_post(wpautop($box['description'])) . '</div>';
        }
        
        $output .= '</div>';
        
        $output .= '</div>';
        $output .= '</div>';
        
        return $output;
    }
    
    /**
     * Get theme integration classes for better color inheritance
     */
    private function get_theme_integration_classes() {
        $classes = array();
        
        // Get current theme
        $current_theme = wp_get_theme();
        $theme_name = sanitize_html_class(strtolower($current_theme->get('Name')));
        $classes[] = 'cdbm-theme-' . $theme_name;
        
        // Check if it's a block theme
        if (wp_is_block_theme()) {
            $classes[] = 'cdbm-block-theme';
        }
        
        // Add theme support detection
        if (current_theme_supports('dark-mode')) {
            $classes[] = 'cdbm-theme-dark-support';
        }
        
        // Check for your specific theme classes
        $body_classes = get_body_class();
        foreach ($body_classes as $class) {
            // Add your theme's specific classes
            if ($class === 'defaultcolor' || $class === 'dark') {
                $classes[] = 'cdbm-' . sanitize_html_class($class);
            }
            // Check for other common theme frameworks
            if (strpos($class, 'theme-') === 0 || strpos($class, 'twentytwenty') === 0 || strpos($class, 'astra') === 0) {
                $classes[] = 'cdbm-' . sanitize_html_class($class);
            }
        }
        
        return implode(' ', $classes);
    }
}

/**
 * Custom Widget Class
 */
class CDBM_Widget extends WP_Widget {
    
    /**
     * Constructor
     */
    public function __construct() {
        parent::__construct(
            'cdbm_widget',
            __('Div Box Manager', 'custom-div-box-manager'),
            array('description' => __('Display your custom div boxes in a responsive grid.', 'custom-div-box-manager'))
        );
    }
    
    /**
     * Widget output
     */
    public function widget($args, $instance) {
        $title = apply_filters('widget_title', isset($instance['title']) ? $instance['title'] : '');
        $columns = isset($instance['columns']) ? absint($instance['columns']) : 3;
        $show_description = isset($instance['show_description']) ? $instance['show_description'] : true;
        $limit = isset($instance['limit']) ? absint($instance['limit']) : '';
        
        // Validate columns
        if ($columns < 1 || $columns > 3) {
            $columns = 3;
        }
        
        echo $args['before_widget'];
        
        if (!empty($title)) {
            echo $args['before_title'] . $title . $args['after_title'];
        }
        
        $frontend = new CDBM_Frontend();
        echo $frontend->render_div_boxes($columns, $show_description, $limit);
        
        echo $args['after_widget'];
    }
    
    /**
     * Widget form
     */
    public function form($instance) {
        $title = isset($instance['title']) ? esc_attr($instance['title']) : '';
        $columns = isset($instance['columns']) ? absint($instance['columns']) : 3;
        $show_description = isset($instance['show_description']) ? $instance['show_description'] : true;
        $limit = isset($instance['limit']) ? esc_attr($instance['limit']) : '';
        ?>
        <p>
            <label for="<?php echo $this->get_field_id('title'); ?>"><?php _e('Title:', 'custom-div-box-manager'); ?></label>
            <input class="widefat" id="<?php echo $this->get_field_id('title'); ?>" name="<?php echo $this->get_field_name('title'); ?>" type="text" value="<?php echo $title; ?>">
        </p>
        
        <p>
            <label for="<?php echo $this->get_field_id('columns'); ?>"><?php _e('Columns:', 'custom-div-box-manager'); ?></label>
            <select class="widefat" id="<?php echo $this->get_field_id('columns'); ?>" name="<?php echo $this->get_field_name('columns'); ?>">
                <option value="1" <?php selected($columns, 1); ?>><?php _e('1 Column', 'custom-div-box-manager'); ?></option>
                <option value="2" <?php selected($columns, 2); ?>><?php _e('2 Columns', 'custom-div-box-manager'); ?></option>
                <option value="3" <?php selected($columns, 3); ?>><?php _e('3 Columns', 'custom-div-box-manager'); ?></option>
            </select>
        </p>
        
        <p>
            <input type="checkbox" id="<?php echo $this->get_field_id('show_description'); ?>" name="<?php echo $this->get_field_name('show_description'); ?>" value="1" <?php checked($show_description, 1); ?>>
            <label for="<?php echo $this->get_field_id('show_description'); ?>"><?php _e('Show Description', 'custom-div-box-manager'); ?></label>
        </p>
        
        <p>
            <label for="<?php echo $this->get_field_id('limit'); ?>"><?php _e('Limit (optional):', 'custom-div-box-manager'); ?></label>
            <input class="widefat" id="<?php echo $this->get_field_id('limit'); ?>" name="<?php echo $this->get_field_name('limit'); ?>" type="number" value="<?php echo $limit; ?>" min="1">
        </p>
        <?php
    }
    
    /**
     * Update widget settings
     */
    public function update($new_instance, $old_instance) {
        $instance = array();
        $instance['title'] = sanitize_text_field($new_instance['title']);
        $instance['columns'] = absint($new_instance['columns']);
        $instance['show_description'] = isset($new_instance['show_description']) ? 1 : 0;
        $instance['limit'] = !empty($new_instance['limit']) ? absint($new_instance['limit']) : '';
        
        return $instance;
    }
}
