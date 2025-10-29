<?php
/**
 * Content Processing Functions for Multi Locations Plugin
 * 
 * This file handles all content replacement and location-based content generation.
 * 
 * @package MultiLocations
 * @since 2.7.0
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Check if current request is from Elementor editor/preview
 * This provides comprehensive detection for all Elementor-related requests
 */
function multilocation_is_elementor_request() {
    // Check if Elementor is active
    if (!class_exists('\Elementor\Plugin')) {
        return false;
    }
    
    // Debug logging for fresh sites (remove after testing)
    if (is_admin() && isset($_GET['action']) && $_GET['action'] === 'elementor') {
        error_log('Elementor request detected - Action: ' . $_GET['action'] . ', Post: ' . ($_GET['post'] ?? 'none'));
    }
    
    // Standard Elementor checks
    if (\Elementor\Plugin::$instance->editor->is_edit_mode() || 
        \Elementor\Plugin::$instance->preview->is_preview_mode()) {
        return true;
    }
    
    // Check for Elementor AJAX actions
    if (wp_doing_ajax() && isset($_REQUEST['action'])) {
        $elementor_actions = [
            'elementor_ajax',
            'elementor_editor_get_wp_widget_form',
            'elementor_render_widget',
            'elementor_get_template',
            'elementor_save_builder',
            'elementor_get_widgets',
            'elementor_pro_forms',
            'elementor_admin_init',
            'elementor_get_document_config',
            'elementor_editor_init',
            'elementor_library_direct_actions',
            'elementor_editor_get_stylesheet',
            'elementor_get_page_settings',
            'elementor_load_preview',
            'elementor_editor_handle_errors',
            'elementor_get_document',
            'elementor_save_template',
            'elementor_load_template'
        ];
        
        foreach ($elementor_actions as $action) {
            if (isset($_REQUEST['action']) && strpos($_REQUEST['action'], $action) !== false) {
                return true;
            }
        }
        
        // Also check if action simply starts with 'elementor'
        if (isset($_REQUEST['action']) && strpos($_REQUEST['action'], 'elementor') === 0) {
            return true;
        }
    }
    
    // Check URL parameters
    if ((isset($_REQUEST['elementor-preview']) && $_REQUEST['elementor-preview']) ||
        (isset($_GET['elementor-preview']) && $_GET['elementor-preview']) ||
        (isset($_REQUEST['action']) && strpos($_REQUEST['action'], 'elementor') !== false) ||
        (isset($_GET['action']) && $_GET['action'] === 'elementor')) {
        return true;
    }
    
    // Check for editor mode in URL
    if (isset($_SERVER['REQUEST_URI']) && $_SERVER['REQUEST_URI'] && (
        strpos($_SERVER['REQUEST_URI'], 'elementor') !== false ||
        strpos($_SERVER['REQUEST_URI'], '&action=elementor') !== false ||
        strpos($_SERVER['REQUEST_URI'], '?action=elementor') !== false
    )) {
        return true;
    }
    
    // Check REST API routes
    if (defined('REST_REQUEST') && REST_REQUEST && isset($_REQUEST['route']) && $_REQUEST['route'] && strpos($_REQUEST['route'], 'elementor') !== false) {
        return true;
    }
    
    // Check if we're in the post editor with Elementor action
    if (is_admin() && isset($_GET['action']) && $_GET['action'] === 'elementor') {
        return true;
    }
    
    // Special check for Template Content post type editing
    if (is_admin() && isset($_GET['post']) && isset($_GET['action']) && $_GET['action'] === 'elementor') {
        $post = get_post($_GET['post']);
        if ($post && $post->post_type === 'template_content') {
            return true;
        }
    }
    
    // Check for Elementor CSS/JS requests
    if (isset($_SERVER['REQUEST_URI']) && $_SERVER['REQUEST_URI'] && (
        strpos($_SERVER['REQUEST_URI'], 'elementor/css') !== false ||
        strpos($_SERVER['REQUEST_URI'], 'elementor/js') !== false
    )) {
        return true;
    }
    
    return false;
}

