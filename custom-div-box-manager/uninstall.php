<?php
<?php

// If uninstall not called from WordPress, exit
if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

// Delete all custom post type posts and metadata
$args = array(
    'post_type' => 'divbox',
    'posts_per_page' => -1,
    'post_status' => 'any'
);

$posts = get_posts($args);

foreach ($posts as $post) {
    // Delete post attachments
    $attachments = get_attached_media('', $post->ID);
    foreach ($attachments as $attachment) {
        wp_delete_attachment($attachment->ID, true);
    }
    
    // Delete post meta
    delete_post_meta_by_key('_divbox_settings_' . $post->ID);
    
    // Delete the post
    wp_delete_post($post->ID, true);
}

// Delete plugin options
delete_option('cdbm_settings');
delete_option('cdbm_version');

// Remove custom taxonomies terms
$terms = get_terms(array(
    'taxonomy' => 'divbox_category',
    'hide_empty' => false
));

if (!empty($terms) && !is_wp_error($terms)) {
    foreach ($terms as $term) {
        wp_delete_term($term->term_id, 'divbox_category');
    }
}

// Clean up database tables if any
global $wpdb;
$wpdb->query("DROP TABLE IF EXISTS {$wpdb->prefix}cdbm_divboxes");

// Clear any cached data
wp_cache_flush();