<?php
/**
 * Version 3.2 Data Migrator - Handles migration from existing 3.2 data
 * 
 * This handles migration of actual user data from the previous 3.2 installation
 * rather than importing default SQLite data
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

class MultiLocations_V32DataMigrator {
    
    /**
     * Detect what data exists from previous 3.2 installation
     */
    public static function detect_v32_data() {
        global $wpdb;
        
        $detection = array(
            'has_existing_data' => false,
            'countries_found' => 0,
            'counties_found' => 0,
            'towns_found' => 0,
            'images_found' => 0,
            'sample_data' => array(),
            'table_structures' => array(),
            'migration_needed' => false,
            'errors' => array()
        );
        
        try {
            // Check for old 3.2 table names first
            $old_tables = array(
                'custom_page_county' => 'county',
                'custom_page_area' => 'town'
            );
            
            // Check for new table names
            $new_tables = array(
                'mlocation_country' => 'country_name',
                'mlocation_county' => 'county_name', 
                'mlocation_town' => 'town_name',
                'mlocation_images' => 'file_name'
            );
            
            // First check old 3.2 tables
            foreach ($old_tables as $table => $name_field) {
                $full_table_name = $wpdb->prefix . $table;
                $table_exists = $wpdb->get_var("SHOW TABLES LIKE '{$full_table_name}'");
                
                if ($table_exists) {
                    $count = $wpdb->get_var("SELECT COUNT(*) FROM {$full_table_name}");
                    $key = str_replace('custom_page_', '', $table) . 's_found';
                    if ($table === 'custom_page_area') {
                        $key = 'towns_found';
                    } elseif ($table === 'custom_page_county') {
                        $key = 'counties_found';
                    }
                    $detection[$key] = (int)$count;
                    
                    // Get sample data and structure
                    $samples = $wpdb->get_results("SELECT * FROM {$full_table_name} LIMIT 3", ARRAY_A);
                    $detection['sample_data'][$table] = $samples;
                    
                    // Get table structure
                    $columns = $wpdb->get_results("SHOW COLUMNS FROM {$full_table_name}");
                    $detection['table_structures'][$table] = $columns;
                    
                    // Debug: Check what's actually in the table
                    $actual_data = $wpdb->get_results("SELECT * FROM {$full_table_name}", ARRAY_A);
                    $detection['debug_data'][$table] = array(
                        'query_count' => $count,
                        'actual_rows' => count($actual_data),
                        'sample_row' => !empty($actual_data) ? $actual_data[0] : null,
                        'table_type' => 'old_3.2_format'
                    );
                    
                    if ($count > 0 || !empty($actual_data)) {
                        $detection['has_existing_data'] = true;
                    }
                }
            }
            
            // Then check new tables if no old data found
            $tables = $new_tables;
            
            foreach ($tables as $table => $name_field) {
                $full_table_name = $wpdb->prefix . $table;
                $table_exists = $wpdb->get_var("SHOW TABLES LIKE '{$full_table_name}'");
                
                if ($table_exists) {
                    $count = $wpdb->get_var("SELECT COUNT(*) FROM {$full_table_name}");
                    $key = str_replace('mlocation_', '', $table) . '_found';
                    $detection[$key] = (int)$count;
                    
                    // Always get sample data and structure, even if count is 0 (might help debug)
                    $samples = $wpdb->get_results("SELECT * FROM {$full_table_name} LIMIT 3", ARRAY_A);
                    $detection['sample_data'][$table] = $samples;
                    
                    // Get table structure
                    $columns = $wpdb->get_results("SHOW COLUMNS FROM {$full_table_name}");
                    $detection['table_structures'][$table] = $columns;
                    
                    // Debug: Let's also check what's actually in the table
                    $actual_data = $wpdb->get_results("SELECT * FROM {$full_table_name}", ARRAY_A);
                    $detection['debug_data'][$table] = array(
                        'query_count' => $count,
                        'actual_rows' => count($actual_data),
                        'sample_row' => !empty($actual_data) ? $actual_data[0] : null
                    );
                    
                    if ($count > 0 || !empty($actual_data)) {
                        $detection['has_existing_data'] = true;
                    }
                }
            }
            
            // Only consider it existing data if we actually have records, not just tables
            $total_records = $detection['countries_found'] + $detection['counties_found'] + $detection['towns_found'];
            $detection['has_existing_data'] = $total_records > 0;
            
            // Determine if migration is needed (data exists but might be incomplete)
            $detection['migration_needed'] = $detection['has_existing_data'];
            
        } catch (Exception $e) {
            $detection['errors'][] = 'Detection failed: ' . $e->getMessage();
        }
        
        return $detection;
    }
    
    /**
     * Analyze existing data quality and completeness
     */
    public static function analyze_data_quality() {
        global $wpdb;
        
        $analysis = array(
            'data_quality_score' => 0,
            'missing_relationships' => array(),
            'orphaned_records' => array(),
            'missing_coordinates' => array(),
            'recommendations' => array(),
            'needs_cleanup' => false
        );
        
        try {
            // Check for orphaned counties (counties without countries)
            $orphaned_counties = $wpdb->get_var("
                SELECT COUNT(*) 
                FROM {$wpdb->prefix}mlocation_county c 
                LEFT JOIN {$wpdb->prefix}mlocation_country co ON c.country_id = co.id 
                WHERE c.country_id IS NOT NULL AND co.id IS NULL
            ");
            
            if ($orphaned_counties > 0) {
                $analysis['orphaned_records']['counties'] = $orphaned_counties;
                $analysis['recommendations'][] = "Fix {$orphaned_counties} orphaned counties";
                $analysis['needs_cleanup'] = true;
            }
            
            // Check for orphaned towns (towns without counties)
            $orphaned_towns = $wpdb->get_var("
                SELECT COUNT(*) 
                FROM {$wpdb->prefix}mlocation_town t 
                LEFT JOIN {$wpdb->prefix}mlocation_county c ON t.county_id = c.id 
                WHERE t.county_id IS NOT NULL AND c.id IS NULL
            ");
            
            if ($orphaned_towns > 0) {
                $analysis['orphaned_records']['towns'] = $orphaned_towns;
                $analysis['recommendations'][] = "Fix {$orphaned_towns} orphaned towns";
                $analysis['needs_cleanup'] = true;
            }
            
            // Check for missing coordinates
            $missing_coords_countries = $wpdb->get_var("
                SELECT COUNT(*) FROM {$wpdb->prefix}mlocation_country 
                WHERE (latitude IS NULL OR latitude = '') AND (longitude IS NULL OR longitude = '')
            ");
            
            $missing_coords_counties = $wpdb->get_var("
                SELECT COUNT(*) FROM {$wpdb->prefix}mlocation_county 
                WHERE (latitude IS NULL OR latitude = '') AND (longitude IS NULL OR longitude = '')
            ");
            
            $missing_coords_towns = $wpdb->get_var("
                SELECT COUNT(*) FROM {$wpdb->prefix}mlocation_town 
                WHERE (latitude IS NULL OR latitude = '') AND (longitude IS NULL OR longitude = '')
            ");
            
            if ($missing_coords_countries > 0 || $missing_coords_counties > 0 || $missing_coords_towns > 0) {
                $analysis['missing_coordinates'] = array(
                    'countries' => $missing_coords_countries,
                    'counties' => $missing_coords_counties,
                    'towns' => $missing_coords_towns
                );
                $analysis['recommendations'][] = "Add coordinates to improve location accuracy";
            }
            
            // Calculate quality score
            $total_records = $wpdb->get_var("
                SELECT (
                    (SELECT COUNT(*) FROM {$wpdb->prefix}mlocation_country) +
                    (SELECT COUNT(*) FROM {$wpdb->prefix}mlocation_county) +
                    (SELECT COUNT(*) FROM {$wpdb->prefix}mlocation_town)
                ) as total
            ");
            
            if ($total_records > 0) {
                $issues = ($orphaned_counties + $orphaned_towns + $missing_coords_countries + $missing_coords_counties + $missing_coords_towns);
                $analysis['data_quality_score'] = max(0, 100 - (($issues / $total_records) * 100));
            }
            
        } catch (Exception $e) {
            $analysis['recommendations'][] = 'Data analysis failed: ' . $e->getMessage();
        }
        
        return $analysis;
    }
    
    /**
     * Get migration strategy based on current data
     */
    public static function get_migration_strategy() {
        $detection = self::detect_v32_data();
        $quality = self::analyze_data_quality();
        
        $strategy = array(
            'recommended_action' => 'unknown',
            'strategy_name' => '',
            'description' => '',
            'steps' => array(),
            'risks' => array(),
            'benefits' => array()
        );
        
        if (!$detection['has_existing_data']) {
            // No existing data - recommend SQLite import
            $strategy['recommended_action'] = 'sqlite_import';
            $strategy['strategy_name'] = 'Fresh Import from SQLite';
            $strategy['description'] = 'No existing location data found. Import default UK locations from SQLite.';
            $strategy['steps'] = array(
                'Create database tables',
                'Import countries, counties, and towns from SQLite',
                'Set up proper relationships',
                'Add performance indexes'
            );
            $strategy['benefits'] = array(
                'Complete UK location dataset',
                'Proper data relationships', 
                'Coordinates included'
            );
            $strategy['risks'] = array();
            
        } else {
            // Any existing data - preserve and enhance (no supplement option)
            $strategy['recommended_action'] = 'preserve_and_enhance';
            $strategy['strategy_name'] = 'Preserve Your Existing Data';
            $strategy['description'] = 'Your location data will be preserved and enhanced with new features. No unwanted locations imported.';
            $strategy['steps'] = array(
                'Backup existing data',
                'Add new table columns for enhanced features',
                'Restore data with new structure',
                'Clean up any orphaned records',
                'Add performance indexes'
            );
            $strategy['benefits'] = array(
                'Keep your custom locations',
                'No data loss',
                'Enhanced with new features',
                'No unwanted locations added'
            );
            $strategy['risks'] = array('Very low - data is preserved');
        }
        
        return $strategy;
    }
    
    /**
     * Execute the recommended migration strategy
     */
    public static function execute_migration($strategy_type) {
        $results = array(
            'success' => false,
            'strategy_executed' => $strategy_type,
            'actions_taken' => array(),
            'data_preserved' => 0,
            'data_imported' => 0,
            'errors' => array()
        );
        
        try {
            switch ($strategy_type) {
                case 'sqlite_import':
                    $results = self::execute_sqlite_import();
                    break;
                    
                case 'preserve_and_enhance':
                    $results = self::execute_preserve_and_enhance();
                    break;
                    
                default:
                    $results['errors'][] = 'Unknown strategy type: ' . $strategy_type;
            }
            
        } catch (Exception $e) {
            $results['errors'][] = 'Migration execution failed: ' . $e->getMessage();
        }
        
        return $results;
    }
    
    /**
     * Execute SQLite import strategy
     */
    private static function execute_sqlite_import() {
        // Use the existing SQLite importer
        require_once __DIR__ . '/sqlite-location-importer.php';
        $results = MultiLocations_SQLiteLocationImporter::import_locations();
        
        if ($results['success']) {
            $results['strategy_executed'] = 'sqlite_import';
            $results['actions_taken'] = array(
                'Created database tables',
                'Imported locations from SQLite',
                'Set up data relationships'
            );
        }
        
        return $results;
    }
    
    /**
     * Execute preserve and enhance strategy
     */
    private static function execute_preserve_and_enhance() {
        $detection = self::detect_v32_data();
        
        // Check if we have old 3.2 format data
        $has_old_format = isset($detection['debug_data']['custom_page_county']) || 
                         isset($detection['debug_data']['custom_page_area']);
        
        if ($has_old_format) {
            // Migrate from old table structure to new
            return self::migrate_from_old_structure();
        } else {
            // Use the safe installation method for new format data
            require_once __DIR__ . '/data-migration-fix.php';
            $results = MultiLocations_DataMigrationFix::safe_install();
            
            if ($results['success']) {
                $results['strategy_executed'] = 'preserve_and_enhance';
                $results['actions_taken'] = array(
                    'Backed up existing data',
                    'Enhanced table structure',
                    'Restored data with new features'
                );
            }
            
            return $results;
        }
    }
    
    /**
     * Migrate data from old 3.2 table structure to new structure
     */
    private static function migrate_from_old_structure() {
        global $wpdb;
        
        $results = array(
            'success' => false,
            'strategy_executed' => 'migrate_from_old_structure',
            'actions_taken' => array(),
            'data_preserved' => 0,
            'data_imported' => 0,
            'errors' => array()
        );
        
        try {
            // First, ensure new tables exist using WordPress dbDelta (simpler approach)
            $table_creation = self::create_basic_tables();
            if (!$table_creation['success']) {
                $results['errors'] = array_merge($results['errors'], $table_creation['errors']);
                return $results;
            }
            $results['actions_taken'][] = 'Created new table structure';
            
            // Check if old tables exist
            $old_counties_table = $wpdb->prefix . 'custom_page_county';
            $old_areas_table = $wpdb->prefix . 'custom_page_area';
            
            $counties_table_exists = $wpdb->get_var("SHOW TABLES LIKE '{$old_counties_table}'");
            $areas_table_exists = $wpdb->get_var("SHOW TABLES LIKE '{$old_areas_table}'");
            
            if (!$counties_table_exists && !$areas_table_exists) {
                $results['errors'][] = 'No old 3.2 tables found to migrate from';
                return $results;
            }
            
            // Get old data
            $old_counties = array();
            $old_areas = array();
            
            if ($counties_table_exists) {
                $old_counties = $wpdb->get_results("SELECT * FROM {$old_counties_table}", ARRAY_A);
            }
            
            if ($areas_table_exists) {
                $old_areas = $wpdb->get_results("SELECT * FROM {$old_areas_table}", ARRAY_A);
            }
            
            $results['actions_taken'][] = 'Retrieved old data: ' . count($old_counties) . ' counties, ' . count($old_areas) . ' towns';
            
            // Find or create Northern Ireland country
            $country_id = $wpdb->get_var($wpdb->prepare(
                "SELECT id FROM {$wpdb->prefix}mlocation_country WHERE country_name = %s",
                'Northern Ireland'
            ));
            
            if (!$country_id) {
                $insert_result = $wpdb->insert(
                    $wpdb->prefix . 'mlocation_country',
                    array(
                        'country_name' => 'Northern Ireland',
                        'country_slug' => 'northern-ireland',
                        'latitude' => '54.7877',
                        'longitude' => '-6.4923',
                        'created' => current_time('mysql')
                    )
                );
                
                if ($insert_result === false) {
                    $results['errors'][] = 'Failed to create Northern Ireland country: ' . $wpdb->last_error;
                    return $results;
                }
                
                $country_id = $wpdb->insert_id;
                $results['actions_taken'][] = 'Created Northern Ireland country entry';
            } else {
                $results['actions_taken'][] = 'Found existing Northern Ireland country (ID: ' . $country_id . ')';
            }
            
            // Migrate counties and build both name and ID maps
            $county_map = array(); // county_name => new_county_id
            $county_id_map = array(); // old_county_id => new_county_id  
            $counties_migrated = 0;
            
            foreach ($old_counties as $old_county) {
                if (empty($old_county['county'])) {
                    continue; // Skip empty county names
                }
                
                $existing = $wpdb->get_var($wpdb->prepare(
                    "SELECT id FROM {$wpdb->prefix}mlocation_county WHERE county_name = %s",
                    $old_county['county']
                ));
                
                if (!$existing) {
                    $insert_result = $wpdb->insert(
                        $wpdb->prefix . 'mlocation_county',
                        array(
                            'country_id' => $country_id,
                            'county_name' => $old_county['county'],
                            'county_slug' => !empty($old_county['countySlug']) ? $old_county['countySlug'] : sanitize_title($old_county['county']),
                            'created' => current_time('mysql')
                        )
                    );
                    
                    if ($insert_result === false) {
                        $results['errors'][] = 'Failed to migrate county "' . $old_county['county'] . '": ' . $wpdb->last_error;
                        continue;
                    }
                    
                    $new_county_id = $wpdb->insert_id;
                    $counties_migrated++;
                } else {
                    $new_county_id = $existing;
                }
                
                // Map both county name and old county ID to new county ID
                $county_map[$old_county['county']] = $new_county_id;
                if (isset($old_county['id'])) {
                    $county_id_map[$old_county['id']] = $new_county_id;
                }
            }
            
            $results['actions_taken'][] = 'Migrated ' . $counties_migrated . ' counties (found ' . count($county_map) . ' total)';
            $results['data_preserved'] += $counties_migrated;
            
            // Migrate towns/areas
            $towns_migrated = 0;
            $towns_skipped = 0;
            $debug_info = array();
            
            foreach ($old_areas as $old_area) {
                // Debug: Track what's happening with each town
                $debug_entry = array(
                    'town' => $old_area['town'] ?? 'NULL',
                    'county' => $old_area['county'] ?? 'NULL',
                    'reason_skipped' => ''
                );
                
                if (empty($old_area['town']) || empty($old_area['county'])) {
                    $debug_entry['reason_skipped'] = 'Empty town or county name';
                    $towns_skipped++;
                    $debug_info[] = $debug_entry;
                    continue;
                }
                
                // Check if county exists in our map (try both numeric ID and name)
                $county_id = null;
                
                // First try numeric county ID (this is what the debug showed)
                if (is_numeric($old_area['county']) && isset($county_id_map[$old_area['county']])) {
                    $county_id = $county_id_map[$old_area['county']];
                } 
                // Then try county name (for backwards compatibility)
                elseif (isset($county_map[$old_area['county']])) {
                    $county_id = $county_map[$old_area['county']];
                } 
                // Try case-insensitive name match
                else {
                    foreach ($county_map as $county_name => $id) {
                        if (strcasecmp($county_name, $old_area['county']) === 0) {
                            $county_id = $id;
                            break;
                        }
                    }
                }
                
                if (!$county_id) {
                    $available_ids = implode(', ', array_keys($county_id_map));
                    $available_names = implode(', ', array_keys($county_map));
                    $debug_entry['reason_skipped'] = 'County "' . $old_area['county'] . '" not found. Available IDs: [' . $available_ids . '], Available names: [' . $available_names . ']';
                    $towns_skipped++;
                    $debug_info[] = $debug_entry;
                    continue;
                }
                
                $existing = $wpdb->get_var($wpdb->prepare(
                    "SELECT id FROM {$wpdb->prefix}mlocation_town WHERE town_name = %s AND county_id = %d",
                    $old_area['town'],
                    $county_id
                ));
                
                if (!$existing) {
                    $insert_result = $wpdb->insert(
                        $wpdb->prefix . 'mlocation_town',
                        array(
                            'county_id' => $county_id,
                            'town_name' => $old_area['town'],
                            'town_slug' => sanitize_title($old_area['town']),
                            'post_code' => !empty($old_area['postCode']) ? $old_area['postCode'] : null,
                            'created' => current_time('mysql')
                        )
                    );
                    
                    if ($insert_result === false) {
                        $debug_entry['reason_skipped'] = 'Database insert failed: ' . $wpdb->last_error;
                        $results['errors'][] = 'Failed to migrate town "' . $old_area['town'] . '": ' . $wpdb->last_error;
                        $towns_skipped++;
                        $debug_info[] = $debug_entry;
                        continue;
                    }
                    
                    $debug_entry['reason_skipped'] = 'Successfully migrated';
                    $towns_migrated++;
                } else {
                    $debug_entry['reason_skipped'] = 'Town already exists';
                    $towns_skipped++;
                }
                
                $debug_info[] = $debug_entry;
            }
            
            $results['actions_taken'][] = 'Migrated ' . $towns_migrated . ' towns (' . $towns_skipped . ' skipped)';
            
            // Add debug information for troubleshooting
            if ($towns_migrated === 0 && count($debug_info) > 0) {
                $sample_debug = array_slice($debug_info, 0, 3); // First 3 entries for debugging
                $results['actions_taken'][] = 'Debug - Sample towns processing: ' . json_encode($sample_debug);
                $results['actions_taken'][] = 'Available county IDs: ' . implode(', ', array_keys($county_id_map));
                $results['actions_taken'][] = 'Available county names: ' . implode(', ', array_keys($county_map));
            }
            
            $results['data_preserved'] += $towns_migrated;
            
            // Keep old tables for safety (don't delete them)
            $results['actions_taken'][] = 'Kept original tables for safety';
            
            $results['success'] = true;
            
        } catch (Exception $e) {
            $results['errors'][] = 'Migration from old structure failed: ' . $e->getMessage();
        }
        
        return $results;
    }
    
    /**
     * Execute clean and supplement strategy
     */
    private static function execute_clean_and_supplement() {
        global $wpdb;
        
        $results = array(
            'success' => false,
            'strategy_executed' => 'clean_and_supplement',
            'actions_taken' => array(),
            'data_preserved' => 0,
            'data_imported' => 0,
            'cleaned_records' => 0,
            'errors' => array()
        );
        
        try {
            // First preserve existing data
            require_once __DIR__ . '/data-migration-fix.php';
            $preserve_results = MultiLocations_DataMigrationFix::safe_install();
            
            if (!$preserve_results['success']) {
                $results['errors'] = array_merge($results['errors'], $preserve_results['errors']);
                return $results;
            }
            
            $results['data_preserved'] = $preserve_results['data_preserved'];
            $results['actions_taken'][] = 'Preserved existing data';
            
            // Clean up orphaned records
            $cleanup_results = self::cleanup_orphaned_records();
            $results['cleaned_records'] = $cleanup_results['cleaned'];
            $results['actions_taken'][] = "Cleaned {$cleanup_results['cleaned']} orphaned records";
            
            // Supplement with SQLite data for missing locations
            $supplement_results = self::supplement_missing_locations();
            $results['data_imported'] = $supplement_results['imported'];
            $results['actions_taken'][] = "Added {$supplement_results['imported']} missing locations";
            
            $results['success'] = true;
            
        } catch (Exception $e) {
            $results['errors'][] = 'Clean and supplement failed: ' . $e->getMessage();
        }
        
        return $results;
    }
    
    /**
     * Clean up orphaned records
     */
    private static function cleanup_orphaned_records() {
        global $wpdb;
        
        $cleaned = 0;
        
        // Remove orphaned counties
        $orphaned_counties = $wpdb->query("
            DELETE c FROM {$wpdb->prefix}mlocation_county c 
            LEFT JOIN {$wpdb->prefix}mlocation_country co ON c.country_id = co.id 
            WHERE c.country_id IS NOT NULL AND co.id IS NULL
        ");
        $cleaned += $orphaned_counties;
        
        // Remove orphaned towns
        $orphaned_towns = $wpdb->query("
            DELETE t FROM {$wpdb->prefix}mlocation_town t 
            LEFT JOIN {$wpdb->prefix}mlocation_county c ON t.county_id = c.id 
            WHERE t.county_id IS NOT NULL AND c.id IS NULL
        ");
        $cleaned += $orphaned_towns;
        
        return array('cleaned' => $cleaned);
    }
    
    /**
     * Supplement missing locations from SQLite
     */
    private static function supplement_missing_locations() {
        // This would selectively import only missing locations from SQLite
        // without duplicating existing ones
        
        return array('imported' => 0); // Placeholder
    }
    
    /**
     * Create basic tables using WordPress dbDelta - simplified approach
     */
    private static function create_basic_tables() {
        global $wpdb;
        
        $results = array(
            'success' => true,
            'errors' => array(),
            'tables_created' => array()
        );
        
        try {
            require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
            
            // Countries table
            $countries_table = $wpdb->prefix . 'mlocation_country';
            $countries_sql = "CREATE TABLE {$countries_table} (
                id int(11) unsigned NOT NULL AUTO_INCREMENT,
                country_name varchar(255) DEFAULT NULL,
                country_slug varchar(255) DEFAULT NULL,
                latitude varchar(100) DEFAULT NULL,
                longitude varchar(100) DEFAULT NULL,
                created datetime DEFAULT NULL,
                modified datetime DEFAULT NULL,
                PRIMARY KEY (id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";
            
            dbDelta($countries_sql);
            $results['tables_created'][] = 'countries';
            
            // Counties table
            $counties_table = $wpdb->prefix . 'mlocation_county';
            $counties_sql = "CREATE TABLE {$counties_table} (
                id int(11) unsigned NOT NULL AUTO_INCREMENT,
                country_id int(11) unsigned DEFAULT NULL,
                county_name varchar(255) DEFAULT NULL,
                county_slug varchar(255) DEFAULT NULL,
                latitude varchar(100) DEFAULT NULL,
                longitude varchar(100) DEFAULT NULL,
                created datetime DEFAULT NULL,
                modified datetime DEFAULT NULL,
                PRIMARY KEY (id),
                KEY country_id (country_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";
            
            dbDelta($counties_sql);
            $results['tables_created'][] = 'counties';
            
            // Towns table
            $towns_table = $wpdb->prefix . 'mlocation_town';
            $towns_sql = "CREATE TABLE {$towns_table} (
                id int(11) unsigned NOT NULL AUTO_INCREMENT,
                county_id int(11) unsigned DEFAULT NULL,
                town_name varchar(255) DEFAULT NULL,
                town_slug varchar(255) DEFAULT NULL,
                post_code varchar(50) DEFAULT NULL,
                latitude varchar(100) DEFAULT NULL,
                longitude varchar(100) DEFAULT NULL,
                created datetime DEFAULT NULL,
                modified datetime DEFAULT NULL,
                PRIMARY KEY (id),
                KEY county_id (county_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";
            
            dbDelta($towns_sql);
            $results['tables_created'][] = 'towns';
            
        } catch (Exception $e) {
            $results['success'] = false;
            $results['errors'][] = 'Table creation failed: ' . $e->getMessage();
        }
        
        return $results;
    }
    
    /**
     * Clean up old 3.2 tables after successful migration
     */
    public static function cleanup_old_tables() {
        global $wpdb;
        
        $results = array(
            'success' => false,
            'tables_removed' => 0,
            'actions_taken' => array(),
            'errors' => array()
        );
        
        try {
            $old_tables = array(
                'custom_page_county',
                'custom_page_area'
            );
            
            foreach ($old_tables as $table) {
                $full_table_name = $wpdb->prefix . $table;
                $table_exists = $wpdb->get_var("SHOW TABLES LIKE '{$full_table_name}'");
                
                if ($table_exists) {
                    // Get record count before deletion
                    $record_count = $wpdb->get_var("SELECT COUNT(*) FROM {$full_table_name}");
                    
                    // Drop the table
                    $drop_result = $wpdb->query("DROP TABLE {$full_table_name}");
                    
                    if ($drop_result !== false) {
                        $results['tables_removed']++;
                        $results['actions_taken'][] = "Removed table '{$table}' ({$record_count} records)";
                    } else {
                        $results['errors'][] = "Failed to remove table '{$table}': " . $wpdb->last_error;
                    }
                } else {
                    $results['actions_taken'][] = "Table '{$table}' not found (already removed)";
                }
            }
            
            $results['success'] = empty($results['errors']);
            
            if ($results['success']) {
                $results['actions_taken'][] = 'Old 3.2 table cleanup completed successfully';
            }
            
        } catch (Exception $e) {
            $results['errors'][] = 'Cleanup failed: ' . $e->getMessage();
        }
        
        return $results;
    }
}