/**
 * Performance-optimized cached location lookup
 * Reduces 3 database queries to 1 with caching
 */
function get_cached_location_data($subdomain) {
    static $location_cache = [];
    
    // Return cached result if available
    if (isset($location_cache[$subdomain])) {
        return $location_cache[$subdomain];
    }
    
    global $wpdb;
    
    // Single optimized query with UNION for all location types
    $sql = $wpdb->prepare("
        (SELECT 'country' as type, id, slug, country_name as name FROM {$wpdb->prefix}mlocation_country WHERE slug = %s LIMIT 1)
        UNION ALL
        (SELECT 'county' as type, id, slug, county_name as name FROM {$wpdb->prefix}mlocation_county WHERE slug = %s LIMIT 1)
        UNION ALL
        (SELECT 'town' as type, id, slug, town_name as name FROM {$wpdb->prefix}mlocation_town WHERE slug = %s LIMIT 1)
    ", $subdomain, $subdomain, $subdomain);
    
    $results = $wpdb->get_results($sql, ARRAY_A);
    
    // Initialize result structure
    $location_data = [
        'country' => false,
        'county' => false,
        'town' => false
    ];
    
    // Process results
    foreach ($results as $result) {
        $location_data[$result['type']] = $result;
    }
    
    // Cache the result
    $location_cache[$subdomain] = $location_data;
    
    return $location_data;
}

function getAllCounties(){

    global $wpdb;
    
    // Performance optimization: Select only needed columns and cache result
    static $counties_cache = null;
    if ($counties_cache !== null) {
        return $counties_cache;
    }
    
    $counties = $wpdb->get_results("
        SELECT c.id, c.county_name, c.slug, c.country_id, 
               c.id as county_id,
               t.id as town_id, t.town_name, t.slug as town_slug
        FROM {$wpdb->prefix}mlocation_county c 
        JOIN {$wpdb->prefix}mlocation_town t ON t.county_id = c.id
        ORDER BY c.county_name, t.town_name
    ", ARRAY_A);

    $countyarray = [];
    $temp = [];
    $towns = [];
    foreach($counties as $county) {
        if (in_array($county['county_name'], $temp)) {
            $countyarray[] = $county;
        }
        $towns[$county['county_id']][] = $county;
    }

    $location = '';
    if ($countyarray) {
        // Use URL generator factory for location URLs
        if (!class_exists('MultiLocations_UrlGeneratorFactory')) {
            require_once plugin_dir_path(__FILE__) . 'url-generator-factory.php';
        }
        $url_generator = MultiLocations_UrlGeneratorFactory::create();

        $location .= '<ul>';
        foreach ($countyarray as $county) {
            $county_url = $url_generator->generate_location_url($county['slug'] ?? '', '', 'county');
            $location .='<li class="location_list_heading"><a rel="nofollow" href="' . esc_url($county_url) . '">'.($county['county_name'] ?? '').'</a></li>';
            // $towns = $wpdb->get_results("select * from ".$wpdb->prefix."mlocation_town where county_id='".$county['id']."'", ARRAY_A);
            if ($towns) {
                $location .='<ul>';
                foreach ($towns[$county['county_id'] ?? 0] as $town) {
                    $town_url = $url_generator->generate_location_url($town['slug'] ?? '', '', 'town');
                    $location .='<li class="location_list"><a rel="nofollow" href="' . esc_url($town_url) . '">'.($town['town_name'] ?? '').'</a></li>';
                }
                $location .='</ul>';
            }
        }
        $location .= '</ul>';
        $counties_cache = $location;
        return $location;
    } else {
        $counties_cache = false;
        return false;
    }
}

function display_post_content($content) {
    // Debug logging to understand content processing
    $logger = MultiLocations_Logger::get_instance();
    $logger->debug("Content filter called, content length: " . strlen($content ?? ''));
    
    if ($content && strpos($content, '[town-unique') !== false) {
        $logger->debug("Content contains town-unique shortcodes, preview: " . substr($content, 0, 200) . "...");
    }
    
    // Skip during plugin activation or if not in proper context
    if (defined('WP_ACTIVATING_PLUGIN') || !isset($GLOBALS['wp_query'])) {
        return $content;
    }
    
    // Comprehensive Elementor compatibility check (do this BEFORE admin check)
    if (multilocation_is_elementor_request()) {
        return $content;
    }
    
    // Skip admin requests (but after Elementor check since Elementor editor runs in admin)
    if (is_admin() || wp_doing_ajax()) {
        return $content;
    }
    
    global $wpdb;
    global $wp_query;
    
    // Additional safety checks
    if (!$wp_query || !is_object($wp_query) || !isset($wp_query->query_vars)) {
        return $content;
    }
    
    if (!isset($_SERVER['SERVER_NAME']) || !isset($_SERVER['HTTP_HOST'])) {
        return $content;
    }
    
    $query = $wp_query->query_vars;
    $page = isset($query['pagename'])?$query['pagename']:'';
    $host = get_domain($_SERVER['SERVER_NAME']);
    $currenthost = parse_url($_SERVER['HTTP_HOST']);
    
    // Check if parse_url succeeded and has required components
    if (!$currenthost || !isset($currenthost['path'])) {
        return $content;
    }
    
    $subdomain  = explode(".", $currenthost['path']);
    $subdomain = array_shift($subdomain);
    $slug = $subdomain;

    $siteUrl = get_site_url();
    $siteUrl = strtr($siteUrl, array('https://' => '', 'https://' => '', 'www.' => ''));
    $check = strtr($currenthost['path'], array('https://' => '', 'https://' => '', 'www.' => '', $siteUrl => ''));
    $check = explode('.', $check);

    if (count($check) > 2) {
//      return $content; //Added By Digvijay
        //         global $wp_query;
        //         $wp_query->set_404();
        //         status_header(404);
        //         get_template_part(404);
        //         exit();
    }

    // Security: Use prepared statements and sanitize subdomain
    $subdomain = sanitize_title($subdomain);
    
    // Performance optimization: Use cached location lookup
    $location_data = get_cached_location_data($subdomain);
    $countryExist = $location_data['country'] ?? false;
    $countyExist = $location_data['county'] ?? false;
    $townExist = $location_data['town'] ?? false;

    if (count($check) > 1 && !$countryExist && !$countyExist && !$townExist) {
//      return $content."000000"; //Added By Digvijay
        //         global $wp_query;
        //         $wp_query->set_404();
        //         status_header(404);
        //         get_template_part(404);
        //         exit();
    }

    if (!$page) {
        //home page or index
        //getting page detail by slug
        if ($countyExist) {
            $content = preg_replace('/' . preg_quote('[NAME]') . '/i', $countyExist['county_name'] ?? '', $content);
            $content = preg_replace('/' . preg_quote('{NAME}') . '/i', $countyExist['county_name'] ?? '', $content);
            $content = preg_replace('/' . preg_quote('[NAME1]') . '/i', $countyExist['county_name_option1'] ?? '', $content);
            $content = preg_replace('/' . preg_quote('{NAME1}') . '/i', $countyExist['county_name_option1'] ?? '', $content);
            $content = preg_replace('/' . preg_quote('[NAME2]') . '/i', $countyExist['county_name_option2'] ?? '', $content);
            $content = preg_replace('/' . preg_quote('{NAME2}') . '/i', $countyExist['county_name_option2'] ?? '', $content);
            $content = preg_replace('/' . preg_quote('{ALL-LOCATION}') . '/i', getByCounty($slug), $content);
            $content = preg_replace('/' . preg_quote('[ALL-LOCATION]') . '/i', getByCounty($slug), $content);
        } elseif ($countryExist) {

            $content = preg_replace('/' . preg_quote('[NAME]') . '/i', $countryExist['country_name'] ?? '', $content);
            $content = preg_replace('/' . preg_quote('{NAME}') . '/i', $countryExist['country_name'] ?? '', $content);

            $content = preg_replace('/' . preg_quote('[NAME1]') . '/i', $countryExist['country_name_option1'] ?? '', $content);
            $content = preg_replace('/' . preg_quote('{NAME1}') . '/i', $countryExist['country_name_option1'] ?? '', $content);

            $content = preg_replace('/' . preg_quote('[NAME2]') . '/i', $countryExist['country_name_option2'] ?? '', $content);
            $content = preg_replace('/' . preg_quote('{NAME2}') . '/i', $countryExist['country_name_option2'] ?? '', $content);

            $content = preg_replace('/' . preg_quote('{ALL-LOCATION}') . '/i', getByCountry($slug), $content);
            $content = preg_replace('/' . preg_quote('[ALL-LOCATION]') . '/i', getByCountry($slug), $content);
        } elseif ($townExist) {
            $content = preg_replace('/' . preg_quote('[NAME]') . '/i', $townExist['town_name'] ?? '', $content);
            $content = preg_replace('/' . preg_quote('{NAME}') . '/i', $townExist['town_name'] ?? '', $content);

            $content = preg_replace('/' . preg_quote('[NAME1]') . '/i', $townExist['town_name_option1'] ?? '', $content);
            $content = preg_replace('/' . preg_quote('{NAME1}') . '/i', $townExist['town_name_option1'] ?? '', $content);

            $content = preg_replace('/' . preg_quote('[NAME2]') . '/i', $townExist['town_name_option2'] ?? '', $content);
            $content = preg_replace('/' . preg_quote('{NAME2}') . '/i', $townExist['town_name_option2'] ?? '', $content);

            $content = preg_replace('/' . preg_quote('{ALL-LOCATION}') . '/i', getByTown($slug), $content);
            $content = preg_replace('/' . preg_quote('[ALL-LOCATION]') . '/i', getByTown($slug), $content);
        } else {
            if (!empty($subdomain)  && !$countryExist && !$countyExist && !$townExist) {
            // var_dump(strpos($host,$subdomain));
            // var_dump(is_home());
            // echo site_url();
            // die();
            if($host && $subdomain && strpos($host,$subdomain) === false){
                wp_redirect(site_url());
                exit;
            }

        }
            $content = preg_replace('/' . preg_quote('[NAME]') . '/i', '', $content);
            $content = preg_replace('/' . preg_quote('{NAME}') . '/i', '', $content);

            $content = preg_replace('/' . preg_quote('[NAME1]') . '/i', '', $content);
            $content = preg_replace('/' . preg_quote('{NAME1}') . '/i', '', $content);

            $content = preg_replace('/' . preg_quote('[NAME2]') . '/i', '', $content);
            $content = preg_replace('/' . preg_quote('{NAME2}') . '/i', '', $content);

            $content = preg_replace('/' . preg_quote('{ALL-LOCATION}') . '/i', getByService($slug), $content);
            $content = preg_replace('/' . preg_quote('[ALL-LOCATION]') . '/i', getByService($slug), $content);
        }
        $content = preg_replace('/' . preg_quote('[ALL-COUNTY]') . '/i', getAllCounties(), $content);
        
        // Process word variations if available
        if (class_exists('MultiLocations_WordVariations')) {
            $content = MultiLocations_WordVariations::process_content($content);
        }
        
        return $content;
    }

    if ($currenthost['path'] != $host) {

        //subdomain
        $path = get_page_by_path($page);
        if ($path) {

            //getting page detail by slug
            if ($countyExist) {
                $content = preg_replace('/' . preg_quote('[NAME]') . '/i', $countyExist['county_name'] ?? '', $content);
                $content = preg_replace('/' . preg_quote('{NAME}') . '/i', $countyExist['county_name'] ?? '', $content);

                $content = preg_replace('/' . preg_quote('[NAME1]') . '/i', $countyExist['county_name_option1'] ?? '', $content);
                $content = preg_replace('/' . preg_quote('{NAME1}') . '/i', $countyExist['county_name_option1'] ?? '', $content);

                $content = preg_replace('/' . preg_quote('[NAME2]') . '/i', $countyExist['county_name_option2'] ?? '', $content);
                $content = preg_replace('/' . preg_quote('{NAME2}') . '/i', $countyExist['county_name_option2'] ?? '', $content);

                $content = preg_replace('/' . preg_quote('{ALL-LOCATION}') . '/i', getByCounty($slug), $content);
                $content = preg_replace('/' . preg_quote('[ALL-LOCATION]') . '/i', getByCounty($slug), $content);

            } elseif ($countryExist) {

                $content = preg_replace('/' . preg_quote('[NAME]') . '/i', $countryExist['country_name'] ?? '', $content);
                $content = preg_replace('/' . preg_quote('{NAME}') . '/i', $countryExist['country_name'] ?? '', $content);

                $content = preg_replace('/' . preg_quote('[NAME1]') . '/i', $countryExist['country_name_option1'] ?? '', $content);
                $content = preg_replace('/' . preg_quote('{NAME1}') . '/i', $countryExist['country_name_option1'] ?? '', $content);

                $content = preg_replace('/' . preg_quote('[NAME2]') . '/i', $countryExist['country_name_option2'] ?? '', $content);
                $content = preg_replace('/' . preg_quote('{NAME2}') . '/i', $countryExist['country_name_option2'] ?? '', $content);

                $content = preg_replace('/' . preg_quote('[ALL-LOCATION]') . '/i', getByCountry($slug), $content);
                $content = preg_replace('/' . preg_quote('{ALL-LOCATION}') . '/i', getByCountry($slug), $content);

            } elseif ($townExist) {
                $content = preg_replace('/' . preg_quote('[NAME]') . '/i', $townExist['town_name'] ?? '', $content);
                $content = preg_replace('/' . preg_quote('{NAME}') . '/i', $townExist['town_name'] ?? '', $content);

                $content = preg_replace('/' . preg_quote('[NAME1]') . '/i', $townExist['town_name_option1'] ?? '', $content);
                $content = preg_replace('/' . preg_quote('{NAME1}') . '/i', $townExist['town_name_option1'] ?? '', $content);

                $content = preg_replace('/' . preg_quote('[NAME2]') . '/i', $townExist['town_name_option2'] ?? '', $content);
                $content = preg_replace('/' . preg_quote('{NAME2}') . '/i', $townExist['town_name_option2'] ?? '', $content);
                $content = preg_replace('/' . preg_quote('[ALL-LOCATION]') . '/i', getByTown($slug), $content);
                $content = preg_replace('/' . preg_quote('{ALL-LOCATION}') . '/i', getByTown($slug), $content);
                
                // Note: [town-unique1] through [town-unique5] shortcodes are handled via WordPress shortcode system
                // They are not processed here as they use the TownImages location detection method
            } else {
                if($host && $subdomain && strpos($host,$subdomain) === false){
                wp_redirect(site_url());
                exit;
            }
                $content = preg_replace('/' . preg_quote('[NAME]') . '/i', '', $content);
                $content = preg_replace('/' . preg_quote('{NAME}') . '/i', '', $content);

                $content = preg_replace('/' . preg_quote('[NAME1]') . '/i', '', $content);
                $content = preg_replace('/' . preg_quote('{NAME1}') . '/i', '', $content);

                $content = preg_replace('/' . preg_quote('[NAME2]') . '/i', '', $content);
                $content = preg_replace('/' . preg_quote('{NAME2}') . '/i', '', $content);

                $content = preg_replace('/' . preg_quote('[ALL-LOCATION]') . '/i', getByService($slug), $content);
                $content = preg_replace('/' . preg_quote('{ALL-LOCATION}') . '/i', getByService($slug), $content);
            }
            $content = preg_replace('/' . preg_quote('[ALL-COUNTY]') . '/i', getAllCounties(), $content);

            // Process word variations if available
            if (class_exists('MultiLocations_WordVariations')) {
                $content = MultiLocations_WordVariations::process_content($content);
            }

            return $content;

        } else {
            //404
        }

    } else {
        if ($countyExist) {
            $content = preg_replace('/' . preg_quote('[NAME]') . '/i', $countyExist['county_name'] ?? '', $content);
            $content = preg_replace('/' . preg_quote('{NAME}') . '/i', $countyExist['county_name'] ?? '', $content);

            $content = preg_replace('/' . preg_quote('[NAME1]') . '/i', $countyExist['county_name_option1'] ?? '', $content);
            $content = preg_replace('/' . preg_quote('{NAME1}') . '/i', $countyExist['county_name_option1'] ?? '', $content);

            $content = preg_replace('/' . preg_quote('[NAME2]') . '/i', $countyExist['county_name_option2'] ?? '', $content);
            $content = preg_replace('/' . preg_quote('{NAME2}') . '/i', $countyExist['county_name_option2'] ?? '', $content);

            $content = preg_replace('/' . preg_quote('{ALL-LOCATION}') . '/i', getByCounty(), $content);
            $content = preg_replace('/' . preg_quote('[ALL-LOCATION]') . '/i', getByCounty(), $content);
        } elseif ($countryExist) {

            $content = preg_replace('/' . preg_quote('[NAME]') . '/i', $countryExist['country_name'] ?? '', $content);
            $content = preg_replace('/' . preg_quote('{NAME}') . '/i', $countryExist['country_name'] ?? '', $content);

            $content = preg_replace('/' . preg_quote('[NAME1]') . '/i', $countryExist['country_name_option1'] ?? '', $content);
            $content = preg_replace('/' . preg_quote('{NAME1}') . '/i', $countryExist['country_name_option1'] ?? '', $content);

            $content = preg_replace('/' . preg_quote('[NAME2]') . '/i', $countryExist['country_name_option2'] ?? '', $content);
            $content = preg_replace('/' . preg_quote('{NAME2}') . '/i', $countryExist['country_name_option2'] ?? '', $content);

            $content = preg_replace('/' . preg_quote('[ALL-LOCATION]') . '/i', getByCountry($slug), $content);
            $content = preg_replace('/' . preg_quote('{ALL-LOCATION]') . '/i', getByCountry($slug), $content);
        } elseif ($townExist) {
            $content = preg_replace('/' . preg_quote('[NAME]') . '/i', $townExist['town_name'] ?? '', $content);
            $content = preg_replace('/' . preg_quote('{NAME}') . '/i', $townExist['town_name'] ?? '', $content);

            $content = preg_replace('/' . preg_quote('[NAME1]') . '/i', $townExist['town_name_option1'] ?? '', $content);
            $content = preg_replace('/' . preg_quote('{NAME1}') . '/i', $townExist['town_name_option1'] ?? '', $content);

            $content = preg_replace('/' . preg_quote('[NAME2]') . '/i', $townExist['town_name_option2'] ?? '', $content);
            $content = preg_replace('/' . preg_quote('{NAME2}') . '/i', $townExist['town_name_option2'] ?? '', $content);

            $content = preg_replace('/' . preg_quote('[ALL-LOCATION]') . '/i', getByTown($slug), $content);
            $content = preg_replace('/' . preg_quote('{ALL-LOCATION}') . '/i', getByTown($slug), $content);
        } else {
            if($host && $subdomain && strpos($host,$subdomain) === false){
                wp_redirect(site_url());
                exit;
            }
            $content = preg_replace('/' . preg_quote('[NAME]') . '/i', '', $content);
            $content = preg_replace('/' . preg_quote('{NAME}') . '/i', '', $content);

            $content = preg_replace('/' . preg_quote('[NAME1]') . '/i', '', $content);
            $content = preg_replace('/' . preg_quote('{NAME1}') . '/i', '', $content);

            $content = preg_replace('/' . preg_quote('[NAME2]') . '/i', '', $content);
            $content = preg_replace('/' . preg_quote('{NAME2}') . '/i', '', $content);

            $content = preg_replace('/' . preg_quote('[ALL-LOCATION]') . '/i', getByService(), $content);
            $content = preg_replace('/' . preg_quote('{ALL-LOCATION}') . '/i', getByService(), $content);
        }
        $content = preg_replace('/' . preg_quote('[ALL-COUNTY]') . '/i', getAllCounties(), $content);

        // Process word variations if available
        if (class_exists('MultiLocations_WordVariations')) {
            $content = MultiLocations_WordVariations::process_content($content);
        }

        return $content;
    }

}

function getByCountry($country_slug) {

    global $wpdb;
    
    // Use URL generator factory for location URLs
    if (!class_exists('MultiLocations_UrlGeneratorFactory')) {
        require_once plugin_dir_path(__FILE__) . 'url-generator-factory.php';
    }
    $url_generator = MultiLocations_UrlGeneratorFactory::create();
    
    $location = '';
    //gettting all countries first
    $countries = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$wpdb->prefix}mlocation_country WHERE slug = %s", sanitize_title($country_slug)), ARRAY_A);

    $country_url = $url_generator->generate_location_url($countries['slug'] ?? '', '', 'country');
    $location .= '<div class="location_list_heading">';
    $location .= ' <a rel="nofollow" href="' . esc_url($country_url) . '">' . ($countries['country_name'] ?? '') . '</a>';
    $location .= '</div>';
    $location .= '<ul>';
    $counties = $wpdb->get_results($wpdb->prepare("SELECT * FROM {$wpdb->prefix}mlocation_county WHERE country_id = %d", absint($countries['id'] ?? 0)), ARRAY_A);
    foreach ($counties as $county) {
        $county_url = $url_generator->generate_location_url($county['slug'] ?? '', '', 'county');
        $location .= '<li class="location_list"><a rel="nofollow" href="' . esc_url($county_url) . '">' . ($county['county_name'] ?? '') . '</a></li>';
    }
    $location .= '</ul>';

    return $location;
}

function getByCounty($county_slug) {
    global $wpdb;
    
    // Use URL generator factory for location URLs
    if (!class_exists('MultiLocations_UrlGeneratorFactory')) {
        require_once plugin_dir_path(__FILE__) . 'url-generator-factory.php';
    }
    $url_generator = MultiLocations_UrlGeneratorFactory::create();
    
    $county = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$wpdb->prefix}mlocation_county WHERE slug = %s", sanitize_title($county_slug)), ARRAY_A);

    $location = '';
    //gettting all countries first
    $countries = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$wpdb->prefix}mlocation_country WHERE id = %d", absint($county['country_id'] ?? 0)), ARRAY_A);

    $country_url = $url_generator->generate_location_url($countries['slug'] ?? '', '', 'country');
    $county_url = $url_generator->generate_location_url($county['slug'] ?? '', '', 'county');
    $location .= '<div class="location_list_heading">';
    $location .= '<a rel="nofollow" href="' . esc_url($country_url) . '">' . ($countries['country_name'] ?? '') . '</a> <a href="' . esc_url($county_url) . '">' . ($county['county_name'] ?? '') . '</a>';
    $location .= '</div>';
    $location .= "<ul>";
    $towns = $wpdb->get_results($wpdb->prepare("SELECT slug, town_name FROM {$wpdb->prefix}mlocation_town WHERE county_id = %d", absint($county['id'] ?? 0)), ARRAY_A);
    foreach ($towns as $town) {
        $town_url = $url_generator->generate_location_url($town['slug'] ?? '', '', 'town');
        $location .= '<li class="location_list"><a rel="nofollow" href="' . esc_url($town_url) . '">' . ($town['town_name'] ?? '') . '</a></li>';
    }
    $location .= "</ul>";

    return $location;
}

