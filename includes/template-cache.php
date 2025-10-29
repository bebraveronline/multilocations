<?php
// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

require_once plugin_dir_path(__FILE__) . 'file-cache.php';

class MultiLocations_TemplateCache {
    
    private $template_cache;
    private $location_cache;
    
    public function __construct($options = array()) {
        // Template cache - stores location-agnostic templates
        $template_options = array_merge($options, array('cache_dir_suffix' => '_templates'));
        $this->template_cache = new MultiLocations_FileCache($template_options);
        
        // Location cache - stores location data (much smaller)
        $location_options = array_merge($options, array('cache_dir_suffix' => '_locations'));
        $this->location_cache = new MultiLocations_FileCache($location_options);
    }
    
    /**
     * Get processed content using template-based caching
     */
    public function get_processed_content($original_content, $current_location) {
        // Step 1: Generate template-agnostic cache key
        $template_key = $this->generate_template_key($original_content);
        
        // Step 2: Try to get template from cache
        $template = $this->template_cache->get($template_key);
        
        if ($template === false) {
            // Template not cached - create and cache it
            $template = $this->extract_template_structure($original_content);
            $this->template_cache->set($template_key, $template);
        }
        
        // Step 3: Apply current location data to template
        return $this->apply_location_to_template($template, $current_location);
    }
    
    /**
     * Generate cache key based on content structure, not location
     */
    private function generate_template_key($content) {
        // Extract the template pattern by normalizing location-specific content
        $normalized = $this->normalize_content_for_template($content);
        
        // Create key based on URL path (not subdomain) and content structure
        $url_path = $_SERVER['REQUEST_URI'] ?? '/';
        $url_path = parse_url($url_path, PHP_URL_PATH) ?: '/';
        
        $key_data = array(
            'path' => $url_path,
            'content_structure' => md5($normalized),
            'placeholders' => $this->extract_placeholder_patterns($content)
        );
        
        return md5(serialize($key_data));
    }
    
    /**
     * Extract template structure from content
     */
    private function extract_template_structure($content) {
        $template = array(
            'base_content' => $content,
            'placeholders' => $this->extract_all_placeholders($content),
            'spin_patterns' => $this->extract_spin_patterns($content),
            'created' => time()
        );
        
        return $template;
    }
    
    /**
     * Normalize content to create location-agnostic pattern
     */
    private function normalize_content_for_template($content) {
        // Replace all location-specific placeholders with standardized tokens
        $patterns = array(
            '/\[NAME\]/i' => '__LOCATION_NAME__',
            '/\{NAME\}/i' => '__LOCATION_NAME__',
            '/\[NAME1\]/i' => '__LOCATION_NAME1__',
            '/\{NAME1\}/i' => '__LOCATION_NAME1__',
            '/\[NAME2\]/i' => '__LOCATION_NAME2__',
            '/\{NAME2\}/i' => '__LOCATION_NAME2__',
            '/\[ALL-LOCATION\]/i' => '__ALL_LOCATION__',
            '/\{ALL-LOCATION\}/i' => '__ALL_LOCATION__'
        );
        
        $normalized = $content;
        foreach ($patterns as $pattern => $replacement) {
            $normalized = preg_replace($pattern, $replacement, $normalized);
        }
        
        return $normalized;
    }
    
    /**
     * Extract spin patterns like {option1|option2|option3}
     */
    private function extract_spin_patterns($content) {
        $patterns = array();
        
        // Find all spin syntax patterns
        preg_match_all('/\{([^{}]*\|[^{}]*)\}/i', $content, $matches);
        
        foreach ($matches[0] as $i => $full_match) {
            $patterns[] = array(
                'pattern' => $full_match,
                'options' => explode('|', $matches[1][$i]),
                'hash' => md5($full_match)
            );
        }
        
        return $patterns;
    }
    
    /**
     * Extract all placeholder patterns
     */
    private function extract_all_placeholders($content) {
        $placeholders = array();
        
        // Standard location placeholders
        $location_patterns = array(
            'NAME' => array('[NAME]', '{NAME}'),
            'NAME1' => array('[NAME1]', '{NAME1}'),
            'NAME2' => array('[NAME2]', '{NAME2}'),
            'ALL_LOCATION' => array('[ALL-LOCATION]', '{ALL-LOCATION}')
        );
        
        foreach ($location_patterns as $type => $patterns) {
            foreach ($patterns as $pattern) {
                if (strpos($content, $pattern) !== false) {
                    $placeholders[$type][] = $pattern;
                }
            }
        }
        
        return $placeholders;
    }
    
    /**
     * Extract placeholder patterns for key generation
     */
    private function extract_placeholder_patterns($content) {
        $pattern_count = array();
        
        // Count occurrences of different placeholder types
        $pattern_count['name'] = substr_count(strtoupper($content), '[NAME]') + substr_count(strtoupper($content), '{NAME}');
        $pattern_count['name1'] = substr_count(strtoupper($content), '[NAME1]') + substr_count(strtoupper($content), '{NAME1}');
        $pattern_count['name2'] = substr_count(strtoupper($content), '[NAME2]') + substr_count(strtoupper($content), '{NAME2}');
        $pattern_count['all_location'] = substr_count(strtoupper($content), '[ALL-LOCATION]') + substr_count(strtoupper($content), '{ALL-LOCATION}');
        $pattern_count['spin_syntax'] = preg_match_all('/\{[^{}]*\|[^{}]*\}/i', $content);
        
        return $pattern_count;
    }
    
