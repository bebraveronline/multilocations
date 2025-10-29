<?php
// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

class MultiLocations_ContentSpinner {
    
    private $session_choices = array();
    private $session_key = '';
    
    public function __construct() {
        // Pure spinning logic - no dependencies
        $this->session_key = $this->get_session_key();
        $this->load_session_choices();
    }

    public function spin($text) {
        $text = trim(strval($text));
        
        if (empty($text)) {
            return $text;
        }
        
        // Process advanced bracket spinning first [text=group] 
        $text = $this->process_bracket_spinning($text);
        
        // Then process traditional curly brace spinning {option1|option2}
        $text = $this->do_spin($text);
        
        // Save session choices for consistency
        $this->save_session_choices();
        
        return $text;
    }

    private function do_spin($text) {
        return preg_replace_callback(
            '/\{(((?>[^\{\}]+)|(?R))*)\}/x',
            array($this, 'replace'),
            $text
        );
    }

    private function replace($matches) {
        $original = $matches[0];
        $text = $this->do_spin($matches[1]);
        $parts = explode('|', $text);
        
        if (count($parts) > 1) {
            return $parts[array_rand($parts)];
        } else {
            return $original;
        }
    }

    public function generate_cache_key($text, $context = array()) {
        $key_data = array(
            'text_hash' => md5($text),
            'context' => $context
        );
        
        return md5(serialize($key_data));
    }

    public function has_spin_syntax($text) {
        return preg_match('/\{[^{}]*\|[^{}]*\}/', $text);
    }

    public function count_variations($text) {
        $variations = 1;
        
        preg_match_all('/\{([^{}]*)\}/', $text, $matches);
        
        foreach ($matches[1] as $match) {
            $parts = explode('|', $match);
            $variations *= count($parts);
        }
        
        return $variations;
    }
    
    /**
     * Process advanced bracket spinning: [option1|option2|option3=groupname]
     */
    private function process_bracket_spinning($text) {
        return preg_replace_callback(
            '/\[([^\]]+?)=([^\]]+?)\]/',
            array($this, 'process_bracket_group'),
            $text
        );
    }
    
    /**
     * Process individual bracket group
     */
    private function process_bracket_group($matches) {
        $options_text = $matches[1];
        $group_name = $matches[2];
        
        // Check if we already have a choice for this group in this session
        if (isset($this->session_choices[$group_name])) {
            return $this->session_choices[$group_name];
        }
        
        // Split options by pipe
        $options = explode('|', $options_text);
        $options = array_map('trim', $options);
        
        // Pick random option
        $chosen_option = $options[array_rand($options)];
        
        // Store choice for session consistency
        $this->session_choices[$group_name] = $chosen_option;
        
        return $chosen_option;
    }
    
    /**
     * Get session key for consistency across page
     */
    private function get_session_key() {
        // Use visitor IP + User Agent for session consistency
        $ip = $_SERVER['REMOTE_ADDR'] ?? '';
        $ua = $_SERVER['HTTP_USER_AGENT'] ?? '';
        $date = date('Y-m-d-H'); // Change every hour
        
        return md5($ip . $ua . $date);
    }
    
    /**
     * Load saved session choices from cache
     */
    private function load_session_choices() {
        $cached_choices = wp_cache_get('spinner_choices_' . $this->session_key, 'multilocation_spinner');
        if ($cached_choices !== false) {
            $this->session_choices = $cached_choices;
        }
    }
    
    /**
     * Save session choices to cache
     */
    private function save_session_choices() {
        if (!empty($this->session_choices)) {
            // Cache for 1 hour (3600 seconds)
            wp_cache_set('spinner_choices_' . $this->session_key, $this->session_choices, 'multilocation_spinner', 3600);
        }
    }
    
    /**
     * Check if text has advanced bracket spinning syntax
     */
    public function has_bracket_syntax($text) {
        return preg_match('/\[[^\]]+?=[^\]]+?\]/', $text);
    }
    
    /**
     * Count variations including bracket syntax
     */
    public function count_total_variations($text) {
        $variations = 1;
        
        // Count bracket variations [option1|option2=group]
        preg_match_all('/\[([^\]]+?)=([^\]]+?)\]/', $text, $bracket_matches);
        foreach ($bracket_matches[1] as $options_text) {
            $options = explode('|', $options_text);
            $variations *= count($options);
        }
        
        // Count curly brace variations {option1|option2}
        preg_match_all('/\{([^{}]*)\}/', $text, $brace_matches);
        foreach ($brace_matches[1] as $match) {
            $parts = explode('|', $match);
            $variations *= count($parts);
        }
        
        return $variations;
    }
}