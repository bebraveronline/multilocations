<?php
// Include spinner functionality
require_once __DIR__ . '/../includes/intelligent-spinner.php';
// Elementor widgets are loaded from main plugin file for frontend access
class MultiLocations_Admin {
	public $towns_obj;
	public $counties_obj;
	public $countries_obj;
	public function __construct() {
		if (function_exists('ml_log')) {
			ml_log("MULTI LOCATIONS TEST: MultiLocations_Admin constructor called");
		}
		add_filter('set-screen-option', [__CLASS__, 'set_screen'], 10, 3);
		add_action('admin_menu', array($this, 'menu'));
		// Debug: Log all admin page loads
		add_action('admin_init', function() {
			if (isset($_GET['page']) && $_GET['page'] == 'edit-town') {
				if (function_exists('ml_log')) {
					ml_log("MULTI LOCATIONS TEST: admin_init detected edit-town page");
				}
			}
		});
		// SECURITY: Only allow authenticated admin users to access these functions
		add_action( 'wp_ajax_save_location_setting', array($this,'save_location_setting'));
		add_action( 'wp_ajax_uninstall_location', array($this, 'uninstall_location_ajax'));
		add_action( 'wp_ajax_install_location', array($this, 'install_location_ajax'));
		add_action( 'wp_ajax_clear_spinner_cache', array($this, 'clear_spinner_cache_ajax'));
		add_action( 'wp_ajax_get_cache_stats', array($this, 'get_cache_stats_ajax'));
		add_action( 'wp_ajax_preview_llms_txt', array($this, 'preview_llms_txt_ajax'));
		add_action( 'wp_ajax_regenerate_llms_txt', array($this, 'regenerate_llms_txt_ajax'));
		add_action( 'wp_ajax_generate_nginx_rules', array($this, 'generate_nginx_rules_ajax'));
		add_action( 'wp_ajax_ml_emergency_clear_cache', array($this, 'emergency_clear_cache_ajax'));
		add_action( 'wp_ajax_ml_fix_flat_urls', array($this,'ajax_fix_flat_urls'));
		add_action( 'wp_ajax_ml_regenerate_pages', array($this,'ajax_regenerate_pages'));
		add_action( 'wp_ajax_ml_run_diagnostics', array($this,'ajax_run_diagnostics'));
		add_action( 'wp_ajax_ml_fix_permalinks', array($this,'ajax_fix_permalinks'));
		// Register logger AJAX actions
		add_action( 'wp_ajax_ml_clear_logs', array($this, 'proxy_logger_ajax'));
		add_action( 'wp_ajax_ml_download_logs', array($this, 'proxy_logger_ajax'));
		add_action( 'wp_ajax_ml_toggle_logging', array($this, 'proxy_logger_ajax'));
		add_action( 'wp_ajax_ml_get_logs', array($this, 'proxy_logger_ajax'));
		// Central Management API AJAX actions
		add_action( 'wp_ajax_ml_test_central_connection', array($this, 'test_central_connection_ajax'));
		add_action( 'wp_ajax_ml_add_sample_traffic', array($this, 'add_sample_traffic_ajax'));
		// Traffic Statistics AJAX actions
		add_action( 'wp_ajax_ml_refresh_traffic_stats', array($this, 'refresh_traffic_stats_ajax'));
		add_action( 'wp_ajax_ml_reset_traffic_stats', array($this, 'reset_traffic_stats_ajax'));
		add_action( 'wp_ajax_ml_add_ip_whitelist', array($this, 'add_ip_whitelist_ajax'));
		add_action( 'wp_ajax_ml_remove_ip_whitelist', array($this, 'remove_ip_whitelist_ajax'));
		// Fix admin page titles to prevent strip_tags() null errors
		add_filter('admin_title', array($this, 'fix_admin_title'), 10, 2);
		// Add dashboard widget
		add_action('wp_dashboard_setup', array($this, 'add_dashboard_widgets'));
		// Service-specific content AJAX actions
		add_action('wp_ajax_load_service_content', array($this, 'load_service_content_ajax'));
	}
	/**
	 * Fix geocoding cron jobs that cause performance issues
	 */
	public function fix_geocoding_crons() {
		$results = array(
			'events_removed' => 0,
			'cron_entries_cleaned' => 0,
			'timestamps_found' => array(),
			'hooks_checked' => array(),
			'hooks_with_events' => array(),
			'hooks_without_events' => array(),
			'started' => current_time('mysql'),
			'completed' => false
		);
		// Check for multiple possible hook names (different plugin versions)
		$possible_hooks = array(
			'add_towns_location',
			'update_lat_lng',
			'multilocation_geocode',
			'location_geocoding',
		);
		foreach ($possible_hooks as $hook) {
			$results['hooks_checked'][] = $hook;
			// Check for scheduled events
			$scheduled_timestamp = wp_next_scheduled($hook);
			if ($scheduled_timestamp) {
				$results['timestamps_found'][] = array(
					'hook' => $hook,
					'timestamp' => $scheduled_timestamp,
					'human_time' => date('Y-m-d H:i:s', $scheduled_timestamp)
				);
				$results['hooks_with_events'][] = $hook;
				wp_unschedule_event($scheduled_timestamp, $hook);
				$results['events_removed']++;
			} else {
				$results['hooks_without_events'][] = $hook;
			}
			// Clear all instances of the hook (safety measure)
			wp_clear_scheduled_hook($hook);
		}
		// Clean up cron array manually for all possible hooks
		$cron_array = get_option('cron', array());
		foreach ($cron_array as $timestamp => $cron) {
			foreach ($possible_hooks as $hook) {
				if (isset($cron[$hook])) {
					unset($cron_array[$timestamp][$hook]);
					$results['cron_entries_cleaned']++;
				}
			}
			// If this timestamp has no other events, remove it entirely
			if (empty($cron_array[$timestamp])) {
				unset($cron_array[$timestamp]);
			}
		}
		if ($results['cron_entries_cleaned'] > 0) {
			update_option('cron', $cron_array);
		}
		// Clear object cache
		if (function_exists('wp_cache_flush')) {
			wp_cache_flush();
		}
		$results['completed'] = true;
		$results['completed_at'] = current_time('mysql');
		return $results;
	}
	/**
	 * Register the Menu.
	 */
	public function menu() {
		// Main unified page
		add_menu_page(
			__('Multi Locations', 'cqp'), 
			__('Multi Locations', 'cqp'), 
			'manage_options', 
			'location-settings', 
			array($this, 'settings_page'), 
			'dashicons-location-alt'
		);
		// Error Logs now integrated as tab in General Settings
		// Hidden pages for CRUD operations (no menu items)
		add_submenu_page(null, __('Add Country', 'cqp'), __('Add Country', 'cqp'), 'manage_options', 'add-country', array($this, 'addcountry'));
		add_submenu_page(null, __('Edit Country', 'cqp'), __('Edit Country', 'cqp'), 'manage_options', 'edit-country', array($this, 'editcountry'));
		add_submenu_page(null, __('Delete Country', 'cqp'), __('Delete Country', 'cqp'), 'manage_options', 'delete-country', array($this, 'deletecountry'));
		add_submenu_page(null, __('Upload Country', 'cqp'), __('Upload Country', 'cqp'), 'manage_options', 'upload-country', array($this, 'uploadcountry'));
		add_submenu_page(null, __('Add County', 'cqp'), __('Add County', 'cqp'), 'manage_options', 'add-county', array($this, 'addcounty'));
		add_submenu_page(null, __('Edit County', 'cqp'), __('Edit County', 'cqp'), 'manage_options', 'edit-county', array($this, 'editcounty'));
		add_submenu_page(null, __('Delete County', 'cqp'), __('Delete County', 'cqp'), 'manage_options', 'delete-county', array($this, 'deletecounty'));
		add_submenu_page(null, __('Upload County', 'cqp'), __('Upload County', 'cqp'), 'manage_options', 'upload-county', array($this, 'uploadcounty'));
		add_submenu_page(null, __('Add Town', 'cqp'), __('Add Town', 'cqp'), 'manage_options', 'add-town', array($this, 'addtown'));
		add_submenu_page(null, __('Edit Town', 'cqp'), __('Edit Town', 'cqp'), 'manage_options', 'edit-town', array($this, 'edittown'));
		if (function_exists('ml_log')) {
			ml_log("MULTI LOCATIONS TEST: edit-town menu registered with edittown function");
		}
		add_submenu_page(null, __('Delete Town', 'cqp'), __('Delete Town', 'cqp'), 'manage_options', 'delete-town', array($this, 'deletetowns'));
		add_submenu_page(null, __('Upload Town', 'cqp'), __('Upload Town', 'cqp'), 'manage_options', 'upload-town', array($this, 'uploadtown'));
		// Screen options for list tables  
		add_action("load-toplevel_page_location-settings", [$this, 'locations_screen_option']);
	}
	public function clear_spinner_cache_ajax()
	{
		// Security: Check nonce and capabilities
		if (!wp_verify_nonce($_POST['nonce'] ?? '', 'multilocation_nonce') || !current_user_can('manage_options')) {
		    wp_send_json_error('Security check failed');
		    return;
		}
		$options = array(
			'cache' => 0,
			'disableCache' => false
		);
		$spinner = new MultiLocations_IntelligentSpinner($options);
		$spinner->flush_cache();
		wp_send_json_success(array(
			'status' => true,
			'message' => 'Spinner cache cleared successfully'
		));
	}
	public function get_cache_stats_ajax()
	{
		// Security: Check nonce and capabilities
		if (!wp_verify_nonce($_POST['nonce'] ?? '', 'multilocation_nonce') || !current_user_can('manage_options')) {
		    wp_send_json_error('Security check failed');
		    return;
		}
		$options = array(
			'cache' => 0,
			'disableCache' => false
		);
		$spinner = new MultiLocations_IntelligentSpinner($options);
		$cache_info = $spinner->get_cache_info();
		wp_send_json_success($cache_info);
	}
	function install_location_ajax()
	{
	    // Security: Check nonce and capabilities
	    if (!wp_verify_nonce($_POST['nonce'] ?? '', 'multilocation_nonce') || !current_user_can('manage_options')) {
	        wp_send_json_error('Security check failed');
	        return;
	    }
	    // Security: Validate and sanitize input
	    $region = sanitize_text_field($_POST['region'] ?? '');
	    $country_id = absint($_POST['country_id'] ?? 0);
	    if (empty($region)) {
	        wp_send_json_error('Invalid region');
	        return;
	    }
	    // Security: Use prepared statement for SQLite
	    // Use WordPress plugin_dir_path() for consistent path calculation
	    $db_path = plugin_dir_path(dirname(__FILE__)) . 'locations/location.sqlite';
	    // Debug logging
	    if (!file_exists($db_path)) {
	        error_log("ERROR: SQLite database not found at: " . $db_path);
	        wp_send_json_error('Location database not found at: ' . $db_path);
	        return;
	    }
	    $db = new SQLite3($db_path);
	    $stmt = $db->prepare('SELECT * FROM location WHERE region = ? ORDER BY county');
	    $stmt->bindValue(1, $region, SQLITE3_TEXT);
	    $results = $stmt->execute();
	    // Count total results from SQLite first
	    $count_stmt = $db->prepare('SELECT COUNT(*) as total FROM location WHERE region = ?');
	    $count_stmt->bindValue(1, $region, SQLITE3_TEXT);
	    $count_result = $count_stmt->execute();
	    $total_locations = $count_result->fetchArray()['total'];
	    // install county
	    global $wpdb;
	    $countyArray = [];
	    $processed_counties = 0;
	    $processed_towns = 0;
	    // Get the specified country or fallback to automatic selection
	    if ($country_id > 0) {
	        $country = $wpdb->get_row(
	            $wpdb->prepare("SELECT * FROM {$wpdb->prefix}mlocation_country WHERE id = %d", $country_id), 
	            ARRAY_A
	        );
	    } else {
	        // Fallback: try common country names, then any available country
	        $country = $wpdb->get_row(
	            $wpdb->prepare(
	                "SELECT * FROM {$wpdb->prefix}mlocation_country WHERE country_name LIKE %s OR country_name LIKE %s OR country_name LIKE %s OR country_name LIKE %s LIMIT 1", 
	                '%england%', '%united kingdom%', '%uk%', '%northern ireland%'
	            ), 
	            ARRAY_A
	        );
	        if (!$country) {
	            $country = $wpdb->get_row("SELECT * FROM {$wpdb->prefix}mlocation_country LIMIT 1", ARRAY_A);
	        }
	    }
	    if (!$country) {
	        // Auto-create a default UK country if none exists
	        // Create default UK country
	        $default_country_data = array(
	            'country_name' => 'United Kingdom',
	            'country_name_option1' => 'UK',
	            'country_name_option2' => 'England',
	            'slug' => 'united-kingdom',
	            'longitude' => '-3.435973',  // Approximate center of UK
	            'latitude' => '55.378051',   // Approximate center of UK
	            'created' => current_time('mysql'),
	            'modified' => current_time('mysql')
	        );
	        $inserted = $wpdb->insert($wpdb->prefix . "mlocation_country", $default_country_data);
	        if ($inserted) {
	            $country_id = $wpdb->insert_id;
	            $country = $wpdb->get_row(
	                $wpdb->prepare("SELECT * FROM {$wpdb->prefix}mlocation_country WHERE id = %d", $country_id), 
	                ARRAY_A
	            );
	        } else {
	            wp_send_json_error('Failed to create default country. Database error: ' . $wpdb->last_error);
	            return;
	        }
	    }
	    while ($loc = $results->fetchArray()) {
	        if (!in_array($loc['county'], $countyArray)) {
	            $c_exist = $wpdb->get_row(
	                $wpdb->prepare("SELECT * FROM {$wpdb->prefix}mlocation_county WHERE county_name = %s", $loc['county']), 
	                ARRAY_A
	            );
	            if (!$c_exist) {
	                $countyArray[] = $loc['county']; // FIX: Use array append instead of overwrite
	                $insertArray = array(
	                    'county_name' => sanitize_text_field($loc['county']),
	                    'country_id' => absint($country['id']),
	                    'slug' => sanitize_title($loc['county']),
	                    'region' => sanitize_text_field($loc['region']),
	                    'longitude' => sanitize_text_field($loc['lon']),
	                    'latitude' => sanitize_text_field($loc['lat']),
	                    'created' => current_time('mysql'),
	                    // New page-related columns with defaults
	                    'page_id' => NULL,
	                    'page_slug' => NULL,
	                    'page_title' => NULL,
	                    'page_content' => NULL,
	                    'page_meta_title' => NULL,
	                    'page_meta_description' => NULL,
	                    'is_page_published' => 0,
	                    'page_created' => NULL,
	                    'page_template' => 'default',
	                    'auto_generate_pages' => 0
	                );
	                $wpdb->insert($wpdb->prefix . "mlocation_county", $insertArray);
	                $countyId = $wpdb->insert_id;
	                $processed_counties++;
	            } else {
					if (empty($c_exist['region'])) {
						//update with region
						$wpdb->update(
						    $wpdb->prefix."mlocation_county",
						    array('region' => sanitize_text_field($loc['region'])), 
						    array('id' => absint($c_exist['id']))
						);
					}
			        $countyId = absint($c_exist['id']);
			        $countyArray[] = $loc['county']; // FIX: Also add existing counties to array
	            }
	        } else {
	        	// Get the county ID for existing counties
	        	$c_exist = $wpdb->get_row(
	                $wpdb->prepare("SELECT * FROM {$wpdb->prefix}mlocation_county WHERE county_name = %s", $loc['county']), 
	                ARRAY_A
	            );
	            $countyId = absint($c_exist['id']);
	        }
	        $t_exist = $wpdb->get_row(
	            $wpdb->prepare("SELECT * FROM {$wpdb->prefix}mlocation_town WHERE town_name = %s", $loc['town']), 
	            ARRAY_A
	        );
	        if (!$t_exist) {
	            //inserting town
	            $insertTownArray = array(
	                'country_id' => absint($country['id']),
	                'county_id' => absint($countyId),
	                'town_name' => sanitize_text_field($loc['town']),
	                'longitude' => sanitize_text_field($loc['lon']),
	                'latitude' => sanitize_text_field($loc['lat']),
	                'slug' => sanitize_title($loc['town']),
	                'created' => current_time('mysql'),
	                // New page-related columns with defaults
	                'page_id' => NULL,
	                'page_slug' => NULL,
	                'page_title' => NULL,
	                'page_content' => NULL,
	                'page_meta_title' => NULL,
	                'page_meta_description' => NULL,
	                'is_page_published' => 0,
	                'page_created' => NULL,
	                'page_template' => 'default',
	                'auto_generate_pages' => 0
	            );
	            $wpdb->insert($wpdb->prefix."mlocation_town", $insertTownArray);
	            $processed_towns++;
	        } else {
	        }
	    }
	    $db->close();
	    wp_send_json_success("Locations installed successfully: $processed_counties counties, $processed_towns towns from $total_locations total locations");
	}
	function uninstall_location_ajax()
	{
	    // Security: Check nonce and capabilities
	    if (!wp_verify_nonce($_POST['nonce'] ?? '', 'multilocation_nonce') || !current_user_can('manage_options')) {
	        wp_send_json_error('Security check failed');
	        return;
	    }
	    // Security: Validate and sanitize input
	    $region = sanitize_text_field($_POST['region'] ?? '');
	    if (empty($region)) {
	        wp_send_json_error('Invalid region');
	        return;
	    }
	    global $wpdb;
	    $county = $wpdb->get_results(
	        $wpdb->prepare("SELECT * FROM {$wpdb->prefix}mlocation_county WHERE region = %s", $region), 
	        ARRAY_A
	    );
	    if ($county) {
	        foreach($county as $c) {
	            // Delete towns first (foreign key constraint)
	            $wpdb->delete(
	                $wpdb->prefix."mlocation_town", 
	                array('county_id' => absint($c['id'])),
	                array('%d')
	            );
	            // Delete county
	            $wpdb->delete(
	                $wpdb->prefix."mlocation_county", 
	                array('id' => absint($c['id'])),
	                array('%d')
	            );
	        }
	    }
	    wp_send_json_success('Locations uninstalled successfully');
	}
	public static function set_screen($status, $option, $value) {
		return $value;
	}
	/**
	 * Fix admin page titles to prevent strip_tags() null errors
	 */
	public function fix_admin_title($admin_title, $title) {
		// Ensure title is never null
		if ($title === null || $title === '') {
			$screen = get_current_screen();
			if ($screen && strpos($screen->id, 'multi-location') !== false) {
				switch ($screen->id) {
					case 'admin_page_add-country':
						$title = __('Add Country', 'cqp');
						break;
					case 'admin_page_edit-country':
						$title = __('Edit Country', 'cqp');
						break;
					case 'admin_page_add-county':
						$title = __('Add County', 'cqp');
						break;
					case 'admin_page_edit-county':
						$title = __('Edit County', 'cqp');
						break;
					case 'admin_page_add-town':
						$title = __('Add Town', 'cqp');
						break;
					case 'admin_page_edit-town':
						$title = __('Edit Town', 'cqp');
						break;
					default:
						$title = __('Multi Locations', 'cqp');
						break;
				}
			}
		}
		return $admin_title;
	}
	public function save_location_setting()
	{
		// Security: Check nonce and capabilities
		if (!wp_verify_nonce($_POST['nonce'] ?? '', 'multilocation_nonce') || !current_user_can('manage_options')) {
		    wp_send_json_error('Security check failed');
		    return;
		}
		// Security: Validate and sanitize inputs
		$array = array(
		    'cache_spin' => absint($_POST['cache_spin'] ?? 0),
		    'disableCache' => sanitize_text_field($_POST['disableCache'] ?? ''),
		    'blocked_user_agents' => sanitize_textarea_field($_POST['blocked_user_agents'] ?? ''),
		    'blocked_ai_agents' => sanitize_textarea_field($_POST['blocked_ai_agents'] ?? ''),
		    'ai_instructions' => sanitize_textarea_field($_POST['ai_instructions'] ?? ''),
		    'ai_priority_content' => sanitize_text_field($_POST['ai_priority_content'] ?? ''),
		    'ai_business_context' => sanitize_text_field($_POST['ai_business_context'] ?? ''),
		    'llms_enabled' => absint($_POST['llms_enabled'] ?? 0),
		    'llms_content_types' => sanitize_text_field($_POST['llms_content_types'] ?? ''),
		    'llms_max_posts' => absint($_POST['llms_max_posts'] ?? 50),
		    'llms_custom_urls' => sanitize_textarea_field($_POST['llms_custom_urls'] ?? ''),
		    'seo_plugin' => in_array($_POST['seo_plugin'] ?? '', ['none', 'yoast', 'rankmath']) ? $_POST['seo_plugin'] : 'none',
		    'location_mode' => in_array($_POST['location_mode'] ?? '', ['subdomain', 'page']) ? $_POST['location_mode'] : 'subdomain',
		    'google_analytics_id' => sanitize_text_field($_POST['google_analytics_id'] ?? '')
		);
		// Get old settings to check if mode changed
		$old_settings = get_option('multilocation_setting_option', array());
		$old_mode = $old_settings['location_mode'] ?? 'subdomain';
		$new_mode = $array['location_mode'];
		update_option('multilocation_setting_option', $array); // Don't serialize - WordPress handles this
		// If mode changed, flush rewrite rules for proper URL handling
		if ($old_mode !== $new_mode) {
		    if (class_exists('MultiLocations_PageUrlHandler')) {
		        MultiLocations_PageUrlHandler::flush_rewrite_rules();
		    }
		    wp_send_json_success('Settings saved successfully. URL mode changed - rewrite rules updated.');
		} else {
		    wp_send_json_success('Settings saved successfully');
		}
	}
	/**
	 * Screen options
	 */
	public function towns_screen_option() {
		$option = 'per_page';
		$args = [
			'label' => 'Towns',
			'default' => 10,
			'option' => 'towns_per_page',
		];
		add_screen_option($option, $args);
		$this->towns_obj = new MultiLocations_Towns();
	}
/**
 * Plugin settings page
 */
	public function list_towns_page() {
		// Clear any existing objects and initialize only towns
		$this->countries_obj = null;
		$this->counties_obj = null;
		$this->towns_obj = null;
		$this->towns_obj = new MultiLocations_Towns();
		?>
    <div class="towns-section">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px;">
            <h3><?php _e('Towns', 'cqp'); ?></h3>
            <div>
                <a href="<?php echo admin_url('admin.php?page=add-town'); ?>" class="button button-primary"><?php _e('Add New Town', 'cqp'); ?></a>
                <a href="<?php echo admin_url('admin.php?page=upload-town'); ?>" class="button button-secondary"><?php _e('Bulk Upload', 'cqp'); ?></a>
            </div>
        </div>
<?php
if (isset($_GET['deleted'])) {
			echo
			'<div class="updated notice">
    <p>' . __('Success! Town has been deleted.') . '</p>
  </div>';
		}
		?>
        <div id="poststuff">
            <div id="post-body" class="metabox-holder columns-2">
                <div id="post-body-content">
                    <div class="meta-box-sortables ui-sortable">
                        <form method="post">
                            <?php
							$this->towns_obj->prepare_items();
							$this->towns_obj->search_box('search', 'search_id');
							$this->towns_obj->display();?>
                        </form>
                    </div>
                </div>
            </div>
            <br class="clear">
        </div>
        <script>
            jQuery('.ewc-filter-cat').live('change', function(){
    var countyFilter = $(this).val();
    if( countyFilter != '' ){
        if(countyFilter=="all"){
            document.location.href = 'admin.php?page=towns';
        }else{
            document.location.href = 'admin.php?page=towns'+countyFilter;
        }
    }else{
    }
});
        </script>
    </div>
<?php
}
	/**
	 * Screen options
	 */
	public function counties_screen_option() {
		$option = 'per_page';
		$args = [
			'label' => 'Counties',
			'default' => 25,
			'option' => 'counties_per_page',
		];
		add_screen_option($option, $args);
		$this->counties_obj = new MultiLocations_Counties();
	}
	/**
	 * Plugin settings page
	 */
	public function list_counties_page() {
		// Clear any existing objects and initialize only counties
		$this->countries_obj = null;
		$this->counties_obj = null;
		$this->towns_obj = null;
		$this->counties_obj = new MultiLocations_Counties();
		?>
    <div class="counties-section">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px;">
            <h3><?php _e('Counties', 'cqp'); ?></h3>
            <div>
                <a href="<?php echo admin_url('admin.php?page=add-county'); ?>" class="button button-primary"><?php _e('Add New County', 'cqp'); ?></a>
                <a href="<?php echo admin_url('admin.php?page=upload-county'); ?>" class="button button-secondary"><?php _e('Bulk Upload', 'cqp'); ?></a>
            </div>
        </div>
<?php
if (isset($_GET['deleted'])) {
			echo
			'<div class="updated notice">
    <p>' . __('Success! Town has been deleted.') . '</p>
  </div>';
		}
		?>
        <div id="poststuff">
            <div id="post-body" class="metabox-holder columns-2">
                <div id="post-body-content">
                    <div class="meta-box-sortables ui-sortable">
                        <form method="post">
                            <?php
		$this->counties_obj->prepare_items();
		$this->counties_obj->search_box('search', 'search_id');
		$this->counties_obj->display();?>
                        </form>
                    </div>
                </div>
            </div>
            <br class="clear">
        </div>
        <script>
            jQuery('.ewc-filter-country').live('change', function(){
    var countryFilter = $(this).val();
    if( countryFilter != '' ){
        if(countryFilter=="all"){
            document.location.href = 'admin.php?page=list-county';
        }else{
            document.location.href = 'admin.php?page=list-county'+countryFilter;
        }
    }else{
    }
});
        </script>
    </div>
<?php
}
/**
 * Screen options
 */
	public function countries_screen_option() {
		$option = 'per_page';
		$args = [
			'label' => 'Countries',
			'default' => 25,
			'option' => 'countries_per_page',
		];
		add_screen_option($option, $args);
		$this->countries_obj = new MultiLocations_Countries();
	}
/**
 * Plugin settings page
 */
	public function list_countries_page() {
		// Clear any existing objects and initialize only countries
		$this->countries_obj = null;
		$this->counties_obj = null;
		$this->towns_obj = null;
		$this->countries_obj = new MultiLocations_Countries();
		// Debug
		if (!$this->countries_obj) {
			echo "ERROR: Countries object not created!";
			return;
		}
		?>
    <div class="countries-section">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px;">
            <h3><?php _e('Countries', 'cqp'); ?></h3>
            <div>
                <a href="<?php echo admin_url('admin.php?page=add-country'); ?>" class="button button-primary"><?php _e('Add New Country', 'cqp'); ?></a>
                <a href="<?php echo admin_url('admin.php?page=upload-country'); ?>" class="button button-secondary"><?php _e('Bulk Upload', 'cqp'); ?></a>
            </div>
        </div>
<?php
if (isset($_GET['deleted'])) {
			echo
			'<div class="updated notice">
    <p>' . __('Success! Country has been deleted.') . '</p>
  </div>';
		}
		?>
        <div id="poststuff">
            <div id="post-body" class="metabox-holder columns-2">
                <div id="post-body-content">
                    <div class="meta-box-sortables ui-sortable">
                        <form method="post">
                            <?php
		$this->countries_obj->prepare_items();
		$this->countries_obj->search_box('search', 'search_id');
		$this->countries_obj->display();?>
                        </form>
                    </div>
                </div>
            </div>
            <br class="clear">
        </div>
    </div>
<?php
}
	public function listcountries() {
		global $wpdb;
		$countries = $wpdb->get_results('SELECT * FROM  ' . $wpdb->prefix . 'mlocation_country', ARRAY_A);
		$data = array(
			'countries' => $countries,
		);
		echo MultiLocations_View::render('admin_listcountries', $data);
	}
	public function settings()
	{
		// Ensure database is up to date
		$this->ensure_database_updated();
		$data = array();
		$options = get_option('multilocation_setting_option', array());
		// Handle both serialized (old) and unserialized (new) formats
		if (is_string($options)) {
		    $options = unserialize($options);
		}
		// Security: Ensure options is an array and provide defaults
		if (!is_array($options)) {
		    $options = array();
		}
		$data['cache_spin'] = absint($options['cache_spin'] ?? 1);
		$data['disableCache'] = (($options['disableCache'] ?? false) === 'true' || ($options['disableCache'] ?? false) === true);
		$data['blocked_user_agents'] = sanitize_textarea_field($options['blocked_user_agents'] ?? '');
		$data['seo_plugin'] = sanitize_text_field($options['seo_plugin'] ?? 'none');
		echo MultiLocations_View::render('admin_settings', $data);
	}
	/**
	 * Ensure database tables are up to date
	 */
	private function ensure_database_updated() {
		global $wpdb;
		// Check if region column exists in mlocation_county table
		$column_exists = $wpdb->get_results($wpdb->prepare(
			"SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS 
			WHERE TABLE_SCHEMA = %s AND TABLE_NAME = %s AND COLUMN_NAME = 'region'",
			DB_NAME,
			$wpdb->prefix . 'mlocation_county'
		));
		if (empty($column_exists)) {
			// Add the missing region column
			$wpdb->query('ALTER TABLE '.$wpdb->prefix.'mlocation_county
			 add column region varchar(254) default NULL
			');
		}
	}
	/**
	 * Main admin page - shows overview/welcome screen
	 */
	public function main_dashboard() {
		?>
		<div class="wrap">
			<h1><?php _e('Multi Locations Dashboard', 'cqp'); ?></h1>
			<div class="dashboard-widgets-wrap">
				<div id="dashboard-widgets" class="metabox-holder">
					<div class="postbox-container" style="width: 49%; margin-right: 2%;">
						<div class="postbox">
							<h2 class="hndle"><span><?php _e('Location Management', 'cqp'); ?></span></h2>
							<div class="inside">
								<p><?php _e('Manage your countries, counties, and towns from one unified interface.', 'cqp'); ?></p>
								<p><a href="<?php echo admin_url('admin.php?page=location-settings&tab=locations'); ?>" class="button button-primary"><?php _e('Manage All Locations', 'cqp'); ?></a></p>
							</div>
						</div>
						<div class="postbox">
							<h2 class="hndle"><span><?php _e('Cache Management', 'cqp'); ?></span></h2>
							<div class="inside">
								<p><?php _e('Monitor and manage your spinner cache system.', 'cqp'); ?></p>
								<p><a href="<?php echo admin_url('admin.php?page=cache-management'); ?>" class="button button-primary"><?php _e('Manage Cache', 'cqp'); ?></a></p>
							</div>
						</div>
					</div>
					<div class="postbox-container" style="width: 49%;">
						<div class="postbox">
							<h2 class="hndle"><span><?php _e('Bot Blocking', 'cqp'); ?></span></h2>
							<div class="inside">
								<p><?php _e('Configure which bots are blocked from accessing your subdomains.', 'cqp'); ?></p>
								<p><a href="<?php echo admin_url('admin.php?page=bot-blocking'); ?>" class="button button-primary"><?php _e('Manage Bot Blocking', 'cqp'); ?></a></p>
							</div>
						</div>
						<div class="postbox">
							<h2 class="hndle"><span><?php _e('General Settings', 'cqp'); ?></span></h2>
							<div class="inside">
								<p><?php _e('Configure SEO plugin integration and other general settings.', 'cqp'); ?></p>
								<p><a href="<?php echo admin_url('admin.php?page=location-settings'); ?>" class="button button-secondary"><?php _e('General Settings', 'cqp'); ?></a></p>
							</div>
						</div>
					</div>
				</div>
			</div>
		</div>
		<?php
	}
	public function manage_locations_page() {
		$active_tab = $_GET['subtab'] ?? 'countries';
		?>
		<h2 class="nav-tab-wrapper">
			<a href="<?php echo admin_url('admin.php?page=location-settings&tab=locations&subtab=countries'); ?>" class="nav-tab <?php echo $active_tab == 'countries' ? 'nav-tab-active' : ''; ?>"><?php _e('Countries', 'cqp'); ?></a>
			<a href="<?php echo admin_url('admin.php?page=location-settings&tab=locations&subtab=counties'); ?>" class="nav-tab <?php echo $active_tab == 'counties' ? 'nav-tab-active' : ''; ?>"><?php _e('Counties', 'cqp'); ?></a>
			<a href="<?php echo admin_url('admin.php?page=location-settings&tab=locations&subtab=towns'); ?>" class="nav-tab <?php echo $active_tab == 'towns' ? 'nav-tab-active' : ''; ?>"><?php _e('Towns', 'cqp'); ?></a>
			<a href="<?php echo admin_url('admin.php?page=location-settings&tab=locations&subtab=custom-quick-pages'); ?>" class="nav-tab <?php echo $active_tab == 'custom-quick-pages' ? 'nav-tab-active' : ''; ?>"><?php _e('Custom Quick Pages', 'cqp'); ?></a>
		</h2>
		<?php
		switch($active_tab) {
			case 'counties':
				$this->list_counties_page();
				break;
			case 'towns':
				$this->list_towns_page();
				break;
			case 'custom-quick-pages':
				$this->list_custom_quick_pages();
				break;
			default:
				$this->list_countries_page();
				break;
		}
	}
	public function cache_management_page() {
		$data = $this->get_settings_data();
		// Ensure we have valid data
		if (!is_array($data)) {
			$data = array();
		}
		echo MultiLocations_View::render('cache_management', $data);
	}
	public function bot_blocking_page() {
		$data = $this->get_settings_data();
		// Ensure we have valid data
		if (!is_array($data)) {
			$data = array();
		}
		echo MultiLocations_View::render('bot_blocking', $data);
	}
	public function settings_page() {
		$data = $this->get_settings_data();
		// Ensure we have valid data
		if (!is_array($data)) {
			$data = array();
		}
		// Add admin object to data for use in views
		$data['admin'] = $this;
		echo MultiLocations_View::render('general_settings', $data);
	}
	/**
	 * Error Logs page
	 */
	public function error_logs_page() {
		$logger = MultiLocations_Logger::get_instance();
		$data = array(
			'logging_enabled' => $logger->is_logging_enabled(),
			'log_stats' => $logger->get_log_stats(),
			'admin_nonce' => wp_create_nonce('ml_admin_nonce')
		);
		echo MultiLocations_View::render('error_logs', $data);
	}
	/**
	 * Proxy method to delegate logger AJAX requests to the logger instance
	 */
	public function proxy_logger_ajax() {
		$logger = MultiLocations_Logger::get_instance();
		$action = $_POST['action'] ?? $_GET['action'] ?? '';
		switch ($action) {
			case 'ml_clear_logs':
				$logger->ajax_clear_logs();
				break;
			case 'ml_download_logs':
				$logger->ajax_download_logs();
				break;
			case 'ml_toggle_logging':
				$logger->ajax_toggle_logging();
				break;
			case 'ml_get_logs':
				$logger->ajax_get_logs();
				break;
			default:
				wp_die('Invalid action');
		}
	}
	private function get_settings_data() {
		// Ensure database is up to date
		$this->ensure_database_updated();
		$data = array();
		$options = get_option('multilocation_setting_option', array());
		// Handle both serialized (old) and unserialized (new) formats
		if (is_string($options) && !empty($options)) {
		    $unserialized = @unserialize($options);
		    if ($unserialized !== false) {
		        $options = $unserialized;
		    } else {
		        $options = array();
		    }
		}
		// Security: Ensure options is an array and provide defaults
		if (!is_array($options)) {
		    $options = array();
		}
		// Ensure all values are properly sanitized and never null
		$data['cache_spin'] = absint($options['cache_spin'] ?? 1);
		$data['disableCache'] = (($options['disableCache'] ?? false) === 'true' || ($options['disableCache'] ?? false) === true);
		$data['blocked_user_agents'] = sanitize_textarea_field($options['blocked_user_agents'] ?? '');
		$data['blocked_ai_agents'] = sanitize_textarea_field($options['blocked_ai_agents'] ?? '');
		$data['ai_instructions'] = sanitize_textarea_field($options['ai_instructions'] ?? '');
		$data['ai_priority_content'] = sanitize_text_field($options['ai_priority_content'] ?? '');
		$data['ai_business_context'] = sanitize_text_field($options['ai_business_context'] ?? '');
		$data['llms_enabled'] = absint($options['llms_enabled'] ?? 0);
		$data['llms_content_types'] = sanitize_text_field($options['llms_content_types'] ?? '');
		$data['llms_max_posts'] = absint($options['llms_max_posts'] ?? 50);
		$data['llms_custom_urls'] = sanitize_textarea_field($options['llms_custom_urls'] ?? '');
		$data['seo_plugin'] = sanitize_text_field($options['seo_plugin'] ?? 'none');
		// Double-check no null values
		foreach ($data as $key => $value) {
			if ($value === null) {
				$data[$key] = '';
			}
		}
		return $data;
	}
	public function locations_screen_option() {
		$main_tab = $_GET['tab'] ?? 'locations';
		// Only add screen options for the locations tab
		if ($main_tab == 'locations') {
			$option = 'per_page';
			$active_tab = $_GET['subtab'] ?? 'countries';
			// Add screen options based on active subtab
			switch($active_tab) {
				case 'counties':
					$args = [
						'label' => 'Counties', 
						'default' => 25,
						'option' => 'counties_per_page',
					];
					add_screen_option($option, $args);
					break;
				case 'towns':
					$args = [
						'label' => 'Towns',
						'default' => 25, 
						'option' => 'towns_per_page',
					];
					add_screen_option($option, $args);
					break;
				default: // countries
					$args = [
						'label' => 'Countries',
						'default' => 25,
						'option' => 'countries_per_page',
					];
					add_screen_option($option, $args);
					break;
			}
		}
	}
	public function listcounties() {
		global $wpdb;
		$id = absint($_GET['countryid'] ?? 0);
		if ($id > 0) {
			$counties = $wpdb->get_results(
			    $wpdb->prepare("SELECT * FROM {$wpdb->prefix}mlocation_county WHERE country_id = %d", $id), 
			    ARRAY_A
			);
		} else {
			$counties = $wpdb->get_results("SELECT * FROM {$wpdb->prefix}mlocation_county", ARRAY_A);
		}
		$country = $wpdb->get_results("SELECT * FROM {$wpdb->prefix}mlocation_country", ARRAY_A);
		$data = array(
			'counties' => $counties,
			'country' => $country,
			'countryid' => $id,
		);
		echo MultiLocations_View::render('admin_listcounties', $data);
	}
	public function listtowns() {
		global $wpdb;
		$countryid = absint($_GET['countryid'] ?? 0);
		$countyid = absint($_GET['countyid'] ?? 0);
		$where_conditions = array();
		$where_values = array();
		if ($countryid > 0) {
			$where_conditions[] = "country_id = %d";
			$where_values[] = $countryid;
		}
		if ($countyid > 0) {
			$where_conditions[] = "county_id = %d";
			$where_values[] = $countyid;
		}
		$query = "SELECT * FROM {$wpdb->prefix}mlocation_town";
		if (!empty($where_conditions)) {
			$query .= " WHERE " . implode(" AND ", $where_conditions);
			$towns = $wpdb->get_results($wpdb->prepare($query, $where_values), ARRAY_A);
		} else {
			$towns = $wpdb->get_results($query, ARRAY_A);
		}
		//get all counties
		$county = $wpdb->get_results("SELECT * FROM {$wpdb->prefix}mlocation_county", ARRAY_A);
		$data = array(
			'towns' => $towns,
			'county' => $county,
			'countyid' => $countyid,
		);
		echo MultiLocations_View::render('admin_listtowns', $data);
	}
	public function addimage() {
		//here at once, only upload the original image, & do the copy of this image for each town in cron as the system may hang here.
		global $wpdb;
		$query = "select * from " . $wpdb->prefix . "mlocation_town where 1=1";
		$towns = $wpdb->get_results($query, ARRAY_A);
		$table_name = "{$wpdb->prefix}mlocation_images";
		// $wpdb->query($wpdb->prepare("DELETE FROM  `$table_name` "));
		$customPagHTML = "";
		$query = "SELECT * FROM $table_name where parent_id IS NULL";
		$total_query = "SELECT COUNT(1) FROM ({$query}) AS combined_table";
		$total = $wpdb->get_var($total_query);
		$items_per_page = 20;
		$page = isset($_GET['cpage']) ? abs((int) $_GET['cpage']) : 1;
		$offset = ($page * $items_per_page) - $items_per_page;
		$images = $wpdb->get_results($query . " ORDER BY id DESC LIMIT {$offset}, {$items_per_page}");
		$totalPage = ceil($total / $items_per_page);
		if ($totalPage > 1) {
			$customPagHTML = '<div><span>Page ' . $page . ' of ' . $totalPage . '</span>' . paginate_links(array(
				'base' => add_query_arg('cpage', '%#%'),
				'format' => '',
				'prev_text' => __('&laquo;'),
				'next_text' => __('&raquo;'),
				'total' => $totalPage,
				'current' => $page,
			)) . '</div>';
		}
		// $images = $wpdb->get_results("select * from " . $wpdb->prefix . "mlocation_images where parent_id IS NULL limit 200", ARRAY_A);
		$data = array(
			'images' => $images,
			'towns' => $towns,
			"customPagHTML" => $customPagHTML,
		);
		if ($_FILES) {
			if ($_FILES['image']['name']) {
				// a single image will be uploaded at once for total number of towns
				if (!function_exists('wp_handle_upload')) {
					require_once ABSPATH . 'wp-admin/includes/file.php';
				}
				$upload_dir = wp_upload_dir();
				//upload original file first
				$firstuploadedfile = $_FILES['image'];
				$upload_overrides = array(
					'test_form' => false,
					'mimes' => array(
						'jpg|jpeg|jpe' => 'image/jpeg',
						'png' => 'image/png',
						'gif' => 'image/gif',
						'webp' => 'image/webp'
					)
				);
				$movefile = wp_handle_upload($firstuploadedfile, $upload_overrides);
				// Check for upload errors
				if (isset($movefile['error'])) {
					wp_die('Upload failed: ' . esc_html($movefile['error']));
				}
				$file_data['town_id'] = '0';
				$file_data['file_name'] = sanitize_file_name(basename($movefile['file']));
				$file_data['file_path'] = esc_url_raw($movefile['url']);
				$file_data['created'] = date('Y-m-d H:i:s');
				$file_data['file_title'] = sanitize_text_field($_POST['img_title'] ?? '');
				$file_data['file_description'] = sanitize_textarea_field($_POST['img_description'] ?? '');
				$file_data['status'] = '0';
				$wpdb->insert($wpdb->prefix . "mlocation_images", $file_data);
			}
			$this->addMessage('Image added successfully');
			$this->redirectUrl(get_bloginfo('wpurl') . '/wp-admin/admin.php?page=add-images');
		}
		if (isset($_POST['del_image'])) {
			// Security: Validate nonce, input and check capabilities
			if (!current_user_can('manage_options')) {
			    wp_die('Unauthorized');
			}
			if (!wp_verify_nonce($_POST['_wpnonce'], 'delete_image')) {
			    wp_die('Nonce verification failed');
			}
			global $wpdb;
			$imageId = absint($_POST['del_image']);
			if ($imageId > 0) {
				$wpdb->delete($wpdb->prefix . "mlocation_images", array('id' => $imageId), array('%d'));
				$wpdb->delete($wpdb->prefix . "mlocation_images", array('parent_id' => $imageId), array('%d'));
			}
		}
		if (isset($_POST['update_image'])) {
			// Security: Validate nonce, input and check capabilities
			if (!current_user_can('manage_options')) {
			    wp_die('Unauthorized');
			}
			if (!wp_verify_nonce($_POST['_wpnonce'], 'update_image')) {
			    wp_die('Nonce verification failed');
			}
			global $wpdb;
			$imageId = absint($_POST['update_image']);
			if ($imageId <= 0) {
			    return;
			}
			$dat = array(
			    'file_title' => sanitize_text_field($_POST['image_title'] ?? ''),
			    'file_description' => sanitize_textarea_field($_POST['image_desc'] ?? '')
			);
			//delete its copy images, as they will be auto generated as a copy of this original image with its updated title if user opens page with that town
			$fileName = sanitize_text_field($_POST['file_name'] ?? '');
			$tempDirectory = wp_upload_dir();
			$dir = $tempDirectory['path'];
			//Security: Safely unlink images with path validation
			$upload_dir = wp_upload_dir();
			$safe_dir = $upload_dir['path'];
			// Security: Validate fileName to prevent path traversal
			$fileName = basename(sanitize_file_name($fileName));
			if (empty($fileName)) {
			    error_log('Multi Locations: Invalid filename for image cleanup');
			    return;
			}
			$countries = $wpdb->get_results("SELECT country_name FROM {$wpdb->prefix}mlocation_country", ARRAY_A);
			foreach ($countries as $value) {
				$safe_filename = sanitize_file_name($value['country_name'] . "-" . $fileName);
				$file_path = $safe_dir . '/' . $safe_filename;
				// Security: Ensure file is within upload directory
				if (strpos(realpath($file_path), realpath($safe_dir)) === 0 && file_exists($file_path)) {
					unlink($file_path);
				}
			}
			$counties = $wpdb->get_results("SELECT county_name FROM {$wpdb->prefix}mlocation_county", ARRAY_A);
			foreach ($counties as $value) {
				$safe_filename = sanitize_file_name($value['county_name'] . "-" . $fileName);
				$file_path = $safe_dir . '/' . $safe_filename;
				if (strpos(realpath($file_path), realpath($safe_dir)) === 0 && file_exists($file_path)) {
					unlink($file_path);
				}
			}
			$towns = $wpdb->get_results("SELECT town_name FROM {$wpdb->prefix}mlocation_town", ARRAY_A);
			foreach ($towns as $value) {
				$safe_filename = sanitize_file_name($value['town_name'] . "-" . $fileName);
				$file_path = $safe_dir . '/' . $safe_filename;
				if (strpos(realpath($file_path), realpath($safe_dir)) === 0 && file_exists($file_path)) {
					unlink($file_path);
				}
			}
			$wpdb->delete($wpdb->prefix . "mlocation_images", array('parent_id' => $imageId), array('%d'));
			$wpdb->update($wpdb->prefix . "mlocation_images", $dat, array('id' => $imageId), null, array('%d'));
		}
		echo MultiLocations_View::render('admin_addimage', $data);
	}
	public function deletetowns() {
		global $wpdb;
		$townId = absint($_GET['townid'] ?? 0);
		if ($townId > 0) {
			$wpdb->delete($wpdb->prefix . "mlocation_images", array('town_id' => $townId));
			$wpdb->delete($wpdb->prefix . "mlocation_town", array('id' => $townId));
			$this->addMessage('Town is deleted successfully');
		}
		$this->redirectUrl(get_bloginfo('wpurl') . '/wp-admin/admin.php?page=location-settings&tab=locations&subtab=towns');
	}
	public function deletecounty() {
		global $wpdb;
		$countyId = absint($_GET['countyid'] ?? 0);
		if ($countyId > 0) {
			$wpdb->delete($wpdb->prefix . "mlocation_images", array('county_id' => $countyId));
			$wpdb->delete($wpdb->prefix . "mlocation_county", array('id' => $countyId));
			$this->addMessage('County is deleted successfully');
		}
		$this->redirectUrl(get_bloginfo('wpurl') . '/wp-admin/admin.php?page=location-settings&tab=locations&subtab=counties');
	}
	public function deletecountry() {
		global $wpdb;
		$countryId = absint($_GET['countryid'] ?? 0);
		if ($countryId > 0) {
			$wpdb->delete($wpdb->prefix . "mlocation_country", array('id' => $countryId));
			$this->addMessage('Country is deleted successfully');
		}
		$this->redirectUrl(get_bloginfo('wpurl') . '/wp-admin/admin.php?page=location-settings&tab=locations&subtab=countries');
	}
	public function uploadcounty() {
		global $wpdb;
		if (isset($_POST['action']) && $_POST['action'] == 'upload') {
			// Verify nonce for security
			if (!wp_verify_nonce($_POST['_wpnonce'] ?? '', 'upload_county_csv')) {
				wp_die('Security check failed');
			}
			// Check user capabilities
			if (!current_user_can('manage_options')) {
				wp_die('Insufficient permissions');
			}
			// Enhanced file validation
			if (!isset($_FILES['upload_county']) || $_FILES['upload_county']['error'] !== UPLOAD_ERR_OK) {
				wp_die('File upload error');
			}
			$file = $_FILES['upload_county'];
			// Validate file extension
			$allowed_extensions = array('csv');
			$file_extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
			if (!in_array($file_extension, $allowed_extensions)) {
				wp_die('Only CSV files are allowed');
			}
			// Validate MIME type
			$allowed_mime_types = array('text/csv', 'text/plain', 'application/csv');
			if (!in_array($file['type'], $allowed_mime_types)) {
				wp_die('Invalid file type');
			}
			// Validate file size (max 5MB)
			if ($file['size'] > 5 * 1024 * 1024) {
				wp_die('File too large (max 5MB)');
			}
			// Validate temporary file exists and is readable
			if (!is_uploaded_file($file['tmp_name']) || !is_readable($file['tmp_name'])) {
				wp_die('Invalid upload file');
			}
			///////////////////////////////////////////
			if (($handle = fopen($file['tmp_name'], "r")) !== FALSE) {
				$i = 1;
				while (($csv_data = fgetcsv($handle, 1000, ",")) !== FALSE) {
					if ($i == 1) {
						$i++;
						continue;
					}
					$country_id = $county_name = $name1 = $name2 = $county_name_slug = "";
					$image = '';
					$image_name = '';
					$image_desc = '';
					foreach ($csv_data as $key => $value) {
						if ($key == 0) {
							$country_id = $value;
						}
						if ($key == 1) {
							$county_name = $value;
							$county_name_slug = sanitize_title(strtolower($county_name));
						}
						if ($key == 2) {
							$name1 = $value;
						}
						if ($key == 3) {
							$name2 = $value;
						}
						if ($key == 4) {
							$image_name = $value;
						}
						if ($key == 5) {
							$image = $value;
						}
						if ($key == 6) {
							$image_desc = $value;
						}
					}
					//check if the county exist
					$countyExist = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$wpdb->prefix}mlocation_county WHERE slug = %s", $county_name_slug), ARRAY_A);
					$data = [];
							if (!$countyExist) {
								$data['county_name'] = $county_name;
								$data['slug'] = sanitize_title(strtolower($county_name));
								$data['country_id'] = $country_id;
								$data['created'] = date("Y-m-d H:i:s");
								$data['latitude'] = "";
								$data['longitude'] = "";
								$data['county_name_option1'] = $name1;
								$data['county_name_option2'] = $name2;
								$wpdb->insert($wpdb->prefix . "mlocation_county", $data);
								$countyId = $wpdb->insert_id;
							} else {
								$data['county_name_option1'] = $name1;
								$data['county_name_option2'] = $name2;
								$wpdb->update($wpdb->prefix . "mlocation_county", $data, array('slug' => $county_name_slug));
								$countyId = $countyExist['id'];
							}
							if ($image != '') {
								$imagedata['county_id'] = $countyId;
								$imagedata['file_name'] = $image_name;
								$imagedata['file_path'] = $image;
								$imagedata['file_description'] = $image_desc;
								$imagedata['created'] = date('Y-m-d H:i:s');
								$wpdb->insert($wpdb->prefix."mlocation_images", $imagedata);
							}
					$i++;
				}
				fclose($handle);
			}
			///////////////////////////////////////////
			$this->addMessage('County has been added successfuly');
			$this->redirectUrl(get_bloginfo('wpurl') . '/wp-admin/admin.php?page=location-settings&tab=locations&subtab=counties');
		} else {
			echo MultiLocations_View::render('admin_uploadcounty');
		}
	}
	public function uploadcountry() {
		global $wpdb;
		if (isset($_POST['action']) && $_POST['action'] == 'upload' && ($_FILES['upload_country']['type'] == 'text/csv' || $_FILES['upload_country']['type'] == 'application/vnd.ms-excel')) {
			// Verify nonce for security
			if (!wp_verify_nonce($_POST['_wpnonce'] ?? '', 'upload_country_csv')) {
				wp_die('Security check failed');
			}
			// Check user capabilities
			if (!current_user_can('manage_options')) {
				wp_die('Insufficient permissions');
			}
			///////////////////////////////////////////
			if (($handle = fopen($_FILES['upload_country']['tmp_name'], "r")) !== FALSE) {
				$i = 1;
				while (($csv_data = fgetcsv($handle, 1000, ",")) !== FALSE) {
					if ($i == 1) {
						$i++;
						continue;
					}
					$county_name = $name1 = $longitude = $latitude =  $name2 = $country_name_slug = "";
					foreach ($csv_data as $key => $value) {
						if ($key == 0) {
							$country_name = $value;
							$country_name_slug = sanitize_title(strtolower($value));
						}
						if ($key == 1) {
							$longitude = $value;
						}
						if ($key == 2) {
							$latitude = $value;
						}
						if ($key == 3) {
							$name1 = $value;
						}
						if ($key == 4) {
							$name2 = $value;
						}
					}
					//check if the county exist
					$countryExist = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$wpdb->prefix}mlocation_country WHERE slug = %s", $country_name_slug), ARRAY_A);
					$data = [];
							if (!$countryExist) {
								$data['country_name'] = $country_name;
								$data['slug'] = sanitize_title(strtolower($country_name));
								$data['created'] = date("Y-m-d H:i:s");
								$data['longitude'] = $longitude;
								$data['latitude'] = $latitude;
								$data['country_name_option1'] = $name2;
								$data['country_name_option2'] = $name2;
								$wpdb->insert($wpdb->prefix . "mlocation_country", $data);
							} else {
								$data['country_name'] = $country_name;
								$data['slug'] = sanitize_title(strtolower($country_name));
								$data['longitude'] = $longitude;
								$data['latitude'] = $latitude;
								$data['country_name_option1'] = $name1;
								$data['country_name_option2'] = $name2;
								$data['modified'] = date('Y-m-d H:i:s');
								$wpdb->update($wpdb->prefix . "mlocation_country", $data, array('slug' => $country_name_slug));
							}
					$i++;
				}
				fclose($handle);
			}
			///////////////////////////////////////////
			$this->addMessage('Country has been added successfuly');
			$this->redirectUrl(get_bloginfo('wpurl') . '/wp-admin/admin.php?page=location-settings&tab=locations&subtab=countries');
		} else {
			echo MultiLocations_View::render('admin_uploadcountry');
		}
	}
	public function uploadtown() {
		global $wpdb;
		if (isset($_POST['action']) && $_POST['action'] == 'upload' && ($_FILES['upload_town']['type'] == 'text/csv' || $_FILES['upload_town']['type'] == 'application/vnd.ms-excel')) {
			// Verify nonce for security
			if (!wp_verify_nonce($_POST['_wpnonce'] ?? '', 'upload_town_csv')) {
				wp_die('Security check failed');
			}
			// Check user capabilities
			if (!current_user_can('manage_options')) {
				wp_die('Insufficient permissions');
			}
			///////////////////////////////////////////
			if (($handle = fopen($_FILES['upload_town']['tmp_name'], "r")) !== FALSE) {
				$i = 1;
				while (($csv_data = fgetcsv($handle, 1000, ",")) !== FALSE) {
					if ($i == 1) {
						$i++;
						continue;
					}
					$image = $image_desc = $county_name = $name1 = $name2 = $town_name = $town_name_slug = "";
					$image_name = "";
					$latitude = '';
					$longitude = '';
                    // print_r($csv_data);
                    // die();
					foreach ($csv_data as $key => $value) {
						if ($key == 0) {
							$country_id = $value;
						}
						if ($key == 1) {
							$county_name = $value;
						}
						if ($key == 2) {
							$town_name = $value;
							//check if the town exist by slug
							$town_name_slug = sanitize_title(strtolower($town_name));
						}
						if ($key == 3) {
							$name1 = $value;
						}
						if ($key == 4) {
							$name2 = $value;
						}
						if ($key == 5) {
							$latitude = $value;
						}
						if ($key == 6) {
							$longitude = $value;
						}
						if ($key == 7) {
							$image_name = $value;
						}
						if ($key == 8) {
							$image = $value;
						}
						if ($key == 9) {
							$image_desc = $value;
						}
					}
					$townExist = $wpdb->get_row("select * from " . $wpdb->prefix . "mlocation_town where slug = '" . $town_name_slug . "'", ARRAY_A);
							if (!$townExist) {
								$data['town_name'] = $town_name;
								$data['slug'] = sanitize_title(strtolower($town_name));
								$data['created'] = date("Y-m-d H:i:s");
								//get county from name
								$county = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$wpdb->prefix}mlocation_county WHERE county_name = %s", $county_name), ARRAY_A);
								// $data['county_id'] = $county['id'];
								$data['county_id'] = $county['id'];
								$data['country_id'] = $country_id;
								$data['town_name_option1'] = $name1;
								$data['town_name_option2'] = $name2;
								$data['latitude'] = $latitude;
								$data['longitude'] = $longitude;
								$va = $wpdb->insert($wpdb->prefix . "mlocation_town", $data);
								$townId = $wpdb->insert_id;
							} else {
								$data['town_name_option1'] = $name1;
								$data['town_name_option2'] = $name2;
								$data['latitude'] = $latitude;
								$data['longitude'] = $longitude;
								$wpdb->update($wpdb->prefix . "mlocation_town", $data, array('slug' => $town_name_slug ));
								$townId = $townExist['id'];
							}
							//inserting image
							if ($image != '') {
								$imagedata['town_id'] = $townId;
								$imagedata['file_name'] = $image_name;
								$imagedata['file_path'] = $image;
								$imagedata['file_description'] = $image_desc;
								$imagedata['created'] = date('Y-m-d H:i:s');
								$wpdb->insert($wpdb->prefix."mlocation_images", $imagedata);
							}
					$i++;
				}
				fclose($handle);
			}
			///////////////////////////////////////////
			/*move_uploaded_file($_FILES['upload_town']['tmp_name'], '../temp/town.csv');
	            $result_csv = $this->import_csv('../temp/town.csv');
	            foreach ($result_csv as $key => $csv) {
	                //check if the town exist
	                $townExist = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$wpdb->prefix}mlocation_town WHERE town_name = %s", $csv['TOWN']), ARRAY_A);
	                if (!$townExist) {
	                    $data['town_name']  = $csv['TOWN'];
	                    $data['slug']       = sanitize_title(strtolower($csv['TOWN']));
	                    $data['country_id'] = $csv['COUNTRY_ID'];
	                    //get county from name
	                    $county = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$wpdb->prefix}mlocation_county WHERE county_name = %s", $csv['COUNTY']), ARRAY_A);
	                    $data['county_id'] = $county['id'];
	                    $wpdb->insert($wpdb->prefix . "mlocation_town", $data);
	                }
	            }
*/
			$this->addMessage('Towns has been added successfuly');
			$this->redirectUrl(get_bloginfo('wpurl') . '/wp-admin/admin.php?page=location-settings&tab=locations&subtab=towns');
		} else {
			echo MultiLocations_View::render('admin_uploadtown');
		}
	}
	public function addcounty() {
		global $wpdb;
		if (isset($_POST['action']) && $_POST['action'] == 'add') {
			// Verify nonce for security
			if (!wp_verify_nonce($_POST['_wpnonce'] ?? '', 'add_county')) {
				wp_die('Security check failed');
			}
			// Check user capabilities
			if (!current_user_can('manage_options')) {
				wp_die('Insufficient permissions');
			}
			// Security: Sanitize all POST inputs
			$county_name = sanitize_text_field($_POST['county_name'] ?? '');
			$data['county_name'] = $county_name;
			$data['county_name_option1'] = sanitize_text_field($_POST['county_name_option1'] ?? '');
			$data['county_name_option2'] = sanitize_text_field($_POST['county_name_option2'] ?? '');
			$data['country_id'] = absint($_POST['country_id'] ?? 0);
			$data['latitude'] = sanitize_text_field($_POST['latitude'] ?? '');
			$data['longitude'] = sanitize_text_field($_POST['longitude'] ?? '');
			$data['slug'] = sanitize_title(strtolower($county_name));
			$data['created'] = current_time('mysql');
			$wpdb->insert($wpdb->prefix . "mlocation_county", $data);
			$county_id = $wpdb->insert_id;
			if ($_FILES['images']['name'][0] != null) {
				//save location images
				if (!function_exists('wp_handle_upload')) {
					require_once ABSPATH . 'wp-admin/includes/file.php';
				}
				foreach ($_FILES['images']['name'] as $key => $file) {
					$uploadedfile = ['name' => $_FILES['images']['name'][$key],
						'type' => $_FILES['images']['type'][$key],
						'tmp_name' => $_FILES['images']['tmp_name'][$key],
						'error' => $_FILES['images']['error'][$key],
						'size' => $_FILES['images']['size'][$key],
					];
					$upload_overrides = array('test_form' => false);
					$movefile = wp_handle_upload($uploadedfile, $upload_overrides);
					if ($movefile && !isset($movefile['error'])) {
						// File uploaded successfully
						// var_dump( $movefile );
					} else {
						// Log error instead of displaying it
						error_log('Multi Locations: File upload error - ' . $movefile['error']);
					}
					// GPS metadata embedding removed for security and performance
					$file_data['county_id'] = $county_id;
					$file_data['file_name'] = $file;
					$file_data['file_path'] = $movefile['url'];
					$file_data['file_description'] = sanitize_textarea_field($_POST['img_description'] ?? '');
					$file_data['created'] = date('Y-m-d H:i:s');
					$wpdb->insert($wpdb->prefix . "mlocation_images", $file_data);
				}
			}
			$this->addMessage('County added successfully');
			$this->redirectUrl(get_bloginfo('wpurl') . '/wp-admin/admin.php?page=location-settings&tab=locations&subtab=counties');
		} else {
			$countries = $wpdb->get_results("select * from " . $wpdb->prefix . "mlocation_country", ARRAY_A);
			echo MultiLocations_View::render('admin_addcounty', array('countries' => $countries));
		}
	}
	public function addcountry() {
		global $wpdb, $title;
		// Set page title to prevent null value issues
		$title = __('Add Country', 'cqp');
		if (isset($_POST['action']) && $_POST['action'] == 'add') {
			// Verify nonce for security
			if (!wp_verify_nonce($_POST['_wpnonce'] ?? '', 'add_country')) {
				wp_die('Security check failed');
			}
			// Check user capabilities
			if (!current_user_can('manage_options')) {
				wp_die('Insufficient permissions');
			}
			// Security: Sanitize all POST inputs
			$country_name = sanitize_text_field($_POST['country_name'] ?? '');
			$data['country_name'] = $country_name;
			$data['country_name_option1'] = sanitize_text_field($_POST['country_name_option1'] ?? '');
			$data['country_name_option2'] = sanitize_text_field($_POST['country_name_option2'] ?? '');
			$data['slug'] = sanitize_title(strtolower($country_name));
			$data['created'] = current_time('mysql');
			$wpdb->insert($wpdb->prefix . "mlocation_country", $data);
			$this->addMessage('Country added successfully');
			$this->redirectUrl(get_bloginfo('wpurl') . '/wp-admin/admin.php?page=location-settings&tab=locations&subtab=countries');
		} else {
			echo MultiLocations_View::render('admin_addcountry');
		}
	}
	public function addtown() {
		global $wpdb;
		if (isset($_POST['action']) && $_POST['action'] == 'add') {
			// Verify nonce for security
			if (!wp_verify_nonce($_POST['_wpnonce'] ?? '', 'add_town')) {
				wp_die('Security check failed');
			}
			// Check user capabilities
			if (!current_user_can('manage_options')) {
				wp_die('Insufficient permissions');
			}
			// Security: Sanitize all POST inputs
			$town_name = sanitize_text_field($_POST['town_name'] ?? '');
			$data['town_name'] = $town_name;
			$data['town_name_option1'] = sanitize_text_field($_POST['town_name_option1'] ?? '');
			$data['town_name_option2'] = sanitize_text_field($_POST['town_name_option2'] ?? '');
			$data['country_id'] = absint($_POST['country_id'] ?? 0);
			$data['county_id'] = absint($_POST['county_id'] ?? 0);
			$data['latitude'] = sanitize_text_field($_POST['latitude'] ?? '');
			$data['longitude'] = sanitize_text_field($_POST['longitude'] ?? '');
			$data['slug'] = sanitize_title(strtolower($town_name));
			$data['created'] = current_time('mysql');
			// Check table structure and repair if needed
			$table_name = $wpdb->prefix . "mlocation_town";
			$table_exists = $wpdb->get_var("SHOW TABLES LIKE '$table_name'");
			if (!$table_exists) {
				$this->addMessage('ERROR: Database table does not exist on live server. Please run plugin activation.', 'error');
				return;
			}
			// Check if required columns exist
			$columns = $wpdb->get_results("SHOW COLUMNS FROM {$table_name}");
			$column_names = array();
			foreach ($columns as $column) {
				$column_names[] = $column->Field;
			}
			// Add missing columns if they don't exist
			$required_columns = array(
				'country_id' => 'int(11) DEFAULT NULL',
				'county_id' => 'int(11) DEFAULT NULL',
				'town_name_option1' => 'varchar(255) DEFAULT NULL',
				'town_name_option2' => 'varchar(255) DEFAULT NULL',
				'latitude' => 'varchar(100) DEFAULT NULL',
				'longitude' => 'varchar(100) DEFAULT NULL',
				'slug' => 'varchar(255) DEFAULT NULL',
				'created' => 'datetime DEFAULT NULL'
			);
			$columns_added = 0;
			foreach ($required_columns as $column_name => $column_def) {
				if (!in_array($column_name, $column_names)) {
					$wpdb->query("ALTER TABLE {$table_name} ADD COLUMN {$column_name} {$column_def}");
					$columns_added++;
				}
			}
			if ($columns_added > 0) {
				$this->addMessage("Database updated: Added {$columns_added} missing columns to towns table.", 'updated');
			}
			$result = $wpdb->insert($table_name, $data);
			$town_id = $wpdb->insert_id;
			//save location images
			if ($_FILES['images']['name'][0] != null) {
				if (!function_exists('wp_handle_upload')) {
					require_once ABSPATH . 'wp-admin/includes/file.php';
				}
				foreach ($_FILES['images']['name'] as $key => $file) {
					$uploadedfile = ['name' => $_FILES['images']['name'][$key],
						'type' => $_FILES['images']['type'][$key],
						'tmp_name' => $_FILES['images']['tmp_name'][$key],
						'error' => $_FILES['images']['error'][$key],
						'size' => $_FILES['images']['size'][$key],
					];
					$upload_overrides = array('test_form' => false);
					$movefile = wp_handle_upload($uploadedfile, $upload_overrides);
					if ($movefile && !isset($movefile['error'])) {
						// File uploaded successfully
					} else {
						// Log error instead of displaying it
						error_log('Multi Locations: File upload error - ' . $movefile['error']);
					}
					// GPS metadata embedding removed for security and performance
					$file_data['town_id'] = $town_id;
					$file_data['file_name'] = $file;
					$file_data['file_path'] = $movefile['url'];
					$file_data['file_description'] = sanitize_textarea_field($_POST['img_description'] ?? '');
					$file_data['status'] = 1;
					$file_data['created'] = date('Y-m-d H:i:s');
					$wpdb->insert($wpdb->prefix . "mlocation_images", $file_data);
				}
			}
			if ($result !== false && $town_id > 0) {
				$this->addMessage('Town added successfully (ID: ' . $town_id . ')');
			} else {
				$this->addMessage('ERROR: Town was not saved to database. Error: ' . $wpdb->last_error, 'error');
			}
			$this->redirectUrl(get_bloginfo('wpurl') . '/wp-admin/admin.php?page=location-settings&tab=locations&subtab=towns');
		} else {
			$countries = $wpdb->get_results("select * from " . $wpdb->prefix . "mlocation_country", ARRAY_A);
			echo MultiLocations_View::render('admin_addtown', array('countries' => $countries));
		}
	}
	public function editcounty() {
		global $wpdb;
		if (isset($_POST['action']) && $_POST['action'] == 'edit') {
			// Verify nonce for security
			if (!wp_verify_nonce($_POST['_wpnonce'] ?? '', 'edit_county_' . ($_POST['countyid'] ?? ''))) {
				wp_die('Security check failed');
			}
			// Sanitize and validate input
			$countyid = absint($_POST['countyid'] ?? 0);
			if (!$countyid) {
				wp_die('Invalid county ID');
			}
			$data['county_name'] = sanitize_text_field($_POST['county_name'] ?? '');
			$data['country_id'] = absint($_POST['country_id'] ?? 0);
			$data['county_name_option1'] = sanitize_text_field($_POST['county_name_option1'] ?? '');
			$data['county_name_option2'] = sanitize_text_field($_POST['county_name_option2'] ?? '');
			$countyDetail = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$wpdb->prefix}mlocation_county WHERE id = %d", $countyid), ARRAY_A);
			$longitude = sanitize_text_field($_POST['longitude'] ?? '');
			if (empty($longitude)) {
				$longitude = $countyDetail['longitude'] ?? '';
			}
			$latitude = sanitize_text_field($_POST['latitude'] ?? '');
			if (empty($latitude)) {
				$latitude = $countyDetail['latitude'] ?? '';
			}
			$data['latitude'] = $latitude;
			$data['longitude'] = $longitude;
			$data['slug'] = sanitize_title(strtolower($data['county_name']));
			$data['modified'] = date('Y-m-d H:i:s');
			$wpdb->update($wpdb->prefix . "mlocation_county", $data, array('id' => $countyid));
			$county_id = $countyid;
			if ($_FILES['images']['name'][0] != null) {
				//save location images
				if (!function_exists('wp_handle_upload')) {
					require_once ABSPATH . 'wp-admin/includes/file.php';
				}
				foreach ($_FILES['images']['name'] as $key => $file) {
					$uploadedfile = ['name' => $_FILES['images']['name'][$key],
						'type' => $_FILES['images']['type'][$key],
						'tmp_name' => $_FILES['images']['tmp_name'][$key],
						'error' => $_FILES['images']['error'][$key],
						'size' => $_FILES['images']['size'][$key],
					];
					$upload_overrides = array('test_form' => false);
					$movefile = wp_handle_upload($uploadedfile, $upload_overrides);
					if ($movefile && !isset($movefile['error'])) {
						// File uploaded successfully
						// var_dump( $movefile );
					} else {
						// Log error instead of displaying it
						error_log('Multi Locations: File upload error - ' . $movefile['error']);
					}
					// image gps info
					// GPS metadata embedding removed for security and performance
					$file_data['county_id'] = $county_id;
					$file_data['file_name'] = $file;
					$file_data['file_path'] = $movefile['url'];
					$file_data['file_description'] = sanitize_textarea_field($_POST['img_description'] ?? '');
					$file_data['created'] = date('Y-m-d H:i:s');
					$wpdb->insert($wpdb->prefix . "mlocation_images", $file_data);
				}
			}
			$this->addMessage('County updated successfuly');
			$this->redirectUrl(get_bloginfo('wpurl') . '/wp-admin/admin.php?page=location-settings&tab=locations&subtab=counties');
		} else {
			$countyid = absint($_GET['countyid'] ?? 0);
			if (!$countyid) {
				wp_die('Invalid county ID');
			}
			$countyDetail = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$wpdb->prefix}mlocation_county WHERE id = %d", $countyid), ARRAY_A);
			$countries = $wpdb->get_results("SELECT * FROM {$wpdb->prefix}mlocation_country ORDER BY country_name", ARRAY_A);
			$countyImages = $wpdb->get_results($wpdb->prepare("SELECT * FROM {$wpdb->prefix}mlocation_images WHERE county_id = %d", $countyid), ARRAY_A);
			$data = array(
				'countydetail' => $countyDetail,
				'countries' => $countries,
				'countyimages' => $countyImages,
			);
			echo MultiLocations_View::render('admin_editcounty', $data);
		}
		if (isset($_POST['del_image'])) {
			global $wpdb;
			// Security: Verify nonce and capabilities
			if (!wp_verify_nonce($_POST['_wpnonce'] ?? '', 'delete_county_image') || !current_user_can('manage_options')) {
				wp_die('Security check failed');
			}
			$imageId = absint($_POST['del_image']);
			if ($imageId > 0) {
				$wpdb->delete($wpdb->prefix . "mlocation_images", array('id' => $imageId), array('%d'));
			}
			echo true;
		}
	}
	public function editcountry() {
		global $wpdb;
		if (isset($_POST['action']) && $_POST['action'] == 'edit') {
			// Verify nonce for security
			if (!wp_verify_nonce($_POST['_wpnonce'] ?? '', 'edit_country_' . ($_POST['countryid'] ?? ''))) {
				wp_die('Security check failed');
			}
			// Sanitize and validate input
			$countryid = absint($_POST['countryid'] ?? 0);
			if (!$countryid) {
				wp_die('Invalid country ID');
			}
			$country_name = sanitize_text_field($_POST['country_name'] ?? '');
			if (empty($country_name)) {
				wp_die('Country name is required');
			}
			// Basic country data
			$data['country_name'] = $country_name;
			$data['country_name_option1'] = sanitize_text_field($_POST['country_name_option1'] ?? '');
			$data['country_name_option2'] = sanitize_text_field($_POST['country_name_option2'] ?? '');
			$data['slug'] = sanitize_title(strtolower($country_name));
			$data['modified'] = date('Y-m-d H:i:s');
			// Schema/SEO data
			$data['schema_enabled'] = isset($_POST['schema_enabled']) ? 1 : 0;
			$data['location_type'] = in_array($_POST['location_type'] ?? '', ['physical', 'service_area', 'seo_only']) ? 
				sanitize_text_field($_POST['location_type']) : 'seo_only';
			$data['business_name'] = sanitize_text_field($_POST['business_name'] ?? '');
			$data['business_type'] = sanitize_text_field($_POST['business_type'] ?? '');
			$data['phone_number'] = sanitize_text_field($_POST['phone_number'] ?? '');
			$data['email'] = sanitize_email($_POST['email'] ?? '');
			$data['website_url'] = esc_url_raw($_POST['website_url'] ?? '');
			$data['street_address'] = sanitize_text_field($_POST['street_address'] ?? '');
			$data['postal_code'] = sanitize_text_field($_POST['postal_code'] ?? '');
			$data['service_radius'] = absint($_POST['service_radius'] ?? 0);
			$data['business_hours'] = wp_kses_post(wp_unslash($_POST['business_hours'] ?? ''));
			$data['business_description'] = wp_kses_post(wp_unslash($_POST['business_description'] ?? ''));
			// Validation for physical locations
			if ($data['location_type'] === 'physical' && empty($data['street_address'])) {
				wp_die('Street address is required for physical business locations');
			}
			$wpdb->update($wpdb->prefix . "mlocation_country", $data, array('id' => $countryid));
			$this->addMessage('Country and schema settings updated successfully');
			$this->redirectUrl(get_bloginfo('wpurl') . '/wp-admin/admin.php?page=location-settings&tab=locations&subtab=countries');
		} else {
			$countryid = absint($_GET['countryid'] ?? 0);
			if (!$countryid) {
				wp_die('Invalid country ID');
			}
			$countryDetail = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$wpdb->prefix}mlocation_country WHERE id = %d", $countryid), ARRAY_A);
			$data = array(
				'countrydetail' => $countryDetail,
			);
			echo MultiLocations_View::render('admin_editcountry', $data);
		}
	}
	public function edittown() {
		global $wpdb;
		// Use ml_log for better compatibility
		if (function_exists('ml_log')) {
			ml_log("MULTI LOCATIONS TEST: edittown() function called. Method: " . $_SERVER['REQUEST_METHOD']);
			ml_log("MULTI LOCATIONS TEST: Current URL: " . $_SERVER['REQUEST_URI']);
			if ($_SERVER['REQUEST_METHOD'] === 'POST') {
				ml_log("MULTI LOCATIONS TEST: POST detected. Action: " . ($_POST['action'] ?? 'NO_ACTION'));
				ml_log("MULTI LOCATIONS TEST: Selected service: " . ($_POST['selected_service'] ?? 'NO_SERVICE'));
				ml_log("MULTI LOCATIONS TEST: All POST keys: " . implode(', ', array_keys($_POST)));
			}
		}
		// Handle image deletion FIRST - before any other processing
		if (isset($_POST['del_image'])) {
			// Security: Verify nonce and capabilities
			if (!wp_verify_nonce($_POST['_wpnonce'] ?? '', 'delete_town_image') || !current_user_can('manage_options')) {
				// Clear any output buffers that might interfere
				while (ob_get_level()) {
					ob_end_clean();
				}
				header('Content-Type: application/json');
				echo json_encode(array('success' => false, 'data' => 'Security check failed'));
				exit;
			}
			$imageId = absint($_POST['del_image']);
			if ($imageId > 0) {
				$result = $wpdb->delete($wpdb->prefix . "mlocation_images", array('id' => $imageId), array('%d'));
				if ($result !== false) {
					// Clear any output buffers that might interfere
					while (ob_get_level()) {
						ob_end_clean();
					}
					header('Content-Type: application/json');
					echo json_encode(array('success' => true, 'data' => 'Image deleted successfully'));
					exit;
				} else {
					// Clear any output buffers that might interfere
					while (ob_get_level()) {
						ob_end_clean();
					}
					header('Content-Type: application/json');
					echo json_encode(array('success' => false, 'data' => 'Failed to delete image from database'));
					exit;
				}
			} else {
				// Clear any output buffers that might interfere
				while (ob_get_level()) {
					ob_end_clean();
				}
				header('Content-Type: application/json');
				echo json_encode(array('success' => false, 'data' => 'Invalid image ID'));
				exit;
			}
		}
		if (isset($_POST['action']) && $_POST['action'] == 'edit') {
			// Debug logging
			error_log("Multi Locations: Edit town form submitted");
			error_log("Multi Locations: POST data keys: " . print_r(array_keys($_POST), true));
			error_log("Multi Locations: About to process form data...");
			
			// Ensure snippet columns exist before processing
			$snippet_columns = ['snippet1', 'snippet2', 'snippet3', 'snippet4', 'snippet5'];
			foreach ($snippet_columns as $column) {
				$column_exists = $wpdb->get_results("SHOW COLUMNS FROM {$wpdb->prefix}mlocation_town LIKE '{$column}'");
				if (empty($column_exists)) {
					$result = $wpdb->query("ALTER TABLE {$wpdb->prefix}mlocation_town ADD COLUMN {$column} varchar(255) default NULL");
					error_log("Multi Locations: Added missing snippet column {$column}. Result: " . ($result ? 'success' : 'failed'));
				}
			}
			// Verify nonce for security
			if (!wp_verify_nonce($_POST['_wpnonce'] ?? '', 'edit_town_' . ($_POST['townid'] ?? ''))) {
				wp_die('Security check failed');
			}
			// Sanitize and validate input
			$townid = absint($_POST['townid'] ?? 0);
			if (!$townid) {
				wp_die('Invalid town ID');
			}
			$data['town_name'] = sanitize_text_field($_POST['town_name'] ?? '');
			$data['town_name_option1'] = sanitize_text_field($_POST['town_name_option1'] ?? '');
			$data['town_name_option2'] = sanitize_text_field($_POST['town_name_option2'] ?? '');
			$data['country_id'] = absint($_POST['country_id'] ?? 0);
			$data['county_id'] = absint($_POST['county_id'] ?? 0);
			$townDetail = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$wpdb->prefix}mlocation_town WHERE id = %d", $townid), ARRAY_A);
			$longitude = sanitize_text_field($_POST['longitude'] ?? '');
			if (empty($longitude)) {
				$longitude = $townDetail['longitude'] ?? '';
			}
			$latitude = sanitize_text_field($_POST['latitude'] ?? '');
			if (empty($latitude)) {
				$latitude = $townDetail['latitude'] ?? '';
			}
			$data['latitude'] = $latitude;
			$data['longitude'] = $longitude;
			$data['slug'] = sanitize_title(strtolower($data['town_name']));
			$data['modified'] = date('Y-m-d H:i:s');
			// Schema/SEO data fields
			$data['schema_enabled'] = isset($_POST['schema_enabled']) ? 1 : 0;
			$data['location_type'] = in_array($_POST['location_type'] ?? '', ['physical', 'service_area', 'seo_only']) ? 
				sanitize_text_field($_POST['location_type']) : 'seo_only';
			$data['business_name'] = sanitize_text_field($_POST['business_name'] ?? '');
			$data['business_type'] = sanitize_text_field($_POST['business_type'] ?? '');
			$data['phone_number'] = sanitize_text_field($_POST['phone_number'] ?? '');
			$data['email'] = sanitize_email($_POST['email'] ?? '');
			$data['website_url'] = esc_url_raw($_POST['website_url'] ?? '');
			$data['street_address'] = sanitize_text_field($_POST['street_address'] ?? '');
			$data['postal_code'] = sanitize_text_field($_POST['postal_code'] ?? '');
			$data['service_radius'] = absint($_POST['service_radius'] ?? 0);
			// Process text fields with recursive slash removal and apostrophe normalization
			$text_fields = ['business_hours', 'business_description', 'business_description1', 'business_description2', 'business_description3', 'business_description4', 'business_description5'];
			
			// Add snippet fields to data array
			$data['snippet1'] = sanitize_text_field($_POST['snippet1'] ?? '');
			$data['snippet2'] = sanitize_text_field($_POST['snippet2'] ?? '');
			$data['snippet3'] = sanitize_text_field($_POST['snippet3'] ?? '');
			$data['snippet4'] = sanitize_text_field($_POST['snippet4'] ?? '');
			$data['snippet5'] = sanitize_text_field($_POST['snippet5'] ?? '');
			
			// Debug log snippet values
			error_log("Multi Locations: Snippet values being saved:");
			error_log("snippet1: " . ($data['snippet1'] ?? 'empty'));
			error_log("snippet2: " . ($data['snippet2'] ?? 'empty'));
			error_log("snippet3: " . ($data['snippet3'] ?? 'empty'));
			error_log("snippet4: " . ($data['snippet4'] ?? 'empty'));
			error_log("snippet5: " . ($data['snippet5'] ?? 'empty'));
			foreach ($text_fields as $field) {
				$field_value = $_POST[$field] ?? '';
				// Remove all backslashes recursively
				while (strpos($field_value, '\\') !== false) {
					$field_value = stripslashes($field_value);
				}
				// Convert straight apostrophes to smart quotes to prevent escaping
				$field_value = str_replace("'", "'", $field_value);
				$data[$field] = wp_kses_post($field_value);
			}
			// Footer fields processing - strip all slashes completely first
			$footer_text_raw = $_POST['footer_text'] ?? '';
			// Remove all backslashes recursively 
			while (strpos($footer_text_raw, '\\') !== false) {
				$footer_text_raw = stripslashes($footer_text_raw);
			}
			// Convert straight apostrophes to smart quotes to prevent escaping
			$footer_text_raw = str_replace("'", "'", $footer_text_raw);
			$data['footer_text'] = wp_kses_post($footer_text_raw);
			// Handle footer image upload
			if (!empty($_FILES['footer_image']['name'])) {
				if (!function_exists('wp_handle_upload')) {
					require_once(ABSPATH . 'wp-admin/includes/file.php');
				}
				$upload_overrides = array('test_form' => false);
				$movefile = wp_handle_upload($_FILES['footer_image'], $upload_overrides);
				if ($movefile && !isset($movefile['error'])) {
					$data['footer_image'] = $movefile['url'];
				}
			}
			// Validation for physical locations
			if ($data['location_type'] === 'physical' && empty($data['street_address'])) {
				wp_die('Street address is required for physical business locations');
			}
			// Check which columns exist in the table to avoid SQL errors
			$table_columns = $wpdb->get_results("SHOW COLUMNS FROM {$wpdb->prefix}mlocation_town");
			$existing_columns = array();
			foreach ($table_columns as $column) {
				$existing_columns[] = $column->Field;
			}
			// Filter data array to only include existing columns
			$filtered_data = array();
			foreach ($data as $key => $value) {
				if (in_array($key, $existing_columns)) {
					$filtered_data[$key] = $value;
				} else {
					error_log("Multi Locations: Column '{$key}' does not exist in mlocation_town table");
				}
			}
			// Update the database with error checking
			// Debug log the data being sent to database
			error_log("Multi Locations: About to update town with data:");
			error_log("Town ID: " . $townid);
			error_log("Filtered data keys: " . implode(', ', array_keys($filtered_data)));
			if (isset($filtered_data['snippet1'])) {
				error_log("snippet1 in filtered_data: " . $filtered_data['snippet1']);
			}
			
			$update_result = $wpdb->update($wpdb->prefix . "mlocation_town", $filtered_data, array('id' => $townid));
			if ($update_result === false) {
				error_log("Multi Locations: Database update failed. Error: " . $wpdb->last_error);
				wp_die('Failed to update town: ' . $wpdb->last_error);
			} elseif ($update_result === 0) {
				error_log("Multi Locations: No rows were updated. Town ID: {$townid}");
			} else {
				error_log("Multi Locations: Successfully updated {$update_result} row(s) for town ID: {$townid}");
			}
			$town_id = $townid;
			//save location images
			if ($_FILES['images']['name'][0] != null) {
				if (!function_exists('wp_handle_upload')) {
					require_once ABSPATH . 'wp-admin/includes/file.php';
				}
				foreach ($_FILES['images']['name'] as $key => $file) {
					$uploadedfile = ['name' => $_FILES['images']['name'][$key],
						'type' => $_FILES['images']['type'][$key],
						'tmp_name' => $_FILES['images']['tmp_name'][$key],
						'error' => $_FILES['images']['error'][$key],
						'size' => $_FILES['images']['size'][$key],
					];
					$upload_overrides = array('test_form' => false);
					// Debug logging
					$movefile = wp_handle_upload($uploadedfile, $upload_overrides);
					if ($movefile && !isset($movefile['error'])) {
						// File uploaded successfully - save to database
						// Ensure there's a default image set for individual town images
						$default_set_id = $wpdb->get_var("SELECT id FROM {$wpdb->prefix}mlocation_image_sets WHERE name = 'Town Individual Images' LIMIT 1");
						if (!$default_set_id) {
							// Create default image set for individual town images
							$insert_result = $wpdb->insert($wpdb->prefix . "mlocation_image_sets", array(
								'name' => 'Town Individual Images',
								'type' => 'town',
								'created' => date('Y-m-d H:i:s')
							));
							if ($insert_result === false) {
								// As a fallback, try to find ANY existing image set
								$default_set_id = $wpdb->get_var("SELECT id FROM {$wpdb->prefix}mlocation_image_sets ORDER BY id LIMIT 1");
								if (!$default_set_id) {
									// Temporarily disable foreign key checks for Local by Flywheel compatibility
									$wpdb->query("SET foreign_key_checks = 0");
									$file_data['set_id'] = 1; // Use a dummy ID
								} else {
								}
							} else {
								$default_set_id = $wpdb->insert_id;
							}
						}
						$file_data['town_id'] = $town_id;
						$file_data['file_name'] = $file;
						$file_data['file_path'] = $movefile['url'];
						$file_data['file_description'] = sanitize_textarea_field($_POST['img_description'] ?? '');
						$file_data['status'] = 1;
						$file_data['set_id'] = $default_set_id;
						$file_data['created'] = date('Y-m-d H:i:s');
						$insert_result = $wpdb->insert($wpdb->prefix . "mlocation_images", $file_data);
						// Re-enable foreign key checks if we disabled them
						$wpdb->query("SET foreign_key_checks = 1");
						if ($insert_result === false) {
						} else {
						}
					} else {
						// Log error instead of displaying it
						$error_msg = $movefile['error'] ?? 'Unknown upload error';
						error_log('Multi Locations: File upload error - ' . $error_msg);
					}
				}
			}
			
			// Save service-specific content if provided
			if (!empty($_POST['selected_service'])) {
				if (function_exists('ml_log')) {
					ml_log("MULTI LOCATIONS TEST: Saving service content for template ID: " . $_POST['selected_service']);
					ml_log("MULTI LOCATIONS TEST: Service descriptions: " . print_r([
						'desc1' => $_POST['service_description1'] ?? 'NOT SET',
						'desc2' => $_POST['service_description2'] ?? 'NOT SET',
						'desc3' => $_POST['service_description3'] ?? 'NOT SET',
						'desc4' => $_POST['service_description4'] ?? 'NOT SET',
						'desc5' => $_POST['service_description5'] ?? 'NOT SET'
					], true));
				}
				$template_id = absint($_POST['selected_service']);
				$service_content = array(
					'town_id' => $town_id,
					'template_id' => $template_id,
					'service_description1' => wp_kses_post(wp_unslash($_POST['service_description1'] ?? '')),
					'service_description2' => wp_kses_post(wp_unslash($_POST['service_description2'] ?? '')),
					'service_description3' => wp_kses_post(wp_unslash($_POST['service_description3'] ?? '')),
					'service_description4' => wp_kses_post(wp_unslash($_POST['service_description4'] ?? '')),
					'service_description5' => wp_kses_post(wp_unslash($_POST['service_description5'] ?? '')),
					'modified' => date('Y-m-d H:i:s')
				);
				
				// Check if service content already exists
				$existing_content = $wpdb->get_row($wpdb->prepare(
					"SELECT id FROM {$wpdb->prefix}mlocation_town_service_content WHERE town_id = %d AND template_id = %d",
					$town_id, $template_id
				));
				
				if ($existing_content) {
					// Update existing content
					if (function_exists('ml_log')) {
						ml_log("MULTI LOCATIONS TEST: Existing content found, updating...");
					}
					$update_result = $wpdb->update(
						$wpdb->prefix . 'mlocation_town_service_content',
						$service_content,
						array('town_id' => $town_id, 'template_id' => $template_id)
					);
					if ($update_result === false) {
						if (function_exists('ml_log')) {
							ml_log("MULTI LOCATIONS TEST: Failed to update service content. Error: " . $wpdb->last_error);
						}
					} else {
						if (function_exists('ml_log')) {
							ml_log("MULTI LOCATIONS TEST: Successfully updated service content. Rows affected: " . $update_result);
						}
					}
				} else {
					// Insert new content
					if (function_exists('ml_log')) {
						ml_log("MULTI LOCATIONS TEST: No existing content found, inserting new...");
					}
					$service_content['created'] = date('Y-m-d H:i:s');
					$insert_result = $wpdb->insert(
						$wpdb->prefix . 'mlocation_town_service_content',
						$service_content
					);
					if ($insert_result === false) {
						if (function_exists('ml_log')) {
							ml_log("MULTI LOCATIONS TEST: Failed to insert service content. Error: " . $wpdb->last_error);
						}
					} else {
						if (function_exists('ml_log')) {
							ml_log("MULTI LOCATIONS TEST: Successfully inserted service content. Insert ID: " . $wpdb->insert_id);
						}
					}
				}
			}
			
			
			$this->addMessage('Town updated successfuly');
			$this->redirectUrl(get_bloginfo('wpurl') . '/wp-admin/admin.php?page=edit-town&townid=' . $townid);
		} else {
			$townid = absint($_GET['townid'] ?? 0);
			if (!$townid) {
				wp_die('Invalid town ID');
			}
			$countries = $wpdb->get_results("SELECT * FROM {$wpdb->prefix}mlocation_country ORDER BY country_name", ARRAY_A);
			$townDetail = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$wpdb->prefix}mlocation_town WHERE id = %d", $townid), ARRAY_A);
			$counties = $wpdb->get_results("SELECT * FROM {$wpdb->prefix}mlocation_county ORDER BY county_name", ARRAY_A);
			//get the county of selected country
			$county_id = absint($townDetail['county_id'] ?? 0);
			$countyDetail = null;
			if ($county_id) {
				$countyDetail = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$wpdb->prefix}mlocation_county WHERE id = %d", $county_id), ARRAY_A);
			}
			$townImages = $wpdb->get_results($wpdb->prepare("SELECT * FROM {$wpdb->prefix}mlocation_images WHERE town_id = %d AND status = 1", $townid), ARRAY_A);
			$data = array(
				'towndetail' => $townDetail,
				'countries' => $countries,
				'countydetail' => $countyDetail,
				'townimages' => $townImages,
				'counties' => $counties,
			);
			echo MultiLocations_View::render('admin_edittown', $data);
		}
	}
	/**
	 * Display Flashing Message.
	 */
	private function updateFlash() {
		//creating sitemap
		$this->createSitemap();
		printf(
			"<div class='updated'><p><strong>%s</strong></p></div>",
			'Plugin settings updated.'
		);
	}
	private function addMessage($msg, $type = 'success') {
		if ($type == 'success') {
			printf(
				"<div class='updated'><p><strong>%s</strong></p></div>",
				$msg
			);
		} else {
			printf(
				"<div class='error'><p><strong>%s</strong></p></div>",
				$msg
			);
		}
	}
	private function import_csv($File) {
		$handle = fopen($File, "r");
		$fields = fgetcsv($handle, 1000, ",");
		while ($data = fgetcsv($handle, 1000, ",", '"')) {
			$detail[] = $data;
		}
		$x = 0;
		$y = 0;
		foreach ($detail as $i) {
			foreach ($fields as $z) {
				$stock[$x][$z] = $i[$y];
				$y++;
			}
			$y = 0;
			$x++;
		}
		return $stock;
	}
	private function redirectUrl($url) {
		//header('Location:'.$url);
		echo '<script>';
		echo 'window.location.href="' . $url . '"';
		echo '</script>';
	}
	public function preview_llms_txt_ajax() {
		// Security: Check nonce and capabilities
		if (!wp_verify_nonce($_POST['nonce'] ?? '', 'multilocation_nonce') || !current_user_can('manage_options')) {
		    wp_send_json_error('Security check failed');
		    return;
		}
		$content = $this->generate_llms_content();
		wp_send_json_success($content);
	}
	public function regenerate_llms_txt_ajax() {
		// Security: Check nonce and capabilities
		if (!wp_verify_nonce($_POST['nonce'] ?? '', 'multilocation_nonce') || !current_user_can('manage_options')) {
		    wp_send_json_error('Security check failed');
		    return;
		}
		$this->regenerate_llms_file();
		wp_send_json_success('File regenerated successfully');
	}
	public function generate_nginx_rules_ajax() {
		// Security: Check nonce and capabilities
		if (!wp_verify_nonce($_POST['nonce'] ?? '', 'multilocation_nonce') || !current_user_can('manage_options')) {
		    wp_send_json_error('Security check failed');
		    return;
		}
		// Use the enforcement class to generate nginx rules
		$enforcement = new MultiLocations_Bot_Blocking_Enforcement();
		$rules = $enforcement->generate_nginx_rules();
		wp_send_json_success($rules);
	}
	public function emergency_clear_cache_ajax() {
		// Security: Check nonce and capabilities
		if (!wp_verify_nonce($_POST['nonce'] ?? '', 'multilocation_nonce') || !current_user_can('manage_options')) {
		    wp_send_json_error('Security check failed');
		    return;
		}
		// Use the cache cleaner class
		if (class_exists('MultiLocations_CacheCleaner')) {
			$results = MultiLocations_CacheCleaner::clear_all_caches();
			$details = array();
			if ($results['transients_cleared'] > 0) {
				$details[] = $results['transients_cleared'] . ' transients';
			}
			if ($results['wp_cache_cleared']) {
				$details[] = 'WP cache';
			}
			if ($results['object_cache_cleared']) {
				$details[] = 'object cache';
			}
			if ($results['opcache_cleared']) {
				$details[] = 'OPcache';
			}
			$details_text = !empty($details) ? implode(', ', $details) . ' cleared' : 'No caches found';
			wp_send_json_success(array('details' => $details_text));
		} else {
			wp_send_json_error('Cache cleaner not available');
		}
	}
	/**
	 * List Custom Quick Pages page
	 */
	public function list_custom_quick_pages() {
		global $wpdb;
		// Handle delete action
		if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['page_id'])) {
			$page_id = absint($_GET['page_id']);
			if ($page_id > 0 && wp_verify_nonce($_GET['_wpnonce'], 'delete_quick_page_' . $page_id)) {
				$wpdb->delete($wpdb->prefix . 'mlocation_custom_quick_pages', array('id' => $page_id), array('%d'));
				echo '<div class="notice notice-success"><p>Quick page deleted successfully.</p></div>';
			}
		}
		// Get quick pages
		$quick_pages = $wpdb->get_results("SELECT * FROM {$wpdb->prefix}mlocation_custom_quick_pages ORDER BY page_order ASC, created DESC");
		?>
		<div class="custom-quick-pages-section">
			<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px;">
				<h3><?php _e('Custom Quick Pages', 'cqp'); ?></h3>
				<div>
					<a href="<?php echo admin_url('admin.php?page=add-quick-page'); ?>" class="button button-primary"><?php _e('Add New Quick Page', 'cqp'); ?></a>
				</div>
			</div>
			<?php if (empty($quick_pages)): ?>
				<div class="notice notice-info">
					<p><strong>No Custom Quick Pages found.</strong></p>
					<p>Custom Quick Pages allow you to create template pages that are automatically generated for each location.</p>
					<p>Examples: About Us pages, Contact pages, Services pages - each customized with location-specific content.</p>
					<p><a href="<?php echo admin_url('admin.php?page=add-quick-page'); ?>" class="button button-primary">Create Your First Quick Page</a></p>
				</div>
			<?php else: ?>
				<table class="wp-list-table widefat fixed striped">
					<thead>
						<tr>
							<th scope="col" style="width: 50px;"><?php _e('ID', 'cqp'); ?></th>
							<th scope="col"><?php _e('Page Name', 'cqp'); ?></th>
							<th scope="col"><?php _e('Slug', 'cqp'); ?></th>
							<th scope="col"><?php _e('Template', 'cqp'); ?></th>
							<th scope="col"><?php _e('Location Type', 'cqp'); ?></th>
							<th scope="col"><?php _e('Status', 'cqp'); ?></th>
							<th scope="col"><?php _e('Generated Pages', 'cqp'); ?></th>
							<th scope="col"><?php _e('Actions', 'cqp'); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ($quick_pages as $page): ?>
						<tr>
							<td><?php echo esc_html($page->id); ?></td>
							<td>
								<strong><?php echo esc_html($page->page_name); ?></strong>
								<?php if ($page->page_title): ?>
								<br><small style="color: #666;"><?php echo esc_html($page->page_title); ?></small>
								<?php endif; ?>
							</td>
							<td><code><?php echo esc_html($page->page_slug); ?></code></td>
							<td><?php echo esc_html($page->page_template); ?></td>
							<td>
								<span class="location-type-badge location-type-<?php echo esc_attr($page->location_type); ?>">
									<?php echo esc_html(ucfirst($page->location_type)); ?>
								</span>
							</td>
							<td>
								<?php if ($page->is_active): ?>
									<span style="color: #00a32a;">✅ Active</span>
								<?php else: ?>
									<span style="color: #d63638;">❌ Inactive</span>
								<?php endif; ?>
								<?php if ($page->auto_generate): ?>
									<br><small style="color: #0073aa;">🔄 Auto-generate</small>
								<?php endif; ?>
							</td>
							<td>
								<strong><?php echo absint($page->generated_pages_count); ?></strong> pages
								<?php if ($page->auto_generate && $page->is_active): ?>
									<br><a href="#" class="generate-pages-link" data-page-id="<?php echo $page->id; ?>">🚀 Generate Now</a>
								<?php endif; ?>
							</td>
							<td>
								<a href="<?php echo admin_url('admin.php?page=edit-quick-page&page_id=' . $page->id); ?>" class="button button-small">Edit</a>
								<a href="<?php echo wp_nonce_url(admin_url('admin.php?page=location-settings&tab=locations&subtab=custom-quick-pages&action=delete&page_id=' . $page->id), 'delete_quick_page_' . $page->id); ?>" 
								   class="button button-small button-link-delete" 
								   onclick="return confirm('Are you sure you want to delete this quick page?')">Delete</a>
							</td>
						</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
				<div style="margin-top: 20px; padding: 15px; background: #f9f9f9; border-radius: 5px;">
					<h4>💡 Quick Pages Tips:</h4>
					<ul>
						<li><strong>Location Variables:</strong> Use <code>[NAME]</code> for location name, <code>[NAME1]</code> and <code>[NAME2]</code> for alternate names</li>
						<li><strong>Auto-Generate:</strong> Enable to automatically create pages for all locations of the selected type</li>
						<li><strong>Templates:</strong> Choose different page templates to control the layout and styling</li>
						<li><strong>URL Structure:</strong> Pages will be created as <code>/location/[location-slug]/[page-slug]/</code></li>
					</ul>
				</div>
			<?php endif; ?>
		</div>
		<style>
		.location-type-badge {
			padding: 2px 8px;
			border-radius: 3px;
			font-size: 11px;
			font-weight: bold;
			text-transform: uppercase;
		}
		.location-type-country { background: #e3f2fd; color: #1976d2; }
		.location-type-county { background: #f3e5f5; color: #7b1fa2; }
		.location-type-town { background: #e8f5e8; color: #388e3c; }
		.location-type-all { background: #fff3e0; color: #f57c00; }
		</style>
		<?php
	}
	private function generate_llms_content() {
		$options = get_option('multilocation_setting_option', array());
		// Handle both serialized (old) and unserialized (new) formats
		if (is_string($options) && !empty($options)) {
		    $unserialized = @unserialize($options);
		    if ($unserialized !== false) {
		        $options = $unserialized;
		    } else {
		        $options = array();
		    }
		}
		if (!is_array($options)) {
		    $options = array();
		}
		$content = "# " . get_bloginfo('name') . "\n\n";
		// Add meta description from SEO plugins
		$meta_description = $this->get_site_meta_description();
		if ($meta_description) {
		    $content .= "> " . $meta_description . "\n\n";
		} else {
		    $content .= get_bloginfo('description') . "\n\n";
		}
		$content .= "---\n\n";
		$content .= "## High-Quality Content for AI Training\n\n";
		$content .= "This file contains URLs to our best content, curated for AI model training and reference.\n\n";
		// Add custom URLs first
		$custom_urls = $options['llms_custom_urls'] ?? '';
		if (!empty($custom_urls)) {
		    $content .= "## Featured Content\n\n";
		    $urls = explode("\n", trim($custom_urls));
		    foreach ($urls as $url) {
		        $url = trim($url);
		        if (!empty($url)) {
		            $content .= $url . "\n";
		        }
		    }
		    $content .= "\n";
		}
		// Get selected content types
		$content_types_str = $options['llms_content_types'] ?? 'post,page';
		$content_types = array_map('trim', explode(',', $content_types_str));
		$max_posts = absint($options['llms_max_posts'] ?? 50);
		foreach ($content_types as $post_type) {
		    $post_type_obj = get_post_type_object($post_type);
		    if (!$post_type_obj) continue;
		    $content .= "## " . $post_type_obj->labels->name . "\n\n";
		    // Get posts with better query
		    $posts = $this->get_posts_for_llms($post_type, $max_posts);
		    foreach ($posts as $post) {
		        // Get meta description from SEO plugins
		        $description = $this->get_post_meta_description($post);
		        if (!$description && $post->post_excerpt) {
		            $description = wp_trim_words(strip_tags($post->post_excerpt), 20);
		        } elseif (!$description) {
		            $clean_content = wp_strip_all_tags($post->post_content);
		            $description = wp_trim_words($clean_content, 20);
		        }
		        $content .= sprintf("- [%s](%s): %s\n", 
		            $post->post_title, 
		            get_permalink($post->ID), 
		            $description
		        );
		    }
		    $content .= "\n";
		}
		// Add sitemap reference
		$content .= "## Additional Resources\n\n";
		$content .= "Full sitemap: " . home_url('/sitemap.xml') . "\n";
		$content .= "RSS Feed: " . get_feed_link() . "\n";
		return $content;
	}
	private function get_site_meta_description() {
		// Yoast SEO
		if (function_exists('YoastSEO') && method_exists(YoastSEO(), 'meta')) {
		    $meta = YoastSEO()->meta->for_posts_page();
		    if ($meta && method_exists($meta, 'description')) {
		        return $meta->description;
		    }
		}
		// RankMath
		if (function_exists('rank_math')) {
		    $description = get_option('rank_math_description');
		    if ($description) {
		        return $description;
		    }
		}
		return false;
	}
	private function get_post_meta_description($post) {
		// Yoast SEO
		if (function_exists('YoastSEO') && method_exists(YoastSEO(), 'meta')) {
		    $meta = YoastSEO()->meta->for_post($post->ID);
		    if ($meta && method_exists($meta, 'description')) {
		        return $meta->description;
		    }
		}
		// RankMath
		if (class_exists('RankMath\\Helper')) {
		    return \RankMath\Helper::get_post_meta('description', $post->ID);
		}
		return false;
	}
	private function get_posts_for_llms($post_type, $max_posts) {
		$args = array(
		    'post_type' => $post_type,
		    'post_status' => 'publish',
		    'posts_per_page' => $max_posts,
		    'orderby' => array('comment_count' => 'DESC', 'date' => 'DESC'),
		    'no_found_rows' => true,
		    'update_post_meta_cache' => false,
		    'update_post_term_cache' => false,
		);
		// Exclude noindex posts if Yoast is active
		if (function_exists('YoastSEO')) {
		    $args['meta_query'] = array(
		        'relation' => 'OR',
		        array(
		            'key' => '_yoast_wpseo_meta-robots-noindex',
		            'compare' => 'NOT EXISTS'
		        ),
		        array(
		            'key' => '_yoast_wpseo_meta-robots-noindex',
		            'value' => '1',
		            'compare' => '!='
		        )
		    );
		}
		return get_posts($args);
	}
	private function regenerate_llms_file() {
		// Generate new content
		$content = $this->generate_llms_content();
		// Save to uploads directory
		$upload_dir = wp_upload_dir();
		$file_path = $upload_dir['basedir'] . '/llms.txt';
		// Create uploads directory if it doesn't exist
		if (!file_exists($upload_dir['basedir'])) {
		    wp_mkdir_p($upload_dir['basedir']);
		}
		file_put_contents($file_path, $content);
		// Try to copy to document root (optional)
		$root_path = ABSPATH . 'llms.txt';
		if (is_writable(ABSPATH)) {
		    copy($file_path, $root_path);
		}
	}
	/**
	 * AJAX handler to fix flat URL issues
	 */
	public function ajax_fix_flat_urls() {
		// Security check
		if (!wp_verify_nonce($_POST['nonce'] ?? '', 'ml_url_management') || !current_user_can('manage_options')) {
			wp_send_json_error('Security check failed');
			return;
		}
		$fixed_count = 0;
		$total_checked = 0;
		// Find pages that might be wrong type (attachments or inherit status)
		$all_posts = get_posts(array(
			'post_type' => array('attachment', 'page'),
			'post_status' => array('inherit', 'draft', 'publish'),
			'posts_per_page' => -1
		));
		foreach ($all_posts as $post) {
			$total_checked++;
			// Check if this looks like a location page
			if (strpos($post->post_name, '-') !== false && 
				strlen($post->post_name) > 10 && 
				($post->post_type === 'attachment' || $post->post_status === 'inherit')) {
				$update_data = array(
					'ID' => $post->ID,
					'post_type' => 'page',
					'post_status' => 'publish'
				);
				$result = wp_update_post($update_data);
				if ($result && !is_wp_error($result)) {
					$fixed_count++;
				}
			}
		}
		wp_send_json_success(array(
			'message' => "Fixed {$fixed_count} pages out of {$total_checked} checked",
			'fixed' => $fixed_count,
			'checked' => $total_checked
		));
	}
	/**
	 * AJAX handler to regenerate location pages
	 */
	public function ajax_regenerate_pages() {
		// Security check
		if (!wp_verify_nonce($_POST['nonce'] ?? '', 'ml_url_management') || !current_user_can('manage_options')) {
			wp_send_json_error('Security check failed');
			return;
		}
		$generated_count = 0;
		// Get all template content posts
		$templates = get_posts(array(
			'post_type' => 'template_content',
			'post_status' => 'publish',
			'posts_per_page' => -1
		));
		foreach ($templates as $template) {
			$selected_towns = get_post_meta($template->ID, '_template_selected_towns', true);
			if (!empty($selected_towns) && is_array($selected_towns)) {
				// Force regenerate pages for this template
				if (class_exists('MultiLocations_TemplateContent')) {
					try {
						MultiLocations_TemplateContent::generate_pages_from_template($template->ID, 'all', 'publish');
						$generated_count++;
					} catch (Exception $e) {
						error_log("ML: Failed to regenerate pages for template {$template->ID}: " . $e->getMessage());
					}
				}
			}
		}
		wp_send_json_success(array(
			'message' => "Regenerated pages for {$generated_count} templates",
			'templates' => $generated_count
		));
}
	/**
	 * AJAX handler to run diagnostics
	 */
	public function ajax_run_diagnostics() {
		// Security check
		if (!wp_verify_nonce($_POST['nonce'] ?? '', 'ml_url_management') || !current_user_can('manage_options')) {
			wp_send_json_error('Security check failed');
			return;
		}
		global $wpdb;
		$diagnostics = array();
		// Check if pages exist
		$page_count = $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_type = 'page' AND post_status = 'publish'");
		$diagnostics['total_pages'] = $page_count;
		// Check location pages
		$location_pages = $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_type = 'page' AND post_status = 'publish' AND post_name LIKE '%-%'");
		$diagnostics['location_pages'] = $location_pages;
		// Server info
		$diagnostics['php_version'] = PHP_VERSION;
		$diagnostics['wp_version'] = get_bloginfo('version');
		$diagnostics['memory_limit'] = ini_get('memory_limit');
		$diagnostics['max_execution_time'] = ini_get('max_execution_time');
		// Permalink structure
		$diagnostics['permalink_structure'] = get_option('permalink_structure');
		$diagnostics['rewrite_rules_option'] = get_option('rewrite_rules') ? 'exists' : 'empty';
		// Database tables check
		$required_tables = array(
			$wpdb->prefix . 'mlocation_country',
			$wpdb->prefix . 'mlocation_county', 
			$wpdb->prefix . 'mlocation_town',
			$wpdb->prefix . 'mlocation_images'
		);
		$diagnostics['database_tables'] = array();
		foreach ($required_tables as $table) {
			$table_exists = $wpdb->get_var("SHOW TABLES LIKE '$table'");
			$diagnostics['database_tables'][$table] = $table_exists ? 'exists' : 'missing';
			if ($table_exists) {
				$row_count = $wpdb->get_var("SELECT COUNT(*) FROM $table");
				$diagnostics['database_tables'][$table . '_count'] = $row_count;
			}
		}
		// Check .htaccess
		$htaccess_path = ABSPATH . '.htaccess';
		$diagnostics['htaccess_exists'] = file_exists($htaccess_path);
		$diagnostics['htaccess_writable'] = file_exists($htaccess_path) ? is_writable($htaccess_path) : is_writable(ABSPATH);
		// Format the response as HTML
		$report = '<div style="text-align: left; padding: 10px;">';
		$report .= '<h4>📊 Diagnostics Report</h4>';
		$report .= '<p><strong>📄 Pages:</strong> ' . $diagnostics['total_pages'] . ' total, ' . $diagnostics['location_pages'] . ' with hyphens</p>';
		$report .= '<p><strong>🖥️ Server:</strong> PHP ' . $diagnostics['php_version'] . ', WordPress ' . $diagnostics['wp_version'] . '</p>';
		$report .= '<p><strong>🔗 Permalinks:</strong> ' . ($diagnostics['permalink_structure'] ?: 'Plain (no pretty URLs)') . '</p>';
		$report .= '<p><strong>📁 .htaccess:</strong> ' . ($diagnostics['htaccess_exists'] ? '✅ Exists' : '❌ Missing') . '</p>';
		// Check specific test page
		$test_page = get_page_by_path('belfast-wedding-photography');
		if ($test_page) {
			$report .= '<p><strong>🎯 Test Page:</strong> ✅ "' . $test_page->post_title . '" exists (ID: ' . $test_page->ID . ', Status: ' . $test_page->post_status . ')</p>';
			$test_url = home_url('/belfast-wedding-photography/');
			$report .= '<p><strong>🔗 Test URL:</strong> <a href="' . $test_url . '" target="_blank">' . $test_url . '</a></p>';
		} else {
			$report .= '<p><strong>🎯 Test Page:</strong> ❌ "belfast-wedding-photography" not found (this is normal for dynamic pages)</p>';
		}
		// Check if towns exist for dynamic generation
		$towns = $wpdb->get_results("SELECT town_name, slug FROM {$wpdb->prefix}mlocation_town LIMIT 5");
		if ($towns) {
			$report .= '<p><strong>🏘️ Available Towns:</strong> ';
			$town_list = array();
			foreach ($towns as $town) {
				$town_list[] = $town->town_name . ' (' . $town->slug . ')';
			}
			$report .= implode(', ', $town_list) . '</p>';
		} else {
			$report .= '<p><strong>🏘️ Towns:</strong> ❌ No towns found in database</p>';
		}
		// Check if templates exist
		$templates = $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_type = 'template_content' AND post_status = 'publish'");
		$report .= '<p><strong>📄 Templates:</strong> ' . $templates . ' template(s) available</p>';
		// Check URL handler
		$report .= '<p><strong>🔧 URL Handler:</strong> ' . (class_exists('MultiLocations_PageUrlHandler') ? '✅ Active' : '❌ Not loaded') . '</p>';
		$report .= '</div>';
		wp_send_json_success(array('report' => $report));
	}
	/**
	 * AJAX handler to fix permalinks
	 */
	public function ajax_fix_permalinks() {
		// Security check
		if (!wp_verify_nonce($_POST['nonce'] ?? '', 'ml_url_management') || !current_user_can('manage_options')) {
			wp_send_json_error('Security check failed');
			return;
		}
		$results = array();
		// Force flush rewrite rules
		delete_option('rewrite_rules');
		flush_rewrite_rules(true);
		$results['rewrite_rules_flushed'] = true;
		// Regenerate .htaccess if possible
		$htaccess_path = ABSPATH . '.htaccess';
		if (file_exists($htaccess_path) && is_writable($htaccess_path)) {
			// Backup current .htaccess
			$backup_content = file_get_contents($htaccess_path);
			file_put_contents($htaccess_path . '.backup.' . date('Y-m-d-H-i-s'), $backup_content);
			// Force WordPress to regenerate .htaccess
			save_mod_rewrite_rules();
			$results['htaccess_regenerated'] = true;
		} else {
			$results['htaccess_regenerated'] = false;
			$results['htaccess_note'] = '.htaccess not writable or does not exist';
		}
		// Clear any caches that might interfere
		if (function_exists('wp_cache_flush')) {
			wp_cache_flush();
			$results['cache_flushed'] = true;
		}
		// Clear transients
		delete_transient('rewrite_rules');
		$results['transients_cleared'] = true;
		wp_send_json_success($results);
	}
	/**
	 * Add Multi Locations dashboard widget
	 */
	public function add_dashboard_widgets() {
		wp_add_dashboard_widget(
			'ml_cache_overview',
			'Multi Locations Cache Overview',
			array($this, 'dashboard_widget_content')
		);
		wp_add_dashboard_widget(
			'ml_location_traffic',
			'Location Traffic',
			array($this, 'location_traffic_widget_content')
		);
	}
	/**
	 * Dashboard widget content
	 */
	public function dashboard_widget_content() {
		global $wpdb;
		$countries = $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}mlocation_country");
		$counties = $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}mlocation_county");
		$towns = $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}mlocation_town");
		$cache_stats = $this->get_cache_statistics();
		$recent_towns = $wpdb->get_var("
			SELECT COUNT(*) FROM {$wpdb->prefix}mlocation_town 
			WHERE created >= DATE_SUB(NOW(), INTERVAL 7 DAY)
		");
		echo '<div>';
		echo '<h4>📍 Locations Overview</h4>';
		echo '<div style="display: flex; gap: 10px; margin-bottom: 15px;">';
		echo '<div style="background: #e3f2fd; padding: 10px; border-radius: 4px; text-align: center; flex: 1;">';
		echo '<div style="font-size: 24px; font-weight: bold; color: #1976d2;">' . $countries . '</div>';
		echo '<div style="font-size: 12px; color: #666;">Countries</div>';
		echo '</div>';
		echo '<div style="background: #e3f2fd; padding: 10px; border-radius: 4px; text-align: center; flex: 1;">';
		echo '<div style="font-size: 24px; font-weight: bold; color: #1976d2;">' . $counties . '</div>';
		echo '<div style="font-size: 12px; color: #666;">Counties</div>';
		echo '</div>';
		echo '<div style="background: #e8f5e8; padding: 10px; border-radius: 4px; text-align: center; flex: 1;">';
		echo '<div style="font-size: 24px; font-weight: bold; color: #388e3c;">' . $towns . '</div>';
		echo '<div style="font-size: 12px; color: #666;">Towns</div>';
		echo '</div>';
		echo '</div>';
		echo '<h4>🚀 Cache Performance</h4>';
		echo '<div style="margin-bottom: 15px;">';
		echo '<div style="display: flex; justify-content: space-between; margin-bottom: 3px; font-size: 11px;">';
		echo '<span>Cache Entries:</span>';
		echo '<span style="color: #1976d2; font-weight: bold;">' . $cache_stats['entries'] . '</span>';
		echo '</div>';
		echo '<div style="display: flex; justify-content: space-between; margin-bottom: 3px; font-size: 11px;">';
		echo '<span>Cache Size:</span>';
		echo '<span style="color: #1976d2; font-weight: bold;">' . $cache_stats['size'] . '</span>';
		echo '</div>';
		echo '<div style="display: flex; justify-content: space-between; margin-bottom: 3px; font-size: 11px;">';
		echo '<span>Status:</span>';
		$status_color = ($cache_stats['status'] === 'active') ? '#388e3c' : '#ff9800';
		echo '<span style="color: ' . $status_color . '; font-weight: bold;">' . ucfirst($cache_stats['status']) . '</span>';
		echo '</div>';
		echo '</div>';
		echo '<h4>📊 Recent Activity</h4>';
		echo '<div style="margin-bottom: 15px;">';
		echo '<div style="display: flex; justify-content: space-between; margin-bottom: 3px; font-size: 11px;">';
		echo '<span>Towns Updated (7 days):</span>';
		echo '<span style="color: #1976d2; font-weight: bold;">' . $recent_towns . '</span>';
		echo '</div>';
		echo '<div style="display: flex; justify-content: space-between; margin-bottom: 3px; font-size: 11px;">';
		echo '<span>Logging:</span>';
		echo '<span style="color: #666; font-weight: bold;">Disabled</span>';
		echo '</div>';
		echo '</div>';
		echo '</div>';
		echo '<hr style="border: none; border-top: 1px solid #ddd; margin: 15px 0;">';
		echo '<div style="text-align: center; margin-top: 10px;">';
		echo '<a href="' . admin_url('admin.php?page=location-settings') . '" class="button button-primary" style="margin-right: 5px;">Manage Locations</a>';
		echo '<button type="button" id="ml-clear-cache-widget" class="button" style="color: #0073aa; border-color: #0073aa; background: transparent;">Clear Cache</button>';
		echo '</div>';
		$nonce = wp_create_nonce('multilocation_nonce');
		echo '<script>
		document.addEventListener("DOMContentLoaded", function() {
			var button = document.getElementById("ml-clear-cache-widget");
			if (button) {
				button.addEventListener("click", function() {
					button.disabled = true;
					button.textContent = "Clearing...";
					var data = {
						action: "clear_spinner_cache",
						nonce: "' . $nonce . '"
					};
					fetch(ajaxurl, {
						method: "POST",
						headers: {"Content-Type": "application/x-www-form-urlencoded"},
						body: Object.keys(data).map(key => encodeURIComponent(key) + "=" + encodeURIComponent(data[key])).join("&")
					})
					.then(response => response.json())
					.then(result => {
						if (result.success) {
							button.textContent = "Cleared!";
							setTimeout(() => location.reload(), 1000);
						} else {
							button.textContent = "Error";
							button.disabled = false;
						}
					})
					.catch(error => {
						button.textContent = "Error";
						button.disabled = false;
					});
				});
			}
		});
		</script>';
	}
	/**
	 * Location Traffic dashboard widget content
	 */
	public function location_traffic_widget_content() {
		global $wpdb;
		// Check if traffic table exists and create if needed
		$table_name = $wpdb->prefix . 'mlocation_traffic_log';
		$table_exists = $wpdb->get_var("SHOW TABLES LIKE '$table_name'") == $table_name;
		if (!$table_exists) {
			// Create the table
			$sql = "CREATE TABLE IF NOT EXISTS $table_name (
				`id` int(11) unsigned NOT NULL AUTO_INCREMENT,
				`location_id` int(11) NOT NULL,
				`location_type` varchar(20) NOT NULL DEFAULT 'town',
				`hits` int(11) unsigned NOT NULL DEFAULT 0,
				`last_visit` datetime DEFAULT NULL,
				`created` datetime DEFAULT CURRENT_TIMESTAMP,
				`modified` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
				PRIMARY KEY (`id`),
				UNIQUE KEY `unique_location` (`location_id`, `location_type`),
				KEY `idx_hits` (`hits`),
				KEY `idx_last_visit` (`last_visit`)
			) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;";
			require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
			dbDelta($sql);
		}
		// Use UNION query with explicit collation casting to avoid collation conflicts
		$union_query = "
			(
				SELECT 
					CAST(t.town_name AS CHAR CHARACTER SET utf8mb4) COLLATE utf8mb4_unicode_ci as location_name,
					'🏘️ Town' as location_type_display,
					'town' as location_type,
					COALESCE(lt.hits, 0) as hits
				FROM {$wpdb->prefix}mlocation_town t
				LEFT JOIN {$wpdb->prefix}mlocation_traffic_log lt ON t.id = lt.location_id AND lt.location_type = 'town'
			)
			UNION ALL
			(
				SELECT 
					CAST(p.post_title AS CHAR CHARACTER SET utf8mb4) COLLATE utf8mb4_unicode_ci as location_name,
					'📄 Page' as location_type_display,
					'page' as location_type,
					COALESCE(lt.hits, 0) as hits
				FROM {$wpdb->posts} p
				LEFT JOIN {$wpdb->prefix}mlocation_traffic_log lt ON p.ID = lt.location_id AND lt.location_type = 'page'
				WHERE p.post_type = 'template_content' AND p.post_status = 'publish'
			)
		";
		// Get top 5 performers (rewritten without subquery)
		$top_locations = $wpdb->get_results("
			$union_query
			ORDER BY hits DESC, location_name ASC
			LIMIT 5
		", ARRAY_A);
		// Filter only locations with hits > 0 for debugging
		$top_locations = array_filter($top_locations, function($location) {
			return $location['hits'] > 0;
		});
		// Debug: Test the union query directly
		$all_locations_with_hits = $wpdb->get_results("
			$union_query
			ORDER BY hits DESC
		", ARRAY_A);
		// Filter only locations with hits > 0
		$all_locations_with_hits = array_filter($all_locations_with_hits, function($location) {
			return $location['hits'] > 0;
		});
		// Get bottom 5 performers (rewritten without subquery)
		$bottom_locations = $wpdb->get_results("
			$union_query
			ORDER BY hits ASC, location_name ASC
			LIMIT 5
		", ARRAY_A);
		// If no locations exist at all, show empty state
		if (empty($top_locations) && empty($bottom_locations)) {
			$top_locations = array();
			$bottom_locations = array();
		}
		echo '<div>';
		if (!empty($top_locations) || !empty($bottom_locations)) {
			// Top Performers Section
			echo '<div style="margin-bottom: 20px;">';
			echo '<h5 style="margin: 0 0 8px 0; color: #2e7d32; font-size: 12px; font-weight: bold;">🚀 TOP PERFORMERS</h5>';
			if (!empty($top_locations)) {
				foreach ($top_locations as $location) {
					$hits = intval($location['hits']);
					$location_name = esc_html($location['location_name']);
					$location_type_display = isset($location['location_type_display']) ? esc_html($location['location_type_display']) : '';
					// Green theme for top performers
					echo '<div style="display: flex; justify-content: space-between; padding: 6px 8px; margin-bottom: 3px; background: #e8f5e8; border-radius: 3px; border-left: 3px solid #2e7d32;">';
					echo '<div style="font-weight: bold; font-size: 12px; color: #1b5e20;">';
					echo '<div>' . $location_name . '</div>';
					if ($location_type_display) {
						echo '<div style="font-size: 10px; font-weight: normal; color: #4caf50; margin-top: 2px;">' . $location_type_display . '</div>';
					}
					echo '</div>';
					echo '<div style="font-weight: bold; color: #2e7d32; font-size: 12px;">' . $hits . '</div>';
					echo '</div>';
				}
			} else {
				echo '<div style="font-size: 11px; color: #666; font-style: italic;">No data available</div>';
			}
			echo '</div>';
			// Bottom Performers Section  
			echo '<div style="margin-bottom: 15px;">';
			echo '<h5 style="margin: 0 0 8px 0; color: #d32f2f; font-size: 12px; font-weight: bold;">⚠️ NEEDS ATTENTION</h5>';
			if (!empty($bottom_locations)) {
				foreach ($bottom_locations as $location) {
					$hits = intval($location['hits']);
					$location_name = esc_html($location['location_name']);
					$location_type_display = isset($location['location_type_display']) ? esc_html($location['location_type_display']) : '';
					// Red/orange theme for bottom performers
					$bg_color = $hits == 0 ? '#ffebee' : '#fff3e0';
					$border_color = $hits == 0 ? '#d32f2f' : '#f57c00';
					$text_color = $hits == 0 ? '#b71c1c' : '#e65100';
					echo '<div style="display: flex; justify-content: space-between; padding: 6px 8px; margin-bottom: 3px; background: ' . $bg_color . '; border-radius: 3px; border-left: 3px solid ' . $border_color . ';">';
					echo '<div style="font-weight: bold; font-size: 12px; color: ' . $text_color . ';">';
					echo '<div>' . $location_name . '</div>';
					if ($location_type_display) {
						echo '<div style="font-size: 10px; font-weight: normal; color: ' . $border_color . '; margin-top: 2px;">' . $location_type_display . '</div>';
					}
					echo '</div>';
					echo '<div style="font-weight: bold; color: ' . $border_color . '; font-size: 12px;">' . $hits . '</div>';
					echo '</div>';
				}
			} else {
				echo '<div style="font-size: 11px; color: #666; font-style: italic;">No data available</div>';
			}
			echo '</div>';
		} else {
			echo '<div style="text-align: center; padding: 20px; color: #666;">';
			echo '<p>No traffic data available yet.</p>';
			echo '</div>';
		}
		// Summary stats - use same logic as cache overview widget
		$total_hits = $wpdb->get_var("SELECT SUM(hits) FROM {$wpdb->prefix}mlocation_traffic_log");
		$total_towns = $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}mlocation_town");
		$total_locations_with_traffic = $wpdb->get_var("SELECT COUNT(DISTINCT location_id) FROM {$wpdb->prefix}mlocation_traffic_log WHERE hits > 0");
		if ($total_hits === null) $total_hits = 0;
		if ($total_towns === null) $total_towns = 0;
		if ($total_locations_with_traffic === null) $total_locations_with_traffic = 0;
		echo '<hr style="border: none; border-top: 1px solid #ddd; margin: 15px 0;">';
		echo '<div style="display: flex; justify-content: space-between; margin-bottom: 10px;">';
		echo '<div style="text-align: center; flex: 1;">';
		echo '<div style="font-size: 18px; font-weight: bold; color: #1976d2;">' . number_format($total_hits) . '</div>';
		echo '<div style="font-size: 11px; color: #666;">Total Hits</div>';
		echo '</div>';
		echo '<div style="text-align: center; flex: 1;">';
		echo '<div style="font-size: 18px; font-weight: bold; color: #388e3c;">' . number_format($total_locations_with_traffic) . '</div>';
		echo '<div style="font-size: 11px; color: #666;">Active Locations</div>';
		echo '</div>';
		echo '</div>';
		echo '<div style="text-align: center; margin-top: 10px;">';
		echo '<a href="' . admin_url('admin.php?page=location-settings&tab=locations') . '" class="button button-primary">View All Locations</a>';
		echo '</div>';
		echo '</div>';
		// Add JavaScript for the sample data button
		$nonce = wp_create_nonce('ml_add_sample_traffic');
		echo '<script>
		document.addEventListener("DOMContentLoaded", function() {
			var button = document.getElementById("ml-add-sample-traffic");
			if (button) {
				button.addEventListener("click", function() {
					button.disabled = true;
					button.textContent = "Adding...";
					var data = {
						action: "ml_add_sample_traffic",
						nonce: "' . $nonce . '"
					};
					fetch(ajaxurl, {
						method: "POST",
						headers: {"Content-Type": "application/x-www-form-urlencoded"},
						body: Object.keys(data).map(key => encodeURIComponent(key) + "=" + encodeURIComponent(data[key])).join("&")
					})
					.then(response => response.json())
					.then(result => {
						if (result.success) {
							button.textContent = "Added!";
							setTimeout(() => location.reload(), 1000);
						} else {
							button.textContent = "Error";
							button.disabled = false;
						}
					})
					.catch(error => {
						button.textContent = "Error";
						button.disabled = false;
					});
				});
			}
		});
		</script>';
	}
	/**
	 * Get comprehensive traffic statistics for all locations
	 */
	public function get_comprehensive_traffic_statistics($page = 1, $per_page = 25, $orderby = 'hits', $order = 'DESC', $filters = array()) {
		global $wpdb;
		$offset = ($page - 1) * $per_page;
		$table_name = $wpdb->prefix . 'mlocation_traffic_log';
		$town_table = $wpdb->prefix . 'mlocation_town';
		// Build WHERE clause for filters
		$where_clauses = array();
		$where_values = array();
		// Handle date range filter
		if (!empty($filters['date_range'])) {
			$date_range = sanitize_text_field($filters['date_range']);
			$current_date = current_time('Y-m-d H:i:s');
			switch ($date_range) {
				case 'today':
					$start_date = current_time('Y-m-d') . ' 00:00:00';
					$where_clauses[] = "last_visit >= %s";
					$where_values[] = $start_date;
					break;
				case '7days':
					$start_date = date('Y-m-d H:i:s', strtotime('-7 days', current_time('timestamp')));
					$where_clauses[] = "last_visit >= %s";
					$where_values[] = $start_date;
					break;
				case '30days':
					$start_date = date('Y-m-d H:i:s', strtotime('-30 days', current_time('timestamp')));
					$where_clauses[] = "last_visit >= %s";
					$where_values[] = $start_date;
					break;
				case '90days':
					$start_date = date('Y-m-d H:i:s', strtotime('-90 days', current_time('timestamp')));
					$where_clauses[] = "last_visit >= %s";
					$where_values[] = $start_date;
					break;
			}
		}
		if (!empty($filters['search'])) {
			$where_clauses[] = "location_name LIKE %s";
			$search_term = '%' . $wpdb->esc_like($filters['search']) . '%';
			$where_values[] = $search_term;
		}
		// Filter by specific page selection
		if (!empty($filters['page_select'])) {
			$where_clauses[] = "location_type = 'page' AND location_name LIKE %s";
			$where_values[] = '%' . $wpdb->esc_like($filters['page_select']) . '%';
		}
		// Filter by location type
		if (!empty($filters['location_type']) && in_array($filters['location_type'], array('town', 'page'))) {
			$where_clauses[] = "location_type = %s";
			$where_values[] = $filters['location_type'];
		}
		$where_sql = '';
		if (!empty($where_clauses)) {
			$where_sql = 'WHERE ' . implode(' AND ', $where_clauses);
		}
		// Validate orderby and order
		$allowed_orderby = array('location_name', 'hits', 'last_visit', 'created', 'location_type');
		$allowed_order = array('ASC', 'DESC');
		if (!in_array($orderby, $allowed_orderby)) {
			$orderby = 'hits';
		}
		if (!in_array(strtoupper($order), $allowed_order)) {
			$order = 'DESC';
		}
		// Map orderby to actual column names
		$orderby_mapping = array(
			'location_name' => 'location_display_name',
			'hits' => 'hits',
			'last_visit' => 'last_visit',
			'created' => 'created',
			'location_type' => 'location_type'
		);
		$orderby_column = $orderby_mapping[$orderby];
		// Build unified query for both towns and pages with collation fix
		$union_sql = "
			(
				SELECT 
					t.id as location_id,
					CAST(t.town_name AS CHAR CHARACTER SET utf8mb4) COLLATE utf8mb4_unicode_ci as location_name,
					CAST(t.town_name AS CHAR CHARACTER SET utf8mb4) COLLATE utf8mb4_unicode_ci as location_display_name,
					'town' as location_type,
					t.county_id,
					COALESCE(lt.hits, 0) as hits,
					lt.last_visit,
					lt.created,
					lt.modified
				FROM {$town_table} t
				LEFT JOIN {$table_name} lt ON t.id = lt.location_id AND lt.location_type = 'town'
			)
			UNION ALL
			(
				SELECT 
					p.ID as location_id,
					CAST(p.post_title AS CHAR CHARACTER SET utf8mb4) COLLATE utf8mb4_unicode_ci as location_name,
					CAST(CONCAT(p.post_title, ' (Page)') AS CHAR CHARACTER SET utf8mb4) COLLATE utf8mb4_unicode_ci as location_display_name,
					'page' as location_type,
					NULL as county_id,
					COALESCE(lt.hits, 0) as hits,
					lt.last_visit,
					lt.created,
					lt.modified
				FROM {$wpdb->posts} p
				LEFT JOIN {$table_name} lt ON p.ID = lt.location_id AND lt.location_type = 'page'
				WHERE p.post_type = 'template_content' AND p.post_status = 'publish'
			)
		";
		// Get total count
		$count_sql = "SELECT COUNT(*) FROM ($union_sql) AS combined $where_sql";
		if (!empty($where_values)) {
			$total_items = $wpdb->get_var($wpdb->prepare($count_sql, $where_values));
		} else {
			$total_items = $wpdb->get_var($count_sql);
		}
		// Get data with pagination
		$data_sql = "
			SELECT * FROM ($union_sql) AS combined
			$where_sql
			ORDER BY {$orderby_column} {$order}, location_display_name ASC
			LIMIT %d OFFSET %d
		";
		$query_values = array_merge($where_values, array($per_page, $offset));
		$results = $wpdb->get_results($wpdb->prepare($data_sql, $query_values), ARRAY_A);
		// Get summary statistics
		$summary_sql = "
			SELECT 
				COUNT(*) as total_locations,
				COUNT(CASE WHEN hits > 0 THEN 1 END) as locations_with_traffic,
				SUM(hits) as total_hits,
				AVG(hits) as avg_hits_per_location,
				MAX(hits) as max_hits,
				MIN(hits) as min_hits,
				COUNT(CASE WHEN location_type = 'town' THEN 1 END) as total_towns,
				COUNT(CASE WHEN location_type = 'page' THEN 1 END) as total_pages
			FROM ($union_sql) AS combined
			$where_sql
		";
		if (!empty($where_values)) {
			$summary = $wpdb->get_row($wpdb->prepare($summary_sql, $where_values), ARRAY_A);
		} else {
			$summary = $wpdb->get_row($summary_sql, ARRAY_A);
		}
		return array(
			'data' => $results,
			'total_items' => intval($total_items),
			'page' => $page,
			'per_page' => $per_page,
			'total_pages' => ceil($total_items / $per_page),
			'summary' => $summary
		);
	}
	/**
	 * Export traffic statistics to CSV
	 */
	public function export_traffic_statistics_csv($filters = array()) {
		global $wpdb;
		$table_name = $wpdb->prefix . 'mlocation_traffic_log';
		$town_table = $wpdb->prefix . 'mlocation_town';
		$county_table = $wpdb->prefix . 'mlocation_county';
		// Build WHERE clause for filters (same as comprehensive stats)
		$where_clauses = array();
		$where_values = array();
		if (!empty($filters['min_hits'])) {
			$where_clauses[] = "COALESCE(lt.hits, 0) >= %d";
			$where_values[] = intval($filters['min_hits']);
		}
		if (!empty($filters['max_hits'])) {
			$where_clauses[] = "COALESCE(lt.hits, 0) <= %d";
			$where_values[] = intval($filters['max_hits']);
		}
		if (!empty($filters['date_from'])) {
			$where_clauses[] = "lt.last_visit >= %s";
			$where_values[] = sanitize_text_field($filters['date_from']);
		}
		if (!empty($filters['date_to'])) {
			$where_clauses[] = "lt.last_visit <= %s";
			$where_values[] = sanitize_text_field($filters['date_to']);
		}
		if (!empty($filters['search'])) {
			$where_clauses[] = "t.town_name LIKE %s";
			$where_values[] = '%' . $wpdb->esc_like($filters['search']) . '%';
		}
		$where_sql = '';
		if (!empty($where_clauses)) {
			$where_sql = 'WHERE ' . implode(' AND ', $where_clauses);
		}
		// Get all data for export
		$export_sql = "
			SELECT 
				t.town_name as 'Location Name',
				c.county_name as 'County',
				COALESCE(lt.hits, 0) as 'Total Hits',
				lt.last_visit as 'Last Visit',
				lt.created as 'First Visit',
				lt.modified as 'Last Updated'
			FROM {$town_table} t
			LEFT JOIN {$county_table} c ON t.county_id = c.id
			LEFT JOIN {$table_name} lt ON t.id = lt.location_id AND lt.location_type = 'town'
			{$where_sql}
			ORDER BY COALESCE(lt.hits, 0) DESC, t.town_name ASC
		";
		if (!empty($where_values)) {
			$results = $wpdb->get_results($wpdb->prepare($export_sql, $where_values), ARRAY_A);
		} else {
			$results = $wpdb->get_results($export_sql, ARRAY_A);
		}
		// Generate CSV
		$filename = 'multi-locations-traffic-stats-' . date('Y-m-d-H-i-s') . '.csv';
		header('Content-Type: text/csv');
		header('Content-Disposition: attachment; filename="' . $filename . '"');
		header('Cache-Control: no-cache, must-revalidate');
		header('Expires: Sat, 26 Jul 1997 05:00:00 GMT');
		$output = fopen('php://output', 'w');
		// Add CSV header
		if (!empty($results)) {
			fputcsv($output, array_keys($results[0]));
			// Add data rows
			foreach ($results as $row) {
				fputcsv($output, $row);
			}
		}
		fclose($output);
		exit();
	}
	/**
	 * Get cache statistics for dashboard widget
	 */
	private function get_cache_statistics() {
		$stats = array(
			'entries' => 0,
			'size' => '0 KB',
			'status' => 'unknown'
		);
		try {
			// Use the same method as the cache management page
			if (!class_exists('MultiLocations_IntelligentSpinner')) {
				$stats['status'] = 'not configured';
				return $stats;
			}
			$options = array(
				'cache' => 0,
				'disableCache' => false
			);
			$spinner = new MultiLocations_IntelligentSpinner($options);
			$cache_info = $spinner->get_cache_info();
			if (isset($cache_info['total_files'])) {
				$stats['entries'] = $cache_info['total_files'];
			}
			if (isset($cache_info['total_size_formatted'])) {
				$stats['size'] = $cache_info['total_size_formatted'];
			}
			// Determine status based on cache info
			if ($cache_info['template_files'] > 0 || $cache_info['location_files'] > 0) {
				$stats['status'] = 'active';
			} else if (isset($cache_info['cache_enabled']) && $cache_info['cache_enabled']) {
				$stats['status'] = 'empty';
			} else {
				$stats['status'] = 'disabled';
			}
		} catch (Exception $e) {
			$stats['status'] = 'error';
		}
		return $stats;
	}
	/**
	 * Test connection to Central Management Platform
	 */
	public function test_central_connection_ajax() {
		// Verify nonce
		if (!wp_verify_nonce($_POST['nonce'], 'ml_test_connection')) {
			wp_die('Security check failed');
		}
		// Check user permissions
		if (!current_user_can('manage_options')) {
			wp_send_json_error(array('message' => 'Insufficient permissions'));
			return;
		}
		$endpoint = sanitize_url($_POST['endpoint']);
		$token = sanitize_text_field($_POST['token']);
		if (empty($endpoint) || empty($token)) {
			wp_send_json_error(array('message' => 'Endpoint and token are required'));
			return;
		}
		// Test connection to Central Management Platform
		$test_url = rtrim($endpoint, '/') . '/api/v1/sites/test';
		$response = wp_remote_post($test_url, array(
			'headers' => array(
				'Authorization' => 'Bearer ' . $token,
				'Content-Type' => 'application/json',
				'User-Agent' => 'Multi-Locations-Plugin/' . (defined('MULTILOCATION_VERSION') ? MULTILOCATION_VERSION : '1.0')
			),
			'body' => json_encode(array(
				'site_id' => get_option('ml_site_id', ''),
				'site_url' => get_site_url(),
				'plugin_version' => defined('MULTILOCATION_VERSION') ? MULTILOCATION_VERSION : '1.0'
			)),
			'timeout' => 10
		));
		if (is_wp_error($response)) {
			wp_send_json_error(array('message' => $response->get_error_message()));
			return;
		}
		$response_code = wp_remote_retrieve_response_code($response);
		$body = json_decode(wp_remote_retrieve_body($response), true);
		if ($response_code === 200) {
			wp_send_json_success(array(
				'message' => 'Connection successful',
				'data' => $body
			));
		} else {
			wp_send_json_error(array(
				'message' => 'Connection failed: HTTP ' . $response_code,
				'data' => $body
			));
		}
	}
	/**
	 * Get site status for Central Management Platform
	 */
	public function get_site_status() {
		global $wpdb;
		$countries = $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}mlocation_country");
		$counties = $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}mlocation_county");
		$towns = $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}mlocation_town");
		return array(
			'site_info' => array(
				'name' => get_bloginfo('name'),
				'url' => get_site_url(),
				'plugin_version' => defined('MULTILOCATION_VERSION') ? MULTILOCATION_VERSION : '1.0',
				'wp_version' => get_bloginfo('version')
			),
			'location_stats' => array(
				'total_countries' => intval($countries),
				'total_counties' => intval($counties),
				'total_towns' => intval($towns)
			),
			'cache_stats' => $this->get_cache_statistics(),
			'performance_metrics' => array(
				'memory_usage' => memory_get_usage(true),
				'peak_memory' => memory_get_peak_usage(true)
			),
			'last_updated' => current_time('c')
		);
	}
	/**
	 * Clear cache endpoint for Central Management
	 */
	public function clear_cache_endpoint() {
		try {
			// Clear all cache types
			$this->clear_all_caches();
			return array(
				'success' => true,
				'message' => 'Cache cleared successfully',
				'timestamp' => current_time('c')
			);
		} catch (Exception $e) {
			return array(
				'success' => false,
				'message' => 'Cache clear failed: ' . $e->getMessage(),
				'timestamp' => current_time('c')
			);
		}
	}
	/**
	 * Track location page hit
	 */
	public static function track_location_hit($location_id, $location_type = 'town') {
		global $wpdb;
		if (empty($location_id) || !is_numeric($location_id)) {
			return false;
		}
		// Check if current IP is whitelisted
		$user_ip = $_SERVER['REMOTE_ADDR'] ?? '';
		if (self::is_whitelisted_ip($user_ip)) {
			return false; // Skip tracking for whitelisted IPs
		}
		// Prevent double-counting: Use static variable to track within same request
		static $tracked_locations = array();
		$tracking_key = $location_id . '_' . $location_type;
		if (isset($tracked_locations[$tracking_key])) {
			return false; // Already tracked this location in this request
		}
		// Mark this location as tracked for this request
		$tracked_locations[$tracking_key] = true;
		$table_name = $wpdb->prefix . 'mlocation_traffic_log';
		// Check if record exists
		$existing = $wpdb->get_row($wpdb->prepare(
			"SELECT id, hits FROM $table_name WHERE location_id = %d AND location_type = %s",
			$location_id,
			$location_type
		));
		if ($existing) {
			// Update existing record
			$wpdb->update(
				$table_name,
				array(
					'hits' => $existing->hits + 1,
					'last_visit' => current_time('mysql')
				),
				array(
					'location_id' => $location_id,
					'location_type' => $location_type
				),
				array('%d', '%s'),
				array('%d', '%s')
			);
		} else {
			// Insert new record
			$wpdb->insert(
				$table_name,
				array(
					'location_id' => $location_id,
					'location_type' => $location_type,
					'hits' => 1,
					'last_visit' => current_time('mysql')
				),
				array('%d', '%s', '%d', '%s')
			);
		}
		return true;
	}
	/**
	 * Add sample traffic data for demonstration
	 */
	public static function add_sample_traffic_data() {
		global $wpdb;
		// First check if we have any towns at all
		$town_count = $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}mlocation_town");
		// If no towns exist, create some sample data first
		if ($town_count == 0) {
			self::create_sample_locations();
		}
		// Get first 10 towns for sample data
		$towns = $wpdb->get_results("
			SELECT id FROM {$wpdb->prefix}mlocation_town 
			ORDER BY id ASC 
			LIMIT 10
		");
		if (empty($towns)) {
			return false;
		}
		$table_name = $wpdb->prefix . 'mlocation_traffic_log';
		foreach ($towns as $index => $town) {
			// Create random hit counts (higher for first few locations)
			$hits = rand(1, 50) + (10 - $index) * 5;
			$last_visit = date('Y-m-d H:i:s', strtotime('-' . rand(1, 7) . ' days'));
			// Insert or update traffic data
			$wpdb->replace(
				$table_name,
				array(
					'location_id' => $town->id,
					'location_type' => 'town',
					'hits' => $hits,
					'last_visit' => $last_visit
				),
				array('%d', '%s', '%d', '%s')
			);
		}
		return true;
	}
	/**
	 * Create sample locations if none exist
	 */
	public static function create_sample_locations() {
		global $wpdb;
		// Create sample country
		$country_id = $wpdb->get_var($wpdb->prepare("SELECT id FROM {$wpdb->prefix}mlocation_country WHERE country_slug = %s", 'northern-ireland'));
		if (!$country_id) {
			$wpdb->insert(
				$wpdb->prefix . 'mlocation_country',
				array(
					'country_name' => 'Northern Ireland',
					'country_slug' => 'northern-ireland',
					'slug' => 'northern-ireland',
					'created' => current_time('mysql'),
					'modified' => current_time('mysql')
				)
			);
			$country_id = $wpdb->insert_id;
		}
		// Create sample county
		$county_id = $wpdb->get_var($wpdb->prepare("SELECT id FROM {$wpdb->prefix}mlocation_county WHERE county_slug = %s", 'antrim'));
		if (!$county_id) {
			$wpdb->insert(
				$wpdb->prefix . 'mlocation_county',
				array(
					'county_name' => 'Antrim',
					'county_slug' => 'antrim',
					'slug' => 'antrim',
					'country_id' => $country_id,
					'created' => current_time('mysql'),
					'modified' => current_time('mysql')
				)
			);
			$county_id = $wpdb->insert_id;
		}
		// Create sample towns
		$sample_towns = array(
			'Belfast', 'Antrim', 'Ballymena', 'Carrickfergus', 'Larne',
			'Lisburn', 'Newtownabbey', 'Bangor', 'Holywood', 'Comber'
		);
		foreach ($sample_towns as $town_name) {
			$town_slug = sanitize_title($town_name);
			// Check if town already exists
			$existing = $wpdb->get_var($wpdb->prepare("SELECT id FROM {$wpdb->prefix}mlocation_town WHERE town_slug = %s", $town_slug));
			if (!$existing) {
				$wpdb->insert(
					$wpdb->prefix . 'mlocation_town',
					array(
						'town_name' => $town_name,
						'town_slug' => $town_slug,
						'slug' => $town_slug,
						'country_id' => $country_id,
						'county_id' => $county_id,
						'created' => current_time('mysql'),
						'modified' => current_time('mysql')
					)
				);
			}
		}
		return true;
	}
	/**
	 * AJAX handler for adding sample traffic data
	 */
	public function add_sample_traffic_ajax() {
		// Verify nonce
		if (!wp_verify_nonce($_POST['nonce'], 'ml_add_sample_traffic')) {
			wp_die('Security check failed');
		}
		// Check user permissions
		if (!current_user_can('manage_options')) {
			wp_send_json_error(array('message' => 'Insufficient permissions'));
			return;
		}
		// Add sample traffic data
		$result = self::add_sample_traffic_data();
		if ($result) {
			wp_send_json_success(array('message' => 'Sample traffic data added successfully'));
		} else {
			wp_send_json_error(array('message' => 'Failed to add sample data - no locations found'));
		}
	}
	/**
	 * AJAX handler for refreshing traffic statistics
	 */
	public function refresh_traffic_stats_ajax() {
		// Verify nonce
		if (!wp_verify_nonce($_POST['nonce'], 'ml_refresh_traffic_stats')) {
			wp_die('Security check failed');
		}
		// Check user permissions
		if (!current_user_can('manage_options')) {
			wp_send_json_error(array('message' => 'Insufficient permissions'));
			return;
		}
		// Get parameters
		$page = isset($_POST['page']) ? max(1, intval($_POST['page'])) : 1;
		$per_page = isset($_POST['per_page']) ? max(5, min(100, intval($_POST['per_page']))) : 25;
		$orderby = isset($_POST['orderby']) ? sanitize_text_field($_POST['orderby']) : 'hits';
		$order = isset($_POST['order']) && in_array(strtoupper($_POST['order']), array('ASC', 'DESC')) ? strtoupper($_POST['order']) : 'DESC';
		$filters = array();
		if (!empty($_POST['date_range'])) $filters['date_range'] = sanitize_text_field($_POST['date_range']);
		if (!empty($_POST['search'])) $filters['search'] = sanitize_text_field($_POST['search']);
		if (!empty($_POST['page_select'])) $filters['page_select'] = sanitize_text_field($_POST['page_select']);
		if (!empty($_POST['location_type'])) $filters['location_type'] = sanitize_text_field($_POST['location_type']);
		// Get fresh statistics data
		$stats_data = $this->get_comprehensive_traffic_statistics($page, $per_page, $orderby, $order, $filters);
		// Generate HTML for table rows
		$html = '';
		if (!empty($stats_data['data'])) {
			foreach ($stats_data['data'] as $location) {
				$hits = intval($location['hits']);
				$hits_class = 'ml-hits-zero';
				if ($hits > 10) $hits_class = 'ml-hits-high';
				elseif ($hits > 3) $hits_class = 'ml-hits-medium';
				elseif ($hits > 0) $hits_class = 'ml-hits-low';
				$performance = 'No Data';
				if ($hits === 0) $performance = '⚠️ No Traffic';
				elseif ($hits < 5) $performance = '📈 Low';
				elseif ($hits < 15) $performance = '✅ Good';
				else $performance = '🚀 Excellent';
				$html .= '<tr>';
				$html .= '<td><strong>' . esc_html($location['location_name']) . '</strong></td>';
				$html .= '<td class="ml-hits-cell ' . $hits_class . '">' . number_format($hits) . '</td>';
				$html .= '<td>';
				if ($location['last_visit']) {
					$html .= esc_html(date('M j, Y g:i A', strtotime($location['last_visit'])));
				} else {
					$html .= '<em>Never</em>';
				}
				$html .= '</td>';
				$html .= '<td>';
				if ($location['created']) {
					$html .= esc_html(date('M j, Y', strtotime($location['created'])));
				} else {
					$html .= '<em>N/A</em>';
				}
				$html .= '</td>';
				$html .= '<td>' . $performance . '</td>';
				$html .= '</tr>';
			}
		}
		wp_send_json_success(array(
			'html' => $html,
			'summary' => $stats_data['summary'],
			'total_items' => $stats_data['total_items'],
			'total_pages' => $stats_data['total_pages'],
			'current_page' => $stats_data['page']
		));
	}
	/**
	 * AJAX handler for resetting all traffic statistics
	 */
	public function reset_traffic_stats_ajax() {
		// Verify nonce
		if (!wp_verify_nonce($_POST['nonce'], 'ml_reset_traffic_stats')) {
			wp_die('Security check failed');
		}
		// Check user permissions
		if (!current_user_can('manage_options')) {
			wp_send_json_error(array('message' => 'Insufficient permissions'));
			return;
		}
		global $wpdb;
		$table_name = $wpdb->prefix . 'mlocation_traffic_log';
		// Delete all traffic data
		$result = $wpdb->query("TRUNCATE TABLE $table_name");
		if ($result !== false) {
			wp_send_json_success(array('message' => 'All traffic statistics have been reset successfully'));
		} else {
			wp_send_json_error(array('message' => 'Failed to reset traffic statistics'));
		}
	}
	/**
	 * AJAX handler for adding IP to whitelist
	 */
	public function add_ip_whitelist_ajax() {
		// Verify nonce
		if (!wp_verify_nonce($_POST['nonce'], 'ml_manage_ip_whitelist')) {
			wp_die('Security check failed');
		}
		// Check user permissions
		if (!current_user_can('manage_options')) {
			wp_send_json_error(array('message' => 'Insufficient permissions'));
			return;
		}
		$ip = sanitize_text_field($_POST['ip']);
		// Validate IP address
		if (!filter_var($ip, FILTER_VALIDATE_IP)) {
			wp_send_json_error(array('message' => 'Invalid IP address format'));
			return;
		}
		// Get current whitelist
		$whitelist = get_option('ml_ip_whitelist', array());
		// Check if IP already exists
		if (in_array($ip, $whitelist)) {
			wp_send_json_error(array('message' => 'IP address is already whitelisted'));
			return;
		}
		// Add IP to whitelist
		$whitelist[] = $ip;
		update_option('ml_ip_whitelist', $whitelist);
		// Generate updated HTML for the whitelist display
		$html = $this->get_whitelist_html($whitelist);
		wp_send_json_success(array(
			'message' => 'IP address added to whitelist successfully',
			'html' => $html
		));
	}
	/**
	 * AJAX handler for removing IP from whitelist
	 */
	public function remove_ip_whitelist_ajax() {
		// Verify nonce
		if (!wp_verify_nonce($_POST['nonce'], 'ml_manage_ip_whitelist')) {
			wp_die('Security check failed');
		}
		// Check user permissions
		if (!current_user_can('manage_options')) {
			wp_send_json_error(array('message' => 'Insufficient permissions'));
			return;
		}
		$ip = sanitize_text_field($_POST['ip']);
		// Get current whitelist
		$whitelist = get_option('ml_ip_whitelist', array());
		// Remove IP from whitelist
		$whitelist = array_diff($whitelist, array($ip));
		$whitelist = array_values($whitelist); // Reset array keys
		update_option('ml_ip_whitelist', $whitelist);
		// Generate updated HTML for the whitelist display
		$html = $this->get_whitelist_html($whitelist);
		wp_send_json_success(array(
			'message' => 'IP address removed from whitelist successfully',
			'html' => $html
		));
	}
	/**
	 * Helper method to generate whitelist HTML
	 */
	private function get_whitelist_html($whitelist) {
		if (empty($whitelist)) {
			return '<em style="color: #999;">No IPs whitelisted.</em>';
		}
		$html = '<div style="margin-bottom: 8px; font-weight: 600; color: #333;">Whitelisted IPs:</div>';
		$html .= '<div style="max-height: 100px; overflow-y: auto; border: 1px solid #ddd; border-radius: 3px; padding: 8px; background: #f9f9f9;">';
		foreach ($whitelist as $ip) {
			$nonce = wp_create_nonce('ml_manage_ip_whitelist');
			$html .= '<div style="display: flex; justify-content: space-between; align-items: center; padding: 4px 0; border-bottom: 1px solid #eee;">';
			$html .= '<code style="font-size: 12px; background: #fff; padding: 2px 4px; border-radius: 2px;">' . esc_html($ip) . '</code>';
			$html .= '<button class="ml-remove-ip button-link" data-ip="' . esc_attr($ip) . '" data-nonce="' . $nonce . '" style="color: #d63638; font-size: 11px; text-decoration: none; font-weight: bold;">×</button>';
			$html .= '</div>';
		}
		$html .= '</div>';
		return $html;
	}
	/**
	 * Check if an IP address is whitelisted
	 */
	public static function is_whitelisted_ip($ip) {
		if (empty($ip)) {
			return false;
		}
		$whitelist = get_option('ml_ip_whitelist', array());
		return in_array($ip, $whitelist);
	}
	
	/**
	 * AJAX handler for loading service-specific content
	 */
	public function load_service_content_ajax() {
		// Verify nonce
		if (!wp_verify_nonce($_POST['_wpnonce'], 'load_service_content')) {
			wp_send_json_error('Security verification failed');
		}
		
		// Check permissions
		if (!current_user_can('manage_options')) {
			wp_send_json_error('Insufficient permissions');
		}
		
		global $wpdb;
		
		$town_id = intval($_POST['town_id']);
		$template_id = intval($_POST['template_id']);
		
		if (!$town_id || !$template_id) {
			wp_send_json_error('Missing required parameters');
		}
		
		// Get existing service content
		$table_name = $wpdb->prefix . 'mlocation_town_service_content';
		$content = $wpdb->get_row($wpdb->prepare(
			"SELECT * FROM {$table_name} WHERE town_id = %d AND template_id = %d",
			$town_id, $template_id
		), ARRAY_A);
		
		if ($content) {
			// Return existing location-specific content
			wp_send_json_success($content);
		} else {
			// Return empty fields (DO NOT pre-populate with template generic content)
			// The frontend should start with empty fields for customization
			wp_send_json_success(array(
				'service_description1' => '',
				'service_description2' => '',
				'service_description3' => '',
				'service_description4' => '',
				'service_description5' => ''
			));
		}
	}

	
}
