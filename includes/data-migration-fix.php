<?php
/**
 * Data Migration Fix - Prevents catastrophic data loss during plugin updates
 * 
 * CRITICAL ISSUE IDENTIFIED:
 * The multilocation_install() function uses DROP TABLE IF EXISTS commands
 * which permanently deletes all location data on every plugin update/reactivation.
 * 
 * This class provides safe migration that preserves existing data.
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

class MultiLocations_DataMigrationFix {
    
    /**
     * Safe installation that preserves existing data
     */
    public static function safe_install() {
        global $wpdb;
        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        
        $results = array(
            'success' => false,
            'data_preserved' => 0,
            'tables_created' => 0,
            'columns_added' => 0,
            'errors' => array(),
            'details' => array()
        );
        
        try {
            // Backup existing data BEFORE any table operations
            $backup_data = self::backup_existing_data();
            $results['data_preserved'] = $backup_data['total_records'];
            
            if ($backup_data['total_records'] > 0) {
                $results['details'][] = "Backed up {$backup_data['total_records']} existing records";
            }
            
            // Create tables with safe schema updates
            $table_results = self::create_tables_safely();
            $results['tables_created'] = $table_results['created'];
            $results['columns_added'] = $table_results['columns_added'];
            $results['details'] = array_merge($results['details'], $table_results['details']);
            
            if (!empty($table_results['errors'])) {
                $results['errors'] = array_merge($results['errors'], $table_results['errors']);
            }
            
            // Restore backed up data
            if ($backup_data['total_records'] > 0) {
                $restore_results = self::restore_backed_up_data($backup_data);
                $results['details'][] = "Restored {$restore_results['restored']} records after table updates";
                
                if (!empty($restore_results['errors'])) {
                    $results['errors'] = array_merge($results['errors'], $restore_results['errors']);
                }
            }
            
            // Add performance indexes
            self::add_performance_indexes();
            $results['details'][] = "Added performance indexes";
            
            // Update database version
            update_option("multilocation_db_version", "2.1.0");
            
            $results['success'] = empty($results['errors']);
            
        } catch (Exception $e) {
            $results['errors'][] = 'Safe installation failed: ' . $e->getMessage();
        }
        
        return $results;
    }
    
    /**
     * Backup existing data before any table operations
     */
    private static function backup_existing_data() {
        global $wpdb;
        
        $backup = array(
            'countries' => array(),
            'counties' => array(),
            'towns' => array(),
            'images' => array(),
            'total_records' => 0
        );
        
        // Backup countries
        $countries_table = $wpdb->prefix . 'mlocation_country';
        if ($wpdb->get_var($wpdb->prepare("SHOW TABLES LIKE %s", $countries_table))) {
            // Table name is safe - comes from $wpdb->prefix (WordPress core) + hardcoded string
            $backup['countries'] = $wpdb->get_results($wpdb->prepare("SELECT * FROM `{$countries_table}`"), ARRAY_A);
        }

        // Backup counties
        $counties_table = $wpdb->prefix . 'mlocation_county';
        if ($wpdb->get_var($wpdb->prepare("SHOW TABLES LIKE %s", $counties_table))) {
            $backup['counties'] = $wpdb->get_results($wpdb->prepare("SELECT * FROM `{$counties_table}`"), ARRAY_A);
        }

        // Backup towns
        $towns_table = $wpdb->prefix . 'mlocation_town';
        if ($wpdb->get_var($wpdb->prepare("SHOW TABLES LIKE %s", $towns_table))) {
            $backup['towns'] = $wpdb->get_results($wpdb->prepare("SELECT * FROM `{$towns_table}`"), ARRAY_A);
        }

        // Backup images
        $images_table = $wpdb->prefix . 'mlocation_images';
        if ($wpdb->get_var($wpdb->prepare("SHOW TABLES LIKE %s", $images_table))) {
            $backup['images'] = $wpdb->get_results($wpdb->prepare("SELECT * FROM `{$images_table}`"), ARRAY_A);
        }
        
        $backup['total_records'] = count($backup['countries']) + count($backup['counties']) + 
                                  count($backup['towns']) + count($backup['images']);
        
        return $backup;
    }
    
    /**
     * Create tables safely without dropping existing data
     */
    private static function create_tables_safely() {
        global $wpdb;
        
        $results = array(
            'created' => 0,
            'columns_added' => 0,
            'errors' => array(),
            'details' => array()
        );
        
        // Countries table
        $countries_result = self::create_countries_table_safe();
        if ($countries_result['success']) {
            $results['created']++;
            $results['columns_added'] += $countries_result['columns_added'];
            $results['details'][] = $countries_result['message'];
        } else {
            $results['errors'] = array_merge($results['errors'], $countries_result['errors']);
        }
        
        // Counties table
        $counties_result = self::create_counties_table_safe();
        if ($counties_result['success']) {
            $results['created']++;
            $results['columns_added'] += $counties_result['columns_added'];
            $results['details'][] = $counties_result['message'];
        } else {
            $results['errors'] = array_merge($results['errors'], $counties_result['errors']);
        }
        
        // Towns table
        $towns_result = self::create_towns_table_safe();
        if ($towns_result['success']) {
            $results['created']++;
            $results['columns_added'] += $towns_result['columns_added'];
            $results['details'][] = $towns_result['message'];
        } else {
            $results['errors'] = array_merge($results['errors'], $towns_result['errors']);
        }
        
        // Images table
        $images_result = self::create_images_table_safe();
        if ($images_result['success']) {
            $results['created']++;
            $results['columns_added'] += $images_result['columns_added'];
            $results['details'][] = $images_result['message'];
        } else {
            $results['errors'] = array_merge($results['errors'], $images_result['errors']);
        }
        
        // Spinner cache table
        $cache_result = self::create_spinner_cache_table_safe();
        if ($cache_result['success']) {
            $results['created']++;
            $results['details'][] = $cache_result['message'];
        } else {
            $results['errors'] = array_merge($results['errors'], $cache_result['errors']);
        }
        
        return $results;
    }
    
    /**
     * Create countries table safely
     */
    private static function create_countries_table_safe() {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'mlocation_country';
        $table_exists = $wpdb->get_var("SHOW TABLES LIKE '{$table_name}'");
        
        if (!$table_exists) {
            // Create new table
            $sql = "CREATE TABLE {$table_name} (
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
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";
            
            dbDelta($sql);
            
            return array(
                'success' => true,
                'columns_added' => 0,
                'message' => 'Countries table created'
            );
        } else {
            // Add missing columns
            $columns_added = self::add_missing_columns($table_name, array(
                'country_name_option1' => 'varchar(255) DEFAULT NULL',
                'country_name_option2' => 'varchar(255) DEFAULT NULL',
                'longitude' => 'varchar(100) DEFAULT NULL',
                'latitude' => 'varchar(100) DEFAULT NULL'
            ));
            
            return array(
                'success' => true,
                'columns_added' => $columns_added,
                'message' => "Countries table updated ({$columns_added} columns added)"
            );
        }
    }
    
    /**
     * Create counties table safely
     */
    private static function create_counties_table_safe() {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'mlocation_county';
        $table_exists = $wpdb->get_var("SHOW TABLES LIKE '{$table_name}'");
        
        if (!$table_exists) {
            // Create new table
            $sql = "CREATE TABLE {$table_name} (
                `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
                `county_name` varchar(255) DEFAULT NULL,
                `county_name_option1` varchar(255) DEFAULT NULL,
                `county_name_option2` varchar(255) DEFAULT NULL,
                `country_id` int(11) DEFAULT NULL,
                `slug` varchar(255) DEFAULT NULL,
                `longitude` varchar(100) DEFAULT NULL,
                `latitude` varchar(100) DEFAULT NULL,
                `region` varchar(254) DEFAULT NULL,
                `created` datetime DEFAULT NULL,
                `modified` datetime DEFAULT NULL,
                PRIMARY KEY (`id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";
            
            dbDelta($sql);
            
            return array(
                'success' => true,
                'columns_added' => 0,
                'message' => 'Counties table created'
            );
        } else {
            // Add missing columns
            $columns_added = self::add_missing_columns($table_name, array(
                'county_name_option1' => 'varchar(254) DEFAULT NULL',
                'county_name_option2' => 'varchar(254) DEFAULT NULL',
                'longitude' => 'varchar(254) DEFAULT NULL',
                'latitude' => 'varchar(254) DEFAULT NULL',
                'region' => 'varchar(254) DEFAULT NULL'
            ));
            
            return array(
                'success' => true,
                'columns_added' => $columns_added,
                'message' => "Counties table updated ({$columns_added} columns added)"
            );
        }
    }
    
    /**
     * Create towns table safely
     */
    private static function create_towns_table_safe() {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'mlocation_town';
        $table_exists = $wpdb->get_var("SHOW TABLES LIKE '{$table_name}'");
        
        if (!$table_exists) {
            // Create new table
            $sql = "CREATE TABLE {$table_name} (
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
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";
            
            dbDelta($sql);
            
            return array(
                'success' => true,
                'columns_added' => 0,
                'message' => 'Towns table created'
            );
        } else {
            // Add missing columns
            $columns_added = self::add_missing_columns($table_name, array(
                'town_name_option1' => 'varchar(255) DEFAULT NULL',
                'town_name_option2' => 'varchar(255) DEFAULT NULL',
                'longitude' => 'varchar(100) DEFAULT NULL',
                'latitude' => 'varchar(100) DEFAULT NULL'
            ));
            
            return array(
                'success' => true,
                'columns_added' => $columns_added,
                'message' => "Towns table updated ({$columns_added} columns added)"
            );
        }
    }
    
    /**
     * Create images table safely
     */
    private static function create_images_table_safe() {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'mlocation_images';
        $table_exists = $wpdb->get_var("SHOW TABLES LIKE '{$table_name}'");
        
        if (!$table_exists) {
            // Create new table
            $sql = "CREATE TABLE {$table_name} (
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
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";
            
            dbDelta($sql);
            
            return array(
                'success' => true,
                'columns_added' => 0,
                'message' => 'Images table created'
            );
        } else {
            // Add missing columns
            $columns_added = self::add_missing_columns($table_name, array(
                'town_id' => 'int(11) DEFAULT NULL',
                'file_name' => 'varchar(255) DEFAULT NULL',
                'file_path' => 'varchar(255) DEFAULT NULL',
                'file_title' => 'varchar(255) DEFAULT NULL',
                'file_description' => 'varchar(500) DEFAULT NULL'
            ));
            
            return array(
                'success' => true,
                'columns_added' => $columns_added,
                'message' => "Images table updated ({$columns_added} columns added)"
            );
        }
    }
    
    /**
     * Create spinner cache table safely
     */
    private static function create_spinner_cache_table_safe() {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'mlocation_spinner_cache';
        $table_exists = $wpdb->get_var("SHOW TABLES LIKE '{$table_name}'");
        
        if (!$table_exists) {
            // Create new table
            $sql = "CREATE TABLE {$table_name} (
                `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
                `key` text DEFAULT NULL,
                `value` text DEFAULT NULL,
                `timestamp` int(11) DEFAULT NULL,
                `created` datetime DEFAULT NULL,
                `modified` datetime DEFAULT NULL,
                PRIMARY KEY (`id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";
            
            dbDelta($sql);
            
            return array(
                'success' => true,
                'message' => 'Spinner cache table created'
            );
        } else {
            return array(
                'success' => true,
                'message' => 'Spinner cache table already exists'
            );
        }
    }
    
    /**
     * Add missing columns to a table
     */
    private static function add_missing_columns($table_name, $columns) {
        global $wpdb;
        
        // Get existing columns
        $existing_columns = $wpdb->get_results("SHOW COLUMNS FROM {$table_name}");
        $existing_names = array();
        foreach ($existing_columns as $column) {
            $existing_names[] = $column->Field;
        }
        
        $added = 0;
        foreach ($columns as $column_name => $column_def) {
            if (!in_array($column_name, $existing_names)) {
                $result = $wpdb->query("ALTER TABLE {$table_name} ADD COLUMN {$column_name} {$column_def}");
                if ($result !== false) {
                    $added++;
                }
            }
        }
        
        return $added;
    }
    
    /**
     * Restore backed up data
     */
    private static function restore_backed_up_data($backup_data) {
        global $wpdb;
        
        $results = array(
            'restored' => 0,
            'errors' => array()
        );
        
        try {
            // Restore countries
            foreach ($backup_data['countries'] as $country) {
                $result = $wpdb->insert($wpdb->prefix . 'mlocation_country', $country);
                if ($result) {
                    $results['restored']++;
                }
            }
            
            // Restore counties
            foreach ($backup_data['counties'] as $county) {
                $result = $wpdb->insert($wpdb->prefix . 'mlocation_county', $county);
                if ($result) {
                    $results['restored']++;
                }
            }
            
            // Restore towns
            foreach ($backup_data['towns'] as $town) {
                $result = $wpdb->insert($wpdb->prefix . 'mlocation_town', $town);
                if ($result) {
                    $results['restored']++;
                }
            }
            
            // Restore images
            foreach ($backup_data['images'] as $image) {
                $result = $wpdb->insert($wpdb->prefix . 'mlocation_images', $image);
                if ($result) {
                    $results['restored']++;
                }
            }
            
        } catch (Exception $e) {
            $results['errors'][] = 'Data restoration error: ' . $e->getMessage();
        }
        
        return $results;
    }
    
    /**
     * Add performance indexes
     */
    private static function add_performance_indexes() {
        global $wpdb;
        
        $indexes = array(
            "CREATE INDEX IF NOT EXISTS idx_country_slug ON {$wpdb->prefix}mlocation_country (slug)",
            "CREATE INDEX IF NOT EXISTS idx_county_slug ON {$wpdb->prefix}mlocation_county (slug)",
            "CREATE INDEX IF NOT EXISTS idx_county_country_id ON {$wpdb->prefix}mlocation_county (country_id)",
            "CREATE INDEX IF NOT EXISTS idx_town_slug ON {$wpdb->prefix}mlocation_town (slug)",
            "CREATE INDEX IF NOT EXISTS idx_town_county_id ON {$wpdb->prefix}mlocation_town (county_id)",
            "CREATE INDEX IF NOT EXISTS idx_spinner_cache_key ON {$wpdb->prefix}mlocation_spinner_cache (key(255))"
        );
        
        foreach ($indexes as $index_sql) {
            $wpdb->query($index_sql);
        }
    }
    
    /**
     * Import default location data from SQLite if tables are empty
     */
    public static function import_default_locations() {
        global $wpdb;
        
        $results = array(
            'success' => false,
            'countries_imported' => 0,
            'counties_imported' => 0,
            'towns_imported' => 0,
            'errors' => array()
        );
        
        try {
            $sqlite_file = plugin_dir_path(__DIR__) . 'locations/location.sqlite';
            
            if (!file_exists($sqlite_file)) {
                $results['errors'][] = 'SQLite file not found: ' . $sqlite_file;
                return $results;
            }
            
            // Check if tables are empty
            $countries_count = $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}mlocation_country");
            $counties_count = $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}mlocation_county");
            $towns_count = $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}mlocation_town");
            
            if ($countries_count > 0 || $counties_count > 0 || $towns_count > 0) {
                $results['errors'][] = 'Tables already contain data. Import skipped to prevent duplicates.';
                return $results;
            }
            
            // Connect to SQLite
            $sqlite = new SQLite3($sqlite_file);
            
            // Import countries
            $countries_result = $sqlite->query("SELECT * FROM mlocation_country");
            while ($row = $countries_result->fetchArray(SQLITE3_ASSOC)) {
                $wpdb->insert($wpdb->prefix . 'mlocation_country', $row);
                $results['countries_imported']++;
            }
            
            // Import counties
            $counties_result = $sqlite->query("SELECT * FROM mlocation_county");
            while ($row = $counties_result->fetchArray(SQLITE3_ASSOC)) {
                $wpdb->insert($wpdb->prefix . 'mlocation_county', $row);
                $results['counties_imported']++;
            }
            
            // Import towns
            $towns_result = $sqlite->query("SELECT * FROM mlocation_town");
            while ($row = $towns_result->fetchArray(SQLITE3_ASSOC)) {
                $wpdb->insert($wpdb->prefix . 'mlocation_town', $row);
                $results['towns_imported']++;
            }
            
            $sqlite->close();
            $results['success'] = true;
            
        } catch (Exception $e) {
            $results['errors'][] = 'SQLite import failed: ' . $e->getMessage();
        }
        
        return $results;
    }
    
    /**
     * Get current data status
     */
    public static function get_data_status() {
        global $wpdb;
        
        $status = array(
            'countries_count' => 0,
            'counties_count' => 0,
            'towns_count' => 0,
            'images_count' => 0,
            'sqlite_available' => false,
            'data_exists' => false,
            'tables_exist' => array(),
            'existing_data_sample' => array(),
            'table_details' => array()
        );
        
        // First check for old 3.2 table names
        $old_tables = array(
            'custom_page_county' => 'counties_count',
            'custom_page_area' => 'towns_count'
        );
        
        foreach ($old_tables as $table => $count_key) {
            $full_table_name = $wpdb->prefix . $table;
            $table_exists = $wpdb->get_var("SHOW TABLES LIKE '{$full_table_name}'");
            $status['tables_exist'][$table] = !empty($table_exists);
            
            if ($status['tables_exist'][$table]) {
                $count = $wpdb->get_var("SELECT COUNT(*) FROM {$full_table_name}");
                $status[$count_key] += (int)$count;
                
                // Get sample data if records exist
                if ($count > 0) {
                    $sample_data = $wpdb->get_results("SELECT * FROM {$full_table_name} LIMIT 3", ARRAY_A);
                    $status['existing_data_sample'][$table] = $sample_data;
                }
                
                // Get table structure
                $columns = $wpdb->get_results("SHOW COLUMNS FROM {$full_table_name}");
                $status['table_details'][$table] = array(
                    'count' => $count,
                    'columns' => array(),
                    'table_type' => 'old_3.2_format'
                );
                foreach ($columns as $column) {
                    $status['table_details'][$table]['columns'][] = $column->Field;
                }
            }
        }
        
        // Then check new table names  
        $new_tables = array('mlocation_country', 'mlocation_county', 'mlocation_town', 'mlocation_images');
        
        foreach ($new_tables as $table) {
            $full_table_name = $wpdb->prefix . $table;
            $table_exists = $wpdb->get_var("SHOW TABLES LIKE '{$full_table_name}'");
            $status['tables_exist'][$table] = !empty($table_exists);
            
            if ($status['tables_exist'][$table]) {
                $count = $wpdb->get_var("SELECT COUNT(*) FROM {$full_table_name}");
                $count_key = str_replace('mlocation_', '', $table) . '_count';
                $status[$count_key] += (int)$count;
                
                // Get sample data if records exist
                if ($count > 0) {
                    $sample_data = $wpdb->get_results("SELECT * FROM {$full_table_name} LIMIT 3", ARRAY_A);
                    $status['existing_data_sample'][$table] = $sample_data;
                }
                
                // Get table structure
                $columns = $wpdb->get_results("SHOW COLUMNS FROM {$full_table_name}");
                $status['table_details'][$table] = array(
                    'count' => $count,
                    'columns' => array(),
                    'table_type' => 'new_format'
                );
                foreach ($columns as $column) {
                    $status['table_details'][$table]['columns'][] = $column->Field;
                }
            }
        }
        
        // Check SQLite availability
        $sqlite_file = plugin_dir_path(__DIR__) . 'locations/location.sqlite';
        $status['sqlite_available'] = file_exists($sqlite_file);
        
        // Determine if data exists (from either old or new tables)
        $status['data_exists'] = $status['countries_count'] > 0 || 
                                 $status['counties_count'] > 0 || 
                                 $status['towns_count'] > 0;
        
        return $status;
    }
}