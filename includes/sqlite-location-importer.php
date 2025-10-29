<?php
/**
 * SQLite Location Importer - Imports from the actual location.sqlite structure
 * 
 * The real SQLite file has structure:
 * - Single table: 'location' 
 * - 429 records with: id, town, region, term_id, lat, lon, county, zip
 * - Mixed data (countries, counties, towns in one table)
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

class MultiLocations_SQLiteLocationImporter {
    
    /**
     * Import locations from the actual SQLite structure
     */
    public static function import_locations() {
        global $wpdb;
        
        $results = array(
            'success' => false,
            'countries_imported' => 0,
            'counties_imported' => 0,
            'towns_imported' => 0,
            'total_processed' => 0,
            'errors' => array(),
            'details' => array()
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
            
            // Get all location data
            $locations_result = $sqlite->query("SELECT * FROM location ORDER BY id");
            
            $country_cache = array();
            $county_cache = array();
            
            while ($row = $locations_result->fetchArray(SQLITE3_ASSOC)) {
                $results['total_processed']++;
                
                // Process based on data type - infer from available fields
                if (!empty($row['county']) && !empty($row['town'])) {
                    // This is a town record
                    $town_data = self::process_town_record($row, $country_cache, $county_cache);
                    if ($town_data) {
                        $insert_result = $wpdb->insert($wpdb->prefix . 'mlocation_town', $town_data);
                        if ($insert_result) {
                            $results['towns_imported']++;
                        }
                    }
                } elseif (!empty($row['county']) && empty($row['town'])) {
                    // This is a county record
                    $county_data = self::process_county_record($row, $country_cache);
                    if ($county_data && !isset($county_cache[$row['county']])) {
                        $insert_result = $wpdb->insert($wpdb->prefix . 'mlocation_county', $county_data);
                        if ($insert_result) {
                            $county_cache[$row['county']] = $wpdb->insert_id;
                            $results['counties_imported']++;
                        }
                    }
                } elseif (!empty($row['region']) && empty($row['county']) && empty($row['town'])) {
                    // This is a country record
                    $country_data = self::process_country_record($row);
                    if ($country_data && !isset($country_cache[$row['region']])) {
                        $insert_result = $wpdb->insert($wpdb->prefix . 'mlocation_country', $country_data);
                        if ($insert_result) {
                            $country_cache[$row['region']] = $wpdb->insert_id;
                            $results['countries_imported']++;
                        }
                    }
                }
            }
            
            $sqlite->close();
            
            // Add details
            $results['details'][] = "Processed {$results['total_processed']} records from SQLite";
            $results['details'][] = "Created {$results['countries_imported']} countries";
            $results['details'][] = "Created {$results['counties_imported']} counties"; 
            $results['details'][] = "Created {$results['towns_imported']} towns";
            
            $results['success'] = true;
            
        } catch (Exception $e) {
            $results['errors'][] = 'SQLite import failed: ' . $e->getMessage();
        }
        
        return $results;
    }
    
    /**
     * Process a country record
     */
    private static function process_country_record($row) {
        if (empty($row['region'])) {
            return false;
        }
        
        return array(
            'country_name' => $row['region'],
            'slug' => sanitize_title($row['region']),
            'longitude' => $row['lon'] ?? null,
            'latitude' => $row['lat'] ?? null,
            'created' => current_time('mysql'),
            'modified' => current_time('mysql')
        );
    }
    
    /**
     * Process a county record
     */
    private static function process_county_record($row, &$country_cache) {
        if (empty($row['county'])) {
            return false;
        }
        
        // Get or create country ID
        $country_id = null;
        if (!empty($row['region'])) {
            if (!isset($country_cache[$row['region']])) {
                global $wpdb;
                // Try to find existing country
                $existing_country = $wpdb->get_var($wpdb->prepare(
                    "SELECT id FROM {$wpdb->prefix}mlocation_country WHERE country_name = %s",
                    $row['region']
                ));
                
                if (!$existing_country) {
                    // Create country
                    $country_data = self::process_country_record($row);
                    if ($country_data) {
                        $wpdb->insert($wpdb->prefix . 'mlocation_country', $country_data);
                        $country_cache[$row['region']] = $wpdb->insert_id;
                    }
                } else {
                    $country_cache[$row['region']] = $existing_country;
                }
            }
            $country_id = $country_cache[$row['region']] ?? null;
        }
        
        return array(
            'county_name' => $row['county'],
            'country_id' => $country_id,
            'slug' => sanitize_title($row['county']),
            'longitude' => $row['lon'] ?? null,
            'latitude' => $row['lat'] ?? null,
            'region' => $row['region'] ?? null,
            'created' => current_time('mysql'),
            'modified' => current_time('mysql')
        );
    }
    
    /**
     * Process a town record
     */
    private static function process_town_record($row, &$country_cache, &$county_cache) {
        if (empty($row['town'])) {
            return false;
        }
        
        // Get or create county ID
        $county_id = null;
        if (!empty($row['county'])) {
            if (!isset($county_cache[$row['county']])) {
                global $wpdb;
                // Try to find existing county
                $existing_county = $wpdb->get_var($wpdb->prepare(
                    "SELECT id FROM {$wpdb->prefix}mlocation_county WHERE county_name = %s",
                    $row['county']
                ));
                
                if (!$existing_county) {
                    // Create county
                    $county_data = self::process_county_record($row, $country_cache);
                    if ($county_data) {
                        $wpdb->insert($wpdb->prefix . 'mlocation_county', $county_data);
                        $county_cache[$row['county']] = $wpdb->insert_id;
                    }
                } else {
                    $county_cache[$row['county']] = $existing_county;
                }
            }
            $county_id = $county_cache[$row['county']] ?? null;
        }
        
        return array(
            'town_name' => $row['town'],
            'county_id' => $county_id,
            'slug' => sanitize_title($row['town']),
            'longitude' => $row['lon'] ?? null,
            'latitude' => $row['lat'] ?? null,
            'created' => current_time('mysql'),
            'modified' => current_time('mysql')
        );
    }
    
    /**
     * Get SQLite file analysis
     */
    public static function analyze_sqlite_file() {
        $analysis = array(
            'file_exists' => false,
            'total_records' => 0,
            'sample_records' => array(),
            'structure' => array(),
            'errors' => array()
        );
        
        try {
            $sqlite_file = plugin_dir_path(__DIR__) . 'locations/location.sqlite';
            
            if (!file_exists($sqlite_file)) {
                $analysis['errors'][] = 'SQLite file not found';
                return $analysis;
            }
            
            $analysis['file_exists'] = true;
            
            // Connect to SQLite
            $sqlite = new SQLite3($sqlite_file);
            
            // Get record count
            $count_result = $sqlite->querySingle("SELECT COUNT(*) FROM location");
            $analysis['total_records'] = $count_result;
            
            // Get sample records
            $sample_result = $sqlite->query("SELECT * FROM location LIMIT 5");
            while ($row = $sample_result->fetchArray(SQLITE3_ASSOC)) {
                $analysis['sample_records'][] = $row;
            }
            
            // Get table structure
            $structure_result = $sqlite->query("PRAGMA table_info(location)");
            while ($column = $structure_result->fetchArray(SQLITE3_ASSOC)) {
                $analysis['structure'][] = $column;
            }
            
            $sqlite->close();
            
        } catch (Exception $e) {
            $analysis['errors'][] = 'Analysis failed: ' . $e->getMessage();
        }
        
        return $analysis;
    }
    
    /**
     * Get preview of what would be imported
     */
    public static function preview_import() {
        $preview = array(
            'potential_countries' => 0,
            'potential_counties' => 0,
            'potential_towns' => 0,
            'sample_data' => array(),
            'errors' => array()
        );
        
        try {
            $sqlite_file = plugin_dir_path(__DIR__) . 'locations/location.sqlite';
            
            if (!file_exists($sqlite_file)) {
                $preview['errors'][] = 'SQLite file not found';
                return $preview;
            }
            
            $sqlite = new SQLite3($sqlite_file);
            
            // Count potential records by type
            $countries = $sqlite->querySingle("SELECT COUNT(DISTINCT region) FROM location WHERE region IS NOT NULL AND region != ''");
            $counties = $sqlite->querySingle("SELECT COUNT(DISTINCT county) FROM location WHERE county IS NOT NULL AND county != ''");
            $towns = $sqlite->querySingle("SELECT COUNT(DISTINCT town) FROM location WHERE town IS NOT NULL AND town != ''");
            
            $preview['potential_countries'] = $countries;
            $preview['potential_counties'] = $counties;
            $preview['potential_towns'] = $towns;
            
            // Get sample data
            $sample_result = $sqlite->query("SELECT * FROM location WHERE town IS NOT NULL LIMIT 3");
            while ($row = $sample_result->fetchArray(SQLITE3_ASSOC)) {
                $preview['sample_data'][] = array(
                    'town' => $row['town'],
                    'county' => $row['county'],
                    'region' => $row['region'],
                    'coordinates' => $row['lat'] . ', ' . $row['lon']
                );
            }
            
            $sqlite->close();
            
        } catch (Exception $e) {
            $preview['errors'][] = 'Preview failed: ' . $e->getMessage();
        }
        
        return $preview;
    }
}