<?php
/**
 * Content Block Widget for Elementor
 * 
 * Displays location-specific content blocks with dropdown selection
 * Integrates with existing content system and provides live preview
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Content Block Widget Class
 */
class ML_Content_Block_Widget extends \Elementor\Widget_Base {
    
    /**
     * Get widget name
     */
    public function get_name() {
        return 'ml_content_block';
    }
    
    /**
     * Get widget title
     */
    public function get_title() {
        return __('Content Block', 'multi-locations');
    }
    
    /**
     * Get widget icon
     */
    public function get_icon() {
        return 'eicon-text-area';
    }
    
    /**
     * Get widget categories
     */
    public function get_categories() {
        return ['multi-locations'];
    }
    
    /**
     * Get widget keywords for search
     */
    public function get_keywords() {
        return ['content', 'block', 'template', 'location', 'multi-locations'];
    }
    
    /**
     * Register widget controls
     */
    protected function register_controls() {
        
        // Content Section
        $this->start_controls_section(
            'content_section',
            [
                'label' => __('Content Selection', 'multi-locations'),
                'tab' => MultiLocations_Elementor_Widgets::TAB_MULTI_LOCATIONS,
            ]
        );
        
        $this->add_control(
            'content_category',
            [
                'label' => __('Content Category', 'multi-locations'),
                'type' => \Elementor\Controls_Manager::SELECT,
                'default' => 'wedding_services',
                'options' => $this->get_content_categories(),
                'description' => __('Choose which type of content to display', 'multi-locations'),
            ]
        );
        
        $this->add_control(
            'content_template',
            [
                'label' => __('Content Template', 'multi-locations'),
                'type' => \Elementor\Controls_Manager::SELECT2,
                'default' => '',
                'options' => $this->get_content_templates(),
                'description' => __('Select specific content template or leave empty for automatic selection', 'multi-locations'),
                'label_block' => true,
            ]
        );
        
        $this->add_control(
            'fallback_content',
            [
                'label' => __('Fallback Content', 'multi-locations'),
                'type' => \Elementor\Controls_Manager::WYSIWYG,
                'default' => __('Default content when no location-specific content is available.', 'multi-locations'),
                'description' => __('Content to display when no location-specific template is found', 'multi-locations'),
            ]
        );
        
        $this->add_control(
            'enable_spin_text',
            [
                'label' => __('Enable Spin Text', 'multi-locations'),
                'type' => \Elementor\Controls_Manager::SWITCHER,
                'label_on' => __('Yes', 'multi-locations'),
                'label_off' => __('No', 'multi-locations'),
                'return_value' => 'yes',
                'default' => 'no',
                'description' => __('Process {spin|text|variations} in content', 'multi-locations'),
            ]
        );
        
        $this->end_controls_section();
        
        // Display Options Section
        $this->start_controls_section(
            'display_section',
            [
                'label' => __('Display Options', 'multi-locations'),
                'tab' => MultiLocations_Elementor_Widgets::TAB_MULTI_LOCATIONS,
            ]
        );
        
        $this->add_control(
            'show_location_context',
            [
                'label' => __('Show Location Context', 'multi-locations'),
                'type' => \Elementor\Controls_Manager::SWITCHER,
                'label_on' => __('Yes', 'multi-locations'),
                'label_off' => __('No', 'multi-locations'),
                'return_value' => 'yes',
                'default' => 'yes',
                'description' => __('Display which location this content is for', 'multi-locations'),
            ]
        );
        
        $this->add_responsive_control(
            'text_align',
            [
                'label' => __('Text Alignment', 'multi-locations'),
                'type' => \Elementor\Controls_Manager::CHOOSE,
                'options' => [
                    'left' => [
                        'title' => __('Left', 'multi-locations'),
                        'icon' => 'eicon-text-align-left',
                    ],
                    'center' => [
                        'title' => __('Center', 'multi-locations'),
                        'icon' => 'eicon-text-align-center',
                    ],
                    'right' => [
                        'title' => __('Right', 'multi-locations'),
                        'icon' => 'eicon-text-align-right',
                    ],
                    'justify' => [
                        'title' => __('Justified', 'multi-locations'),
                        'icon' => 'eicon-text-align-justify',
                    ],
                ],
                'default' => 'left',
                'selectors' => [
                    '{{WRAPPER}} .ml-content-block' => 'text-align: {{VALUE}};',
                ],
            ]
        );
        
        $this->end_controls_section();
        
        // Style Section
        $this->start_controls_section(
            'style_section',
            [
                'label' => __('Style', 'multi-locations'),
                'tab' => \Elementor\Controls_Manager::TAB_STYLE,
            ]
        );
        
        $this->add_group_control(
            \Elementor\Group_Control_Typography::get_type(),
            [
                'name' => 'content_typography',
                'selector' => '{{WRAPPER}} .ml-content-block',
            ]
        );
        
        $this->add_control(
            'content_color',
            [
                'label' => __('Text Color', 'multi-locations'),
                'type' => \Elementor\Controls_Manager::COLOR,
                'selectors' => [
                    '{{WRAPPER}} .ml-content-block' => 'color: {{VALUE}};',
                ],
            ]
        );
        
        $this->add_group_control(
            \Elementor\Group_Control_Background::get_type(),
            [
                'name' => 'content_background',
                'selector' => '{{WRAPPER}} .ml-content-block',
            ]
        );
        
        $this->add_group_control(
            \Elementor\Group_Control_Border::get_type(),
            [
                'name' => 'content_border',
                'selector' => '{{WRAPPER}} .ml-content-block',
            ]
        );
        
        $this->add_responsive_control(
            'content_border_radius',
            [
                'label' => __('Border Radius', 'multi-locations'),
                'type' => \Elementor\Controls_Manager::DIMENSIONS,
                'size_units' => ['px', '%'],
                'selectors' => [
                    '{{WRAPPER}} .ml-content-block' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
                ],
            ]
        );
        
        $this->add_responsive_control(
            'content_padding',
            [
                'label' => __('Padding', 'multi-locations'),
                'type' => \Elementor\Controls_Manager::DIMENSIONS,
                'size_units' => ['px', '%', 'em'],
                'selectors' => [
                    '{{WRAPPER}} .ml-content-block' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
                ],
            ]
        );
        
        $this->add_responsive_control(
            'content_margin',
            [
                'label' => __('Margin', 'multi-locations'),
                'type' => \Elementor\Controls_Manager::DIMENSIONS,
                'size_units' => ['px', '%', 'em'],
                'selectors' => [
                    '{{WRAPPER}} .ml-content-block' => 'margin: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
                ],
            ]
        );
        
        $this->end_controls_section();
        
        // Location Context Style Section
        $this->start_controls_section(
            'location_context_style',
            [
                'label' => __('Location Context Style', 'multi-locations'),
                'tab' => \Elementor\Controls_Manager::TAB_STYLE,
                'condition' => [
                    'show_location_context' => 'yes',
                ],
            ]
        );
        
        $this->add_group_control(
            \Elementor\Group_Control_Typography::get_type(),
            [
                'name' => 'context_typography',
                'selector' => '{{WRAPPER}} .ml-location-context',
            ]
        );
        
        $this->add_control(
            'context_color',
            [
                'label' => __('Context Color', 'multi-locations'),
                'type' => \Elementor\Controls_Manager::COLOR,
                'selectors' => [
                    '{{WRAPPER}} .ml-location-context' => 'color: {{VALUE}};',
                ],
            ]
        );
        
        $this->end_controls_section();
    }
    
