<?php
/**
 * Cache Cleaner - Clear all caches for debugging
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

class MultiLocations_CacheCleaner {
    
    /**
     * Clear all caches
     */
    public static function clear_all_caches() {
        global $wpdb;
        
        $results = array(
            'transients_cleared' => 0,
            'wp_cache_cleared' => false,
            'object_cache_cleared' => false,
            'opcache_cleared' => false
        );
        
        // Clear WordPress transients
        $transients_deleted = $wpdb->query("
            DELETE FROM {$wpdb->options} 
            WHERE option_name LIKE '_transient_%' 
            OR option_name LIKE '_site_transient_%'
        ");
        $results['transients_cleared'] = $transients_deleted;
        
        // Clear WP Cache if available
        if (function_exists('wp_cache_flush')) {
            wp_cache_flush();
            $results['wp_cache_cleared'] = true;
        }
        
        // Clear object cache
        if (function_exists('wp_cache_delete_group')) {
            wp_cache_delete_group('posts');
            wp_cache_delete_group('terms');
            $results['object_cache_cleared'] = true;
        }
        
        // Clear OPcache if available
        if (function_exists('opcache_reset')) {
            opcache_reset();
            $results['opcache_cleared'] = true;
        }
        
        return $results;
    }
    
    /**
     * Add admin page
     */
    public static function add_cache_admin_page() {
        // Cache cleaning is now integrated into Cache Management tab
        // No separate menu item needed
    }
    
    /**
     * Admin page
     */
    public static function cache_admin_page() {
        // Handle cache clear request
        if (isset($_POST['clear_cache']) && wp_verify_nonce($_POST['cache_nonce'], 'ml_clear_cache')) {
            $results = self::clear_all_caches();
            echo '<div class="notice notice-success"><p>';
            echo '<strong>🧹 Cache Cleared!</strong><br>';
            echo 'Transients cleared: ' . $results['transients_cleared'] . '<br>';
            echo 'WP Cache: ' . ($results['wp_cache_cleared'] ? '✅' : '❌') . '<br>';
            echo 'Object Cache: ' . ($results['object_cache_cleared'] ? '✅' : '❌') . '<br>';
            echo 'OPcache: ' . ($results['opcache_cleared'] ? '✅' : '❌');
            echo '</p></div>';
        }
        
        ?>
        <div class="wrap">
            <h1>🧹 Cache Cleaner</h1>
            <p>Clear all caches to fix broken footer/content issues.</p>
            
            <div class="card" style="border-left: 4px solid #ff6600;">
                <h2>🚨 Footer Broken? Clear All Caches!</h2>
                <p>If your footer or content blocks are broken, this will clear:</p>
                <ul>
                    <li><strong>WordPress Transients</strong> - All cached shortcode content</li>
                    <li><strong>WP Cache</strong> - WordPress internal cache</li>
                    <li><strong>Object Cache</strong> - Posts and terms cache</li>
                    <li><strong>OPcache</strong> - PHP opcode cache</li>
                </ul>
                
                <form method="post" action="" style="margin-top: 20px;">
                    <?php wp_nonce_field('ml_clear_cache', 'cache_nonce'); ?>
                    <p>
                        <input type="submit" name="clear_cache" class="button button-primary button-large" 
                               value="🧹 CLEAR ALL CACHES NOW!" 
                               style="padding: 15px 30px; font-size: 16px; background: #ff6600;"
                               onclick="return confirm('This will clear all caches. Your site might be slow for a few minutes. Continue?')">
                    </p>
                </form>
                
                <p><strong>After clearing cache:</strong></p>
                <ol>
                    <li>Wait 30 seconds</li>
                    <li>Check your footer again</li>
                    <li>If still broken, check what shortcodes are being used in the footer template</li>
                </ol>
            </div>
        </div>
        <?php
    }
}

// Add the cache admin page
add_action('admin_menu', array('MultiLocations_CacheCleaner', 'add_cache_admin_page'), 40);