<?php

class MultiLocations_Countries extends WP_List_Table {

	/** Class constructor */
	public function __construct() {

		parent::__construct([
			'singular' => __('Country', 'ml'), //singular name of the listed records
			'plural' => __('Countries', 'ml'), //plural name of the listed records
			'ajax' => false, //should this table support ajax?

		]);

	}

	/**
	 * Retrieve countrys’s data from the database
	 *
	 * @param int $per_page
	 * @param int $page_number
	 *
	 * @return mixed
	 */
	public static function get_countries($per_page = 10, $page_number = 1) {

		global $wpdb;

		$sql = "SELECT id, country_name, slug, created, modified FROM {$wpdb->prefix}mlocation_country";

		// Safe ORDER BY handling with whitelist
		$allowed_orderby = array('id', 'country_name', 'slug', 'created', 'modified');
		$orderby = 'id'; // default
		if (!empty($_REQUEST['orderby']) && in_array($_REQUEST['orderby'], $allowed_orderby, true)) {
			$orderby = $_REQUEST['orderby'];
		}
		
		$order = 'ASC'; // default
		if (!empty($_REQUEST['order']) && strtoupper($_REQUEST['order']) === 'DESC') {
			$order = 'DESC';
		}
		
		// Handle WHERE clause first (before ORDER BY)
		if (isset($_POST['s']) && !empty($_POST['s'])) {
			$search_term = '%' . $wpdb->esc_like(sanitize_text_field($_POST['s'])) . '%';
			$sql .= $wpdb->prepare(' WHERE country_name LIKE %s', $search_term);
		}
		
		// Safe ORDER BY - validated against whitelist
		$sql .= sprintf(' ORDER BY %s %s', esc_sql($orderby), esc_sql($order));
		
		// Safe LIMIT/OFFSET with proper integer validation
		$per_page = absint($per_page);
		$offset = absint(($page_number - 1) * $per_page);
		$sql .= $wpdb->prepare(' LIMIT %d OFFSET %d', $per_page, $offset);

		$result = $wpdb->get_results($sql, 'ARRAY_A');
		return $result;
	}
	/**
	 * Delete a customer record.
	 *
	 * @param int $id customer ID
	 */
	public static function delete_country($id) {
		global $wpdb;
		$wpdb->delete($wpdb->prefix . "mlocation_images", array('country_id' => $id));
		$wpdb->delete(
			"{$wpdb->prefix}mlocation_country",
			['id' => $id],
			['%d']
		);

		$sql = $wpdb->prepare("SELECT * FROM {$wpdb->prefix}mlocation_county WHERE country_id = %d", $id);
		$counties = $wpdb->get_results($sql, 'ARRAY_A');
		if (!empty($counties)) {
			foreach ($counties as $key => $county) {

				$wpdb->delete(
					"{$wpdb->prefix}mlocation_town",
					['id' => $county['id']],
					['%d']
				);
				$wpdb->delete($wpdb->prefix . "mlocation_images", array('county_id' => $county['id']));

				$sql = $wpdb->prepare("SELECT * FROM {$wpdb->prefix}mlocation_town WHERE county_id = %d", $county['id']);
				$towns = $wpdb->get_results($sql, 'ARRAY_A');
				if (!empty($towns)) {
					foreach ($towns as $key => $town) {
						$wpdb->delete(
							"{$wpdb->prefix}mlocation_town",
							['id' => $town['id']],
							['%d']
						);
						$wpdb->delete($wpdb->prefix . "mlocation_images", array('town_id' => $town['id']));
					}

				}
			}

		}

	}

	/**
	 * Returns the count of records in the database.
	 *
	 * @return null|string
	 */
	public static function record_count() {
		global $wpdb;

		$sql = "SELECT COUNT(*) FROM {$wpdb->prefix}mlocation_country";

		if (isset($_POST['s']) && !empty($_POST['s'])) {
			$search_term = '%' . $wpdb->esc_like(sanitize_text_field($_POST['s'])) . '%';
			$sql .= $wpdb->prepare(' WHERE country_name LIKE %s', $search_term);
		}
		return $wpdb->get_var($sql);
	}

	/** Text displayed when no customer data is available */
	public function no_items() {
		_e('No country avaliable.', 'sp');
	}

	/**
	 * Render a column when no column specific method exist.
	 *
	 * @param array $item
	 * @param string $column_name
	 *
	 * @return mixed
	 */
	public function column_default($item, $column_name) {
		switch ($column_name) {
		case 'id':
		case 'country_name':
		case 'slug':
			return isset($item[$column_name]) ? $item[$column_name] : '';
		default:
			return '';
		}
	}