    /**
     * Render widget output on the frontend
     */
    protected function render() {
        $settings = $this->get_settings_for_display();
        
        // Get content based on settings and current location
        $content_data = $this->get_content_data($settings);
        
        echo '<div class="ml-content-block-wrapper">';
        
        // Show location context if enabled
        if ($settings['show_location_context'] === 'yes' && !empty($content_data['location_context'])) {
            echo '<div class="ml-location-context">' . esc_html($content_data['location_context']) . '</div>';
        }
        
        // Output the content
        echo '<div class="ml-content-block">';
        echo $this->process_content($content_data['content'], $settings);
        echo '</div>';
        
        echo '</div>';
    }
    
    /**
     * Render widget output in the editor
     */
    protected function content_template() {
        ?>
        <# 
        var contentPreview = 'Loading content preview...';
        if (settings.content_category === 'wedding_services') {
            contentPreview = 'Wedding Services in Belfast<br><br>Professional wedding photography capturing your special moments throughout Belfast and the surrounding areas. Our experienced team knows all the best locations for stunning wedding photos.';
        } else if (settings.content_category === 'venue_showcase') {
            contentPreview = 'Featured Venues in Belfast<br><br>From historic castles to modern hotels, Belfast offers incredible wedding venues. Discover the perfect setting for your special day.';
        } else if (settings.content_category === 'local_tips') {
            contentPreview = 'Local Wedding Tips for Belfast<br><br>Planning a wedding in Belfast? Here are insider tips to make your day perfect, from the best suppliers to hidden gem locations.';
        }
        
        if (settings.fallback_content && settings.fallback_content.trim() !== '') {
            contentPreview = settings.fallback_content;
        }
        #>
        
        <div class="ml-content-block-wrapper">
            <# if (settings.show_location_context === 'yes') { #>
                <div class="ml-location-context">Content for: Belfast (Preview)</div>
            <# } #>
            <div class="ml-content-block">{{{ contentPreview }}}</div>
        </div>
        <?php
    }
    
    /**
     * Get available content categories
     */
    private function get_content_categories() {
        return [
            'wedding_services' => __('Wedding Services', 'multi-locations'),
            'venue_showcase' => __('Venue Showcase', 'multi-locations'),
            'local_tips' => __('Local Tips & Advice', 'multi-locations'),
            'photographer_intro' => __('Photographer Introduction', 'multi-locations'),
            'pricing_info' => __('Pricing Information', 'multi-locations'),
            'portfolio_highlights' => __('Portfolio Highlights', 'multi-locations'),
            'testimonials' => __('Client Testimonials', 'multi-locations'),
            'contact_info' => __('Contact Information', 'multi-locations'),
        ];
    }
    
