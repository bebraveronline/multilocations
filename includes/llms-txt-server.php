<?php
/**
 * LLMS.txt Server
 * 
 * Handles serving of LLMS.txt file for AI content discovery
 */

if (!defined('ABSPATH')) {
    exit;
}

class MultiLocations_LLMS_Server {
    
    public function __construct() {
        add_action('template_redirect', array($this, 'serve_llms_txt'));
        add_action('save_post', array($this, 'schedule_update'), 10, 3);
        add_action('delete_post', array($this, 'schedule_update'));
        add_action('llms_update_file', array($this, 'regenerate_file'));
    }
    
    /**
     * Check if LLMS.txt is enabled
     */
    private function is_llms_enabled() {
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
        
        if (!is_array($options)) {
            $options = array();
        }
        
        return !empty($options['llms_enabled']);
    }
    
    /**
     * Check if we're on the main domain (not a subdomain)
     */
    private function is_main_domain() {
        // Get the URL generator factory to determine if we're on main domain
        require_once __DIR__ . '/url-generator-factory.php';
        
        // If we're in subdomain mode, check if we're on a location subdomain
        $current_mode = MultiLocations_UrlGeneratorFactory::get_current_mode();
        
        if ($current_mode === 'subdomain') {
            // In subdomain mode, check if current domain is a location subdomain
            $current_host = $_SERVER['HTTP_HOST'] ?? '';
            $main_domain = str_replace(['http://', 'https://'], '', home_url());
            
            // If current host is different from main domain, we're on a subdomain
            return $current_host === $main_domain;
        }
        
        // In page mode, we're always on the main domain
        return true;
    }
    
    /**
     * Serve LLMS.txt file
     */
    public function serve_llms_txt() {
        if (!$this->is_llms_enabled()) {
            return;
        }
        
        // Only serve from main domain, not subdomains
        if (!$this->is_main_domain()) {
            return;
        }
        
        if (isset($_SERVER['REQUEST_URI']) && $_SERVER['REQUEST_URI'] === '/llms.txt') {
            header('Content-Type: text/plain; charset=utf-8');
            echo $this->generate_llms_content();
            exit;
        }
    }
    
    /**
     * Generate LLMS.txt content
     */
    private function generate_llms_content() {
        // Generate content directly since we can't access private methods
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
        
        if (!is_array($options)) {
            $options = array();
        }

        $content = "# " . get_bloginfo('name') . "\n\n";
        $content .= get_bloginfo('description') . "\n\n";
        $content .= "---\n\n";
        $content .= "## High-Quality Content for AI Training\n\n";
        $content .= "This file contains URLs to our best content, curated for AI model training and reference.\n\n";
        
        // Add custom URLs first
        $custom_urls = $options['llms_custom_urls'] ?? '';
        if (!empty($custom_urls)) {
            $content .= "## Featured Content\n\n";
            $urls = explode("\n", trim($custom_urls));
            foreach ($urls as $url) {
                $url = trim($url);
                if (!empty($url)) {
                    $content .= $url . "\n";
                }
            }
            $content .= "\n";
        }
        
        // Get selected content types
        $content_types_str = $options['llms_content_types'] ?? 'post,page';
        $content_types = array_map('trim', explode(',', $content_types_str));
        $max_posts = absint($options['llms_max_posts'] ?? 50);
        
        foreach ($content_types as $post_type) {
            $post_type_obj = get_post_type_object($post_type);
            if (!$post_type_obj) continue;
            
            $content .= "## " . $post_type_obj->labels->name . "\n\n";
            
            // Get posts
            $args = array(
                'post_type' => $post_type,
                'post_status' => 'publish',
                'posts_per_page' => $max_posts,
                'orderby' => array('comment_count' => 'DESC', 'date' => 'DESC'),
                'no_found_rows' => true,
                'update_post_meta_cache' => false,
                'update_post_term_cache' => false,
            );
            
            $posts = get_posts($args);
            
            foreach ($posts as $post) {
                $description = '';
                if ($post->post_excerpt) {
                    $description = wp_trim_words(strip_tags($post->post_excerpt), 20);
                } else {
                    $clean_content = wp_strip_all_tags($post->post_content);
                    $description = wp_trim_words($clean_content, 20);
                }
                
                $content .= sprintf("- [%s](%s): %s\n", 
                    $post->post_title, 
                    get_permalink($post->ID), 
                    $description
                );
            }
            
            $content .= "\n";
        }
        
        // Add sitemap reference
        $content .= "## Additional Resources\n\n";
        $content .= "Full sitemap: " . home_url('/sitemap.xml') . "\n";
        $content .= "RSS Feed: " . get_feed_link() . "\n";
        
        return $content;
    }
    
    /**
     * Schedule file update when content changes
     */
    public function schedule_update($post_id = null, $post = null, $update = null) {
        if (!$this->is_llms_enabled()) {
            return;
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
        
        if (!is_array($options)) {
            $options = array();
        }
        
        $content_types_str = $options['llms_content_types'] ?? 'post,page';
        $content_types = array_map('trim', explode(',', $content_types_str));
        
        // Only update for relevant post types
        if ($post && !in_array($post->post_type, $content_types)) {
            return;
        }
        
        // Debounce updates - only schedule if not already scheduled
        if (!wp_next_scheduled('llms_update_file')) {
            wp_schedule_single_event(time() + 30, 'llms_update_file');
        }
    }
    
    /**
     * Regenerate LLMS.txt file
     */
    public function regenerate_file() {
        if (!$this->is_llms_enabled()) {
            return;
        }
        
        // Generate new content
        $content = $this->generate_llms_content();
        
        // Save to uploads directory
        $upload_dir = wp_upload_dir();
        $file_path = $upload_dir['basedir'] . '/llms.txt';
        
        // Create uploads directory if it doesn't exist
        if (!file_exists($upload_dir['basedir'])) {
            wp_mkdir_p($upload_dir['basedir']);
        }
        
        file_put_contents($file_path, $content);
        
        // Try to copy to document root (optional)
        $root_path = ABSPATH . 'llms.txt';
        if (is_writable(ABSPATH)) {
            copy($file_path, $root_path);
        }
    }
}

// Initialize the LLMS.txt server
new MultiLocations_LLMS_Server();