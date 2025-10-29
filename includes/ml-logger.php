<?php
/**
 * Multi Locations Logger
 * 
 * Centralized logging system with admin controls
 * 
 * @package MultiLocations
 * @since 3.2.76
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

class MultiLocations_Logger {
    
    private static $instance = null;
    private $log_file_path;
    private $max_log_size = 5242880; // 5MB
    private $max_log_entries = 1000;
    
    private function __construct() {
        $this->log_file_path = WP_CONTENT_DIR . '/ml-debug.log';
        
        // AJAX actions are now registered in MultiLocations_Admin class
        // to ensure they're registered at the right time in the WordPress lifecycle
    }
    
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    /**
     * Check if logging is enabled
     */
    public function is_logging_enabled() {
        // Default to FALSE - logging should be explicitly enabled
        return (bool) get_option('ml_logging_enabled', false);
    }
    
    /**
     * Enable/disable logging
     */
    public function set_logging_enabled($enabled) {
        $bool_enabled = (bool)$enabled;
        update_option('ml_logging_enabled', $bool_enabled);
        
        // Clear logs when disabling
        if (!$bool_enabled) {
            $this->clear_logs();
        }
    }
    
    /**
     * Main logging function
     */
    public function log($message, $level = 'INFO', $context = array()) {
        if (!$this->is_logging_enabled()) {
            return;
        }
        
        // Prevent recursive logging
        static $logging_in_progress = false;
        if ($logging_in_progress) {
            return;
        }
        $logging_in_progress = true;
        
        try {
            $timestamp = current_time('mysql');
            $formatted_message = $this->format_log_entry($timestamp, $level, $message, $context);
            
            // Check file size and rotate if necessary
            $this->rotate_log_if_needed();
            
            // Write to log file
            file_put_contents($this->log_file_path, $formatted_message . PHP_EOL, FILE_APPEND | LOCK_EX);
            
        } catch (Exception $e) {
            // Fail silently to prevent breaking the site
        }
        
        $logging_in_progress = false;
    }
    
    /**
     * Format log entry
     */
    private function format_log_entry($timestamp, $level, $message, $context) {
        $entry = "[{$timestamp}] [{$level}] {$message}";
        
        if (!empty($context)) {
            $entry .= ' | Context: ' . json_encode($context);
        }
        
        return $entry;
    }
    
    /**
     * Rotate log file if it gets too large
     */
    private function rotate_log_if_needed() {
        if (!file_exists($this->log_file_path)) {
            return;
        }
        
        if (filesize($this->log_file_path) > $this->max_log_size) {
            // Keep only the last 50% of the log
            $lines = file($this->log_file_path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
            if (count($lines) > 100) {
                $keep_lines = array_slice($lines, -500); // Keep last 500 lines
                file_put_contents($this->log_file_path, implode(PHP_EOL, $keep_lines) . PHP_EOL, LOCK_EX);
            }
        }
    }
    
    /**
     * Clear all logs
     */
    public function clear_logs() {
        if (file_exists($this->log_file_path)) {
            unlink($this->log_file_path);
        }
    }
    
    /**
     * Get log contents
     */
    public function get_logs($limit = 100) {
        if (!file_exists($this->log_file_path)) {
            return array();
        }
        
        $lines = file($this->log_file_path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if (!$lines) {
            return array();
        }
        
        // Return most recent entries first
        $lines = array_reverse($lines);
        
        if ($limit > 0) {
            $lines = array_slice($lines, 0, $limit);
        }
        
        return $lines;
    }
    
    /**
     * Get log statistics
     */
    public function get_log_stats() {
        if (!file_exists($this->log_file_path)) {
            return array(
                'exists' => false,
                'size' => 0,
                'lines' => 0,
                'last_modified' => null
            );
        }
        
        $lines = file($this->log_file_path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        
        return array(
            'exists' => true,
            'size' => filesize($this->log_file_path),
            'size_formatted' => size_format(filesize($this->log_file_path)),
            'lines' => count($lines),
            'last_modified' => filemtime($this->log_file_path)
        );
    }
    
    /**
     * AJAX handler for clearing logs
     */
    public function ajax_clear_logs() {
        check_ajax_referer('ml_admin_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_die('Unauthorized');
        }
        
        $this->clear_logs();
        
        wp_send_json_success(array(
            'message' => 'Logs cleared successfully'
        ));
    }
    
    /**
     * AJAX handler for downloading logs
     */
    public function ajax_download_logs() {
        // Handle both GET and POST nonce verification for download logs
        $nonce = $_POST['nonce'] ?? $_GET['nonce'] ?? '';
        if (!wp_verify_nonce($nonce, 'ml_admin_nonce')) {
            wp_die('Security check failed');
        }
        
        if (!current_user_can('manage_options')) {
            wp_die('Unauthorized');
        }
        
        if (!file_exists($this->log_file_path)) {
            wp_die('No log file found');
        }
        
        $filename = 'ml-debug-' . date('Y-m-d-H-i-s') . '.log';
        
        header('Content-Type: application/octet-stream');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Content-Length: ' . filesize($this->log_file_path));
        
        readfile($this->log_file_path);
        exit;
    }
    
    /**
     * AJAX handler for toggling logging
     */
    public function ajax_toggle_logging() {
        check_ajax_referer('ml_admin_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_die('Unauthorized');
        }
        
        $enabled = isset($_POST['enabled']) ? filter_var($_POST['enabled'], FILTER_VALIDATE_BOOLEAN) : false;
        
        
        $this->set_logging_enabled($enabled);
        
        // Verify it was set correctly
        $actual_state = $this->is_logging_enabled();
        
        wp_send_json_success(array(
            'enabled' => $actual_state,
            'message' => $actual_state ? 'Logging enabled' : 'Logging disabled and logs cleared'
        ));
    }
    
    /**
     * AJAX handler for getting logs
     */
    public function ajax_get_logs() {
        check_ajax_referer('ml_admin_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_die('Unauthorized');
        }
        
        $limit = isset($_POST['limit']) ? intval($_POST['limit']) : 100;
        $filter = isset($_POST['filter']) ? sanitize_text_field($_POST['filter']) : '';
        
        $logs = $this->get_logs($limit);
        
        // Apply filter if provided
        if (!empty($filter)) {
            $logs = array_filter($logs, function($line) use ($filter) {
                return stripos($line, $filter) !== false;
            });
        }
        
        wp_send_json_success(array(
            'logs' => $logs,
            'stats' => $this->get_log_stats()
        ));
    }
    
    /**
     * Convenience methods for different log levels
     */
    public function debug($message, $context = array()) {
        $this->log($message, 'DEBUG', $context);
    }
    
    public function info($message, $context = array()) {
        $this->log($message, 'INFO', $context);
    }
    
    public function warning($message, $context = array()) {
        $this->log($message, 'WARNING', $context);
    }
    
    public function error($message, $context = array()) {
        $this->log($message, 'ERROR', $context);
    }
}

// Initialize logger
MultiLocations_Logger::get_instance();

/**
 * Quick helper function for logging throughout the plugin
 */
function ml_log($message, $level = 'DEBUG', $context = array()) {
    $logger = MultiLocations_Logger::get_instance();
    $logger->log($message, $level, $context);
}