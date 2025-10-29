<?php
/**
 * Content Blocks Management
 * 
 * Handles creation, storage, and retrieval of dynamic content blocks
 * Integrates with WordPress native post types and taxonomies
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

class MultiLocations_ContentBlocks {
    
    const POST_TYPE = 'ml_content_block';
    const TAXONOMY = 'ml_content_category';
    
    /**
     * Initialize content blocks functionality
     */
    public static function init() {
        // Register shortcode immediately, not waiting for init
        add_shortcode('ml-content', array(__CLASS__, 'content_shortcode'));
        
        // Add the simple format: [ml=cat"name"] and [ml=gallery"name"]
        add_shortcode('ml', array(__CLASS__, 'simple_ml_shortcode'));
        
        // REMOVED: Test shortcode - no longer needed (fixed timing issue)
        
        add_action('init', array(__CLASS__, 'register_post_type'));
        add_action('init', array(__CLASS__, 'register_taxonomy'));
        add_action('admin_menu', array(__CLASS__, 'add_admin_menu'), 25);
        
        // Handle template display for front-end viewing (needed for Elementor preview)
        add_action('template_redirect', array(__CLASS__, 'handle_template_display'));
        
        // Force early shortcode registration for Elementor
        add_action('plugins_loaded', function() {
            add_shortcode('ml-content', array(__CLASS__, 'content_shortcode'));
            add_shortcode('ml', array(__CLASS__, 'simple_ml_shortcode'));
            // REMOVED: Test shortcode - timing issue fixed with main plugin registration
        }, 5);
        
        // Ensure Elementor processes our shortcodes
        add_action('elementor/frontend/after_register_scripts', array(__CLASS__, 'elementor_shortcode_support'));
        add_filter('elementor/widget/render_content', array(__CLASS__, 'elementor_process_shortcodes'), 10, 2);
        add_filter('elementor/widgets/wordpress/widget_args', array(__CLASS__, 'elementor_force_shortcode_processing'));
        
        // More aggressive Elementor frontend shortcode processing
        add_action('wp', array(__CLASS__, 'force_frontend_shortcode_processing'), 1);
        
        // Add meta boxes for additional functionality (but not in Elementor editor)
        if (!defined('DOING_AJAX') || !isset($_POST['action']) || $_POST['action'] !== 'elementor_ajax') {
            add_action('add_meta_boxes', array(__CLASS__, 'add_meta_boxes'));
            add_action('save_post', array(__CLASS__, 'save_meta_boxes'));
            
            // Add admin columns
            add_filter('manage_' . self::POST_TYPE . '_posts_columns', array(__CLASS__, 'add_admin_columns'));
            add_action('manage_' . self::POST_TYPE . '_posts_custom_column', array(__CLASS__, 'populate_admin_columns'), 10, 2);
        }
    }
    
    /**
     * Register custom post type for content blocks
     */
    public static function register_post_type() {
        $labels = array(
            'name'               => __('Content Blocks'),
            'singular_name'      => __('Content Block'),
            'menu_name'          => __('Content Blocks'),
            'name_admin_bar'     => __('Content Block'),
            'add_new'            => __('Add New'),
            'add_new_item'       => __('Add New Content Block'),
            'new_item'           => __('New Content Block'),
            'edit_item'          => __('Edit Content Block'),
            'view_item'          => __('View Content Block'),
            'all_items'          => __('All Content Blocks'),
            'search_items'       => __('Search Content Blocks'),
            'parent_item_colon'  => __('Parent Content Block:'),
            'not_found'          => __('No content blocks found.'),
            'not_found_in_trash' => __('No content blocks found in Trash.'),
        );

        $args = array(
            'labels'             => $labels,
            'public'             => false,
            'publicly_queryable' => true, // Required for Elementor to work properly
            'show_ui'            => true,
            'show_in_menu'       => false, // We'll add it manually to Multi Locations menu
            'query_var'          => true, // Required for Elementor preview functionality
            'rewrite'            => array('slug' => 'content-block', 'with_front' => false),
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
        if (is_admin() && !get_option('ml_content_blocks_rewrites_flushed')) {
            flush_rewrite_rules();
            update_option('ml_content_blocks_rewrites_flushed', true);
        }
        
        // Add Elementor support for this post type
        self::add_elementor_support();
    }
    
    /**
     * Handle template display for front-end viewing (needed for Elementor preview)
     */
    public static function handle_template_display() {
        global $wp_query;
        
        // Only handle single content block posts
        if (!is_singular(self::POST_TYPE)) {
            return;
        }
        
        // If this is an Elementor preview request, let Elementor handle it
        if (isset($_GET['elementor-preview'])) {
            return;
        }
        
        // For non-preview requests, redirect to admin for direct content block access
        if (!current_user_can('edit_posts')) {
            wp_redirect(home_url());
            exit;
        } else {
            // For logged in users, redirect to edit page
            wp_redirect(get_edit_post_link());
            exit;
        }
    }
    
    /**
     * Register custom taxonomy for content categories
     */
    public static function register_taxonomy() {
        $labels = array(
            'name'              => __('Content Categories'),
            'singular_name'     => __('Content Category'),
            'search_items'      => __('Search Categories'),
            'all_items'         => __('All Categories'),
            'parent_item'       => __('Parent Category'),
            'parent_item_colon' => __('Parent Category:'),
            'edit_item'         => __('Edit Category'),
            'update_item'       => __('Update Category'),
            'add_new_item'      => __('Add New Category'),
            'new_item_name'     => __('New Category Name'),
            'menu_name'         => __('Categories'),
        );

        $args = array(
            'hierarchical'      => true,
            'labels'            => $labels,
            'show_ui'           => true,
            'show_admin_column' => true,
            'query_var'         => false,
            'public'            => false,
            'show_in_rest'      => true, // Enable Gutenberg support
            'rewrite'           => false,
        );

        register_taxonomy(self::TAXONOMY, array(self::POST_TYPE), $args);
    }
    
    /**
     * Handle the [ml-content] shortcode
     */
    public static function content_shortcode($atts) {
        $atts = shortcode_atts(array(
            'cat' => '',
            'limit' => 1,
            'cache' => 'true'
        ), $atts, 'ml-content');
        
        if (empty($atts['cat'])) {
            return '<!-- ML-CONTENT: No category provided -->';
        }
        
        try {
            return self::get_random_content($atts['cat'], $atts['limit'], $atts['cache'] === 'true');
        } catch (Exception $e) {
            return '<!-- ML-CONTENT ERROR: ' . esc_html($e->getMessage()) . ' -->';
        }
    }
    
    /**
     * Handle the simple [ml=cat"name"] shortcode format
     */
    public static function simple_ml_shortcode($atts) {
        // Parse the shortcode format [ml=cat"footer"] to extract category
        if (isset($atts[0])) {
            // Handle [ml=cat"footer"] format
            $content = $atts[0];
            
            if (preg_match('/cat"([^"]+)"/', $content, $matches)) {
                return self::content_shortcode(array('cat' => $matches[1]));
            }
            
            // Handle [ml=gallery"outdoor"] format  
            if (preg_match('/gallery"([^"]+)"/', $content, $matches)) {
                // Route to image gallery system
                if (class_exists('MultiLocations_ImageSets')) {
                    return MultiLocations_ImageSets::render_gallery_shortcode(array('set' => $matches[1]));
                }
                return '<!-- ML Gallery system not available -->';
            }
        }
        
        // Handle standard attribute format [ml cat="footer"]
        if (isset($atts['cat'])) {
            return self::content_shortcode($atts);
        }
        
        // Handle gallery attribute format [ml gallery="outdoor"]
        if (isset($atts['gallery'])) {
            if (class_exists('MultiLocations_ImageSets')) {
                return MultiLocations_ImageSets::render_gallery_shortcode(array('set' => $atts['gallery']));
            }
            return '<!-- ML Gallery system not available -->';
        }
        
        return '<!-- ML shortcode: Invalid format. Use [ml=cat"name"] or [ml=gallery"name"] -->';
    }
    
    /**
     * Get random content from a category
     */
    public static function get_random_content($category, $limit = 1, $use_cache = true) {
        global $wpdb;
        
        // Create cache key based on current page URL and category
        $current_url = $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI'];
        $cache_key = 'ml_content_' . md5($current_url . '_' . $category);
        
        // Check cache first if enabled
        if ($use_cache) {
            $cached_content = get_transient($cache_key);
            if ($cached_content !== false) {
                return $cached_content;
            }
        }
        
        // Query for content blocks in the specified category
        $args = array(
            'post_type' => self::POST_TYPE,
            'post_status' => 'publish',
            'posts_per_page' => -1,
            'orderby' => 'rand',
            'tax_query' => array(
                array(
                    'taxonomy' => self::TAXONOMY,
                    'field'    => 'slug',
                    'terms'    => $category,
                ),
            ),
        );
        
        $query = new WP_Query($args);
        
        if (!$query->have_posts()) {
            wp_reset_postdata();
            return '<!-- [ml-content] shortcode: No content found for category "' . esc_html($category) . '" -->';
        }
        
        $content_blocks = array();
        while ($query->have_posts()) {
            $query->the_post();
            $content_blocks[] = array(
                'id' => get_the_ID(),
                'content' => get_the_content()
            );
        }
        wp_reset_postdata();
        
        // Select random content block(s)
        $selected_content = array();
        $limit = min($limit, count($content_blocks));
        
        if ($limit == 1) {
            $random_key = array_rand($content_blocks);
            $selected_content[] = $content_blocks[$random_key];
        } else {
            $random_keys = array_rand($content_blocks, $limit);
            if (!is_array($random_keys)) {
                $random_keys = array($random_keys);
            }
            foreach ($random_keys as $key) {
                $selected_content[] = $content_blocks[$key];
            }
        }
        
        // Process content through spinning system
        $output = '';
        foreach ($selected_content as $block) {
            $processed_content = self::process_content($block['content']);
            $output .= $processed_content;
        }
        
        // Content processed successfully
        
        // Cache the result for this page/category combination
        if ($use_cache) {
            set_transient($cache_key, $output, HOUR_IN_SECONDS);
        }
        
        return $output;
    }
    
    /**
     * Process content through the spinning system
     */
    private static function process_content($content) {
        // Process shortcodes directly instead of using the_content filter
        $content = do_shortcode($content);
        
        // Apply specific content formatting (without the_content filter to avoid duplication)
        $content = wptexturize($content);
        $content = convert_smilies($content);
        $content = wpautop($content);
        
        // Process through spin groups if available
        if (class_exists('MultiLocations_SpinGroups')) {
            $content = MultiLocations_SpinGroups::process_shortcodes($content);
        }
        
        // Process through location variables
        if (class_exists('MultiLocations_ContentSpinner')) {
            $spinner = new MultiLocations_ContentSpinner();
            $content = $spinner->spin($content);
        }
        
        return $content;
    }
    
    /**
     * Add admin menu
     */
    public static function add_admin_menu() {
        // Content Blocks and Categories are now accessed through Spin Groups tab
        // No separate menu items needed
    }
    
    /**
     * Add meta boxes
     */
    public static function add_meta_boxes() {
        add_meta_box(
            'ml-content-block-info',
            'Content Block Information',
            array(__CLASS__, 'content_block_info_meta_box'),
            self::POST_TYPE,
            'side',
            'high'
        );
        
        add_meta_box(
            'ml-content-block-usage',
            'Usage Instructions',
            array(__CLASS__, 'content_block_usage_meta_box'),
            self::POST_TYPE,
            'side',
            'low'
        );
    }
    
    /**
     * Content block info meta box
     */
    public static function content_block_info_meta_box($post) {
        $categories = wp_get_post_terms($post->ID, self::TAXONOMY);
        $category_names = array();
        foreach ($categories as $cat) {
            $category_names[] = $cat->name;
        }
        
        echo '<p><strong>Assigned Categories:</strong></p>';
        if (!empty($category_names)) {
            echo '<ul>';
            foreach ($category_names as $cat_name) {
                echo '<li>' . esc_html($cat_name) . '</li>';
            }
            echo '</ul>';
            
            echo '<p><strong>Shortcode Usage:</strong></p>';
            foreach ($categories as $cat) {
                echo '<code>[ml-content cat="' . esc_attr($cat->slug) . '"]</code><br>';
            }
        } else {
            echo '<p><em>No categories assigned. Please assign at least one category to use this content block.</em></p>';
        }
    }
    
    /**
     * Content block usage meta box
     */
    public static function content_block_usage_meta_box($post) {
        ?>
        <p><strong>Available Variables:</strong></p>
        <ul>
            <li><code>{country}</code> - Current country name</li>
            <li><code>{county}</code> - Current county name</li>
            <li><code>{town}</code> - Current town name</li>
            <li><code>[venue]</code> - Spin group shortcodes</li>
        </ul>
        
        <p><strong>Content Features:</strong></p>
        <ul>
            <li>✅ <strong>Elementor editor support</strong></li>
            <li>✅ Gutenberg blocks supported</li>
            <li>✅ WordPress shortcodes work</li>
            <li>✅ Location variables processed</li>
            <li>✅ Spin groups integrated</li>
        </ul>
        
        <p><strong>Caching:</strong> Content is cached per page URL for performance.</p>
        <?php
    }
    
    /**
     * Save meta boxes
     */
    public static function save_meta_boxes($post_id) {
        // Add any custom meta field saving here if needed
        // Currently using WordPress native taxonomy system
    }
    
    /**
     * Add admin columns
     */
    public static function add_admin_columns($columns) {
        $new_columns = array();
        $new_columns['cb'] = $columns['cb'];
        $new_columns['title'] = $columns['title'];
        $new_columns['ml_categories'] = 'Categories';
        $new_columns['ml_shortcode'] = 'Shortcode';
        $new_columns['date'] = $columns['date'];
        
        return $new_columns;
    }
    
    /**
     * Populate admin columns
     */
    public static function populate_admin_columns($column, $post_id) {
        switch ($column) {
            case 'ml_categories':
                $categories = wp_get_post_terms($post_id, self::TAXONOMY);
                if (!empty($categories)) {
                    $cat_names = array();
                    foreach ($categories as $cat) {
                        $cat_names[] = '<span class="ml-category-tag">' . esc_html($cat->name) . '</span>';
                    }
                    echo implode(', ', $cat_names);
                } else {
                    echo '<em>No categories</em>';
                }
                break;
                
            case 'ml_shortcode':
                $categories = wp_get_post_terms($post_id, self::TAXONOMY);
                if (!empty($categories)) {
                    foreach ($categories as $cat) {
                        echo '<code style="background: #f0f0f0; padding: 2px 6px; border-radius: 3px; font-size: 11px;">[ml-content cat="' . esc_attr($cat->slug) . '"]</code><br>';
                    }
                } else {
                    echo '<em>Assign category first</em>';
                }
                break;
        }
    }
    
    /**
     * Get content statistics
     */
    public static function get_statistics() {
        $stats = array();
        
        // Get total content blocks
        $total_blocks = wp_count_posts(self::POST_TYPE);
        $stats['total_blocks'] = $total_blocks->publish;
        
        // Get categories and their counts
        $categories = get_terms(array(
            'taxonomy' => self::TAXONOMY,
            'hide_empty' => false
        ));
        
        $stats['categories'] = array();
        foreach ($categories as $category) {
            $stats['categories'][] = array(
                'name' => $category->name,
                'slug' => $category->slug,
                'count' => $category->count,
                'shortcode' => '[ml-content cat="' . $category->slug . '"]'
            );
        }
        
        return $stats;
    }
    
    /**
     * Clear content cache
     */
    public static function clear_cache($category = null) {
        global $wpdb;
        
        if ($category) {
            // Clear cache for specific category
            $wpdb->query(
                $wpdb->prepare(
                    "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s",
                    '_transient_ml_content_%' . $category . '%'
                )
            );
        } else {
            // Clear all content block cache
            $wpdb->query(
                "DELETE FROM {$wpdb->options} WHERE option_name LIKE '_transient_ml_content_%'"
            );
        }
    }
    
    /**
     * Elementor shortcode support
     */
    public static function elementor_shortcode_support() {
        // This ensures shortcodes are processed in Elementor frontend
        if (did_action('elementor/loaded')) {
            add_filter('elementor/frontend/the_content', 'do_shortcode');
            add_filter('widget_text', 'do_shortcode');
        }
    }
    
    /**
     * Force frontend shortcode processing for Elementor
     */
    public static function force_frontend_shortcode_processing() {
        // Only on frontend, not admin
        if (!is_admin() && !wp_doing_ajax()) {
            // Elementor-specific hooks only to avoid duplication
            add_filter('elementor/frontend/the_content', 'do_shortcode', 20);
            add_filter('elementor/widget/render_content', 'do_shortcode', 20);
            add_filter('elementor_pro/modules/dynamic_tags/tags/post-content/the_content', 'do_shortcode');
            
            // Widget content filters
            add_filter('widget_text', 'do_shortcode');
            add_filter('widget_content', 'do_shortcode');
        }
    }
    
    /**
     * Process shortcodes in Elementor widget content
     */
    public static function elementor_process_shortcodes($content, $widget) {
        // Force shortcode processing for all Elementor widgets
        if (has_shortcode($content, 'ml-content')) {
            $content = do_shortcode($content);
        }
        return $content;
    }
    
    /**
     * Force shortcode processing in Elementor
     */
    public static function elementor_force_shortcode_processing($widget_args) {
        if (isset($widget_args['before_widget'])) {
            add_filter('widget_text', 'do_shortcode');
        }
        return $widget_args;
    }
    
    /**
     * Add Elementor support for Content Blocks post type
     */
    private static function add_elementor_support() {
        // Check if Elementor is active
        if (!class_exists('\Elementor\Plugin')) {
            return;
        }
        
        // Add post type support for Elementor
        add_post_type_support(self::POST_TYPE, 'elementor');
        
        // Simple and reliable approach - add to Elementor's config
        add_action('elementor/init', function() {
            // Get Elementor's supported post types and add ours
            $supported_post_types = get_option('elementor_cpt_support', array('page', 'post'));
            if (!in_array(self::POST_TYPE, $supported_post_types)) {
                $supported_post_types[] = self::POST_TYPE;
                update_option('elementor_cpt_support', $supported_post_types);
            }
            
            // Register document type with Elementor
            \Elementor\Plugin::$instance->documents->register_document_type(
                self::POST_TYPE,
                \Elementor\Core\DocumentTypes\Post::get_class_full_name()
            );
        });
        
        // Ensure our post type appears in Elementor's settings
        add_filter('elementor/utils/get_public_post_types', function($post_types) {
            if (!isset($post_types[self::POST_TYPE])) {
                $post_types[self::POST_TYPE] = get_post_type_object(self::POST_TYPE);
            }
            return $post_types;
        });
        
        // Add "Edit with Elementor" button
        add_filter('page_row_actions', array(__CLASS__, 'add_elementor_edit_link'), 10, 2);
        add_filter('post_row_actions', array(__CLASS__, 'add_elementor_edit_link'), 10, 2);
        
        // Ensure Elementor loads properly for our post type
        add_action('admin_head', function() {
            // Force Elementor to recognize our post type in admin
            if (isset($_GET['post']) && isset($_GET['action']) && $_GET['action'] === 'elementor') {
                $post = get_post($_GET['post']);
                if ($post && $post->post_type === self::POST_TYPE) {
                    // Always ensure proper Elementor setup
                    update_post_meta($post->ID, '_elementor_edit_mode', 'builder');
                    update_post_meta($post->ID, '_elementor_template_type', 'wp-post');
                    if (defined('ELEMENTOR_VERSION')) {
                        update_post_meta($post->ID, '_elementor_version', ELEMENTOR_VERSION);
                    }
                    
                    // Ensure basic Elementor data exists
                    $elementor_data = get_post_meta($post->ID, '_elementor_data', true);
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
                                                    'editor' => $post->post_content ?: 'Start editing your content block here...',
                                                    '_element_id' => '',
                                                    '_css_classes' => ''
                                                )
                                            )
                                        )
                                    )
                                )
                            )
                        );
                        update_post_meta($post->ID, '_elementor_data', $basic_elementor_data);
                        
                        // Also ensure page settings exist
                        update_post_meta($post->ID, '_elementor_page_settings', array(
                            'post_status' => $post->post_status,
                            'post_title' => $post->post_title
                        ));
                        
                        // Ensure CSS meta exists
                        update_post_meta($post->ID, '_elementor_css', '');
                    }
                }
            }
        });
        
        // Fix Elementor JavaScript configuration for our post type
        add_action('elementor/editor/before_enqueue_scripts', function() {
            if (isset($_GET['post'])) {
                $post = get_post($_GET['post']);
                if ($post && $post->post_type === self::POST_TYPE) {
                    // Ensure Elementor recognizes this as a valid document
                    add_filter('elementor/editor/localize_settings', function($settings) use ($post) {
                        // Ensure settings is always an array
                        if (!is_array($settings)) {
                            $settings = array();
                        }
                        
                        // Set up proper document configuration
                        $settings['document'] = array(
                            'id' => $post->ID,
                            'type' => 'wp-post',
                            'remoteLibrary' => array(
                                'type' => 'page'
                            ),
                            'settings' => array(),
                            'elements' => array()
                        );
                        
                        // Ensure post type is recognized
                        if (!isset($settings['post_type_capabilities'])) {
                            $settings['post_type_capabilities'] = array();
                        }
                        $settings['post_type_capabilities'][self::POST_TYPE] = array(
                            'edit_posts' => true,
                            'edit_others_posts' => true,
                        );
                        
                        // Ensure all required settings exist and are objects/arrays
                        $required_settings = array(
                            'elements' => array(),
                            'schemes' => array(),
                            'controls' => array(),
                            'widgets' => array(),
                            'config' => array(),
                            'settings' => array()
                        );
                        
                        foreach ($required_settings as $key => $default_value) {
                            if (!isset($settings[$key]) || !is_array($settings[$key])) {
                                $settings[$key] = $default_value;
                            }
                        }
                        
                        return $settings;
                    });
                    
                    // Add JavaScript safety net to handle any remaining null/undefined issues
                    add_action('admin_footer', function() use ($post) {
                        if (isset($_GET['action']) && $_GET['action'] === 'elementor') {
                            ?>
                            <script>
                            // Safety net for Object.entries issues
                            (function() {
                                const originalObjectEntries = Object.entries;
                                Object.entries = function(obj) {
                                    if (obj === null || obj === undefined) {
                                        console.warn('Object.entries called with null/undefined, returning empty array');
                                        return [];
                                    }
                                    return originalObjectEntries.call(this, obj);
                                };
                            })();
                            </script>
                            <?php
                        }
                    });
                }
            }
        });
    }
    
    /**
     * Add "Edit with Elementor" link to post actions
     */
    public static function add_elementor_edit_link($actions, $post) {
        if ($post->post_type === self::POST_TYPE && class_exists('\Elementor\Plugin')) {
            $actions['edit_with_elementor'] = sprintf(
                '<a href="%s">%s</a>',
                admin_url('post.php?post=' . $post->ID . '&action=elementor'),
                __('Edit with Elementor')
            );
        }
        return $actions;
    }
    
    /**
     * Migration admin page
     */
    public static function migration_admin_page() {
        // Handle migration request
        if (isset($_POST['run_migration']) && wp_verify_nonce($_POST['migration_nonce'], 'ml_migration')) {
            $results = MultiLocations_ContentMigration::migrate_content();
            echo '<div class="notice notice-' . ($results['success'] ? 'success' : 'error') . '"><p>';
            if ($results['success']) {
                echo '<strong>🎉 Migration Successful!</strong><br>';
                echo 'Migrated ' . $results['migrated_categories'] . ' categories and ' . $results['migrated_posts'] . ' content blocks.';
            } else {
                echo '<strong>Migration Failed:</strong><br>' . implode('<br>', $results['errors']);
            }
            echo '</p></div>';
        }
        
        $status = MultiLocations_ContentMigration::get_migration_status();
        ?>
        <div class="wrap">
            <h1>🚀 Content Migration</h1>
            <p>Migrate your 39 SEO content pieces from wp-social-seo to the new multi-locations content blocks system.</p>
            
            <div class="card">
                <h2>Migration Status</h2>
                <table class="widefat">
                    <tr>
                        <td><strong>Source Content Available:</strong></td>
                        <td><?php echo $status['source_content_available'] ? '✅ Yes' : '❌ No'; ?></td>
                    </tr>
                    <tr>
                        <td><strong>Source Posts:</strong></td>
                        <td><?php echo $status['source_posts_count']; ?> posts</td>
                    </tr>
                    <tr>
                        <td><strong>Source Categories:</strong></td>
                        <td><?php echo $status['source_categories_count']; ?> categories</td>
                    </tr>
                    <tr>
                        <td><strong>Already Migrated:</strong></td>
                        <td><?php echo $status['target_posts_count']; ?> posts</td>
                    </tr>
                </table>
            </div>
            
            <?php if ($status['source_content_available'] && !$status['migration_completed']) : ?>
            <div class="card" style="border-left: 4px solid #00a32a;">
                <h2>🎉 Ready for the Big Migration!</h2>
                <p>Found <strong style="color: #00a32a;"><?php echo $status['source_posts_count']; ?> content blocks</strong> in <strong style="color: #00a32a;"><?php echo $status['source_categories_count']; ?> categories</strong> ready to migrate:</p>
                <ul>
                    <li><strong>footer</strong> - Footer content variations</li>
                    <li><strong>reviews</strong> - Customer review content</li>
                    <li><strong>addons</strong> - Service addon descriptions</li>
                    <li><strong>And <?php echo max(0, $status['source_categories_count'] - 3); ?> more categories!</strong></li>
                </ul>
                
                <form method="post" action="" style="margin-top: 20px;">
                    <?php wp_nonce_field('ml_migration', 'migration_nonce'); ?>
                    <p>
                        <input type="submit" name="run_migration" class="button button-primary button-large" 
                               value="🚀 MIGRATE ALL CONTENT NOW!" 
                               style="padding: 15px 30px; font-size: 16px;"
                               onclick="return confirm('This will migrate all 39 content pieces from wp-social-seo. Ready for the big reveal?')">
                    </p>
                </form>
            </div>
            <?php endif; ?>
            
            <?php if ($status['migration_completed']) : ?>
            <div class="card" style="border-left: 4px solid #00a32a; background: #f0fff0;">
                <h2>✅ Migration Complete!</h2>
                <p><strong>Success!</strong> All content has been migrated to the new system!</p>
                <p>You can now use <code>[ml-content cat="footer"]</code> shortcodes with full Elementor support!</p>
            </div>
            <?php endif; ?>
        </div>
        <?php
    }
}

// Initialize the content blocks system
MultiLocations_ContentBlocks::init();