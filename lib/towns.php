<?php

class MultiLocations_Towns extends WP_List_Table {

	/** Class constructor */
	public function __construct() {

		parent::__construct([
			'singular' => __('Town', 'ml'), //singular name of the listed records
			'plural' => __('Towns', 'ml'), //plural name of the listed records
			'ajax' => false, //should this table support ajax?

		]);

	}

	/**
	 * Retrieve towns’s data from the database
	 *
	 * @param int $per_page
	 * @param int $page_number
	 *
	 * @return mixed
	 */
	public static function get_towns($per_page = 10, $page_number = 1) {

		global $wpdb;

		$sql = "SELECT id, town_name, slug, county_id, created, modified FROM {$wpdb->prefix}mlocation_town";

		// Safe ORDER BY handling with whitelist
		$allowed_orderby = array('id', 'town_name', 'slug', 'county_id', 'created', 'modified');
		$orderby = 'id'; // default
		if (!empty($_REQUEST['orderby']) && in_array($_REQUEST['orderby'], $allowed_orderby, true)) {
			$orderby = $_REQUEST['orderby'];
		}
		
		$order = 'ASC'; // default
		if (!empty($_REQUEST['order']) && strtoupper($_REQUEST['order']) === 'DESC') {
			$order = 'DESC';
		}
		$where = false;
		if (isset($_GET['county-filter']) && $_GET['county-filter'] > 0) {
			$county_filter = absint($_GET['county-filter']);
			$sql .= $wpdb->prepare(' WHERE county_id = %d', $county_filter);
			$where = true;
		}
		if (isset($_POST['s']) && !empty($_POST['s'])) {
			$search_term = '%' . $wpdb->esc_like(sanitize_text_field($_POST['s'])) . '%';
			if ($where) {
				$sql .= $wpdb->prepare(' AND town_name LIKE %s', $search_term);
			} else {
				$sql .= $wpdb->prepare(' WHERE town_name LIKE %s', $search_term);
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
	public static function delete_town($id) {
		global $wpdb;

		$wpdb->delete(
			"{$wpdb->prefix}mlocation_town",
			['id' => $id],
			['%d']
		);
		$wpdb->delete($wpdb->prefix . "mlocation_images", array('town_id' => $id));

	}

	/**
	 * Returns the count of records in the database.
	 *
	 * @return null|string
	 */
	public static function record_count() {
		global $wpdb;

		$sql = "SELECT COUNT(*) FROM {$wpdb->prefix}mlocation_town";
		$where = false;
		if (isset($_GET['county-filter']) && $_GET['county-filter'] > 0) {
			$county_filter = absint($_GET['county-filter']);
			$sql .= $wpdb->prepare(' WHERE county_id = %d', $county_filter);
			$where = true;
		}
		if (isset($_POST['s']) && !empty($_POST['s'])) {
			$search_term = '%' . $wpdb->esc_like(sanitize_text_field($_POST['s'])) . '%';
			if ($where) {
				$sql .= $wpdb->prepare(' AND town_name LIKE %s', $search_term);
			} else {
				$sql .= $wpdb->prepare(' WHERE town_name LIKE %s', $search_term);
			}
			$where = true;
		}
		return $wpdb->get_var($sql);
	}

	/** Text displayed when no customer data is available */
	public function no_items() {
		_e('No towns available.', 'sp');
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
		case 'town_name':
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
	function column_town_name($item) {

		$delete_nonce = wp_create_nonce('ml_delete_town');

		$title = '<strong>' . $item['town_name'] . '</strong>';

		$actions = [
			'edit' => sprintf('<a href="?page=edit-town&townid=%s&_wpnonce=%s">Edit</a>', absint($item['id']), $delete_nonce),
			'delete' => sprintf('<a href="?page=location-settings&tab=locations&subtab=towns&action=%s&town=%s&_wpnonce=%s">Delete</a>', 'delete', absint($item['id']), $delete_nonce),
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
			'town_name' => __('Town', 'ml'),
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
			'town_name' => array('town_name', true),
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

		$per_page = $this->get_items_per_page('towns_per_page', 10);
		$current_page = $this->get_pagenum();
		$total_items = self::record_count();

		$this->set_pagination_args([
			'total_items' => $total_items, //WE have to calculate the total number of items
			'per_page' => $per_page, //WE have to determine how many items to show on a page
		]);

		$this->items = self::get_towns($per_page, $current_page);
	}

	public function process_bulk_action() {

		//Detect when a bulk action is being triggered...
		if ('delete' === $this->current_action()) {

			// In our file that handles the request, verify the nonce.
			$nonce = esc_attr($_REQUEST['_wpnonce']);

			if (!wp_verify_nonce($nonce, 'ml_delete_town')) {
				die('Go get a life script kiddies');
			} else {
				self::delete_town(absint($_GET['town']));
				wp_safe_redirect(add_query_arg(array('page' => 'location-settings', 'tab' => 'locations', 'subtab' => 'towns', 'deleted' => 1), admin_url('admin.php')));
				exit;
			}

		}

		// If the delete bulk action is triggered
		if ((isset($_POST['action']) && $_POST['action'] == 'bulk-delete')
			|| (isset($_POST['action2']) && $_POST['action2'] == 'bulk-delete')
		) {
			// Security: Verify nonce and capabilities
			if (!wp_verify_nonce($_POST['_wpnonce'] ?? '', 'bulk-towns') || !current_user_can('manage_options')) {
				wp_die('Security check failed');
			}

			$delete_ids = array_map('absint', $_POST['bulk-delete'] ?? []);

			// loop over the array of record IDs and delete them
			foreach ($delete_ids as $id) {
				self::delete_town($id);

			}

			// esc_url_raw() is used to prevent converting ampersand in url to "#038;"
			// add_query_arg() return the current url
			wp_safe_redirect(add_query_arg(array('page' => 'location-settings', 'tab' => 'locations', 'subtab' => 'towns', 'deleted' => 1), admin_url('admin.php')));
			exit;
		}
	}
	function extra_tablenav($which) {
		global $wpdb, $testiURL, $tablename, $tablet;
		$move_on_url = '&county-filter=';
		if ($which == "top") {
			?>
        <div class="alignleft actions bulkactions">
        <?php
$counties = $wpdb->get_results('SELECT * FROM  ' . $wpdb->prefix . 'mlocation_county', ARRAY_A);
			if ($counties) {
				?>
            <select name="county_name-filter" class="ewc-filter-cat">
                <option value="">Filter by County</option>
                <option value="all">All Counties</option>
                <?php
foreach ($counties as $county) {
					$selected = '';
					if ($_GET['county-filter'] == $county['id']) {
						$selected = ' selected = "selected"';
					}

					?>
                <option value="<?php echo $move_on_url . $county['id']; ?>" <?php echo $selected; ?>><?php echo $county['county_name']; ?></option>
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