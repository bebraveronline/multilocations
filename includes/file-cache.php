<?php
// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

class MultiLocations_FileCache {
    const MAX_CACHE_FILES = 1000;
    const MAX_CACHE_SIZE_MB = 50;
    const CACHE_CLEANUP_BATCH_SIZE = 100;
    
    private $cache_dir = '';
    private $default_expiry = 0;
    private $disabled = false;
    
    public function __construct($options = array()) {
        $this->default_expiry = isset($options['expiry']) ? (int)$options['expiry'] : 3600;
        $this->disabled = isset($options['disabled']) ? (bool)$options['disabled'] : false;
        
        $upload_dir = wp_upload_dir();
        $cache_suffix = isset($options['cache_dir_suffix']) ? $options['cache_dir_suffix'] : '';
        $this->cache_dir = $upload_dir['basedir'] . '/cache/multilocation' . $cache_suffix;
        
        $this->ensure_cache_directory();
        $this->schedule_cleanup_if_needed();
    }
    
    public function get($key) {
        if ($this->disabled) {
            return false;
        }
        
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
    
    public function set($key, $value, $expiry = null) {
        if ($this->disabled) {
            return false;
        }
        
        $this->cleanup_cache_if_needed();
        
        $expiry = $expiry ?? $this->default_expiry;
        $expires_time = $expiry > 0 ? time() + $expiry : 0;
        
        $cache_data = array(
            'content' => $value,
            'expires' => $expires_time,
            'created' => time(),
            'key' => $key
        );
        
        $cache_file = $this->get_cache_file_path($key);
        $serialized_data = wp_json_encode($cache_data);

        if ($serialized_data === false) {
            error_log('Multi-Locations cache encode error for key: ' . $key);
            return false;
        }

        try {
            $result = file_put_contents($cache_file, $serialized_data, LOCK_EX);
            if ($result === false) {
                error_log('Multi-Locations cache write error for key: ' . $key);
                return false;
            }
            return true;
        } catch (Exception $e) {
            error_log('Multi-Locations cache write error: ' . $e->getMessage());
            return false;
        }
    }
    
    public function delete($key) {
        $cache_file = $this->get_cache_file_path($key);
        if (is_file($cache_file)) {
            return unlink($cache_file);
        }
        return true;
    }
    
    public function exists($key) {
        if ($this->disabled) {
            return false;
        }
        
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
        
        return true;
    }
    
    public function flush() {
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
        
        $this->ensure_cache_directory();
        return true;
    }
    
    public function get_stats() {
        $stats = array('file_count' => 0, 'size_mb' => 0, 'oldest_file' => null);
        
        if (!is_dir($this->cache_dir)) {
            return $stats;
        }
        
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($this->cache_dir, RecursiveDirectoryIterator::SKIP_DOTS)
        );
        
        $oldest_time = time();
        foreach ($iterator as $file) {
            if ($file->isFile() && $file->getExtension() === 'cache') {
                $stats['file_count']++;
                $stats['size_mb'] += $file->getSize() / (1024 * 1024);
                
                $mtime = $file->getMTime();
                if ($mtime < $oldest_time) {
                    $oldest_time = $mtime;
                    $stats['oldest_file'] = date('Y-m-d H:i:s', $mtime);
                }
            }
        }
        
        $stats['size_mb'] = round($stats['size_mb'], 2);
        return $stats;
    }
    
    public function get_info() {
        $stats = $this->get_stats();
        $last_cleanup = get_option('multilocation_last_cache_cleanup', 0);
        
        return array(
            'file_count' => $stats['file_count'],
            'size_mb' => $stats['size_mb'],
            'oldest_file' => $stats['oldest_file'],
            'max_files' => self::MAX_CACHE_FILES,
            'max_size_mb' => self::MAX_CACHE_SIZE_MB,
            'last_cleanup' => $last_cleanup ? date('Y-m-d H:i:s', $last_cleanup) : 'Never',
            'next_scheduled_cleanup' => wp_next_scheduled('multilocation_cache_cleanup') ? 
                date('Y-m-d H:i:s', wp_next_scheduled('multilocation_cache_cleanup')) : 'Not scheduled',
            'disabled' => $this->disabled
        );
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
        if (!is_dir($this->cache_dir)) {
            return;
        }
        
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
        $cache_stats = $this->get_stats();
        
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
    
    private function schedule_cleanup_if_needed() {
        if (!wp_next_scheduled('multilocation_cache_cleanup')) {
            wp_schedule_event(time(), 'hourly', 'multilocation_cache_cleanup');
        }
    }
}