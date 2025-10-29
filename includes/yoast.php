<?php
/**
 * Yoast SEO Integration for Multi Locations Plugin
 * 
 * This file handles integration with Yoast SEO plugin for location-based
 * SEO optimization including titles, meta descriptions, and canonical URLs.
 * 
 * @package MultiLocations
 * @since 2.6.2
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Yoast SEO Title Integration
 * Replaces location placeholders in Yoast SEO titles
 */
function wpTitle_seo($title) {
    // Skip during plugin activation or if not in proper context
    if (defined('WP_ACTIVATING_PLUGIN') || !isset($GLOBALS['wp_query']) || is_admin()) {
        return $title;
    }

    global $wpdb;
    global $wp_query;
    $query = $wp_query->query_vars;
    $page = $query['pagename'];

    // Check if we're in page-based mode
    $options = get_option('multilocation_setting_option', array());
    $location_mode = $options['location_mode'] ?? 'subdomain';
    
    if ($location_mode === 'page') {
        // Handle page-based URLs: town-service format
        $ml_town_slug = get_query_var('ml_town_slug');
        $ml_post_name = get_query_var('ml_post_name');
        
        if ($ml_town_slug && $ml_post_name) {
            // Get town data
            $townExist = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$wpdb->prefix}mlocation_town WHERE slug = %s", $ml_town_slug), ARRAY_A);
            
            if ($townExist) {
                // Find matching template for service-specific snippet fallbacks
                $templates = get_posts(array(
                    'post_type' => 'template_content',
                    'post_status' => 'publish',
                    'posts_per_page' => -1
                ));
                
                $matching_template = null;
                foreach ($templates as $template) {
                    if ($template->post_name === $ml_post_name) {
                        $matching_template = $template;
                        break;
                    }
                }
                
                // Replace placeholders with template-specific fallbacks
                $title = preg_replace('/' . preg_quote('[NAME]') . '/i', $townExist['town_name'], $title);
                $title = preg_replace('/' . preg_quote('{NAME}') . '/i', $townExist['town_name'], $title);
                $title = preg_replace('/' . preg_quote('[town]') . '/i', $townExist['town_name'], $title);
                $title = preg_replace('/' . preg_quote('{town}') . '/i', $townExist['town_name'], $title);
                
                // Add county info if available
                if ($townExist['county_id']) {
                    $county = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$wpdb->prefix}mlocation_county WHERE id = %s", $townExist['county_id']), ARRAY_A);
                    if ($county) {
                        $title = preg_replace('/' . preg_quote('[county]') . '/i', $county['county_name'], $title);
                        $title = preg_replace('/' . preg_quote('{county}') . '/i', $county['county_name'], $title);
                    }
                }
                
                // Add snippet placeholders with template-specific fallbacks
                if ($matching_template) {
                    $template_snippet1 = get_option("ml_template_snippet_{$matching_template->ID}_1", '');
                    $template_snippet2 = get_option("ml_template_snippet_{$matching_template->ID}_2", '');
                    $template_snippet3 = get_option("ml_template_snippet_{$matching_template->ID}_3", '');
                    $template_snippet4 = get_option("ml_template_snippet_{$matching_template->ID}_4", '');
                    $template_snippet5 = get_option("ml_template_snippet_{$matching_template->ID}_5", '');
                    
                    $title = preg_replace('/' . preg_quote('[snippet1]') . '/i', $townExist['snippet1'] ?? $template_snippet1, $title);
                    $title = preg_replace('/' . preg_quote('[snippet2]') . '/i', $townExist['snippet2'] ?? $template_snippet2, $title);
                    $title = preg_replace('/' . preg_quote('[snippet3]') . '/i', $townExist['snippet3'] ?? $template_snippet3, $title);
                    $title = preg_replace('/' . preg_quote('[snippet4]') . '/i', $townExist['snippet4'] ?? $template_snippet4, $title);
                    $title = preg_replace('/' . preg_quote('[snippet5]') . '/i', $townExist['snippet5'] ?? $template_snippet5, $title);
                } else {
                    // Fallback to location-specific snippets only
                    $title = preg_replace('/' . preg_quote('[snippet1]') . '/i', $townExist['snippet1'] ?? '', $title);
                    $title = preg_replace('/' . preg_quote('[snippet2]') . '/i', $townExist['snippet2'] ?? '', $title);
                    $title = preg_replace('/' . preg_quote('[snippet3]') . '/i', $townExist['snippet3'] ?? '', $title);
                    $title = preg_replace('/' . preg_quote('[snippet4]') . '/i', $townExist['snippet4'] ?? '', $title);
                    $title = preg_replace('/' . preg_quote('[snippet5]') . '/i', $townExist['snippet5'] ?? '', $title);
                }
                
                return quick_spin_direct($title);
            }
        }
        
        // If no page-based match, return original for standard processing
        return quick_spin_direct($title);
    }
    
    // Original subdomain-based processing
    $host = get_domain($_SERVER['SERVER_NAME']);
    $currenthost = parse_url($_SERVER['HTTP_HOST']);
    $server = explode(".", $currenthost['path']);
    $subdomain = explode(".", $currenthost['path']);
    $subdomain = array_shift($subdomain);
    $slug = $subdomain;
    
    // Security: Use prepared statements
    $countryExist = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$wpdb->prefix}mlocation_country WHERE slug = %s", $subdomain), ARRAY_A);
    $countyExist = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$wpdb->prefix}mlocation_county WHERE slug = %s", $subdomain), ARRAY_A);
    $townExist = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$wpdb->prefix}mlocation_town WHERE slug = %s", $subdomain), ARRAY_A);

    if (!$page) {
        //home page or index
        if ($countyExist) {
            $title = preg_replace('/' . preg_quote('[NAME]') . '/i', $countyExist['county_name'], $title);
            $title = preg_replace('/' . preg_quote('{NAME}') . '/i', $countyExist['county_name'], $title);

            $title = preg_replace('/' . preg_quote('[NAME1]') . '/i', $countyExist['county_name_option1'], $title);
            $title = preg_replace('/' . preg_quote('{NAME1}') . '/i', $countyExist['county_name_option1'], $title);

            $title = preg_replace('/' . preg_quote('[NAME2]') . '/i', $countyExist['county_name_option2'], $title);
            $title = preg_replace('/' . preg_quote('{NAME2}') . '/i', $countyExist['county_name_option2'], $title);
            
            // Add county-specific placeholders
            $title = preg_replace('/' . preg_quote('[county]') . '/i', $countyExist['county_name'], $title);
            $title = preg_replace('/' . preg_quote('{county}') . '/i', $countyExist['county_name'], $title);
        } elseif ($countryExist) {
            $title = preg_replace('/' . preg_quote('[NAME]') . '/i', $countryExist['country_name'], $title);
            $title = preg_replace('/' . preg_quote('{NAME}') . '/i', $countryExist['country_name'], $title);

            $title = preg_replace('/' . preg_quote('[NAME1]') . '/i', $countryExist['country_name_option1'], $title);
            $title = preg_replace('/' . preg_quote('{NAME1}') . '/i', $countryExist['country_name_option1'], $title);

            $title = preg_replace('/' . preg_quote('[NAME2]') . '/i', $countryExist['country_name_option2'], $title);
            $title = preg_replace('/' . preg_quote('{NAME2}') . '/i', $countryExist['country_name_option2'], $title);
        } elseif ($townExist) {
            $title = preg_replace('/' . preg_quote('[NAME]') . '/i', $townExist['town_name'], $title);
            $title = preg_replace('/' . preg_quote('{NAME}') . '/i', $townExist['town_name'], $title);

            $title = preg_replace('/' . preg_quote('[NAME1]') . '/i', $townExist['town_name_option1'], $title);
            $title = preg_replace('/' . preg_quote('{NAME1}') . '/i', $townExist['town_name_option1'], $title);

            $title = preg_replace('/' . preg_quote('[NAME2]') . '/i', $townExist['town_name_option2'], $title);
            $title = preg_replace('/' . preg_quote('{NAME2}') . '/i', $townExist['town_name_option2'], $title);
            
            // Add town-specific placeholders
            $title = preg_replace('/' . preg_quote('[town]') . '/i', $townExist['town_name'], $title);
            $title = preg_replace('/' . preg_quote('{town}') . '/i', $townExist['town_name'], $title);
            
            // Add county info if available
            if ($townExist['county_id']) {
                $county = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$wpdb->prefix}mlocation_county WHERE id = %s", $townExist['county_id']), ARRAY_A);
                if ($county) {
                    $title = preg_replace('/' . preg_quote('[county]') . '/i', $county['county_name'], $title);
                    $title = preg_replace('/' . preg_quote('{county}') . '/i', $county['county_name'], $title);
                }
            }
            
            // Add snippet placeholders
            $title = preg_replace('/' . preg_quote('[snippet1]') . '/i', $townExist['snippet1'] ?? '', $title);
            $title = preg_replace('/' . preg_quote('[snippet2]') . '/i', $townExist['snippet2'] ?? '', $title);
            $title = preg_replace('/' . preg_quote('[snippet3]') . '/i', $townExist['snippet3'] ?? '', $title);
            $title = preg_replace('/' . preg_quote('[snippet4]') . '/i', $townExist['snippet4'] ?? '', $title);
            $title = preg_replace('/' . preg_quote('[snippet5]') . '/i', $townExist['snippet5'] ?? '', $title);
        } else {
            $title = preg_replace('/' . preg_quote('[NAME]') . '/i', '', $title);
            $title = preg_replace('/' . preg_quote('{NAME}') . '/i', '', $title);
            $title = preg_replace('/' . preg_quote('[NAME1]') . '/i', '', $title);
            $title = preg_replace('/' . preg_quote('{NAME1}') . '/i', '', $title);
            $title = preg_replace('/' . preg_quote('[NAME2]') . '/i', '', $title);
            $title = preg_replace('/' . preg_quote('{NAME2}') . '/i', '', $title);
        }
        return quick_spin_direct($title);
    }
    return quick_spin_direct($title);
}

