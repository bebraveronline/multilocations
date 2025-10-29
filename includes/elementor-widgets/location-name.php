<?php
/**
 * Location Name Widget for Elementor
 * 
 * Displays the current location name (town/county/country) with styling options
 * Perfect for location-specific content and wedding photography blog posts
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Location Name Widget Class
 */
class ML_Location_Name_Widget extends \Elementor\Widget_Base {
    
    /**
     * Get widget name
     */
    public function get_name() {
        return 'ml_location_name';
    }
    
    /**
     * Get widget title
     */
    public function get_title() {
        return __('Location Name', 'multi-locations');
    }
    
    /**
     * Get widget icon
     */
    public function get_icon() {
        return 'eicon-map-pin';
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
        return ['location', 'town', 'county', 'country', 'name', 'multi-locations'];
    }
    
    /**
     * Register widget controls
     */
    protected function register_controls() {
        
        // Content Section
        $this->start_controls_section(
            'content_section',
            [
                'label' => __('Location Settings', 'multi-locations'),
                'tab' => MultiLocations_Elementor_Widgets::TAB_MULTI_LOCATIONS,
            ]
        );
        
        $this->add_control(
            'location_type',
            [
                'label' => __('Location Type', 'multi-locations'),
                'type' => \Elementor\Controls_Manager::SELECT,
                'default' => 'town',
                'options' => [
                    'town' => __('Town', 'multi-locations'),
                    'county' => __('County', 'multi-locations'),
                    'country' => __('Country', 'multi-locations'),
                ],
                'description' => __('Choose which location level to display', 'multi-locations'),
            ]
        );
        
        $this->add_control(
            'fallback_text',
            [
                'label' => __('Fallback Text', 'multi-locations'),
                'type' => \Elementor\Controls_Manager::TEXT,
                'default' => __('Location', 'multi-locations'),
                'placeholder' => __('Text to show when no location is detected', 'multi-locations'),
                'description' => __('Displayed on main domain or when location cannot be determined', 'multi-locations'),
            ]
        );
        
        $this->add_control(
            'html_tag',
            [
                'label' => __('HTML Tag', 'multi-locations'),
                'type' => \Elementor\Controls_Manager::SELECT,
                'default' => 'h2',
                'options' => [
                    'h1' => 'H1',
                    'h2' => 'H2',
                    'h3' => 'H3',
                    'h4' => 'H4',
                    'h5' => 'H5',
                    'h6' => 'H6',
                    'p' => 'p',
                    'span' => 'span',
                    'div' => 'div',
                ],
            ]
        );
        
        $this->add_responsive_control(
            'align',
            [
                'label' => __('Alignment', 'multi-locations'),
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
                ],
                'default' => 'left',
                'selectors' => [
                    '{{WRAPPER}} .ml-location-name' => 'text-align: {{VALUE}};',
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
                'name' => 'typography',
                'selector' => '{{WRAPPER}} .ml-location-name',
            ]
        );
        
        $this->add_control(
            'text_color',
            [
                'label' => __('Text Color', 'multi-locations'),
                'type' => \Elementor\Controls_Manager::COLOR,
                'default' => '',
                'selectors' => [
                    '{{WRAPPER}} .ml-location-name' => 'color: {{VALUE}};',
                ],
            ]
        );
        
        $this->add_group_control(
            \Elementor\Group_Control_Text_Shadow::get_type(),
            [
                'name' => 'text_shadow',
                'selector' => '{{WRAPPER}} .ml-location-name',
            ]
        );
        
        $this->add_responsive_control(
            'margin',
            [
                'label' => __('Margin', 'multi-locations'),
                'type' => \Elementor\Controls_Manager::DIMENSIONS,
                'size_units' => ['px', '%', 'em'],
                'selectors' => [
                    '{{WRAPPER}} .ml-location-name' => 'margin: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
                ],
            ]
        );
        
        $this->add_responsive_control(
            'padding',
            [
                'label' => __('Padding', 'multi-locations'),
                'type' => \Elementor\Controls_Manager::DIMENSIONS,
                'size_units' => ['px', '%', 'em'],
                'selectors' => [
                    '{{WRAPPER}} .ml-location-name' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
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
        
        // Get location data
        $location_text = $this->get_location_text($settings['location_type'], $settings['fallback_text']);
        
        // Sanitize HTML tag
        $html_tag = sanitize_text_field($settings['html_tag']);
        $allowed_tags = ['h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'p', 'span', 'div'];
        if (!in_array($html_tag, $allowed_tags)) {
            $html_tag = 'h2';
        }
        
        // Output the location name
        echo sprintf(
            '<%1$s class="ml-location-name">%2$s</%1$s>',
            $html_tag,
            esc_html($location_text)
        );
    }
    
    /**
     * Render widget output in the editor (same as frontend for now)
     */
    protected function content_template() {
        ?>
        <#
        var locationText = '{{ settings.fallback_text }}';
        var htmlTag = settings.html_tag || 'h2';
        
        // In editor, show fallback text or preview
        if (settings.location_type === 'town') {
            locationText = 'Belfast'; // Preview example
        } else if (settings.location_type === 'county') {
            locationText = 'Antrim'; // Preview example
        } else if (settings.location_type === 'country') {
            locationText = 'Northern Ireland'; // Preview example
        }
        #>
        <{{{ htmlTag }}} class="ml-location-name">{{{ locationText }}}</{{{ htmlTag }}}>
        <?php
    }
    
    /**
     * Get location text based on type and current context
     */
    private function get_location_text($type, $fallback) {
        global $ml_current_location, $wpdb;
        
        // Check if location tables exist before proceeding
        $tables_exist = $this->check_location_tables_exist();
        if (!$tables_exist) {
            return $fallback;
        }
        
        // If no location context, return fallback
        if (!$ml_current_location || !isset($ml_current_location['town_name'])) {
            return $fallback;
        }
        
        switch ($type) {
            case 'town':
                return $ml_current_location['town_name'];
                
            case 'county':
                // Get county name from database
                if (isset($ml_current_location['county_id'])) {
                    $county_name = $wpdb->get_var($wpdb->prepare(
                        "SELECT county_name FROM {$wpdb->prefix}mlocation_county WHERE id = %d",
                        $ml_current_location['county_id']
                    ));
                    return $county_name ?: $fallback;
                }
                
                // Fallback: query by town name
                $county_name = $wpdb->get_var($wpdb->prepare(
                    "SELECT c.county_name 
                     FROM {$wpdb->prefix}mlocation_county c
                     INNER JOIN {$wpdb->prefix}mlocation_town t ON c.id = t.county_id
                     WHERE t.town_name = %s",
                    $ml_current_location['town_name']
                ));
                return $county_name ?: $fallback;
                
            case 'country':
                // Get country name - for now return a default since we're focused on UK
                // This can be enhanced when country data is available
                return 'Northern Ireland';
                
            default:
                return $fallback;
        }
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
}