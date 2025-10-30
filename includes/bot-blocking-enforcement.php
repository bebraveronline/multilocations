<?php
/**
 * Bot Blocking Enforcement
 * 
 * Handles the actual blocking of bots based on configured rules
 */

if (!defined('ABSPATH')) {
    exit;
}

class MultiLocations_Bot_Blocking_Enforcement {
    
    public function __construct() {
        // WordPress-level blocking (Tier 1)
        add_action('init', array($this, 'enforce_bot_blocking'), 1); // High priority
        
        // Admin functionality for nginx rules generation (Tier 2)
        add_action('wp_ajax_generate_nginx_rules', array($this, 'generate_nginx_rules_ajax'));
    }
    
    /**
     * WordPress-level bot blocking enforcement
     */
    public function enforce_bot_blocking() {
        // Only run on frontend requests, not admin
        if (is_admin()) {
            return;
        }

        $user_agent = isset($_SERVER['HTTP_USER_AGENT']) ? sanitize_text_field(wp_unslash($_SERVER['HTTP_USER_AGENT'])) : '';
        if (empty($user_agent)) {
            return;
        }

        $settings = $this->get_bot_blocking_settings();

        // Check if blocked as user agent (global block)
        if ($this->is_blocked_user_agent($user_agent, $settings)) {
            $this->block_request('User agent blocked', $user_agent);
        }

        // Check if blocked as AI bot on subdomain (subdomain-only block)
        if ($this->is_blocked_ai_bot_on_subdomain($user_agent, $settings)) {
            $this->block_request('AI bot blocked on subdomain', $user_agent);
        }
    }
    
    /**
     * Get bot blocking settings
     */
    private function get_bot_blocking_settings() {
        $options = get_option('multilocation_setting_option', array());

        // Handle both JSON (new) and serialized (legacy) formats
        if (is_string($options) && !empty($options)) {
            // Try JSON first (secure)
            $decoded = json_decode($options, true);
            if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                $options = $decoded;
            } else {
                // Legacy serialized format - use WordPress safe function
                $options = maybe_unserialize($options);
                if (is_array($options)) {
                    // Migrate to JSON format for security
                    update_option('multilocation_setting_option', $options);
                } else {
                    $options = array();
                }
            }
        }

        if (!is_array($options)) {
            $options = array();
        }