function getByService() {
    global $wpdb;
    
    // Use URL generator factory for location URLs
    if (!class_exists('MultiLocations_UrlGeneratorFactory')) {
        require_once plugin_dir_path(__FILE__) . 'url-generator-factory.php';
    }
    $url_generator = MultiLocations_UrlGeneratorFactory::create();
    
    $location = '';
    //gettting all countries first
    $countries = $wpdb->get_results("select *, mc.slug as country_slug, c.slug as county_slug from ".$wpdb->prefix."mlocation_country mc
join ".$wpdb->prefix."mlocation_county c
on c.country_id=mc.id", ARRAY_A);
    $countryArray = [];
    $temp = [];
    $countyArray = [];
    foreach($countries as $country) {
        if (!in_array($country['country_name'], $temp)) {
            $temp[] = $country['country_name'];
            $countryArray[] = $country;
        }
        $countyArray[$country['country_id']][] = $country;
    }

    foreach ($countryArray as $country) {
        $country_url = $url_generator->generate_location_url($country['country_slug'] ?? '', '', 'country');
        $location .= '<div class="location_list_heading">';
        $location .= ' <a rel="nofollow" href="' . esc_url($country_url) . '">' . ($country['country_name'] ?? '') . '</a>';
        $location .= '</div>';
        $location .= '<ul>';
        // $counties = $wpdb->get_results("select * from " . $wpdb->prefix . "mlocation_county where country_id='" . $country['id'] . "'", ARRAY_A);
        foreach ($countyArray[$country['country_id'] ?? 0] as $county) {
            $county_url = $url_generator->generate_location_url($county['county_slug'] ?? '', '', 'county');
            $location .= '<li class="location_list"><a rel="nofollow" href="' . esc_url($county_url) . '">' . ($county['county_name'] ?? '') . '</a></li>';
        }
        $location .= '</ul>';

    }
    return $location;
}

function getCountyByTownSlug($townslug) {
    global $wpdb;
    $towns = $wpdb->get_results("select t.*,c.*,t.town_name,t.slug as town_slug,c.slug as county_slug,t.id as town_id,c.id as county_id from " . $wpdb->prefix . "mlocation_town t join " . $wpdb->prefix . "mlocation_county c on c.id=t.county_id where t.slug like '%" . $townslug . "%'", ARRAY_A);
    return $towns;
}

function getByTown($town_slug) {
    global $wpdb;
    
    // Use URL generator factory for location URLs
    if (!class_exists('MultiLocations_UrlGeneratorFactory')) {
        require_once plugin_dir_path(__FILE__) . 'url-generator-factory.php';
    }
    $url_generator = MultiLocations_UrlGeneratorFactory::create();
    
    $location = '';
    //getting all counties in town
    $towns = getCountyByTownSlug($town_slug);

    foreach ($towns as $town) {
        //get the country name
        $Country = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$wpdb->prefix}mlocation_country WHERE id = %d", absint($town['country_id'] ?? 0)), ARRAY_A);

        $country_url = $url_generator->generate_location_url($Country['slug'] ?? '', '', 'country');
        $county_url = $url_generator->generate_location_url($town['county_slug'] ?? '', '', 'county');
        $location .= '<div class="location_list_heading">';
        $location .= '<a rel="nofollow" href="' . esc_url($country_url) . '">' . ($Country['country_name'] ?? '') . '</a>  <a href="' . esc_url($county_url) . '">' . ($town['county_name'] ?? '') . '</a>';
        $location .= '</div>';
        $location .= ' <ul>';
        //getttin all towns in the county
        $allTowns = $wpdb->get_results($wpdb->prepare("SELECT slug, town_name FROM {$wpdb->prefix}mlocation_town WHERE county_id = %d", absint($town['county_id'] ?? 0)), ARRAY_A);
        foreach ($allTowns as $alltown) {
            $town_url = $url_generator->generate_location_url($alltown['slug'] ?? '', '', 'town');
            $location .= '<li class="location_list"><a rel="nofollow" href="' . esc_url($town_url) . '">' . ($alltown['town_name'] ?? '') . '</a></li>';
        }
        $location .= ' </ul>';
        return $location;

    }

}