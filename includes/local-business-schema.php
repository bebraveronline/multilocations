<?php
/**
 * Local Business Schema Implementation
 * 
 * Provides Google-compliant LocalBusiness schema markup for location-based SEO
 * Handles physical vs virtual/service area businesses appropriately
 * 
 * @package MultiLocations
 * @since 3.2.3
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

class MultiLocations_LocalBusinessSchema {
    
    /**
     * Initialize schema functionality
     */
    public static function init() {
        // Add schema database fields
        add_action('admin_init', array(__CLASS__, 'maybe_add_schema_fields'));
        
        // Force schema fields to be added immediately during init (for development)
        if (is_admin()) {
            self::maybe_add_schema_fields();
        }
        
        // Output schema markup
        add_action('wp_head', array(__CLASS__, 'output_schema_markup'), 5);
        
        // Admin interface hooks
        add_action('admin_enqueue_scripts', array(__CLASS__, 'enqueue_admin_scripts'));
        
        // AJAX handlers for schema management
        add_action('wp_ajax_ml_save_location_schema', array(__CLASS__, 'ajax_save_location_schema'));
        add_action('wp_ajax_ml_get_location_schema', array(__CLASS__, 'ajax_get_location_schema'));
    }
    
    /**
     * Add schema-related database fields to location tables
     */
    public static function maybe_add_schema_fields() {
        global $wpdb;
        
        // Check if we need to add schema fields by testing if they exist
        $schema_fields_needed = false;
        
        // Check if location_type column exists in countries table
        $column_exists = $wpdb->get_results("SHOW COLUMNS FROM {$wpdb->prefix}mlocation_country LIKE 'location_type'");
        if (empty($column_exists)) {
            $schema_fields_needed = true;
        }
        
        // If fields don't exist or force flag is set, add them
        if ($schema_fields_needed || !get_option('ml_schema_fields_added')) {
            // Always use individual column method for better compatibility
            self::add_schema_columns_individually();
        }
    }
    
    /**
     * Robust method to add columns individually with proper error handling
     */
    private static function add_schema_columns_individually() {
        global $wpdb;
        
        $tables = ['mlocation_country', 'mlocation_county', 'mlocation_town'];
        $columns = [
            'location_type' => "ENUM('physical', 'service_area', 'seo_only') DEFAULT 'seo_only'",
            'business_name' => "VARCHAR(255) DEFAULT ''",
            'business_type' => "VARCHAR(100) DEFAULT ''",
            'phone_number' => "VARCHAR(50) DEFAULT ''",
            'email' => "VARCHAR(100) DEFAULT ''",
            'website_url' => "VARCHAR(255) DEFAULT ''",
            'street_address' => "VARCHAR(255) DEFAULT ''",
            'postal_code' => "VARCHAR(20) DEFAULT ''",
            'service_radius' => "INT DEFAULT 0",
            'business_hours' => "TEXT DEFAULT ''",
            'business_description' => "TEXT DEFAULT ''",
            'schema_enabled' => "TINYINT(1) DEFAULT 1"
        ];
        
        $success_count = 0;
        $total_operations = count($tables) * count($columns);
        
        // Validate tables against whitelist
        $valid_tables = ['mlocation_country', 'mlocation_county', 'mlocation_town'];

        foreach ($tables as $table) {
            // Security: Validate table name against whitelist
            if (!in_array($table, $valid_tables, true)) {
                error_log("MultiLocations Schema: Invalid table name rejected: {$table}");
                continue;
            }

            // Security: Escape table identifier
            $table_name = esc_sql($wpdb->prefix . $table);

            foreach ($columns as $column_name => $column_definition) {
                // Security: Validate column name (alphanumeric and underscore only)
                if (!preg_match('/^[a-z_]+$/', $column_name)) {
                    error_log("MultiLocations Schema: Invalid column name rejected: {$column_name}");
                    continue;
                }

                // Security: Validate column definition is from our controlled set
                $allowed_definitions = [
                    "VARCHAR(255) DEFAULT ''",
                    "VARCHAR(100) DEFAULT ''",
                    "VARCHAR(50) DEFAULT ''",
                    "VARCHAR(500) DEFAULT ''",
                    "INT DEFAULT 0",
                    "TEXT DEFAULT ''",
                    "TINYINT(1) DEFAULT 1"
                ];

                if (!in_array($column_definition, $allowed_definitions, true)) {
                    error_log("MultiLocations Schema: Invalid column definition rejected for {$column_name}");
                    continue;
                }

                // Check if column exists
                $column_exists = $wpdb->get_results($wpdb->prepare("SHOW COLUMNS FROM `{$table_name}` LIKE %s", $column_name));

                if (empty($column_exists)) {
                    // Suppress WordPress errors during ALTER TABLE
                    $wpdb->suppress_errors(true);

                    // Security: Column name and definition are now validated
                    $result = $wpdb->query("ALTER TABLE `{$table_name}` ADD COLUMN `{$column_name}` {$column_definition}");

                    if ($result !== false) {
                        $success_count++;
                        error_log("MultiLocations Schema: Successfully added {$column_name} to {$table}");
                    } else {
                        error_log("MultiLocations Schema: Failed to add {$column_name} to {$table}: " . $wpdb->last_error);
                    }

                    $wpdb->suppress_errors(false);
                } else {
                    $success_count++; // Column already exists, count as success
                }
            }
        }
        
        // Mark as complete if most operations succeeded
        if ($success_count >= $total_operations * 0.8) {
            update_option('ml_schema_fields_added', true);
            error_log("MultiLocations Schema: Schema fields installation completed ({$success_count}/{$total_operations} operations successful)");
        } else {
            error_log("MultiLocations Schema: Schema fields installation incomplete ({$success_count}/{$total_operations} operations successful)");
        }
    }
    
    /**
     * Output JSON-LD schema markup
     */
    public static function output_schema_markup() {
        // Only output on location-specific pages
        $location_data = self::get_current_location_context();
        
        if (!$location_data) {
            return;
        }
        
        // Check if schema is enabled (default to enabled if column doesn't exist)
        $schema_enabled = isset($location_data['schema_enabled']) ? $location_data['schema_enabled'] : 1;
        if (!$schema_enabled) {
            return;
        }
        
        $schema = self::generate_schema_markup($location_data);
        
        if ($schema) {
            echo "\n<!-- Multi Locations Local Business Schema -->\n";
            echo '<script type="application/ld+json">' . "\n";
            echo wp_json_encode($schema, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
            echo "\n" . '</script>' . "\n";
            echo "<!-- /Multi Locations Local Business Schema -->\n\n";
        }
    }
    
    /**
     * Get current location context for schema
     */
    private static function get_current_location_context() {
        global $wpdb;
        
        // Skip during plugin activation or admin
        if (defined('WP_ACTIVATING_PLUGIN') || is_admin()) {
            return false;
        }
        
        // Get current subdomain/location
        if (!isset($_SERVER['HTTP_HOST'])) {
            return false;
        }
        
        $currenthost = parse_url($_SERVER['HTTP_HOST']);
        if (!$currenthost || !isset($currenthost['path'])) {
            return false;
        }
        
        $subdomain = explode(".", $currenthost['path']);
        $subdomain = array_shift($subdomain);
        $subdomain = sanitize_title($subdomain);
        
        // Try to find location in database (check all location types)
        $location = null;
        
        // Check if schema_enabled column exists first
        $schema_enabled_exists = $wpdb->get_results("SHOW COLUMNS FROM {$wpdb->prefix}mlocation_country LIKE 'schema_enabled'");
        $schema_condition = !empty($schema_enabled_exists) ? "AND schema_enabled = 1" : "";
        
        // Check countries first
        $country_query = "SELECT *, 'country' as location_level FROM {$wpdb->prefix}mlocation_country WHERE slug = %s";
        if (!empty($schema_enabled_exists)) {
            $country_query .= " AND schema_enabled = 1";
        }
        $country = $wpdb->get_row($wpdb->prepare($country_query, $subdomain), ARRAY_A);
            
        if ($country) {
            $location = $country;
        } else {
            // Check counties
            $county_query = "SELECT *, 'county' as location_level FROM {$wpdb->prefix}mlocation_county WHERE slug = %s";
            if (!empty($schema_enabled_exists)) {
                $county_query .= " AND schema_enabled = 1";
            }
            $county = $wpdb->get_row($wpdb->prepare($county_query, $subdomain), ARRAY_A);
                
            if ($county) {
                $location = $county;
            } else {
                // Check towns
                $town_query = "SELECT *, 'town' as location_level FROM {$wpdb->prefix}mlocation_town WHERE slug = %s";
                if (!empty($schema_enabled_exists)) {
                    $town_query .= " AND schema_enabled = 1";
                }
                $town = $wpdb->get_row($wpdb->prepare($town_query, $subdomain), ARRAY_A);
                    
                if ($town) {
                    $location = $town;
                }
            }
        }
        
        return $location;
    }
    
    /**
     * Generate appropriate schema markup based on location type
     */
    private static function generate_schema_markup($location) {
        $base_url = get_site_url();
        $current_url = (is_ssl() ? 'https://' : 'http://') . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI'];
        
        switch ($location['location_type']) {
            case 'physical':
                return self::generate_physical_business_schema($location, $current_url);
                
            case 'service_area':
                return self::generate_service_area_schema($location, $current_url);
                
            case 'seo_only':
            default:
                return self::generate_seo_content_schema($location, $current_url);
        }
    }
    
    /**
     * Generate LocalBusiness schema for physical locations
     */
    private static function generate_physical_business_schema($location, $current_url) {
        if (empty($location['street_address'])) {
            // Can't claim physical business without address
            return null;
        }
        
        $schema = array(
            '@context' => 'https://schema.org',
            '@type' => 'LocalBusiness',
            'name' => $location['business_name'] ?: get_bloginfo('name') . ' - ' . $location['country_name'] ?? $location['county_name'] ?? $location['town_name'],
            'url' => $current_url,
            'address' => array(
                '@type' => 'PostalAddress',
                'streetAddress' => $location['street_address'],
                'addressLocality' => $location['town_name'] ?? $location['county_name'] ?? $location['country_name'],
                'postalCode' => $location['postal_code'] ?: null,
                'addressCountry' => 'GB' // Adjust as needed
            )
        );
        
        // Add GPS coordinates if available
        if (!empty($location['latitude']) && !empty($location['longitude'])) {
            $schema['geo'] = array(
                '@type' => 'GeoCoordinates',
                'latitude' => (float)$location['latitude'],
                'longitude' => (float)$location['longitude']
            );
        }
        
        // Add business type
        if (!empty($location['business_type'])) {
            $schema['@type'] = $location['business_type']; // e.g., 'Restaurant', 'Store'
        }
        
        // Add contact information
        if (!empty($location['phone_number'])) {
            $schema['telephone'] = $location['phone_number'];
        }
        
        if (!empty($location['email'])) {
            $schema['email'] = $location['email'];
        }
        
        // Add business hours
        if (!empty($location['business_hours'])) {
            $hours = json_decode($location['business_hours'], true);
            if ($hours && is_array($hours)) {
                $schema['openingHours'] = $hours;
            }
        }
        
        // Add description
        if (!empty($location['business_description'])) {
            $schema['description'] = $location['business_description'];
        }
        
        return $schema;
    }
    
    /**
     * Generate Organization + Service schema for service area businesses
     */
    private static function generate_service_area_schema($location, $current_url) {
        $schema = array(
            '@context' => 'https://schema.org',
            '@type' => 'Organization',
            'name' => $location['business_name'] ?: get_bloginfo('name'),
            'url' => $current_url,
            'areaServed' => array(
                '@type' => 'City',
                'name' => $location['country_name'] ?? $location['county_name'] ?? $location['town_name']
            )
        );
        
        // Add contact point (central business number)
        if (!empty($location['phone_number'])) {
            $schema['contactPoint'] = array(
                '@type' => 'ContactPoint',
                'telephone' => $location['phone_number'],
                'contactType' => 'customer service'
            );
        }
        
        // Add email
        if (!empty($location['email'])) {
            $schema['email'] = $location['email'];
        }
        
        // Add service radius if specified
        if (!empty($location['service_radius'])) {
            $schema['areaServed']['geoRadius'] = $location['service_radius'] . ' miles';
        }
        
        // Add description
        if (!empty($location['business_description'])) {
            $schema['description'] = $location['business_description'];
        }
        
        return $schema;
    }
    
    /**
     * Generate WebPage schema for SEO-only locations
     */
    private static function generate_seo_content_schema($location, $current_url) {
        $schema = array(
            '@context' => 'https://schema.org',
            '@type' => 'WebPage',
            'name' => get_the_title() ?: get_bloginfo('name') . ' - ' . ($location['country_name'] ?? $location['county_name'] ?? $location['town_name']),
            'url' => $current_url,
            'about' => array(
                '@type' => 'Service',
                'serviceArea' => array(
                    '@type' => 'City',
                    'name' => $location['country_name'] ?? $location['county_name'] ?? $location['town_name']
                )
            )
        );
        
        // Add description if available
        if (!empty($location['business_description'])) {
            $schema['description'] = $location['business_description'];
        }
        
        return $schema;
    }
    
    /**
     * Enqueue admin scripts
     */
    public static function enqueue_admin_scripts($hook) {
        // Only load on location management pages
        if (strpos($hook, 'location-settings') === false) {
            return;
        }
        
        wp_enqueue_script('ml-schema-admin', plugins_url('js/schema-admin.js', __FILE__), array('jquery'), '3.2.3', true);
        wp_localize_script('ml-schema-admin', 'mlSchemaAjax', array(
            'ajaxurl' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('ml_schema_nonce')
        ));
        
        wp_enqueue_style('ml-schema-admin', plugins_url('css/schema-admin.css', __FILE__), array(), '3.2.3');
    }
    
    /**
     * AJAX handler to save location schema data
     */
    public static function ajax_save_location_schema() {
        // Security checks
        if (!wp_verify_nonce($_POST['nonce'], 'ml_schema_nonce') || !current_user_can('manage_options')) {
            wp_send_json_error('Security check failed');
        }
        
        global $wpdb;
        
        $location_id = absint($_POST['location_id']);
        $location_level = sanitize_text_field($_POST['location_level']);
        
        if (!$location_id || !in_array($location_level, ['country', 'county', 'town'])) {
            wp_send_json_error('Invalid location data');
        }
        
        // Sanitize schema data
        $schema_data = array(
            'location_type' => sanitize_text_field($_POST['location_type']),
            'business_name' => sanitize_text_field($_POST['business_name']),
            'business_type' => sanitize_text_field($_POST['business_type']),
            'phone_number' => sanitize_text_field($_POST['phone_number']),
            'email' => sanitize_email($_POST['email']),
            'website_url' => esc_url_raw($_POST['website_url']),
            'street_address' => sanitize_text_field($_POST['street_address']),
            'postal_code' => sanitize_text_field($_POST['postal_code']),
            'service_radius' => absint($_POST['service_radius']),
            'business_hours' => wp_kses_post($_POST['business_hours']),
            'business_description' => wp_kses_post($_POST['business_description']),
            'schema_enabled' => absint($_POST['schema_enabled'])
        );
        
        // Determine table name
        $table_name = $wpdb->prefix . 'mlocation_' . $location_level;
        
        // Update database
        $result = $wpdb->update(
            $table_name,
            $schema_data,
            array('id' => $location_id),
            array('%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%d', '%s', '%s', '%d'),
            array('%d')
        );
        
        if ($result !== false) {
            wp_send_json_success('Schema data saved successfully');
        } else {
            wp_send_json_error('Failed to save schema data');
        }
    }
    
    /**
     * AJAX handler to get location schema data
     */
    public static function ajax_get_location_schema() {
        // Security checks
        if (!wp_verify_nonce($_POST['nonce'], 'ml_schema_nonce') || !current_user_can('manage_options')) {
            wp_send_json_error('Security check failed');
        }
        
        global $wpdb;
        
        $location_id = absint($_POST['location_id']);
        $location_level = sanitize_text_field($_POST['location_level']);
        
        if (!$location_id || !in_array($location_level, ['country', 'county', 'town'])) {
            wp_send_json_error('Invalid location data');
        }
        
        // Get schema data
        $table_name = $wpdb->prefix . 'mlocation_' . $location_level;
        $location = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$table_name} WHERE id = %d", $location_id), ARRAY_A);
        
        if ($location) {
            wp_send_json_success($location);
        } else {
            wp_send_json_error('Location not found');
        }
    }
    
    /**
     * Get Google-compliant business types
     */
    public static function get_business_types() {
        return array(
            'LocalBusiness' => 'General Local Business',
            'Restaurant' => 'Restaurant',
            'Store' => 'Retail Store',
            'AutoDealer' => 'Auto Dealer',
            'BeautySalon' => 'Beauty Salon',
            'Dentist' => 'Dentist',
            'Doctor' => 'Doctor',
            'Electrician' => 'Electrician',
            'Florist' => 'Florist',
            'Gym' => 'Gym/Fitness Center',
            'HairSalon' => 'Hair Salon',
            'Hotel' => 'Hotel',
            'Lawyer' => 'Law Firm',
            'Plumber' => 'Plumber',
            'RealEstateAgent' => 'Real Estate Agent',
            'TravelAgency' => 'Travel Agency'
        );
    }
}

// Initialize the schema system
MultiLocations_LocalBusinessSchema::init();