    /**
     * Get available content templates
     */
    private function get_content_templates() {
        global $wpdb;
        
        $templates = [];
        
        // Get template_content posts
        $results = $wpdb->get_results(
            "SELECT ID, post_title, post_name 
             FROM {$wpdb->posts} 
             WHERE post_type = 'template_content' 
             AND post_status = 'publish'
             ORDER BY post_title ASC"
        );
        
        $templates[''] = __('Auto-select based on category', 'multi-locations');
        
        foreach ($results as $template) {
            $templates[$template->ID] = $template->post_title;
        }
        
        return $templates;
    }
    
    /**
     * Get content data based on current location and settings
     */
    private function get_content_data($settings) {
        global $ml_current_location, $wpdb;
        
        $data = [
            'content' => $settings['fallback_content'],
            'location_context' => '',
        ];
        
        // Check if location tables exist before proceeding
        $tables_exist = $this->check_location_tables_exist();
        if (!$tables_exist) {
            // Return fallback content if location system isn't set up yet
            return $data;
        }
        
        // If we have location context
        if ($ml_current_location && !empty($ml_current_location['town_name'])) {
            $data['location_context'] = sprintf(
                __('Content for: %s', 'multi-locations'),
                $ml_current_location['town_name']
            );
            
            // Try to get location-specific content
            $location_content = $this->get_location_specific_content($settings, $ml_current_location);
            if (!empty($location_content)) {
                $data['content'] = $location_content;
            }
        }
        
        return $data;
    }
    
    /**
     * Check if location database tables exist
     */
    private function check_location_tables_exist() {
        global $wpdb;
        
        try {
            $counties_table = $wpdb->get_var("SHOW TABLES LIKE '{$wpdb->prefix}mlocation_county'");
            $towns_table = $wpdb->get_var("SHOW TABLES LIKE '{$wpdb->prefix}mlocation_town'");
            
            return !empty($counties_table) && !empty($towns_table);
        } catch (Exception $e) {
            return false;
        }
    }
    
    /**
     * Get location-specific content
     */
    private function get_location_specific_content($settings, $location) {
        global $wpdb;
        
        // If specific template is selected, use that
        if (!empty($settings['content_template'])) {
            $template_id = intval($settings['content_template']);
            $content = get_post_field('post_content', $template_id);
            if ($content) {
                return $content;
            }
        }
        
        // Auto-select based on category and location
        $category_slug = $this->get_category_slug($settings['content_category']);
        
        // Look for content matching category and location
        $content = $wpdb->get_var($wpdb->prepare(
            "SELECT p.post_content 
             FROM {$wpdb->posts} p
             WHERE p.post_type = 'template_content'
             AND p.post_status = 'publish'
             AND p.post_name LIKE %s
             LIMIT 1",
            '%' . $category_slug . '%'
        ));
        
        return $content ?: '';
    }
    
    /**
     * Get category slug for content matching
     */
    private function get_category_slug($category) {
        $slugs = [
            'wedding_services' => 'wedding-services',
            'venue_showcase' => 'venue-showcase',
            'local_tips' => 'local-tips',
            'photographer_intro' => 'photographer-intro',
            'pricing_info' => 'pricing-info',
            'portfolio_highlights' => 'portfolio-highlights',
            'testimonials' => 'testimonials',
            'contact_info' => 'contact-info',
        ];
        
        return isset($slugs[$category]) ? $slugs[$category] : $category;
    }
    
    /**
     * Process content with spin text and location variables
     */
    private function process_content($content, $settings) {
        // Process spin text if enabled
        if ($settings['enable_spin_text'] === 'yes') {
            $content = $this->process_spin_text($content);
        }
        
        // Process location variables
        $content = $this->process_location_variables($content);
        
        // Apply WordPress content filters
        $content = apply_filters('the_content', $content);
        
        return $content;
    }
    
    /**
     * Process spin text {option1|option2|option3}
     */
    private function process_spin_text($content) {
        return preg_replace_callback(
            '/\{([^}]+)\}/',
            function($matches) {
                $options = explode('|', $matches[1]);
                return $options[array_rand($options)];
            },
            $content
        );
    }
    
    /**
     * Process location variables {{town_name}}, {{county_name}}, etc.
     */
    private function process_location_variables($content) {
        global $ml_current_location, $wpdb;
        
        if (!$ml_current_location) {
            return $content;
        }
        
        // Replace town name
        if (isset($ml_current_location['town_name'])) {
            $content = str_replace('{{town_name}}', $ml_current_location['town_name'], $content);
        }
        
        // Replace county name (if available)
        if (isset($ml_current_location['county_id'])) {
            $county_name = $wpdb->get_var($wpdb->prepare(
                "SELECT county_name FROM {$wpdb->prefix}mlocation_county WHERE id = %d",
                $ml_current_location['county_id']
            ));
            if ($county_name) {
                $content = str_replace('{{county_name}}', $county_name, $content);
            }
        }
        
        // Replace country name
        $content = str_replace('{{country_name}}', 'Northern Ireland', $content);
        
        return $content;
    }
}