        return array(
            'blocked_user_agents' => $this->parse_agents_list($options['blocked_user_agents'] ?? ''),
            'blocked_ai_agents' => $this->parse_agents_list($options['blocked_ai_agents'] ?? '')
        );
    }
    
    /**
     * Parse comma-separated agents list into array
     */
    private function parse_agents_list($agents_string) {
        if (empty($agents_string)) {
            return array();
        }
        
        $agents = array_map('trim', explode(',', $agents_string));
        return array_filter($agents); // Remove empty entries
    }
    
    /**
     * Check if user agent is globally blocked
     */
    private function is_blocked_user_agent($user_agent, $settings) {
        foreach ($settings['blocked_user_agents'] as $blocked_agent) {
            if (stripos($user_agent, $blocked_agent) !== false) {
                return true;
            }
        }
        return false;
    }
    
    /**
     * Check if AI bot should be blocked on subdomain
     */
    private function is_blocked_ai_bot_on_subdomain($user_agent, $settings) {
        // First check if we're on a subdomain
        if (!$this->is_on_subdomain()) {
            return false; // Allow AI bots on main domain
        }
        
        // Check if this user agent is in the AI bots list
        foreach ($settings['blocked_ai_agents'] as $ai_agent) {
            if (stripos($user_agent, $ai_agent) !== false) {
                // Additional check: if this agent is also in user_agents list, 
                // it should be handled by global blocking instead
                if (!$this->is_blocked_user_agent($user_agent, $settings)) {
                    return true;
                }
            }
        }
        
        return false;
    }
    
    /**
     * Check if we're on a subdomain (not main domain)
     */
    private function is_on_subdomain() {
        // Get the URL generator factory to determine domain context
        require_once __DIR__ . '/url-generator-factory.php';
        
        $current_mode = MultiLocations_UrlGeneratorFactory::get_current_mode();
        
        if ($current_mode === 'subdomain') {
            // In subdomain mode, check if current domain is a location subdomain
            $current_host = $_SERVER['HTTP_HOST'] ?? '';
            $main_domain = $this->get_main_domain();
            
            // If current host is different from main domain, we're on a subdomain
            return $current_host !== $main_domain;
        }
        
        // In page mode, we're always on the main domain
        return false;
    }
    
    /**
     * Get the main domain from WordPress settings
     */
    private function get_main_domain() {
        $home_url = home_url();
        $parsed = parse_url($home_url);
        return $parsed['host'] ?? '';
    }
    
    /**
     * Block the request with 403 response
     */
    private function block_request($reason, $user_agent) {
        // Log the block for debugging (optional)
        if (defined('WP_DEBUG') && WP_DEBUG) {
            error_log("Multi Locations Bot Block: {$reason} - User Agent: {$user_agent}");
        }
        
        // Send 403 response
        status_header(403);
        header('Content-Type: text/plain');
        echo "Access Denied\n";
        echo "Reason: {$reason}\n";
        exit;
    }
    
    /**
     * Generate nginx rules for server-level blocking
     */
    public function generate_nginx_rules_ajax() {
        // Security: Check nonce and capabilities
        if (!wp_verify_nonce($_POST['nonce'] ?? '', 'multilocation_nonce') || !current_user_can('manage_options')) {
            wp_send_json_error('Security check failed');
            return;
        }
        
        $rules = $this->generate_nginx_rules();
        wp_send_json_success($rules);
    }
    
    /**
     * Generate nginx configuration rules
     */
    public function generate_nginx_rules() {
        $settings = $this->get_bot_blocking_settings();
        $main_domain = $this->get_main_domain();
        
        $rules = "# Multi Locations Bot Blocking Rules\n";
        $rules .= "# Generated on " . date('Y-m-d H:i:s') . "\n\n";
        
        // Global user agent blocks
        if (!empty($settings['blocked_user_agents'])) {
            $user_agents = implode('|', array_map('preg_quote', $settings['blocked_user_agents']));
            $rules .= "# Block user agents globally (main domain + all subdomains)\n";
            $rules .= "if (\$http_user_agent ~* \"({$user_agents})\") {\n";
            $rules .= "    return 403;\n";
            $rules .= "}\n\n";
        }
        
        // AI bot subdomain blocks
        if (!empty($settings['blocked_ai_agents'])) {
            $ai_agents = implode('|', array_map('preg_quote', $settings['blocked_ai_agents']));
            $rules .= "# Block AI bots only on subdomains (allow on main domain)\n";
            $rules .= "if (\$host != \"{$main_domain}\") {\n";
            $rules .= "    if (\$http_user_agent ~* \"({$ai_agents})\") {\n";
            $rules .= "        return 403;\n";
            $rules .= "    }\n";
            $rules .= "}\n\n";
        }
        
        $rules .= "# End Multi Locations Bot Blocking Rules\n";
        
        return $rules;
    }
    
    /**
     * Get blocking statistics
     */
    public function get_blocking_stats() {
        // This could be extended to track blocked requests
        $settings = $this->get_bot_blocking_settings();
        
        return array(
            'user_agents_count' => count($settings['blocked_user_agents']),
            'ai_agents_count' => count($settings['blocked_ai_agents']),
            'is_subdomain' => $this->is_on_subdomain(),
            'current_domain' => $_SERVER['HTTP_HOST'] ?? '',
            'main_domain' => $this->get_main_domain()
        );
    }
}

// Initialize bot blocking enforcement
new MultiLocations_Bot_Blocking_Enforcement();