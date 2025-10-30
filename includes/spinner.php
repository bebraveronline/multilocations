<?php
// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

class MultiLocations_Spinner {
	const TRANSIENT_KEY_FORMAT = 'quick_spin_cached_%s';
	const MAX_CACHE_FILES = 1000;
	const MAX_CACHE_SIZE_MB = 50;
	const CACHE_CLEANUP_BATCH_SIZE = 100;
	
	private $cache_expiry = 0;
	private $disableCache = false;
	private $cache_dir = '';

	public function __construct( $options ) {
		$this->cache_expiry = (int) $options['cache']*3600;
		$this->disableCache = ($options['disableCache']=="true");
		
		$upload_dir = wp_upload_dir();
		$this->cache_dir = $upload_dir['basedir'] . '/spinner_cache';
		
		$this->ensure_cache_directory();
		$this->schedule_cleanup_if_needed();
	}

	public function spin( $text ) {
		

		$text = trim( strval( $text ) );
	
		$cache_expiry = $this->cache_expiry;

		$transient_key = $this->transient_key( $text );
		if(!$this->disableCache){
			$cached = $this->get_spinner_cache( $transient_key );

			if ( ! empty( $cached ) ) {
				return $cached;
			}
		}

		
		// No cached version available, do spin
		$spun = $this->do_spin( $text );

			global $wpdb;

			$request_uri = isset($_SERVER['REQUEST_URI']) ? sanitize_text_field(wp_unslash($_SERVER['REQUEST_URI'])) : '';
			$http_host = isset($_SERVER['HTTP_HOST']) ? sanitize_text_field(wp_unslash($_SERVER['HTTP_HOST'])) : '';

			if (!preg_match('/wp-admin/i', $request_uri) && !preg_match('/wp-content/i', $request_uri) &&
			 !preg_match('/wp-json/i', $request_uri) && !preg_match('/elementor-preview/i', $request_uri)) {
				$url = $http_host . $request_uri;
				$opt = 'quick_spin_cached_' . '|' . $url . '|';
				if(!$this->disableCache){
					$this->set_spinner_cache($transient_key, $spun, $cache_expiry);
				}

			}
		
		return $spun;
	}

	private function get_spinner_cache($key) 
	{
		$cache_file = $this->get_cache_file_path($key);
		
		if (!is_file($cache_file)) {
			return false;
		}
		
		$file_data = $this->read_cache_file($cache_file);
		if (!$file_data) {
			return false;
		}
		
		if ($file_data['expires'] > 0 && $file_data['expires'] < time()) {
			unlink($cache_file);
			return false;
		}
		
		touch($cache_file);
		return $file_data['content'];
	}

	private function set_spinner_cache($key, $value, $expiry) 
	{
		$this->cleanup_cache_if_needed();
		
		$expires_time = 0;
		if ($expiry > 0) {
			$expires_time = time() + $expiry;
		}
		
		$request_uri = isset($_SERVER['REQUEST_URI']) ? sanitize_text_field(wp_unslash($_SERVER['REQUEST_URI'])) : '';
		$http_host = isset($_SERVER['HTTP_HOST']) ? sanitize_text_field(wp_unslash($_SERVER['HTTP_HOST'])) : '';

		$cache_data = array(
			'content' => $value,
			'expires' => $expires_time,
			'created' => time(),
			'url' => $http_host . $request_uri
		);

		$cache_file = $this->get_cache_file_path($key);
		$serialized_data = wp_json_encode($cache_data);

		if ($serialized_data === false) {
			error_log('Multi-Locations cache encode error');
			return;
		}

		try {
			$result = file_put_contents($cache_file, $serialized_data, LOCK_EX);
			if ($result === false) {
				error_log('Multi-Locations cache write error for key: ' . $key);
			}
		} catch (Exception $e) {
			error_log('Multi-Locations cache write error: ' . $e->getMessage());
		}
	}

	private function do_spin( $text ) {
		
		return preg_replace_callback(
			'/\{(((?>[^\{\}]+)|(?R))*)\}/x',
			array( $this, 'replace' ),
			$text
		);
	}

	private function replace( $text ) {
		$original = $text[0];
		$text = $this->do_spin( $text[1] );
		$parts = explode( '|', $text );
		if (count($parts)>1) {
			return $parts[array_rand($parts)];
		} else {
			return $original;
		}
		
	}

	function transient_key( $text ) {
		$request_uri = isset($_SERVER['REQUEST_URI']) ? sanitize_text_field(wp_unslash($_SERVER['REQUEST_URI'])) : '';
		$http_host = isset($_SERVER['HTTP_HOST']) ? sanitize_text_field(wp_unslash($_SERVER['HTTP_HOST'])) : '';
		$url = $http_host . $request_uri;
		$normalized_url = $this->normalize_url($url);
		$key_data = array(
			'text_hash' => md5($text),
			'url_hash' => md5($normalized_url),
			'cache_expiry' => $this->cache_expiry
		);
		$json_key = wp_json_encode($key_data);
		return md5($json_key !== false ? $json_key : '');
	}
	
	private function normalize_url($url) {
		$parsed = parse_url($url);
		$normalized = ($parsed['host'] ?? '') . ($parsed['path'] ?? '');
		
		if (!empty($parsed['query'])) {
			parse_str($parsed['query'], $params);
			ksort($params);
			$normalized .= '?' . http_build_query($params);
		}
		
		return $normalized;
	}
	
	private function get_cache_file_path($key) {
		return $this->cache_dir . '/' . substr($key, 0, 2) . '/' . $key . '.cache';
	}
	
