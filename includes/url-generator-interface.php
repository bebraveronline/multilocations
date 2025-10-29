<?php

/**
 * URL Generator Interface
 * 
 * Defines the contract for URL generation in both subdomain and page-based modes
 */
interface MultiLocations_UrlGeneratorInterface {
    /**
     * Generate a location-specific URL
     * 
     * @param string $location_slug The location slug
     * @param string $page_path Optional page path
     * @param string $location_type Type of location (country, county, town)
     * @return string The generated URL
     */
    public function generate_location_url($location_slug, $page_path = '', $location_type = 'town');
    
    /**
     * Get the current location from the URL
     * 
     * @return array|null Location data or null if not found
     */
    public function get_current_location();
    
    /**
     * Generate navigation links for locations
     * 
     * @param array $locations Array of location data
     * @return string HTML for location links
     */
    public function get_location_links($locations);
    
    /**
     * Check if current request is for a location
     * 
     * @return bool
     */
    public function is_location_request();
    
    /**
     * Get the base domain for URL generation
     * 
     * @return string
     */
    public function get_base_domain();
}