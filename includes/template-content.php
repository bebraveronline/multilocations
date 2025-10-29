<?php
/**
 * Template Content Management
 * 
 * Handles the Template Content post type for creating location-specific pages
 * Integrates with Elementor and provides page generation functionality
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

class MultiLocations_TemplateContent {
    
    const POST_TYPE = 'template_content';
    
    /**
     * Initialize template content functionality
     */
    public static function init() {
        add_action('init', array(__CLASS__, 'register_post_type'));
        add_action('add_meta_boxes', array(__CLASS__, 'add_meta_boxes'));
        add_action('save_post', array(__CLASS__, 'save_meta_boxes'));
        
        // Add admin columns
        add_filter('manage_' . self::POST_TYPE . '_posts_columns', array(__CLASS__, 'add_admin_columns'));
        add_action('manage_' . self::POST_TYPE . '_posts_custom_column', array(__CLASS__, 'populate_admin_columns'), 10, 2);
        
        // Add AJAX handlers
        add_action('wp_ajax_ml_delete_template', array(__CLASS__, 'ajax_delete_template'));
        add_action('wp_ajax_ml_bulk_delete_templates', array(__CLASS__, 'ajax_bulk_delete_templates'));
        
        // Auto-setup for clean installations
        add_action('wp_loaded', array(__CLASS__, 'auto_setup_check'), 5);
        
        // Fix existing templates that might not have proper Elementor setup
        add_action('admin_init', array(__CLASS__, 'fix_existing_templates'));
        
        // Handle template display for Elementor preview
        add_action('template_redirect', array(__CLASS__, 'handle_template_display'));
    }
    
    /**
     * Auto-setup check for clean installations
     * Runs early to ensure Template Content is available when needed
     */
    public static function auto_setup_check() {
        // Skip if we're not in admin or doing ajax/cron
        if (!is_admin() || wp_doing_ajax() || wp_doing_cron()) {
            return;
        }
        
        // Check if this is a clean installation and Template Content should be auto-setup
        $setup_option = get_option('ml_template_content_auto_setup', false);
        
        if (!$setup_option) {
            // Check if database tables are ready but we don't have Template Content
            if (class_exists('MultiLocations_TablesMigration')) {
                $tables_status = MultiLocations_TablesMigration::get_migration_status();
                
                // If tables are ready but no templates exist, mark for setup
                if (!$tables_status['migration_needed'] && !post_type_exists(self::POST_TYPE)) {
                    update_option('ml_template_content_auto_setup', true);
                }
            }
        }
    }
    
    /**
     * Fix existing templates that might not have proper Elementor setup
     */
    public static function fix_existing_templates() {
        // Only run this once per session to avoid performance issues
        if (get_transient('ml_template_fix_running')) {
            return;
        }
        set_transient('ml_template_fix_running', true, 60); // 1 minute lock
        
        // Get all template content posts
        $templates = get_posts(array(
            'post_type' => self::POST_TYPE,
            'posts_per_page' => -1,
            'post_status' => 'any'
        ));
        
        foreach ($templates as $template) {
            $edit_mode = get_post_meta($template->ID, '_elementor_edit_mode', true);
            
            // If template doesn't have Elementor setup, add it
            if (empty($edit_mode)) {
                update_post_meta($template->ID, '_elementor_edit_mode', 'builder');
                update_post_meta($template->ID, '_elementor_template_type', 'wp-post');
                if (defined('ELEMENTOR_VERSION')) {
                    update_post_meta($template->ID, '_elementor_version', ELEMENTOR_VERSION);
                }
                
                // Create basic Elementor structure if none exists
                $elementor_data = get_post_meta($template->ID, '_elementor_data', true);
                if (empty($elementor_data) || !is_array($elementor_data)) {
                    $basic_elementor_data = array(
                        array(
                            'id' => uniqid(),
                            'elType' => 'section',
                            'settings' => array(),
                            'elements' => array(
                                array(
                                    'id' => uniqid(),
                                    'elType' => 'column',
                                    'settings' => array(
                                        '_column_size' => 100,
                                        '_inline_size' => null
                                    ),
                                    'elements' => array(
                                        array(
                                            'id' => uniqid(),
                                            'elType' => 'widget',
                                            'widgetType' => 'text-editor',
                                            'settings' => array(
                                                'editor' => $template->post_content ?: 'Start editing your template here...',
                                                '_element_id' => '',
                                                '_css_classes' => ''
                                            )
                                        )
                                    )
                                )
                            )
                        )
                    );
                    update_post_meta($template->ID, '_elementor_data', $basic_elementor_data);
                    update_post_meta($template->ID, '_elementor_css', '');
                    update_post_meta($template->ID, '_elementor_page_settings', array(
                        'post_status' => $template->post_status,
                        'post_title' => $template->post_title
                    ));
                }
            }
        }
    }
    
    /**
     * Register Template Content custom post type
     */
    public static function register_post_type() {
        $labels = array(
            'name'               => __('Template Content'),
            'singular_name'      => __('Template'),
            'menu_name'          => __('Template Content'),
            'name_admin_bar'     => __('Template'),
            'add_new'            => __('Add New'),
            'add_new_item'       => __('Add New Template'),
            'new_item'           => __('New Template'),
            'edit_item'          => __('Edit Template'),
            'view_item'          => __('View Template'),
            'all_items'          => __('All Templates'),
            'search_items'       => __('Search Templates'),
            'parent_item_colon'  => __('Parent Template:'),
            'not_found'          => __('No templates found.'),
            'not_found_in_trash' => __('No templates found in Trash.'),
        );

        $args = array(
            'labels'             => $labels,
            'public'             => true, // Must be public for Elementor preview to work
            'publicly_queryable' => true, // Enable for Elementor preview functionality
            'show_ui'            => true,
            'show_in_menu'       => false, // We'll add it manually to Multi Locations menu
            'query_var'          => true, // Required for Elementor preview URLs
            'rewrite'            => array('slug' => 'template-content', 'with_front' => false),
            'capability_type'    => 'post',
            'has_archive'        => false,
            'hierarchical'       => false,
            'menu_position'      => null,
            'supports'           => array('title', 'editor', 'thumbnail', 'excerpt', 'revisions', 'elementor'),
            'show_in_rest'       => true, // Enable Gutenberg/Elementor support
            'exclude_from_search' => true, // Keep out of search results
            'show_in_nav_menus'  => false, // Keep out of navigation menus
        );

        register_post_type(self::POST_TYPE, $args);
        
        // Flush rewrite rules if needed (only on admin init to avoid performance issues)
        if (is_admin() && !get_option('ml_template_content_rewrites_flushed')) {
            flush_rewrite_rules();
            update_option('ml_template_content_rewrites_flushed', true);
        }
        
        // Elementor integration removed to improve performance
    }
    
    /**
     * Handle template display for front-end viewing (needed for Elementor preview)
     */
    public static function handle_template_display() {
        global $wp_query;
        
        // Only handle single template content posts
        if (!is_singular(self::POST_TYPE)) {
            return;
        }
        
        // If this is an Elementor preview request, let Elementor handle it
        if (isset($_GET['elementor-preview'])) {
            return;
        }
        
        // For non-preview requests, let the URL handler deal with template content
        // Only redirect if this is accessed directly without location context
        global $ml_current_location;
        if (!$ml_current_location) {
            // No location context - redirect to admin for direct template access
            if (!current_user_can('edit_posts')) {
                wp_redirect(home_url());
                exit;
            } else {
                // For logged in users, redirect to edit page
                wp_redirect(get_edit_post_link());
                exit;
            }
        }
        
        // If we have location context, let the normal template rendering continue
    }
    
    /**
     * Elementor support removed to improve performance
     */
    private static function add_elementor_support() {
        // Elementor integration removed - templates still work with Elementor editor
        // but custom widgets and panel integration removed for better performance
        return;
    }
    
    /**
     * Elementor edit link removed to reduce bloat
     */
    public static function add_elementor_edit_link($actions, $post) {
        // Elementor integration removed for better performance
        return $actions;
    }
    
    /**
     * Add meta boxes
     */
    public static function add_meta_boxes() {
        add_meta_box(
            'template-content-settings',
            'Template Settings',
            array(__CLASS__, 'template_settings_meta_box'),
            self::POST_TYPE,
            'side',
            'high'
        );
        
        add_meta_box(
            'template-content-meta',
            'Template Content - Meta',
            array(__CLASS__, 'template_meta_box'),
            self::POST_TYPE,
            'normal',
            'high'
        );
        
        // Generic Content meta box removed - replaced by template-specific snippet fallbacks in Placeholder Management
        
        add_meta_box(
            'template-content-towns',
            'Available Towns',
            array(__CLASS__, 'template_towns_meta_box'),
            self::POST_TYPE,
            'side',
            'high'
        );
        
        // Also add the meta box to regular pages for Multi Locations functionality
        add_meta_box(
            'multi-locations-towns',
            'Multi Locations',
            array(__CLASS__, 'template_towns_meta_box'),
            'page',
            'side',
            'high'
        );
        
        add_meta_box(
            'template-content-paragraphs',
            'Available Paragraphs',
            array(__CLASS__, 'template_paragraphs_meta_box'),
            self::POST_TYPE,
            'side',
            'default'
        );
        
        add_meta_box(
            'template-content-shortcodes',
            'Available Short codes',
            array(__CLASS__, 'template_shortcodes_meta_box'),
            self::POST_TYPE,
            'side',
            'default'
        );
        
        add_meta_box(
            'template-content-usage',
            'Template Usage',
            array(__CLASS__, 'template_usage_meta_box'),
            self::POST_TYPE,
            'side',
            'low'
        );
    }
    
    /**
     * Template settings meta box
     */
    public static function template_settings_meta_box($post) {
        wp_nonce_field('template_content_meta_box', 'template_content_meta_box_nonce');
        
        $location_type = get_post_meta($post->ID, '_location_type', true) ?: 'all';
        $auto_generate = get_post_meta($post->ID, '_auto_generate', true);
        $page_template = get_post_meta($post->ID, '_page_template', true) ?: 'default';
        
        ?>
        <div class="notice notice-info">
            <p><strong>URL Structure:</strong> This template will be accessible at URLs like <code>[location]-[post-slug]</code> 
               (e.g., <code>belfast-wedding-photography</code> if the post slug is "wedding-photography")</p>
        </div>
        <table class="form-table">
            <tr>
                <td><label for="location_type">Apply To:</label></td>
                <td>
                    <select id="location_type" name="location_type" class="widefat">
                        <option value="all" <?php selected($location_type, 'all'); ?>>All Locations</option>
                        <option value="counties" <?php selected($location_type, 'counties'); ?>>Counties Only</option>
                        <option value="towns" <?php selected($location_type, 'towns'); ?>>Towns Only</option>
                    </select>
                </td>
            </tr>
            <tr>
                <td><label for="page_template">Page Template:</label></td>
                <td>
                    <select id="page_template" name="page_template" class="widefat">
                        <option value="default" <?php selected($page_template, 'default'); ?>>Default</option>
                        <option value="page" <?php selected($page_template, 'page'); ?>>Page Template</option>
                        <option value="full-width" <?php selected($page_template, 'full-width'); ?>>Full Width</option>
                    </select>
                </td>
            </tr>
            <tr>
                <td><label for="auto_generate">Auto Generate:</label></td>
                <td>
                    <label>
                        <input type="checkbox" id="auto_generate" name="auto_generate" value="1" <?php checked($auto_generate, '1'); ?>>
                        Generate pages automatically for new locations
                    </label>
                </td>
            </tr>
        </table>
        <?php
    }
    
    /**
     * Template Content - Meta meta box (URL format and meta fields)
     */
    public static function template_meta_box($post) {
        $meta_title = get_post_meta($post->ID, '_template_meta_title', true);
        $meta_description = get_post_meta($post->ID, '_template_meta_description', true);
        $url_format = get_post_meta($post->ID, '_template_url_format', true) ?: 'town-templatename';
        
        ?>
        <style>
        .url-format-container {
            margin: 10px 0;
        }
        .url-format-input {
            width: 100%;
            max-width: 400px;
            padding: 8px;
            font-family: monospace;
            font-size: 14px;
            border: 1px solid #ddd;
            border-radius: 3px;
        }
        .url-variable {
            display: inline-block;
            margin: 2px;
            padding: 2px 8px;
            border-radius: 3px;
            font-size: 11px;
            cursor: pointer;
            font-family: monospace;
        }
        .var-base { background: #ff6b6b; color: white; }
        .var-county { background: #4ecdc4; color: white; }
        .var-town { background: #45b7d1; color: white; }
        .url-help {
            margin-top: 5px;
            font-size: 12px;
            color: #666;
        }
        </style>
        
        <table class="form-table">
            <tr>
                <td><label for="template_meta_title">Meta Title:</label></td>
                <td>
                    <input type="text" id="template_meta_title" name="template_meta_title" 
                           value="<?php echo esc_attr($meta_title); ?>" class="widefat"
                           placeholder="Business Services in [town] | Your Business Name">
                    <p class="description">Use [town], [county], [NAME] for dynamic replacement</p>
                </td>
            </tr>
            <tr>
                <td><label for="template_meta_description">Meta Description:</label></td>
                <td>
                    <input type="text" id="template_meta_description" name="template_meta_description" 
                           value="<?php echo esc_attr($meta_description); ?>" class="widefat"
                           placeholder="Professional services available in [town] and surrounding areas">
                    <p class="description">Use [town], [county], [NAME] for dynamic replacement</p>
                </td>
            </tr>
            <tr>
                <td><label for="template_url_format">Template Url Format:</label></td>
                <td>
                                <div class="url-format-container">
                        <input type="text" id="template_url_format" name="template_url_format" 
                               value="<?php echo esc_attr($url_format); ?>" class="url-format-input"
                               placeholder="town-templatename">
                        <div class="url-help">
                            <span>(Base Url: https://yourdomain.com)</span><br>
                            <span class="url-variable var-town">Town</span>
                            <span class="url-variable var-base">(Base) Template name</span>
                            <p style="margin-top: 8px; font-style: italic;">
                                ✅ <strong>SEO Optimized:</strong> Creates flat URLs like 'belfast-wedding-photography'
                            </p>
                        </div>
                    </div>
                </td>
            </tr>
        </table>
        
        <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Make URL variables clickable to insert into format field
            document.querySelectorAll('.url-variable').forEach(function(el) {
                el.addEventListener('click', function() {
                    const formatInput = document.getElementById('template_url_format');
                    const text = this.textContent.toLowerCase().replace(/[^a-z]/g, '');
                    const insertText = text === 'templatename' ? 'name/' : text === 'base' ? 'name/' : text + '/';
                    
                    const cursorPos = formatInput.selectionStart;
                    const textBefore = formatInput.value.substring(0, cursorPos);
                    const textAfter = formatInput.value.substring(cursorPos);
                    
                    formatInput.value = textBefore + insertText + textAfter;
                    formatInput.focus();
                    formatInput.setSelectionRange(cursorPos + insertText.length, cursorPos + insertText.length);
                });
            });
        });
        </script>
        <?php
    }
    
    /**
     * Template Generic Content meta box - REMOVED
     * This functionality has been replaced by template-specific snippet fallbacks 
     * in the Placeholder Management interface (Multi Locations > Placeholder Management)
     */
    
    /**
     * Available Towns meta box
     */
    public static function template_towns_meta_box($post) {
        global $wpdb;
        
        // Get all available towns
        $towns = $wpdb->get_results(
            "SELECT t.*, c.county_name 
             FROM {$wpdb->prefix}mlocation_town t 
             LEFT JOIN {$wpdb->prefix}mlocation_county c ON t.county_id = c.id 
             ORDER BY c.county_name, t.town_name"
        );
        
        // Get selected towns for this post (different meta key for pages vs templates)
        if ($post->post_type === 'page') {
            $selected_towns = get_post_meta($post->ID, '_ml_selected_towns', true);
        } else {
            $selected_towns = get_post_meta($post->ID, '_template_selected_towns', true);
        }
        
        if (!is_array($selected_towns)) {
            $selected_towns = array();
        }
        
        ?>
        <div style="height: 300px; overflow-y: auto; border: 1px solid #ddd; padding: 10px; background: white;">
            <p>available list.</p>
            <label style="margin-bottom: 10px; display: block;">
                <input type="checkbox" id="select_all_towns" onchange="toggleAllTowns(this)"> 
                <strong>Select all towns</strong>
            </label>
            
            <?php if (empty($towns)): ?>
                <p><em>No towns available. Please add towns first in Location Settings.</em></p>
            <?php else: ?>
                <?php foreach ($towns as $town): ?>
                    <label style="display: block; margin-bottom: 5px;">
                        <input type="checkbox" name="template_selected_towns[]" 
                               value="<?php echo esc_attr($town->id); ?>"
                               <?php checked(in_array($town->id, $selected_towns)); ?>>
                        <?php echo esc_html($town->town_name); ?>
                        <?php if ($town->county_name): ?>
                            <small style="color: #666;">(<?php echo esc_html($town->county_name); ?>)</small>
                        <?php endif; ?>
                    </label>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
        
        <script>
        function toggleAllTowns(selectAllCheckbox) {
            const townCheckboxes = document.querySelectorAll('input[name="template_selected_towns[]"]');
            townCheckboxes.forEach(function(checkbox) {
                checkbox.checked = selectAllCheckbox.checked;
            });
        }
        
        // Update "Select all" checkbox when individual checkboxes change
        document.addEventListener('change', function(e) {
            if (e.target.name === 'template_selected_towns[]') {
                const townCheckboxes = document.querySelectorAll('input[name="template_selected_towns[]"]');
                const selectAllCheckbox = document.getElementById('select_all_towns');
                const checkedCount = Array.from(townCheckboxes).filter(cb => cb.checked).length;
                
                selectAllCheckbox.checked = checkedCount === townCheckboxes.length;
                selectAllCheckbox.indeterminate = checkedCount > 0 && checkedCount < townCheckboxes.length;
            }
        });
        </script>
        <?php
    }
    
    /**
     * Available Paragraphs meta box
     */
    public static function template_paragraphs_meta_box($post) {
        global $wpdb;
        
        // Get content blocks (paragraphs) from the database
        $paragraphs = array();
        $table_exists = $wpdb->get_var("SHOW TABLES LIKE '{$wpdb->prefix}mlocation_content_blocks'");
        
        if ($table_exists) {
            $paragraphs = $wpdb->get_results(
                "SELECT * FROM {$wpdb->prefix}mlocation_content_blocks 
                 WHERE block_type = 'paragraph' OR block_type = '' OR block_type IS NULL
                 ORDER BY block_name"
            );
        }
        
        ?>
        <div style="height: 200px; overflow-y: auto; border: 1px solid #ddd; padding: 10px; background: white;">
            <p>Click on the below paragraphs from the below available list.</p>
            
            <?php if (empty($paragraphs)): ?>
                <p><em>No paragraphs available. Create content blocks first in General Settings > Spin Groups > Content Blocks.</em></p>
            <?php else: ?>
                <?php foreach ($paragraphs as $paragraph): ?>
                    <div style="margin-bottom: 10px; padding: 8px; background: #f9f9f9; border: 1px solid #e1e1e1; border-radius: 3px; cursor: pointer;" 
                         onclick="insertContentBlock('<?php echo esc_js($paragraph->block_name); ?>', 'paragraph')"
                         title="Click to insert into content">
                        <strong><?php echo esc_html($paragraph->block_name); ?></strong>
                        <?php if (!empty($paragraph->block_content)): ?>
                            <div style="font-size: 12px; color: #666; margin-top: 4px;">
                                <?php echo esc_html(wp_trim_words($paragraph->block_content, 15)); ?>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
        <?php
    }
    
    /**
     * Available Short codes meta box
     */
    public static function template_shortcodes_meta_box($post) {
        global $wpdb;
        
        // Get available shortcodes and common variables
        $shortcodes = array(
            '[NAME]' => 'Location name (town/county)',
            '[TOWN]' => 'Town name',
            '[COUNTY]' => 'County name', 
            '[SLUG]' => 'Location slug',
            '[ml_contact_form]' => 'Multi-location contact form',
            '[ml_location_info]' => 'Location information display',
            '[ml_nearby_locations]' => 'Show nearby locations'
        );
        
        // Get content blocks that are shortcodes
        $content_shortcodes = array();
        $table_exists = $wpdb->get_var("SHOW TABLES LIKE '{$wpdb->prefix}mlocation_content_blocks'");
        
        if ($table_exists) {
            $content_shortcodes = $wpdb->get_results(
                "SELECT * FROM {$wpdb->prefix}mlocation_content_blocks 
                 WHERE block_type = 'shortcode'
                 ORDER BY block_name"
            );
        }
        
        // Get image sets for shortcodes
        $image_sets = array();
        if (class_exists('MultiLocations_ImageSets')) {
            $image_sets = MultiLocations_ImageSets::get_all_image_sets();
        }
        
        // Get word variations for shortcodes 
        $word_variations = array();
        if (class_exists('MultiLocations_WordVariations')) {
            $word_variations = MultiLocations_WordVariations::get_all_variations();
        }
        
        ?>
        <div style="height: 200px; overflow-y: auto; border: 1px solid #ddd; padding: 10px; background: white;">
            <p>Click on the below Short codes from the below available list.</p>
            
            <div style="margin-bottom: 15px;">
                <strong style="color: #0073aa;">System Variables:</strong>
                <?php foreach ($shortcodes as $code => $description): ?>
                    <div style="margin-bottom: 5px; padding: 4px; background: #e3f2fd; border-radius: 3px; cursor: pointer;" 
                         onclick="insertShortcode('<?php echo esc_js($code); ?>')"
                         title="<?php echo esc_attr($description); ?>">
                        <code style="color: #1976d2;"><?php echo esc_html($code); ?></code>
                        <span style="font-size: 11px; color: #666;"> - <?php echo esc_html($description); ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
            
            <?php if (!empty($content_shortcodes)): ?>
                <div>
                    <strong style="color: #0073aa;">Custom Shortcodes:</strong>
                    <?php foreach ($content_shortcodes as $shortcode): ?>
                        <div style="margin-bottom: 5px; padding: 4px; background: #f3e5f5; border-radius: 3px; cursor: pointer;" 
                             onclick="insertShortcode('[<?php echo esc_js($shortcode->block_name); ?>]')"
                             title="Click to insert">
                            <code style="color: #7b1fa2;">[<?php echo esc_html($shortcode->block_name); ?>]</code>
                            <?php if (!empty($shortcode->block_content)): ?>
                                <div style="font-size: 11px; color: #666; margin-top: 2px;">
                                    <?php echo esc_html(wp_trim_words($shortcode->block_content, 10)); ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
            
            <?php if (!empty($image_sets)): ?>
                <div style="margin-bottom: 15px;">
                    <strong style="color: #0073aa;">Image Sets:</strong>
                    <?php foreach ($image_sets as $set): ?>
                        <div style="margin-bottom: 5px; padding: 4px; background: #fff3e0; border-radius: 3px; cursor: pointer;" 
                             onclick="insertShortcode('[gallery-<?php echo esc_js($set['set_name']); ?>]')"
                             title="Random image from <?php echo esc_attr($set['set_name']); ?> set (<?php echo esc_attr($set['image_count']); ?> images)">
                            <code style="color: #f57c00;">[gallery-<?php echo esc_html($set['set_name']); ?>]</code>
                            <span style="font-size: 11px; color: #666;"> - <?php echo esc_html($set['description'] ?: $set['set_name']); ?> (<?php echo $set['image_count']; ?> images)</span>
                        </div>
                        <div style="margin-bottom: 5px; padding: 4px; background: #fff3e0; border-radius: 3px; cursor: pointer;" 
                             onclick="insertShortcode('[images-<?php echo esc_js($set['set_name']); ?>]')"
                             title="Alternative shortcode for <?php echo esc_attr($set['set_name']); ?> set">
                            <code style="color: #f57c00;">[images-<?php echo esc_html($set['set_name']); ?>]</code>
                            <span style="font-size: 11px; color: #666;"> - Same as above, alternative syntax</span>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
            
            <?php if (!empty($word_variations)): ?>
                <div style="margin-bottom: 15px;">
                    <strong style="color: #0073aa;">Word Variations:</strong>
                    <?php foreach ($word_variations as $variation): ?>
                        <div style="margin-bottom: 5px; padding: 4px; background: #e8f5e8; border-radius: 3px; cursor: pointer;" 
                             onclick="insertShortcode('[<?php echo esc_js($variation['primary_word']); ?>]')"
                             title="Random variation of '<?php echo esc_attr($variation['primary_word']); ?>' (<?php echo count($variation['variations']); ?> variations)">
                            <code style="color: #2e7d32;">[<?php echo esc_html($variation['primary_word']); ?>]</code>
                            <span style="font-size: 11px; color: #666;"> - <?php echo esc_html(implode(', ', array_slice($variation['variations'], 0, 3))); ?><?php echo count($variation['variations']) > 3 ? '...' : ''; ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
        
        <script>
        function insertContentBlock(blockName, type) {
            insertIntoEditor('[block:' + blockName + ']', 'Content block: ' + blockName);
        }
        
        function insertShortcode(shortcode) {
            insertIntoEditor(shortcode, 'Shortcode: ' + shortcode);
        }
        
        function insertIntoEditor(content, description) {
            // For Elementor
            if (typeof elementor !== 'undefined' && elementor.isEditMode) {
                // Try to insert into the active element
                const activeElement = elementor.selection.get();
                if (activeElement && activeElement.model) {
                    // This is a simplified approach - actual Elementor integration would be more complex
                    console.log('Inserting into Elementor:', content);
                }
                return;
            }
            
            // For classic editor
            if (typeof tinyMCE !== 'undefined' && tinyMCE.activeEditor) {
                tinyMCE.activeEditor.insertContent(content);
                return;
            }
            
            // For block editor (Gutenberg)
            if (typeof wp !== 'undefined' && wp.data && wp.data.select('core/editor')) {
                const { insertBlocks } = wp.data.dispatch('core/editor');
                const { createBlock } = wp.blocks;
                
                if (createBlock) {
                    const block = createBlock('core/paragraph', {
                        content: content
                    });
                    insertBlocks(block);
                    return;
                }
            }
            
            // Fallback - copy to clipboard
            if (navigator.clipboard) {
                navigator.clipboard.writeText(content).then(function() {
                    alert(description + ' copied to clipboard!');
                });
            } else {
                // Older browsers
                const textArea = document.createElement('textarea');
                textArea.value = content;
                document.body.appendChild(textArea);
                textArea.select();
                document.execCommand('copy');
                document.body.removeChild(textArea);
                alert(description + ' copied to clipboard!');
            }
        }
        </script>
        <?php
    }
    
    /**
     * Template usage meta box
     */
    public static function template_usage_meta_box($post) {
        $generated_pages = get_posts(array(
            'post_type' => 'page',
            'posts_per_page' => -1,
            'meta_query' => array(
                array(
                    'key' => '_ml_template_id',
                    'value' => $post->ID,
                    'compare' => '='
                )
            )
        ));
        
        ?>
        <p><strong>Available Variables:</strong></p>
        <ul>
            <li><code>[NAME]</code> - Location name</li>
            <li><code>[COUNTY]</code> - County name</li>
            <li><code>[TOWN]</code> - Town name</li>
            <li><code>[SLUG]</code> - Location slug</li>
        </ul>
        
        <p><strong>Generated Pages:</strong></p>
        <p><?php echo count($generated_pages); ?> pages created from this template</p>
        
        <?php if (!empty($generated_pages)): ?>
        <p><a href="#" onclick="jQuery('#generated-pages-list').toggle(); return false;">View Generated Pages</a></p>
        <div id="generated-pages-list" style="display: none; max-height: 150px; overflow-y: auto;">
            <ul>
                <?php foreach (array_slice($generated_pages, 0, 10) as $page): ?>
                <li>
                    <a href="<?php echo get_edit_post_link($page->ID); ?>" target="_blank">
                        <?php echo esc_html($page->post_title); ?>
                    </a>
                </li>
                <?php endforeach; ?>
                <?php if (count($generated_pages) > 10): ?>
                <li><em>... and <?php echo count($generated_pages) - 10; ?> more</em></li>
                <?php endif; ?>
            </ul>
        </div>
        <?php endif; ?>
        
        <p><strong>Features:</strong></p>
        <ul>
            <li>✅ Elementor compatible</li>
            <li>✅ Location variables</li>
            <li>✅ Custom templates</li>
            <li>✅ SEO optimization</li>
        </ul>
        <?php
    }
    
    /**
     * Save meta boxes
     */
    public static function save_meta_boxes($post_id) {
        // Check if our nonce is set and verify it
        if (!isset($_POST['template_content_meta_box_nonce']) || 
            !wp_verify_nonce($_POST['template_content_meta_box_nonce'], 'template_content_meta_box')) {
            return;
        }

        // If this is an autosave, our form has not been submitted, so we don't want to do anything
        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
            return;
        }

        // Check the user's permissions
        if (isset($_POST['post_type'])) {
            if ($_POST['post_type'] == self::POST_TYPE) {
                if (!current_user_can('edit_post', $post_id)) {
                    return;
                }
            } elseif ($_POST['post_type'] == 'page') {
                if (!current_user_can('edit_page', $post_id)) {
                    return;
                }
            }
        }

        // Save template settings
        $fields = array('location_type', 'page_template', 'auto_generate');
        
        foreach ($fields as $field) {
            if (isset($_POST[$field])) {
                update_post_meta($post_id, '_' . $field, sanitize_text_field($_POST[$field]));
            } else {
                delete_post_meta($post_id, '_' . $field);
            }
        }
        
        // Save meta fields
        $meta_fields = array('template_meta_title', 'template_meta_description', 'template_url_format');
        
        foreach ($meta_fields as $field) {
            if (isset($_POST[$field])) {
                update_post_meta($post_id, '_' . $field, sanitize_text_field($_POST[$field]));
            } else {
                delete_post_meta($post_id, '_' . $field);
            }
        }
        
        // Generic content fields removed - replaced by template-specific snippet fallbacks in Placeholder Management
        
        // Save selected towns
        if (isset($_POST['template_selected_towns']) && is_array($_POST['template_selected_towns'])) {
            $selected_towns = array_map('intval', $_POST['template_selected_towns']);
            
            // Save with different meta key based on post type
            if (isset($_POST['post_type']) && $_POST['post_type'] == 'page') {
                // For regular pages, use _ml_selected_towns (used by URL handler)
                update_post_meta($post_id, '_ml_selected_towns', $selected_towns);
            } else {
                // For template content, use _template_selected_towns
                update_post_meta($post_id, '_template_selected_towns', $selected_towns);
            }
        } else {
            // Delete both possible meta keys
            delete_post_meta($post_id, '_template_selected_towns');
            delete_post_meta($post_id, '_ml_selected_towns');
        }
    }
    
    /**
     * Add admin columns
     */
    public static function add_admin_columns($columns) {
        $new_columns = array();
        $new_columns['cb'] = $columns['cb'];
        $new_columns['title'] = $columns['title'];
        $new_columns['wp_slug'] = 'URL Slug';
        $new_columns['location_type'] = 'Apply To';
        $new_columns['generated_pages'] = 'Generated Pages';
        $new_columns['date'] = $columns['date'];
        
        return $new_columns;
    }
    
    /**
     * Populate admin columns
     */
    public static function populate_admin_columns($column, $post_id) {
        switch ($column) {
            case 'wp_slug':
                $post = get_post($post_id);
                $slug = $post ? $post->post_name : '';
                echo $slug ? '<code>' . esc_html($slug) . '</code>' : '<em>No slug</em>';
                break;
                
            case 'location_type':
                $type = get_post_meta($post_id, '_location_type', true) ?: 'all';
                $labels = array(
                    'all' => 'All Locations',
                    'counties' => 'Counties Only', 
                    'towns' => 'Towns Only'
                );
                echo esc_html($labels[$type] ?? $type);
                break;
                
            case 'generated_pages':
                $pages = get_posts(array(
                    'post_type' => 'page',
                    'posts_per_page' => -1,
                    'meta_query' => array(
                        array(
                            'key' => '_ml_template_id',
                            'value' => $post_id,
                            'compare' => '='
                        )
                    )
                ));
                
                $count = count($pages);
                if ($count > 0) {
                    echo '<strong>' . $count . '</strong> pages';
                } else {
                    echo '<em>None</em>';
                }
                break;
        }
    }
    
    /**
     * Import sample wedding photography templates
     */
    public static function import_sample_templates() {
        $results = array(
            'success' => false,
            'templates_created' => 0,
            'errors' => array()
        );
        
        try {
            $sample_templates = self::get_sample_templates();
            
            foreach ($sample_templates as $template) {
                // SECURITY: Prevent inappropriate content from being used as template titles
                $suspicious_patterns = array(
                    '/\.(jpg|jpeg|png|gif|bmp|svg|webp)$/i', // Image extensions
                    '/^(icon|placeholder|banner|background|logo|thumb|gallery|photo|image|picture)[-_]/i', // Media prefixes
                    '/(placeholder|icon|banner|screen|price)$/i', // Media suffixes
                    '/^(leaf|band)[-_]/i', // Specific patterns seen in the issue
                );
                
                $is_suspicious = false;
                foreach ($suspicious_patterns as $pattern) {
                    if (preg_match($pattern, $template['title']) || preg_match($pattern, $template['slug'])) {
                        $is_suspicious = true;
                        break;
                    }
                }
                
                if ($is_suspicious) {
                    error_log("ML: BLOCKED - Prevented creating template with suspicious content: " . $template['title']);
                    $results['errors'][] = 'Blocked template creation with suspicious content: ' . $template['title'];
                    continue; // Skip this template
                }
                
                // Create the post
                $post_data = array(
                    'post_title'   => $template['title'],
                    'post_content' => $template['content'],
                    'post_status'  => 'publish',
                    'post_type'    => self::POST_TYPE,
                    'post_author'  => get_current_user_id(),
                );
                
                $post_id = wp_insert_post($post_data);
                
                if (!is_wp_error($post_id)) {
                    // Add template meta
                    update_post_meta($post_id, '_template_slug', $template['slug']);
                    update_post_meta($post_id, '_location_type', $template['location_type']);
                    update_post_meta($post_id, '_page_template', $template['page_template']);
                    update_post_meta($post_id, '_auto_generate', $template['auto_generate']);
                    
                    // Enable Elementor editing for templates
                    update_post_meta($post_id, '_elementor_edit_mode', 'builder');
                    update_post_meta($post_id, '_elementor_template_type', 'wp-post');
                    if (defined('ELEMENTOR_VERSION')) {
                        update_post_meta($post_id, '_elementor_version', ELEMENTOR_VERSION);
                    }
                    
                    // Create basic Elementor structure for the template
                    $basic_elementor_data = array(
                        array(
                            'id' => uniqid(),
                            'elType' => 'section',
                            'settings' => array(),
                            'elements' => array(
                                array(
                                    'id' => uniqid(),
                                    'elType' => 'column',
                                    'settings' => array(
                                        '_column_size' => 100,
                                        '_inline_size' => null
                                    ),
                                    'elements' => array(
                                        array(
                                            'id' => uniqid(),
                                            'elType' => 'widget',
                                            'widgetType' => 'text-editor',
                                            'settings' => array(
                                                'editor' => $template['content'],
                                                '_element_id' => '',
                                                '_css_classes' => ''
                                            )
                                        )
                                    )
                                )
                            )
                        )
                    );
                    update_post_meta($post_id, '_elementor_data', $basic_elementor_data);
                    update_post_meta($post_id, '_elementor_css', '');
                    update_post_meta($post_id, '_elementor_page_settings', array(
                        'post_status' => 'publish',
                        'post_title' => $template['title']
                    ));
                    
                    $results['templates_created']++;
                } else {
                    $results['errors'][] = 'Failed to create template: ' . $template['title'];
                }
            }
            
            $results['success'] = $results['templates_created'] > 0;
            
        } catch (Exception $e) {
            $results['errors'][] = 'Import failed: ' . $e->getMessage();
        }
        
        return $results;
    }
    
    /**
     * Get sample wedding photography templates
     */
    private static function get_sample_templates() {
        return array(
            array(
                'title' => 'Professional Services in [NAME]',
                'slug' => 'professional-services',
                'content' => '<h1>Professional Services in [NAME]</h1>

<p>Looking for quality professional services in [NAME]? Our experienced team provides comprehensive solutions tailored to meet your specific needs. We serve clients throughout [NAME] and the surrounding areas.</p>

<h2>Our [NAME] Services Include</h2>
<ul>
<li>Consultation Services</li>
<li>Custom Solutions</li>
<li>Equipment Rental</li>
<li>Project Management</li>
<li>Technical Support</li>
</ul>

<h2>Why Choose Our [NAME] Services?</h2>
<p>With years of experience serving clients throughout [COUNTY], we understand what makes a service provider truly reliable. Our team works closely with clients in [NAME] to deliver exceptional results.</p>

<p>Contact us today to discuss your [NAME] service requirements!</p>',
                'location_type' => 'all',
                'page_template' => 'default',
                'auto_generate' => 1
            ),
            array(
                'title' => '[NAME] Photography Services',
                'slug' => 'photography-services',
                'content' => '<h1>Professional Photography Services in [NAME]</h1>

<p>Capture important moments with our professional photography services in [NAME]. Our experienced photographers specialize in creating beautiful, high-quality images for various occasions and purposes.</p>

<h2>Photography Service Packages in [NAME]</h2>
<div class="photography-packages">
<h3>Basic Package</h3>
<ul>
<li>2-4 hours of coverage</li>
<li>50+ edited photos</li>
<li>Online gallery</li>
<li>Digital download</li>
</ul>

<h3>Professional Package</h3>
<ul>
<li>Full day coverage</li>
<li>200+ edited photos</li>
<li>Consultation session</li>
<li>Photo album</li>
<li>Online gallery</li>
</ul>
</div>

<h2>Serving [NAME] and [COUNTY]</h2>
<p>We proudly serve clients throughout [NAME] and the wider [COUNTY] area. Our photographers know the best locations in [NAME] for stunning photographs.</p>

<p>Book your [NAME] photography consultation today!</p>',
                'location_type' => 'all',
                'page_template' => 'default',
                'auto_generate' => 1
            ),
            array(
                'title' => 'Event Venues in [NAME]',
                'slug' => 'event-venues',
                'content' => '<h1>Professional Event Venues in [NAME]</h1>

<p>Discover the most suitable event venues in [NAME]. Whether you\'re looking for a corporate meeting space or an elegant celebration venue, [NAME] offers the perfect location for your event.</p>

<h2>Types of Event Venues in [NAME]</h2>
<ul>
<li>Conference Centers</li>
<li>Hotels & Function Rooms</li>
<li>Community Centers</li>
<li>Corporate Venues</li>
<li>Outdoor Event Spaces</li>
<li>Meeting Facilities</li>
</ul>

<h2>Planning Your [NAME] Event</h2>
<p>Choosing the right venue is one of the most important decisions for your [NAME] event. Consider factors like:</p>
<ul>
<li>Guest capacity</li>
<li>Catering facilities</li>
<li>Audio/visual equipment</li>
<li>Parking availability</li>
<li>Accessibility</li>
</ul>

<h2>Event Services in [NAME]</h2>
<p>Beyond venues, [NAME] offers excellent event services including catering, audio/visual support, and event coordination. Our local suppliers know the [NAME] area well and can help make your event successful.</p>

<p>Start planning your [NAME] event today!</p>',
                'location_type' => 'all',
                'page_template' => 'default',
                'auto_generate' => 1
            )
        );
    }
    
    /**
     * Generate pages from template for specific locations
     */
    public static function generate_pages_from_template($template_id, $location_type = 'all', $page_status = 'draft') {
        global $wpdb;
        
        $results = array(
            'success' => false,
            'pages_created' => 0,
            'errors' => array()
        );
        
        try {
            $template = get_post($template_id);
            if (!$template || $template->post_type !== self::POST_TYPE) {
                throw new Exception('Invalid template');
            }
            
            $template_slug = get_post_meta($template_id, '_template_slug', true);
            $page_template = get_post_meta($template_id, '_page_template', true) ?: 'default';
            
            if (empty($template_slug)) {
                throw new Exception('Template slug not set');
            }
            
            // Get locations based on type
            $locations = array();
            
            if ($location_type === 'counties' || $location_type === 'all') {
                $counties = $wpdb->get_results("SELECT county_name as name, slug FROM {$wpdb->prefix}mlocation_county WHERE 1=1");
                foreach ($counties as $county) {
                    $locations[] = array(
                        'name' => $county->name,
                        'slug' => $county->slug,
                        'type' => 'county'
                    );
                }
            }
            
            if ($location_type === 'towns' || $location_type === 'all') {
                $towns = $wpdb->get_results("SELECT town_name as name, slug FROM {$wpdb->prefix}mlocation_town WHERE 1=1");
                foreach ($towns as $town) {
                    $locations[] = array(
                        'name' => $town->name,
                        'slug' => $town->slug,
                        'type' => 'town'
                    );
                }
            }
            
            // Generate pages for each location
            foreach ($locations as $location) {
                $page_title = str_replace('[NAME]', $location['name'], $template->post_title);
                $page_content = self::process_template_content($template->post_content, $location);
                $page_slug = $location['slug'] . '-' . $template_slug; // Flat URL: town-service
                
                // SECURITY: Prevent inappropriate content from being used as page titles
                $suspicious_patterns = array(
                    '/\.(jpg|jpeg|png|gif|bmp|svg|webp)$/i', // Image extensions
                    '/^(icon|placeholder|banner|background|logo|thumb|gallery|photo|image|picture)[-_]/i', // Media prefixes
                    '/(placeholder|icon|banner|screen|price)$/i', // Media suffixes
                    '/^(leaf|band)[-_]/i', // Specific patterns seen in the issue
                );
                
                $is_suspicious = false;
                foreach ($suspicious_patterns as $pattern) {
                    if (preg_match($pattern, $page_title) || preg_match($pattern, $page_slug)) {
                        $is_suspicious = true;
                        break;
                    }
                }
                
                if ($is_suspicious) {
                    error_log("ML: BLOCKED - Prevented creating page with suspicious content: " . $page_title . " (slug: " . $page_slug . ")");
                    $results['errors'][] = 'Blocked page creation with suspicious content: ' . $page_title;
                    continue; // Skip this iteration
                }
                
                // Check if page already exists
                $existing_page = get_page_by_path($page_slug);
                if ($existing_page) {
                    // Update existing page instead of skipping
                    $update_data = array(
                        'ID' => $existing_page->ID,
                        'post_title' => $page_title,
                        'post_content' => $page_content,
                        'post_status' => 'publish',
                        'post_type' => 'page'
                    );
                    wp_update_post($update_data);
                    continue;
                }
                
                // Create the page
                $page_data = array(
                    'post_title'   => $page_title,
                    'post_content' => $page_content,
                    'post_name'    => $page_slug,
                    'post_status'  => 'publish', // Force publish to avoid inherit status
                    'post_type'    => 'page',    // Explicitly set as page
                    'post_author'  => get_current_user_id(),
                    'post_excerpt' => '',        // Explicitly set to avoid issues
                    'comment_status' => 'closed',
                    'ping_status' => 'closed'
                );
                
                // Debug logging
                if (defined('WP_DEBUG') && WP_DEBUG) {
                    error_log("ML: Creating page with data: " . print_r($page_data, true));
                }
                
                $page_id = wp_insert_post($page_data);
                
                // Verify the page was created correctly
                if (!is_wp_error($page_id)) {
                    $created_post = get_post($page_id);
                    if ($created_post->post_type !== 'page') {
                        error_log("ML: WARNING - Page created with wrong type: " . $created_post->post_type);
                        // Try to fix it immediately
                        wp_update_post(array(
                            'ID' => $page_id,
                            'post_type' => 'page',
                            'post_status' => 'publish'
                        ));
                    }
                }
                
                if (!is_wp_error($page_id)) {
                    // Add meta to track generated pages
                    update_post_meta($page_id, '_ml_generated_page', true);
                    update_post_meta($page_id, '_ml_template_id', $template_id);
                    update_post_meta($page_id, '_ml_location_name', $location['name']);
                    update_post_meta($page_id, '_ml_location_slug', $location['slug']);
                    update_post_meta($page_id, '_ml_location_type', $location['type']);
                    
                    // Set page template
                    if ($page_template !== 'default') {
                        update_post_meta($page_id, '_wp_page_template', $page_template);
                    }
                    
                    // Always set Elementor compatibility meta fields
                    update_post_meta($page_id, '_elementor_edit_mode', 'builder');
                    update_post_meta($page_id, '_elementor_template_type', 'wp-page');
                    
                    // Use current Elementor version if available
                    if (defined('ELEMENTOR_VERSION')) {
                        update_post_meta($page_id, '_elementor_version', ELEMENTOR_VERSION);
                    }
                    
                    // Handle Elementor data from template
                    $template_elementor_data = get_post_meta($template_id, '_elementor_data', true);
                    if (!empty($template_elementor_data)) {
                        // Process existing Elementor data with location variables
                        $processed_elementor_data = self::process_elementor_data($template_elementor_data, $location);
                        update_post_meta($page_id, '_elementor_data', $processed_elementor_data);
                    } else {
                        // Create basic Elementor structure with the processed content
                        $basic_elementor_data = array(
                            array(
                                'id' => uniqid(),
                                'elType' => 'section',
                                'elements' => array(
                                    array(
                                        'id' => uniqid(),
                                        'elType' => 'column',
                                        'elements' => array(
                                            array(
                                                'id' => uniqid(),
                                                'elType' => 'widget',
                                                'widgetType' => 'text-editor',
                                                'settings' => array(
                                                    'editor' => $page_content
                                                )
                                            )
                                        )
                                    )
                                )
                            )
                        );
                        update_post_meta($page_id, '_elementor_data', $basic_elementor_data);
                    }
                    
                    // Set proper page settings structure
                    $page_settings = array(
                        'post_status' => $page_status,
                        'post_title' => $page_title,
                        'template' => $page_template !== 'default' ? $page_template : ''
                    );
                    update_post_meta($page_id, '_elementor_page_settings', $page_settings);
                    
                    // Force CSS regeneration
                    update_post_meta($page_id, '_elementor_css', '');
                    delete_post_meta($page_id, '_elementor_element_cache');
                    
                    $results['pages_created']++;
                } else {
                    $results['errors'][] = 'Failed to create page for ' . $location['name'];
                }
            }
            
            $results['success'] = $results['pages_created'] > 0;
            
        } catch (Exception $e) {
            $results['errors'][] = 'Page generation failed: ' . $e->getMessage();
        }
        
        return $results;
    }
    
    /**
     * Process Elementor data with location variables
     */
    private static function process_elementor_data($elementor_data, $location) {
        if (is_string($elementor_data)) {
            $elementor_data = json_decode($elementor_data, true);
        }
        
        if (!is_array($elementor_data)) {
            return $elementor_data;
        }
        
        // Convert to JSON string for easier processing
        $elementor_json = json_encode($elementor_data);
        
        // Replace location variables in the JSON
        $elementor_json = str_replace('[NAME]', $location['name'], $elementor_json);
        $elementor_json = str_replace('[SLUG]', $location['slug'], $elementor_json);
        
        // Add county/town specific replacements
        if ($location['type'] === 'county') {
            $elementor_json = str_replace('[COUNTY]', $location['name'], $elementor_json);
            $elementor_json = str_replace('[TOWN]', '', $elementor_json);
        } else {
            $elementor_json = str_replace('[TOWN]', $location['name'], $elementor_json);
            // Get county name for towns
            global $wpdb;
            $county_name = $wpdb->get_var($wpdb->prepare(
                "SELECT county_name FROM {$wpdb->prefix}mlocation_county 
                 WHERE id = (SELECT county_id FROM {$wpdb->prefix}mlocation_town WHERE slug = %s LIMIT 1)", 
                $location['slug']
            ));
            $elementor_json = str_replace('[COUNTY]', $county_name ?: '', $elementor_json);
        }
        
        // Convert back to array
        return json_decode($elementor_json, true);
    }
    
    /**
     * Process template content with location variables
     */
    private static function process_template_content($content, $location) {
        // Replace location variables
        $content = str_replace('[NAME]', $location['name'], $content);
        $content = str_replace('[SLUG]', $location['slug'], $content);
        
        // Add county/town specific replacements if needed
        if ($location['type'] === 'county') {
            $content = str_replace('[COUNTY]', $location['name'], $content);
            $content = str_replace('[TOWN]', '', $content); // Empty for county pages
        } else {
            $content = str_replace('[TOWN]', $location['name'], $content);
            // For towns, we might want to get the county name too
            global $wpdb;
            $county_name = $wpdb->get_var($wpdb->prepare(
                "SELECT county_name FROM {$wpdb->prefix}mlocation_county 
                 WHERE id = (SELECT county_id FROM {$wpdb->prefix}mlocation_town WHERE slug = %s LIMIT 1)", 
                $location['slug']
            ));
            $content = str_replace('[COUNTY]', $county_name ?: '', $content);
        }
        
        // Process word variations if available
        if (class_exists('MultiLocations_WordVariations')) {
            $content = MultiLocations_WordVariations::process_content($content);
        }
        
        // Process image sets shortcodes if available
        if (class_exists('MultiLocations_ImageSets')) {
            // Image sets are processed automatically via WordPress shortcode API
            // do_shortcode() will handle [gallery:set-name] and [images:set-name] shortcodes
            $content = do_shortcode($content);
        }
        
        return $content;
    }
    
    /**
     * Get template statistics
     */
    public static function get_statistics() {
        $stats = array();
        
        // Get total templates
        $total_templates = wp_count_posts(self::POST_TYPE);
        $stats['total_templates'] = $total_templates->publish;
        
        // Get generated pages count
        $generated_pages = get_posts(array(
            'post_type' => 'page',
            'posts_per_page' => -1,
            'meta_query' => array(
                array(
                    'key' => '_ml_generated_page',
                    'compare' => 'EXISTS'
                )
            )
        ));
        
        $stats['generated_pages'] = count($generated_pages);
        
        return $stats;
    }
    
    /**
     * AJAX handler for deleting templates
     */
    public static function ajax_delete_template() {
        // Check nonce
        if (!wp_verify_nonce($_POST['nonce'], 'ml_delete_template')) {
            wp_die('Security check failed');
        }
        
        // Check permissions
        if (!current_user_can('delete_posts')) {
            wp_send_json_error('You do not have permission to delete templates');
        }
        
        $template_id = intval($_POST['template_id']);
        
        // Verify the post exists and is a template
        $template = get_post($template_id);
        if (!$template || $template->post_type !== self::POST_TYPE) {
            wp_send_json_error('Template not found');
        }
        
        $template_title = $template->post_title;
        
        // Check if template has generated pages
        $generated_pages = get_posts(array(
            'post_type' => 'page',
            'posts_per_page' => -1,
            'meta_query' => array(
                array(
                    'key' => '_ml_template_id',
                    'value' => $template_id,
                    'compare' => '='
                )
            )
        ));
        
        // Delete the template
        $deleted = wp_delete_post($template_id, true); // Force delete (skip trash)
        
        if ($deleted) {
            $message = 'Template "' . $template_title . '" deleted successfully.';
            
            // If there were generated pages, inform the user
            if (!empty($generated_pages)) {
                $message .= ' Note: ' . count($generated_pages) . ' generated pages from this template still exist and can be managed separately.';
            }
            
            wp_send_json_success(array('message' => $message));
        } else {
            wp_send_json_error('Failed to delete template');
        }
    }
    
    /**
     * AJAX handler for bulk deleting templates
     */
    public static function ajax_bulk_delete_templates() {
        // Check nonce
        if (!wp_verify_nonce($_POST['nonce'], 'ml_bulk_delete_templates')) {
            wp_die('Security check failed');
        }
        
        // Check permissions
        if (!current_user_can('delete_posts')) {
            wp_send_json_error('You do not have permission to delete templates');
        }
        
        $template_ids = array_map('intval', $_POST['template_ids']);
        
        if (empty($template_ids)) {
            wp_send_json_error('No templates selected');
        }
        
        $deleted_count = 0;
        $total_generated_pages = 0;
        $deleted_titles = array();
        
        foreach ($template_ids as $template_id) {
            // Verify the post exists and is a template
            $template = get_post($template_id);
            if (!$template || $template->post_type !== self::POST_TYPE) {
                continue; // Skip invalid templates
            }
            
            $deleted_titles[] = $template->post_title;
            
            // Count generated pages for this template
            $generated_pages = get_posts(array(
                'post_type' => 'page',
                'posts_per_page' => -1,
                'meta_query' => array(
                    array(
                        'key' => '_ml_template_id',
                        'value' => $template_id,
                        'compare' => '='
                    )
                )
            ));
            
            $total_generated_pages += count($generated_pages);
            
            // Delete the template
            $deleted = wp_delete_post($template_id, true); // Force delete (skip trash)
            
            if ($deleted) {
                $deleted_count++;
            }
        }
        
        if ($deleted_count > 0) {
            $message = 'Successfully deleted ' . $deleted_count . ' template(s).';
            
            if ($total_generated_pages > 0) {
                $message .= ' Note: ' . $total_generated_pages . ' generated pages from these templates still exist and can be managed separately.';
            }
            
            wp_send_json_success(array('message' => $message));
        } else {
            wp_send_json_error('Failed to delete any templates');
        }
    }
}

// Initialize the template content system
MultiLocations_TemplateContent::init();