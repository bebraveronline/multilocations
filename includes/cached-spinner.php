<?php
// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

require_once plugin_dir_path(__FILE__) . 'content-spinner.php';
require_once plugin_dir_path(__FILE__) . 'file-cache.php';

class MultiLocations_CachedSpinner {
    
    private $spinner;
    private $cache;
    private $cache_enabled;
    
    public function __construct($options = array()) {
        $this->spinner = new MultiLocations_ContentSpinner();
        
        $cache_options = array(
            'expiry' => isset($options['cache']) ? (int)$options['cache'] * 3600 : 3600,
            'disabled' => isset($options['disableCache']) ? ($options['disableCache'] === "true") : false
        );
        
        $this->cache = new MultiLocations_FileCache($cache_options);
        $this->cache_enabled = !$cache_options['disabled'];
    }
    
    public function spin($text) {
        $text = trim(strval($text));
        
        if (empty($text)) {
            return $text;
        }
        
        if (!$this->should_cache_request()) {
            return $this->spinner->spin($text);
        }
        
        $cache_key = $this->get_cache_key($text);
        
        if ($this->cache_enabled) {
            $cached = $this->cache->get($cache_key);
            if ($cached !== false) {
                return $cached;
            }
        }
        
        $spun = $this->spinner->spin($text);
        
        if ($this->cache_enabled) {
            $this->cache->set($cache_key, $spun);
        }
        
        return $spun;
    }
    
    public function get_cache_info() {
        return $this->cache->get_info();
    }
    
    public function cleanup_cache() {
        return $this->cache->cleanup_cache_if_needed();
    }
    
    public function flush_cache() {
        return $this->cache->flush();
    }
    
    public function has_spin_syntax($text) {
        return $this->spinner->has_spin_syntax($text);
    }
    
    public function count_variations($text) {
        return $this->spinner->count_variations($text);
    }
    
    private function should_cache_request() {
        if (!isset($_SERVER['REQUEST_URI'])) {
            return false;
        }
        
        $exclude_patterns = array(
            '/wp-admin/',
            '/wp-content/',
            '/wp-json/',
            '/elementor-preview/'
        );
        
        $request_uri = $_SERVER['REQUEST_URI'];
        
        foreach ($exclude_patterns as $pattern) {
            if (strpos($request_uri, $pattern) !== false) {
                return false;
            }
        }
        
        return true;
    }
    
    private function get_cache_key($text) {
        $url = '';
        if (isset($_SERVER['HTTP_HOST']) && isset($_SERVER['REQUEST_URI'])) {
            $url = $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI'];
        }
        
        $context = array(
            'url' => $this->normalize_url($url),
            'text_length' => strlen($text)
        );
        
        return $this->spinner->generate_cache_key($text, $context);
    }
    
    private function normalize_url($url) {
        if (empty($url)) {
            return '';
        }
        
        $parsed = parse_url($url);
        $normalized = ($parsed['host'] ?? '') . ($parsed['path'] ?? '');
        
        if (!empty($parsed['query'])) {
            parse_str($parsed['query'], $params);
            ksort($params);
            $normalized .= '?' . http_build_query($params);
        }
        
        return $normalized;
    }
}