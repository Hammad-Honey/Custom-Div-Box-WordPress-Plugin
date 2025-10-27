<?php
/**
 * Database management class for Custom Div Box Manager
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

class CDBM_Database {
    
    /**
     * Create database tables if needed
     */
    public static function create_tables() {
        // Using WordPress options API for simplicity
        // Could be extended to use custom tables if needed for larger datasets
    }
    
    /**
     * Get all div boxes
     * @return array
     */
    public static function get_div_boxes() {
        $boxes = get_option('cdbm_div_boxes', array());
        
        // Sort by date created (newest first)
        if (!empty($boxes)) {
            usort($boxes, function($a, $b) {
                return strtotime($b['created_at']) - strtotime($a['created_at']);
            });
        }
        
        return $boxes;
    }
    
    /**
     * Get a single div box by ID
     * @param string $id
     * @return array|null
     */
    public static function get_div_box($id) {
        $boxes = self::get_div_boxes();
        
        foreach ($boxes as $box) {
            if ($box['id'] === $id) {
                return $box;
            }
        }
        
        return null;
    }
    
    /**
     * Save a div box
     * @param array $data
     * @return string|false
     */
    public static function save_div_box($data) {
        $boxes = self::get_div_boxes();
        
        // Generate ID if not provided (for new boxes)
        if (empty($data['id'])) {
            $data['id'] = uniqid('cdbm_');
            $data['created_at'] = current_time('mysql');
        } else {
            $data['updated_at'] = current_time('mysql');
        }
        
        // Validate required fields
        if (empty($data['title']) || empty($data['description'])) {
            return false;
        }
        
        // Sanitize data
        $data = self::sanitize_box_data($data);
        
        // Check if updating existing box
        $updated = false;
        foreach ($boxes as $index => $box) {
            if ($box['id'] === $data['id']) {
                $boxes[$index] = $data;
                $updated = true;
                break;
            }
        }
        
        // Add new box if not updating
        if (!$updated) {
            $boxes[] = $data;
        }
        
        // Save to database
        return update_option('cdbm_div_boxes', $boxes) ? $data['id'] : false;
    }
    
    /**
     * Delete a div box
     * @param string $id
     * @return bool
     */
    public static function delete_div_box($id) {
        $boxes = self::get_div_boxes();
        
        foreach ($boxes as $index => $box) {
            if ($box['id'] === $id) {
                unset($boxes[$index]);
                return update_option('cdbm_div_boxes', array_values($boxes));
            }
        }
        
        return false;
    }
    
    /**
     * Sanitize box data
     * @param array $data
     * @return array
     */
    private static function sanitize_box_data($data) {
        return array(
            'id' => sanitize_text_field($data['id']),
            'title' => sanitize_text_field($data['title']),
            'description' => sanitize_textarea_field($data['description']),
            'image_id' => absint($data['image_id']),
            'image_url' => esc_url_raw($data['image_url']),
            'created_at' => sanitize_text_field($data['created_at']),
            'updated_at' => isset($data['updated_at']) ? sanitize_text_field($data['updated_at']) : null,
        );
    }
    
    /**
     * Get total count of div boxes
     * @return int
     */
    public static function get_total_count() {
        $boxes = self::get_div_boxes();
        return count($boxes);
    }
}
