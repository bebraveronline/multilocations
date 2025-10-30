<?php
/**
 * Bot Blocking Functionality for Multi Locations Plugin
 * 
 * This file handles blocking unwanted bots and crawlers from accessing
 * location-based subdomains to prevent excessive server resource usage.
 * 
 * @package MultiLocations
 * @since 2.6.2
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Get plugin configuration value
 * 
 * @param string $key Configuration key to retrieve
 * @return mixed Configuration value or null if not found
 */
function mlocation_config($key) {
    $options = get_option('multilocation_setting_option', array());

    // Handle both JSON (new) and serialized (legacy) formats
    if (is_string($options)) {
        // Try JSON first (secure)
        $decoded = json_decode($options, true);
        if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
            $options = $decoded;
        } else {
            // Legacy serialized format - migrate to JSON
            $options = maybe_unserialize($options);
            if (is_array($options)) {
                // Migrate to JSON format for security
                update_option('multilocation_setting_option', $options);
            }
        }
    }

    if (!is_array($options)) {
        return null;
    }

    return $options[$key] ?? null;
}

/**
 * TODO: Implement proper early bot blocking
 * 
 * Current plan:
 * 1. Hook into earliest possible WordPress action (before content generation)
 * 2. Check user agent against blocked list
 * 3. Return 404 (not 403) to avoid encouraging further crawling
 * 4. Exit immediately without loading WordPress core
 * 5. Consider server-level blocking for maximum efficiency
 */

// Placeholder for future implementation
// add_action('send_headers', 'mlocation_block_bots_early');

/**
 * Early bot blocking implementation (to be completed)
 */
function mlocation_block_bots_early() {
    // TODO: Implement proper early blocking logic
    return;
}