    /**
     * Apply location data to cached template
     */
    private function apply_location_to_template($template, $location_data) {
        $content = $template['base_content'];
        
        // Apply location replacements
        if (isset($location_data['county_name'])) {
            $content = str_replace(array('[NAME]', '{NAME}'), $location_data['county_name'] ?? '', $content);
            $content = str_replace(array('[NAME1]', '{NAME1}'), $location_data['county_name_option1'] ?? '', $content);
            $content = str_replace(array('[NAME2]', '{NAME2}'), $location_data['county_name_option2'] ?? '', $content);
        } elseif (isset($location_data['country_name'])) {
            $content = str_replace(array('[NAME]', '{NAME}'), $location_data['country_name'] ?? '', $content);
            $content = str_replace(array('[NAME1]', '{NAME1}'), $location_data['country_name_option1'] ?? '', $content);
            $content = str_replace(array('[NAME2]', '{NAME2}'), $location_data['country_name_option2'] ?? '', $content);
        } elseif (isset($location_data['town_name'])) {
            $content = str_replace(array('[NAME]', '{NAME}'), $location_data['town_name'] ?? '', $content);
            $content = str_replace(array('[NAME1]', '{NAME1}'), $location_data['town_name_option1'] ?? '', $content);
            $content = str_replace(array('[NAME2]', '{NAME2}'), $location_data['town_name_option2'] ?? '', $content);
        } else {
            // No location data - remove placeholders
            $content = str_replace(array('[NAME]', '{NAME}', '[NAME1]', '{NAME1}', '[NAME2]', '{NAME2}'), '', $content);
        }
        
        // Apply location listings
        $content = str_replace(array('[ALL-LOCATION]', '{ALL-LOCATION}'), $location_data['all_location'] ?? '', $content);
        
        return $content;
    }
    
    /**
     * Get current location data using URL generator factory
     */
    public function get_current_location_data() {
        // Use URL generator factory to detect current location
        if (!class_exists('MultiLocations_UrlGeneratorFactory')) {
            require_once plugin_dir_path(__FILE__) . 'url-generator-factory.php';
        }
        
        $url_generator = MultiLocations_UrlGeneratorFactory::create();
        $current_location = $url_generator->get_current_location();
        
        if (!$current_location) {
            return array();
        }
        
        // Create cache key based on location slug
        $cache_key = 'location_' . ($current_location['slug'] ?? '');
        $cached_location = $this->location_cache->get($cache_key);
        
        if ($cached_location !== false) {
            return $cached_location;
        }
        
        // Convert location data to expected format based on detected location type
        $location_type = $current_location['location_type'] ?? '';
        $location_slug = $current_location['slug'] ?? '';
        
        $location_data = array();
        
        switch ($location_type) {
            case 'county':
                $location_data = array(
                    'type' => 'county',
                    'slug' => $location_slug,
                    'county_name' => $current_location['county_name'] ?? '',
                    'county_name_option1' => $current_location['county_name_option1'] ?? '',
                    'county_name_option2' => $current_location['county_name_option2'] ?? '',
                    'all_location' => $this->get_county_locations($location_slug)
                );
                break;
                
            case 'country':
                $location_data = array(
                    'type' => 'country',
                    'slug' => $location_slug,
                    'country_name' => $current_location['country_name'] ?? '',
                    'country_name_option1' => $current_location['country_name_option1'] ?? '',
                    'country_name_option2' => $current_location['country_name_option2'] ?? '',
                    'all_location' => $this->get_country_locations($location_slug)
                );
                break;
                
            case 'town':
                $location_data = array(
                    'type' => 'town',
                    'slug' => $location_slug,
                    'town_name' => $current_location['town_name'] ?? '',
                    'town_name_option1' => $current_location['town_name_option1'] ?? '',
                    'town_name_option2' => $current_location['town_name_option2'] ?? '',
                    'all_location' => $this->get_town_locations($location_slug)
                );
                break;
        }
        
        // Cache location data for 1 hour
        if (!empty($location_data)) {
            $this->location_cache->set($cache_key, $location_data, 3600);
        }
        
        return $location_data;
    }
    
    /**
     * Get county location listings
     */
    private function get_county_locations($county_slug) {
        // Use existing getByCounty function
        if (function_exists('getByCounty')) {
            return getByCounty($county_slug);
        }
        return '';
    }
    
    /**
     * Get country location listings  
     */
    private function get_country_locations($country_slug) {
        // Use existing getByCountry function
        if (function_exists('getByCountry')) {
            return getByCountry($country_slug);
        }
        return '';
    }
    
    /**
     * Get town location listings
     */
    private function get_town_locations($town_slug) {
        // Use existing getByTown function
        if (function_exists('getByTown')) {
            return getByTown($town_slug);
        }
        return '';
    }
    
    /**
     * Clear template cache
     */
    public function clear_template_cache() {
        return $this->template_cache->flush();
    }
    
    /**
     * Clear location cache
     */
    public function clear_location_cache() {
        return $this->location_cache->flush();
    }
    
    /**
     * Clear all caches
     */
    public function clear_all_caches() {
        $template_result = $this->clear_template_cache();
        $location_result = $this->clear_location_cache();
        return $template_result && $location_result;
    }
    
    /**
     * Get cache statistics
     */
    public function get_cache_stats() {
        $template_stats = $this->template_cache->get_stats();
        $location_stats = $this->location_cache->get_stats();
        
        return array(
            'templates' => array(
                'file_count' => $template_stats['file_count'],
                'size_mb' => $template_stats['size_mb']
            ),
            'locations' => array(
                'file_count' => $location_stats['file_count'], 
                'size_mb' => $location_stats['size_mb']
            ),
            'total_files' => $template_stats['file_count'] + $location_stats['file_count'],
            'total_size_mb' => round($template_stats['size_mb'] + $location_stats['size_mb'], 2)
        );
    }
}