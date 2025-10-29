<?php
/**
 * Word Variations Management
 * 
 * Handles user-defined word variations for content spinning
 * Replaces real-time processing with pre-defined variations table
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

class MultiLocations_WordVariations {
    
    /**
     * Initialize word variations functionality
     */
    public static function init() {
        add_action('init', array(__CLASS__, 'create_table'));
        add_action('wp_ajax_ml_add_word_variation', array(__CLASS__, 'ajax_add_variation'));
        add_action('wp_ajax_ml_delete_word_variation', array(__CLASS__, 'ajax_delete_variation'));
        add_action('wp_ajax_ml_get_variation_suggestions', array(__CLASS__, 'ajax_get_suggestions'));
        
        // Individual variation management
        add_action('wp_ajax_ml_delete_single_variation', array(__CLASS__, 'ajax_delete_single_variation'));
        add_action('wp_ajax_ml_update_single_variation', array(__CLASS__, 'ajax_update_single_variation'));
        add_action('wp_ajax_ml_add_single_variation', array(__CLASS__, 'ajax_add_single_variation'));
    }
    
    /**
     * Create word variations table
     */
    public static function create_table() {
        global $wpdb;
        
        // Only create table once
        if (get_option('ml_word_variations_table_created')) {
            return;
        }
        
        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        
        $table_name = $wpdb->prefix . 'mlocation_word_variations';
        
        $sql = "CREATE TABLE {$table_name} (
            id int(11) unsigned NOT NULL AUTO_INCREMENT,
            primary_word varchar(100) NOT NULL,
            variations text NOT NULL,
            industry varchar(50) DEFAULT 'general',
            usage_count int(11) DEFAULT 0,
            created datetime DEFAULT CURRENT_TIMESTAMP,
            modified datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY idx_primary_word (primary_word),
            KEY idx_industry (industry),
            KEY idx_usage_count (usage_count)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";
        
        dbDelta($sql);
        
        // Check if table was created successfully
        $table_exists = $wpdb->get_var("SHOW TABLES LIKE '{$table_name}'");
        if ($table_exists) {
            update_option('ml_word_variations_table_created', true);
            
            // Insert some default variations to get users started
            self::insert_default_variations();
        }
    }
    
    /**
     * Insert default variations for common words
     */
    private static function insert_default_variations() {
        global $wpdb;
        
        $defaults = array(
            'photographer' => 'photographer,wedding photographer,photography specialist,photo expert',
            'venue' => 'venue,location,wedding venue,reception hall,celebration space',
            'service' => 'service,offering,solution,option',
            'professional' => 'professional,expert,specialist,practitioner',
            'quality' => 'quality,excellence,premium,superior,outstanding',
            'experience' => 'experience,expertise,knowledge,skill',
            'team' => 'team,group,crew,staff',
            'client' => 'client,customer,guest,visitor',
            'beautiful' => 'beautiful,stunning,gorgeous,breathtaking,magnificent',
            'amazing' => 'amazing,incredible,fantastic,wonderful,exceptional'
        );
        
        $table_name = $wpdb->prefix . 'mlocation_word_variations';
        
        foreach ($defaults as $word => $variations) {
            $wpdb->insert(
                $table_name,
                array(
                    'primary_word' => $word,
                    'variations' => $variations,
                    'industry' => 'general',
                    'usage_count' => 0
                )
            );
        }
    }
    
    /**
     * Get all word variations
     */
    public static function get_all_variations() {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'mlocation_word_variations';
        $results = $wpdb->get_results(
            "SELECT * FROM {$table_name} ORDER BY usage_count DESC, primary_word ASC"
        );
        
        $variations = array();
        foreach ($results as $row) {
            $variations[] = array(
                'id' => $row->id,
                'primary_word' => $row->primary_word,
                'variations' => explode(',', $row->variations),
                'industry' => $row->industry,
                'usage_count' => $row->usage_count,
                'created' => $row->created
            );
        }
        
        return $variations;
    }
    
    /**
     * Add new word variation
     */
    public static function add_variation($primary_word, $variations, $industry = 'general') {
        global $wpdb;
        
        $primary_word = sanitize_text_field($primary_word);
        $variations = sanitize_textarea_field($variations);
        $industry = sanitize_text_field($industry);
        
        if (empty($primary_word) || empty($variations)) {
            return false;
        }
        
        // Clean up variations - trim and remove empty entries
        $variation_array = array_map('trim', explode(',', $variations));
        $variation_array = array_filter($variation_array);
        $clean_variations = implode(',', $variation_array);
        
        $table_name = $wpdb->prefix . 'mlocation_word_variations';
        
        $result = $wpdb->insert(
            $table_name,
            array(
                'primary_word' => $primary_word,
                'variations' => $clean_variations,
                'industry' => $industry,
                'usage_count' => 0
            )
        );
        
        return $result !== false;
    }
    
    /**
     * Update existing word variation
     */
    public static function update_variation($id, $primary_word, $variations, $industry = 'general') {
        global $wpdb;
        
        $id = intval($id);
        $primary_word = sanitize_text_field($primary_word);
        $variations = sanitize_textarea_field($variations);
        $industry = sanitize_text_field($industry);
        
        if ($id <= 0 || empty($primary_word) || empty($variations)) {
            return false;
        }
        
        // Clean up variations
        $variation_array = array_map('trim', explode(',', $variations));
        $variation_array = array_filter($variation_array);
        $clean_variations = implode(',', $variation_array);
        
        $table_name = $wpdb->prefix . 'mlocation_word_variations';
        
        $result = $wpdb->update(
            $table_name,
            array(
                'primary_word' => $primary_word,
                'variations' => $clean_variations,
                'industry' => $industry
            ),
            array('id' => $id)
        );
        
        return $result !== false;
    }
    
    /**
     * Delete word variation
     */
    public static function delete_variation($id) {
        global $wpdb;
        
        $id = intval($id);
        if ($id <= 0) {
            return false;
        }
        
        $table_name = $wpdb->prefix . 'mlocation_word_variations';
        
        $result = $wpdb->delete(
            $table_name,
            array('id' => $id),
            array('%d')
        );
        
        return $result !== false;
    }
    
    /**
     * Get variation for a specific word
     */
    public static function get_variation($word) {
        global $wpdb;
        
        $word = sanitize_text_field($word);
        $table_name = $wpdb->prefix . 'mlocation_word_variations';
        
        $result = $wpdb->get_row($wpdb->prepare(
            "SELECT variations FROM {$table_name} WHERE primary_word = %s",
            $word
        ));
        
        if ($result) {
            // Increment usage count
            $wpdb->query($wpdb->prepare(
                "UPDATE {$table_name} SET usage_count = usage_count + 1 WHERE primary_word = %s",
                $word
            ));
            
            $variations = explode(',', $result->variations);
            return $variations[array_rand($variations)];
        }
        
        return $word; // Return original word if no variation found
    }
    
    /**
     * Process content with word variations
     */
    public static function process_content($content) {
        // Find all [word] patterns
        $pattern = '/\[([a-zA-Z0-9\-_]+)\]/';
        
        return preg_replace_callback($pattern, function($matches) {
            $word = $matches[1];
            return self::get_variation($word);
        }, $content);
    }
    
    /**
     * Get statistics
     */
    public static function get_statistics() {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'mlocation_word_variations';
        
        $total_words = $wpdb->get_var("SELECT COUNT(*) FROM {$table_name}");
        $total_variations = $wpdb->get_var("SELECT SUM(CHAR_LENGTH(variations) - CHAR_LENGTH(REPLACE(variations, ',', '')) + 1) FROM {$table_name}");
        $most_used = $wpdb->get_row("SELECT primary_word, usage_count FROM {$table_name} ORDER BY usage_count DESC LIMIT 1");
        
        return array(
            'total_words' => $total_words,
            'total_variations' => $total_variations,
            'most_used_word' => $most_used ? $most_used->primary_word : '',
            'most_used_count' => $most_used ? $most_used->usage_count : 0
        );
    }
    
    /**
     * AJAX handler for adding variations
     */
    public static function ajax_add_variation() {
        // Check nonce
        if (!wp_verify_nonce($_POST['nonce'], 'ml_word_variations')) {
            wp_die('Security check failed');
        }
        
        // Check permissions
        if (!current_user_can('manage_options')) {
            wp_send_json_error('Insufficient permissions');
        }
        
        $primary_word = $_POST['primary_word'] ?? '';
        $variations = $_POST['variations'] ?? '';
        $industry = $_POST['industry'] ?? 'general';
        
        if (self::add_variation($primary_word, $variations, $industry)) {
            wp_send_json_success(array('message' => 'Word variation added successfully'));
        } else {
            wp_send_json_error('Failed to add word variation');
        }
    }
    
    /**
     * AJAX handler for deleting variations
     */
    public static function ajax_delete_variation() {
        // Check nonce
        if (!wp_verify_nonce($_POST['nonce'], 'ml_word_variations')) {
            wp_die('Security check failed');
        }
        
        // Check permissions
        if (!current_user_can('manage_options')) {
            wp_send_json_error('Insufficient permissions');
        }
        
        $id = intval($_POST['id'] ?? 0);
        
        if (self::delete_variation($id)) {
            wp_send_json_success(array('message' => 'Word variation deleted successfully'));
        } else {
            wp_send_json_error('Failed to delete word variation');
        }
    }
    
    /**
     * AJAX handler for getting variation suggestions
     */
    public static function ajax_get_suggestions() {
        // Check nonce
        if (!wp_verify_nonce($_POST['nonce'], 'ml_word_variations')) {
            wp_die('Security check failed');
        }
        
        $word = sanitize_text_field($_POST['word'] ?? '');
        
        // Simple suggestion logic - can be enhanced
        $suggestions = array();
        
        switch (strtolower($word)) {
            case 'photographer':
                $suggestions = array('wedding photographer', 'photography specialist', 'photo expert', 'camera professional');
                break;
            case 'venue':
                $suggestions = array('location', 'wedding venue', 'reception hall', 'celebration space', 'event space');
                break;
            case 'service':
                $suggestions = array('offering', 'solution', 'option', 'package', 'specialty');
                break;
            default:
                $suggestions = array($word . ' specialist', $word . ' expert', $word . ' professional');
        }
        
        wp_send_json_success(array('suggestions' => $suggestions));
    }
    
    /**
     * Delete a single variation from a word
     */
    public static function delete_single_variation($word_id, $variation_to_delete) {
        global $wpdb;
        
        $word_id = intval($word_id);
        $table_name = $wpdb->prefix . 'mlocation_word_variations';
        
        // Get current variations
        $result = $wpdb->get_row($wpdb->prepare(
            "SELECT variations FROM {$table_name} WHERE id = %d",
            $word_id
        ));
        
        if (!$result) {
            return false;
        }
        
        $variations = explode(',', $result->variations);
        $variations = array_map('trim', $variations);
        
        // Remove the specific variation
        $variations = array_filter($variations, function($var) use ($variation_to_delete) {
            return trim($var) !== trim($variation_to_delete);
        });
        
        // Check if any variations remain
        if (empty($variations)) {
            return false; // Don't allow removing all variations
        }
        
        $new_variations = implode(',', $variations);
        
        $updated = $wpdb->update(
            $table_name,
            array('variations' => $new_variations),
            array('id' => $word_id)
        );
        
        return $updated !== false;
    }
    
    /**
     * Update a single variation
     */
    public static function update_single_variation($word_id, $old_variation, $new_variation) {
        global $wpdb;
        
        $word_id = intval($word_id);
        $table_name = $wpdb->prefix . 'mlocation_word_variations';
        
        // Get current variations
        $result = $wpdb->get_row($wpdb->prepare(
            "SELECT variations FROM {$table_name} WHERE id = %d",
            $word_id
        ));
        
        if (!$result) {
            return false;
        }
        
        $variations = explode(',', $result->variations);
        $variations = array_map('trim', $variations);
        
        // Replace the specific variation
        $variations = array_map(function($var) use ($old_variation, $new_variation) {
            return (trim($var) === trim($old_variation)) ? trim($new_variation) : $var;
        }, $variations);
        
        $new_variations = implode(',', $variations);
        
        $updated = $wpdb->update(
            $table_name,
            array('variations' => $new_variations),
            array('id' => $word_id)
        );
        
        return $updated !== false;
    }
    
    /**
     * Add a single variation to existing word
     */
    public static function add_single_variation($word_id, $new_variation) {
        global $wpdb;
        
        $word_id = intval($word_id);
        $new_variation = trim($new_variation);
        $table_name = $wpdb->prefix . 'mlocation_word_variations';
        
        // Get current variations
        $result = $wpdb->get_row($wpdb->prepare(
            "SELECT variations FROM {$table_name} WHERE id = %d",
            $word_id
        ));
        
        if (!$result) {
            return false;
        }
        
        $variations = explode(',', $result->variations);
        $variations = array_map('trim', $variations);
        
        // Check if variation already exists
        if (in_array($new_variation, $variations)) {
            return false; // Already exists
        }
        
        $variations[] = $new_variation;
        $new_variations = implode(',', $variations);
        
        $updated = $wpdb->update(
            $table_name,
            array('variations' => $new_variations),
            array('id' => $word_id)
        );
        
        return $updated !== false;
    }
    
    /**
     * AJAX handler for deleting single variation
     */
    public static function ajax_delete_single_variation() {
        // Check nonce
        if (!wp_verify_nonce($_POST['nonce'], 'ml_word_variations')) {
            wp_die('Security check failed');
        }
        
        // Check permissions
        if (!current_user_can('manage_options')) {
            wp_send_json_error('Insufficient permissions');
        }
        
        $word_id = intval($_POST['word_id'] ?? 0);
        $variation = $_POST['variation'] ?? '';
        
        if (self::delete_single_variation($word_id, $variation)) {
            wp_send_json_success(array('message' => 'Variation deleted successfully'));
        } else {
            wp_send_json_error('Failed to delete variation or it was the last one');
        }
    }
    
    /**
     * AJAX handler for updating single variation
     */
    public static function ajax_update_single_variation() {
        // Check nonce
        if (!wp_verify_nonce($_POST['nonce'], 'ml_word_variations')) {
            wp_die('Security check failed');
        }
        
        // Check permissions
        if (!current_user_can('manage_options')) {
            wp_send_json_error('Insufficient permissions');
        }
        
        $word_id = intval($_POST['word_id'] ?? 0);
        $old_variation = $_POST['old_variation'] ?? '';
        $new_variation = $_POST['new_variation'] ?? '';
        
        if (self::update_single_variation($word_id, $old_variation, $new_variation)) {
            wp_send_json_success(array('message' => 'Variation updated successfully'));
        } else {
            wp_send_json_error('Failed to update variation');
        }
    }
    
    /**
     * AJAX handler for adding single variation
     */
    public static function ajax_add_single_variation() {
        // Check nonce
        if (!wp_verify_nonce($_POST['nonce'], 'ml_word_variations')) {
            wp_die('Security check failed');
        }
        
        // Check permissions
        if (!current_user_can('manage_options')) {
            wp_send_json_error('Insufficient permissions');
        }
        
        $word_id = intval($_POST['word_id'] ?? 0);
        $variation = $_POST['variation'] ?? '';
        
        if (self::add_single_variation($word_id, $variation)) {
            wp_send_json_success(array('message' => 'Variation added successfully'));
        } else {
            wp_send_json_error('Failed to add variation or it already exists');
        }
    }
}

// Initialize the word variations system
MultiLocations_WordVariations::init();