/**
 * Yoast SEO Meta Description Integration
 * Replaces location placeholders in Yoast SEO meta descriptions
 */
function wpseo_description_exclude($meta_description) {
    // Skip during plugin activation or if not in proper context
    if (defined('WP_ACTIVATING_PLUGIN') || !isset($GLOBALS['wp_query']) || is_admin()) {
        return $meta_description;
    }

    global $wpdb;
    global $wp_query;
    $query = $wp_query->query_vars;
    $page = $query['pagename'];

    // Check if we're in page-based mode
    $options = get_option('multilocation_setting_option', array());
    $location_mode = $options['location_mode'] ?? 'subdomain';
    
    if ($location_mode === 'page') {
        // Handle page-based URLs: town-service format
        $ml_town_slug = get_query_var('ml_town_slug');
        $ml_post_name = get_query_var('ml_post_name');
        
        if ($ml_town_slug && $ml_post_name) {
            // Get town data
            $townExist = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$wpdb->prefix}mlocation_town WHERE slug = %s", $ml_town_slug), ARRAY_A);
            
            if ($townExist) {
                // Find matching template for service-specific snippet fallbacks
                $templates = get_posts(array(
                    'post_type' => 'template_content',
                    'post_status' => 'publish',
                    'posts_per_page' => -1
                ));
                
                $matching_template = null;
                foreach ($templates as $template) {
                    if ($template->post_name === $ml_post_name) {
                        $matching_template = $template;
                        break;
                    }
                }
                
                // Replace placeholders with template-specific fallbacks
                $meta_description = preg_replace('/' . preg_quote('[NAME]') . '/i', $townExist['town_name'], $meta_description);
                $meta_description = preg_replace('/' . preg_quote('{NAME}') . '/i', $townExist['town_name'], $meta_description);
                $meta_description = preg_replace('/' . preg_quote('[town]') . '/i', $townExist['town_name'], $meta_description);
                $meta_description = preg_replace('/' . preg_quote('{town}') . '/i', $townExist['town_name'], $meta_description);
                
                // Add county info if available
                if ($townExist['county_id']) {
                    $county = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$wpdb->prefix}mlocation_county WHERE id = %s", $townExist['county_id']), ARRAY_A);
                    if ($county) {
                        $meta_description = preg_replace('/' . preg_quote('[county]') . '/i', $county['county_name'], $meta_description);
                        $meta_description = preg_replace('/' . preg_quote('{county}') . '/i', $county['county_name'], $meta_description);
                    }
                }
                
                // Add snippet placeholders with template-specific fallbacks
                if ($matching_template) {
                    $template_snippet1 = get_option("ml_template_snippet_{$matching_template->ID}_1", '');
                    $template_snippet2 = get_option("ml_template_snippet_{$matching_template->ID}_2", '');
                    $template_snippet3 = get_option("ml_template_snippet_{$matching_template->ID}_3", '');
                    $template_snippet4 = get_option("ml_template_snippet_{$matching_template->ID}_4", '');
                    $template_snippet5 = get_option("ml_template_snippet_{$matching_template->ID}_5", '');
                    
                    $meta_description = preg_replace('/' . preg_quote('[snippet1]') . '/i', $townExist['snippet1'] ?? $template_snippet1, $meta_description);
                    $meta_description = preg_replace('/' . preg_quote('[snippet2]') . '/i', $townExist['snippet2'] ?? $template_snippet2, $meta_description);
                    $meta_description = preg_replace('/' . preg_quote('[snippet3]') . '/i', $townExist['snippet3'] ?? $template_snippet3, $meta_description);
                    $meta_description = preg_replace('/' . preg_quote('[snippet4]') . '/i', $townExist['snippet4'] ?? $template_snippet4, $meta_description);
                    $meta_description = preg_replace('/' . preg_quote('[snippet5]') . '/i', $townExist['snippet5'] ?? $template_snippet5, $meta_description);
                } else {
                    // Fallback to location-specific snippets only
                    $meta_description = preg_replace('/' . preg_quote('[snippet1]') . '/i', $townExist['snippet1'] ?? '', $meta_description);
                    $meta_description = preg_replace('/' . preg_quote('[snippet2]') . '/i', $townExist['snippet2'] ?? '', $meta_description);
                    $meta_description = preg_replace('/' . preg_quote('[snippet3]') . '/i', $townExist['snippet3'] ?? '', $meta_description);
                    $meta_description = preg_replace('/' . preg_quote('[snippet4]') . '/i', $townExist['snippet4'] ?? '', $meta_description);
                    $meta_description = preg_replace('/' . preg_quote('[snippet5]') . '/i', $townExist['snippet5'] ?? '', $meta_description);
                }
                
                return quick_spin_direct($meta_description);
            }
        }
        
        // If no page-based match, return original for standard processing
        return quick_spin_direct($meta_description);
    }
    
    // Original subdomain-based processing
    $host = get_domain($_SERVER['SERVER_NAME']);
    $currenthost = parse_url($_SERVER['HTTP_HOST']);
    $server = explode(".", $currenthost['path']);
    $subdomain = explode(".", $currenthost['path']);
    $subdomain = array_shift($subdomain);
    $slug = $subdomain;
    
    // Security: Use prepared statements
    $countryExist = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$wpdb->prefix}mlocation_country WHERE slug = %s", $subdomain), ARRAY_A);
    $countyExist = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$wpdb->prefix}mlocation_county WHERE slug = %s", $subdomain), ARRAY_A);
    $townExist = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$wpdb->prefix}mlocation_town WHERE slug = %s", $subdomain), ARRAY_A);

    if (!$page) {
        // Get homepage meta description
        $page_on_front = get_option('page_on_front');
        if ($page_on_front) {
            $meta_description = get_post_meta($page_on_front, '_yoast_wpseo_metadesc', true);
        }
        
        if ($countyExist) {
            $meta_description = preg_replace('/' . preg_quote('[NAME]') . '/i', $countyExist['county_name'], $meta_description);
            $meta_description = preg_replace('/' . preg_quote('{NAME}') . '/i', $countyExist['county_name'], $meta_description);

            $meta_description = preg_replace('/' . preg_quote('[NAME1]') . '/i', $countyExist['county_name_option1'], $meta_description);
            $meta_description = preg_replace('/' . preg_quote('{NAME1}') . '/i', $countyExist['county_name_option1'], $meta_description);

            $meta_description = preg_replace('/' . preg_quote('[NAME2]') . '/i', $countyExist['county_name_option2'], $meta_description);
            $meta_description = preg_replace('/' . preg_quote('{NAME2}') . '/i', $countyExist['county_name_option2'], $meta_description);
            
            // Add county-specific placeholders
            $meta_description = preg_replace('/' . preg_quote('[county]') . '/i', $countyExist['county_name'], $meta_description);
            $meta_description = preg_replace('/' . preg_quote('{county}') . '/i', $countyExist['county_name'], $meta_description);
        } elseif ($countryExist) {
            $meta_description = preg_replace('/' . preg_quote('[NAME]') . '/i', $countryExist['country_name'], $meta_description);
            $meta_description = preg_replace('/' . preg_quote('{NAME}') . '/i', $countryExist['country_name'], $meta_description);

            $meta_description = preg_replace('/' . preg_quote('[NAME1]') . '/i', $countryExist['country_name_option1'], $meta_description);
            $meta_description = preg_replace('/' . preg_quote('{NAME1}') . '/i', $countryExist['country_name_option1'], $meta_description);

            $meta_description = preg_replace('/' . preg_quote('[NAME2]') . '/i', $countryExist['country_name_option2'], $meta_description);
            $meta_description = preg_replace('/' . preg_quote('{NAME2}') . '/i', $countryExist['country_name_option2'], $meta_description);
        } elseif ($townExist) {
            $meta_description = preg_replace('/' . preg_quote('[NAME]') . '/i', $townExist['town_name'], $meta_description);
            $meta_description = preg_replace('/' . preg_quote('{NAME}') . '/i', $townExist['town_name'], $meta_description);

            $meta_description = preg_replace('/' . preg_quote('[NAME1]') . '/i', $townExist['town_name_option1'], $meta_description);
            $meta_description = preg_replace('/' . preg_quote('{NAME1}') . '/i', $townExist['town_name_option1'], $meta_description);

            $meta_description = preg_replace('/' . preg_quote('[NAME2]') . '/i', $townExist['town_name_option2'], $meta_description);
            $meta_description = preg_replace('/' . preg_quote('{NAME2}') . '/i', $townExist['town_name_option2'], $meta_description);
            
            // Add town-specific placeholders
            $meta_description = preg_replace('/' . preg_quote('[town]') . '/i', $townExist['town_name'], $meta_description);
            $meta_description = preg_replace('/' . preg_quote('{town}') . '/i', $townExist['town_name'], $meta_description);
            
            // Add county info if available
            if ($townExist['county_id']) {
                $county = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$wpdb->prefix}mlocation_county WHERE id = %s", $townExist['county_id']), ARRAY_A);
                if ($county) {
                    $meta_description = preg_replace('/' . preg_quote('[county]') . '/i', $county['county_name'], $meta_description);
                    $meta_description = preg_replace('/' . preg_quote('{county}') . '/i', $county['county_name'], $meta_description);
                }
            }
            
            // Add snippet placeholders
            $meta_description = preg_replace('/' . preg_quote('[snippet1]') . '/i', $townExist['snippet1'] ?? '', $meta_description);
            $meta_description = preg_replace('/' . preg_quote('[snippet2]') . '/i', $townExist['snippet2'] ?? '', $meta_description);
            $meta_description = preg_replace('/' . preg_quote('[snippet3]') . '/i', $townExist['snippet3'] ?? '', $meta_description);
            $meta_description = preg_replace('/' . preg_quote('[snippet4]') . '/i', $townExist['snippet4'] ?? '', $meta_description);
            $meta_description = preg_replace('/' . preg_quote('[snippet5]') . '/i', $townExist['snippet5'] ?? '', $meta_description);
        } else {
            $meta_description = preg_replace('/' . preg_quote('[NAME]') . '/i', '', $meta_description);
            $meta_description = preg_replace('/' . preg_quote('{NAME}') . '/i', '', $meta_description);
            $meta_description = preg_replace('/' . preg_quote('[NAME1]') . '/i', '', $meta_description);
            $meta_description = preg_replace('/' . preg_quote('{NAME1}') . '/i', '', $meta_description);
            $meta_description = preg_replace('/' . preg_quote('[NAME2]') . '/i', '', $meta_description);
            $meta_description = preg_replace('/' . preg_quote('{NAME2}') . '/i', '', $meta_description);
            $meta_description = preg_replace('/' . preg_quote('[ALL-LOCATION]') . '/i', getByService(), $meta_description);
            $meta_description = preg_replace('/' . preg_quote('{ALL-LOCATION}') . '/i', getByService(), $meta_description);
        }
        return quick_spin_direct($meta_description);
    }
    return quick_spin_direct($meta_description);
}

