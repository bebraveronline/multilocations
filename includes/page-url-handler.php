<?php
/**
 * Page URL Handler
 * 
 * Handles URL routing and content serving for page-based location system
 */
// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}
class MultiLocations_PageUrlHandler {
    private $url_generator;
    private static $cached_templates = null;

    /**
     * Get all template_content posts with caching (performance optimization)
     */
    private function get_templates() {
        if (self::$cached_templates === null) {
            self::$cached_templates = get_posts(array(
                'post_type' => 'template_content',
                'post_status' => 'publish',
                'posts_per_page' => 100, // Reasonable limit instead of -1
                'orderby' => 'title',
                'order' => 'ASC'
            ));
        }
        return self::$cached_templates;
    }

    /**
     * Initialize URL handling
     */
    public static function init() {
        $instance = new self();
        // Register rewrite rules and query vars - use early priority to ensure they're registered first
        add_action('init', array($instance, 'add_rewrite_rules'), 1);
        add_filter('query_vars', array($instance, 'add_query_vars'), 1);
        add_action('init', array($instance, 'check_rewrite_rules'), 2);
        // Also try calling immediately for debugging
        $instance->add_rewrite_rules();
        // Use wp hook to catch all requests (template_redirect doesn't fire for 404s)
        add_action('wp', array($instance, 'handle_location_request'), 1);
    }
    public function __construct() {
        require_once __DIR__ . '/page-url-generator.php';
        $this->url_generator = new MultiLocations_PageUrlGenerator();
    }
    /**
     * Add rewrite rules for dynamic location URLs
     * Based on the working version's approach - generate content dynamically
     */
    public function add_rewrite_rules() {
        // Add multiple specific rewrite rules for OLD SCHEMA redirects: [service]/[town]/[county] -> [town]-[service]
        // Use specific patterns that WordPress will accept
        add_rewrite_rule(
            '^(wedding-photography)/([a-zA-Z0-9-]+)/([a-zA-Z0-9-]+)/?$',
            'index.php?ml_old_redirect=1&ml_template_slug=$matches[1]&ml_town_slug=$matches[2]&ml_county_slug=$matches[3]',
            'top'
        );
        add_rewrite_rule(
            '^(wedding-videographer)/([a-zA-Z0-9-]+)/([a-zA-Z0-9-]+)/?$',
            'index.php?ml_old_redirect=1&ml_template_slug=$matches[1]&ml_town_slug=$matches[2]&ml_county_slug=$matches[3]',
            'top'
        );
        add_rewrite_rule(
            '^(wedding-entertainment)/([a-zA-Z0-9-]+)/([a-zA-Z0-9-]+)/?$',
            'index.php?ml_old_redirect=1&ml_template_slug=$matches[1]&ml_town_slug=$matches[2]&ml_county_slug=$matches[3]',
            'top'
        );
        add_rewrite_rule(
            '^(professional-services)/([a-zA-Z0-9-]+)/([a-zA-Z0-9-]+)/?$',
            'index.php?ml_old_redirect=1&ml_template_slug=$matches[1]&ml_town_slug=$matches[2]&ml_county_slug=$matches[3]',
            'top'
        );
        add_rewrite_rule(
            '^(event-venues)/([a-zA-Z0-9-]+)/([a-zA-Z0-9-]+)/?$',
            'index.php?ml_old_redirect=1&ml_template_slug=$matches[1]&ml_town_slug=$matches[2]&ml_county_slug=$matches[3]',
            'top'
        );
        // Add rewrite rule for flat URLs: handle multi-word towns like belfast-castle
        add_rewrite_rule(
            '^([a-z0-9-]+)-(wedding-photography|wedding-videographer|wedding-entertainment|professional-services|event-venues)/?$',
            'index.php?ml_town_slug=$matches[1]&ml_post_name=$matches[2]',
            'top'
        );
    }
    /**
     * Add custom query variables
     */
    public function add_query_vars($vars) {
        $vars[] = 'ml_town_slug';
        $vars[] = 'ml_post_name';
        $vars[] = 'ml_post_type';
        $vars[] = 'ml_county_slug';
        $vars[] = 'ml_old_redirect';
        $vars[] = 'ml_template_slug';
        return $vars;
    }
    /**
     * Add location endpoint
     */
    public function add_location_endpoint() {
        add_rewrite_endpoint('location', EP_ROOT);
    }
    /**
     * Check if rewrite rules need to be flushed
     */
    public function check_rewrite_rules() {
        // Only flush rewrite rules when version changes (performance optimization)
        $current_version = get_option('ml_url_handler_version', '0');
        $new_version = '3.4'; // Increment this when URL routing changes

        // Only flush if version changed
        if (version_compare($current_version, $new_version, '<')) {
            flush_rewrite_rules(true);
            update_option('ml_url_handler_version', $new_version);
            error_log("MultiLocations: Flushed rewrite rules for version {$new_version}");
        }
    }
    /**
     * Handle location-based requests (based on working version approach)
     */
    public function handle_location_request() {
        global $wpdb;
        // Check for old schema redirect first
        if (get_query_var('ml_old_redirect')) {
            $this->handle_old_schema_redirect();
            return; // Exit early if redirect is handled
        }
        // Check if this is a rewrite rule match (query vars set by our rewrite rules)
        $town_slug = get_query_var('ml_town_slug');
        $post_name = get_query_var('ml_post_name');
        $old_redirect = get_query_var('ml_old_redirect');
        if ($town_slug && $post_name) {
            // Use rewrite rule data instead of URL parsing
            $this->handle_rewrite_match($town_slug, $post_name);
            return;
        }
        // Get the current URL using the working version's method
        $http_host = isset($_SERVER['HTTP_HOST']) ? sanitize_text_field(wp_unslash($_SERVER['HTTP_HOST'])) : '';
        $request_uri = isset($_SERVER['REQUEST_URI']) ? esc_url_raw(wp_unslash($_SERVER['REQUEST_URI'])) : '';
        $url_from_browser = "http://" . $http_host . $request_uri;
        $site_url = get_site_url();
        $get_replaced_path = str_replace($site_url, '', $url_from_browser);
        // Remove query parameters
        $get_replaced_path = parse_url($get_replaced_path, PHP_URL_PATH) ?: $get_replaced_path;
        $get_exploded_browser_path = array_values(array_filter(explode('/', $get_replaced_path)));
        // Quick check for old schema redirects (before normal processing)
        if (count($get_exploded_browser_path) == 3) {
            $this->check_old_schema_redirect($get_exploded_browser_path);
        }
        // Check if this matches a town-service pattern
        if (count($get_exploded_browser_path) == 1) {
            $full_path = $get_exploded_browser_path[0];
            // Match pattern: town-service (like the working version)
            // Also try simpler patterns for testing
            if (preg_match('/^([a-z0-9-]+)-(wedding-photography|wedding-videographer|wedding-entertainment|professional-services|event-venues)$/', $full_path, $matches)) {
                $town_slug = $matches[1];
                $service_slug = $matches[2];
                // Check for real town first, then create fake if needed
                $town = $wpdb->get_row($wpdb->prepare(
                    "SELECT * FROM {$wpdb->prefix}mlocation_town WHERE slug = %s", 
                    $town_slug
                ));
                if (!$town) {
                    // Town not found in database - return 404
                    if (defined('WP_DEBUG') && WP_DEBUG) {
                        error_log("Multi-Locations: Invalid town slug attempted: {$town_slug}");
                    }
                    status_header(404);
                    $this->serve_404_page();
                    exit;
                }
                if ($town) {
                    if (defined('WP_DEBUG') && WP_DEBUG) {
                    }
                    // Log traffic hit directly here as well
                    $this->log_location_traffic($town, $service_slug);
                    $this->serve_location_service_page($town, $service_slug);
                    exit; // Stop WordPress from processing further
                }
            } else {
                if (defined('WP_DEBUG') && WP_DEBUG) {
                }
            }
        } else {
            if (defined('WP_DEBUG') && WP_DEBUG) {
            }
        }
    }
    /**
     * Handle rewrite rule matches (new method for better URL handling)
     */
    private function handle_rewrite_match($town_slug, $service_slug) {
        global $wpdb;
        if (defined('WP_DEBUG') && WP_DEBUG) {
        }
        // Check for real town first
        $town = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}mlocation_town WHERE slug = %s", 
            $town_slug
        ));
        if (defined('WP_DEBUG') && WP_DEBUG) {
            if ($town) {
            } else {
            }
        }
        if (!$town) {
            // Town not found in database - return 404
            if (defined('WP_DEBUG') && WP_DEBUG) {
                error_log("Multi-Locations: Invalid town slug attempted: {$town_slug}");
            }
            status_header(404);
            $this->serve_404_page();
            exit;
        }
        // Log traffic and serve the page
        $this->log_location_traffic($town, $service_slug);
        $this->serve_location_service_page($town, $service_slug);
        exit; // Stop WordPress from processing further
    }
    /**
     * Serve location service page (based on working version approach)
     */
    private function serve_location_service_page($town, $service_slug) {
        global $wpdb;
        // Find a template that matches the service
        $templates = $this->get_templates();
        $matching_template = null;
        foreach ($templates as $template) {
            // Use WordPress native post slug instead of custom meta field
            $template_slug = $template->post_name;
            // Try exact match first
            if ($template_slug === $service_slug) {
                $matching_template = $template;
                break;
            }
        }
        if (!$matching_template) {
            // Create a fake template for testing
            $matching_template = new stdClass();
            $matching_template->ID = -1;
            $matching_template->post_title = '[NAME] ' . ucwords(str_replace('-', ' ', $service_slug));
            $matching_template->post_content = '<h1>[NAME] ' . ucwords(str_replace('-', ' ', $service_slug)) . '</h1><p>Welcome to [NAME]! This is a test page for ' . $service_slug . '.</p><p>Location: [town], County: [county]</p>';
            $matching_template->post_excerpt = '';
        }
        // Log the traffic hit before serving the page
        $this->log_location_traffic($town, $service_slug);
        // Generate and serve the page
        $this->create_virtual_page($matching_template, $town, $service_slug);
    }
    /**
     * Create virtual page from template (based on working version)
     */
    private function create_virtual_page($template, $town, $service_slug) {
        global $post, $wp_query;
        // Process template content with town data
        $page_title = str_replace('[NAME]', $town->town_name, $template->post_title);
        $page_content = str_replace(
            array('[NAME]', '[TOWN]', '[town]'), 
            array($town->town_name, $town->town_name, strtolower($town->town_name)), 
            $template->post_content
        );
        // Get county info if available
        if ($town->county_id) {
            global $wpdb;
            $county = $wpdb->get_row($wpdb->prepare(
                "SELECT * FROM {$wpdb->prefix}mlocation_county WHERE id = %s",
                $town->county_id
            ));
            if ($county) {
                $page_content = str_replace(
                    array('[COUNTY]', '[county]'), 
                    array($county->county_name, strtolower($county->county_name)), 
                    $page_content
                );
            }
        }
        // Create a virtual post object
        $virtual_post = new stdClass();
        $virtual_post->ID = -999; // Use negative ID to indicate virtual post
        $virtual_post->post_title = $page_title;
        $virtual_post->post_content = $page_content;
        $virtual_post->post_type = 'page';
        $virtual_post->post_status = 'publish';
        $virtual_post->post_name = $town->slug . '-' . $service_slug;
        $virtual_post->post_date = current_time('mysql');
        $virtual_post->post_author = 1;
        $virtual_post->comment_status = 'closed';
        $virtual_post->ping_status = 'closed';
        $virtual_post->post_excerpt = '';
        $virtual_post->post_parent = 0;
        $virtual_post->guid = home_url('/' . $town->slug . '-' . $service_slug);
        // Convert to WP_Post object
        $post = new WP_Post($virtual_post);
        // Set up the query to fool WordPress into thinking this is a real page
        $wp_query->is_page = true;
        $wp_query->is_singular = true;
        $wp_query->is_home = false;
        $wp_query->is_archive = false;
        $wp_query->is_category = false;
        $wp_query->is_404 = false;
        $wp_query->queried_object = $post;
        $wp_query->queried_object_id = $post->ID;
        $wp_query->found_posts = 1;
        $wp_query->post_count = 1;
        $wp_query->max_num_pages = 1;
        $wp_query->posts = array($post);
        // Set location context for shortcodes
        $this->setup_location_context($town);
        // Set proper HTTP status
        status_header(200);
        // Force WordPress to use our post and exit early to prevent further processing
        setup_postdata($post);
        // Set the correct URL for analytics and SEO plugins
        $correct_url = '/' . $town->slug . '-' . $service_slug . '/';
        // Set document title from template with proper placeholder replacement - high priority
        add_filter('wp_title', function($title) use ($town, $service_slug, $template) {
            // Get template meta title from correct field
            $template_title = get_post_meta($template->ID, '_template_meta_title', true);
            if (empty($template_title)) {
                $template_title = $template->post_title;
            }
            // Replace placeholders
            $processed_title = str_replace(
                array('[town]', '[TOWN]', '[NAME]', '[name]', '{town}', '{TOWN}', '{NAME}', '{name}'),
                array($town->town_name, $town->town_name, $town->town_name, $town->town_name, $town->town_name, $town->town_name, $town->town_name, $town->town_name),
                $template_title
            );
            return $processed_title;
        }, 99); // High priority to override other filters
        add_filter('document_title_parts', function($parts) use ($town, $service_slug, $template) {
            // Get template meta title from correct field
            $template_title = get_post_meta($template->ID, '_template_meta_title', true);
            if (empty($template_title)) {
                $template_title = $template->post_title;
            }
            // Replace placeholders
            $processed_title = str_replace(
                array('[town]', '[TOWN]', '[NAME]', '[name]', '{town}', '{TOWN}', '{NAME}', '{name}'),
                array($town->town_name, $town->town_name, $town->town_name, $town->town_name, $town->town_name, $town->town_name, $town->town_name, $town->town_name),
                $template_title
            );
            $parts['title'] = $processed_title;
            $parts['site'] = ''; // Remove site name
            return $parts;
        }, 99); // High priority to override other filters
        // Set meta description from template with proper placeholder replacement
        add_action('wp_head', function() use ($town, $service_slug, $template) {
            // Get the template meta description from correct field
            $template_description = get_post_meta($template->ID, '_template_meta_description', true);
            if (!empty($template_description)) {
                // Get county info if available
                $county_name = '';
                if ($town->county_id) {
                    global $wpdb;
                    $county = $wpdb->get_row($wpdb->prepare(
                        "SELECT * FROM {$wpdb->prefix}mlocation_county WHERE id = %s",
                        $town->county_id
                    ));
                    if ($county) {
                        $county_name = $county->county_name;
                    }
                }
                
                // Get template-specific snippet fallbacks
                $template_snippet1 = get_option("ml_template_snippet_{$template->ID}_1", '');
                $template_snippet2 = get_option("ml_template_snippet_{$template->ID}_2", '');
                $template_snippet3 = get_option("ml_template_snippet_{$template->ID}_3", '');
                $template_snippet4 = get_option("ml_template_snippet_{$template->ID}_4", '');
                $template_snippet5 = get_option("ml_template_snippet_{$template->ID}_5", '');
                
                // Replace placeholders in template description with fallback hierarchy
                $description = str_replace(
                    array('[town]', '[TOWN]', '[NAME]', '[name]', '{town}', '{TOWN}', '{NAME}', '{name}', '[county]', '[COUNTY]', '{county}', '{COUNTY}', '[snippet1]', '[snippet2]', '[snippet3]', '[snippet4]', '[snippet5]'),
                    array($town->town_name, $town->town_name, $town->town_name, $town->town_name, $town->town_name, $town->town_name, $town->town_name, $town->town_name, $county_name, $county_name, $county_name, $county_name, 
                          $town->snippet1 ?? $template_snippet1, 
                          $town->snippet2 ?? $template_snippet2, 
                          $town->snippet3 ?? $template_snippet3, 
                          $town->snippet4 ?? $template_snippet4, 
                          $town->snippet5 ?? $template_snippet5),
                    $template_description
                );
            } else {
                // Fallback to generated description
                $service_name = ucwords(str_replace('-', ' ', $service_slug));
                $town_name = $town->town_name;
                $description = "Professional {$service_name} in {$town_name}. Experienced photographer serving {$town_name} and surrounding areas. Contact us for your {$service_name} needs.";
            }
            echo '<meta name="description" content="' . esc_attr($description) . '">' . "\n";
        }, 1); // Higher priority to ensure it runs early
        // Add Google Analytics tracking for location pages with debug logging
        add_action('wp_footer', function() use ($correct_url, $town, $service_slug, $template) {
            $debug_url = home_url($correct_url);
            // Get the processed title from template (same logic as title filters)
            $template_title = get_post_meta($template->ID, '_template_meta_title', true);
            if (empty($template_title)) {
                $template_title = $template->post_title;
            }
            // Replace placeholders for GA title
            $ga_title = str_replace(
                array('[town]', '[TOWN]', '[NAME]', '[name]', '{town}', '{TOWN}', '{NAME}', '{name}'),
                array($town->town_name, $town->town_name, $town->town_name, $town->town_name, $town->town_name, $town->town_name, $town->town_name, $town->town_name),
                $template_title
            );
            echo '<script>
                if (typeof gtag !== "undefined") {
                    gtag("event", "page_view", {
                        page_location: "' . esc_js($debug_url) . '",
                        page_title: "' . esc_js($ga_title) . '"
                    });
                } else {
                }
            </script>';
        }, 20);
        // Ensure all scripts and styles are properly enqueued before rendering
        do_action('wp_enqueue_scripts');
        // Add Google Analytics to head if configured
        add_action('wp_head', function() use ($correct_url, $town, $service_slug, $template) {
            // Get Google Analytics ID from settings
            $options = get_option('multilocation_setting_option', array());
            $ga_id = $options['google_analytics_id'] ?? '';
            if (!empty($ga_id)) {
                // Get the processed title from template (same logic as title filters)
                $template_title = get_post_meta($template->ID, '_template_meta_title', true);
                if (empty($template_title)) {
                    $template_title = $template->post_title;
                }
                
                // Get county info if available
                $county_name = '';
                if ($town->county_id) {
                    global $wpdb;
                    $county = $wpdb->get_row($wpdb->prepare(
                        "SELECT * FROM {$wpdb->prefix}mlocation_county WHERE id = %s",
                        $town->county_id
                    ));
                    if ($county) {
                        $county_name = $county->county_name;
                    }
                }
                
                // Get template-specific snippet fallbacks
                $template_snippet1 = get_option("ml_template_snippet_{$template->ID}_1", '');
                $template_snippet2 = get_option("ml_template_snippet_{$template->ID}_2", '');
                $template_snippet3 = get_option("ml_template_snippet_{$template->ID}_3", '');
                $template_snippet4 = get_option("ml_template_snippet_{$template->ID}_4", '');
                $template_snippet5 = get_option("ml_template_snippet_{$template->ID}_5", '');
                
                // Replace placeholders for GA title with fallback hierarchy
                $ga_title = str_replace(
                    array('[town]', '[TOWN]', '[NAME]', '[name]', '{town}', '{TOWN}', '{NAME}', '{name}', '[county]', '[COUNTY]', '{county}', '{COUNTY}', '[snippet1]', '[snippet2]', '[snippet3]', '[snippet4]', '[snippet5]'),
                    array($town->town_name, $town->town_name, $town->town_name, $town->town_name, $town->town_name, $town->town_name, $town->town_name, $town->town_name, $county_name, $county_name, $county_name, $county_name, $town->snippet1 ?? $template_snippet1, $town->snippet2 ?? $template_snippet2, $town->snippet3 ?? $template_snippet3, $town->snippet4 ?? $template_snippet4, $town->snippet5 ?? $template_snippet5),
                    $template_title
                );
                echo '<!-- Google Analytics for Location Pages -->
                <script async src="https://www.googletagmanager.com/gtag/js?id=' . esc_attr($ga_id) . '"></script>
                <script>
                    window.dataLayer = window.dataLayer || [];
                    function gtag(){dataLayer.push(arguments);}
                    gtag("js", new Date());
                    gtag("config", "' . esc_js($ga_id) . '", {
                        page_location: "' . esc_js(home_url($correct_url)) . '",
                        page_title: "' . esc_js($ga_title) . '"
                    });
                </script>';
            } else {
            }
        }, 1);
        // Include the theme's page template and render immediately
        if (function_exists('get_header')) {
            get_header();
            // Check if this is an Elementor post and render accordingly
            if (class_exists('\Elementor\Plugin') && get_post_meta($template->ID, '_elementor_edit_mode', true)) {
                // Ensure Elementor frontend is properly initialized for virtual pages
                \Elementor\Plugin::instance()->frontend->enqueue_styles();
                \Elementor\Plugin::instance()->frontend->enqueue_scripts();
                // Set the current post for Elementor context
                global $post;
                $original_post = $post;
                // Temporarily set the template post for Elementor rendering
                $template_post = get_post($template->ID);
                $post = $template_post;
                // Use Elementor's frontend rendering
                $content = \Elementor\Plugin::instance()->frontend->get_builder_content($template->ID);
                // Restore original post
                $post = $original_post;
                echo $content;
            } else {
                // Standard content rendering
                echo apply_filters('the_content', $post->post_content);
            }
            get_footer();
        } else {
            // Fallback if theme functions aren't available
            echo '<!DOCTYPE html><html><head><title>' . esc_html($post->post_title) . '</title></head><body>';
            echo '<h1>' . esc_html($post->post_title) . '</h1>';
            echo '<div>' . apply_filters('the_content', $post->post_content) . '</div>';
            echo '</body></html>';
        }
        exit;
    }
    /**
     * Generate dynamic content for town-service URLs (legacy method)
     */
    private function generate_dynamic_content($town_slug, $service_slug) {
        global $wpdb;
        // Find the town
        $town = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}mlocation_town WHERE slug = %s",
            $town_slug
        ));
        if (!$town) {
            return; // Town not found
        }
        // Find a template that matches the service
        $templates = $this->get_templates();
        $matching_template = null;
        foreach ($templates as $template) {
            $template_slug = get_post_meta($template->ID, '_template_slug', true);
            if ($template_slug === $service_slug) {
                $matching_template = $template;
                break;
            }
        }
        if (!$matching_template) {
            return; // No matching template
        }
        // Generate the dynamic content
        $page_title = str_replace('[NAME]', $town->town_name, $matching_template->post_title);
        $page_content = str_replace(array('[NAME]', '[TOWN]', '[town]'), 
                                  array($town->town_name, $town->town_name, strtolower($town->town_name)), 
                                  $matching_template->post_content);
        // Get county info
        if ($town->county_id) {
            $county = $wpdb->get_row($wpdb->prepare(
                "SELECT * FROM {$wpdb->prefix}mlocation_county WHERE id = %s",
                $town->county_id
            ));
            if ($county) {
                $page_content = str_replace(array('[COUNTY]', '[county]'), 
                                          array($county->county_name, strtolower($county->county_name)), 
                                          $page_content);
            }
        }
        // Create a fake post object for WordPress to render
        global $wp_query, $post;
        $fake_post = new stdClass();
        $fake_post->ID = -1;
        $fake_post->post_title = $page_title;
        $fake_post->post_content = $page_content;
        $fake_post->post_type = 'page';
        $fake_post->post_status = 'publish';
        $fake_post->post_name = $town_slug . '-' . $service_slug;
        $fake_post->post_date = current_time('mysql');
        $fake_post->post_author = 1;
        $fake_post->comment_status = 'closed';
        $fake_post->ping_status = 'closed';
        $fake_post->post_excerpt = '';
        // Convert to WP_Post object
        $post = new WP_Post($fake_post);
        // Set up the query
        $wp_query->is_page = true;
        $wp_query->is_singular = true;
        $wp_query->is_home = false;
        $wp_query->is_archive = false;
        $wp_query->is_category = false;
        $wp_query->queried_object = $post;
        $wp_query->queried_object_id = $post->ID;
        $wp_query->found_posts = 1;
        $wp_query->post_count = 1;
        $wp_query->max_num_pages = 1;
        $wp_query->posts = array($post);
        // Set page template
        status_header(200);
        // Let WordPress handle the rest of the rendering
    }
    /**
     * Process location content for the current page (legacy method)
     */
    private function process_location_content($town_slug) {
        global $wpdb, $post;
        // Find the town by slug
        $town = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}mlocation_town WHERE slug = %s",
            $town_slug
        ));
        if (!$town) {
            // Town not found, let WordPress handle normally (might be 404)
            return;
        }
        // Check if we have a specific post from rewrite rules
        $ml_post_name = get_query_var('ml_post_name');
        $ml_post_type = get_query_var('ml_post_type');
        if (!empty($ml_post_name) && !empty($ml_post_type)) {
            // Get the specific post from rewrite rules
            $target_post = get_posts(array(
                'name' => $ml_post_name,
                'post_type' => $ml_post_type,
                'post_status' => 'publish',
                'numberposts' => 1
            ));
            if (!empty($target_post)) {
                $target_post = $target_post[0];
                // Determine the correct meta key based on post type
                $meta_key = ($ml_post_type === 'page') ? '_ml_selected_towns' : '_template_selected_towns';
                $selected_towns = get_post_meta($target_post->ID, $meta_key, true);
                if (is_array($selected_towns) && in_array($town->id, $selected_towns)) {
                    // Valid town for this post - set up location context and serve content
                    $this->setup_location_context($town);
                    if ($ml_post_type === 'template_content') {
                        // For template_content, we need to render the template content
                        $this->render_template_content($target_post, $town);
                        return;
                    } else {
                        // For regular pages, set global post and let WordPress handle normally
                        global $post;
                        $post = $target_post;
                        setup_postdata($post);
                        return;
                    }
                }
            }
        }
        // Also check current post (fallback for old method)
        if ($post && in_array($post->post_type, array('page', 'template_content'))) {
            $meta_key = ($post->post_type === 'page') ? '_ml_selected_towns' : '_template_selected_towns';
            $selected_towns = get_post_meta($post->ID, $meta_key, true);
            if (is_array($selected_towns) && in_array($town->id, $selected_towns)) {
                // Valid town for this page - set up location context
                $this->setup_location_context($town);
                if ($post->post_type === 'template_content') {
                    $this->render_template_content($post, $town);
                }
                return;
            }
        }
        // Invalid town for this page - redirect to 404
        global $wp_query;
        $wp_query->set_404();
        status_header(404);
    }
    /**
     * Render template content for a specific location
     */
    private function render_template_content($template_post, $town) {
        // The main query modification should handle content display
        // Just set up the template include filter
        add_filter('template_include', function($template) {
            // Check if theme has a template_content template first
            $custom_template = locate_template('single-template_content.php');
            if ($custom_template) {
                return $custom_template;
            }
            // Check for page template
            $page_template = locate_template('page.php');
            if ($page_template) {
                return $page_template;
            }
            // Fallback to singular
            $singular_template = locate_template('singular.php');
            if ($singular_template) {
                return $singular_template;
            }
            // Final fallback to index
            return locate_template('index.php');
        }, 99);
    }
    /**
     * Modify the main query for location requests
     */
    public function modify_main_query($query) {
        // Only modify the main query on the frontend
        if (is_admin() || !$query->is_main_query()) {
            return;
        }
        // Only proceed if we're in page mode
        $options = get_option('multilocation_setting_option', array());
        $location_mode = $options['location_mode'] ?? 'subdomain';
        if ($location_mode !== 'page') {
            return;
        }
        // Check if this is a location request
        $ml_post_name = get_query_var('ml_post_name');
        $ml_post_type = get_query_var('ml_post_type');
        $town_slug = get_query_var('ml_town_slug');
        if (!empty($ml_post_name) && !empty($ml_post_type) && !empty($town_slug)) {
            // Find the specific post
            $target_post = get_posts(array(
                'name' => $ml_post_name,
                'post_type' => $ml_post_type,
                'post_status' => 'publish',
                'numberposts' => 1
            ));
            if (!empty($target_post)) {
                $target_post = $target_post[0];
                // Modify the query to fetch only this post
                $query->set('p', $target_post->ID);
                $query->set('post_type', $ml_post_type);
                $query->set('posts_per_page', 1);
                // Set query flags
                $query->is_singular = true;
                $query->is_single = false;
                $query->is_page = true;
                $query->is_home = false;
                $query->is_archive = false;
                $query->is_404 = false;
                $query->is_front_page = false;
                $query->is_posts_page = false;
                // Set the queried object
                $query->queried_object = $target_post;
                $query->queried_object_id = $target_post->ID;
            }
        }
    }
    /**
     * Set up location context for shortcode processing
     */
    private function setup_location_context($town) {
        // Store location data globally for shortcode processing
        global $ml_current_location;
        $ml_current_location = array(
            'type' => 'town',
            'data' => $town,
            'town_name' => $town->town_name,
            'slug' => $town->slug
        );
        // Add filter to process location shortcodes in content
        // Use highest priority to run before other plugins
        add_filter('the_content', array($this, 'process_location_shortcodes'), 1);
        add_filter('the_title', array($this, 'process_location_title'), 1);
        // Add early post processing filters
        add_filter('post_title', array($this, 'process_location_title'), 1);
        add_filter('post_content', array($this, 'process_location_shortcodes'), 1);
        // Critical: Add Elementor-specific hooks with very high priority
        // This runs BEFORE Elementor processes the content
        add_action('elementor/frontend/before_render', array($this, 'setup_elementor_location_context'), 1);
        add_filter('elementor/frontend/the_content', array($this, 'process_location_shortcodes'), 1);
        add_filter('elementor/widget/render_content', array($this, 'process_location_shortcodes'), 1);
        // Add location shortcode handlers with high priority to override default behavior
        add_shortcode('town', array($this, 'handle_town_shortcode'));
        add_shortcode('location', array($this, 'handle_town_shortcode'));
        add_shortcode('county', array($this, 'handle_county_shortcode'));
        // Hook into shortcode processing to ensure our handlers run first
        add_filter('do_shortcode_tag', array($this, 'process_shortcode_tag'), 1, 4);
    }
    /**
     * Process location shortcodes in content
     */
    public function process_location_shortcodes($content) {
        global $ml_current_location;
        if (!$ml_current_location) {
            return $content;
        }
        // Replace location placeholders
        $original_content = $content;
        $content = str_replace('[town]', $ml_current_location['town_name'], $content);
        $content = str_replace('[location]', $ml_current_location['town_name'], $content);
        // Process any existing ML shortcodes
        $content = do_shortcode($content);
        return $content;
    }
    /**
     * Process location shortcodes in titles
     */
    public function process_location_title($title) {
        global $ml_current_location;
        if (!$ml_current_location) {
            return $title;
        }
        // Replace location placeholders in title
        $original_title = $title;
        $title = str_replace('[town]', $ml_current_location['town_name'], $title);
        $title = str_replace('[location]', $ml_current_location['town_name'], $title);
        return $title;
    }
    /**
     * Setup location context specifically for Elementor rendering
     */
    public function setup_elementor_location_context($element) {
        global $ml_current_location;
        // If we already have location context, ensure Elementor knows about it
        if ($ml_current_location && class_exists('\\Elementor\\Plugin')) {
            // Set location data in Elementor's global context
            $elementor = \Elementor\Plugin::$instance;
            if ($elementor && method_exists($elementor, 'add_render_attribute')) {
                // Store our location context in a way Elementor can access
                if (!isset($GLOBALS['ml_elementor_context'])) {
                    $GLOBALS['ml_elementor_context'] = $ml_current_location;
                }
            }
        }
    }
    /**
     * Process Elementor data shortcodes before rendering
     */
    public function process_elementor_data_shortcodes($data, $post_id) {
        global $ml_current_location;
        if (!$ml_current_location || empty($data)) {
            return $data;
        }
        // Convert data to JSON for easier processing
        $json_data = json_encode($data);
        // Replace shortcodes in the JSON data
        $json_data = str_replace('[town]', $ml_current_location['town_name'], $json_data);
        $json_data = str_replace('[location]', $ml_current_location['town_name'], $json_data);
        // Convert back to array
        $processed_data = json_decode($json_data, true);
        return $processed_data ? $processed_data : $data;
    }
    /**
     * Handle [town] shortcode specifically
     */
    public function handle_town_shortcode($atts = array(), $content = null, $tag = '') {
        global $ml_current_location;
        if ($ml_current_location && isset($ml_current_location['town_name'])) {
            return $ml_current_location['town_name'];
        }
        // Fallback to literal 'town' if no location context
        return 'town';
    }
    /**
     * Handle [county] shortcode specifically
     */
    public function handle_county_shortcode($atts = array(), $content = null, $tag = '') {
        global $ml_current_location, $wpdb;
        if ($ml_current_location && isset($ml_current_location['town_name'])) {
            // Get the county name for this town
            $county_name = $wpdb->get_var($wpdb->prepare(
                "SELECT c.county_name 
                 FROM {$wpdb->prefix}mlocation_county c
                 INNER JOIN {$wpdb->prefix}mlocation_town t ON c.id = t.county_id
                 WHERE t.town_name = %s",
                $ml_current_location['town_name']
            ));
            if ($county_name) {
                if (defined('WP_DEBUG') && WP_DEBUG) {
                }
                return $county_name;
            }
        }
        // Fallback to literal 'county' if no location context or county not found
        return 'county';
    }
    /**
     * Process shortcode tags to ensure our handlers run
     */
    public function process_shortcode_tag($output, $tag, $attr, $m) {
        global $ml_current_location, $wpdb;
        // Only process if we have location context and it's a location-related shortcode
        if (!$ml_current_location || !in_array($tag, ['town', 'location', 'county'])) {
            return $output;
        }
        // Handle different shortcode types
        if ($tag === 'county') {
            // Get the county name for this town
            $county_name = $wpdb->get_var($wpdb->prepare(
                "SELECT c.county_name 
                 FROM {$wpdb->prefix}mlocation_county c
                 INNER JOIN {$wpdb->prefix}mlocation_town t ON c.id = t.county_id
                 WHERE t.town_name = %s",
                $ml_current_location['town_name']
            ));
            return $county_name ?: 'county';
        }
        // For town and location, return the town name
        return $ml_current_location['town_name'];
    }
    /**
     * Serve content for a location
     */
    private function serve_location_content($location_slug, $page_slug = '') {
        global $wpdb;
        // Get location data
        $location = $this->get_location_by_slug($location_slug);
        if (!$location) {
            // Location not found, show 404
            global $wp_query;
            $wp_query->set_404();
            status_header(404);
            include(get_404_template());
            exit;
        }
        // Set global location context
        $GLOBALS['ml_current_location'] = $location;
        // If a specific page is requested, try to find and serve it
        if (!empty($page_slug)) {
            $this->serve_location_page($location, $page_slug);
        } else {
            // Serve the location's home page
            $this->serve_location_home($location);
        }
    }
    /**
     * Serve a specific page for a location
     */
    private function serve_location_page($location, $page_slug) {
        // Look for generated pages first
        $generated_page = get_posts(array(
            'name' => $page_slug,
            'post_type' => 'page',
            'post_status' => 'publish',
            'meta_query' => array(
                array(
                    'key' => '_ml_location_slug',
                    'value' => $location['slug'],
                    'compare' => '='
                )
            )
        ));
        if (!empty($generated_page)) {
            // Found a generated page, serve it
            $this->serve_generated_page($generated_page[0], $location);
            return;
        }
        // Look for templates that match this page
        $template = $this->find_matching_template($page_slug, $location);
        if ($template) {
            // Generate content from template
            $this->serve_template_content($template, $location, $page_slug);
            return;
        }
        // No page or template found, 404
        global $wp_query;
        $wp_query->set_404();
        status_header(404);
        include(get_404_template());
        exit;
    }
    /**
     * Serve location home page
     */
    private function serve_location_home($location) {
        // Look for a template tagged for this location
        $template = $this->find_location_home_template($location);
        if ($template) {
            $this->serve_template_content($template, $location);
        } else {
            // Generate a basic location page
            $this->serve_basic_location_page($location);
        }
    }
    /**
     * Serve a generated page
     */
    private function serve_generated_page($page, $location) {
        global $post, $wp_query;
        // Set up the post data
        $post = $page;
        setup_postdata($post);
        // Process content with location context
        $content = $this->process_legacy_location_content($page->post_content, $location);
        $title = $this->process_legacy_location_content($page->post_title, $location);
        // Override post content and title
        $post->post_content = $content;
        $post->post_title = $title;
        // Set as singular page
        $wp_query->is_page = true;
        $wp_query->is_singular = true;
        $wp_query->is_single = false;
        $wp_query->is_404 = false;
        // Load the page template
        include(get_page_template());
        exit;
    }
    /**
     * Serve template content
     */
    private function serve_template_content($template, $location, $page_slug = '') {
        global $post, $wp_query;
        // Create a virtual post
        $virtual_post = new stdClass();
        $virtual_post->ID = $template->ID;
        $virtual_post->post_author = $template->post_author;
        $virtual_post->post_date = $template->post_date;
        $virtual_post->post_date_gmt = $template->post_date_gmt;
        $virtual_post->post_content = $this->process_legacy_location_content($template->post_content, $location);
        $virtual_post->post_title = $this->process_legacy_location_content($template->post_title, $location);
        $virtual_post->post_excerpt = $this->process_legacy_location_content($template->post_excerpt, $location);
        $virtual_post->post_status = 'publish';
        $virtual_post->comment_status = 'closed';
        $virtual_post->ping_status = 'closed';
        $virtual_post->post_password = '';
        $virtual_post->post_name = !empty($page_slug) ? $page_slug : $location['slug'];
        $virtual_post->to_ping = '';
        $virtual_post->pinged = '';
        $virtual_post->post_modified = $template->post_modified;
        $virtual_post->post_modified_gmt = $template->post_modified_gmt;
        $virtual_post->post_content_filtered = '';
        $virtual_post->post_parent = 0;
        $virtual_post->guid = home_url('/location/' . $location['slug'] . '/' . $page_slug);
        $virtual_post->menu_order = 0;
        $virtual_post->post_type = 'page';
        $virtual_post->post_mime_type = '';
        $virtual_post->comment_count = 0;
        $virtual_post->filter = 'raw';
        // Set global post
        $post = new WP_Post($virtual_post);
        setup_postdata($post);
        // Set query flags
        $wp_query->is_page = true;
        $wp_query->is_singular = true;
        $wp_query->is_single = false;
        $wp_query->is_404 = false;
        $wp_query->found_posts = 1;
        $wp_query->post_count = 1;
        $wp_query->posts = array($post);
        // Set document title
        add_filter('document_title_parts', function($title) use ($virtual_post) {
            $title['title'] = $virtual_post->post_title;
            return $title;
        });
        // Load the page template
        include(get_page_template());
        exit;
    }
    /**
     * Serve basic location page
     */
    private function serve_basic_location_page($location) {
        $location_name = $this->get_location_name($location);
        $content = "<h1>Welcome to {$location_name}</h1>";
        $content .= "<p>This is the location page for {$location_name}.</p>";
        // Create virtual post for basic page
        $virtual_post = new stdClass();
        $virtual_post->ID = 0;
        $virtual_post->post_title = $location_name;
        $virtual_post->post_content = $content;
        $virtual_post->post_type = 'page';
        $virtual_post->post_status = 'publish';
        global $post, $wp_query;
        $post = new WP_Post($virtual_post);
        setup_postdata($post);
        $wp_query->is_page = true;
        $wp_query->is_singular = true;
        $wp_query->is_404 = false;
        include(get_page_template());
        exit;
    }
    /**
     * Find matching template for page
     */
    private function find_matching_template($page_slug, $location) {
        // Look for templates that should apply to this location
        $templates = $this->get_templates();
        $exact_match = null;
        $location_match = null;
        $fallback_match = null;
        foreach ($templates as $template) {
            $template_towns = get_post_meta($template->ID, '_ml_template_towns', true);
            $url_format = get_post_meta($template->ID, '_ml_url_format', true);
            // Priority 1: Exact match - template assigned to this location AND URL matches
            if (!empty($template_towns) && is_array($template_towns)) {
                $location_key = $location['location_type'] . '_' . $location['id'];
                if (in_array($location_key, $template_towns)) {
                    // Check exact URL format match
                    if ($this->url_format_matches($url_format, $page_slug, $location)) {
                        $exact_match = $template;
                        break; // Stop here, we found exact match
                    }
                    // Store as location match for fallback
                    if (!$location_match) {
                        $location_match = $template;
                    }
                }
            }
            // Priority 2: Template post slug matches exactly
            if (sanitize_title($template->post_name) === $page_slug) {
                if (!$fallback_match) {
                    $fallback_match = $template;
                }
            }
            // Priority 3: Template title matches
            if (sanitize_title($template->post_title) === $page_slug) {
                if (!$fallback_match) {
                    $fallback_match = $template;
                }
            }
        }
        // Return best match in priority order
        return $exact_match ?: $location_match ?: $fallback_match;
    }
    /**
     * Find home template for location
     */
    private function find_location_home_template($location) {
        $templates = $this->get_templates();
        foreach ($templates as $template) {
            $template_towns = get_post_meta($template->ID, '_ml_template_towns', true);
            if (!empty($template_towns) && is_array($template_towns)) {
                $location_key = $location['location_type'] . '_' . $location['id'];
                if (in_array($location_key, $template_towns)) {
                    return $template;
                }
            }
        }
        return null;
    }
    /**
     * Check if URL format matches requested page
     */
    private function url_format_matches($url_format, $page_slug, $location) {
        if (empty($url_format)) {
            return false; // No URL format means no specific match
        }
        // Process the URL format with location data
        $processed_format = $this->process_legacy_location_content($url_format, $location);
        $expected_slug = sanitize_title($processed_format);
        // Also check if the page slug matches the raw template format
        $raw_template_slug = sanitize_title($url_format);
        return ($expected_slug === $page_slug) || ($raw_template_slug === $page_slug);
    }
    /**
     * Process content with location replacements (legacy method)
     */
    private function process_legacy_location_content($content, $location) {
        if (empty($content)) {
            return $content;
        }
        // Replace location variables
        $replacements = array(
            '[NAME]' => $this->get_location_name($location),
            '[TOWN]' => $location['town_name'] ?? '',
            '[COUNTY]' => $location['county_name'] ?? '',
            '[SLUG]' => $location['slug'] ?? ''
        );
        $content = str_replace(array_keys($replacements), array_values($replacements), $content);
        // Process word variations if available
        if (class_exists('MultiLocations_WordVariations')) {
            $content = MultiLocations_WordVariations::process_content($content);
        }
        // Process image sets shortcodes if available
        if (class_exists('MultiLocations_ImageSets')) {
            $content = do_shortcode($content);
        }
        return $content;
    }
    /**
     * Get location by slug
     */
    private function get_location_by_slug($slug) {
        global $wpdb;
        // Check towns first
        $town = $wpdb->get_row($wpdb->prepare(
            "SELECT *, 'town' as location_type FROM {$wpdb->prefix}mlocation_town WHERE slug = %s",
            $slug
        ), ARRAY_A);
        if ($town) {
            return $town;
        }
        // Check counties
        $county = $wpdb->get_row($wpdb->prepare(
            "SELECT *, 'county' as location_type FROM {$wpdb->prefix}mlocation_county WHERE slug = %s",
            $slug
        ), ARRAY_A);
        if ($county) {
            return $county;
        }
        // Check countries
        $country = $wpdb->get_row($wpdb->prepare(
            "SELECT *, 'country' as location_type FROM {$wpdb->prefix}mlocation_country WHERE slug = %s",
            $slug
        ), ARRAY_A);
        if ($country) {
            return $country;
        }
        return null;
    }
    /**
     * Get location name
     */
    private function get_location_name($location) {
        if (isset($location['town_name'])) {
            return $location['town_name'];
        } elseif (isset($location['county_name'])) {
            return $location['county_name'];
        } elseif (isset($location['country_name'])) {
            return $location['country_name'];
        }
        return 'Unknown Location';
    }
    /**
     * Log traffic hit for location page
     */
    private function log_location_traffic($town, $service_slug = '') {
        global $wpdb;
        // Use the same traffic logging system as town-images.php for consistency
        // This tracks both towns and pages in the unified traffic statistics
        if ($service_slug) {
            // For pages (town + service combination), track as 'page' type
            // Find or create a template record to track page-specific traffic
            $template_post = $this->get_template_for_service($service_slug);
            if ($template_post) {
                // Track page traffic using template post ID
                $this->track_location_hit($template_post->ID, 'page', $town);
            } else {
            }
        }
    }
    /**
     * Get template post for a service slug
     */
    private function get_template_for_service($service_slug) {
        // First try exact slug match
        $templates = get_posts(array(
            'post_type' => 'template_content',
            'post_status' => 'publish',
            'name' => $service_slug,
            'posts_per_page' => 1
        ));
        return !empty($templates) ? $templates[0] : null;
    }
    /**
     * Track location hit using the unified traffic statistics system
     */
    private function track_location_hit($location_id, $location_type = 'town', $town = null) {
        global $wpdb;
        // Skip traffic logging for temporary towns (ID = -1) or invalid IDs
        if (empty($location_id) || !is_numeric($location_id) || $location_id <= 0) {
            return false;
        }
        // Prevent double-counting: Use static variable to track within same request
        static $tracked_locations = array();
        $tracking_key = $location_id . '_' . $location_type;
        if (isset($tracked_locations[$tracking_key])) {
            return false; // Already tracked this location in this request
        }
        // Mark this location as tracked for this request
        $tracked_locations[$tracking_key] = true;
        $table_name = $wpdb->prefix . 'mlocation_traffic_log';
        // Check if record exists
        $existing = $wpdb->get_row($wpdb->prepare(
            "SELECT id, hits FROM $table_name WHERE location_id = %d AND location_type = %s",
            $location_id,
            $location_type
        ));
        if ($existing) {
            // Update existing record
            $wpdb->update(
                $table_name,
                array(
                    'hits' => $existing->hits + 1,
                    'last_visit' => current_time('mysql')
                ),
                array(
                    'location_id' => $location_id,
                    'location_type' => $location_type
                ),
                array('%d', '%s'),
                array('%d', '%s')
            );
        } else {
            // Insert new record
            $wpdb->insert(
                $table_name,
                array(
                    'location_id' => $location_id,
                    'location_type' => $location_type,
                    'hits' => 1,
                    'last_visit' => current_time('mysql')
                ),
                array('%d', '%s', '%d', '%s')
            );
        }
        return true;
    }
    /**
     * Handle old schema redirect: [town]/[template]/[county] -> [town]-[template]
     */
    private function handle_old_schema_redirect() {
        global $wpdb;
        // Get query vars and convert to lowercase for database matching
        $town_slug_original = get_query_var('ml_town_slug');
        $template_slug_original = get_query_var('ml_template_slug');
        $county_slug_original = get_query_var('ml_county_slug');
        // Convert to lowercase for database lookup (slugs are stored in lowercase)
        $town_slug = strtolower($town_slug_original);
        $template_slug = strtolower($template_slug_original);
        $county_slug = strtolower($county_slug_original);
        // First, validate that the service/template exists
        $template = get_posts(array(
            'post_type' => 'template_content',
            'post_status' => 'publish',
            'name' => $template_slug,
            'posts_per_page' => 1
        ));
        if (empty($template)) {
            status_header(404);
            $this->serve_404_page();
            exit;
        }
        // Check if the town exists (try exact county match first, then any county)
        $town = $wpdb->get_row($wpdb->prepare("
            SELECT t.*, c.county_name 
            FROM {$wpdb->prefix}mlocation_town t
            LEFT JOIN {$wpdb->prefix}mlocation_county c ON t.county_id = c.id
            WHERE t.slug = %s AND c.slug = %s
        ", $town_slug, $county_slug));
        if (!$town) {
            // Try finding town with any county (more flexible)
            $town = $wpdb->get_row($wpdb->prepare("
                SELECT t.*, c.county_name 
                FROM {$wpdb->prefix}mlocation_town t
                LEFT JOIN {$wpdb->prefix}mlocation_county c ON t.county_id = c.id
                WHERE t.slug = %s
            ", $town_slug));
        }
        if (!$town) {
            status_header(404);
            $this->serve_404_page();
            exit;
        }
        // Build new URL in flat format: [town]-[template]
        $new_url = home_url("/$town_slug-$template_slug");
        // Perform 301 redirect to preserve SEO
        wp_redirect($new_url, 301);
        exit;
    }
    /**
     * Serve a proper 404 page for invalid town requests
     */
    private function serve_404_page() {
        global $wp_query;
        // Set up WordPress 404 state
        $wp_query->is_404 = true;
        $wp_query->is_page = false;
        $wp_query->is_singular = false;
        $wp_query->is_home = false;
        $wp_query->is_archive = false;
        $wp_query->is_category = false;
        $wp_query->found_posts = 0;
        $wp_query->post_count = 0;
        $wp_query->max_num_pages = 0;
        $wp_query->posts = array();
        $wp_query->queried_object = null;
        $wp_query->queried_object_id = null;
        // Include the theme's 404 template
        if (function_exists('get_header')) {
            get_header();
            // Try to find the theme's 404 template
            $template_404 = get_404_template();
            if ($template_404) {
                include($template_404);
            } else {
                // Fallback 404 content
                echo '<div class="error-404 not-found">';
                echo '<header class="page-header">';
                echo '<h1 class="page-title">' . __('Oops! That page can&rsquo;t be found.') . '</h1>';
                echo '</header>';
                echo '<div class="page-content">';
                echo '<p>' . __('It looks like nothing was found at this location. Maybe try one of the links below or a search?') . '</p>';
                echo '</div>';
                echo '</div>';
            }
            get_footer();
        } else {
            // Minimal 404 response if theme functions aren't available
            echo '<!DOCTYPE html><html><head><title>404 Not Found</title></head><body>';
            echo '<h1>404 Not Found</h1>';
            echo '<p>The page you are looking for could not be found.</p>';
            echo '</body></html>';
        }
    }
    /**
     * Force flush rewrite rules (called during plugin update)
     */
    public static function flush_rewrite_rules() {
        $instance = new self();
        $instance->add_rewrite_rules();
        flush_rewrite_rules();
    }
    /**
     * Simple old schema redirect check (non-interfering)
     */
    private function check_old_schema_redirect($url_segments) {
        $town = $url_segments[0];      // enniskillen
        $service = $url_segments[1];   // wedding-photography  
        $county = $url_segments[2];    // fermanagh
        // Only redirect known service patterns
        $known_services = ['wedding-photography', 'wedding-videographer', 'wedding-videograper'];
        if (in_array($service, $known_services)) {
            // Simple redirect: town/service/county -> town-service
            $redirect_url = home_url("/$town-$service");
            wp_redirect($redirect_url, 301);
            exit;
        }
    }
}
// URL handler is initialized from main plugin file in wp_loaded hook
// No need to initialize here as it causes timing issues