<?php
/**
 * Spin Groups Management
 * 
 * Handles creation, storage, and retrieval of reusable spinning groups
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

class MultiLocations_SpinGroups {
    
    const OPTION_KEY = 'multilocation_spin_groups';
    
    /**
     * Get all spin groups
     */
    public static function get_all_groups() {
        $groups = get_option(self::OPTION_KEY, array());
        return is_array($groups) ? $groups : array();
    }
    
    /**
     * Get specific spin group
     */
    public static function get_group($group_name) {
        $groups = self::get_all_groups();
        return isset($groups[$group_name]) ? $groups[$group_name] : null;
    }
    
    /**
     * Save spin group
     */
    public static function save_group($group_name, $options) {
        $groups = self::get_all_groups();
        
        // Sanitize group name
        $group_name = sanitize_key($group_name);
        
        // Sanitize options
        if (is_array($options)) {
            $options = array_map('sanitize_text_field', $options);
            $options = array_filter($options); // Remove empty options
        } else {
            // Handle comma-separated string
            $options = explode(',', $options);
            $options = array_map('trim', $options);
            $options = array_map('sanitize_text_field', $options);
            $options = array_filter($options);
        }
        
        if (!empty($group_name) && !empty($options)) {
            $groups[$group_name] = $options;
            return update_option(self::OPTION_KEY, $groups);
        }
        
        return false;
    }
    
    /**
     * Delete spin group
     */
    public static function delete_group($group_name) {
        $groups = self::get_all_groups();
        
        if (isset($groups[$group_name])) {
            unset($groups[$group_name]);
            return update_option(self::OPTION_KEY, $groups);
        }
        
        return false;
    }
    
    /**
     * Process shortcodes in content
     */
    public static function process_shortcodes($content) {
        // Load content spinner
        if (!class_exists('MultiLocations_ContentSpinner')) {
            require_once plugin_dir_path(__FILE__) . 'content-spinner.php';
        }
        
        // Convert shortcode format [group_name] to bracket format [option1|option2=group_name]
        $content = preg_replace_callback(
            '/\[([a-zA-Z0-9_-]+)\]/',
            array(__CLASS__, 'convert_shortcode_to_bracket'),
            $content
        );
        
        // Process with content spinner
        $spinner = new MultiLocations_ContentSpinner();
        return $spinner->spin($content);
    }
    
    /**
     * Convert shortcode to bracket format
     */
    private static function convert_shortcode_to_bracket($matches) {
        $group_name = $matches[1];
        $group_options = self::get_group($group_name);
        
        if ($group_options && is_array($group_options)) {
            // Convert to bracket format: [option1|option2|option3=group_name]
            $options_string = implode('|', $group_options);
            return '[' . $options_string . '=' . $group_name . ']';
        }
        
        // Return original if group not found
        return $matches[0];
    }
    
    /**
     * Get usage statistics for groups
     */
    public static function get_usage_stats() {
        $groups = self::get_all_groups();
        $stats = array();
        
        foreach ($groups as $group_name => $options) {
            $stats[$group_name] = array(
                'options_count' => count($options),
                'variations' => count($options),
                'shortcode' => '[' . $group_name . ']'
            );
        }
        
        return $stats;
    }
    
    /**
     * Validate group name
     */
    public static function is_valid_group_name($name) {
        return !empty($name) && preg_match('/^[a-zA-Z0-9_-]+$/', $name);
    }
    
    /**
     * Get available shortcodes for editor
     */
    public static function get_available_shortcodes() {
        $groups = self::get_all_groups();
        $shortcodes = array();
        
        foreach ($groups as $group_name => $options) {
            $shortcodes[] = array(
                'shortcode' => '[' . $group_name . ']',
                'description' => implode(', ', array_slice($options, 0, 3)) . (count($options) > 3 ? '...' : ''),
                'variations' => count($options)
            );
        }
        
        return $shortcodes;
    }
}