/**
 * Yoast SEO Canonical URL Integration
 */
function design_canonical() {
    // Skip during plugin activation or if not in proper context
    if (defined('WP_ACTIVATING_PLUGIN') || is_admin()) {
        return '';
    }
    
    $add = 'https://';
    if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] != 'off') {
        $add = 'https://';
    }
    $a = $add . $_SERVER['SERVER_NAME'];
    $pageUrl = $_SERVER['REQUEST_URI'];
    return $a . $pageUrl;
}

// Register Yoast SEO hooks
add_filter('wpseo_canonical', 'design_canonical');
add_filter('wpseo_title', 'wpTitle_seo', 100, 1);
add_filter('wpseo_opengraph_title', 'wpTitle_seo', 10, 1);
add_filter('wpseo_twitter_title', 'wpTitle_seo', 10, 1);
add_filter('wpseo_metadesc', 'wpseo_description_exclude', 10, 1);
add_filter('wpseo_opengraph_desc', 'wpseo_description_exclude', 10, 1);
add_filter('wpseo_twitter_description', 'wpseo_description_exclude', 10, 1);

// Additional Yoast integration for content spinning
add_filter('wpseo_title', 'quick_spin_direct', 1000, 1);
add_filter('wpseo_metadesc', 'quick_spin_direct', 1000, 1);