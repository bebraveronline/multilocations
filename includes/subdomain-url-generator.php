<?php

require_once __DIR__ . '/url-generator-interface.php';
require_once __DIR__ . '/utilities.php';

/**
 * Subdomain URL Generator
 * 
 * Handles URL generation for subdomain-based location system
 */
class MultiLocations_SubdomainUrlGenerator implements MultiLocations_UrlGeneratorInterface {
    
    private $base_domain;
    
    public function __construct() {
        $this->base_domain = $this->get_base_domain();
    }
    
    /**
     * Generate a location-specific URL using subdomains
     */
    public function generate_location_url($location_slug, $page_path = '', $location_type = 'town') {
        $protocol = $this->get_protocol();
        $url = $protocol . $location_slug . '.' . $this->base_domain;
        
        if (!empty($page_path)) {
            $url .= '/' . ltrim($page_path, '/');
        }
        
        return $url;
    }
    
    /**
     * Get the current location from subdomain
     */
    public function get_current_location() {
        global $wpdb;
        
        $subdomain = $this->extract_subdomain();
        if (empty($subdomain)) {
            return null;
        }
        
        // Check for country
        $country = $wpdb->get_row(
            $wpdb->prepare("SELECT *, 'country' as location_type FROM {$wpdb->prefix}mlocation_country WHERE slug = %s", $subdomain),
            ARRAY_A
        );
        if ($country) {
            return $country;
        }
        
        // Check for county
        $county = $wpdb->get_row(
            $wpdb->prepare("SELECT *, 'county' as location_type FROM {$wpdb->prefix}mlocation_county WHERE slug = %s", $subdomain),
            ARRAY_A
        );
        if ($county) {
            return $county;
        }
        
        // Check for town
        $town = $wpdb->get_row(
            $wpdb->prepare("SELECT *, 'town' as location_type FROM {$wpdb->prefix}mlocation_town WHERE slug = %s", $subdomain),
            ARRAY_A
        );
        if ($town) {
            return $town;
        }
        
        return null;
    }
    
    /**
     * Generate navigation links for subdomain URLs
     */
    public function get_location_links($locations) {
        $html = '';
        $protocol = $this->get_protocol();
        
        foreach ($locations as $location) {
            $url = $protocol . $location['slug'] . '.' . $this->base_domain;
            $name = $this->get_location_name($location);
            $html .= '<li class="location_list"><a rel="nofollow" href="' . esc_url($url) . '">' . esc_html($name) . '</a></li>';
        }
        
        return $html;
    }
    
    /**
     * Check if current request is for a location (subdomain)
     */
    public function is_location_request() {
        $subdomain = $this->extract_subdomain();
        return !empty($subdomain) && $subdomain !== 'www';
    }
    
    /**
     * Get the base domain
     */
    public function get_base_domain() {
        if (!empty($this->base_domain)) {
            return $this->base_domain;
        }
        
        $server_name = $_SERVER['SERVER_NAME'] ?? '';
        return get_domain($server_name);
    }
    
    /**
     * Extract subdomain from current request
     */
    private function extract_subdomain() {
        $host = $_SERVER['HTTP_HOST'] ?? '';
        $parsed = parse_url('http://' . $host);
        
        if (!isset($parsed['host'])) {
            return '';
        }
        
        $parts = explode('.', $parsed['host']);
        
        // If we have more than 2 parts, first part is subdomain
        if (count($parts) > 2) {
            return $parts[0];
        }
        
        return '';
    }
    
    /**
     * Get protocol (http/https)
     */
    private function get_protocol() {
        return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' || $_SERVER['SERVER_PORT'] == 443) ? "https://" : "http://";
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
}