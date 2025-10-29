<?php

require_once __DIR__ . '/url-generator-interface.php';
require_once __DIR__ . '/subdomain-url-generator.php';
require_once __DIR__ . '/page-url-generator.php';

/**
 * URL Generator Factory
 * 
 * Creates the appropriate URL generator based on plugin mode setting
 */
class MultiLocations_UrlGeneratorFactory {
    
    /**
     * Create URL generator instance based on mode setting
     * 
     * @return MultiLocations_UrlGeneratorInterface
     */
    public static function create() {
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
        
        // Ensure options is an array
        if (!is_array($options)) {
            $options = array();
        }
        
        // Get the mode setting (default to subdomain for backward compatibility)
        $mode = $options['location_mode'] ?? 'subdomain';
        
        switch ($mode) {
            case 'page':
                return new MultiLocations_PageUrlGenerator();
            case 'subdomain':
            default:
                return new MultiLocations_SubdomainUrlGenerator();
        }
    }
    
    /**
     * Get current mode setting
     * 
     * @return string 'subdomain' or 'page'
     */
    public static function get_current_mode() {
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
        
        // Ensure options is an array
        if (!is_array($options)) {
            $options = array();
        }
        
        return $options['location_mode'] ?? 'subdomain';
    }
    
    /**
     * Set the location mode
     * 
     * @param string $mode 'subdomain' or 'page'
     * @return bool Success status
     */
    public static function set_mode($mode) {
        if (!in_array($mode, ['subdomain', 'page'])) {
            return false;
        }
        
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
        
        // Ensure options is an array
        if (!is_array($options)) {
            $options = array();
        }
        
        $options['location_mode'] = $mode;
        
        return update_option('multilocation_setting_option', $options);
    }
    
    /**
     * Get available modes
     * 
     * @return array
     */
    public static function get_available_modes() {
        return [
            'subdomain' => __('Subdomain Mode', 'cqp'),
            'page' => __('Page Mode', 'cqp')
        ];
    }
}