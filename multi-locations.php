<?php
/*
Plugin Name: Multi Locations
Plugin URI:
Description: Add Multiple versions of the same website as a subdomain allowing for greater ease in creating standalone local versions of your website
Author: Jody Nesbitt
Author URI: https://campaigns.io
Version: 3.3.0
License: GPLv2 or later

 */

// Debug: Log when plugin file is loaded
if (function_exists('ml_log')) {
    ml_log("MULTI LOCATIONS TEST: Plugin file loaded, is_admin=" . (is_admin() ? 'true' : 'false'));
} else {
    error_log("[" . date('Y-m-d H:i:s') . "] MULTI LOCATIONS TEST: Plugin file loaded, is_admin=" . (is_admin() ? 'true' : 'false'));
}

// Suppress deprecation warnings for Multi Locations admin pages only
if (is_admin() && isset($_GET['page']) && $_GET['page'] &&
    (strpos($_GET['page'], 'multi-location') !== false || 
     strpos($_GET['page'], 'add-country') !== false ||
     strpos($_GET['page'], 'add-county') !== false ||
     strpos($_GET['page'], 'add-town') !== false ||
     strpos($_GET['page'], 'edit-country') !== false ||
     strpos($_GET['page'], 'edit-county') !== false ||
     strpos($_GET['page'], 'edit-town') !== false ||
     strpos($_GET['page'], 'manage-locations') !== false ||
     strpos($_GET['page'], 'cache-management') !== false ||
     strpos($_GET['page'], 'bot-blocking') !== false ||
     strpos($_GET['page'], 'location-settings') !== false)) {
    
    set_error_handler(function($errno, $errstr, $errfile, $errline) {
        // Only suppress errors from Multi Locations plugin files
        if ($errno === E_DEPRECATED && 
            $errfile && strpos($errfile, 'multi-locations') !== false &&
            $errstr && (strpos($errstr, 'Passing null to parameter') !== false ||
             strpos($errstr, 'strip_tags()') !== false ||
             strpos($errstr, 'strpos()') !== false ||
             strpos($errstr, 'str_replace()') !== false)) {
            return true; // Suppress the warning
        }
        return false; // Let other errors through
    }, E_DEPRECATED);
}

// define('__ROOT__', dirname(dirname(dirname(__FILE__))));

/** Load all of the necessary class files for the plugin */


// Load Kernl update checker first (per documentation)
require_once __DIR__ . '/kernl-update-checker/kernl-update-checker.php';
$MyUpdateChecker = Puc_v4_Factory::buildUpdateChecker(
    'https://kernl.us/api/v1/updates/6528f6f68c451d7ea0352381/',
    __FILE__,
    'multi-locations'
);

// Load logger system
require_once __DIR__ . '/includes/ml-logger.php';

// Proactive log monitor moved to standalone CSI plugin
// require_once __DIR__ . '/includes/proactive-log-monitor.php';

// Logging system is now properly controlled via admin interface

spl_autoload_register('MultiLocations::autoload');
global $multilocation_db_version;
add_option("multilocation_db_version", "1.1.3"); // new vesrion with mlocation_town table updated
register_activation_hook(__FILE__, 'multilocation_install');
register_deactivation_hook(__FILE__, 'multilocation_deactivate');

// Prevent multiple initialization
if (!defined('MULTILOCATION_PLUGIN_LOADED')) {
    define('MULTILOCATION_PLUGIN_LOADED', true);
    
    // Flush rewrite rules on activation and when version changes
    add_action('wp_loaded', function() {
        static $initialized = false;
        if ($initialized) {
            return; // Prevent multiple initialization
        }
        $initialized = true;
        
        $current_version = get_option('multilocation_plugin_version', '0');
        $plugin_version = '3.3.0';
        
        if (version_compare($current_version, $plugin_version, '<')) {
            // Run database schema updates for new versions
            multilocation_update_database_schema();
            
            if (class_exists('MultiLocations_PageUrlHandler')) {
                MultiLocations_PageUrlHandler::flush_rewrite_rules();
            }
            update_option('multilocation_plugin_version', $plugin_version);
        }
        
        // Only check for missing tables if we detect a potential issue
        // This avoids unnecessary database queries on every page load
        if (get_transient('multilocation_check_tables') === false) {
            multilocation_ensure_tables_exist();
            // Set transient to prevent checking again for 24 hours
            set_transient('multilocation_check_tables', true, DAY_IN_SECONDS);
        }
        
        // Ensure proper URL handling components are loaded based on mode
        $options = get_option('multilocation_setting_option', array());
        $location_mode = $options['location_mode'] ?? 'subdomain';
        
        // Temporarily disable initialization logging to debug the toggle issue
        // $logger = MultiLocations_Logger::get_instance();
        // if ($logger->is_logging_enabled()) {
        //     $logger->debug("Plugin Load: location_mode = " . $location_mode);
        //     $logger->debug("Plugin files updated successfully");
        //     if (defined('WP_DEBUG') && WP_DEBUG) {
        //         $logger->debug("WP_DEBUG is enabled");
        //         $logger->debug("Plugin options", $options);
        //     } else {
        //         $logger->debug("WP_DEBUG is disabled");
        //     }
        // }
        
        if ($location_mode === 'page') {
            // Ensure page URL handler is loaded for page mode
            if (!class_exists('MultiLocations_PageUrlHandler')) {
                require_once plugin_dir_path(__FILE__) . 'includes/page-url-handler.php';
            }
            // CRITICAL FIX: Actually initialize the URL handler (not just load the class)
            // This was the missing piece causing 404s on live server
            MultiLocations_PageUrlHandler::init();
            
            // Temporarily disable PageUrlHandler logging to debug the toggle issue
            // if ($logger->is_logging_enabled()) {
            //     $logger->debug("PageUrlHandler initialized for page mode");
            // }
    } else {
        // Temporarily disable subdomain mode logging to debug the toggle issue
        // if ($logger->is_logging_enabled()) {
        //     $logger->debug("Using subdomain mode, PageUrlHandler not initialized");
        // }
    }
    });
} // End of MULTILOCATION_PLUGIN_LOADED check

// Debug notice removed to clean up admin interface


// Register meta boxes for locationtemplate post type
add_action('add_meta_boxes', 'multilocaton_metaboxes');

// Hook save function for meta boxes
add_action('save_post', 'add_multilocation_template', 10, 2);

// Register REST API endpoints for editor
add_action('rest_api_init', 'register_multilocation_rest_routes');

// Enqueue block editor assets
add_action('enqueue_block_editor_assets', 'enqueue_multilocation_editor_assets');

