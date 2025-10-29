<?php
/**
 * Town-Specific Image Management System
 * 
 * Provides town-dependent image collections with random selection
 * Replaces the generic auto-duplication system with proper town-specific management
 * 
 * @package MultiLocations
 * @since 3.2.3
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

class MultiLocations_TownImages {
    
    /**
     * Initialize town image system
     */
    public static function init() {
        // Register shortcodes
        add_shortcode('town-image', array(__CLASS__, 'town_image_shortcode'));
        add_shortcode('town-image-random', array(__CLASS__, 'town_image_random_shortcode'));
        
        // Register numbered image shortcodes
        add_shortcode('town-image1', array(__CLASS__, 'town_image1_shortcode'));
        add_shortcode('town-image2', array(__CLASS__, 'town_image2_shortcode'));
        add_shortcode('town-image3', array(__CLASS__, 'town_image3_shortcode'));
        add_shortcode('town-image4', array(__CLASS__, 'town_image4_shortcode'));
        add_shortcode('town-image5', array(__CLASS__, 'town_image5_shortcode'));
        
        // Admin hooks
        add_action('admin_enqueue_scripts', array(__CLASS__, 'enqueue_admin_scripts'));
        add_action('wp_ajax_ml_get_town_images', array(__CLASS__, 'ajax_get_town_images'));
        add_action('wp_ajax_ml_validate_image_sizes', array(__CLASS__, 'ajax_validate_image_sizes'));
        
        // Frontend hooks
        add_action('wp_enqueue_scripts', array(__CLASS__, 'enqueue_frontend_scripts'));
    }
    
    /**
     * Main [town-image] shortcode - returns random image from current town
     */
    public static function town_image_shortcode($atts) {
        $atts = shortcode_atts(array(
            'class' => 'town-image',
            'alt' => '',
            'size' => 'full',
            'seed' => 'page', // 'page', 'random', or specific number for consistency
        ), $atts);
        
        $current_town = self::get_current_town();
        if (!$current_town) {
            return self::get_fallback_image($atts);
        }
        
        $town_images = self::get_town_images($current_town['id']);
        if (empty($town_images)) {
            return self::get_fallback_image($atts);
        }
        
        // Get consistent random image based on seed
        $selected_image = self::select_image_by_seed($town_images, $atts['seed']);
        
        
        return self::render_image($selected_image, $current_town, $atts);
    }
    
    /**
     * [town-image-random] shortcode - truly random each time
     */
    public static function town_image_random_shortcode($atts) {
        $atts['seed'] = 'random';
        return self::town_image_shortcode($atts);
    }
    
    /**
     * Numbered image shortcodes - display specific images by index
     */
    public static function town_image1_shortcode($atts) {
        return self::town_image_numbered_shortcode($atts, 1);
    }
    
    public static function town_image2_shortcode($atts) {
        return self::town_image_numbered_shortcode($atts, 2);
    }
    
    public static function town_image3_shortcode($atts) {
        return self::town_image_numbered_shortcode($atts, 3);
    }
    
    public static function town_image4_shortcode($atts) {
        return self::town_image_numbered_shortcode($atts, 4);
    }
    
    public static function town_image5_shortcode($atts) {
        return self::town_image_numbered_shortcode($atts, 5);
    }
    
    /**
     * Helper function for numbered image shortcodes
     */
    private static function town_image_numbered_shortcode($atts, $image_number) {
        $atts = shortcode_atts(array(
            'class' => "town-image town-image-$image_number",
            'alt' => '',
            'size' => 'full',
        ), $atts);
        
        $current_town = self::get_current_town();
        if (!$current_town) {
            return self::get_fallback_image($atts);
        }
        
        $town_images = self::get_town_images($current_town['id']);
        if (empty($town_images)) {
            return self::get_fallback_image($atts);
        }
        
        // Select specific image by index (1-based to 0-based conversion)
        $index = $image_number - 1;
        
        if ($index >= count($town_images)) {
            // If requested image number doesn't exist, cycle back to beginning
            $index = $index % count($town_images);
        }
        
        $selected_image = $town_images[$index];
        
        
        return self::render_image($selected_image, $current_town, $atts);
    }
    
    /**
     * Get current town context from URL (adapts to subdomain or page mode)
     */
    public static function get_current_town() {
        global $wpdb;
        
        // Skip during admin or if no HTTP_HOST/REQUEST_URI
        if (is_admin() || !isset($_SERVER['HTTP_HOST']) || !isset($_SERVER['REQUEST_URI'])) {
            return false;
        }
        
        // Static variable to ensure we only log traffic once per page load
        static $traffic_logged = false;
        
        // Load URL generator factory to determine mode
        require_once __DIR__ . '/url-generator-factory.php';
        $mode = MultiLocations_UrlGeneratorFactory::get_current_mode();
        
        
        $town_slug = null;
        
        if ($mode === 'page') {
            // Page mode: Parse URL path like /belfast-castle-wedding-photography/
            $url_from_browser = "http://" . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI'];
            $site_url = get_site_url();
            $get_replaced_path = str_replace($site_url, '', $url_from_browser);
            
            // Remove query parameters
            $get_replaced_path = parse_url($get_replaced_path, PHP_URL_PATH) ?: $get_replaced_path;
            $get_exploded_browser_path = array_values(array_filter(explode('/', $get_replaced_path)));
            
            // Check if this matches a town-service pattern (like belfast-castle-wedding-photography)
            if (count($get_exploded_browser_path) == 1) {
                $full_path = $get_exploded_browser_path[0];
                
                // Match same pattern as page-url-handler.php - get all template slugs dynamically
                $template_slugs = array();
                $templates = get_posts(array(
                    'post_type' => 'template_content',
                    'post_status' => 'publish',
                    'posts_per_page' => -1
                ));
                
                foreach ($templates as $template) {
                    $template_slugs[] = preg_quote($template->post_name, '/');
                }
                
                // If we have templates, create dynamic pattern
                if (!empty($template_slugs)) {
                    $services_pattern = implode('|', $template_slugs);
                    if (preg_match('/^([a-z0-9-]+)-(' . $services_pattern . ')$/', $full_path, $matches)) {
                        $town_slug = $matches[1];
                    }
                } else {
                    // Fallback to hardcoded services if no templates exist
                    if (preg_match('/^([a-z0-9-]+)-(wedding-photography|wedding-videographer|professional-services|event-venues)$/', $full_path, $matches)) {
                        $town_slug = $matches[1];
                    }
                }
            }
        } else {
            // Subdomain mode: Parse subdomain like belfast-castle.yourdomain.com
            $host = $_SERVER['HTTP_HOST'];
            $subdomain = explode('.', $host)[0];
            $town_slug = sanitize_title($subdomain);
        }
        
        // If we found a town slug, look it up in the database
        if ($town_slug) {
            $town = $wpdb->get_row($wpdb->prepare("
                SELECT t.*, c.country_name, co.county_name 
                FROM {$wpdb->prefix}mlocation_town t
                LEFT JOIN {$wpdb->prefix}mlocation_country c ON t.country_id = c.id
                LEFT JOIN {$wpdb->prefix}mlocation_county co ON t.county_id = co.id
                WHERE t.slug = %s OR LOWER(t.town_name) = %s
            ", $town_slug, strtolower($town_slug)), ARRAY_A);
            
            if ($town) {
                
                // Log traffic hit only once per page load when town is successfully detected
                if (!$traffic_logged) {
                    self::log_location_traffic($town, $town_slug);
                    $traffic_logged = true;
                }
            } else {
            }
            
            return $town;
        }
        
        
        return false;
    }
    
    /**
     * Get all images for a specific town
     */
    public static function get_town_images($town_id) {
        global $wpdb;
        
        $images = $wpdb->get_results($wpdb->prepare("
            SELECT * FROM {$wpdb->prefix}mlocation_images 
            WHERE town_id = %d AND status = 1
            ORDER BY created DESC
        ", $town_id), ARRAY_A);
        
        $count = is_array($images) ? count($images) : 0;
        
        if ($count === 0) {
            // Check if there are any images for this town regardless of status
            $all_images = $wpdb->get_results($wpdb->prepare("
                SELECT id, status, file_name FROM {$wpdb->prefix}mlocation_images 
                WHERE town_id = %d
            ", $town_id), ARRAY_A);
            
            $total_count = is_array($all_images) ? count($all_images) : 0;
            
            if ($total_count > 0) {
                foreach ($all_images as $img) {
                    $status = $img['status'] ?? 'NULL';
                }
            }
        }
        
        return $images ?: array();
    }
    
    /**
     * Select image based on seed for consistency
     */
    private static function select_image_by_seed($images, $seed) {
        if (empty($images)) {
            return null;
        }
        
        if ($seed === 'random') {
            // Truly random selection
            return $images[array_rand($images)];
        }
        
        if ($seed === 'page') {
            // Consistent per page - use current URL as seed
            $page_seed = crc32($_SERVER['REQUEST_URI'] ?? '');
        } elseif (is_numeric($seed)) {
            // Use provided number as seed
            $page_seed = intval($seed);
        } else {
            // Use string as seed
            $page_seed = crc32($seed);
        }
        
        // Select image consistently based on seed
        $index = abs($page_seed) % count($images);
        return $images[$index];
    }
    
    /**
     * Render image HTML with proper attributes
     */
    private static function render_image($image, $town, $atts) {
        if (!$image) {
            return self::get_fallback_image($atts);
        }
        
        // Generate smart alt text
        if (!empty($atts['alt'])) {
            // User provided alt text - process location replacements
            $replacements = array(
                '[TOWN]' => $town['town_name'],
                '[NAME]' => $town['town_name'], 
                '{TOWN}' => $town['town_name'],
                '{NAME}' => $town['town_name'],
                '[COUNTY]' => $town['county_name'] ?? '',
                '[COUNTRY]' => $town['country_name'] ?? '',
                '{COUNTY}' => $town['county_name'] ?? '',
                '{COUNTRY}' => $town['country_name'] ?? ''
            );
            
            $alt_text = str_replace(array_keys($replacements), array_values($replacements), $atts['alt']);
        } else {
            // Generate smart alt text from filename + town
            $filename = $image['file_title'] ?: $image['file_name'];
            $clean_filename = self::generate_smart_alt_text($filename, $town['town_name']);
            $alt_text = $clean_filename;
        }
        
        // Build image HTML
        $html = sprintf(
            '<img src="%s" alt="%s" class="%s" data-town-id="%d" data-image-id="%d">',
            esc_url($image['file_path']),
            esc_attr($alt_text),
            esc_attr($atts['class']),
            intval($town['id']),
            intval($image['id'])
        );
        
        return $html;
    }
    
    /**
     * Generate smart alt text from filename and town name
     */
    private static function generate_smart_alt_text($filename, $town_name) {
        // Remove file extension
        $clean_name = preg_replace('/\.[^.]+$/', '', $filename);
        
        // Replace hyphens and underscores with spaces
        $clean_name = str_replace(array('-', '_'), ' ', $clean_name);
        
        // Convert to title case and clean up
        $clean_name = ucwords(strtolower($clean_name));
        
        // Remove common file naming patterns
        $clean_name = preg_replace('/\b(IMG|DSC|DSCN|P|Photo|Image|Picture)\b\s*\d*/i', '', $clean_name);
        $clean_name = trim(preg_replace('/\s+/', ' ', $clean_name));
        
        // If we have meaningful content, use it with town name
        if (strlen($clean_name) > 2 && !is_numeric($clean_name)) {
            return $clean_name . ' in ' . $town_name;
        }
        
        // Fallback to generic description
        return 'Wedding photography in ' . $town_name;
    }
    
    /**
     * Get fallback image when no town images available (hierarchical fallback)
     */
    private static function get_fallback_image($atts) {
        // Try hierarchical fallback system: Town → County → Country → Default
        $fallback_url = null;
        $fallback_type = 'default';
        
        // Try town level placeholder first
        $town_placeholder = get_option('ml_placeholder_image_town', '');
        if (!empty($town_placeholder)) {
            $fallback_url = $town_placeholder;
            $fallback_type = 'town';
        } else {
            // Try county level placeholder
            $county_placeholder = get_option('ml_placeholder_image_county', '');
            if (!empty($county_placeholder)) {
                $fallback_url = $county_placeholder;
                $fallback_type = 'county';
            } else {
                // Try country level placeholder
                $country_placeholder = get_option('ml_placeholder_image_country', '');
                if (!empty($country_placeholder)) {
                    $fallback_url = $country_placeholder;
                    $fallback_type = 'country';
                }
            }
        }
        
        // Default fallback to plugin placeholder
        if (empty($fallback_url)) {
            $fallback_url = plugins_url('assets/images/placeholder-town.jpg', dirname(__FILE__));
            $fallback_type = 'default';
        }
        
        
        return sprintf(
            '<img src="%s" alt="%s" class="%s fallback-image fallback-%s">',
            esc_url($fallback_url),
            esc_attr($atts['alt'] ?: 'Town Image'),
            esc_attr($atts['class']),
            esc_attr($fallback_type)
        );
    }
    
    /**
     * Get image statistics for admin dashboard
     */
    public static function get_image_statistics() {
        global $wpdb;
        
        $stats = $wpdb->get_row("
            SELECT 
                COUNT(*) as total_images,
                COUNT(DISTINCT town_id) as towns_with_images,
                AVG(CHAR_LENGTH(file_description)) as avg_description_length
            FROM {$wpdb->prefix}mlocation_images 
            WHERE town_id IS NOT NULL AND status = 1
        ", ARRAY_A);
        
        $towns_total = $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}mlocation_town");
        
        return array_merge($stats, array(
            'towns_total' => $towns_total,
            'coverage_percentage' => $towns_total > 0 ? round(($stats['towns_with_images'] / $towns_total) * 100, 1) : 0
        ));
    }
    
    /**
     * Validate image sizes for consistency
     */
    public static function validate_image_sizes($town_id = null) {
        global $wpdb;
        
        $where_clause = $town_id ? $wpdb->prepare("AND town_id = %d", $town_id) : "";
        
        $images = $wpdb->get_results("
            SELECT file_path, town_id 
            FROM {$wpdb->prefix}mlocation_images 
            WHERE status = 1 {$where_clause}
        ", ARRAY_A);
        
        $size_groups = array();
        $issues = array();
        
        foreach ($images as $image) {
            $file_path = str_replace(home_url(), ABSPATH, $image['file_path']);
            
            if (file_exists($file_path)) {
                $size = getimagesize($file_path);
                if ($size) {
                    $dimension_key = $size[0] . 'x' . $size[1];
                    $size_groups[$dimension_key][] = $image;
                }
            } else {
                $issues[] = array(
                    'type' => 'missing_file',
                    'message' => 'File not found: ' . $image['file_path'],
                    'town_id' => $image['town_id']
                );
            }
        }
        
        // Check for size inconsistencies
        if (count($size_groups) > 1) {
            $issues[] = array(
                'type' => 'size_inconsistency',
                'message' => 'Images have different dimensions: ' . implode(', ', array_keys($size_groups)),
                'sizes' => $size_groups
            );
        }
        
        return array(
            'size_groups' => $size_groups,
            'issues' => $issues,
            'is_consistent' => count($size_groups) <= 1 && empty($issues)
        );
    }
    
    /**
     * AJAX: Get town images for admin interface
     */
    public static function ajax_get_town_images() {
        check_ajax_referer('ml_town_images_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error('Insufficient permissions');
        }
        
        $town_id = intval($_POST['town_id']);
        $images = self::get_town_images($town_id);
        
        wp_send_json_success($images);
    }
    
    /**
     * AJAX: Validate image sizes
     */
    public static function ajax_validate_image_sizes() {
        check_ajax_referer('ml_town_images_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error('Insufficient permissions');
        }
        
        $town_id = isset($_POST['town_id']) ? intval($_POST['town_id']) : null;
        $validation = self::validate_image_sizes($town_id);
        
        wp_send_json_success($validation);
    }
    
    /**
     * Enqueue admin scripts
     */
    public static function enqueue_admin_scripts($hook) {
        if (strpos($hook, 'edit-town') !== false || strpos($hook, 'location-settings') !== false) {
            wp_enqueue_script('ml-town-images-admin', 
                plugins_url('js/town-images-admin.js', dirname(__FILE__)), 
                array('jquery'), '3.2.3', true);
                
            wp_localize_script('ml-town-images-admin', 'mlTownImages', array(
                'ajaxurl' => admin_url('admin-ajax.php'),
                'nonce' => wp_create_nonce('ml_town_images_nonce')
            ));
        }
    }
    
    /**
     * Enqueue frontend scripts if needed
     */
    public static function enqueue_frontend_scripts() {
        // Only load if any town-image shortcode is used on page
        global $post;
        if ($post && (has_shortcode($post->post_content, 'town-image') || 
                     has_shortcode($post->post_content, 'town-image-random') ||
                     has_shortcode($post->post_content, 'town-image1') ||
                     has_shortcode($post->post_content, 'town-image2') ||
                     has_shortcode($post->post_content, 'town-image3') ||
                     has_shortcode($post->post_content, 'town-image4') ||
                     has_shortcode($post->post_content, 'town-image5'))) {
            wp_enqueue_script('ml-town-images-frontend', 
                plugins_url('js/town-images-frontend.js', dirname(__FILE__)), 
                array('jquery'), '3.2.3', true);
        }
    }
    
    /**
     * Get shortcode usage examples for documentation
     */
    public static function get_shortcode_examples() {
        return array(
            'basic' => array(
                'code' => '[town-image]',
                'description' => 'Display random image from current town (consistent per page)'
            ),
            'with_class' => array(
                'code' => '[town-image class="hero-image"]',
                'description' => 'Add custom CSS class to image'
            ),
            'with_alt' => array(
                'code' => '[town-image alt="Wedding venues in {TOWN}"]',
                'description' => 'Custom alt text with town placeholder (use {TOWN} not [TOWN])'
            ),
            'truly_random' => array(
                'code' => '[town-image-random]',
                'description' => 'New random image on each page load'
            ),
            'seeded' => array(
                'code' => '[town-image seed="123"]',
                'description' => 'Consistent image based on specific seed number'
            ),
            'numbered1' => array(
                'code' => '[town-image1]',
                'description' => 'Display the first image from current town'
            ),
            'numbered2' => array(
                'code' => '[town-image2]',
                'description' => 'Display the second image from current town'
            ),
            'numbered3' => array(
                'code' => '[town-image3]',
                'description' => 'Display the third image from current town'
            ),
            'numbered4' => array(
                'code' => '[town-image4]',
                'description' => 'Display the fourth image from current town'
            ),
            'numbered5' => array(
                'code' => '[town-image5]',
                'description' => 'Display the fifth image from current town'
            ),
            'numbered_with_class' => array(
                'code' => '[town-image2 class="gallery-thumb"]',
                'description' => 'Numbered image with custom CSS class'
            ),
            'numbered_with_alt' => array(
                'code' => '[town-image1 alt="Beautiful wedding venue in {TOWN}"]',
                'description' => 'Numbered image with custom alt text'
            )
        );
    }
    
    /**
     * Log traffic hit for location pages using the aggregated traffic system
     */
    private static function log_location_traffic($town, $service_slug = '') {
        // Skip if traffic logging is disabled
        $traffic_enabled = get_option('ml_traffic_logging_enabled', 1);
        if (!$traffic_enabled) {
            return;
        }
        
        
        // Use the existing admin traffic tracking system
        if (class_exists('MultiLocations_Admin')) {
            $admin = new MultiLocations_Admin();
            if (method_exists($admin, 'track_location_hit')) {
                $result = $admin->track_location_hit($town['id'], 'town');
                if ($result) {
                    ml_log("ML TRAFFIC LOG: Successfully logged hit for town {$town['town_name']} (ID: {$town['id']}) via admin system");
                } else {
                    ml_log("ML TRAFFIC ERROR: Failed to log traffic via admin system");
                }
            } else {
                // Fallback: Direct database approach using the correct structure
                self::track_location_hit_direct($town['id']);
            }
        } else {
            // Fallback: Direct database approach using the correct structure
            self::track_location_hit_direct($town['id']);
        }
    }
    
    /**
     * Direct traffic tracking fallback method
     */
    private static function track_location_hit_direct($location_id) {
        global $wpdb;
        
        // Prevent double-counting: Use static variable to track within same request
        static $tracked_locations = array();
        $tracking_key = $location_id . '_town'; // Always tracks towns
        
        if (isset($tracked_locations[$tracking_key])) {
            return false; // Already tracked this location in this request
        }
        
        // Mark this location as tracked for this request
        $tracked_locations[$tracking_key] = true;
        
        $table_name = $wpdb->prefix . 'mlocation_traffic_log';
        
        // Check if record exists
        $existing = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM {$table_name} WHERE location_id = %d AND location_type = 'town'",
            $location_id
        ));
        
        if ($existing) {
            // Update existing record: increment hits and update last_visit
            $result = $wpdb->update(
                $table_name,
                [
                    'hits' => $existing->hits + 1,
                    'last_visit' => current_time('mysql'),
                    'modified' => current_time('mysql')
                ],
                [
                    'location_id' => $location_id,
                    'location_type' => 'town'
                ]
            );
            
            if ($result !== false) {
                ml_log("ML TRAFFIC LOG: Updated existing record - Location {$location_id} now has " . ($existing->hits + 1) . " hits");
            } else {
                ml_log("ML TRAFFIC ERROR: Failed to update existing record - " . $wpdb->last_error);
            }
        } else {
            // Create new record
            $result = $wpdb->insert(
                $table_name,
                [
                    'location_id' => $location_id,
                    'location_type' => 'town',
                    'hits' => 1,
                    'last_visit' => current_time('mysql'),
                    'created' => current_time('mysql'),
                    'modified' => current_time('mysql')
                ]
            );
            
            if ($result !== false) {
                ml_log("ML TRAFFIC LOG: Created new record - Location {$location_id} first hit logged");
            } else {
                ml_log("ML TRAFFIC ERROR: Failed to create new record - " . $wpdb->last_error);
            }
        }
    }
}

// Initialize the town images system
MultiLocations_TownImages::init();