	private function ensure_cache_directory() {
		if (!file_exists($this->cache_dir)) {
			wp_mkdir_p($this->cache_dir);
		}
		
		for ($i = 0; $i < 256; $i++) {
			$subdir = $this->cache_dir . '/' . sprintf('%02x', $i);
			if (!file_exists($subdir)) {
				wp_mkdir_p($subdir);
			}
		}
	}
	
	private function read_cache_file($cache_file) {
		$content = file_get_contents($cache_file);
		if ($content === false) {
			return false;
		}

		$data = json_decode($content, true);
		if ($data === null || !is_array($data)) {
			return false;
		}

		// Validate expected cache structure
		if (!isset($data['content']) || !isset($data['expires']) || !isset($data['created'])) {
			return false;
		}

		return $data;
	}
	
	public function cleanup_cache_if_needed() {
		$last_cleanup = get_option('multilocation_last_cache_cleanup', 0);
		$cleanup_interval = 3600;
		
		if (time() - $last_cleanup < $cleanup_interval) {
			return;
		}
		
		update_option('multilocation_last_cache_cleanup', time());
		
		$this->cleanup_expired_files();
		$this->enforce_cache_limits();
	}
	
	private function cleanup_expired_files() {
		$iterator = new RecursiveIteratorIterator(
			new RecursiveDirectoryIterator($this->cache_dir, RecursiveDirectoryIterator::SKIP_DOTS)
		);
		
		$cleaned = 0;
		foreach ($iterator as $file) {
			if ($file->isFile() && $file->getExtension() === 'cache') {
				$file_data = $this->read_cache_file($file->getPathname());
				if ($file_data && $file_data['expires'] > 0 && $file_data['expires'] < time()) {
					unlink($file->getPathname());
					$cleaned++;
				}
			}
			
			if ($cleaned >= self::CACHE_CLEANUP_BATCH_SIZE) {
				break;
			}
		}
	}
	
	private function enforce_cache_limits() {
		$cache_stats = $this->get_cache_stats();
		
		if ($cache_stats['file_count'] <= self::MAX_CACHE_FILES && 
			$cache_stats['size_mb'] <= self::MAX_CACHE_SIZE_MB) {
			return;
		}
		
		$files = array();
		$iterator = new RecursiveIteratorIterator(
			new RecursiveDirectoryIterator($this->cache_dir, RecursiveDirectoryIterator::SKIP_DOTS)
		);
		
		foreach ($iterator as $file) {
			if ($file->isFile() && $file->getExtension() === 'cache') {
				$files[] = array(
					'path' => $file->getPathname(),
					'mtime' => $file->getMTime(),
					'size' => $file->getSize()
				);
			}
		}
		
		usort($files, function($a, $b) {
			return $a['mtime'] - $b['mtime'];
		});
		
		$files_to_remove = max(0, count($files) - self::MAX_CACHE_FILES + self::CACHE_CLEANUP_BATCH_SIZE);
		
		for ($i = 0; $i < $files_to_remove && $i < count($files); $i++) {
			unlink($files[$i]['path']);
		}
	}
	
	private function get_cache_stats() {
		$stats = array('file_count' => 0, 'size_mb' => 0);
		
		if (!is_dir($this->cache_dir)) {
			return $stats;
		}
		
		$iterator = new RecursiveIteratorIterator(
			new RecursiveDirectoryIterator($this->cache_dir, RecursiveDirectoryIterator::SKIP_DOTS)
		);
		
		foreach ($iterator as $file) {
			if ($file->isFile() && $file->getExtension() === 'cache') {
				$stats['file_count']++;
				$stats['size_mb'] += $file->getSize() / (1024 * 1024);
			}
		}
		
		return $stats;
	}
	
	private function schedule_cleanup_if_needed() {
		if (!wp_next_scheduled('multilocation_cache_cleanup')) {
			wp_schedule_event(time(), 'hourly', 'multilocation_cache_cleanup');
		}
	}
	
	public function cleanup_all_cache() {
		if (is_dir($this->cache_dir)) {
			$iterator = new RecursiveIteratorIterator(
				new RecursiveDirectoryIterator($this->cache_dir, RecursiveDirectoryIterator::SKIP_DOTS),
				RecursiveIteratorIterator::CHILD_FIRST
			);
			
			foreach ($iterator as $file) {
				if ($file->isFile()) {
					unlink($file->getPathname());
				} elseif ($file->isDir()) {
					rmdir($file->getPathname());
				}
			}
			
			rmdir($this->cache_dir);
		}
		
		delete_option('multilocation_last_cache_cleanup');
		wp_clear_scheduled_hook('multilocation_cache_cleanup');
	}
	
	public function get_cache_info() {
		$stats = $this->get_cache_stats();
		$last_cleanup = get_option('multilocation_last_cache_cleanup', 0);
		
		return array(
			'file_count' => $stats['file_count'],
			'size_mb' => round($stats['size_mb'], 2),
			'max_files' => self::MAX_CACHE_FILES,
			'max_size_mb' => self::MAX_CACHE_SIZE_MB,
			'last_cleanup' => $last_cleanup ? date('Y-m-d H:i:s', $last_cleanup) : 'Never',
			'next_scheduled_cleanup' => wp_next_scheduled('multilocation_cache_cleanup') ? 
				date('Y-m-d H:i:s', wp_next_scheduled('multilocation_cache_cleanup')) : 'Not scheduled'
		);
	}
}
