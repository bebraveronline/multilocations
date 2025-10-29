<?php
/**
 * AI Instructions Output
 * 
 * Handles the output of AI bot instructions as meta tags and structured data
 */

if (!defined('ABSPATH')) {
    exit;
}

class MultiLocations_AI_Instructions {
    
    public function __construct() {
        add_action('wp_head', array($this, 'output_ai_instructions'));
        add_action('wp_head', array($this, 'output_ai_structured_data'));
    }
    
    /**
     * Get AI instruction settings
     */
    private function get_ai_settings() {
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
        
        return array(
            'ai_instructions' => sanitize_textarea_field($options['ai_instructions'] ?? ''),
            'ai_priority_content' => sanitize_text_field($options['ai_priority_content'] ?? ''),
            'ai_business_context' => sanitize_text_field($options['ai_business_context'] ?? ''),
            'blocked_ai_agents' => sanitize_textarea_field($options['blocked_ai_agents'] ?? '')
        );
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
     * Output AI instruction meta tags
     */
    public function output_ai_instructions() {
        // Only output on main domain, not subdomains
        if (!$this->is_main_domain()) {
            return;
        }
        
        $settings = $this->get_ai_settings();
        
        if (empty($settings['ai_instructions']) && empty($settings['ai_business_context'])) {
            return;
        }
        
        echo "\n<!-- AI Bot Instructions -->\n";
        
        // Main AI instructions
        if (!empty($settings['ai_instructions'])) {
            echo '<meta name="ai-instructions" content="' . esc_attr($settings['ai_instructions']) . '">' . "\n";
            echo '<meta name="robots" content="ai-instructions: ' . esc_attr(str_replace(["\n", "\r"], ' ', $settings['ai_instructions'])) . '">' . "\n";
        }
        
        // Business context
        if (!empty($settings['ai_business_context'])) {
            echo '<meta name="ai-business-context" content="' . esc_attr($settings['ai_business_context']) . '">' . "\n";
        }
        
        // Priority content areas
        if (!empty($settings['ai_priority_content'])) {
            echo '<meta name="ai-priority-content" content="' . esc_attr($settings['ai_priority_content']) . '">' . "\n";
        }
        
        // AI-specific headers for various bots
        echo '<meta name="openai-domain-verification" content="priority-content">' . "\n";
        echo '<meta name="anthropic-instructions" content="' . esc_attr($settings['ai_instructions']) . '">' . "\n";
        echo '<meta name="google-ai-instructions" content="' . esc_attr($settings['ai_instructions']) . '">' . "\n";
        
        echo "<!-- End AI Bot Instructions -->\n\n";
    }
    
    /**
     * Output structured data for AI understanding
     */
    public function output_ai_structured_data() {
        // Only output on main domain, not subdomains
        if (!$this->is_main_domain()) {
            return;
        }
        
        $settings = $this->get_ai_settings();
        
        if (empty($settings['ai_instructions']) && empty($settings['ai_business_context'])) {
            return;
        }
        
        $structured_data = array(
            '@context' => 'https://schema.org',
            '@type' => 'WebSite',
            'name' => get_bloginfo('name'),
            'url' => home_url(),
        );
        
        // Add AI-specific properties
        if (!empty($settings['ai_business_context'])) {
            $structured_data['description'] = $settings['ai_business_context'];
        }
        
        if (!empty($settings['ai_instructions'])) {
            $structured_data['potentialAction'] = array(
                '@type' => 'ReadAction',
                'instructions' => $settings['ai_instructions']
            );
        }
        
        if (!empty($settings['ai_priority_content'])) {
            $priority_areas = array_map('trim', explode(',', $settings['ai_priority_content']));
            $structured_data['mainEntityOfPage'] = array();
            
            foreach ($priority_areas as $area) {
                if (!empty($area)) {
                    $structured_data['mainEntityOfPage'][] = array(
                        '@type' => 'WebPage',
                        'url' => home_url('/' . $area)
                    );
                }
            }
        }
        
        echo "\n<!-- AI Bot Structured Data -->\n";
        echo '<script type="application/ld+json">' . "\n";
        echo wp_json_encode($structured_data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
        echo "\n" . '</script>' . "\n";
        echo "<!-- End AI Bot Structured Data -->\n\n";
    }
}

// Initialize the AI instructions functionality
new MultiLocations_AI_Instructions();