// Elementor integration removed to improve performance and reduce bloat
function multilocation_install() {
    global $wpdb;
    global $multilocation_db_version;
    require_once ABSPATH . 'wp-admin/includes/upgrade.php';

    $table_name = $wpdb->prefix . "mlocation_country";
    $sqle = "DROP TABLE IF EXISTS $table_name;";
    $sql = "CREATE TABLE $table_name (
        `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
        `country_name` varchar(255) DEFAULT NULL,
        `country_name_option1` varchar(255) DEFAULT NULL,
        `country_name_option2` varchar(255) DEFAULT NULL,
        `slug` varchar(255) DEFAULT NULL,
        `longitude` varchar(100) DEFAULT NULL,
        `latitude` varchar(100) DEFAULT NULL,
        `created` datetime DEFAULT NULL,
        `modified` datetime DEFAULT NULL,
        PRIMARY KEY (`id`)
            );";
    dbDelta($sqle);
    dbDelta($sql);
    $wpdb->query('ALTER TABLE '.$wpdb->prefix.'mlocation_country
     add column if not exists country_name_option1 varchar(255) default NULL
    ');
    $wpdb->query('ALTER TABLE '.$wpdb->prefix.'mlocation_country
     add column if not exists  country_name_option2 varchar(255) default NULL
    ');
    $wpdb->query('ALTER TABLE '.$wpdb->prefix.'mlocation_country
     add column if not exists  longitude varchar(255) default NULL
    ');
    $wpdb->query('ALTER TABLE '.$wpdb->prefix.'mlocation_country
     add column if not exists  latitude varchar(255) default NULL
    ');
    $wpdb->query('ALTER TABLE '.$wpdb->prefix.'mlocation_country
     add column if not exists business_description text default NULL
    ');


    $table_name = $wpdb->prefix . "mlocation_county";
    $sqle = "DROP TABLE IF EXISTS $table_name;";
    $sql = "CREATE TABLE $table_name (
        `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
        `county_name` varchar(255) DEFAULT NULL,
        `county_name_option1` varchar(255) DEFAULT NULL,
        `county_name_option2` varchar(255) DEFAULT NULL,
        `country_id` int(11) DEFAULT NULL,
        `slug` varchar(255) DEFAULT NULL,
        `longitude` varchar(100) DEFAULT NULL,
        `latitude` varchar(100) DEFAULT NULL,
        `created` datetime DEFAULT NULL,
        `modified` datetime DEFAULT NULL,
        PRIMARY KEY (`id`)
            );";
    dbDelta($sqle);
    dbDelta($sql);

    $wpdb->query('ALTER TABLE '.$wpdb->prefix.'mlocation_county
     add column if not exists region varchar(254) default NULL
    ');
    $wpdb->query('ALTER TABLE '.$wpdb->prefix.'mlocation_county
     add column if not exists county_name_option1 varchar(254) default NULL
    ');
    $wpdb->query('ALTER TABLE '.$wpdb->prefix.'mlocation_county
     add column if not exists county_name_option2 varchar(254) default NULL
    ');
    $wpdb->query('ALTER TABLE '.$wpdb->prefix.'mlocation_county
     add column if not exists longitude varchar(254) default NULL
    ');
    $wpdb->query('ALTER TABLE '.$wpdb->prefix.'mlocation_county
     add column if not exists latitude varchar(254) default NULL
    ');
    $wpdb->query('ALTER TABLE '.$wpdb->prefix.'mlocation_county
     add column if not exists business_description text default NULL
    ');


    $table_name = $wpdb->prefix . "mlocation_town";
    $sqle = "DROP TABLE IF EXISTS $table_name;";
    $sql = "CREATE TABLE $table_name (
        `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
        `town_name` varchar(255) DEFAULT NULL,
        `town_name_option1` varchar(255) DEFAULT NULL,
        `town_name_option2` varchar(255) DEFAULT NULL,
        `slug` varchar(255) DEFAULT NULL,
        `country_id` int(11) DEFAULT NULL,
        `county_id` int(11) DEFAULT NULL,
        `longitude` varchar(100) DEFAULT NULL,
        `latitude` varchar(100) DEFAULT NULL,
        `created` datetime DEFAULT NULL,
        `modified` datetime DEFAULT NULL,
        PRIMARY KEY (`id`)
            );";
    dbDelta($sql);
    $wpdb->query('ALTER TABLE '.$wpdb->prefix.'mlocation_town
     add column if not exists town_name_option1 varchar(255) default NULL
    ');
    $wpdb->query('ALTER TABLE '.$wpdb->prefix.'mlocation_town
     add column if not exists town_name_option2 varchar(255) default NULL
    ');
    $wpdb->query('ALTER TABLE '.$wpdb->prefix.'mlocation_town
     add column if not exists longitude varchar(100) default NULL
    ');
    $wpdb->query('ALTER TABLE '.$wpdb->prefix.'mlocation_town
     add column if not exists latitude varchar(100) default NULL
    ');
    
    // Add schema/SEO columns for enhanced location data
    $wpdb->query('ALTER TABLE '.$wpdb->prefix.'mlocation_town
     add column if not exists schema_enabled tinyint(1) default 1
    ');
    $wpdb->query('ALTER TABLE '.$wpdb->prefix.'mlocation_town
     add column if not exists location_type varchar(50) default "seo_only"
    ');
    $wpdb->query('ALTER TABLE '.$wpdb->prefix.'mlocation_town
     add column if not exists business_name varchar(255) default NULL
    ');
    $wpdb->query('ALTER TABLE '.$wpdb->prefix.'mlocation_town
     add column if not exists business_type varchar(100) default NULL
    ');
    $wpdb->query('ALTER TABLE '.$wpdb->prefix.'mlocation_town
     add column if not exists phone_number varchar(50) default NULL
    ');
    $wpdb->query('ALTER TABLE '.$wpdb->prefix.'mlocation_town
     add column if not exists email varchar(255) default NULL
    ');
    $wpdb->query('ALTER TABLE '.$wpdb->prefix.'mlocation_town
     add column if not exists website_url varchar(500) default NULL
    ');
    $wpdb->query('ALTER TABLE '.$wpdb->prefix.'mlocation_town
     add column if not exists street_address varchar(255) default NULL
    ');
    $wpdb->query('ALTER TABLE '.$wpdb->prefix.'mlocation_town
     add column if not exists postal_code varchar(50) default NULL
    ');
    $wpdb->query('ALTER TABLE '.$wpdb->prefix.'mlocation_town
     add column if not exists service_radius int(11) default NULL
    ');
    $wpdb->query('ALTER TABLE '.$wpdb->prefix.'mlocation_town
     add column if not exists business_hours text default NULL
    ');
    $wpdb->query('ALTER TABLE '.$wpdb->prefix.'mlocation_town
     add column if not exists business_description text default NULL
    ');
    
    // Add snippet columns for meta description uniqueness
    $wpdb->query('ALTER TABLE '.$wpdb->prefix.'mlocation_town
     add column if not exists snippet1 varchar(255) default NULL
    ');
    $wpdb->query('ALTER TABLE '.$wpdb->prefix.'mlocation_town
     add column if not exists snippet2 varchar(255) default NULL
    ');
    $wpdb->query('ALTER TABLE '.$wpdb->prefix.'mlocation_town
     add column if not exists snippet3 varchar(255) default NULL
    ');
    $wpdb->query('ALTER TABLE '.$wpdb->prefix.'mlocation_town
     add column if not exists snippet4 varchar(255) default NULL
    ');
    $wpdb->query('ALTER TABLE '.$wpdb->prefix.'mlocation_town
     add column if not exists snippet5 varchar(255) default NULL
    ');



    $table_name = $wpdb->prefix . "mlocation_images";
    $sqle = "DROP TABLE IF EXISTS $table_name;";
    $sql = "CREATE TABLE $table_name (
        `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
        `parent_id` int(11) DEFAULT NULL,
        `country_id` int(11) DEFAULT NULL,
        `county_id` int(11) DEFAULT NULL,
        `town_id` int(11) DEFAULT NULL,
        `file_name` varchar(255) DEFAULT NULL,
        `file_path` varchar(255) DEFAULT NULL,
        `file_title` varchar(255) DEFAULT NULL,
        `file_description` varchar(500) DEFAULT NULL,
        `status` int(11) DEFAULT NULL,
        `created` datetime DEFAULT NULL,
        `modified` datetime DEFAULT NULL,
        PRIMARY KEY (`id`)
            );";
    dbDelta($sqle);
    dbDelta($sql);

    $wpdb->query('ALTER TABLE '.$wpdb->prefix.'mlocation_images
     add column if not exists town_id int(11) default NULL
    ');
    $wpdb->query('ALTER TABLE '.$wpdb->prefix.'mlocation_images
     add column if not exists file_name varchar(255) default NULL
    ');
    $wpdb->query('ALTER TABLE '.$wpdb->prefix.'mlocation_images
     add column if not exists file_path varchar(255) default NULL
    ');
    $wpdb->query('ALTER TABLE '.$wpdb->prefix.'mlocation_images
     add column if not exists file_title varchar(255) default NULL
    ');
    $wpdb->query('ALTER TABLE '.$wpdb->prefix.'mlocation_images
     add column if not exists file_description varchar(255) default NULL
    ');

    $table_name = $wpdb->prefix . "mlocation_spinner_cache";
    $sqle = "DROP TABLE IF EXISTS $table_name;";
    $sql = "CREATE TABLE $table_name (
        `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
        `key` text DEFAULT NULL,
        `value` text DEFAULT NULL,
        `timestamp` int(11) DEFAULT NULL,
        `created` datetime DEFAULT NULL,
        `modified` datetime DEFAULT NULL,
        PRIMARY KEY (`id`)
            );";
    dbDelta($sqle);
    dbDelta($sql);

    // Create location traffic log table
    $table_name = $wpdb->prefix . "mlocation_traffic_log";
    $sql = "CREATE TABLE IF NOT EXISTS $table_name (
        `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
        `location_id` int(11) NOT NULL,
        `location_type` varchar(20) NOT NULL DEFAULT 'town',
        `hits` int(11) unsigned NOT NULL DEFAULT 0,
        `last_visit` datetime DEFAULT NULL,
        `created` datetime DEFAULT CURRENT_TIMESTAMP,
        `modified` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (`id`),
        UNIQUE KEY `unique_location` (`location_id`, `location_type`),
        KEY `idx_hits` (`hits`),
        KEY `idx_last_visit` (`last_visit`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;";
    dbDelta($sql);

    // Create service-specific content table (v3.2.85+)
    $service_table = $wpdb->prefix . 'mlocation_town_service_content';
    $service_table_sql = "CREATE TABLE IF NOT EXISTS {$service_table} (
        id int(11) unsigned NOT NULL AUTO_INCREMENT,
        town_id int(11) unsigned NOT NULL,
        template_id int(11) unsigned NOT NULL,
        service_description1 text DEFAULT NULL,
        service_description2 text DEFAULT NULL,
        service_description3 text DEFAULT NULL,
        service_description4 text DEFAULT NULL,
        service_description5 text DEFAULT NULL,
        created datetime DEFAULT CURRENT_TIMESTAMP,
        modified datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        UNIQUE KEY unique_town_template (town_id, template_id),
        KEY idx_town_id (town_id),
        KEY idx_template_id (template_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";
    dbDelta($service_table_sql);

    // Add performance-critical indexes
    $wpdb->query("CREATE INDEX IF NOT EXISTS idx_country_slug ON {$wpdb->prefix}mlocation_country (slug)");
    $wpdb->query("CREATE INDEX IF NOT EXISTS idx_county_slug ON {$wpdb->prefix}mlocation_county (slug)");
    $wpdb->query("CREATE INDEX IF NOT EXISTS idx_county_country_id ON {$wpdb->prefix}mlocation_county (country_id)");
    $wpdb->query("CREATE INDEX IF NOT EXISTS idx_town_slug ON {$wpdb->prefix}mlocation_town (slug)");
    $wpdb->query("CREATE INDEX IF NOT EXISTS idx_town_county_id ON {$wpdb->prefix}mlocation_town (county_id)");
    $wpdb->query("CREATE INDEX IF NOT EXISTS idx_spinner_cache_key ON {$wpdb->prefix}mlocation_spinner_cache (key(255))");

    add_option("multilocation_db_version", $multilocation_db_version);
    return true;
}

/**
 * Update database schema for new plugin versions
 */
function multilocation_update_database_schema() {
    global $wpdb;
    
    error_log('Multi Locations: Starting database schema update for version 3.2.70');
    
    // Add schema/SEO columns to mlocation_town table
    $wpdb->query('ALTER TABLE '.$wpdb->prefix.'mlocation_town
     ADD COLUMN IF NOT EXISTS schema_enabled tinyint(1) default 1
    ');
    $wpdb->query('ALTER TABLE '.$wpdb->prefix.'mlocation_town
     ADD COLUMN IF NOT EXISTS location_type varchar(50) default "seo_only"
    ');
    $wpdb->query('ALTER TABLE '.$wpdb->prefix.'mlocation_town
     ADD COLUMN IF NOT EXISTS business_name varchar(255) default NULL
    ');
    $wpdb->query('ALTER TABLE '.$wpdb->prefix.'mlocation_town
     ADD COLUMN IF NOT EXISTS business_type varchar(100) default NULL
    ');
    $wpdb->query('ALTER TABLE '.$wpdb->prefix.'mlocation_town
     ADD COLUMN IF NOT EXISTS phone_number varchar(50) default NULL
    ');
    $wpdb->query('ALTER TABLE '.$wpdb->prefix.'mlocation_town
     ADD COLUMN IF NOT EXISTS email varchar(255) default NULL
    ');
    $wpdb->query('ALTER TABLE '.$wpdb->prefix.'mlocation_town
     ADD COLUMN IF NOT EXISTS website_url varchar(500) default NULL
    ');
    $wpdb->query('ALTER TABLE '.$wpdb->prefix.'mlocation_town
     ADD COLUMN IF NOT EXISTS street_address varchar(255) default NULL
    ');
    $wpdb->query('ALTER TABLE '.$wpdb->prefix.'mlocation_town
     ADD COLUMN IF NOT EXISTS postal_code varchar(50) default NULL
    ');
    $wpdb->query('ALTER TABLE '.$wpdb->prefix.'mlocation_town
     ADD COLUMN IF NOT EXISTS service_radius int(11) default NULL
    ');
    $wpdb->query('ALTER TABLE '.$wpdb->prefix.'mlocation_town
     ADD COLUMN IF NOT EXISTS business_hours text default NULL
    ');
    $wpdb->query('ALTER TABLE '.$wpdb->prefix.'mlocation_town
     ADD COLUMN IF NOT EXISTS business_description text default NULL
    ');
    
    // Add footer fields (check if exists first)
    $footer_columns = ['footer_text', 'footer_image'];
    foreach ($footer_columns as $column) {
        $column_exists = $wpdb->get_results("SHOW COLUMNS FROM {$wpdb->prefix}mlocation_town LIKE '{$column}'");
        if (empty($column_exists)) {
            if ($column === 'footer_text') {
                $wpdb->query("ALTER TABLE {$wpdb->prefix}mlocation_town ADD COLUMN {$column} text default NULL");
            } else {
                $wpdb->query("ALTER TABLE {$wpdb->prefix}mlocation_town ADD COLUMN {$column} varchar(500) default NULL");
            }
            error_log("Multi Locations: Added column {$column} to mlocation_town table");
        }
    }
    
    // Add 5 unique content fields for enhanced SEO content (check if exists first)
    $columns_to_add = ['business_description1', 'business_description2', 'business_description3', 'business_description4', 'business_description5'];
    foreach ($columns_to_add as $column) {
        $column_exists = $wpdb->get_results("SHOW COLUMNS FROM {$wpdb->prefix}mlocation_town LIKE '{$column}'");
        if (empty($column_exists)) {
            $wpdb->query("ALTER TABLE {$wpdb->prefix}mlocation_town ADD COLUMN {$column} text default NULL");
            error_log("Multi Locations: Added column {$column} to mlocation_town table");
        }
    }
    
    // Add snippet columns for meta description uniqueness (v3.2.89)
    $snippet_columns = ['snippet1', 'snippet2', 'snippet3', 'snippet4', 'snippet5'];
    foreach ($snippet_columns as $column) {
        $column_exists = $wpdb->get_results("SHOW COLUMNS FROM {$wpdb->prefix}mlocation_town LIKE '{$column}'");
        if (empty($column_exists)) {
            $result = $wpdb->query("ALTER TABLE {$wpdb->prefix}mlocation_town ADD COLUMN {$column} varchar(255) default NULL");
            if ($result === false) {
                error_log("Multi Locations: Failed to add snippet column {$column} to mlocation_town table. Error: " . $wpdb->last_error);
            } else {
                error_log("Multi Locations: Successfully added snippet column {$column} to mlocation_town table");
            }
        } else {
            error_log("Multi Locations: Snippet column {$column} already exists in mlocation_town table");
        }
    }
    
    // Add business_description to county table
    $wpdb->query('ALTER TABLE '.$wpdb->prefix.'mlocation_county
     ADD COLUMN IF NOT EXISTS business_description text default NULL
    ');
    
    // Add business_description to country table
    $wpdb->query('ALTER TABLE '.$wpdb->prefix.'mlocation_country
     ADD COLUMN IF NOT EXISTS business_description text default NULL
    ');
    
    // Create service-specific content table for v3.2.85
    $service_table = $wpdb->prefix . 'mlocation_town_service_content';
    
    if (function_exists('ml_log')) {
        ml_log("MULTI LOCATIONS TEST: Creating service content table: {$service_table}");
    }
    
    $service_table_sql = "CREATE TABLE IF NOT EXISTS {$service_table} (
        id int(11) unsigned NOT NULL AUTO_INCREMENT,
        town_id int(11) unsigned NOT NULL,
        template_id int(11) unsigned NOT NULL,
        service_description1 text DEFAULT NULL,
        service_description2 text DEFAULT NULL,
        service_description3 text DEFAULT NULL,
        service_description4 text DEFAULT NULL,
        service_description5 text DEFAULT NULL,
        created datetime DEFAULT CURRENT_TIMESTAMP,
        modified datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        UNIQUE KEY unique_town_template (town_id, template_id),
        KEY idx_town_id (town_id),
        KEY idx_template_id (template_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";
    
    require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
    $result = dbDelta($service_table_sql);
    
    if (function_exists('ml_log')) {
        ml_log("MULTI LOCATIONS TEST: dbDelta result: " . print_r($result, true));
    }
    
    // Verify table creation
    $table_exists = $wpdb->get_var("SHOW TABLES LIKE '{$service_table}'");
    if (function_exists('ml_log')) {
        ml_log("MULTI LOCATIONS TEST: Table exists check: " . ($table_exists ? 'YES' : 'NO'));
    }
    
    error_log('Multi Locations: Database schema updated for version 3.2.85');
}

/**
 * Ensure all required tables exist - runs on every plugin load
 * More reliable than version-based updates
 */
function multilocation_ensure_tables_exist() {
    global $wpdb;
    
    // Check if service content table exists
    $service_table = $wpdb->prefix . 'mlocation_town_service_content';
    $table_exists = $wpdb->get_var("SHOW TABLES LIKE '{$service_table}'");
    
    if (!$table_exists) {
        if (function_exists('ml_log')) {
            ml_log("MULTI LOCATIONS: Service content table missing, creating it now");
        }
        
        $service_table_sql = "CREATE TABLE IF NOT EXISTS {$service_table} (
            id int(11) unsigned NOT NULL AUTO_INCREMENT,
            town_id int(11) unsigned NOT NULL,
            template_id int(11) unsigned NOT NULL,
            service_description1 text DEFAULT NULL,
            service_description2 text DEFAULT NULL,
            service_description3 text DEFAULT NULL,
            service_description4 text DEFAULT NULL,
            service_description5 text DEFAULT NULL,
            created datetime DEFAULT CURRENT_TIMESTAMP,
            modified datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY unique_town_template (town_id, template_id),
            KEY idx_town_id (town_id),
            KEY idx_template_id (template_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";
        
        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        $result = dbDelta($service_table_sql);
        
        // Verify creation
        $table_exists_after = $wpdb->get_var("SHOW TABLES LIKE '{$service_table}'");
        if (function_exists('ml_log')) {
            ml_log("MULTI LOCATIONS: Service content table creation " . ($table_exists_after ? 'SUCCESS' : 'FAILED'));
        }
    }
    
    // Add more table checks here as needed in the future
    // This function can be extended to check for other missing tables
}

function multilocation_deactivate() {
    wp_clear_scheduled_hook('multilocation_cache_cleanup');
}

/**
 * Init Singleton Class.
 */

class MultiLocations {
    private static $instance = false;

    const MIN_PHP_VERSION = '5.2.4';
    const MIN_WP_VERSION = '3.3';
    const TEXT_DOMAIN = 'multi-locations';
    const OPTION_KEY = 'multi_locations_rev3a';
    const FILE = __FILE__;

    /**
     * Singleton class
     */
    public static function getInstance() {
        if (function_exists('ml_log')) {
            ml_log("MULTI LOCATIONS TEST: getInstance() called");
        }
        if (!self::$instance) {
            if (function_exists('ml_log')) {
                ml_log("MULTI LOCATIONS TEST: Creating new instance");
            }
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Constructor.
     * Initializes the plugin by setting localization, filters, and
     * administration functions.
     */
    private function __construct() {
        if (function_exists('ml_log')) {
            ml_log("MULTI LOCATIONS TEST: Constructor called");
        }

        if (!$this->testHost()) {
            if (function_exists('ml_log')) {
                ml_log("MULTI LOCATIONS TEST: testHost failed, returning");
            }
            return;
        }
        
        // Skip initialization if any plugin is being activated to prevent conflicts
        if (defined('WP_ACTIVATING_PLUGIN') || (isset($_GET['action']) && $_GET['action'] === 'activate')) {
            if (function_exists('ml_log')) {
                ml_log("MULTI LOCATIONS TEST: Plugin activation detected, skipping init");
            }
            return;
        }
        
        if (function_exists('ml_log')) {
            ml_log("MULTI LOCATIONS TEST: Constructor proceeding to initialization");
        }
        
        add_action('init', array($this, 'textDomain'));
        register_uninstall_hook(__FILE__, array(__class__, 'uninstall'));

        // Only initialize these classes when not activating plugin
        if (!defined('WP_ACTIVATING_PLUGIN')) {
            new MultiLocations_Mod;
            
            // Lazy load admin class only when needed
            if (is_admin()) {
                if (function_exists('ml_log')) {
                    ml_log("MULTI LOCATIONS TEST: is_admin() is true, creating admin class");
                }
                $GLOBALS['multilocation_admin'] = new MultiLocations_Admin;
            }
        }

    }


    /**
     * PSR-0 compliant autoloader to load classes as needed.
     *
     * @since  2.1
     *
     * @param  string  $classname  The name of the class
     * @return null    Return early if the class name does not start with the
     *                 correct prefix
     */
    public static function autoload($className) {

        if (__class__ !== mb_substr($className, 0, strlen(__class__))) {
            return;
        }

        // Remove MultiLocations prefix and convert to lowercase
        $className = ltrim($className, '\\');
        $className = str_replace('MultiLocations_', '', $className);
        
        // Convert class name to lowercase filename
        $fileName = plugin_dir_path(__FILE__) . 'lib/' . strtolower($className) . '.php';
        
        if (file_exists($fileName)) {
            require $fileName;
        }
    }

    /**
     * Loads the plugin text domain for translation
     */
    public function textDomain() {
        $domain = self::TEXT_DOMAIN;
        $locale = apply_filters('plugin_locale', get_locale(), $domain);
        load_textdomain(
            $domain,
            WP_LANG_DIR . '/' . $domain . '/' . $domain . '-' . $locale . '.mo'
        );
        load_plugin_textdomain(
            $domain,
            false,
            dirname(plugin_basename(__FILE__)) . '/lang/'
        );
    }

    /**
     * Fired when the plugin is uninstalled.
     */
    public function uninstall() {
        delete_option(self::OPTION_KEY);
    }

    // -------------------------------------------------------------------------
    // Environment Checks
    // -------------------------------------------------------------------------

    /**
     * Checks PHP and WordPress versions.
     */
    private function testHost() {
        if (function_exists('ml_log')) {
            ml_log("MULTI LOCATIONS TEST: testHost() called, PHP=" . PHP_VERSION);
        }
        // Check if PHP is too old
        if (version_compare(PHP_VERSION, self::MIN_PHP_VERSION, '<')) {
            if (function_exists('ml_log')) {
                ml_log("MULTI LOCATIONS TEST: PHP version too old");
            }
            // Display notice
            add_action('admin_notices', array(&$this, 'phpVersionError'));
            return false;
        }

        // Check if WordPress is too old
        global $wp_version;
        if (function_exists('ml_log')) {
            ml_log("MULTI LOCATIONS TEST: WordPress version: " . $wp_version);
        }
        if (version_compare($wp_version, self::MIN_WP_VERSION, '<')) {
            if (function_exists('ml_log')) {
                ml_log("MULTI LOCATIONS TEST: WordPress version too old");
            }
            add_action('admin_notices', array(&$this, 'wpVersionError'));
            return false;
        }
        if (function_exists('ml_log')) {
            ml_log("MULTI LOCATIONS TEST: testHost() passed");
        }
        return true;
    }

    /**
     * Displays a warning when installed on an old PHP version.
     */
    public function phpVersionError() {
        echo '<div class="error"><p><strong>';
        printf(
            'Error: %3$s requires PHP version %1$s or greater.<br/>' .
            'Your installed PHP version: %2$s',
            self::MIN_PHP_VERSION,
            PHP_VERSION,
            $this->getPluginName()
        );
        echo '</strong></p></div>';
    }

    /**
     * Displays a warning when installed in an old Wordpress version.
     */
    public function wpVersionError() {
        echo '<div class="error"><p><strong>';
        printf(
            'Error: %2$s requires WordPress version %1$s or greater.',
            self::MIN_WP_VERSION,
            $this->getPluginName()
        );
        echo '</strong></p></div>';
    }

    /**
     * Get the name of this plugin.
     *
     * @return string The plugin name.
     */
    private function getPluginName() {
        $data = get_plugin_data(self::FILE);
        return $data['Name'];
    }
}

function add_my_var($public_query_vars) {
    $public_query_vars[] = 'custom_page';
    //$public_query_vars[] = 'custom_domain';
    return $public_query_vars;
}

// Content processing functions moved to includes/content-processing.php
// Functions moved: getAllCounties(), display_post_content(), getByCountry(), getByCounty(), getByService(), getByTown(), getCountyByTownSlug()

/* MOVED TO includes/content-processing.php
function display_post_content($content) {
    // Debug logging to understand content processing
    if (strpos($content, '[town-unique') !== false) {
    }
    
    // Skip during plugin activation or if not in proper context
    if (defined('WP_ACTIVATING_PLUGIN') || !isset($GLOBALS['wp_query']) || is_admin()) {
        return $content;
    }
    
    global $wpdb;
    global $wp_query;
    $query = $wp_query->query_vars;

    $page = isset($query['pagename'])?$query['pagename']:'';
    $host = get_domain($_SERVER['SERVER_NAME']);
    $currenthost = parse_url($_SERVER['HTTP_HOST']);
    $subdomain  = explode(".", $currenthost['path']);
    $subdomain = array_shift($subdomain);
    $slug = $subdomain;

    $siteUrl = get_site_url();
    $siteUrl = strtr($siteUrl, array('https://' => '', 'https://' => '', 'www.' => ''));
    $check = strtr($currenthost['path'], array('https://' => '', 'https://' => '', 'www.' => '', $siteUrl => ''));
    $check = explode('.', $check);

    if (count($check) > 2) {
//      return $content; //Added By Digvijay
        //         global $wp_query;
        //         $wp_query->set_404();
        //         status_header(404);
        //         get_template_part(404);
        //         exit();
    }

    // Security: Use prepared statements and sanitize subdomain
    $subdomain = sanitize_title($subdomain);
    $countryExist = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$wpdb->prefix}mlocation_country WHERE slug = %s", $subdomain), ARRAY_A);
    $countyExist = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$wpdb->prefix}mlocation_county WHERE slug = %s", $subdomain), ARRAY_A);
    $townExist = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$wpdb->prefix}mlocation_town WHERE slug = %s", $subdomain), ARRAY_A);

    if (count($check) > 1 && !$countryExist && !$countyExist && !$townExist) {
//      return $content."000000"; //Added By Digvijay
        //         global $wp_query;
        //         $wp_query->set_404();
        //         status_header(404);
        //         get_template_part(404);
        //         exit();
    }

    if (!$page) {
        //home page or index
        //getting page detail by slug
        if ($countyExist) {
            // Track location hit
            if (class_exists('MultiLocations_Admin')) {
                MultiLocations_Admin::track_location_hit($countyExist['id'], 'county');
            }
            
            $content = preg_replace('/' . preg_quote('[NAME]') . '/i', $countyExist['county_name'], $content);
            $content = preg_replace('/' . preg_quote('{NAME}') . '/i', $countyExist['county_name'], $content);
            $content = preg_replace('/' . preg_quote('[NAME1]') . '/i', $countyExist['county_name_option1'], $content);
            $content = preg_replace('/' . preg_quote('{NAME1}') . '/i', $countyExist['county_name_option1'], $content);
            $content = preg_replace('/' . preg_quote('[NAME2]') . '/i', $countyExist['county_name_option2'], $content);
            $content = preg_replace('/' . preg_quote('{NAME2}') . '/i', $countyExist['county_name_option2'], $content);
            $content = preg_replace('/' . preg_quote('{ALL-LOCATION}') . '/i', getByCounty($slug), $content);
            $content = preg_replace('/' . preg_quote('[ALL-LOCATION]') . '/i', getByCounty($slug), $content);
        } elseif ($countryExist) {
            // Track location hit
            if (class_exists('MultiLocations_Admin')) {
                MultiLocations_Admin::track_location_hit($countryExist['id'], 'country');
            }

            $content = preg_replace('/' . preg_quote('[NAME]') . '/i', $countryExist['country_name'], $content);
            $content = preg_replace('/' . preg_quote('{NAME}') . '/i', $countryExist['country_name'], $content);

            $content = preg_replace('/' . preg_quote('[NAME1]') . '/i', $countryExist['country_name_option1'], $content);
            $content = preg_replace('/' . preg_quote('{NAME1}') . '/i', $countryExist['country_name_option1'], $content);

            $content = preg_replace('/' . preg_quote('[NAME2]') . '/i', $countryExist['country_name_option2'], $content);
            $content = preg_replace('/' . preg_quote('{NAME2}') . '/i', $countryExist['country_name_option2'], $content);

            $content = preg_replace('/' . preg_quote('{ALL-LOCATION}') . '/i', getByCountry($slug), $content);
            $content = preg_replace('/' . preg_quote('[ALL-LOCATION]') . '/i', getByCountry($slug), $content);
        } elseif ($townExist) {
            // Track location hit
            if (class_exists('MultiLocations_Admin')) {
                MultiLocations_Admin::track_location_hit($townExist['id'], 'town');
            }
            
            $content = preg_replace('/' . preg_quote('[NAME]') . '/i', $townExist['town_name'], $content);
            $content = preg_replace('/' . preg_quote('{NAME}') . '/i', $townExist['town_name'], $content);

            $content = preg_replace('/' . preg_quote('[NAME1]') . '/i', $townExist['town_name_option1'], $content);
            $content = preg_replace('/' . preg_quote('{NAME1}') . '/i', $townExist['town_name_option1'], $content);

            $content = preg_replace('/' . preg_quote('[NAME2]') . '/i', $townExist['town_name_option2'], $content);
            $content = preg_replace('/' . preg_quote('{NAME2}') . '/i', $townExist['town_name_option2'], $content);

            $content = preg_replace('/' . preg_quote('{ALL-LOCATION}') . '/i', getByTown($slug), $content);
            $content = preg_replace('/' . preg_quote('[ALL-LOCATION]') . '/i', getByTown($slug), $content);
        } else {
            if (!empty($subdomain)  && !$countryExist && !$countyExist && !$townExist) {
            // var_dump(strpos($host,$subdomain));
            // var_dump(is_home());
            // echo site_url();
            // die();
            if(strpos($host,$subdomain) ===false ){
                wp_redirect(site_url());
                exit;
            }

        }
            $content = preg_replace('/' . preg_quote('[NAME]') . '/i', '', $content);
            $content = preg_replace('/' . preg_quote('{NAME}') . '/i', '', $content);

            $content = preg_replace('/' . preg_quote('[NAME1]') . '/i', '', $content);
            $content = preg_replace('/' . preg_quote('{NAME1}') . '/i', '', $content);

            $content = preg_replace('/' . preg_quote('[NAME2]') . '/i', '', $content);
            $content = preg_replace('/' . preg_quote('{NAME2}') . '/i', '', $content);

            $content = preg_replace('/' . preg_quote('{ALL-LOCATION}') . '/i', getByService($slug), $content);
            $content = preg_replace('/' . preg_quote('[ALL-LOCATION]') . '/i', getByService($slug), $content);
        }
        $content = preg_replace('/' . preg_quote('[ALL-COUNTY]') . '/i', getAllCounties(), $content);
        return $content;
    }

    if ($currenthost['path'] != $host) {

        //subdomain
        $path = get_page_by_path($page);
        if ($path) {

            //getting page detail by slug
            if ($countyExist) {
                $content = preg_replace('/' . preg_quote('[NAME]') . '/i', $countyExist['county_name'], $content);
                $content = preg_replace('/' . preg_quote('{NAME}') . '/i', $countyExist['county_name'], $content);

                $content = preg_replace('/' . preg_quote('[NAME1]') . '/i', $countyExist['county_name_option1'], $content);
                $content = preg_replace('/' . preg_quote('{NAME1}') . '/i', $countyExist['county_name_option1'], $content);

                $content = preg_replace('/' . preg_quote('[NAME2]') . '/i', $countyExist['county_name_option2'], $content);
                $content = preg_replace('/' . preg_quote('{NAME2}') . '/i', $countyExist['county_name_option2'], $content);

                $content = preg_replace('/' . preg_quote('{ALL-LOCATION}') . '/i', getByCounty($slug), $content);
                $content = preg_replace('/' . preg_quote('[ALL-LOCATION]') . '/i', getByCounty($slug), $content);

            } elseif ($countryExist) {

                $content = preg_replace('/' . preg_quote('[NAME]') . '/i', $countryExist['country_name'], $content);
                $content = preg_replace('/' . preg_quote('{NAME}') . '/i', $countryExist['country_name'], $content);

                $content = preg_replace('/' . preg_quote('[NAME1]') . '/i', $countryExist['country_name_option1'], $content);
                $content = preg_replace('/' . preg_quote('{NAME1}') . '/i', $countryExist['country_name_option1'], $content);

                $content = preg_replace('/' . preg_quote('[NAME2]') . '/i', $countryExist['country_name_option2'], $content);
                $content = preg_replace('/' . preg_quote('{NAME2}') . '/i', $countryExist['country_name_option2'], $content);

                $content = preg_replace('/' . preg_quote('[ALL-LOCATION]') . '/i', getByCountry($slug), $content);
                $content = preg_replace('/' . preg_quote('{ALL-LOCATION}') . '/i', getByCountry($slug), $content);

            } elseif ($townExist) {
                $content = preg_replace('/' . preg_quote('[NAME]') . '/i', $townExist['town_name'], $content);
                $content = preg_replace('/' . preg_quote('{NAME}') . '/i', $townExist['town_name'], $content);

                $content = preg_replace('/' . preg_quote('[NAME1]') . '/i', $townExist['town_name_option1'], $content);
                $content = preg_replace('/' . preg_quote('{NAME1}') . '/i', $townExist['town_name_option1'], $content);

                $content = preg_replace('/' . preg_quote('[NAME2]') . '/i', $townExist['town_name_option2'], $content);
                $content = preg_replace('/' . preg_quote('{NAME2}') . '/i', $townExist['town_name_option2'], $content);
                $content = preg_replace('/' . preg_quote('[ALL-LOCATION]') . '/i', getByTown($slug), $content);
                $content = preg_replace('/' . preg_quote('{ALL-LOCATION}') . '/i', getByTown($slug), $content);
            } else {
                if(strpos($host,$subdomain) ===false ){
                wp_redirect(site_url());
                exit;
            }
                $content = preg_replace('/' . preg_quote('[NAME]') . '/i', '', $content);
                $content = preg_replace('/' . preg_quote('{NAME}') . '/i', '', $content);

                $content = preg_replace('/' . preg_quote('[NAME1]') . '/i', '', $content);
                $content = preg_replace('/' . preg_quote('{NAME1}') . '/i', '', $content);

                $content = preg_replace('/' . preg_quote('[NAME2]') . '/i', '', $content);
                $content = preg_replace('/' . preg_quote('{NAME2}') . '/i', '', $content);

                $content = preg_replace('/' . preg_quote('[ALL-LOCATION]') . '/i', getByService($slug), $content);
                $content = preg_replace('/' . preg_quote('{ALL-LOCATION}') . '/i', getByService($slug), $content);
            }
            $content = preg_replace('/' . preg_quote('[ALL-COUNTY]') . '/i', getAllCounties(), $content);

            return $content;

        } else {
            //404
        }

    } else {
        if ($countyExist) {
            $content = preg_replace('/' . preg_quote('[NAME]') . '/i', $countyExist['county_name'], $content);
            $content = preg_replace('/' . preg_quote('{NAME}') . '/i', $countyExist['county_name'], $content);

            $content = preg_replace('/' . preg_quote('[NAME1]') . '/i', $countyExist['county_name_option1'], $content);
            $content = preg_replace('/' . preg_quote('{NAME1}') . '/i', $countyExist['county_name_option1'], $content);

            $content = preg_replace('/' . preg_quote('[NAME2]') . '/i', $countyExist['county_name_option2'], $content);
            $content = preg_replace('/' . preg_quote('{NAME2}') . '/i', $countyExist['county_name_option2'], $content);

            $content = preg_replace('/' . preg_quote('{ALL-LOCATION}') . '/i', getByCounty(), $content);
            $content = preg_replace('/' . preg_quote('[ALL-LOCATION]') . '/i', getByCounty(), $content);
        } elseif ($countryExist) {

            $content = preg_replace('/' . preg_quote('[NAME]') . '/i', $countryExist['country_name'], $content);
            $content = preg_replace('/' . preg_quote('{NAME}') . '/i', $countryExist['country_name'], $content);

            $content = preg_replace('/' . preg_quote('[NAME1]') . '/i', $countryExist['country_name_option1'], $content);
            $content = preg_replace('/' . preg_quote('{NAME1}') . '/i', $countryExist['country_name_option1'], $content);

            $content = preg_replace('/' . preg_quote('[NAME2]') . '/i', $countryExist['country_name_option2'], $content);
            $content = preg_replace('/' . preg_quote('{NAME2}') . '/i', $countryExist['country_name_option2'], $content);

            $content = preg_replace('/' . preg_quote('[ALL-LOCATION]') . '/i', getByCountry($slug), $content);
            $content = preg_replace('/' . preg_quote('{ALL-LOCATION}') . '/i', getByCountry($slug), $content);
        } elseif ($townExist) {
            $content = preg_replace('/' . preg_quote('[NAME]') . '/i', $townExist['town_name'], $content);
            $content = preg_replace('/' . preg_quote('{NAME}') . '/i', $townExist['town_name'], $content);

            $content = preg_replace('/' . preg_quote('[NAME1]') . '/i', $townExist['town_name_option1'], $content);
            $content = preg_replace('/' . preg_quote('{NAME1}') . '/i', $townExist['town_name_option1'], $content);

            $content = preg_replace('/' . preg_quote('[NAME2]') . '/i', $townExist['town_name_option2'], $content);
            $content = preg_replace('/' . preg_quote('{NAME2}') . '/i', $townExist['town_name_option2'], $content);

            $content = preg_replace('/' . preg_quote('[ALL-LOCATION]') . '/i', getByTown($slug), $content);
            $content = preg_replace('/' . preg_quote('{ALL-LOCATION}') . '/i', getByTown($slug), $content);
        } else {
            if(strpos($host,$subdomain) ===false ){
                wp_redirect(site_url());
                exit;
            }
            $content = preg_replace('/' . preg_quote('[NAME]') . '/i', '', $content);
            $content = preg_replace('/' . preg_quote('{NAME}') . '/i', '', $content);

            $content = preg_replace('/' . preg_quote('[NAME1]') . '/i', '', $content);
            $content = preg_replace('/' . preg_quote('{NAME1}') . '/i', '', $content);

            $content = preg_replace('/' . preg_quote('[NAME2]') . '/i', '', $content);
            $content = preg_replace('/' . preg_quote('{NAME2}') . '/i', '', $content);

            $content = preg_replace('/' . preg_quote('[ALL-LOCATION]') . '/i', getByService(), $content);
            $content = preg_replace('/' . preg_quote('{ALL-LOCATION}') . '/i', getByService(), $content);
        }
        $content = preg_replace('/' . preg_quote('[ALL-COUNTY]') . '/i', getAllCounties(), $content);

        return $content;
    }

}

function output_buffer() {
    // global $wp_rewrite;

    //check if it is page
    // $uri = $_SERVER['REQUEST_URI'];
    // add_rewrite_rule('^(.*)$', 'index.php?custom_page=' . $uri);

    //$wp_rewrite->flush_rules();
}

function getByCountry($country_slug) {

    global $wpdb;
    // $domain   = 'toothwhiteningpros.co.uk';
    $domain = get_domain($_SERVER['SERVER_NAME']);
    $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' || $_SERVER['SERVER_PORT'] == 443) ? "https://" : "http://";
    $location = '';
    //gettting all countries first
    $countries = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$wpdb->prefix}mlocation_country WHERE slug = %s", sanitize_title($country_slug)), ARRAY_A);

    $location .= '<div class="location_list_heading">';
    $location .= ' <a rel="nofollow" href="' . $protocol . $countries['slug'] . '.' . $domain . '">' . $countries['country_name'] . '</a>';
    $location .= '</div>';
    $location .= '<ul>';
    $counties = $wpdb->get_results($wpdb->prepare("SELECT * FROM {$wpdb->prefix}mlocation_county WHERE country_id = %d", absint($countries['id'])), ARRAY_A);
    foreach ($counties as $county) {
        $location .= '<li class="location_list"><a rel="nofollow" href="' . $protocol . $county['slug'] . '.' . $domain . '">' . $county['county_name'] . '</a></li>';
    }
    $location .= '</ul>';

    return $location;
}

function getByCounty($county_slug) {
    global $wpdb;
    // $domain = 'toothwhiteningpros.co.uk';
    $domain = get_domain($_SERVER['SERVER_NAME']);
    $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' || $_SERVER['SERVER_PORT'] == 443) ? "https://" : "http://";
    $county = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$wpdb->prefix}mlocation_county WHERE slug = %s", sanitize_title($county_slug)), ARRAY_A);

    $location = '';
    //gettting all countries first
    $countries = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$wpdb->prefix}mlocation_country WHERE id = %d", absint($county['country_id'])), ARRAY_A);

    $location .= '<div class="location_list_heading">';
    $location .= '<a rel="nofollow" href="' . $protocol . $countries['slug'] . '.' . $domain . '">' . $countries['country_name'] . '</a> <a href="' . $protocol . $county['slug'] . '.' . $domain . '">' . $county['county_name'] . '</a>';
    $location .= '</div>';
    $location .= "<ul>";
    $towns = $wpdb->get_results($wpdb->prepare("SELECT slug, town_name FROM {$wpdb->prefix}mlocation_town WHERE county_id = %d", absint($county['id'])), ARRAY_A);
    foreach ($towns as $town) {
        $location .= '<li class="location_list"><a rel="nofollow" href="' . $protocol . $town['slug'] . '.' . $domain . '">' . $town['town_name'] . '</a></li>';
    }
    $location .= "</ul>";

    return $location;
}

function getByService() {
    global $wpdb;
    // $domain   = 'toothwhiteningpros.co.uk';
    $domain = get_domain($_SERVER['SERVER_NAME']);
    $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' || $_SERVER['SERVER_PORT'] == 443) ? "https://" : "http://";
    $location = '';
    //gettting all countries first
    $countries = $wpdb->get_results("select *, mc.slug as country_slug, c.slug as county_slug from ".$wpdb->prefix."mlocation_country mc
join ".$wpdb->prefix."mlocation_county c
on c.country_id=mc.id", ARRAY_A);
    $countryArray = [];
    $temp = [];
    $countyArray = [];
    foreach($countries as $country) {
        if (!in_array($country['country_name'], $temp)) {
            $temp[] = $country['country_name'];
            $countryArray[] = $country;
        }
        $countyArray[$country['country_id']][] = $country;
    }

    foreach ($countryArray as $country) {
        $location .= '<div class="location_list_heading">';
        $location .= ' <a rel="nofollow" href="' . $protocol . $country['country_slug'] . '.' . $domain . '">' . $country['country_name'] . '</a>';
        $location .= '</div>';
        $location .= '<ul>';
        // $counties = $wpdb->get_results("select * from " . $wpdb->prefix . "mlocation_county where country_id='" . $country['id'] . "'", ARRAY_A);
        foreach ($countyArray[$country['country_id']] as $county) {
            $location .= '<li class="location_list"><a rel="nofollow" href="' . $protocol . $county['county_slug'] . '.' . $domain . '">' . $county['county_name'] . '</a></li>';
        }
        $location .= '</ul>';

    }
    return $location;
}

function getCountyByTownSlug($townslug) {
    global $wpdb;
    $search_slug = '%' . $wpdb->esc_like($townslug) . '%';
    $towns = $wpdb->get_results($wpdb->prepare("SELECT t.*,c.*,t.town_name,t.slug as town_slug,c.slug as county_slug,t.id as town_id,c.id as county_id FROM {$wpdb->prefix}mlocation_town t JOIN {$wpdb->prefix}mlocation_county c ON c.id=t.county_id WHERE t.slug LIKE %s", $search_slug), ARRAY_A);
    return $towns;
}

function getByTown($town_slug) {
    global $wpdb;
    // $domain   = 'toothwhiteningpros.co.uk';
    $domain = get_domain($_SERVER['SERVER_NAME']);
    $location = '';
    //getting all counties in town
    $towns = getCountyByTownSlug($town_slug);
    $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' || $_SERVER['SERVER_PORT'] == 443) ? "https://" : "http://";

    foreach ($towns as $town) {
        //get the country name
        $Country = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$wpdb->prefix}mlocation_country WHERE id = %d", $town['country_id']), ARRAY_A);

        $location .= '<div class="location_list_heading">';
        $location .= '<a rel="nofollow" href="' . $protocol . $Country['slug'] . '.' . $domain . '">' . $Country['country_name'] . '</a>  <a href="' . $protocol . $town['county_slug'] . '.' . $domain . '">' . $town['county_name'] . '</a>';
        $location .= '</div>';
        $location .= ' <ul>';
        //getttin all towns in the county
        $allTowns = $wpdb->get_results($wpdb->prepare("SELECT slug,town_name FROM {$wpdb->prefix}mlocation_town WHERE county_id = %d", absint($town['county_id'])), ARRAY_A);
        foreach ($allTowns as $alltown) {
            $location .= '<li class="location_list"><a rel="nofollow" href="' . $protocol . $alltown['slug'] . '.' . $domain . '">' . $alltown['town_name'] . '</a></li>';
        }
        $location .= ' </ul>';
        return $location;

    }

}
END MOVED CONTENT PROCESSING FUNCTIONS */

// Title processing function moved to includes/title-processing.php
/* MOVED TO includes/title-processing.php
function wpTitle($title) {
    // Skip during plugin activation or if not in proper context
    if (defined('WP_ACTIVATING_PLUGIN') || !isset($GLOBALS['wp_query']) || is_admin()) {
        return $title;
    }

    global $wpdb;
    global $wp_query;
    $query = $wp_query->query_vars;
    $page = $query['pagename'];

    // $host         = 'toothwhiteningpros.co.uk';
    $host = get_domain($_SERVER['SERVER_NAME']);
    $currenthost = parse_url($_SERVER['HTTP_HOST']);
    $server = explode(".", $currenthost['path']);
    $subdomain = explode(".", $currenthost['path']);
    $subdomain = array_shift($subdomain);
    $slug = $subdomain;
    $countryExist = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$wpdb->prefix}mlocation_country WHERE slug = %s", $subdomain), ARRAY_A);
    $countyExist = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$wpdb->prefix}mlocation_county WHERE slug = %s", $subdomain), ARRAY_A);
    $townExist = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$wpdb->prefix}mlocation_town WHERE slug = %s", $subdomain), ARRAY_A);

    if (!$page) {
        //home page or index
        //getting page detail by slug
        if ($countyExist) {
            $title = preg_replace('/' . preg_quote('[NAME]') . '/i', $countyExist['county_name'], $title);
            $title = preg_replace('/' . preg_quote('{NAME}') . '/i', $countyExist['county_name'], $title);

            $title = preg_replace('/' . preg_quote('[NAME1]') . '/i', $countyExist['county_name_option1'], $title);
            $title = preg_replace('/' . preg_quote('{NAME1}') . '/i', $countyExist['county_name_option1'], $title);

            $title = preg_replace('/' . preg_quote('[NAME2]') . '/i', $countyExist['county_name_option2'], $title);
            $title = preg_replace('/' . preg_quote('{NAME2}') . '/i', $countyExist['county_name_option2'], $title);
        } elseif ($countryExist) {

            $title = preg_replace('/' . preg_quote('[NAME]') . '/i', $countryExist['country_name'], $title);
            $title = preg_replace('/' . preg_quote('{NAME}') . '/i', $countryExist['country_name'], $title);

            $title = preg_replace('/' . preg_quote('[NAME1]') . '/i', $countryExist['country_name_option1'], $title);
            $title = preg_replace('/' . preg_quote('{NAME1}') . '/i', $countryExist['country_name_option1'], $title);

            $title = preg_replace('/' . preg_quote('[NAME2]') . '/i', $countryExist['country_name_option2'], $title);
            $title = preg_replace('/' . preg_quote('{NAME2}') . '/i', $countryExist['country_name_option2'], $title);
        } elseif ($townExist) {
            $title = preg_replace('/' . preg_quote('[NAME]') . '/i', $townExist['town_name'], $title);
            $title = preg_replace('/' . preg_quote('{NAME}') . '/i', $townExist['town_name'], $title);

            $title = preg_replace('/' . preg_quote('[NAME1]') . '/i', $townExist['town_name_option1'], $title);
            $title = preg_replace('/' . preg_quote('{NAME1}') . '/i', $townExist['town_name_option1'], $title);

            $title = preg_replace('/' . preg_quote('[NAME2]') . '/i', $townExist['town_name_option2'], $title);
            $title = preg_replace('/' . preg_quote('{NAME2}') . '/i', $townExist['town_name_option2'], $title);
        } else {
            $title = preg_replace('/' . preg_quote('[NAME]') . '/i', '', $title);
            $title = preg_replace('/' . preg_quote('{NAME}') . '/i', '', $title);
            $title = preg_replace('/' . preg_quote('[NAME1]') . '/i', '', $title);
            $title = preg_replace('/' . preg_quote('{NAME1}') . '/i', '', $title);
            $title = preg_replace('/' . preg_quote('[NAME2]') . '/i', '', $title);
            $title = preg_replace('/' . preg_quote('{NAME2}') . '/i', '', $title);
            $title = preg_replace('/' . preg_quote('[ALL-LOCATION]') . '/i', getByService(), $title);
            $title = preg_replace('/' . preg_quote('{ALL-LOCATION}') . '/i', getByService(), $title);
        }
    }

    if ($currenthost['path'] != $host) {
        //subdomain
        $path = get_page_by_path($page);
        if ($path) {

            if ($countyExist) {

                $title = preg_replace('/' . preg_quote('[NAME]') . '/i', $countyExist['county_name'], $title);
                $title = preg_replace('/' . preg_quote('{NAME}') . '/i', $countyExist['county_name'], $title);

                $title = preg_replace('/' . preg_quote('[NAME1]') . '/i', $countyExist['county_name_option1'], $title);
                $title = preg_replace('/' . preg_quote('{NAME1}') . '/i', $countyExist['county_name_option1'], $title);

                $title = preg_replace('/' . preg_quote('[NAME2]') . '/i', $countyExist['county_name_option2'], $title);
                $title = preg_replace('/' . preg_quote('{NAM2}') . '/i', $countyExist['county_name_option2'], $title);

            } elseif ($countryExist) {

                $title = preg_replace('/' . preg_quote('[NAME]') . '/i', $countryExist['country_name'], $title);
                $title = preg_replace('/' . preg_quote('{NAME}') . '/i', $countryExist['country_name'], $title);

                $title = preg_replace('/' . preg_quote('[NAME1]') . '/i', $countryExist['country_name_option1'], $title);
                $title = preg_replace('/' . preg_quote('{NAME1}') . '/i', $countryExist['country_name_option1'], $title);

                $title = preg_replace('/' . preg_quote('[NAME2]') . '/i', $countryExist['country_name_option2'], $title);
                $title = preg_replace('/' . preg_quote('{NAME2}') . '/i', $countryExist['country_name_option2'], $title);
            } elseif ($townExist) {

                $title = preg_replace('/' . preg_quote('[NAME]') . '/i', $townExist['town_name'], $title);
                $title = preg_replace('/' . preg_quote('{NAME}') . '/i', $townExist['town_name'], $title);

                $title = preg_replace('/' . preg_quote('[NAME1]') . '/i', $townExist['town_name_option1'], $title);
                $title = preg_replace('/' . preg_quote('{NAME1}') . '/i', $townExist['town_name_option1'], $title);

                $title = preg_replace('/' . preg_quote('[NAME2]') . '/i', $townExist['town_name_option2'], $title);
                $title = preg_replace('/' . preg_quote('{NAME2}') . '/i', $townExist['town_name_option2'], $title);
            } else {
                $title = preg_replace('/' . preg_quote('[NAME]') . '/i', '', $title);
                $title = preg_replace('/' . preg_quote('{NAME}') . '/i', '', $title);
                $title = preg_replace('/' . preg_quote('[NAME1]') . '/i', '', $title);
                $title = preg_replace('/' . preg_quote('{NAME1}') . '/i', '', $title);
                $title = preg_replace('/' . preg_quote('[NAME2]') . '/i', '', $title);
                $title = preg_replace('/' . preg_quote('{NAME2}') . '/i', '', $title);
                $title = preg_replace('/' . preg_quote('[ALL-LOCATION]') . '/i', getByService(), $title);
                $title = preg_replace('/' . preg_quote('{ALL-LOCATION}') . '/i', getByService(), $title);
            }

        } else {
            //404
        }

    } else {
        $path = get_page_by_path($page);

        $title = $path->post_title;
        $title = preg_replace('/' . preg_quote('[NAME]') . '/i', '', $title);
        $title = preg_replace('/' . preg_quote('{NAME}') . '/i', '', $title);
        $title = preg_replace('/' . preg_quote('[NAME1]') . '/i', '', $title);
        $title = preg_replace('/' . preg_quote('{NAME1}') . '/i', '', $title);
        $title = preg_replace('/' . preg_quote('[NAME2]') . '/i', '', $title);
        $title = preg_replace('/' . preg_quote('{NAME2}') . '/i', '', $title);
        $title = preg_replace('/' . preg_quote('[ALL-LOCATION]') . '/i', getByService(), $title);
        $title = preg_replace('/' . preg_quote('{ALL-LOCATION}') . '/i', getByService(), $title);
    }
    return quick_spin_direct($title);

}
END MOVED TITLE PROCESSING FUNCTION */

function multilocaton_metaboxes() {
    add_meta_box(
        'multilocation_header_meta_box',
        'Template Parts',
        'template_parts_meta_box',
        'locationtemplate',
        'normal',
        'high'
    );
    
    // Also add meta box to regular pages for town assignment
    add_meta_box(
        'multilocation_towns_meta_box',
        'Multi Locations',
        'multilocation_towns_meta_box',
        'page',
        'side',
        'high'
    );
}

function template_parts_meta_box($locationtemplate) {
    // Only run in proper admin context and not during activation
    if (defined('WP_ACTIVATING_PLUGIN') || !is_admin() || !current_user_can('edit_posts')) {
        return;
    }
    
    // Add nonce field for CSRF protection
    wp_nonce_field('multilocation_template_save_' . $locationtemplate->ID, 'multilocation_template_nonce');
    
    $template_header = esc_html(get_post_meta($locationtemplate->ID, 'm_template_header', true));
    $template_footer = esc_html(get_post_meta($locationtemplate->ID, 'm_template_footer', true));
    $template_sidebar = esc_html(get_post_meta($locationtemplate->ID, 'm_template_sidebar', true));
    $a = ' <table>
        <tr>
            <td style="width: 100%">Template Header</td>
            <td>' . wp_editor($template_header, 'multilocationtemplateheader', array('media_buttons' => true)) . '</td>
        </tr>
        <tr>
            <td style="width: 100%">Template Footer</td>
            <td>' . wp_editor($template_footer, 'multilocationtemplatefooter', array('media_buttons' => true)) . '</td>
        </tr>
        <tr>
            <td style="width: 100%">Template Sidebar</td>
            <td>' . wp_editor($template_sidebar, 'multilocationtemplatesidebar', array('media_buttons' => true)) . '</td>
        </tr>
      </table>';
    echo $a;

}

function multilocation_towns_meta_box($post) {
    global $wpdb;
    
    // Get all available towns
    $towns = $wpdb->get_results(
        "SELECT t.*, c.county_name 
         FROM {$wpdb->prefix}mlocation_town t 
         LEFT JOIN {$wpdb->prefix}mlocation_county c ON t.county_id = c.id 
         ORDER BY c.county_name, t.town_name"
    );
    
    // Get selected towns for this post (different meta key for pages vs templates)
    if ($post->post_type === 'page') {
        $selected_towns = get_post_meta($post->ID, '_ml_selected_towns', true);
    } else {
        $selected_towns = get_post_meta($post->ID, '_template_selected_towns', true);
    }
    
    if (!is_array($selected_towns)) {
        $selected_towns = array();
    }
    
    ?>
    <div style="height: 300px; overflow-y: auto; border: 1px solid #ddd; padding: 10px; background: white;">
        <p>Select towns where this page should be available.</p>
        <label style="margin-bottom: 10px; display: block;">
            <input type="checkbox" id="select_all_towns" onchange="toggleAllTowns(this)"> 
            <strong>Select all towns</strong>
        </label>
        
        <?php if (empty($towns)): ?>
            <p><em>No towns available. Please add towns first in Location Settings.</em></p>
        <?php else: ?>
            <?php foreach ($towns as $town): ?>
                <label style="display: block; margin-bottom: 5px;">
                    <input type="checkbox" name="ml_selected_towns[]" 
                           value="<?php echo esc_attr($town->id); ?>"
                           <?php checked(in_array($town->id, $selected_towns)); ?>>
                    <?php echo esc_html($town->town_name); ?>
                    <?php if ($town->county_name): ?>
                        <small style="color: #666;">(<?php echo esc_html($town->county_name); ?>)</small>
                    <?php endif; ?>
                </label>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
    
    <script>
    function toggleAllTowns(selectAllCheckbox) {
        const townCheckboxes = document.querySelectorAll('input[name="ml_selected_towns[]"]');
        townCheckboxes.forEach(function(checkbox) {
            checkbox.checked = selectAllCheckbox.checked;
        });
    }
    
    // Update "Select all" checkbox when individual checkboxes change
    document.addEventListener('change', function(e) {
        if (e.target.name === 'ml_selected_towns[]') {
            const townCheckboxes = document.querySelectorAll('input[name="ml_selected_towns[]"]');
            const selectAllCheckbox = document.getElementById('select_all_towns');
            const checkedCount = Array.from(townCheckboxes).filter(cb => cb.checked).length;
            
            selectAllCheckbox.checked = checkedCount === townCheckboxes.length;
            selectAllCheckbox.indeterminate = checkedCount > 0 && checkedCount < townCheckboxes.length;
        }
    });
    </script>
    <?php
}

function add_multilocation_template($post_id, $post) {
    // Security checks first
    if ($post->post_type !== 'locationtemplate') {
        return;
    }
    
    // Verify nonce for CSRF protection
    if (!isset($_POST['multilocation_template_nonce']) || 
        !wp_verify_nonce($_POST['multilocation_template_nonce'], 'multilocation_template_save_' . $post_id)) {
        wp_die(__('Security check failed. Please try again.', 'multi-locations'));
    }
    
    // Check user capabilities
    if (!current_user_can('edit_post', $post_id)) {
        wp_die(__('You do not have permission to edit this template.', 'multi-locations'));
    }
    
    // Check if this is an autosave
    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
        return;
    }
    
    // Sanitize and save data if present in post data
    if (isset($_POST['multilocationtemplatesidebar'])) {
        $sidebar_content = wp_kses_post($_POST['multilocationtemplatesidebar']);
        if (!empty($sidebar_content)) {
            update_post_meta($post_id, 'm_template_sidebar', $sidebar_content);
        } else {
            delete_post_meta($post_id, 'm_template_sidebar');
        }
    }
    
    if (isset($_POST['multilocationtemplateheader'])) {
        $header_content = wp_kses_post($_POST['multilocationtemplateheader']);
        if (!empty($header_content)) {
            update_post_meta($post_id, 'm_template_header', $header_content);
        } else {
            delete_post_meta($post_id, 'm_template_header');
        }
    }
    
    if (isset($_POST['multilocationtemplatefooter'])) {
        $footer_content = wp_kses_post($_POST['multilocationtemplatefooter']);
        if (!empty($footer_content)) {
            update_post_meta($post_id, 'm_template_footer', $footer_content);
        } else {
            delete_post_meta($post_id, 'm_template_footer');
        }
    }
    
    // Handle town selection for pages, locationtemplate, and template_content post types
    if ($post->post_type == 'page' || $post->post_type == 'locationtemplate' || $post->post_type == 'template_content') {
        // Save selected towns
        if (isset($_POST['ml_selected_towns']) && is_array($_POST['ml_selected_towns'])) {
            $selected_towns = array_map('intval', $_POST['ml_selected_towns']);
            
            // Use different meta key for pages vs templates
            if ($post->post_type === 'page') {
                update_post_meta($post_id, '_ml_selected_towns', $selected_towns);
            } else {
                // Both locationtemplate and template_content use _template_selected_towns
                update_post_meta($post_id, '_template_selected_towns', $selected_towns);
            }
        } else {
            // Clear selection if no towns selected
            if ($post->post_type === 'page') {
                delete_post_meta($post_id, '_ml_selected_towns');
            } else {
                // Both locationtemplate and template_content use _template_selected_towns
                delete_post_meta($post_id, '_template_selected_towns');
            }
        }
    }
}

function alter_footer() {
    // Only run on frontend, not in admin
    if (is_admin()) {
        return;
    }
    
    // Check location mode - only show automatic footer in subdomain mode
    $options = get_option('multilocation_setting_option', array());
    $location_mode = $options['location_mode'] ?? 'subdomain';
    
    if ($location_mode !== 'subdomain') {
        return;
    }
    
    global $wpdb;
    $page = get_query_var('custom_page');
    $page = str_replace('/', '', $page);

    // $host        = 'toothwhiteningpros.co.uk';
    $host = get_domain($_SERVER['SERVER_NAME']);
    $currenthost = parse_url($_SERVER['HTTP_HOST']);
    $subdomain = explode(".", $currenthost['path']);
    $subdomain = array_shift($subdomain);
    $slug = $subdomain;

    $countryExist = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$wpdb->prefix}mlocation_country WHERE slug = %s", $subdomain), ARRAY_A);
    $countyExist = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$wpdb->prefix}mlocation_county WHERE slug = %s", $subdomain), ARRAY_A);
    $townExist = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$wpdb->prefix}mlocation_town WHERE slug = %s", $subdomain), ARRAY_A);

    if ($currenthost['path'] != $host) {
        if ($countyExist) {
            echo '<div class="site_footer">';
            echo getByCounty($slug);
            echo '<div>Copyright &copy; 2025/26 <a href="https://' . esc_url($host) . '">' . esc_html($host) . '</a>. All rights reserved.</div>';
            echo '</div>';
            return;
        }

        if ($townExist) {
            echo '<div class="site_footer">';
            echo getByTown($slug);
            echo '<div>Copyright &copy; 2025/26 <a href="https://' . esc_url($host) . '">' . esc_html($host) . '</a>. All rights reserved.</div>';
            echo '</div>';
            return;
        }

        if ($countryExist) {
            echo '<div class="site_footer">';
            echo getByCountry($slug);
            echo '<div>Copyright &copy; 2025/26 <a href="https://' . esc_url($host) . '">' . esc_html($host) . '</a>. All rights reserved.</div>';
            echo '</div>';
            return;
        }
        echo '<div class="site_footer">';
        echo getByService();
        echo '<div>Copyright &copy; 2025/26 <a href="https://' . esc_url($host) . '">' . esc_html($host) . '</a>. All rights reserved.</div>';
        echo '</div>';
        return;

    } else {
        echo '<div class="site_footer">';
        echo getByService();
        echo '<div>Copyright &copy; 2025/26 <a href="https://' . esc_url($host) . '">' . esc_html($host) . '</a>. All rights reserved.</div>';
        echo '</div>';
        return;
    }

}
// get_domain() function moved to includes/utilities.php
// function get_domain($url)
// {
//     $domain = $url;
//     if (preg_match('/(?P<domain>[a-z0-9][a-z0-9\-]{1,63}\.[a-z\.]{2,6})$/i', $domain, $regs)) {
//         return $regs['domain'];
//     }
//     return false;
// }

remove_action('template_redirect', 'redirect_canonical');

// Load content processing functions early for Elementor compatibility check
require_once __DIR__ . '/includes/content-processing.php';

// Register hooks after all plugins are loaded to avoid conflicts
add_action('wp_loaded', function() {
    // Enhanced Elementor compatibility - check FIRST before other conditions
    if (function_exists('multilocation_is_elementor_request') && multilocation_is_elementor_request()) {
        return;
    }
    
    // Skip if we're doing AJAX, or activating plugins (but allow admin for some cases)
    if (wp_doing_ajax() || defined('WP_ACTIVATING_PLUGIN')) {
        return;
    }
    
    // Skip most admin requests (except where we need hooks)
    if (is_admin()) {
        return;
    }
    
    // Core WordPress hooks - only on frontend (not admin or AJAX)
    add_filter('pre_get_document_title', 'wpTitle');
    add_filter('widget_text', 'display_post_content', 100);
    add_filter('widget_title', 'display_post_content', 100);
    add_action('wp_footer', 'alter_footer', 100);
    add_filter('wp_title', 'wpTitle', 10, 2);
    
    // Content filters - run AFTER shortcodes (priority 11) but before most other plugins
    add_filter('the_content', 'display_post_content', 12, 1);
    add_filter('woocommerce_short_description', 'display_post_content', 999, 1);
    
    // Add Elementor content filters for location processing - run after shortcodes
    add_filter('elementor/widget/render_content', 'display_post_content', 12, 1);
    add_filter('elementor/frontend/the_content', 'display_post_content', 12, 1);
});
add_shortcode('NAME', 'display_post_content');

add_action('plugins_loaded', array('MultiLocations', 'getInstance'));

// Add admin bar cache management
add_action('admin_bar_menu', 'multilocation_add_admin_bar_cache_menu', 999);

/**
 * Add Location Cache menu to WordPress admin bar
 */
function multilocation_add_admin_bar_cache_menu($admin_bar) {
    // Only show to users who can manage options
    if (!current_user_can('manage_options')) {
        return;
    }
    
    // Get cache statistics
    $cache_stats = multilocation_get_cache_statistics();
    
    // Add parent menu
    $admin_bar->add_menu(array(
        'id'    => 'location-cache',
        'title' => 'Location Cache (' . $cache_stats['total_files'] . ')',
        'href'  => admin_url('admin.php?page=location-settings&tab=cache'),
        'meta'  => array(
            'title' => 'Location Cache Management - ' . $cache_stats['total_size'] . ' cached'
        )
    ));
    
    // Add clear cache submenu
    $admin_bar->add_menu(array(
        'id'     => 'location-cache-clear',
        'parent' => 'location-cache',
        'title'  => '🗑️ Clear Cache',
        'href'   => wp_nonce_url(admin_url('admin-post.php?action=ml_clear_cache'), 'ml_clear_cache'),
        'meta'   => array(
            'title' => 'Clear all location caches'
        )
    ));
    
    // Add emergency clear submenu
    $admin_bar->add_menu(array(
        'id'     => 'location-cache-emergency',
        'parent' => 'location-cache',
        'title'  => '🚨 Emergency Clear',
        'href'   => wp_nonce_url(admin_url('admin-post.php?action=ml_emergency_clear_cache'), 'ml_emergency_clear_cache'),
        'meta'   => array(
            'title' => 'Emergency clear - all caches including WP transients'
        )
    ));
    
    // Add statistics submenu
    $admin_bar->add_menu(array(
        'id'     => 'location-cache-stats',
        'parent' => 'location-cache',
        'title'  => '📊 Statistics',
        'href'   => admin_url('admin.php?page=location-settings&tab=cache'),
        'meta'   => array(
            'title' => 'Template Files: ' . $cache_stats['template_files'] . ' | Location Files: ' . $cache_stats['location_files'] . ' | Size: ' . $cache_stats['total_size']
        )
    ));
    
    // Add debug log viewer submenu
    $admin_bar->add_menu(array(
        'id'     => 'location-cache-debug',
        'parent' => 'location-cache',
        'title'  => '🐛 Debug Log',
        'href'   => admin_url('admin.php?page=ml-debug-log'),
        'meta'   => array(
            'title' => 'View debug log for troubleshooting'
        )
    ));
}

/**
 * Get cache statistics for admin bar display
 */
function multilocation_get_cache_statistics() {
    $upload_dir = wp_upload_dir();
    $cache_dir = $upload_dir['basedir'] . '/multilocation-cache';
    
    $stats = array(
        'template_files' => 0,
        'location_files' => 0,
        'total_files' => 0,
        'total_size' => '0 MB'
    );
    
    if (!is_dir($cache_dir)) {
        return $stats;
    }
    
    try {
        $total_size = 0;
        $template_count = 0;
        $location_count = 0;
        
        $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($cache_dir));
        
        foreach ($iterator as $file) {
            if ($file->isFile()) {
                $total_size += $file->getSize();
                
                if (strpos($file->getFilename(), 'template_') === 0) {
                    $template_count++;
                } else {
                    $location_count++;
                }
            }
        }
        
        $stats['template_files'] = $template_count;
        $stats['location_files'] = $location_count;
        $stats['total_files'] = $template_count + $location_count;
        
        // Format size
        if ($total_size > 1024 * 1024) {
            $stats['total_size'] = round($total_size / (1024 * 1024), 1) . ' MB';
        } elseif ($total_size > 1024) {
            $stats['total_size'] = round($total_size / 1024, 1) . ' KB';
        } else {
            $stats['total_size'] = $total_size . ' B';
        }
        
    } catch (Exception $e) {
        // If we can't read the directory, return default stats
        error_log('ML Cache Stats Error: ' . $e->getMessage());
    }
    
    return $stats;
}

// Handle admin-post actions for cache clearing
add_action('admin_post_ml_clear_cache', 'multilocation_handle_admin_bar_clear_cache');
add_action('admin_post_ml_emergency_clear_cache', 'multilocation_handle_admin_bar_emergency_clear');

// Add debug log admin page
add_action('admin_menu', 'multilocation_add_debug_log_page');

/**
 * Add debug log admin page
 */
function multilocation_add_debug_log_page() {
    add_submenu_page(
        null, // Hidden from menu
        'Debug Log',
        'Debug Log',
        'manage_options',
        'ml-debug-log',
        'multilocation_debug_log_page'
    );
}

/**
 * Debug log admin page
 */
function multilocation_debug_log_page() {
    $log_file = WP_CONTENT_DIR . '/ml-debug.log';
    
    // Handle clear log action
    if (isset($_POST['clear_log']) && wp_verify_nonce($_POST['debug_nonce'], 'ml_clear_debug_log')) {
        file_put_contents($log_file, '');
        echo '<div class="notice notice-success"><p>Debug log cleared!</p></div>';
    }
    
    // Read log file
    $log_content = '';
    if (file_exists($log_file)) {
        $log_content = file_get_contents($log_file);
        $log_lines = explode("\n", $log_content);
        $log_content = implode("\n", array_slice($log_lines, -100)); // Last 100 lines
    }
    
    ?>
    <div class="wrap">
        <h1>🐛 Multi-Locations Debug Log</h1>
        
        <div style="margin: 20px 0;">
            <form method="post" style="display: inline;">
                <?php wp_nonce_field('ml_clear_debug_log', 'debug_nonce'); ?>
                <input type="submit" name="clear_log" class="button" value="Clear Log" 
                       onclick="return confirm('Clear the debug log?')">
            </form>
            
            <button class="button" onclick="location.reload()">Refresh</button>
            
            <p><strong>Log location:</strong> <code><?php echo esc_html($log_file); ?></code></p>
        </div>
        
        <div style="background: #1e1e1e; color: #f0f0f0; padding: 15px; border-radius: 4px; font-family: monospace; font-size: 12px; max-height: 600px; overflow-y: scroll;">
            <?php if (empty($log_content)): ?>
                <em>No debug entries found. Try loading a page with shortcodes to generate log entries.</em>
            <?php else: ?>
                <pre style="margin: 0; white-space: pre-wrap;"><?php echo esc_html($log_content); ?></pre>
            <?php endif; ?>
        </div>
        
        <div style="margin-top: 20px; padding: 15px; background: #f9f9f9; border-left: 4px solid #0073aa;">
            <h3>What to look for:</h3>
            <ul>
                <li><strong>ML DEBUG: Registering town-unique shortcodes</strong> - Confirms shortcodes are being registered</li>
                <li><strong>ML TOWN UNIQUE DEBUG: [town-unique1] shortcode called</strong> - Confirms shortcode functions are executing</li>
                <li><strong>ML CONTENT FILTER DEBUG: Content contains town-unique</strong> - Shows content filter is processing shortcodes</li>
                <li><strong>ML TOWN UNIQUE DEBUG: Found town:</strong> - Confirms location detection is working</li>
            </ul>
        </div>
    </div>
    <?php
}

/**
 * Handle normal cache clear from admin bar
 */
function multilocation_handle_admin_bar_clear_cache() {
    // Security check
    if (!current_user_can('manage_options') || !wp_verify_nonce($_GET['_wpnonce'], 'ml_clear_cache')) {
        wp_die('Unauthorized');
    }
    
    // Clear caches using existing cache cleaner
    require_once __DIR__ . '/includes/cache-cleaner.php';
    $result = MultiLocations_CacheCleaner::clear_all_caches();
    
    // Redirect back with success message
    $redirect = remove_query_arg(array('_wpnonce', 'action'), wp_get_referer());
    $redirect = add_query_arg('ml_cache_cleared', $result ? 'success' : 'error', $redirect);
    wp_redirect($redirect);
    exit;
}

/**
 * Handle emergency cache clear from admin bar
 */
function multilocation_handle_admin_bar_emergency_clear() {
    // Security check
    if (!current_user_can('manage_options') || !wp_verify_nonce($_GET['_wpnonce'], 'ml_emergency_clear_cache')) {
        wp_die('Unauthorized');
    }
    
    // Emergency clear - same as normal clear for now (already includes WP transients)
    require_once __DIR__ . '/includes/cache-cleaner.php';
    $result = MultiLocations_CacheCleaner::clear_all_caches();
    
    // Redirect back with success message
    $redirect = remove_query_arg(array('_wpnonce', 'action'), wp_get_referer());
    $redirect = add_query_arg('ml_emergency_cleared', $result ? 'success' : 'error', $redirect);
    wp_redirect($redirect);
    exit;
}

/**
 * Load SEO plugin integration based on user setting
 */
function multilocation_load_seo_integration() {
    $options = get_option('multilocation_setting_option', array());
    $seo_plugin = $options['seo_plugin'] ?? 'none';
    $location_mode = $options['location_mode'] ?? 'subdomain';
    
    // Add URL rewrite rules for page mode
    if ($location_mode === 'page') {
        // Add rewrite rules for location URLs
        add_rewrite_rule('^location/([^/]+)/?$', 'index.php?location_slug=$1', 'top');
        add_rewrite_rule('^location/([^/]+)/(.+)/?$', 'index.php?location_slug=$1&page_path=$2', 'top');
        
        // Add query vars for page mode
        add_filter('query_vars', 'multilocation_add_query_vars');
    }
    
    switch ($seo_plugin) {
        case 'yoast':
            if (file_exists(__DIR__ . '/includes/yoast.php')) {
                require_once __DIR__ . '/includes/yoast.php';
            }
            break;
        case 'rankmath':
            if (file_exists(__DIR__ . '/includes/rankmath.php')) {
                require_once __DIR__ . '/includes/rankmath.php';
            }
            break;
        case 'none':
        default:
            // No SEO integration
            break;
    }
}
add_action('init', 'multilocation_load_seo_integration');

/**
 * Add custom query variables for page mode routing
 */
function multilocation_add_query_vars($vars) {
    $vars[] = 'location_slug';
    $vars[] = 'page_path';
    return $vars;
}

/**
 * Handle page-based location requests
 */
function multilocation_handle_page_requests() {
    $location_slug = get_query_var('location_slug');
    
    if (!empty($location_slug)) {
        // Load URL generator factory
        if (!class_exists('MultiLocations_UrlGeneratorFactory')) {
            require_once plugin_dir_path(__FILE__) . 'includes/url-generator-factory.php';
        }
        
        $url_generator = MultiLocations_UrlGeneratorFactory::create();
        $current_location = $url_generator->get_current_location();
        
        // If no valid location found, trigger 404
        if (!$current_location) {
            global $wp_query;
            $wp_query->set_404();
            status_header(404);
            return;
        }
        
        // Set page type for content processing
        global $wp_query;
        $wp_query->is_home = false;
        $wp_query->is_front_page = false;
        
        // Check if we have a specific page path
        $page_path = get_query_var('page_path');
        if (!empty($page_path)) {
            // Try to find the page
            $page = get_page_by_path($page_path);
            if ($page) {
                $wp_query->queried_object = $page;
                $wp_query->queried_object_id = $page->ID;
                $wp_query->is_page = true;
                $wp_query->is_singular = true;
            } else {
                // Page not found - 404
                $wp_query->set_404();
                status_header(404);
                return;
            }
        } else {
            // Location homepage - set as home/front page
            $wp_query->is_home = true;
        }
    }
}
add_action('parse_request', 'multilocation_handle_page_requests');

/**
 * Process spin group shortcodes in content
 */
function multilocation_process_spin_groups($content) {
    if (empty($content) || !is_string($content)) {
        return $content;
    }
    
    // Only process if content contains shortcode-like patterns
    if (strpos($content, '[') === false || strpos($content, ']') === false) {
        return $content;
    }
    
    // Spin groups functionality is already loaded
    
    return MultiLocations_SpinGroups::process_shortcodes($content);
}

add_shortcode( 'spin', 'quick_spin_shortcode',1000,2);

// Only add frontend filters when not in admin
if (!is_admin() && !wp_doing_ajax()) {
    // Process spin groups in content
    add_filter('the_content', 'multilocation_process_spin_groups', 999);
    add_filter('the_title', 'multilocation_process_spin_groups', 999);
    add_filter('widget_text', 'multilocation_process_spin_groups', 999);
    add_filter('widget_title', 'multilocation_process_spin_groups', 999);
    
    // Legacy spinning for existing content
    add_filter('widget_text', 'quick_spin_direct',1000,1);
    add_filter('widget_title', 'quick_spin_direct',1000,1);
    add_filter('wp_title', 'quick_spin_direct', 1000, 1);
    add_filter('the_content', 'quick_spin_direct',1000,1);
    add_filter('woocommerce_short_description', 'quick_spin_direct', 10000, 1);
}

add_action( 'elementor/editor/after_save', 'clear_spinner_cache', 10, 2);

add_action('save_post', 'clear_spinner_cache', 10, 2);

add_action('multilocation_cache_cleanup', 'multilocation_cleanup_cache_cron');

function multilocation_cleanup_cache_cron() {
    $options = array(
        'cache' => 0,
        'disableCache' => false
    );
    $spinner = new MultiLocations_IntelligentSpinner($options);
    $spinner->cleanup_cache();
}

// Include bot blocking functionality
require_once __DIR__ . '/includes/bot-blocking.php';

// Load bot blocking enforcement
require_once __DIR__ . '/includes/bot-blocking-enforcement.php';

// Include spinner functionality (legacy compatibility)
require_once __DIR__ . '/includes/spinner.php';

// Include new separated spinner components
require_once __DIR__ . '/includes/cached-spinner.php';

// Include intelligent template-based spinner
require_once __DIR__ . '/includes/intelligent-spinner.php';

// Include utility functions
require_once __DIR__ . '/includes/utilities.php';

// Content processing functions already loaded above for early Elementor compatibility

// Include title processing functions
require_once __DIR__ . '/includes/title-processing.php';

// Include URL generator system
require_once __DIR__ . '/includes/url-generator-factory.php';

// Include spin groups functionality
require_once __DIR__ . '/includes/spin-groups.php';

// Include word variations functionality  
require_once __DIR__ . '/includes/word-variations.php';

// Include image sets functionality
require_once __DIR__ . '/includes/image-sets.php';
// Initialize image sets
if (class_exists('MultiLocations_ImageSets')) {
    MultiLocations_ImageSets::init();
}

// Force database recreation if needed (TEMPORARY FIX)
add_action('admin_init', 'ml_force_database_fix');
function ml_force_database_fix() {
    if (isset($_GET['ml_fix_db']) && $_GET['ml_fix_db'] === '1') {
        multilocation_install();
        ml_add_sample_location_data();
        wp_redirect(admin_url('admin.php?page=location-settings&tab=locations&ml_db_fixed=1'));
        exit;
    }
}

// Add sample location data
function ml_add_sample_location_data() {
    global $wpdb;
    
    // Add Northern Ireland
    $wpdb->insert(
        $wpdb->prefix . 'mlocation_country',
        array(
            'country_name' => 'Northern Ireland',
            'slug' => 'northern-ireland',
            'created' => current_time('mysql'),
            'modified' => current_time('mysql')
        )
    );
    $country_id = $wpdb->insert_id;
    
    // Add County Antrim
    $wpdb->insert(
        $wpdb->prefix . 'mlocation_county',
        array(
            'county_name' => 'County Antrim',
            'country_id' => $country_id,
            'slug' => 'county-antrim',
            'created' => current_time('mysql'),
            'modified' => current_time('mysql')
        )
    );
    $county_id = $wpdb->insert_id;
    
    // Add Belfast
    $wpdb->insert(
        $wpdb->prefix . 'mlocation_town',
        array(
            'town_name' => 'Belfast',
            'county_id' => $county_id,
            'slug' => 'belfast',
            'created' => current_time('mysql'),
            'modified' => current_time('mysql')
        )
    );
}

// Note: Page URL handler is loaded conditionally in wp_loaded hook based on location_mode setting
// This prevents unnecessary loading when using subdomain mode

// Include content blocks functionality
require_once __DIR__ . '/includes/content-blocks.php';
// Initialize content blocks
if (class_exists('MultiLocations_ContentBlocks')) {
    MultiLocations_ContentBlocks::init();
}

// CRITICAL FIX: Force immediate shortcode registration 
// This prevents the timing issue where shortcodes don't work unless ml-test is present
add_shortcode('ml', array('MultiLocations_ContentBlocks', 'simple_ml_shortcode'));
add_shortcode('ml-content', array('MultiLocations_ContentBlocks', 'content_shortcode'));

// Include template content functionality
require_once __DIR__ . '/includes/template-content.php';

// Include content migration utility
require_once __DIR__ . '/includes/content-migration.php';

// Include migration admin page (deprecated - now in content-blocks.php)
require_once __DIR__ . '/includes/migration-admin-page.php';

// Conditional loading for performance - only load when needed
if (is_admin()) {
    // Admin-only includes
    require_once __DIR__ . '/includes/migration-fix.php';
    require_once __DIR__ . '/includes/tables-migration.php';
    require_once __DIR__ . '/includes/ai-instructions.php';
}

// Load cache cleaner on both admin and frontend (needed for cache operations)
require_once __DIR__ . '/includes/cache-cleaner.php';

// Load local business schema system
require_once __DIR__ . '/includes/local-business-schema.php';

// Load town-specific image management system
require_once __DIR__ . '/includes/town-images.php';

// Load LLMS.txt server only when accessing that specific endpoint
if (isset($_SERVER['REQUEST_URI']) && strpos($_SERVER['REQUEST_URI'], 'llms.txt') !== false) {
    require_once __DIR__ . '/includes/llms-txt-server.php';
}

// Utility functions moved to includes/utilities.php
// Additional functions that could be moved to separate includes:
// - Cron/background processing functions (lines ~1450+) -> includes/cron-processing.php  
// - Image processing/shortcode functions -> includes/image-processing.php
// - Template/metabox functions -> includes/template-functions.php

function clear_spinner_cache($post_id, $data){

    $post = get_post($post_id);

    $dir = wp_upload_dir();
    $basedir = $dir['basedir'];
    $permalink = get_permalink($post->ID);
    $permalink = urlencode(str_replace(home_url(), '', get_permalink($post->ID)));
    $permalink = str_replace('%2F','',$permalink);
    foreach (glob($basedir.'/spinner_cache/*'.$permalink.'*') as $filename) {
        unlink($filename);
    }

}

function quick_spin( $text, $options = array() ) {
    // Skip during plugin activation
    if (defined('WP_ACTIVATING_PLUGIN') || is_admin() || wp_doing_ajax()) {
        return $text;
    }
    
    $options = wp_parse_args( $options, array(
        'cache' => 0,
    ) );
    //getting the cache period from options settings
    $opt = get_option('multilocation_setting_option', array());
    
    // Handle both serialized (old) and unserialized (new) formats
    if (is_string($opt) && !empty($opt)) {
        $unserialized = @unserialize($opt);
        if ($unserialized !== false) {
            $opt = $unserialized;
        } else {
            $opt = array();
        }
    }
    
    // Ensure $opt is an array with defaults
    if (!is_array($opt)) {
        $opt = array();
    }

    $options['cache'] = $opt['cache_spin'] ?? 1;
    $options['disableCache'] = $opt['disableCache'] ?? false;
    $spinner = new MultiLocations_IntelligentSpinner( $options );
    return $spinner->spin( $text );
}


function quick_spin_shortcode( $atts, $content = '' ) {
    return quick_spin( $content, $atts );
}

function quick_spin_direct($content = '' ) {
    return quick_spin( $content);
}

// rm_get_domain() and URL processing functions moved to includes/utilities.php
// Functions moved: multilocation_callback_relative_url(), multilocation_buffer_start_relative_url(), multilocation_buffer_end_relative_url()

// https://codex.wordpress.org/Plugin_API/Action_Reference
add_action('registered_taxonomy', 'multilocation_buffer_start_relative_url');
add_action('shutdown', 'multilocation_buffer_end_relative_url');

function locationimage_shortcode($atts) {
    global $wpdb;
    $atts = shortcode_atts(array(
        'id' => '',
    ), $atts);

    if (empty($atts['id'])) {
        return "";
    }

    $host = get_domain($_SERVER['SERVER_NAME']);
    $currenthost = parse_url($_SERVER['HTTP_HOST']);
    $server = explode(".", $currenthost['path']);
    $subdomain = explode(".", $currenthost['path']);
    $subdomain = array_shift($subdomain);
    $slug = $subdomain;
    $country = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$wpdb->prefix}mlocation_country WHERE slug = %s", $subdomain), ARRAY_A);
    $county = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$wpdb->prefix}mlocation_county WHERE slug = %s", $subdomain), ARRAY_A);
    $town = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$wpdb->prefix}mlocation_town WHERE slug = %s", $subdomain), ARRAY_A);

    if ($country || $county || $town) {
        $getImage = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$wpdb->prefix}mlocation_images WHERE id = %d", absint($atts['id'])), ARRAY_A);
        if (empty($getImage)) {
            return "";
        }
        //if town exist, make a copy of the original image for this town below,
        //make sure it is uploaded only once for each town on its first call
        //first find this town id with this original image id as its parent_id
        if (!empty($country)) {
            $Imagecount = $wpdb->get_results($wpdb->prepare("SELECT id FROM {$wpdb->prefix}mlocation_images WHERE country_id = %d AND parent_id = %d", $country['id'], $getImage['id']), ARRAY_A);
            $placename = $country['country_name'];
        }
        if (!empty($county)) {
            $Imagecount = $wpdb->get_results($wpdb->prepare("SELECT id FROM {$wpdb->prefix}mlocation_images WHERE county_id = %d AND parent_id = %d", $county['id'], $getImage['id']), ARRAY_A);
            $placename = $county['county_name'];
        }
        if (!empty($town)) {
            $Imagecount = $wpdb->get_results($wpdb->prepare("SELECT id FROM {$wpdb->prefix}mlocation_images WHERE town_id = %d AND parent_id = %d", $town['id'], $getImage['id']), ARRAY_A);
            $placename = $town['town_name'];
            $county_id = $town['county_id'];
            $county = $wpdb->get_row($wpdb->prepare("SELECT county_name FROM {$wpdb->prefix}mlocation_county WHERE id = %d", $county_id), ARRAY_A);
        }

        if (count($Imagecount) == '0') {
            //upload image
            $upload_dir = wp_upload_dir(date("Y/m", strtotime($getImage['created'])));
            // image gps info will be added for each town
            $file_data['parent_id'] = $getImage['id'];
            if (!empty($country)) {
                $file_data['country_id'] = $country['id'];
                $longitude = $country['longitude']; //different longitude for each county
                $latitude = $country['latitude']; //different latitude for each county
            }
            if (!empty($county)) {
                $file_data['county_id'] = $county['id'];
                $longitude = $county['longitude']; //different longitude for each county
                $latitude = $county['latitude']; //different latitude for each county
            }
            if (!empty($town)) {
                $file_data['town_id'] = $town['id'];
                $longitude = $town['longitude']; //different longitude for each town
                $latitude = $town['latitude']; //different latitude for each town
            }

            $file_data['file_name'] = $placename . "-" . $getImage['file_name'];

            $originalfile_title = $getImage['file_title'];
            if (!empty($country)) {
                $a = str_replace('TOWN', '', $originalfile_title); // [TOWN, COUNTY]
                $a1 = str_replace(',', '', $a);
                $b = str_replace('COUNTY', $country['country_name'], $a1);
            }
            if (!empty($county)) {
                $a = str_replace('TOWN', '', $originalfile_title); // [TOWN, COUNTY]
                $a1 = str_replace(',', '', $a);
                $b = str_replace('COUNTY', $county['county_name'], $a1);
            }
            if (!empty($town)) {
                $a = str_replace('TOWN', $placename, $originalfile_title); // [TOWN, COUNTY]
                $b = str_replace('COUNTY', $county['county_name'], $a);
            }
            $c = str_replace('[', ' ', $b);
            $file_title = str_replace(']', ' ', $c);
            $file_data['file_title'] = $file_title;

            $originalfile_desc = $getImage['file_description'];
            if (!empty($country)) {
                $d = str_replace('TOWN', '', $originalfile_desc); // [TOWN, COUNTY]
                $d1 = str_replace(',', '', $d);
                $e = str_replace('COUNTY', $country['country_name'], $d1);
            }
            if (!empty($county)) {
                $d = str_replace('TOWN', '', $originalfile_desc); // [TOWN, COUNTY]
                $d1 = str_replace(',', '', $d);
                $e = str_replace('COUNTY', $county['county_name'], $d1);
            }
            if (!empty($town)) {
                $d = str_replace('TOWN', $placename, $originalfile_desc); // [TOWN, COUNTY]
                $e = str_replace('COUNTY', $county['county_name'], $a);
            }
            $f = str_replace('[', ' ', $e);
            $file_desc = str_replace(']', ' ', $f);
            $file_data['file_description'] = $file_desc;

            $input = $upload_dir['path'] . "/" . $getImage['file_name']; //from where the file must be copied to make a new copy with efix info

            $output = $upload_dir['path'] . "/" . $placename . "-" . $getImage['file_name']; //where the file should be uploaded
            $description = $file_desc; // a single image description for this single image
            $comment = "";
            $model = "";
            $date_time = date("Y-m-d H:i:s");
            // GPS EXIF info - only add if coordinates are available
            if (!empty($longitude) && !empty($latitude) && is_numeric($longitude) && is_numeric($latitude)) {
                addGpsInfo($input, $output, $description, $comment, $model, $longitude, $latitude, $altitude, $date_time);
            } else {
                // Copy file without GPS data if coordinates are not available
                copy($input, $output);
            }
            // GPS info processing completed
            $file_data['file_path'] = $upload_dir['baseurl'] . "" . $upload_dir['subdir'] . "/" . $placename . "-" . $getImage['file_name'];
            $file_data['created'] = date('Y-m-d H:i:s');
            $wpdb->insert($wpdb->prefix . "mlocation_images", $file_data);
            $newimageid = $wpdb->insert_id;
            $image = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$wpdb->prefix}mlocation_images WHERE id = %d", $newimageid), ARRAY_A);
        } else {
            if (!empty($country)) {
                $image = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$wpdb->prefix}mlocation_images WHERE country_id = %d AND parent_id = %d", $country['id'], $getImage['id']), ARRAY_A);
            }
            if (!empty($county)) {
                $image = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$wpdb->prefix}mlocation_images WHERE county_id = %d AND parent_id = %d", $county['id'], $getImage['id']), ARRAY_A);
            }
            if (!empty($town)) {
                $image = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$wpdb->prefix}mlocation_images WHERE town_id = %d AND parent_id = %d", $town['id'], $getImage['id']), ARRAY_A);
            }
        }

    } else {
        $image = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$wpdb->prefix}mlocation_images WHERE id = %d", absint($atts['id'])), ARRAY_A);
    }

    if (isset($image['file_path'])) {

        return "<img src='" . $image['file_path'] . "' data-id='" . $image['id'] . "'>";
    }
    return "";

}
add_shortcode('locationimage', 'locationimage_shortcode');

/**
 * Page footer shortcode - displays other areas in current county
 */
function page_footer_shortcode($atts = []) {
    global $wpdb;
    
    // Check location mode setting
    $options = get_option('multilocation_setting_option', array());
    $location_mode = $options['location_mode'] ?? 'subdomain';
    
    // For page mode, show different content or return empty
    if ($location_mode === 'page') {
        // For pages mode, we could show a different format or return empty
        // You can customize this based on your needs for pages mode
        return '';
    }
    
    // Get current domain info using the same method as other functions
    $domain = get_domain($_SERVER['SERVER_NAME']);
    $current_host = $_SERVER['HTTP_HOST'] ?? '';
    
    // If on main domain, don't show subdomain footer
    if ($current_host === $domain) {
        return '';
    }
    
    // Extract subdomain using same method as alter_footer function
    $currenthost = parse_url($_SERVER['HTTP_HOST']);
    $subdomain_parts = explode(".", $currenthost['path']);
    $subdomain = array_shift($subdomain_parts);
    
    // Check if this is a county subdomain
    $county_info = $wpdb->get_row($wpdb->prepare(
        "SELECT * FROM {$wpdb->prefix}mlocation_county WHERE slug = %s", 
        $subdomain
    ));
    
    if (!$county_info) {
        // Try town subdomain
        $town_info = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}mlocation_town WHERE slug = %s", 
            $subdomain
        ));
        
        if (!$town_info) {
            return '';
        }
        
        // Get county for this town
        $county_info = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}mlocation_county WHERE id = %d", 
            $town_info->county_id
        ));
        
        if (!$county_info) {
            return '';
        }
    }
    
    // Get all towns in this county
    $towns = $wpdb->get_results($wpdb->prepare(
        "SELECT slug, town_name FROM {$wpdb->prefix}mlocation_town WHERE county_id = %d ORDER BY town_name", 
        $county_info->id
    ));
    
    if (empty($towns)) {
        return '';
    }
    
    $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' || $_SERVER['SERVER_PORT'] == 443) ? "https://" : "http://";
    
    $town_links = array();
    foreach ($towns as $town) {
        $town_url = $protocol . $town->slug . '.' . $domain;
        $town_links[] = '<a href="' . esc_url($town_url) . '">' . esc_html($town->town_name) . '</a>';
    }
    
    $towns_list = implode(', ', $town_links);
    
    return '<p>Other areas we cover in ' . esc_html($county_info->county_name) . ':</p><div class="custom-town">' . $towns_list . '</div>';
}
add_shortcode('page-footer', 'page_footer_shortcode');

/**
 * Get current town for shortcodes - same logic as [town-image] shortcode
 */
function multilocation_get_current_town_for_shortcode() {
    global $wpdb;
    
    // Skip during admin or if no HTTP_HOST/REQUEST_URI
    if (is_admin() || !isset($_SERVER['HTTP_HOST']) || !isset($_SERVER['REQUEST_URI'])) {
        return false;
    }
    
    // Load URL generator factory to determine mode
    require_once __DIR__ . '/includes/url-generator-factory.php';
    $mode = MultiLocations_UrlGeneratorFactory::get_current_mode();
    
    $town_slug = null;
    
    if ($mode === 'page') {
        // Page mode: Parse URL path like /la-mon-wedding-photography/
        $url_from_browser = "http://" . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI'];
        $site_url = get_site_url();
        $get_replaced_path = str_replace($site_url, '', $url_from_browser);
        
        // Remove query parameters
        $get_replaced_path = parse_url($get_replaced_path, PHP_URL_PATH) ?: $get_replaced_path;
        $get_exploded_browser_path = array_values(array_filter(explode('/', $get_replaced_path)));
        
        // Check if this matches a town-service pattern (like la-mon-wedding-photography)
        if (count($get_exploded_browser_path) == 1) {
            $full_path = $get_exploded_browser_path[0];
            
            // Match same pattern as page-url-handler.php
            if (preg_match('/^([a-z0-9-]+)-(wedding-photography|professional-services|event-venues)$/', $full_path, $matches)) {
                $town_slug = $matches[1];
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
        $townExist = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}mlocation_town WHERE town_slug = %s",
            $town_slug
        ), ARRAY_A);
        
        if ($townExist) {
            return $townExist;
        }
    }
    
    return false;
}

/**
 * Town unique content shortcode - displays unique content description from town settings
 */
function town_unique_content_shortcode($atts = []) {
    global $wpdb;
    
    // Debug logging
    
    $atts = shortcode_atts([
        'fallback' => '' // Optional fallback text if no unique content found
    ], $atts, 'town-unique');
    
    // Get current town data using the same location detection logic as other shortcodes
    $options = get_option('multilocation_setting_option', array());
    $location_mode = $options['location_mode'] ?? 'subdomain';
    
    $townExist = null;
    
    if ($location_mode === 'page') {
        // Page mode: extract town from URL path
        $current_url = $_SERVER['REQUEST_URI'] ?? '';
        $url_parts = explode('/', trim($current_url, '/'));
        
        if (!empty($url_parts)) {
            $potential_slug = $url_parts[0];
            
            // Check if this is a town slug
            $townExist = $wpdb->get_row($wpdb->prepare(
                "SELECT * FROM {$wpdb->prefix}mlocation_town WHERE town_slug = %s",
                $potential_slug
            ), ARRAY_A);
        }
    } else {
        // Subdomain mode: extract town from subdomain
        $host = $_SERVER['HTTP_HOST'] ?? '';
        $subdomain_parts = explode('.', $host);
        
        if (count($subdomain_parts) > 2) {
            $subdomain = $subdomain_parts[0];
            
            $townExist = $wpdb->get_row($wpdb->prepare(
                "SELECT * FROM {$wpdb->prefix}mlocation_town WHERE town_slug = %s",
                $subdomain
            ), ARRAY_A);
        }
    }
    
    // If we found a town and it has business_description content
    if ($townExist && !empty($townExist['business_description'])) {
        $content = $townExist['business_description'];
        
        // Process the content through WordPress formatting
        $content = wpautop($content);
        $content = do_shortcode($content);
        
        // Apply location variables like other content
        $content = preg_replace('/' . preg_quote('[NAME]') . '/i', $townExist['town_name'], $content);
        $content = preg_replace('/' . preg_quote('{NAME}') . '/i', $townExist['town_name'], $content);
        $content = preg_replace('/' . preg_quote('[town]') . '/i', $townExist['town_name'], $content);
        $content = preg_replace('/' . preg_quote('{town}') . '/i', $townExist['town_name'], $content);
        
        return $content;
    }
    
    // Return fallback if no unique content found
    return !empty($atts['fallback']) ? $atts['fallback'] : '';
}

/**
 * Town footer text shortcode - displays footer text from town settings with fallback to placeholder
 */
function town_footer_text_shortcode($atts = []) {
    global $wpdb;
    
    // Debug logging
    
    $atts = shortcode_atts([
        'fallback' => '' // Optional fallback text
    ], $atts, 'town-footer-text');
    
    // Use same location detection as working image shortcodes
    require_once __DIR__ . '/includes/town-images.php';
    $townExist = MultiLocations_TownImages::get_current_town();
    
    // If we found a town and it has footer_text content
    if ($townExist && !empty($townExist['footer_text'])) {
        $content = $townExist['footer_text'];
        
        // Process the content through WordPress formatting
        $content = wpautop($content);
        $content = do_shortcode($content);
        
        // Apply location variables like other content
        $content = preg_replace('/' . preg_quote('[NAME]') . '/i', $townExist['town_name'], $content);
        $content = preg_replace('/' . preg_quote('{NAME}') . '/i', $townExist['town_name'], $content);
        $content = preg_replace('/' . preg_quote('[town]') . '/i', $townExist['town_name'], $content);
        $content = preg_replace('/' . preg_quote('{town}') . '/i', $townExist['town_name'], $content);
        
        return $content;
    }
    
    // Fall back to global placeholder if available
    $placeholder_text = get_option('ml_placeholder_footer_text', '');
    if (!empty($placeholder_text)) {
        return wpautop($placeholder_text);
    }
    
    // Return fallback attribute if provided
    return !empty($atts['fallback']) ? $atts['fallback'] : '';
}

/**
 * Town footer image shortcode - displays footer image from town settings with fallback to placeholder
 */
function town_footer_image_shortcode($atts = []) {
    global $wpdb;
    
    // Debug logging
    
    $atts = shortcode_atts([
        'class' => 'town-footer-image', // CSS class for the image
        'alt' => '', // Alt text for the image
        'fallback' => '' // Fallback image URL
    ], $atts, 'town-footer-image');
    
    // Use same location detection as working image shortcodes
    require_once __DIR__ . '/includes/town-images.php';
    $townExist = MultiLocations_TownImages::get_current_town();
    
    // If we found a town and it has footer_image content
    if ($townExist && !empty($townExist['footer_image'])) {
        $image_url = $townExist['footer_image'];
        
        // Generate alt text if not provided
        $alt_text = !empty($atts['alt']) ? $atts['alt'] : 'Footer image for ' . $townExist['town_name'];
        
        // Return the image HTML
        return '<img src="' . esc_url($image_url) . '" alt="' . esc_attr($alt_text) . '" class="' . esc_attr($atts['class']) . '">';
    }
    
    // Fall back to global placeholder if available
    $placeholder_image = get_option('ml_placeholder_footer_image', '');
    if (!empty($placeholder_image)) {
        $alt_text = !empty($atts['alt']) ? $atts['alt'] : 'Default footer image';
        return '<img src="' . esc_url($placeholder_image) . '" alt="' . esc_attr($alt_text) . '" class="' . esc_attr($atts['class']) . '">';
    }
    
    // Return fallback image if provided
    if (!empty($atts['fallback'])) {
        $alt_text = !empty($atts['alt']) ? $atts['alt'] : 'Fallback footer image';
        return '<img src="' . esc_url($atts['fallback']) . '" alt="' . esc_attr($alt_text) . '" class="' . esc_attr($atts['class']) . '">';
    }
    
    // Return empty if no location found and no fallback
    return '';
}

/**
 * Town unique content image shortcodes 1-5 - displays specific numbered unique content images
 */
function town_unique_image_1_shortcode($atts = []) {
    return town_unique_image_numbered_shortcode($atts, 1);
}

function town_unique_image_2_shortcode($atts = []) {
    return town_unique_image_numbered_shortcode($atts, 2);
}

function town_unique_image_3_shortcode($atts = []) {
    return town_unique_image_numbered_shortcode($atts, 3);
}

function town_unique_image_4_shortcode($atts = []) {
    return town_unique_image_numbered_shortcode($atts, 4);
}

function town_unique_image_5_shortcode($atts = []) {
    return town_unique_image_numbered_shortcode($atts, 5);
}

/**
 * Helper function for numbered unique content image shortcodes
 */
function town_unique_image_numbered_shortcode($atts = [], $number = 1) {
    global $wpdb;
    
    // Debug logging
    
    $atts = shortcode_atts([
        'class' => "town-unique{$number}-image", // CSS class for the image
        'alt' => '', // Alt text for the image
        'fallback' => '' // Fallback image URL
    ], $atts, "town-unique{$number}-image");
    
    // Use same location detection as working image shortcodes
    require_once __DIR__ . '/includes/town-images.php';
    $townExist = MultiLocations_TownImages::get_current_town();
    
    // If we found a town, check for location-specific content
    if ($townExist) {
        // Note: For now, unique content images would need to be added to database schema
        // This is placeholder logic for when that gets implemented
    }
    
    // Fall back to global placeholder if available
    $placeholder_image = get_option("ml_placeholder_unique{$number}_image", '');
    if (!empty($placeholder_image)) {
        
        // Generate alt text if not provided
        $alt_text = !empty($atts['alt']) ? $atts['alt'] : "Unique content {$number} image";
        
        // Return the image HTML
        return '<img src="' . esc_url($placeholder_image) . '" alt="' . esc_attr($alt_text) . '" class="' . esc_attr($atts['class']) . '">';
    }
    
    // Return fallback image if provided
    if (!empty($atts['fallback'])) {
        $alt_text = !empty($atts['alt']) ? $atts['alt'] : "Fallback unique content {$number} image";
        return '<img src="' . esc_url($atts['fallback']) . '" alt="' . esc_attr($alt_text) . '" class="' . esc_attr($atts['class']) . '">';
    }
    
    // Return empty if no placeholder found and no fallback
    return '';
}

// Register shortcodes on init hook to ensure they're available
add_action('init', function() {
    // Clean up debug log if it gets too large (over 1MB)
    $log_file = WP_CONTENT_DIR . '/ml-debug.log';
    if (file_exists($log_file) && filesize($log_file) > 1048576) {
        // Keep only last 50 lines
        $lines = file($log_file);
        $last_lines = array_slice($lines, -50);
        file_put_contents($log_file, "ML DEBUG: Log truncated - keeping last 50 entries\n" . implode('', $last_lines));
    }
    
    // Debug logging for shortcode registration
    // Only log shortcode registration when ML logging is enabled
    
    add_shortcode('town-unique', 'town_unique_content_shortcode');
    // Generic content shortcodes (renamed from town-unique1-5)
    add_shortcode('town-unique-generic1', 'town_unique_content_1_shortcode');
    add_shortcode('town-unique-generic2', 'town_unique_content_2_shortcode');
    add_shortcode('town-unique-generic3', 'town_unique_content_3_shortcode');
    add_shortcode('town-unique-generic4', 'town_unique_content_4_shortcode');
    add_shortcode('town-unique-generic5', 'town_unique_content_5_shortcode');
    
    // Legacy support (keep old shortcodes working)
    add_shortcode('town-unique1', 'town_unique_content_1_shortcode');
    add_shortcode('town-unique2', 'town_unique_content_2_shortcode');
    add_shortcode('town-unique3', 'town_unique_content_3_shortcode');
    add_shortcode('town-unique4', 'town_unique_content_4_shortcode');
    add_shortcode('town-unique5', 'town_unique_content_5_shortcode');
    
    // Dynamic service-specific shortcodes - register shortcodes for ALL template content posts
    $templates = get_posts(array(
        'post_type' => 'template_content',
        'post_status' => 'publish',
        'posts_per_page' => -1
    ));
    
    foreach ($templates as $template) {
        $template_slug = $template->post_name; // Use WordPress post slug
        $template_title = $template->post_title;
        
        // Register shortcodes for numbers 1-5 for each template
        for ($i = 1; $i <= 5; $i++) {
            $shortcode_name = "town-unique{$i}-{$template_slug}";
            
            // Create a closure that captures the values
            $handler = function($atts = []) use ($i, $template_title) {
                ml_log("DYNAMIC SERVICE SHORTCODE CALLED: town-unique{$i}-{$template_slug}");
                return town_unique_service_numbered_shortcode($atts, $i, $template_title);
            };
            
            add_shortcode($shortcode_name, $handler);
        }
    }
    
    add_shortcode('county-unique', 'county_unique_content_shortcode');
    add_shortcode('country-unique', 'country_unique_content_shortcode');
    
    // Footer shortcodes with fallback to placeholder content
    add_shortcode('town-footer-text', 'town_footer_text_shortcode');
    add_shortcode('town-footer-image', 'town_footer_image_shortcode');
    
    // Unique content image shortcodes with fallback to placeholder content
    add_shortcode('town-unique1-image', 'town_unique_image_1_shortcode');
    add_shortcode('town-unique2-image', 'town_unique_image_2_shortcode');
    add_shortcode('town-unique3-image', 'town_unique_image_3_shortcode');
    add_shortcode('town-unique4-image', 'town_unique_image_4_shortcode');
    add_shortcode('town-unique5-image', 'town_unique_image_5_shortcode');
    
    // Log registered shortcodes for debugging
    global $shortcode_tags;
    $registered = array_keys($shortcode_tags);
    // Only log shortcode listing when ML logging is enabled
}, 5);

// Service shortcodes now follow the same pattern as working shortcodes

/**
 * Town unique content shortcodes 1-5 - displays specific numbered unique content blocks
 */
function town_unique_content_1_shortcode($atts = []) {
    return town_unique_content_numbered_shortcode($atts, 1);
}

function town_unique_content_2_shortcode($atts = []) {
    return town_unique_content_numbered_shortcode($atts, 2);
}

function town_unique_content_3_shortcode($atts = []) {
    return town_unique_content_numbered_shortcode($atts, 3);
}

function town_unique_content_4_shortcode($atts = []) {
    return town_unique_content_numbered_shortcode($atts, 4);
}

function town_unique_content_5_shortcode($atts = []) {
    return town_unique_content_numbered_shortcode($atts, 5);
}

/**
 * Dynamic service-specific shortcodes are now registered automatically in the init hook above
 * No need for individual handler functions - they use closures that call town_unique_service_numbered_shortcode
 */

/**
 * Helper function for service-specific unique content shortcodes - follows same pattern as working shortcode
 */
function town_unique_service_numbered_shortcode($atts = [], $number = 1, $service_name = '') {
    global $wpdb;
    
    ml_log("SERVICE HELPER: Called for number={$number}, service={$service_name}");
    
    $atts = shortcode_atts([
        'fallback' => ''
    ], $atts, 'town-unique' . $number . '-' . sanitize_title($service_name));
    
    // Use the EXACT same location detection as working [town-unique1] shortcode
    require_once __DIR__ . '/includes/town-images.php';
    
    // Debug URL and location mode
    $current_url = $_SERVER['REQUEST_URI'] ?? 'NO_URI';
    $options = get_option('multilocation_setting_option', array());
    $location_mode = $options['location_mode'] ?? 'unknown';
    
    ml_log("TOWN DETECTION DEBUG: URL={$current_url}, Mode={$location_mode}");
    
    $townExist = MultiLocations_TownImages::get_current_town();
    
    if ($townExist) {
        ml_log("SERVICE HELPER: Found town - " . $townExist['town_name']);
        
        $town_id = $townExist['id'];
        
        // Find template by service name
        $template = get_posts(array(
            'post_type' => 'template_content',
            'post_status' => 'publish',
            'title' => $service_name,
            'posts_per_page' => 1
        ));
        
        if (empty($template)) {
            ml_log("SERVICE HELPER: No template found for service '{$service_name}', falling back to generic");
            // Fallback to generic content using the working shortcode logic
            return town_unique_content_numbered_shortcode($atts, $number);
        }
        
        $template_id = $template[0]->ID;
        ml_log("SERVICE HELPER: Found template ID {$template_id} for service '{$service_name}'");
        
        // Get service-specific content
        $service_table = $wpdb->prefix . 'mlocation_town_service_content';
        $service_content = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM {$service_table} WHERE town_id = %d AND template_id = %d",
            $town_id, $template_id
        ), ARRAY_A);
        
        $content = '';
        
        if ($service_content && !empty($service_content["service_description{$number}"])) {
            // Use service-specific content (location-specific)
            $content = $service_content["service_description{$number}"];
            ml_log("SERVICE HELPER: Using service-specific content for description{$number}");
        } else {
            // Fallback to template-specific placeholder content (from placeholder management interface)
            $template_placeholder_key = "ml_template_placeholder_{$template_id}_{$number}";
            $template_placeholder_content = get_option($template_placeholder_key, '');
            
            if (!empty($template_placeholder_content)) {
                $content = $template_placeholder_content;
                ml_log("SERVICE HELPER: Using template placeholder content for {$template_placeholder_key}");
            } else {
                // Fallback to old template-specific generic content (legacy)
                $template_generic_field = "_template_generic_content_{$number}";
                $template_generic_content = get_post_meta($template_id, $template_generic_field, true);
                
                if (!empty($template_generic_content)) {
                    $content = $template_generic_content;
                    ml_log("SERVICE HELPER: Using legacy template-specific generic content for {$template_generic_field}");
                } else {
                    // Final fallback to location generic content (old system)
                    $generic_field = "business_description{$number}";
                    if (!empty($townExist[$generic_field])) {
                        $content = $townExist[$generic_field];
                        ml_log("SERVICE HELPER: Using location generic content fallback for {$generic_field}");
                    }
                }
            }
        }
        
        if (!empty($content)) {
            // Process content through WordPress formatting (same as working shortcode)
            $content = wpautop($content);
            $content = do_shortcode($content);
            
            // Apply location variables (same as working shortcode)
            $content = preg_replace('/' . preg_quote('[NAME]') . '/i', $townExist['town_name'], $content);
            $content = preg_replace('/' . preg_quote('{NAME}') . '/i', $townExist['town_name'], $content);
            $content = preg_replace('/' . preg_quote('[town]') . '/i', $townExist['town_name'], $content);
            $content = preg_replace('/' . preg_quote('{town}') . '/i', $townExist['town_name'], $content);
            
            return $content;
        }
        
        // Final fallback to generic content
        ml_log("SERVICE HELPER: No service content found, falling back to generic shortcode");
        return town_unique_content_numbered_shortcode($atts, $number);
        
    } else {
        ml_log("SERVICE HELPER: No town found");
        return !empty($atts['fallback']) ? $atts['fallback'] : '';
    }
}

/**
 * Helper function for numbered unique content shortcodes
 */
function town_unique_content_numbered_shortcode($atts = [], $number = 1) {
    global $wpdb;
    
    // Debug logging
    
    $atts = shortcode_atts([
        'fallback' => '', // Optional fallback text if no unique content found
        'random' => 'false' // Set to 'true' to randomly select from available content blocks
    ], $atts, 'town-unique' . $number);
    
    // Debug more details
    
    // Use the EXACT same location detection as working [town-image] shortcode
    require_once __DIR__ . '/includes/town-images.php';
    $townExist = MultiLocations_TownImages::get_current_town();
    
    if ($townExist) {
        
        // Debug: Check what fields are available
        $available_fields = array_keys($townExist);
        
        $content = '';
        
        // If random is enabled, collect all available content blocks and pick one
        if ($atts['random'] === 'true') {
            $available_content = [];
            for ($i = 1; $i <= 5; $i++) {
                $field_name = 'business_description' . $i;
                if (!empty($townExist[$field_name])) {
                    $available_content[] = $townExist[$field_name];
                }
            }
            
            if (!empty($available_content)) {
                $content = $available_content[array_rand($available_content)];
            }
        } else {
            // Get specific numbered content
            $field_name = 'business_description' . $number;
            $content = $townExist[$field_name] ?? '';
            
            // Debug: Log what we're looking for and what we found
        }
        
        // If we have content, process it
        if (!empty($content)) {
            
            // Process the content through WordPress formatting
            $content = wpautop($content);
            $content = do_shortcode($content);
            
            // Apply location variables like other content
            $content = preg_replace('/' . preg_quote('[NAME]') . '/i', $townExist['town_name'], $content);
            $content = preg_replace('/' . preg_quote('{NAME}') . '/i', $townExist['town_name'], $content);
            $content = preg_replace('/' . preg_quote('[town]') . '/i', $townExist['town_name'], $content);
            $content = preg_replace('/' . preg_quote('{town}') . '/i', $townExist['town_name'], $content);
            
            
            return $content;
        } else {
        }
    } else {
    }
    
    // Fall back to global placeholder if available
    $placeholder_text = get_option("ml_placeholder_unique{$number}_text", '');
    if (!empty($placeholder_text)) {
        
        // Process the placeholder content through WordPress formatting
        $content = wpautop($placeholder_text);
        $content = do_shortcode($content);
        
        return $content;
    }
    
    
    // Return fallback attribute if provided
    return !empty($atts['fallback']) ? $atts['fallback'] : '';
}


/**
 * County unique content shortcode - displays unique content description from county settings
 */
function county_unique_content_shortcode($atts = []) {
    global $wpdb;
    
    $atts = shortcode_atts([
        'fallback' => ''
    ], $atts, 'county-unique');
    
    $options = get_option('multilocation_setting_option', array());
    $location_mode = $options['location_mode'] ?? 'subdomain';
    
    $countyExist = null;
    
    if ($location_mode === 'page') {
        $current_url = $_SERVER['REQUEST_URI'] ?? '';
        $url_parts = explode('/', trim($current_url, '/'));
        
        if (!empty($url_parts)) {
            $potential_slug = $url_parts[0];
            
            // Check if this is a county slug
            $countyExist = $wpdb->get_row($wpdb->prepare(
                "SELECT * FROM {$wpdb->prefix}mlocation_county WHERE county_slug = %s",
                $potential_slug
            ), ARRAY_A);
        }
    } else {
        $host = $_SERVER['HTTP_HOST'] ?? '';
        $subdomain_parts = explode('.', $host);
        
        if (count($subdomain_parts) > 2) {
            $subdomain = $subdomain_parts[0];
            
            $countyExist = $wpdb->get_row($wpdb->prepare(
                "SELECT * FROM {$wpdb->prefix}mlocation_county WHERE county_slug = %s",
                $subdomain
            ), ARRAY_A);
        }
    }
    
    if ($countyExist && !empty($countyExist['business_description'])) {
        $content = $countyExist['business_description'];
        
        $content = wpautop($content);
        $content = do_shortcode($content);
        
        $content = preg_replace('/' . preg_quote('[NAME]') . '/i', $countyExist['county_name'], $content);
        $content = preg_replace('/' . preg_quote('{NAME}') . '/i', $countyExist['county_name'], $content);
        $content = preg_replace('/' . preg_quote('[county]') . '/i', $countyExist['county_name'], $content);
        $content = preg_replace('/' . preg_quote('{county}') . '/i', $countyExist['county_name'], $content);
        
        return $content;
    }
    
    return !empty($atts['fallback']) ? $atts['fallback'] : '';
}
add_shortcode('county-unique', 'county_unique_content_shortcode');

/**
 * Country unique content shortcode - displays unique content description from country settings
 */
function country_unique_content_shortcode($atts = []) {
    global $wpdb;
    
    $atts = shortcode_atts([
        'fallback' => ''
    ], $atts, 'country-unique');
    
    $options = get_option('multilocation_setting_option', array());
    $location_mode = $options['location_mode'] ?? 'subdomain';
    
    $countryExist = null;
    
    if ($location_mode === 'page') {
        $current_url = $_SERVER['REQUEST_URI'] ?? '';
        $url_parts = explode('/', trim($current_url, '/'));
        
        if (!empty($url_parts)) {
            $potential_slug = $url_parts[0];
            
            // Check if this is a country slug
            $countryExist = $wpdb->get_row($wpdb->prepare(
                "SELECT * FROM {$wpdb->prefix}mlocation_country WHERE country_slug = %s",
                $potential_slug
            ), ARRAY_A);
        }
    } else {
        $host = $_SERVER['HTTP_HOST'] ?? '';
        $subdomain_parts = explode('.', $host);
        
        if (count($subdomain_parts) > 2) {
            $subdomain = $subdomain_parts[0];
            
            $countryExist = $wpdb->get_row($wpdb->prepare(
                "SELECT * FROM {$wpdb->prefix}mlocation_country WHERE country_slug = %s",
                $subdomain
            ), ARRAY_A);
        }
    }
    
    if ($countryExist && !empty($countryExist['business_description'])) {
        $content = $countryExist['business_description'];
        
        $content = wpautop($content);
        $content = do_shortcode($content);
        
        $content = preg_replace('/' . preg_quote('[NAME]') . '/i', $countryExist['country_name'], $content);
        $content = preg_replace('/' . preg_quote('{NAME}') . '/i', $countryExist['country_name'], $content);
        $content = preg_replace('/' . preg_quote('[country]') . '/i', $countryExist['country_name'], $content);
        $content = preg_replace('/' . preg_quote('{country}') . '/i', $countryExist['country_name'], $content);
        
        return $content;
    }
    
    return !empty($atts['fallback']) ? $atts['fallback'] : '';
}
add_shortcode('country-unique', 'country_unique_content_shortcode');

function addGpsInfo($input, $output, $description, $comment, $model, $longitude, $latitude, $altitude, $date_time) {
    $jpeg = new PelJpeg($input);
    $exif = new PelExif();
    $jpeg->setExif($exif);
    $tiff = new PelTiff();
    $exif->setTiff($tiff);
    $ifd0 = new PelIfd(PelIfd::IFD0);
    $tiff->setIfd($ifd0);
    $gps_ifd = new PelIfd(PelIfd::GPS);
    $ifd0->addSubIfd($gps_ifd);
    $exif_ifd = new PelIfd(PelIfd::EXIF);
    $exif_ifd->addEntry(new PelEntryUserComment($comment));
    $ifd0->addSubIfd($exif_ifd);

    $inter_ifd = new PelIfd(PelIfd::INTEROPERABILITY);
    $ifd0->addSubIfd($inter_ifd);

    $ifd0->addEntry(new PelEntryAscii(PelTag::MODEL, $model));
    $ifd0->addEntry(new PelEntryAscii(PelTag::DATE_TIME, $date_time));
    $ifd0->addEntry(new PelEntryAscii(PelTag::IMAGE_DESCRIPTION, $description));

    $gps_ifd->addEntry(new PelEntryByte(PelTag::GPS_VERSION_ID, 2, 2, 0, 0));

    list($hours, $minutes, $seconds) = convertDecimalToDMS($latitude);

    $latitude_ref = ($latitude < 0) ? 'S' : 'N';

    $gps_ifd->addEntry(new PelEntryAscii(PelTag::GPS_LATITUDE_REF, $latitude_ref));
    $gps_ifd->addEntry(new PelEntryRational(PelTag::GPS_LATITUDE, $hours, $minutes, $seconds));

    /* The longitude works like the latitude. */
    list($hours, $minutes, $seconds) = convertDecimalToDMS($longitude);
    $longitude_ref = ($longitude < 0) ? 'W' : 'E';

    $gps_ifd->addEntry(new PelEntryAscii(PelTag::GPS_LONGITUDE_REF, $longitude_ref));
    $gps_ifd->addEntry(new PelEntryRational(PelTag::GPS_LONGITUDE, $hours, $minutes, $seconds));
    if ($altitude) {

        $gps_ifd->addEntry(new PelEntryRational(PelTag::GPS_ALTITUDE, array(
            abs($altitude),
            1,
        )));
    }
    $gps_ifd->addEntry(new PelEntryByte(PelTag::GPS_ALTITUDE_REF, (int) ($altitude < 0)));

    /* Finally we store the data in the output file. */
    file_put_contents($output, $jpeg->getBytes());
}
function convertDecimalToDMS($degree) {
    if ($degree > 180 || $degree < -180) {
        return null;
    }
    $degree = abs($degree);
    $seconds = $degree * 3600; // Total number of seconds.
    $degrees = floor($degree); // Number of whole degrees.
    $seconds -= $degrees * 3600; // Subtract the number of seconds// taken by the degrees.
    $minutes = floor($seconds / 60); // Number of whole minutes.
    $seconds -= $minutes * 60; // Subtract the number of seconds // taken by the minutes.
    $seconds = round($seconds * 100, 0); // Round seconds with a 1/100th  // second precision.

    return array(
        array($degrees, 1),
        array($minutes, 1),
        array($seconds, 100),
    );
}
/* //Upload Towns Image*/

/*Add Towns Location*/
// schedule the geo co-ord update for towns event only once
// External geocoding functionality removed for security and privacy
// Previous code automatically fetched coordinates from data.campaigns.io every 20 minutes
// This has been disabled to prevent external API dependencies and data privacy issues

// Clean up any existing geocoding cron jobs from previous versions
function multilocation_cleanup_geocoding_cron() {
    $timestamp = wp_next_scheduled('add_towns_location');
    if ($timestamp) {
        wp_unschedule_event($timestamp, 'add_towns_location');
    }
    // Remove the custom cron schedule if it exists
    wp_clear_scheduled_hook('add_towns_location');
}

// Run cleanup on plugin activation/update
add_action('init', 'multilocation_cleanup_geocoding_cron');

clear_spin_cache_cron();
function clear_spin_cache_cron() {
    if(defined('STDIN') ) {
        $a = wp_upload_dir();
        $basedir = $a['basedir'];
        $dirname = $basedir;
        $cachesize=multilocation_get_folder_size("$dirname/spinner_cache/");
        if(!is_dir("$dirname/empty_cache")){
            mkdir("$dirname/empty_cache/",0777, true);
        }
        exec("rsync -a --delete $dirname/empty_cache/ $dirname/spinner_cache/");
        error_log(print_r(array('status' => true, 'message' => 'Spinner cache cleared successfully.'.$cachesize), true));
        exit;
    }
}
function multilocation_get_folder_size($f){

    $io = popen ( '/usr/bin/du -sk ' . $f, 'r' );
    $size = fgets ( $io, 4096);
    $size = substr ( $size, 0, strpos ( $size, "\t" ) );
    pclose ( $io );
    return   $size;
}
// External geocoding hook removed for security

// External geocoding function removed for security and privacy
// Previous function made automatic HTTP requests to data.campaigns.io to fetch coordinates
// This functionality has been disabled to prevent:
// - External API dependencies
// - Automatic data collection without user consent
// - Potential privacy violations
// - Security risks from external API calls
//
// If geographic coordinates are needed, they should be:
// - Manually entered by administrators
// - Imported from trusted local sources
// - Added through secure, opt-in processes only

// Kernl update checker now loaded at top of file per documentation

// function to get the address
/*function get_lat_long($thisaddress)
{
$array = array();
// API key removed for security - use WordPress settings or environment variables instead
$geo = file_get_contents('https://maps.googleapis.com/maps/api/geocode/json?address='.urlencode($thisaddress).'&sensor=false');
// We convert the JSON to an array
$geo = json_decode($geo, true);
// If everything is cool
if ($geo['status'] = 'OK') {
$latitude = $geo['results'][0]['geometry']['location']['lat'];
$longitude = $geo['results'][0]['geometry']['location']['lng'];
$array = array('lat' => $latitude, 'lng' => $longitude);
}
return $array;
}*/

/* // Add Towns Location*/
// Debug function removed for production use

//***testing purpose
/*if (isset($_GET['ddd'])) {
$country_name = "India";
$county_name = "Mobile";
$town_name = "Mobile";
$term = $town_name . "," . $county_name. "," . $country_name;
$thisaddress = $term." get_country_lat_lng";
// $thisaddress = $term." get_county_lat_lng";
// $thisaddress = $term." get_town_lat_lng";

// $url = "http://data.campaigns.io/location/search/".$thisaddress;
$url = "http://location.test:8090/location/search/".$thisaddress;

$response = wp_remote_get( $url );
if ( is_array( $response ) ) {
$header = $response['headers']; // array of http header lines
$body = $response['body']; // use the content
}
$data = json_decode($body);

$latitude = $data->data->location[0]->latitude;
$longitude = $data->data->location[0]->longitude;

}*/

/**
 * Enqueue block editor assets
 */
function enqueue_multilocation_editor_assets() {
    // Only enqueue on post edit screens
    $screen = get_current_screen();
    if (!$screen || !in_array($screen->post_type, ['page', 'post', 'template_content', 'locationtemplate'])) {
        return;
    }

    wp_enqueue_script(
        'multi-locations-editor',
        plugin_dir_url(__FILE__) . 'js/multi-locations-editor.js',
        [
            'wp-plugins',
            'wp-edit-post',
            'wp-element',
            'wp-components',
            'wp-data',
            'wp-i18n',
            'wp-api-fetch'
        ],
        '2.9.7',
        true
    );

    // Enqueue CSS for better styling
    wp_enqueue_style(
        'multi-locations-editor',
        plugin_dir_url(__FILE__) . 'css/multi-locations-editor.css',
        [],
        '2.9.7'
    );

    // Localize script with data
    wp_localize_script('multi-locations-editor', 'multiLocationsData', [
        'postId' => get_the_ID(),
        'restUrl' => rest_url('wp/v2/multi-locations/'),
        'nonce' => wp_create_nonce('wp_rest')
    ]);
}

/**
 * Register REST API routes for Multi Locations
 */
function register_multilocation_rest_routes() {
    // Register towns endpoint
    register_rest_route('wp/v2', '/multi-locations/towns', [
        'methods' => 'GET',
        'callback' => 'get_multilocation_towns_rest',
        'permission_callback' => function() {
            return current_user_can('edit_posts');
        }
    ]);

    // Register selected towns endpoint
    register_rest_route('wp/v2', '/multi-locations/selected-towns/(?P<post_id>\d+)', [
        'methods' => 'GET',
        'callback' => 'get_multilocation_selected_towns_rest',
        'permission_callback' => function() {
            return current_user_can('edit_posts');
        },
        'args' => [
            'post_id' => [
                'validate_callback' => function($param) {
                    return is_numeric($param);
                }
            ]
        ]
    ]);

    // Register post meta for Multi Locations
    register_post_meta('page', '_ml_selected_towns', [
        'show_in_rest' => true,
        'single' => true,
        'type' => 'array',
        'default' => []
    ]);

    register_post_meta('post', '_ml_selected_towns', [
        'show_in_rest' => true,
        'single' => true,
        'type' => 'array',
        'default' => []
    ]);

    register_post_meta('template_content', '_template_selected_towns', [
        'show_in_rest' => true,
        'single' => true,
        'type' => 'array',
        'default' => []
    ]);
    
    // Central Management API endpoints
    register_rest_route('multi-locations/v1', '/site-status', [
        'methods' => 'GET',
        'callback' => 'ml_rest_get_site_status',
        'permission_callback' => 'ml_check_api_permissions'
    ]);
    
    register_rest_route('multi-locations/v1', '/cache/clear', [
        'methods' => 'POST',
        'callback' => 'ml_rest_clear_cache',
        'permission_callback' => 'ml_check_api_permissions'
    ]);
    
    register_rest_route('multi-locations/v1', '/analytics/export', [
        'methods' => 'GET',
        'callback' => 'ml_rest_export_analytics',
        'permission_callback' => 'ml_check_api_permissions'
    ]);
    
    register_rest_route('multi-locations/v1', '/bot-protection/status', [
        'methods' => 'GET',
        'callback' => 'ml_rest_bot_protection_status',
        'permission_callback' => 'ml_check_api_permissions'
    ]);
}

/**
 * REST API callback to get all towns
 */
function get_multilocation_towns_rest($request) {
    global $wpdb;
    
    $towns = $wpdb->get_results(
        "SELECT t.id, t.town_name, c.county_name 
         FROM {$wpdb->prefix}mlocation_town t 
         LEFT JOIN {$wpdb->prefix}mlocation_county c ON t.county_id = c.id 
         ORDER BY c.county_name, t.town_name"
    );
    
    if (empty($towns)) {
        return new WP_REST_Response([], 200);
    }
    
    // Convert to proper format
    $formatted_towns = array_map(function($town) {
        return [
            'id' => (int) $town->id,
            'town_name' => $town->town_name,
            'county_name' => $town->county_name
        ];
    }, $towns);
    
    return new WP_REST_Response($formatted_towns, 200);
}

/**
 * REST API callback to get selected towns for a post
 */
function get_multilocation_selected_towns_rest($request) {
    $post_id = $request['post_id'];
    
    if (!$post_id || !get_post($post_id)) {
        return new WP_Error('invalid_post', 'Invalid post ID', ['status' => 404]);
    }
    
    $post_type = get_post_type($post_id);
    
    // Use different meta key based on post type
    if ($post_type === 'page') {
        $selected_towns = get_post_meta($post_id, '_ml_selected_towns', true);
    } else {
        $selected_towns = get_post_meta($post_id, '_template_selected_towns', true);
    }
    
    if (!is_array($selected_towns)) {
        $selected_towns = [];
    }
    
    // Convert to integers
    $selected_towns = array_map('intval', $selected_towns);
    
    return new WP_REST_Response($selected_towns, 200);
}

/**
 * Central Management API Permission Check
 */
function ml_check_api_permissions() {
    // Check for API key in header
    $authorization = isset($_SERVER['HTTP_AUTHORIZATION']) ? $_SERVER['HTTP_AUTHORIZATION'] : '';
    
    if (empty($authorization)) {
        return false;
    }
    
    // Extract token from "Bearer TOKEN" format
    if (preg_match('/Bearer\s+(.*)$/i', $authorization, $matches)) {
        $token = $matches[1];
    } else {
        return false;
    }
    
    // Verify token matches stored registration token
    $stored_token = get_option('ml_site_registration_token', '');
    if (empty($stored_token) || $token !== $stored_token) {
        return false;
    }
    
    return true;
}

/**
 * REST API: Get Site Status
 */
function ml_rest_get_site_status() {
    global $multi_location_admin;
    
    if (!$multi_location_admin) {
        return new WP_Error('admin_not_available', 'Admin class not available', array('status' => 500));
    }
    
    $status = $multi_location_admin->get_site_status();
    return new WP_REST_Response($status, 200);
}

/**
 * REST API: Clear Cache
 */
function ml_rest_clear_cache() {
    global $multi_location_admin;
    
    if (!$multi_location_admin) {
        return new WP_Error('admin_not_available', 'Admin class not available', array('status' => 500));
    }
    
    $result = $multi_location_admin->clear_cache_endpoint();
    
    if ($result['success']) {
        return new WP_REST_Response($result, 200);
    } else {
        return new WP_Error('cache_clear_failed', $result['message'], array('status' => 500));
    }
}

/**
 * REST API: Export Analytics Data
 */
function ml_rest_export_analytics() {
    global $wpdb;
    
    try {
        $countries = $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}mlocation_country");
        $counties = $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}mlocation_county");
        $towns = $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}mlocation_town");
        
        $analytics_data = array(
            'site_url' => get_site_url(),
            'site_name' => get_bloginfo('name'),
            'total_locations' => array(
                'countries' => intval($countries),
                'counties' => intval($counties),
                'towns' => intval($towns)
            ),
            'export_timestamp' => current_time('c')
        );
        
        return new WP_REST_Response($analytics_data, 200);
    } catch (Exception $e) {
        return new WP_Error('analytics_export_failed', $e->getMessage(), array('status' => 500));
    }
}

/**
 * REST API: Bot Protection Status
 */
function ml_rest_bot_protection_status() {
    $cloudflare_key = get_option('ml_cloudflare_api_key', '');
    $multilocations_key = get_option('ml_multilocations_api_key', '');
    
    $status = array(
        'bot_protection_enabled' => !empty($cloudflare_key),
        'network_protection_enabled' => !empty($multilocations_key),
        'protection_level' => 'basic',
        'last_updated' => current_time('c')
    );
    
    if (!empty($cloudflare_key) && !empty($multilocations_key)) {
        $status['protection_level'] = 'enhanced';
    } else if (!empty($cloudflare_key) || !empty($multilocations_key)) {
        $status['protection_level'] = 'standard';
    }
    
    return new WP_REST_Response($status, 200);
}
