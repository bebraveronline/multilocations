<?php

require_once __DIR__ . '/url-generator-interface.php';

/**
 * Page-Based URL Generator
 * 
 * Handles URL generation for page-based location system
 */
class MultiLocations_PageUrlGenerator implements MultiLocations_UrlGeneratorInterface {
    
    private $base_url;
    private $location_base = ''; // No URL prefix for locations
    
    public function __construct() {
        $this->base_url = home_url();
    }
    
    /**
     * Generate a location-specific URL using flat structure
     */
    public function generate_location_url($location_slug, $page_path = '', $location_type = 'town') {
        // Create flat URL: town-service format
        if (!empty($page_path)) {
            $page_slug = trim($page_path, '/');
            $url = $this->base_url . '/' . $location_slug . '-' . $page_slug;
        } else {
            $url = $this->base_url . '/' . $location_slug;
        }
        
        return $url;
    }
    
    /**
     * Get the current location from URL path (flat structure)
     */
    public function get_current_location() {
        global $wpdb;
        
        $location_slug = $this->extract_location_slug_from_flat_url();
        if (empty($location_slug)) {
            return null;
        }
        
        // Check for country
        $country = $wpdb->get_row(
            $wpdb->prepare("SELECT *, 'country' as location_type FROM {$wpdb->prefix}mlocation_country WHERE slug = %s", $location_slug),
            ARRAY_A
        );
        if ($country) {
            return $country;
        }
        
        // Check for county
        $county = $wpdb->get_row(
            $wpdb->prepare("SELECT *, 'county' as location_type FROM {$wpdb->prefix}mlocation_county WHERE slug = %s", $location_slug),
            ARRAY_A
        );
        if ($county) {
            return $county;
        }
        
        // Check for town
        $town = $wpdb->get_row(
            $wpdb->prepare("SELECT *, 'town' as location_type FROM {$wpdb->prefix}mlocation_town WHERE slug = %s", $location_slug),
            ARRAY_A
        );
        if ($town) {
            return $town;
        }
        
        return null;
    }
    
    /**
     * Generate navigation links for page URLs
     */
    public function get_location_links($locations) {
        $html = '';
        
        foreach ($locations as $location) {
            $url = $this->base_url . '/' . $this->location_base . '/' . $location['slug'];
            $name = $this->get_location_name($location);
            $html .= '<li class="location_list"><a rel="nofollow" href="' . esc_url($url) . '">' . esc_html($name) . '</a></li>';
        }
        
        return $html;
    }
    
    /**
     * Check if current request is for a location (page-based)
     */
    public function is_location_request() {
        // With no location_base, we need to check if the first URL segment matches a location
        $location_slug = $this->extract_location_slug();
        return !empty($location_slug);
    }
    
    /**
     * Get the base domain
     */
    public function get_base_domain() {
        return parse_url($this->base_url, PHP_URL_HOST);
    }
    
    /**
     * Extract location slug from flat URL structure
     */
    private function extract_location_slug_from_flat_url() {
        global $post;
        
        // If we're on a page, extract location from the page slug
        if (is_page() && $post) {
            $page_slug = $post->post_name;
            
            // Extract location from flat URL format: location-service
            $slug_parts = explode('-', $page_slug);
            
            // Return the first part as the location slug
            return $slug_parts[0] ?? '';
        }
        
        return '';
    }
    
    /**
     * Extract location slug from URL path or query vars (legacy method)
     */
    private function extract_location_slug() {
        // First check query vars (for rewrite rules)
        $location_slug = get_query_var('location_slug');
        if (!empty($location_slug)) {
            return $location_slug;
        }
        
        // Fallback to URL parsing
        $request_uri = $_SERVER['REQUEST_URI'] ?? '';
        
        // Remove query string
        $path = strtok($request_uri, '?');
        
        // Remove leading slash
        $path = ltrim($path, '/');
        
        // Get the first segment as potential location slug
        $slug_parts = explode('/', $path);
        
        return $slug_parts[0] ?? '';
    }
    
    /**
     * Get location name from location data
     */
    private function get_location_name($location) {
        if (isset($location['country_name'])) {
            return $location['country_name'];
        } elseif (isset($location['county_name'])) {
            return $location['county_name'];
        } elseif (isset($location['town_name'])) {
            return $location['town_name'];
        }
        
        return 'Unknown Location';
    }
    
    /**
     * Set custom location base prefix
     */
    public function set_location_base($base) {
        $this->location_base = $base;
    }
    
    /**
     * Get current location base prefix
     */
    public function get_location_base() {
        return $this->location_base;
    }
}