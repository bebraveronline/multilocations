<?php
/**
 * Image Sets Management
 * 
 * Handles randomized image gallery system for location-based content variation
 * Each image set contains multiple images with random selection per location
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

class MultiLocations_ImageSets {
    
    /**
     * Initialize image sets functionality
     */
    public static function init() {
        add_action('init', array(__CLASS__, 'create_tables'));
        add_action('wp_ajax_ml_add_image_set', array(__CLASS__, 'ajax_add_image_set'));
        add_action('wp_ajax_ml_delete_image_set', array(__CLASS__, 'ajax_delete_image_set'));
        add_action('wp_ajax_ml_upload_images', array(__CLASS__, 'ajax_upload_images'));
        add_action('wp_ajax_ml_delete_single_image', array(__CLASS__, 'ajax_delete_single_image'));
        add_action('wp_ajax_ml_update_image_set_name', array(__CLASS__, 'ajax_update_image_set_name'));
        
        // Add admin action to force clear all caches
        add_action('wp_ajax_ml_force_clear_cache', array(__CLASS__, 'ajax_force_clear_cache'));
        
        // Only register through the ML system - no individual shortcodes
        // All galleries will use [ml=gallery"name"] format only
        
        // Simple approach - just ensure shortcodes are processed
        add_action('template_redirect', array(__CLASS__, 'ensure_shortcodes_work'));
        
        // REMOVED: Old Elementor shortcode registration hooks
        // Now using unified ML shortcode system
        
        // Simple shortcode processing - no conflicts
        add_filter('the_content', 'do_shortcode', 11);
        add_filter('widget_text', 'do_shortcode');
    }
    
    /**
     * Register shortcodes immediately
     */
    // REMOVED: Old shortcode registration system
    // All galleries now use [ml=gallery"name"] format only
    
    // REMOVED: Debug test shortcode - no longer needed in production
    
    // REMOVED: Debug shortcode - no longer needed in production
    
    /**
     * Emergency function to convert Elementor page back to WordPress editor
     */
    public static function convert_page_to_gutenberg($post_id) {
        // Remove Elementor meta to force WordPress editor
        delete_post_meta($post_id, '_elementor_edit_mode');
        delete_post_meta($post_id, '_elementor_template_type');
        delete_post_meta($post_id, '_elementor_version');
        delete_post_meta($post_id, '_elementor_pro_version');
        delete_post_meta($post_id, '_elementor_data');
        delete_post_meta($post_id, '_elementor_page_settings');
        delete_post_meta($post_id, '_elementor_css');
    }
    
    /**
     * Process Elementor widget content to ensure shortcodes work
     */
    public static function process_elementor_widget_content($content, $widget) {
        // Process shortcodes in Elementor widgets
        return do_shortcode($content);
    }
    
    /**
     * Force process shortcodes in all content
     */
    public static function force_process_shortcodes($content) {
        // Process ALL shortcodes - no longer registering individual ones
        $content = do_shortcode($content);
        
        return $content;
    }
    
    /**
     * Ensure shortcodes work on template load
     */
    public static function ensure_shortcodes_work() {
        // No longer needed - using ML system only
    }
    
    /**
     * Force clear all caches and re-register shortcodes
     */
    public static function force_refresh() {
        // Clear WordPress transients
        delete_transient('ml_image_sets_cache');
        delete_option('ml_shortcodes_registered');
        
        // Clear object cache
        if (function_exists('wp_cache_flush')) {
            wp_cache_flush();
        }
        
        // Clear any Elementor cache MORE AGGRESSIVELY
        if (class_exists('\Elementor\Plugin')) {
            // Clear all Elementor caches
            \Elementor\Plugin::$instance->files_manager->clear_cache();
            \Elementor\Plugin::$instance->posts_css_manager->clear_cache();
            
            // Clear specific post caches (optimized: single query instead of N+1)
            global $wpdb;

            // Get post IDs for cache clearing
            $post_ids = $wpdb->get_col($wpdb->prepare(
                "SELECT ID FROM {$wpdb->posts} WHERE post_type IN ('page', 'post', 'template_content')"
            ));

            if (!empty($post_ids)) {
                // Use single DELETE query instead of loop (performance optimization)
                $post_ids_placeholder = implode(',', array_fill(0, count($post_ids), '%d'));
                $wpdb->query($wpdb->prepare(
                    "DELETE FROM {$wpdb->postmeta}
                     WHERE post_id IN ($post_ids_placeholder)
                     AND meta_key IN ('_elementor_css', '_elementor_element_cache')",
                    ...$post_ids
                ));

                // Clear Elementor cache for each post
                foreach ($post_ids as $post_id) {
                    \Elementor\Plugin::$instance->posts_css_manager->clear_cache($post_id);
                }
            }
        }
        
        // Clear ALL WordPress caches
        if (function_exists('wp_cache_flush_group')) {
            wp_cache_flush_group('posts');
            wp_cache_flush_group('post_meta');
            wp_cache_flush_group('options');
            wp_cache_flush_group('themes');
        }
        
        // Delete ALL relevant transients
        global $wpdb;
        $wpdb->query("DELETE FROM {$wpdb->options} WHERE option_name LIKE '_transient_%'");
        $wpdb->query("DELETE FROM {$wpdb->options} WHERE option_name LIKE '_site_transient_%'");
        
        // Clear page cache if using popular cache plugins
        if (function_exists('w3tc_flush_all')) {
            w3tc_flush_all();
        }
        if (function_exists('wp_cache_clear_cache')) {
            wp_cache_clear_cache();
        }
        if (function_exists('rocket_clean_domain')) {
            rocket_clean_domain();
        }
        
        // Force flush rewrite rules
        flush_rewrite_rules(true);
        
        // Remove all existing shortcode filters first
        global $shortcode_tags;
        $old_shortcodes = $shortcode_tags;
        
        // Clear all shortcode tags
        $shortcode_tags = array();
        
        // Re-add core WordPress shortcodes
        add_shortcode('gallery', 'gallery_shortcode');
        add_shortcode('playlist', 'wp_playlist_shortcode');
        add_shortcode('audio', 'wp_audio_shortcode');
        add_shortcode('video', 'wp_video_shortcode');
        add_shortcode('embed', 'wp_embed_handler');
        add_shortcode('caption', 'img_caption_shortcode');
        add_shortcode('wp_caption', 'img_caption_shortcode');
        
        // Re-register our shortcodes
        // REMOVED: Old individual shortcode registrations
        // Now using unified ML system only
        
        // Update version to force refresh on next load
        update_option('ml_image_sets_version', time());
        
        // Clear any remaining caches
        wp_cache_flush();
    }
    
    /**
     * Create image sets tables
     */
    public static function create_tables() {
        global $wpdb;
        
        // Only create tables once
        if (get_option('ml_image_sets_tables_created')) {
            return;
        }
        
        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        
        // Image Sets table
        $image_sets_table = $wpdb->prefix . 'mlocation_image_sets';
        
        $sql1 = "CREATE TABLE {$image_sets_table} (
            id int(11) unsigned NOT NULL AUTO_INCREMENT,
            set_name varchar(100) NOT NULL,
            description text,
            usage_count int(11) DEFAULT 0,
            created datetime DEFAULT CURRENT_TIMESTAMP,
            modified datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY idx_set_name (set_name),
            KEY idx_usage_count (usage_count)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";
        
        dbDelta($sql1);
        
        // Images table
        $images_table = $wpdb->prefix . 'mlocation_images';
        
        $sql2 = "CREATE TABLE {$images_table} (
            id int(11) unsigned NOT NULL AUTO_INCREMENT,
            set_id int(11) unsigned NOT NULL,
            image_url varchar(500) NOT NULL,
            image_alt varchar(255) DEFAULT '',
            image_title varchar(255) DEFAULT '',
            file_size int(11) DEFAULT 0,
            mime_type varchar(100) DEFAULT '',
            sort_order int(11) DEFAULT 0,
            created datetime DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY idx_set_id (set_id),
            KEY idx_sort_order (sort_order),
            FOREIGN KEY (set_id) REFERENCES {$image_sets_table}(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";
        
        dbDelta($sql2);
        
        // Check if tables were created successfully
        $sets_exists = $wpdb->get_var("SHOW TABLES LIKE '{$image_sets_table}'");
        $images_exists = $wpdb->get_var("SHOW TABLES LIKE '{$images_table}'");
        
        if ($sets_exists && $images_exists) {
            update_option('ml_image_sets_tables_created', true);
            
            // Insert some default image sets to get users started
            self::insert_default_image_sets();
            
            // Force refresh shortcodes after creating tables
            self::force_refresh();
        }
    }
    
    /**
     * Insert default image sets for common use cases
     */
    private static function insert_default_image_sets() {
        global $wpdb;
        
        $defaults = array(
            'wedding-venue' => 'Wedding venue gallery images',
            'photographer-action' => 'Photographer in action shots',
            'portfolio-samples' => 'Portfolio sample images',
            'team-photos' => 'Team member photos',
            'location-exterior' => 'Building/location exterior shots'
        );
        
        $table_name = $wpdb->prefix . 'mlocation_image_sets';
        
        foreach ($defaults as $set_name => $description) {
            $wpdb->insert(
                $table_name,
                array(
                    'set_name' => $set_name,
                    'description' => $description,
                    'usage_count' => 0
                )
            );
            
            // Add sample image for photographer-action set
            if ($set_name === 'photographer-action') {
                $set_id = $wpdb->insert_id;
                $images_table = $wpdb->prefix . 'mlocation_images';
                
                $wpdb->insert(
                    $images_table,
                    array(
                        'set_id' => $set_id,
                        'image_url' => 'https://via.placeholder.com/600x400/FF6B6B/FFFFFF?text=Sample+Photographer+Image',
                        'image_alt' => 'Sample photographer in action',
                        'image_title' => 'Professional photographer capturing moments',
                        'file_size' => 50000,
                        'mime_type' => 'image/jpeg',
                        'sort_order' => 1
                    )
                );
            }
        }
    }
    
    /**
     * Force database reset for testing
     */
    public static function force_database_reset() {
        global $wpdb;
        
        // Drop existing tables
        $sets_table = $wpdb->prefix . 'mlocation_image_sets';
        $images_table = $wpdb->prefix . 'mlocation_images';
        
        $wpdb->query("DROP TABLE IF EXISTS {$images_table}");
        $wpdb->query("DROP TABLE IF EXISTS {$sets_table}");
        
        // Remove the option so tables will be recreated
        delete_option('ml_image_sets_tables_created');
        
        // Recreate tables with sample data
        self::create_tables();
    }
    
    /**
     * Get all image sets
     */
    public static function get_all_image_sets() {
        global $wpdb;
        
        $sets_table = $wpdb->prefix . 'mlocation_image_sets';
        $images_table = $wpdb->prefix . 'mlocation_images';
        
        $results = $wpdb->get_results("
            SELECT s.*, COUNT(i.id) as image_count 
            FROM {$sets_table} s 
            LEFT JOIN {$images_table} i ON s.id = i.set_id 
            GROUP BY s.id 
            ORDER BY s.usage_count DESC, s.set_name ASC
        ");
        
        $image_sets = array();
        foreach ($results as $row) {
            $image_sets[] = array(
                'id' => $row->id,
                'set_name' => $row->set_name,
                'description' => $row->description,
                'usage_count' => $row->usage_count,
                'image_count' => $row->image_count,
                'created' => $row->created
            );
        }
        
        return $image_sets;
    }
    
    /**
     * Get images for a specific set
     */
    public static function get_set_images($set_id) {
        global $wpdb;
        
        $images_table = $wpdb->prefix . 'mlocation_images';
        
        return $wpdb->get_results($wpdb->prepare(
            "SELECT * FROM {$images_table} WHERE set_id = %d ORDER BY sort_order ASC, id ASC",
            $set_id
        ));
    }
    
    /**
     * Add new image set
     */
    public static function add_image_set($set_name, $description = '') {
        global $wpdb;
        
        $set_name = sanitize_text_field($set_name);
        $description = sanitize_textarea_field($description);
        
        if (empty($set_name)) {
            return false;
        }
        
        // Clean set name for shortcode usage
        $set_name = strtolower(preg_replace('/[^a-zA-Z0-9\-_]/', '-', $set_name));
        $set_name = preg_replace('/-+/', '-', $set_name);
        $set_name = trim($set_name, '-');
        
        $table_name = $wpdb->prefix . 'mlocation_image_sets';
        
        $result = $wpdb->insert(
            $table_name,
            array(
                'set_name' => $set_name,
                'description' => $description,
                'usage_count' => 0
            )
        );
        
        return $result !== false ? $wpdb->insert_id : false;
    }
    
    /**
     * Update image set name/description
     */
    public static function update_image_set($id, $set_name, $description = '') {
        global $wpdb;
        
        $id = intval($id);
        $set_name = sanitize_text_field($set_name);
        $description = sanitize_textarea_field($description);
        
        if ($id <= 0 || empty($set_name)) {
            return false;
        }
        
        // Clean set name
        $set_name = strtolower(preg_replace('/[^a-zA-Z0-9\-_]/', '-', $set_name));
        $set_name = preg_replace('/-+/', '-', $set_name);
        $set_name = trim($set_name, '-');
        
        $table_name = $wpdb->prefix . 'mlocation_image_sets';
        
        $result = $wpdb->update(
            $table_name,
            array(
                'set_name' => $set_name,
                'description' => $description
            ),
            array('id' => $id)
        );
        
        return $result !== false;
    }
    
    /**
     * Delete image set and all its images
     */
    public static function delete_image_set($id) {
        global $wpdb;
        
        $id = intval($id);
        if ($id <= 0) {
            return false;
        }
        
        // Delete all images first (handled by foreign key cascade)
        $sets_table = $wpdb->prefix . 'mlocation_image_sets';
        
        $result = $wpdb->delete(
            $sets_table,
            array('id' => $id),
            array('%d')
        );
        
        return $result !== false;
    }
    
    /**
     * Add image to set
     */
    public static function add_image_to_set($set_id, $image_url, $image_alt = '', $image_title = '', $file_size = 0, $mime_type = '') {
        global $wpdb;
        
        $set_id = intval($set_id);
        $image_url = esc_url_raw($image_url);
        $image_alt = sanitize_text_field($image_alt);
        $image_title = sanitize_text_field($image_title);
        $file_size = intval($file_size);
        $mime_type = sanitize_text_field($mime_type);
        
        if ($set_id <= 0 || empty($image_url)) {
            return false;
        }
        
        // Get next sort order
        $images_table = $wpdb->prefix . 'mlocation_images';
        $max_order = $wpdb->get_var($wpdb->prepare(
            "SELECT MAX(sort_order) FROM {$images_table} WHERE set_id = %d",
            $set_id
        ));
        $sort_order = ($max_order ? $max_order : 0) + 1;
        
        $result = $wpdb->insert(
            $images_table,
            array(
                'set_id' => $set_id,
                'image_url' => $image_url,
                'image_alt' => $image_alt,
                'image_title' => $image_title,
                'file_size' => $file_size,
                'mime_type' => $mime_type,
                'sort_order' => $sort_order
            )
        );
        
        return $result !== false ? $wpdb->insert_id : false;
    }
    
    /**
     * Delete single image from set
     */
    public static function delete_image($image_id) {
        global $wpdb;
        
        $image_id = intval($image_id);
        if ($image_id <= 0) {
            return false;
        }
        
        $images_table = $wpdb->prefix . 'mlocation_images';
        
        $result = $wpdb->delete(
            $images_table,
            array('id' => $image_id),
            array('%d')
        );
        
        return $result !== false;
    }
    
    /**
     * Get random image from set for location-based variation
     */
    public static function get_random_image($set_name, $location_identifier = '') {
        global $wpdb;
        
        $set_name = sanitize_text_field($set_name);
        $sets_table = $wpdb->prefix . 'mlocation_image_sets';
        $images_table = $wpdb->prefix . 'mlocation_images';
        
        // Get set ID
        $set = $wpdb->get_row($wpdb->prepare(
            "SELECT id FROM {$sets_table} WHERE set_name = %s",
            $set_name
        ));
        
        if (!$set) {
            return null;
        }
        
        // Get all images in set
        $images = $wpdb->get_results($wpdb->prepare(
            "SELECT * FROM {$images_table} WHERE set_id = %d ORDER BY sort_order ASC",
            $set->id
        ));
        
        if (empty($images)) {
            return null;
        }
        
        // Use location identifier to seed randomization for consistency
        // Same location will always get same image, but different locations get different images
        if (!empty($location_identifier)) {
            $seed = crc32($set_name . $location_identifier);
            mt_srand($seed);
            $index = mt_rand(0, count($images) - 1);
            mt_srand(); // Reset to random seed
        } else {
            $index = array_rand($images);
        }
        
        // Increment usage count
        $wpdb->query($wpdb->prepare(
            "UPDATE {$sets_table} SET usage_count = usage_count + 1 WHERE id = %d",
            $set->id
        ));
        
        return $images[$index];
    }
    
    
    /**
     * Get current location context for consistent image selection
     */
    private static function get_current_location_context() {
        $context = '';
        
        // Check for subdomain
        $host = $_SERVER['HTTP_HOST'] ?? '';
        if ($host) {
            $parts = explode('.', $host);
            if (count($parts) > 2) {
                $context .= $parts[0]; // Subdomain
            }
        }
        
        // Check for [NAME] replacement in current page
        global $post;
        if ($post && isset($post->post_title)) {
            // Extract location from title if it follows pattern
            if (preg_match('/^([A-Za-z\s]+)\s+/', $post->post_title, $matches)) {
                $context .= strtolower(trim($matches[1]));
            }
        }
        
        // Check for URL parameters or query vars
        $location_param = get_query_var('location') ?: ($_GET['location'] ?? '');
        if ($location_param) {
            $context .= strtolower($location_param);
        }
        
        return $context ?: 'default';
    }
    
    
    /**
     * Process shortcodes specifically for Elementor
     */
    public static function process_elementor_shortcodes($content) {
        // First, convert our gallery shortcodes to WordPress shortcodes
        $content = self::convert_gallery_shortcodes($content);
        
        // Then process all shortcodes to render them
        $content = do_shortcode($content);
        
        return $content;
    }
    
    /**
     * Convert [gallery-set-name] to [ml_gallery set="set-name"]
     */
    public static function convert_gallery_shortcodes($content) {
        // Pattern to match [gallery-set-name] and [images-set-name]
        $pattern = '/\[(gallery|images)-([a-zA-Z0-9\-_]+)([^\]]*)\]/';
        
        return preg_replace_callback($pattern, function($matches) {
            $shortcode_type = $matches[1]; // 'gallery' or 'images'
            $set_name = $matches[2]; // 'photographer-action'
            $extra_atts = trim($matches[3]); // any additional attributes
            
            // Convert to internal shortcode format
            $ml_shortcode = 'ml_' . $shortcode_type;
            $new_shortcode = '[' . $ml_shortcode . ' set="' . $set_name . '"' . $extra_atts . ']';
            
            return $new_shortcode;
        }, $content);
    }
    
    /**
     * Render gallery shortcode
     */
    public static function render_gallery_shortcode($atts, $content = null, $tag = '') {
        try {
            // Extract attributes
            $atts = shortcode_atts(array(
                'set' => '',
                'width' => '',
                'height' => '',
                'class' => 'ml-random-image',
                'style' => '',
                'alt' => '',
                'title' => ''
            ), $atts, $tag);
            
            $set_name = $atts['set'];
            
            if (empty($set_name)) {
                return '<div style="background: orange; color: white; padding: 10px; margin: 10px 0;">DEBUG: No set name provided for shortcode</div>';
            }
            
            // Check if tables exist before trying to query
            global $wpdb;
            $sets_table = $wpdb->prefix . 'mlocation_image_sets';
            $table_exists = $wpdb->get_var("SHOW TABLES LIKE '{$sets_table}'");
            
            if (!$table_exists) {
                return '<div style="background: red; color: white; padding: 10px; margin: 10px 0;">DEBUG: Database tables not found. Set: ' . esc_html($set_name) . '</div>';
            }
            
            // Get current location context for consistent randomization
            $location_identifier = self::get_current_location_context();
            
            // Get random image with error handling
            $image = self::get_random_image($set_name, $location_identifier);
            
            if (!$image) {
                return '<div style="background: blue; color: white; padding: 10px; margin: 10px 0;">DEBUG: No image found for set: ' . esc_html($set_name) . '</div>';
            }
        } catch (Exception $e) {
            return '<div style="background: red; color: white; padding: 10px; margin: 10px 0;">ERROR: ' . esc_html($e->getMessage()) . '</div>';
        }
        
        // Use image's alt and title if not provided
        if (empty($atts['alt'])) {
            $atts['alt'] = $image->image_alt;
        }
        if (empty($atts['title'])) {
            $atts['title'] = $image->image_title;
        }
        
        // Build image HTML
        $img_attributes = array();
        $img_attributes[] = 'src="' . esc_url($image->image_url) . '"';
        $img_attributes[] = 'alt="' . esc_attr($atts['alt']) . '"';
        
        if (!empty($atts['title'])) {
            $img_attributes[] = 'title="' . esc_attr($atts['title']) . '"';
        }
        
        if (!empty($atts['width'])) {
            $img_attributes[] = 'width="' . esc_attr($atts['width']) . '"';
        }
        
        if (!empty($atts['height'])) {
            $img_attributes[] = 'height="' . esc_attr($atts['height']) . '"';
        }
        
        if (!empty($atts['class'])) {
            $img_attributes[] = 'class="' . esc_attr($atts['class']) . '"';
        }
        
        if (!empty($atts['style'])) {
            $img_attributes[] = 'style="' . esc_attr($atts['style']) . '"';
        }
        
        return '<img ' . implode(' ', $img_attributes) . ' />';
    }
    
    /**
     * Get statistics
     */
    public static function get_statistics() {
        global $wpdb;
        
        $sets_table = $wpdb->prefix . 'mlocation_image_sets';
        $images_table = $wpdb->prefix . 'mlocation_images';
        
        $total_sets = $wpdb->get_var("SELECT COUNT(*) FROM {$sets_table}");
        $total_images = $wpdb->get_var("SELECT COUNT(*) FROM {$images_table}");
        $most_used = $wpdb->get_row("SELECT set_name, usage_count FROM {$sets_table} ORDER BY usage_count DESC LIMIT 1");
        
        // Calculate total file size
        $total_size = $wpdb->get_var("SELECT SUM(file_size) FROM {$images_table}");
        $total_size_mb = $total_size ? round($total_size / (1024 * 1024), 2) : 0;
        
        return array(
            'total_sets' => $total_sets,
            'total_images' => $total_images,
            'total_size_mb' => $total_size_mb,
            'most_used_set' => $most_used ? $most_used->set_name : '',
            'most_used_count' => $most_used ? $most_used->usage_count : 0
        );
    }
    
    /**
     * AJAX handler for adding image sets
     */
    public static function ajax_add_image_set() {
        // Check nonce
        if (!wp_verify_nonce($_POST['nonce'], 'ml_image_sets')) {
            wp_die('Security check failed');
        }
        
        // Check permissions
        if (!current_user_can('manage_options')) {
            wp_send_json_error('Insufficient permissions');
        }
        
        $set_name = $_POST['set_name'] ?? '';
        $description = $_POST['description'] ?? '';
        
        $set_id = self::add_image_set($set_name, $description);
        
        if ($set_id) {
            wp_send_json_success(array(
                'message' => 'Image set created successfully',
                'set_id' => $set_id
            ));
        } else {
            wp_send_json_error('Failed to create image set. Name may already exist.');
        }
    }
    
    /**
     * AJAX handler for deleting image sets
     */
    public static function ajax_delete_image_set() {
        // Check nonce
        if (!wp_verify_nonce($_POST['nonce'], 'ml_image_sets')) {
            wp_die('Security check failed');
        }
        
        // Check permissions
        if (!current_user_can('manage_options')) {
            wp_send_json_error('Insufficient permissions');
        }
        
        $id = intval($_POST['id'] ?? 0);
        
        if (self::delete_image_set($id)) {
            wp_send_json_success(array('message' => 'Image set deleted successfully'));
        } else {
            wp_send_json_error('Failed to delete image set');
        }
    }
    
    /**
     * AJAX handler for uploading images
     */
    public static function ajax_upload_images() {
        // Check nonce
        if (!wp_verify_nonce($_POST['nonce'], 'ml_image_sets')) {
            wp_die('Security check failed');
        }
        
        // Check permissions
        if (!current_user_can('manage_options')) {
            wp_send_json_error('Insufficient permissions');
        }
        
        $set_id = intval($_POST['set_id'] ?? 0);
        
        if (!$set_id || empty($_FILES['images'])) {
            wp_send_json_error('Invalid request');
        }
        
        // Handle multiple file uploads
        $files = $_FILES['images'];
        $uploaded_count = 0;
        $errors = array();
        
        // Rearrange files array for easier processing
        $file_ary = array();
        $file_count = is_array($files['name']) ? count($files['name']) : 1;
        $file_keys = array_keys($files);
        
        for ($i = 0; $i < $file_count; $i++) {
            foreach ($file_keys as $key) {
                $file_ary[$i][$key] = is_array($files[$key]) ? $files[$key][$i] : $files[$key];
            }
        }
        
        require_once ABSPATH . 'wp-admin/includes/file.php';
        require_once ABSPATH . 'wp-admin/includes/image.php';
        require_once ABSPATH . 'wp-admin/includes/media.php';
        
        foreach ($file_ary as $file) {
            if ($file['error'] !== UPLOAD_ERR_OK) {
                $errors[] = 'Upload error for ' . $file['name'];
                continue;
            }
            
            // Validate file type
            $allowed_types = array('image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp');
            if (!in_array($file['type'], $allowed_types)) {
                $errors[] = $file['name'] . ' is not an allowed image type';
                continue;
            }
            
            // Upload file
            $upload = wp_handle_upload($file, array('test_form' => false));
            
            if (isset($upload['error'])) {
                $errors[] = $upload['error'];
                continue;
            }
            
            // Add to database
            $image_id = self::add_image_to_set(
                $set_id,
                $upload['url'],
                pathinfo($file['name'], PATHINFO_FILENAME),
                pathinfo($file['name'], PATHINFO_FILENAME),
                $file['size'],
                $file['type']
            );
            
            if ($image_id) {
                $uploaded_count++;
            } else {
                $errors[] = 'Failed to save ' . $file['name'] . ' to database';
            }
        }
        
        if ($uploaded_count > 0) {
            wp_send_json_success(array(
                'message' => "{$uploaded_count} images uploaded successfully",
                'uploaded_count' => $uploaded_count,
                'errors' => $errors
            ));
        } else {
            wp_send_json_error('No images were uploaded. Errors: ' . implode(', ', $errors));
        }
    }
    
    /**
     * AJAX handler for deleting single image
     */
    public static function ajax_delete_single_image() {
        // Check nonce
        if (!wp_verify_nonce($_POST['nonce'], 'ml_image_sets')) {
            wp_die('Security check failed');
        }
        
        // Check permissions
        if (!current_user_can('manage_options')) {
            wp_send_json_error('Insufficient permissions');
        }
        
        $image_id = intval($_POST['image_id'] ?? 0);
        
        if (self::delete_image($image_id)) {
            wp_send_json_success(array('message' => 'Image deleted successfully'));
        } else {
            wp_send_json_error('Failed to delete image');
        }
    }
    
    // REMOVED: Old individual shortcode registration functions
    // All image galleries now use [ml=gallery"name"] format only
    
    
    /**
     * AJAX handler to force clear all caches
     */
    public static function ajax_force_clear_cache() {
        // Check permissions
        if (!current_user_can('manage_options')) {
            wp_send_json_error('Insufficient permissions');
        }
        
        // Force clear everything
        self::force_refresh();
        
        // NUCLEAR CACHE CLEARING for debugging
        global $wpdb;
        
        // 1. Clear ALL WordPress transients
        $wpdb->query("DELETE FROM {$wpdb->options} WHERE option_name LIKE '_transient_%' OR option_name LIKE '_site_transient_%'");
        
        // 2. Clear post content cache
        if (function_exists('wp_cache_delete_group')) {
            wp_cache_delete_group('posts');
            wp_cache_delete_group('post_meta');
            wp_cache_delete_group('terms');
            wp_cache_delete_group('users');
        }
        
        // 3. Clear WordPress cache
        if (function_exists('wp_cache_flush')) {
            wp_cache_flush();
        }
        
        // 4. Clear any local site cache (Local by Flywheel)
        if (function_exists('wp_cache_delete')) {
            wp_cache_delete('alloptions', 'options');
        }
        
        // 5. Clear Elementor cache aggressively
        if (class_exists('\Elementor\Plugin')) {
            \Elementor\Plugin::$instance->posts_css_manager->clear_cache();
            \Elementor\Plugin::$instance->files_manager->clear_cache();
            if (method_exists(\Elementor\Plugin::$instance, 'widgets_manager')) {
                \Elementor\Plugin::$instance->widgets_manager->ajax_render_widget();
            }
        }
        
        // 6. Clear opcache if available
        if (function_exists('opcache_reset')) {
            opcache_reset();
        }
        
        // 7. Force WordPress to rebuild rewrite rules
        flush_rewrite_rules();
        
        wp_send_json_success('NUCLEAR cache clear completed - all caches destroyed');
    }
    
    /**
     * AJAX handler for updating image set name
     */
    public static function ajax_update_image_set_name() {
        // Check nonce
        if (!wp_verify_nonce($_POST['nonce'], 'ml_image_sets')) {
            wp_die('Security check failed');
        }
        
        // Check permissions
        if (!current_user_can('manage_options')) {
            wp_send_json_error('Insufficient permissions');
        }
        
        $id = intval($_POST['id'] ?? 0);
        $set_name = $_POST['set_name'] ?? '';
        $description = $_POST['description'] ?? '';
        
        if (self::update_image_set($id, $set_name, $description)) {
            wp_send_json_success(array('message' => 'Image set updated successfully'));
        } else {
            wp_send_json_error('Failed to update image set');
        }
    }
}

// Initialize the image sets system
MultiLocations_ImageSets::init();