	/**
	 * Render the bulk edit checkbox
	 *
	 * @param array $item
	 *
	 * @return string
	 */
	function column_cb($item) {
		return sprintf(
			'<input type="checkbox" name="bulk-delete[]" value="%s" />', $item['id']
		);
	}

	/**
	 * Method for name column
	 *
	 * @param array $item an array of DB data
	 *
	 * @return string
	 */
	function column_country_name($item) {
		$delete_nonce = wp_create_nonce('ml_delete_country');

		$title = '<strong>' . $item['country_name'] . '</strong>';

		$actions = [
			'edit' => sprintf('<a href="?page=edit-country&countryid=%s&_wpnonce=%s">Edit</a>', absint($item['id']), $delete_nonce),
			'delete' => sprintf('<a href="?page=location-settings&tab=locations&subtab=countries&action=%s&country=%s&_wpnonce=%s">Delete</a>', 'delete', absint($item['id']), $delete_nonce),
		];

		return $title . $this->row_actions($actions);
	}

	/**
	 *  Associative array of columns
	 *
	 * @return array
	 */
	function get_columns() {
		$columns = [
			'cb' => '<input type="checkbox" />',
			'id' => __('ID', 'ml'),
			'country_name' => __('Country', 'ml'),
			'slug' => __('Slug', 'ml'),
		];

		return $columns;
	}

	/**
	 * Columns to make sortable.
	 *
	 * @return array
	 */
	public function get_sortable_columns() {
		$sortable_columns = array(
			'id' => array('id', true),
			'country_name' => array('country_name', true),
			'slug' => array('slug', false),
		);

		return $sortable_columns;
	}

	/**
	 * Define which columns are hidden
	 *
	 * @return array
	 */
	public function get_hidden_columns() {
		return array();
	}

	/**
	 * Returns an associative array containing the bulk action
	 *
	 * @return array
	 */
	public function get_bulk_actions() {
		$actions = [
			'bulk-delete' => 'Delete',
		];

		return $actions;
	}

	/**
	 * Handles data query and filter, sorting, and pagination.
	 */
	public function prepare_items() {

		$columns = $this->get_columns();
		$hidden = $this->get_hidden_columns();
		$sortable = $this->get_sortable_columns();
		$this->_column_headers = array($columns, $hidden, $sortable);

		/** Process bulk action */
		$this->process_bulk_action();

		$per_page = $this->get_items_per_page('countries_per_page', 10);
		$current_page = $this->get_pagenum();
		$total_items = self::record_count();

		$this->set_pagination_args([
			'total_items' => $total_items, //WE have to calculate the total number of items
			'per_page' => $per_page, //WE have to determine how many items to show on a page
		]);

		$this->items = self::get_countries($per_page, $current_page);
	}

	public function process_bulk_action() {

		//Detect when a bulk action is being triggered...
		if ('delete' === $this->current_action()) {

			// In our file that handles the request, verify the nonce.
			$nonce = esc_attr($_REQUEST['_wpnonce']);

			if (!wp_verify_nonce($nonce, 'ml_delete_country')) {
				die('Go get a life script kiddies');
			} else {
				self::delete_country(absint($_GET['country']));
				wp_safe_redirect(add_query_arg(array('page' => 'location-settings', 'tab' => 'locations', 'subtab' => 'countries', 'deleted' => 1), admin_url('admin.php')));
				exit;
			}

		}

		// If the delete bulk action is triggered
		if ((isset($_POST['action']) && $_POST['action'] == 'bulk-delete')
			|| (isset($_POST['action2']) && $_POST['action2'] == 'bulk-delete')
		) {
			// Security: Verify nonce and capabilities
			if (!wp_verify_nonce($_POST['_wpnonce'] ?? '', 'bulk-countries') || !current_user_can('manage_options')) {
				wp_die('Security check failed');
			}

			$delete_ids = array_map('absint', $_POST['bulk-delete'] ?? []);

			// loop over the array of record IDs and delete them
			foreach ($delete_ids as $id) {
				self::delete_country($id);

			}
			wp_safe_redirect(add_query_arg(array('page' => 'location-settings', 'tab' => 'locations', 'subtab' => 'countries', 'deleted' => 1), admin_url('admin.php')));
			exit;
		}
	}


}