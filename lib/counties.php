<?php

class MultiLocations_Counties extends WP_List_Table {

	/** Class constructor */
	public function __construct() {

		parent::__construct([
			'singular' => __('County', 'ml'), //singular name of the listed records
			'plural' => __('Counties', 'ml'), //plural name of the listed records
			'ajax' => false, //should this table support ajax?

		]);

	}

	/**
	 * Retrieve countys’s data from the database
	 *
	 * @param int $per_page
	 * @param int $page_number
	 *
	 * @return mixed
	 */
	public static function get_counties($per_page = 10, $page_number = 1) {

		global $wpdb;

		$sql = "SELECT id, county_name, slug, country_id, created, modified FROM {$wpdb->prefix}mlocation_county";

		// Safe ORDER BY handling with whitelist
		$allowed_orderby = array('id', 'county_name', 'slug', 'country_id', 'created', 'modified');
		$orderby = 'id'; // default
		if (!empty($_REQUEST['orderby']) && in_array($_REQUEST['orderby'], $allowed_orderby, true)) {
			$orderby = $_REQUEST['orderby'];
		}
		
		$order = 'ASC'; // default
		if (!empty($_REQUEST['order']) && strtoupper($_REQUEST['order']) === 'DESC') {
			$order = 'DESC';
		}
		$where = false;
		if (isset($_GET['country-filter']) && $_GET['country-filter'] > 0) {
			$country_filter = absint($_GET['country-filter']);
			$sql .= $wpdb->prepare(' WHERE country_id = %d', $country_filter);
			$where = true;
		}
		if (isset($_POST['s']) && !empty($_POST['s'])) {
			$search_term = '%' . $wpdb->esc_like(sanitize_text_field($_POST['s'])) . '%';
			if ($where) {
				$sql .= $wpdb->prepare(' AND county_name LIKE %s', $search_term);
			} else {
				$sql .= $wpdb->prepare(' WHERE county_name LIKE %s', $search_term);
			}
			$where = true;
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
	public static function delete_county($id) {
		global $wpdb;
		$wpdb->delete($wpdb->prefix . "mlocation_images", array('county_id' => $id));
		$wpdb->delete(
			"{$wpdb->prefix}mlocation_county",
			['id' => $id],
			['%d']
		);
		$sql = $wpdb->prepare("SELECT * FROM {$wpdb->prefix}mlocation_town WHERE county_id = %d", $id);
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

	/**
	 * Returns the count of records in the database.
	 *
	 * @return null|string
	 */
	public static function record_count() {
		global $wpdb;

		$sql = "SELECT COUNT(*) FROM {$wpdb->prefix}mlocation_county";
		$where = false;
		if (isset($_GET['country-filter']) && $_GET['country-filter'] > 0) {
			$country_filter = absint($_GET['country-filter']);
			$sql .= $wpdb->prepare(' WHERE country_id = %d', $country_filter);
			$where = true;
		}
		if (isset($_POST['s']) && !empty($_POST['s'])) {
			$search_term = '%' . $wpdb->esc_like(sanitize_text_field($_POST['s'])) . '%';
			if ($where) {
				$sql .= $wpdb->prepare(' AND county_name LIKE %s', $search_term);
			} else {
				$sql .= $wpdb->prepare(' WHERE county_name LIKE %s', $search_term);
			}
			$where = true;
		}
		return $wpdb->get_var($sql);
	}

	/** Text displayed when no customer data is available */
	public function no_items() {
		_e('No county avaliable.', 'sp');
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
		case 'county_name':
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
	function column_county_name($item) {

		$delete_nonce = wp_create_nonce('ml_delete_county');

		$title = '<strong>' . $item['county_name'] . '</strong>';

		$actions = [
			'edit' => sprintf('<a href="?page=edit-county&countyid=%s&_wpnonce=%s">Edit</a>', absint($item['id']), $delete_nonce),
			'delete' => sprintf('<a href="?page=location-settings&tab=locations&subtab=counties&action=%s&county=%s&_wpnonce=%s">Delete</a>', 'delete', absint($item['id']), $delete_nonce),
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
			'county_name' => __('County', 'ml'),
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
			'county_name' => array('county_name', true),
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

		$per_page = $this->get_items_per_page('counties_per_page', 10);
		$current_page = $this->get_pagenum();
		$total_items = self::record_count();

		$this->set_pagination_args([
			'total_items' => $total_items, //WE have to calculate the total number of items
			'per_page' => $per_page, //WE have to determine how many items to show on a page
		]);

		$this->items = self::get_counties($per_page, $current_page);
	}

	public function process_bulk_action() {

		//Detect when a bulk action is being triggered...
		if ('delete' === $this->current_action()) {

			// In our file that handles the request, verify the nonce.
			$nonce = esc_attr($_REQUEST['_wpnonce']);

			if (!wp_verify_nonce($nonce, 'ml_delete_county')) {
				die('Go get a life script kiddies');
			} else {
				self::delete_county(absint($_GET['county']));
				wp_safe_redirect(add_query_arg(array('page' => 'location-settings', 'tab' => 'locations', 'subtab' => 'counties', 'deleted' => 1), admin_url('admin.php')));
				exit;
			}

		}

		// If the delete bulk action is triggered
		if ((isset($_POST['action']) && $_POST['action'] == 'bulk-delete')
			|| (isset($_POST['action2']) && $_POST['action2'] == 'bulk-delete')
		) {
			// Security: Verify nonce and capabilities
			if (!wp_verify_nonce($_POST['_wpnonce'] ?? '', 'bulk-counties') || !current_user_can('manage_options')) {
				wp_die('Security check failed');
			}

			$delete_ids = array_map('absint', $_POST['bulk-delete'] ?? []);

			// loop over the array of record IDs and delete them
			foreach ($delete_ids as $id) {
				self::delete_county($id);

			}

			// esc_url_raw() is used to prevent converting ampersand in url to "#038;"
			// add_query_arg() return the current url
			wp_safe_redirect(add_query_arg(array('page' => 'location-settings', 'tab' => 'locations', 'subtab' => 'counties', 'deleted' => 1), admin_url('admin.php')));
			exit;
		}
	}
	function extra_tablenav($which) {
		global $wpdb, $testiURL, $tablename, $tablet;
		$move_on_url = '&country-filter=';
		if ($which == "top") {
			?>
        <div class="alignleft actions bulkactions">
        <?php
$countries = $wpdb->get_results('SELECT * FROM  ' . $wpdb->prefix . 'mlocation_country', ARRAY_A);
			if ($countries) {
				?>
            <select name="county_name-filter" class="ewc-filter-country">
                <option value="">Filter by Country</option>
                <option value="all">All Countries</option>
                <?php
foreach ($countries as $country) {
					$selected = '';
					if ($_GET['country-filter'] == $country['id']) {
						$selected = ' selected = "selected"';
					}

					?>
                <option value="<?php echo $move_on_url . $country['id']; ?>" <?php echo $selected; ?>><?php echo $country['country_name']; ?></option>
                <?php

				}
				?>
            </select>
            <?php
}
			?>
        </div>
        <?php
}
		if ($which == "bottom") {
			//The code that goes after the table is there

		}
	}
}