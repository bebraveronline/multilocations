<?php
// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

require_once plugin_dir_path(__FILE__) . 'content-spinner.php';
require_once plugin_dir_path(__FILE__) . 'template-cache.php';

class MultiLocations_IntelligentSpinner {
    
    private $content_spinner;
    private $template_cache;
    private $cache_enabled;
    
    public function __construct($options = array()) {
        $this->content_spinner = new MultiLocations_ContentSpinner();
        
        $cache_options = array(
            'expiry' => isset($options['cache']) ? (int)$options['cache'] * 3600 : 3600,
            'disabled' => isset($options['disableCache']) ? ($options['disableCache'] === "true") : false
        );
        
        $this->template_cache = new MultiLocations_TemplateCache($cache_options);
        $this->cache_enabled = !$cache_options['disabled'];
    }
    
    /**
     * Intelligently spin content using template-based caching
     */
    public function spin($text) {
        $text = trim(strval($text));
        
        if (empty($text)) {
            return $text;
        }
        
        if (!$this->should_cache_request()) {
            return $this->content_spinner->spin($text);
        }
        
        if (!$this->cache_enabled) {
            return $this->process_content_with_location($text);
        }
        
        // Use template-based caching for maximum efficiency
        $current_location = $this->template_cache->get_current_location_data();
        $processed_content = $this->template_cache->get_processed_content($text, $current_location);
        
        // Apply spinning to the final content
        return $this->content_spinner->spin($processed_content);
    }
    
    /**
     * Process content with location data (no cache)
     */
    private function process_content_with_location($text) {
        $current_location = $this->template_cache->get_current_location_data();
        
        // Apply location replacements
        if (isset($current_location['county_name'])) {
            $text = str_replace(array('[NAME]', '{NAME}'), $current_location['county_name'] ?? '', $text);
            $text = str_replace(array('[NAME1]', '{NAME1}'), $current_location['county_name_option1'] ?? '', $text);
            $text = str_replace(array('[NAME2]', '{NAME2}'), $current_location['county_name_option2'] ?? '', $text);
        } elseif (isset($current_location['country_name'])) {
            $text = str_replace(array('[NAME]', '{NAME}'), $current_location['country_name'] ?? '', $text);
            $text = str_replace(array('[NAME1]', '{NAME1}'), $current_location['country_name_option1'] ?? '', $text);
            $text = str_replace(array('[NAME2]', '{NAME2}'), $current_location['country_name_option2'] ?? '', $text);
        } elseif (isset($current_location['town_name'])) {
            $text = str_replace(array('[NAME]', '{NAME}'), $current_location['town_name'] ?? '', $text);
            $text = str_replace(array('[NAME1]', '{NAME1}'), $current_location['town_name_option1'] ?? '', $text);
            $text = str_replace(array('[NAME2]', '{NAME2}'), $current_location['town_name_option2'] ?? '', $text);
        } else {
            // No location data - remove placeholders
            $text = str_replace(array('[NAME]', '{NAME}', '[NAME1]', '{NAME1}', '[NAME2]', '{NAME2}'), '', $text);
        }
        
        // Apply location listings
        $text = str_replace(array('[ALL-LOCATION]', '{ALL-LOCATION}'), $current_location['all_location'] ?? '', $text);
        
        // Apply spinning
        return $this->content_spinner->spin($text);
    }
    
    /**
     * Check if request should be cached
     */
    private function should_cache_request() {
        if (!isset($_SERVER['REQUEST_URI'])) {
            return false;
        }
        
        $exclude_patterns = array(
            '/wp-admin/',
            '/wp-content/',
            '/wp-json/',
            '/elementor-preview/'
        );
        
        $request_uri = $_SERVER['REQUEST_URI'];
        
        foreach ($exclude_patterns as $pattern) {
            if (strpos($request_uri, $pattern) !== false) {
                return false;
            }
        }
        
        return true;
    }
    
    /**
     * Get comprehensive cache information
     */
    public function get_cache_info() {
        $template_stats = $this->template_cache->get_cache_stats();
        
        return array(
            'cache_type' => 'Template-Based',
            'template_files' => $template_stats['templates']['file_count'],
            'location_files' => $template_stats['locations']['file_count'], 
            'total_files' => $template_stats['total_files'],
            'total_size_mb' => $template_stats['total_size_mb'],
            'efficiency_ratio' => $this->calculate_efficiency_ratio($template_stats),
            'cache_enabled' => $this->cache_enabled
        );
    }
    
    /**
     * Calculate cache efficiency ratio
     */
    private function calculate_efficiency_ratio($stats) {
        global $wpdb;
        
        // Get total location count
        $location_count = 0;
        $location_count += $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}mlocation_country");
        $location_count += $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}mlocation_county");
        $location_count += $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}mlocation_town");
        
        if ($location_count == 0) {
            return 'N/A';
        }
        
        // Old system: 1 cache file per location per page
        // New system: 1 template file + small location files
        $old_system_files = $location_count * ($stats['templates']['file_count'] ?: 1);
        $new_system_files = $stats['total_files'];
        
        if ($old_system_files == 0) {
            return 'N/A';
        }
        
        $efficiency = (($old_system_files - $new_system_files) / $old_system_files) * 100;
        return round($efficiency, 1) . '% reduction';
    }
    
    /**
     * Clear all template caches
     */
    public function flush_cache() {
        return $this->template_cache->clear_all_caches();
    }
    
    /**
     * Clear only template cache (keep location cache)
     */
    public function flush_template_cache() {
        return $this->template_cache->clear_template_cache();
    }
    
    /**
     * Clear only location cache (keep template cache)
     */
    public function flush_location_cache() {
        return $this->template_cache->clear_location_cache();
    }
    
    /**
     * Manual cache cleanup
     */
    public function cleanup_cache() {
        // Template cache handles its own cleanup via file-cache system
        return true;
    }
    
    /**
     * Check if content has spin syntax
     */
    public function has_spin_syntax($text) {
        return $this->content_spinner->has_spin_syntax($text);
    }
    
    /**
     * Count possible variations
     */
    public function count_variations($text) {
        return $this->content_spinner->count_variations($text);
    }
    
    /**
     * Get template analysis for debugging
     */
    public function analyze_template($text) {
        if (!$this->cache_enabled) {
            return array('error' => 'Cache disabled - template analysis not available');
        }
        
        $current_location = $this->template_cache->get_current_location_data();
        
        return array(
            'original_length' => strlen($text),
            'has_location_placeholders' => $this->has_location_placeholders($text),
            'has_spin_syntax' => $this->content_spinner->has_spin_syntax($text),
            'spin_variations' => $this->content_spinner->count_variations($text),
            'current_location' => $current_location['type'] ?? 'none',
            'location_name' => $current_location[$current_location['type'] . '_name'] ?? 'N/A'
        );
    }
    
    /**
     * Check if text has location placeholders
     */
    private function has_location_placeholders($text) {
        $placeholders = array('[NAME]', '{NAME}', '[NAME1]', '{NAME1}', '[NAME2]', '{NAME2}', '[ALL-LOCATION]', '{ALL-LOCATION}');
        
        foreach ($placeholders as $placeholder) {
            if (strpos($text, $placeholder) !== false) {
                return true;
            }
        }
        
        return false;
    }
}