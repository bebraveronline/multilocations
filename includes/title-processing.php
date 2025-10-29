<?php
/**
 * Title Processing Functions for Multi Locations Plugin
 * 
 * This file handles title replacement and processing for location-based pages.
 * 
 * @package MultiLocations
 * @since 2.7.0
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

function wpTitle($title) {
    // Ensure title is always a string
    $title = (string) $title;
    
    // Skip during plugin activation or if not in proper context
    if (defined('WP_ACTIVATING_PLUGIN') || !isset($GLOBALS['wp_query']) || is_admin() || wp_doing_ajax()) {
        return $title;
    }

    global $wp_query;
    
    // Additional safety checks for admin context
    if (!$wp_query || !is_object($wp_query) || !isset($wp_query->query_vars)) {
        return $title;
    }
    
    $query = $wp_query->query_vars;
    $page = $query['pagename'] ?? '';

    // Use URL generator factory to detect current location
    if (!class_exists('MultiLocations_UrlGeneratorFactory')) {
        require_once plugin_dir_path(__FILE__) . 'url-generator-factory.php';
    }
    
    $url_generator = MultiLocations_UrlGeneratorFactory::create();
    $current_location = $url_generator->get_current_location();
    $is_location_request = $url_generator->is_location_request();

    // Handle page-specific processing
    if (!empty($page)) {
        $path = get_page_by_path($page);
        if ($path && isset($path->post_title)) {
            $title = $path->post_title;
        }
    }
    
    // Process location placeholders using detected location
    if ($current_location && $is_location_request) {
        $title = process_location_placeholders($title, $current_location);
    } else {
        // No location detected - remove placeholders or use fallback
        $title = remove_location_placeholders($title);
    }
    
    return quick_spin_direct($title);
}

/**
 * Process location placeholders in title based on detected location
 */
function process_location_placeholders($title, $location_data) {
    $location_type = $location_data['location_type'] ?? '';
    
    switch ($location_type) {
        case 'county':
            $title = str_replace(['[NAME]', '{NAME}'], $location_data['county_name'] ?? '', $title);
            $title = str_replace(['[NAME1]', '{NAME1}'], $location_data['county_name_option1'] ?? '', $title);
            $title = str_replace(['[NAME2]', '{NAME2}'], $location_data['county_name_option2'] ?? '', $title);
            break;
            
        case 'country':
            $title = str_replace(['[NAME]', '{NAME}'], $location_data['country_name'] ?? '', $title);
            $title = str_replace(['[NAME1]', '{NAME1}'], $location_data['country_name_option1'] ?? '', $title);
            $title = str_replace(['[NAME2]', '{NAME2}'], $location_data['country_name_option2'] ?? '', $title);
            break;
            
        case 'town':
            $title = str_replace(['[NAME]', '{NAME}'], $location_data['town_name'] ?? '', $title);
            $title = str_replace(['[NAME1]', '{NAME1}'], $location_data['town_name_option1'] ?? '', $title);
            $title = str_replace(['[NAME2]', '{NAME2}'], $location_data['town_name_option2'] ?? '', $title);
            break;
    }
    
    // Handle location listings placeholder
    $title = str_replace(['[ALL-LOCATION]', '{ALL-LOCATION}'], get_location_listings($location_data), $title);
    
    return $title;
}

/**
 * Remove location placeholders when no location is detected
 */
function remove_location_placeholders($title) {
    // Remove name placeholders
    $title = str_replace(['[NAME]', '{NAME}', '[NAME1]', '{NAME1}', '[NAME2]', '{NAME2}'], '', $title);
    
    // Replace location listing with fallback
    $fallback_listings = function_exists('getByService') ? getByService() : '';
    $title = str_replace(['[ALL-LOCATION]', '{ALL-LOCATION}'], $fallback_listings, $title);
    
    return $title;
}

/**
 * Get location listings based on current location
 */
function get_location_listings($location_data) {
    $location_type = $location_data['location_type'] ?? '';
    $location_slug = $location_data['slug'] ?? '';
    
    switch ($location_type) {
        case 'county':
            return function_exists('getByCounty') ? getByCounty($location_slug) : '';
        case 'country':
            return function_exists('getByCountry') ? getByCountry($location_slug) : '';
        case 'town':
            return function_exists('getByTown') ? getByTown($location_slug) : '';
        default:
            return function_exists('getByService') ? getByService() : '';
    }
}