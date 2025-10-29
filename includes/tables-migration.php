<?php
/**
 * Tables Migration for Latest 3.2 Pages Version
 * 
 * Handles migration of Counties, Towns, and Custom Quick Pages tables
 * from the latest 3.2 pages version into the unified system
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

class MultiLocations_TablesMigration {
    
    /**
     * Check if pages tables migration is needed
     */
    public static function get_migration_status() {
        global $wpdb;
        
        $status = array(
            'counties_pages_ready' => false,
            'towns_pages_ready' => false,
            'custom_quick_pages_exists' => false,
            'migration_needed' => false,
            'enhanced_tables_count' => 0,
            'is_clean_install' => false,
            'counties_table_exists' => false,
            'towns_table_exists' => false
        );
        
        // Check if base tables exist (for clean install detection)
        $counties_table_exists = $wpdb->get_var("SHOW TABLES LIKE '{$wpdb->prefix}mlocation_county'");
        $towns_table_exists = $wpdb->get_var("SHOW TABLES LIKE '{$wpdb->prefix}mlocation_town'");
        
        $status['counties_table_exists'] = !empty($counties_table_exists);
        $status['towns_table_exists'] = !empty($towns_table_exists);
        
        // Detect clean install - tables exist but have no data and no page columns
        $status['is_clean_install'] = false;
        
        if ($status['counties_table_exists'] && $status['towns_table_exists']) {
            // Check if tables have any data
            $counties_count = $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}mlocation_county");
            $towns_count = $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}mlocation_town");
            
            // Check if tables have page columns (indicates they've been enhanced)
            $counties_has_page_cols = false;
            $towns_has_page_cols = false;
            
            if ($counties_count == 0 && $towns_count == 0) {
                // Empty tables - check if they have page columns
                $county_columns = $wpdb->get_results("SHOW COLUMNS FROM {$wpdb->prefix}mlocation_county");
                $town_columns = $wpdb->get_results("SHOW COLUMNS FROM {$wpdb->prefix}mlocation_town");
                
                foreach ($county_columns as $column) {
                    if ($column->Field === 'page_id') {
                        $counties_has_page_cols = true;
                        break;
                    }
                }
                
                foreach ($town_columns as $column) {
                    if ($column->Field === 'page_id') {
                        $towns_has_page_cols = true;
                        break;
                    }
                }
                
                // This is a clean install if tables are empty and don't have page columns
                $status['is_clean_install'] = !$counties_has_page_cols && !$towns_has_page_cols;
            }
        } else {
            // No tables exist at all - definitely clean install
            $status['is_clean_install'] = true;
        }
        
        // If tables don't exist, skip column checks
        if (!$status['counties_table_exists'] || !$status['towns_table_exists']) {
            $status['migration_needed'] = true;
            return $status;
        }
        
        // Check if Counties table has pages-related columns
        $county_columns = $wpdb->get_results("SHOW COLUMNS FROM {$wpdb->prefix}mlocation_county");
        $county_page_columns = 0;
        $required_page_columns = ['page_id', 'page_slug', 'page_title', 'is_page_published'];
        foreach ($county_columns as $column) {
            if (in_array($column->Field, $required_page_columns)) {
                $county_page_columns++;
            }
        }
        $status['counties_pages_ready'] = $county_page_columns >= 3; // At least 3 of 4 key columns
        
        // Check if Towns table has pages-related columns
        $town_columns = $wpdb->get_results("SHOW COLUMNS FROM {$wpdb->prefix}mlocation_town");
        $town_page_columns = 0;
        foreach ($town_columns as $column) {
            if (in_array($column->Field, $required_page_columns)) {
                $town_page_columns++;
            }
        }
        $status['towns_pages_ready'] = $town_page_columns >= 3; // At least 3 of 4 key columns
        
        // Check if Custom Quick Pages table exists
        $cqp_table_exists = $wpdb->get_var("SHOW TABLES LIKE '{$wpdb->prefix}mlocation_custom_quick_pages'");
        $status['custom_quick_pages_exists'] = !empty($cqp_table_exists);
        
        // Count enhanced tables
        $enhanced_count = 0;
        if ($status['counties_pages_ready']) $enhanced_count++;
        if ($status['towns_pages_ready']) $enhanced_count++;
        if ($status['custom_quick_pages_exists']) $enhanced_count++;
        
        $status['enhanced_tables_count'] = $enhanced_count;
        $status['migration_needed'] = $enhanced_count < 3;
        
        return $status;
    }
    
    /**
     * Migrate tables to support pages functionality
     */
    public static function migrate_tables() {
        global $wpdb;
        
        $results = array(
            'success' => false,
            'counties_enhanced' => false,
            'towns_enhanced' => false,
            'custom_quick_pages_created' => false,
            'errors' => array(),
            'details' => array()
        );
        
        try {
            // Enhance Counties table for pages
            $county_result = self::enhance_counties_table();
            $results['counties_enhanced'] = $county_result['success'];
            if (!$county_result['success']) {
                $results['errors'] = array_merge($results['errors'], $county_result['errors']);
            } else {
                $results['details'][] = $county_result['message'];
            }
            
            // Enhance Towns table for pages
            $town_result = self::enhance_towns_table();
            $results['towns_enhanced'] = $town_result['success'];
            if (!$town_result['success']) {
                $results['errors'] = array_merge($results['errors'], $town_result['errors']);
            } else {
                $results['details'][] = $town_result['message'];
            }
            
            // Create Custom Quick Pages table
            $cqp_result = self::create_custom_quick_pages_table();
            $results['custom_quick_pages_created'] = $cqp_result['success'];
            if (!$cqp_result['success']) {
                $results['errors'] = array_merge($results['errors'], $cqp_result['errors']);
            } else {
                $results['details'][] = $cqp_result['message'];
            }
            
            // Update database version
            if ($results['counties_enhanced'] && $results['towns_enhanced'] && $results['custom_quick_pages_created']) {
                update_option('multilocation_db_version', '2.0.0');
                $results['success'] = true;
            }
            
        } catch (Exception $e) {
            $results['errors'][] = 'Migration failed: ' . $e->getMessage();
        }
        
        return $results;
    }
    
    /**
     * Enhance Counties table for pages functionality
     */
    private static function enhance_counties_table() {
        global $wpdb;
        
        try {
            $table_name = $wpdb->prefix . 'mlocation_county';
            
            // Get existing columns
            $existing_columns = $wpdb->get_results("SHOW COLUMNS FROM {$table_name}");
            $column_names = array();
            foreach ($existing_columns as $column) {
                $column_names[] = $column->Field;
            }
            
            // Define columns to add
            $columns_to_add = array(
                'page_id' => 'int(11) DEFAULT NULL',
                'page_slug' => 'varchar(255) DEFAULT NULL',
                'page_title' => 'varchar(500) DEFAULT NULL',
                'page_content' => 'longtext DEFAULT NULL',
                'page_meta_title' => 'varchar(255) DEFAULT NULL',
                'page_meta_description' => 'text DEFAULT NULL',
                'is_page_published' => 'tinyint(1) DEFAULT 0',
                'page_created' => 'datetime DEFAULT NULL',
                'page_template' => 'varchar(255) DEFAULT \'default\'',
                'auto_generate_pages' => 'tinyint(1) DEFAULT 0'
            );
            
            $added_columns = 0;
            foreach ($columns_to_add as $column_name => $column_def) {
                if (!in_array($column_name, $column_names)) {
                    $wpdb->query("ALTER TABLE {$table_name} ADD COLUMN {$column_name} {$column_def}");
                    $added_columns++;
                }
            }
            
            return array(
                'success' => true,
                'message' => "Counties table enhanced with pages functionality ({$added_columns} columns added)"
            );
            
        } catch (Exception $e) {
            return array(
                'success' => false,
                'errors' => array('Counties table enhancement failed: ' . $e->getMessage())
            );
        }
    }
    
    /**
     * Enhance Towns table for pages functionality
     */
    private static function enhance_towns_table() {
        global $wpdb;
        
        try {
            $table_name = $wpdb->prefix . 'mlocation_town';
            
            // Get existing columns
            $existing_columns = $wpdb->get_results("SHOW COLUMNS FROM {$table_name}");
            $column_names = array();
            foreach ($existing_columns as $column) {
                $column_names[] = $column->Field;
            }
            
            // Define columns to add
            $columns_to_add = array(
                'page_id' => 'int(11) DEFAULT NULL',
                'page_slug' => 'varchar(255) DEFAULT NULL',
                'page_title' => 'varchar(500) DEFAULT NULL',
                'page_content' => 'longtext DEFAULT NULL',
                'page_meta_title' => 'varchar(255) DEFAULT NULL',
                'page_meta_description' => 'text DEFAULT NULL',
                'is_page_published' => 'tinyint(1) DEFAULT 0',
                'page_created' => 'datetime DEFAULT NULL',
                'page_template' => 'varchar(255) DEFAULT \'default\'',
                'auto_generate_pages' => 'tinyint(1) DEFAULT 0'
            );
            
            $added_columns = 0;
            foreach ($columns_to_add as $column_name => $column_def) {
                if (!in_array($column_name, $column_names)) {
                    $wpdb->query("ALTER TABLE {$table_name} ADD COLUMN {$column_name} {$column_def}");
                    $added_columns++;
                }
            }
            
            return array(
                'success' => true,
                'message' => "Towns table enhanced with pages functionality ({$added_columns} columns added)"
            );
            
        } catch (Exception $e) {
            return array(
                'success' => false,
                'errors' => array('Towns table enhancement failed: ' . $e->getMessage())
            );
        }
    }
    
    /**
     * Create Custom Quick Pages table
     */
    private static function create_custom_quick_pages_table() {
        global $wpdb;
        
        try {
            require_once ABSPATH . 'wp-admin/includes/upgrade.php';
            
            $table_name = $wpdb->prefix . 'mlocation_custom_quick_pages';
            
            $sql = "CREATE TABLE {$table_name} (
                id int(11) unsigned NOT NULL AUTO_INCREMENT,
                page_name varchar(255) NOT NULL,
                page_slug varchar(255) NOT NULL,
                page_title varchar(500) DEFAULT NULL,
                page_content longtext DEFAULT NULL,
                page_template varchar(255) DEFAULT 'default',
                page_meta_title varchar(255) DEFAULT NULL,
                page_meta_description text DEFAULT NULL,
                page_keywords text DEFAULT NULL,
                location_type enum('country', 'county', 'town', 'all') DEFAULT 'all',
                target_locations text DEFAULT NULL,
                is_active tinyint(1) DEFAULT 1,
                auto_generate tinyint(1) DEFAULT 0,
                generated_pages_count int(11) DEFAULT 0,
                page_order int(11) DEFAULT 0,
                author_id int(11) DEFAULT NULL,
                created datetime DEFAULT CURRENT_TIMESTAMP,
                modified datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                KEY idx_page_slug (page_slug),
                KEY idx_location_type (location_type),
                KEY idx_is_active (is_active)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";
            
            dbDelta($sql);
            
            // Check if table was created successfully
            $table_exists = $wpdb->get_var("SHOW TABLES LIKE '{$table_name}'");
            if (!$table_exists) {
                throw new Exception('Table creation failed');
            }
            
            return array(
                'success' => true,
                'message' => 'Custom Quick Pages table created successfully'
            );
            
        } catch (Exception $e) {
            return array(
                'success' => false,
                'errors' => array('Custom Quick Pages table creation failed: ' . $e->getMessage())
            );
        }
    }
    
    /**
     * Get sample data for testing
     */
    public static function get_sample_data() {
        return array(
            'sample_counties' => array(
                array(
                    'county_name' => 'Greater London',
                    'page_title' => '[NAME] Wedding Photography Services',
                    'page_content' => 'Professional wedding photography in [NAME]. Capturing your special moments with style and elegance.',
                    'auto_generate_pages' => 1
                )
            ),
            'sample_towns' => array(
                array(
                    'town_name' => 'Westminster',
                    'page_title' => '[NAME] Wedding Photographer',
                    'page_content' => 'Expert wedding photography services in [NAME]. Book your consultation today.',
                    'auto_generate_pages' => 1
                )
            ),
            'sample_quick_pages' => array(
                array(
                    'page_name' => 'About Us',
                    'page_slug' => 'about',
                    'page_title' => 'About Our [NAME] Photography Studio',
                    'page_content' => 'Learn about our photography studio based in [NAME]. Professional, creative, and passionate about capturing your memories.',
                    'location_type' => 'all',
                    'auto_generate' => 1
                ),
                array(
                    'page_name' => 'Contact',
                    'page_slug' => 'contact',
                    'page_title' => 'Contact Our [NAME] Studio',
                    'page_content' => 'Get in touch with our [NAME] photography studio. We\'d love to hear about your photography needs.',
                    'location_type' => 'all',
                    'auto_generate' => 1
                )
            )
        );
    }
    
    /**
     * Insert sample data for testing
     */
    public static function insert_sample_data() {
        global $wpdb;
        
        $sample_data = self::get_sample_data();
        $results = array(
            'success' => false,
            'samples_inserted' => 0,
            'errors' => array()
        );
        
        try {
            // Insert sample quick pages
            foreach ($sample_data['sample_quick_pages'] as $page) {
                $inserted = $wpdb->insert(
                    $wpdb->prefix . 'mlocation_custom_quick_pages',
                    array(
                        'page_name' => $page['page_name'],
                        'page_slug' => $page['page_slug'],
                        'page_title' => $page['page_title'],
                        'page_content' => $page['page_content'],
                        'location_type' => $page['location_type'],
                        'auto_generate' => $page['auto_generate'],
                        'is_active' => 1,
                        'author_id' => get_current_user_id(),
                        'created' => current_time('mysql')
                    )
                );
                
                if ($inserted) {
                    $results['samples_inserted']++;
                }
            }
            
            $results['success'] = $results['samples_inserted'] > 0;
            
        } catch (Exception $e) {
            $results['errors'][] = 'Sample data insertion failed: ' . $e->getMessage();
        }
        
        return $results;
    }
    
    /**
     * Clean setup for fresh installations
     * Creates all necessary tables from scratch
     */
    public static function clean_setup() {
        global $wpdb;
        
        $results = array(
            'success' => false,
            'counties_table_created' => false,
            'towns_table_created' => false,
            'custom_quick_pages_created' => false,
            'errors' => array(),
            'details' => array()
        );
        
        try {
            require_once ABSPATH . 'wp-admin/includes/upgrade.php';
            
            // Create Counties table with pages functionality
            $counties_result = self::create_counties_table();
            $results['counties_table_created'] = $counties_result['success'];
            if (!$counties_result['success']) {
                $results['errors'] = array_merge($results['errors'], $counties_result['errors']);
            } else {
                $results['details'][] = $counties_result['message'];
            }
            
            // Create Towns table with pages functionality
            $towns_result = self::create_towns_table();
            $results['towns_table_created'] = $towns_result['success'];
            if (!$towns_result['success']) {
                $results['errors'] = array_merge($results['errors'], $towns_result['errors']);
            } else {
                $results['details'][] = $towns_result['message'];
            }
            
            // Create Custom Quick Pages table
            $cqp_result = self::create_custom_quick_pages_table();
            $results['custom_quick_pages_created'] = $cqp_result['success'];
            if (!$cqp_result['success']) {
                $results['errors'] = array_merge($results['errors'], $cqp_result['errors']);
            } else {
                $results['details'][] = $cqp_result['message'];
            }
            
            // Check overall success
            $results['success'] = $results['counties_table_created'] && 
                                  $results['towns_table_created'] && 
                                  $results['custom_quick_pages_created'];
            
        } catch (Exception $e) {
            $results['errors'][] = 'Clean setup failed: ' . $e->getMessage();
        }
        
        return $results;
    }
    
    /**
     * Create Counties table from scratch with pages functionality
     */
    private static function create_counties_table() {
        global $wpdb;
        
        try {
            $table_name = $wpdb->prefix . 'mlocation_county';
            
            // Drop existing table if it exists (for clean setup)
            $wpdb->query("DROP TABLE IF EXISTS {$table_name}");
            
            $sql = "CREATE TABLE {$table_name} (
                id int(11) unsigned NOT NULL AUTO_INCREMENT,
                county_name varchar(255) DEFAULT NULL,
                county_name_option1 varchar(255) DEFAULT NULL,
                county_name_option2 varchar(255) DEFAULT NULL,
                country_id int(11) DEFAULT NULL,
                slug varchar(255) DEFAULT NULL,
                longitude varchar(100) DEFAULT NULL,
                latitude varchar(100) DEFAULT NULL,
                region varchar(255) DEFAULT NULL,
                type varchar(50) DEFAULT NULL,
                population int(11) DEFAULT NULL,
                page_id int(11) DEFAULT NULL,
                page_slug varchar(255) DEFAULT NULL,
                page_title varchar(500) DEFAULT NULL,
                page_content longtext DEFAULT NULL,
                page_meta_title varchar(255) DEFAULT NULL,
                page_meta_description text DEFAULT NULL,
                is_page_published tinyint(1) DEFAULT 0,
                page_created datetime DEFAULT NULL,
                page_template varchar(255) DEFAULT 'default',
                auto_generate_pages tinyint(1) DEFAULT 0,
                created datetime DEFAULT NULL,
                modified datetime DEFAULT NULL,
                PRIMARY KEY (id),
                KEY idx_slug (slug),
                KEY idx_country_id (country_id),
                KEY idx_region (region),
                KEY idx_page_published (is_page_published)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";
            
            dbDelta($sql);
            
            // Check if table was created successfully
            $table_exists = $wpdb->get_var("SHOW TABLES LIKE '{$table_name}'");
            if (!$table_exists) {
                throw new Exception('Counties table creation failed');
            }
            
            return array(
                'success' => true,
                'message' => 'Counties table created successfully with pages functionality'
            );
            
        } catch (Exception $e) {
            return array(
                'success' => false,
                'errors' => array('Counties table creation failed: ' . $e->getMessage())
            );
        }
    }
    
    /**
     * Create Towns table from scratch with pages functionality
     */
    private static function create_towns_table() {
        global $wpdb;
        
        try {
            $table_name = $wpdb->prefix . 'mlocation_town';
            
            // Drop existing table if it exists (for clean setup)
            $wpdb->query("DROP TABLE IF EXISTS {$table_name}");
            
            $sql = "CREATE TABLE {$table_name} (
                id int(11) unsigned NOT NULL AUTO_INCREMENT,
                town_name varchar(255) DEFAULT NULL,
                town_name_option1 varchar(255) DEFAULT NULL,
                town_name_option2 varchar(255) DEFAULT NULL,
                county_id int(11) DEFAULT NULL,
                slug varchar(255) DEFAULT NULL,
                longitude varchar(100) DEFAULT NULL,
                latitude varchar(100) DEFAULT NULL,
                type varchar(50) DEFAULT NULL,
                population int(11) DEFAULT NULL,
                page_id int(11) DEFAULT NULL,
                page_slug varchar(255) DEFAULT NULL,
                page_title varchar(500) DEFAULT NULL,
                page_content longtext DEFAULT NULL,
                page_meta_title varchar(255) DEFAULT NULL,
                page_meta_description text DEFAULT NULL,
                is_page_published tinyint(1) DEFAULT 0,
                page_created datetime DEFAULT NULL,
                page_template varchar(255) DEFAULT 'default',
                auto_generate_pages tinyint(1) DEFAULT 0,
                created datetime DEFAULT NULL,
                modified datetime DEFAULT NULL,
                PRIMARY KEY (id),
                KEY idx_slug (slug),
                KEY idx_county_id (county_id),
                KEY idx_page_published (is_page_published)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";
            
            dbDelta($sql);
            
            // Check if table was created successfully
            $table_exists = $wpdb->get_var("SHOW TABLES LIKE '{$table_name}'");
            if (!$table_exists) {
                throw new Exception('Towns table creation failed');
            }
            
            return array(
                'success' => true,
                'message' => 'Towns table created successfully with pages functionality'
            );
            
        } catch (Exception $e) {
            return array(
                'success' => false,
                'errors' => array('Towns table creation failed: ' . $e->getMessage())
            );
        }
    }
}