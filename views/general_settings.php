<style type="text/css">
    .form label{width:200px;display: inline-block;}
    .success_message{
    	background-color: #125B04;
    	color:#fff;
    	border: 1px solid #fff;
    	border-radius: 5px;
    	padding:10px;
    	width:40%;
    	margin-bottom:20px;
    }
    .location_install .location_box{
        width: 45%;
        display: inline-block;
        margin:20px 20px 20px 20px;
        background-color: #F6FFF7;
        padding-top:10px;
        padding-left:10px;
        padding-bottom:10px;
    }
    .location_install .location_detail {
        display: inline-block;
        width:60%;
    }
    .location_install .location_action {
        display: inline-block;
        vertical-align: top;
        padding-top:25px;   
        margin-left:15px;
    }
</style>
<div class="wrap">
    <h1><?php _e('Multi Locations', 'cqp'); ?></h1>
    
    <?php
    $active_tab = $_GET['tab'] ?? 'settings';
    ?>
    
    <h2 class="nav-tab-wrapper">
        <a href="<?php echo admin_url('admin.php?page=location-settings&tab=settings'); ?>" class="nav-tab <?php echo ($active_tab == 'settings') ? 'nav-tab-active' : ''; ?>">
            <?php _e('General Settings', 'cqp'); ?>
        </a>
        <a href="<?php echo admin_url('admin.php?page=location-settings&tab=stats'); ?>" class="nav-tab <?php echo ($active_tab == 'stats') ? 'nav-tab-active' : ''; ?>">
            <?php _e('Traffic Stats', 'cqp'); ?>
        </a>
        <a href="<?php echo admin_url('admin.php?page=location-settings&tab=bots'); ?>" class="nav-tab <?php echo ($active_tab == 'bots') ? 'nav-tab-active' : ''; ?>">
            <?php _e('Bot Blocking', 'cqp'); ?>
        </a>
        <a href="<?php echo admin_url('admin.php?page=location-settings&tab=cache'); ?>" class="nav-tab <?php echo ($active_tab == 'cache') ? 'nav-tab-active' : ''; ?>">
            <?php _e('Cache Management', 'cqp'); ?>
        </a>
        <a href="<?php echo admin_url('admin.php?page=location-settings&tab=spin-groups'); ?>" class="nav-tab <?php echo ($active_tab == 'spin-groups') ? 'nav-tab-active' : ''; ?>">
            <?php _e('Spin Groups', 'cqp'); ?>
        </a>
        <a href="<?php echo admin_url('admin.php?page=location-settings&tab=locations'); ?>" class="nav-tab <?php echo ($active_tab == 'locations') ? 'nav-tab-active' : ''; ?>">
            <?php _e('Manage Locations', 'cqp'); ?>
        </a>
        <a href="<?php echo admin_url('admin.php?page=location-settings&tab=api-keys'); ?>" class="nav-tab <?php echo ($active_tab == 'api-keys') ? 'nav-tab-active' : ''; ?>">
            <?php _e('API Keys', 'cqp'); ?>
        </a>
        <?php 
        // Only show Manage Pages tab when page mode is active
        if (!class_exists('MultiLocations_UrlGeneratorFactory')) {
            require_once plugin_dir_path(__FILE__) . '../includes/url-generator-factory.php';
        }
        $current_mode = MultiLocations_UrlGeneratorFactory::get_current_mode();
        if ($current_mode === 'page'): 
        ?>
        <a href="<?php echo admin_url('edit.php?post_type=template_content'); ?>" class="nav-tab">
            <?php _e('Manage Pages', 'cqp'); ?>
        </a>
        <?php endif; ?>
    </h2>
    
    <?php if ($active_tab == 'settings'): ?>
        <!-- General Settings Tab Content -->
        <?php 
        $sub_tab = $_GET['subtab'] ?? 'general';
        ?>
        <h3 class="nav-tab-wrapper" style="font-size: 14px; margin-bottom: 20px;">
            <a href="<?php echo admin_url('admin.php?page=location-settings&tab=settings&subtab=general'); ?>" class="nav-tab <?php echo ($sub_tab == 'general') ? 'nav-tab-active' : ''; ?>">
                General Settings
            </a>
            <a href="<?php echo admin_url('admin.php?page=location-settings&tab=settings&subtab=geolocation-fix'); ?>" class="nav-tab <?php echo ($sub_tab == 'geolocation-fix') ? 'nav-tab-active' : ''; ?>">
                Geolocation Fix
            </a>
            <a href="<?php echo admin_url('admin.php?page=location-settings&tab=settings&subtab=migration'); ?>" class="nav-tab <?php echo ($sub_tab == 'migration') ? 'nav-tab-active' : ''; ?>">
                Migration
            </a>
            <a href="<?php echo admin_url('admin.php?page=location-settings&tab=settings&subtab=error-logs'); ?>" class="nav-tab <?php echo ($sub_tab == 'error-logs') ? 'nav-tab-active' : ''; ?>">
                Error Logs
            </a>
        </h3>
        
        <?php if ($sub_tab == 'general'): ?>
            <?php echo MultiLocations_View::render('admin_settings', $data ?? array()); ?>
        <?php elseif ($sub_tab == 'geolocation-fix'): ?>
            <?php 
            // Handle geocoding cron cleanup
            if (isset($_POST['fix_geocoding_crons']) && wp_verify_nonce($_POST['geocoding_fix_nonce'], 'ml_geocoding_fix')) {
                $admin = $data['admin'] ?? null;
                if ($admin) {
                    $results = $admin->fix_geocoding_crons();
                    if ($results['events_removed'] > 0 || $results['cron_entries_cleaned'] > 0) {
                        echo '<div class="notice notice-success"><p><strong>🚨 Geocoding Fix Applied Successfully!</strong><br>';
                        echo 'Removed ' . $results['events_removed'] . ' scheduled events and cleaned ' . $results['cron_entries_cleaned'] . ' cron entries.</p></div>';
                    } else {
                        echo '<div class="notice notice-info"><p><strong>✅ No Geocoding Issues Found</strong><br>Your site is already clean of problematic geocoding cron jobs.</p></div>';
                    }
                }
            }
            ?>
            <?php echo MultiLocations_View::render('geolocation_fix', $data ?? array()); ?>
        <?php elseif ($sub_tab == 'migration'): ?>
            <div class="wrap">
                <?php 
                // Ensure migration classes are loaded
                if (!class_exists('MultiLocations_TablesMigration')) {
                    require_once plugin_dir_path(__FILE__) . '../includes/tables-migration.php';
                }
                if (!class_exists('MultiLocations_ContentMigration')) {
                    require_once plugin_dir_path(__FILE__) . '../includes/content-migration.php';
                }
                if (!class_exists('MultiLocations_MigrationFix')) {
                    require_once plugin_dir_path(__FILE__) . '../includes/migration-fix.php';
                }
                
                // Include migration functionality
                if (function_exists('ml_migration_admin_page')) {
                    ml_migration_admin_page();
                } else {
                    echo '<div class="notice notice-error"><p><strong>Migration Error:</strong> Migration functionality not available. Please check that all migration files are properly loaded.</p></div>';
                    echo '<p>Expected function: <code>ml_migration_admin_page()</code></p>';
                    echo '<p>Function exists: ' . (function_exists('ml_migration_admin_page') ? 'Yes' : 'No') . '</p>';
                    echo '<p>Classes available:</p>';
                    echo '<ul>';
                    echo '<li>MultiLocations_TablesMigration: ' . (class_exists('MultiLocations_TablesMigration') ? 'Yes' : 'No') . '</li>';
                    echo '<li>MultiLocations_ContentMigration: ' . (class_exists('MultiLocations_ContentMigration') ? 'Yes' : 'No') . '</li>';
                    echo '<li>MultiLocations_MigrationFix: ' . (class_exists('MultiLocations_MigrationFix') ? 'Yes' : 'No') . '</li>';
                    echo '</ul>';
                }
                ?>
            </div>
        <?php elseif ($sub_tab == 'error-logs'): ?>
            <?php
            // Check if logger class exists
            if (!class_exists('MultiLocations_Logger')) {
                echo '<div class="notice notice-error"><p>Error: Logger class not available</p></div>';
                return;
            }
            
            // Get logger instance and prepare data for error logs view
            $logger = MultiLocations_Logger::get_instance();
            $error_logs_data = array(
                'logging_enabled' => $logger->is_logging_enabled(),
                'log_stats' => $logger->get_log_stats(),
                'admin_nonce' => wp_create_nonce('ml_admin_nonce')
            );
            
            echo MultiLocations_View::render('error_logs', $error_logs_data);
            ?>
        <?php endif; ?>
        
    <?php elseif ($active_tab == 'stats'): ?>
        <!-- Traffic Stats Tab Content -->
        <?php echo MultiLocations_View::render('traffic_statistics', $data ?? array()); ?>
        
    <?php elseif ($active_tab == 'bots'): ?>
        <!-- Bot Blocking Tab Content -->
        <?php echo MultiLocations_View::render('bot_blocking', $data ?? array()); ?>
        
    <?php elseif ($active_tab == 'cache'): ?>
        <!-- Cache Management Tab Content -->
        <?php echo MultiLocations_View::render('cache_management', $data ?? array()); ?>
        
    <?php elseif ($active_tab == 'locations'): ?>
        <!-- Manage Locations Tab Content -->
        <?php echo MultiLocations_View::render('locations_management', $data ?? array()); ?>
        
    <?php elseif ($active_tab == 'spin-groups'): ?>
        <!-- Spin Groups Tab Content -->
        <?php 
        $spin_sub_tab = $_GET['subtab'] ?? 'quick-spin';
        ?>
        <h3 class="nav-tab-wrapper" style="font-size: 14px; margin-bottom: 20px;">
            <a href="<?php echo admin_url('admin.php?page=location-settings&tab=spin-groups&subtab=quick-spin'); ?>" class="nav-tab <?php echo ($spin_sub_tab == 'quick-spin') ? 'nav-tab-active' : ''; ?>">
                Quick Spin
            </a>
            <a href="<?php echo admin_url('admin.php?page=location-settings&tab=spin-groups&subtab=word-variations'); ?>" class="nav-tab <?php echo ($spin_sub_tab == 'word-variations') ? 'nav-tab-active' : ''; ?>">
                Word Variations
            </a>
            <a href="<?php echo admin_url('admin.php?page=location-settings&tab=spin-groups&subtab=image-sets'); ?>" class="nav-tab <?php echo ($spin_sub_tab == 'image-sets') ? 'nav-tab-active' : ''; ?>">
                Image Sets
            </a>
            <a href="<?php echo admin_url('admin.php?page=location-settings&tab=spin-groups&subtab=blocks'); ?>" class="nav-tab <?php echo ($spin_sub_tab == 'blocks') ? 'nav-tab-active' : ''; ?>">
                Content Blocks
            </a>
            <a href="<?php echo admin_url('admin.php?page=location-settings&tab=spin-groups&subtab=categories'); ?>" class="nav-tab <?php echo ($spin_sub_tab == 'categories') ? 'nav-tab-active' : ''; ?>">
                Categories
            </a>
        </h3>
        
        <?php if ($spin_sub_tab == 'quick-spin'): ?>
            <?php echo MultiLocations_View::render('spin_groups_management', $data ?? array()); ?>
        <?php elseif ($spin_sub_tab == 'word-variations'): ?>
            <?php echo MultiLocations_View::render('word_variations_management', $data ?? array()); ?>
        <?php elseif ($spin_sub_tab == 'image-sets'): ?>
            <?php echo MultiLocations_View::render('image_sets_management', $data ?? array()); ?>
        <?php elseif ($spin_sub_tab == 'blocks'): ?>
            <div class="wrap">
                <h1>Content Blocks</h1>
                <p>Manage your content blocks for dynamic content generation.</p>
                <p><a href="<?php echo admin_url('edit.php?post_type=ml_content_block'); ?>" class="button button-primary">Manage Content Blocks</a></p>
                
                <h3>Recent Content Blocks</h3>
                <?php
                $recent_blocks = get_posts(array(
                    'post_type' => 'ml_content_block',
                    'posts_per_page' => 5,
                    'post_status' => 'publish'
                ));
                
                if ($recent_blocks) {
                    echo '<ul>';
                    foreach ($recent_blocks as $block) {
                        $categories = wp_get_post_terms($block->ID, 'ml_content_category');
                        $cat_names = array();
                        foreach ($categories as $cat) {
                            $cat_names[] = $cat->name;
                        }
                        echo '<li>';
                        echo '<strong>' . esc_html($block->post_title) . '</strong>';
                        if (!empty($cat_names)) {
                            echo ' - Categories: ' . implode(', ', $cat_names);
                        }
                        echo ' <a href="' . get_edit_post_link($block->ID) . '">Edit</a>';
                        echo '</li>';
                    }
                    echo '</ul>';
                } else {
                    echo '<p>No content blocks found. <a href="' . admin_url('post-new.php?post_type=ml_content_block') . '">Create your first content block</a>.</p>';
                }
                ?>
            </div>
        <?php elseif ($spin_sub_tab == 'categories'): ?>
            <div class="wrap">
                <h1>Content Categories</h1>
                <p>Organize your content blocks with categories.</p>
                <p><a href="<?php echo admin_url('edit-tags.php?taxonomy=ml_content_category&post_type=ml_content_block'); ?>" class="button button-primary">Manage Categories</a></p>
                
                <h3>Current Categories</h3>
                <?php
                $categories = get_terms(array(
                    'taxonomy' => 'ml_content_category',
                    'hide_empty' => false
                ));
                
                if ($categories && !is_wp_error($categories)) {
                    echo '<ul>';
                    foreach ($categories as $category) {
                        echo '<li>';
                        echo '<strong>' . esc_html($category->name) . '</strong> (' . $category->count . ' blocks)';
                        echo ' - Shortcode: <code>[ml-content cat="' . esc_attr($category->slug) . '"]</code>';
                        echo ' <a href="' . admin_url('term.php?taxonomy=ml_content_category&tag_ID=' . $category->term_id . '&post_type=ml_content_block') . '">Edit</a>';
                        echo '</li>';
                    }
                    echo '</ul>';
                } else {
                    echo '<p>No categories found. <a href="' . admin_url('edit-tags.php?taxonomy=ml_content_category&post_type=ml_content_block') . '">Create your first category</a>.</p>';
                }
                ?>
            </div>
        <?php endif; ?>
        
    <?php elseif ($active_tab == 'api-keys'): ?>
        <!-- API Keys Tab Content -->
        <?php 
        // Handle form submission
        if (isset($_POST['submit_api_keys']) && wp_verify_nonce($_POST['api_keys_nonce'], 'ml_api_keys')) {
            update_option('ml_cloudflare_api_key', sanitize_text_field($_POST['cloudflare_api_key']));
            update_option('ml_multilocations_api_key', sanitize_text_field($_POST['multilocations_api_key']));
            update_option('ml_central_api_endpoint', esc_url_raw($_POST['central_api_endpoint']));
            update_option('ml_site_registration_token', sanitize_text_field($_POST['site_registration_token']));
            echo '<div class="notice notice-success"><p><strong>✅ API Keys saved successfully!</strong></p></div>';
        }
        
        $cloudflare_api_key = get_option('ml_cloudflare_api_key', '');
        $multilocations_api_key = get_option('ml_multilocations_api_key', '');
        $central_api_endpoint = get_option('ml_central_api_endpoint', '');
        $site_registration_token = get_option('ml_site_registration_token', '');
        $last_sync = get_option('ml_last_central_sync', '');
        
        // Generate unique site ID if not exists
        $site_id = get_option('ml_site_id', '');
        if (empty($site_id)) {
            $site_id = 'ml_' . wp_generate_uuid4();
            update_option('ml_site_id', $site_id);
        }
        ?>
        
        <div class="wrap">
            <h2>API Keys Configuration</h2>
            <p>Configure API keys for enhanced bot protection and collective learning across Multi Locations installations.</p>
            
            <div style="display: flex; gap: 20px; margin-top: 20px;">
                
                <!-- Left Column - API Key Forms -->
                <div style="flex: 1; max-width: 50%;">
                    <form method="post" action="">
                        <?php wp_nonce_field('ml_api_keys', 'api_keys_nonce'); ?>
                        
                        <div class="postbox">
                            <h3 class="hndle">Cloudflare API Key</h3>
                            <div class="inside">
                                <div class="notice notice-info inline">
                                    <p><strong>Enhanced Security Available:</strong> For advanced Cloudflare integration with AI-powered threat detection and automated blocking, install the <strong>Collective Security Intelligence</strong> plugin. This legacy field remains for basic compatibility.</p>
                                </div>
                                <table class="form-table">
                                    <tr>
                                        <th scope="row">
                                            <label for="cloudflare_api_key">API Key</label>
                                        </th>
                                        <td>
                                            <input type="password" id="cloudflare_api_key" name="cloudflare_api_key" 
                                                   value="<?php echo esc_attr($cloudflare_api_key); ?>" 
                                                   class="regular-text" placeholder="Enter your Cloudflare API key"/>
                                            <p class="description">
                                                <a href="https://developers.cloudflare.com/fundamentals/api/get-started/create-token/" target="_blank">Get your Cloudflare API key →</a><br>
                                                <em>For enhanced security features, use the Collective Security Intelligence plugin instead.</em>
                                            </p>
                                        </td>
                                    </tr>
                                </table>
                            </div>
                        </div>
                        
                        <div class="postbox">
                            <h3 class="hndle">Multi Locations API Key</h3>
                            <div class="inside">
                                <table class="form-table">
                                    <tr>
                                        <th scope="row">
                                            <label for="multilocations_api_key">API Key</label>
                                        </th>
                                        <td>
                                            <input type="password" id="multilocations_api_key" name="multilocations_api_key" 
                                                   value="<?php echo esc_attr($multilocations_api_key); ?>" 
                                                   class="regular-text" placeholder="Enter your Multi Locations API key"/>
                                            <p class="description">
                                                Contact support for your API key
                                            </p>
                                        </td>
                                    </tr>
                                </table>
                            </div>
                        </div>
                        
                        <div class="postbox">
                            <h3 class="hndle">🎛️ Central Management Platform</h3>
                            <div class="inside">
                                <table class="form-table">
                                    <tr>
                                        <th scope="row">
                                            <label for="central_api_endpoint">Management API Endpoint</label>
                                        </th>
                                        <td>
                                            <input type="url" id="central_api_endpoint" name="central_api_endpoint" 
                                                   value="<?php echo esc_attr($central_api_endpoint); ?>" 
                                                   class="regular-text" placeholder="https://api.multilocations.io"/>
                                            <p class="description">
                                                Central Management Platform API URL
                                            </p>
                                        </td>
                                    </tr>
                                    <tr>
                                        <th scope="row">
                                            <label for="site_registration_token">Registration Token</label>
                                        </th>
                                        <td>
                                            <input type="password" id="site_registration_token" name="site_registration_token" 
                                                   value="<?php echo esc_attr($site_registration_token); ?>" 
                                                   class="regular-text" placeholder="Generated by Central Platform"/>
                                            <p class="description">
                                                <button type="button" class="button" onclick="testConnection()">Test Connection</button>
                                                <span id="connection-status"></span>
                                            </p>
                                        </td>
                                    </tr>
                                </table>
                                
                                <h4>Site Registration Info</h4>
                                <table class="widefat">
                                    <tr><th>Site Name:</th><td><?php echo esc_html(get_bloginfo('name')); ?></td></tr>
                                    <tr><th>Site URL:</th><td><?php echo esc_html(get_site_url()); ?></td></tr>
                                    <tr><th>Plugin Version:</th><td><?php echo esc_html(defined('MULTILOCATION_VERSION') ? MULTILOCATION_VERSION : 'N/A'); ?></td></tr>
                                    <tr><th>Site ID:</th><td><code><?php echo esc_html($site_id); ?></code></td></tr>
                                    <tr><th>Last Sync:</th><td><?php echo $last_sync ? esc_html(date('Y-m-d H:i:s', strtotime($last_sync))) : 'Never'; ?></td></tr>
                                </table>
                            </div>
                        </div>
                        
                        <?php submit_button('Save API Keys', 'primary', 'submit_api_keys'); ?>
                    </form>
                </div>
                
                <!-- Right Column - Information -->
                <div style="flex: 1; max-width: 50%;">
                    
                    <div class="postbox">
                        <h3 class="hndle">📊 Connected Features</h3>
                        <div class="inside">
                            <?php 
                            $cache_management_enabled = !empty($central_api_endpoint) && !empty($site_registration_token);
                            $bot_protection_enabled = !empty($cloudflare_api_key);
                            $analytics_export_enabled = !empty($multilocations_api_key);
                            $performance_monitoring_enabled = $cache_management_enabled;
                            ?>
                            <ul class="ml-features-status" style="list-style: none; margin: 0; padding: 0;">
                                <li style="margin-bottom: 10px; padding: 8px; border-left: 3px solid <?php echo $cache_management_enabled ? '#46b450' : '#dc3232'; ?>; background: <?php echo $cache_management_enabled ? '#f7fcf0' : '#fbeaea'; ?>;">
                                    <span class="dashicons <?php echo $cache_management_enabled ? 'dashicons-yes-alt' : 'dashicons-dismiss'; ?>" style="color: <?php echo $cache_management_enabled ? '#46b450' : '#dc3232'; ?>;"></span>
                                    <strong>Cache Management:</strong> <?php echo $cache_management_enabled ? 'Connected' : 'Disabled'; ?>
                                </li>
                                <li style="margin-bottom: 10px; padding: 8px; border-left: 3px solid <?php echo $bot_protection_enabled ? '#46b450' : '#dc3232'; ?>; background: <?php echo $bot_protection_enabled ? '#f7fcf0' : '#fbeaea'; ?>;">
                                    <span class="dashicons <?php echo $bot_protection_enabled ? 'dashicons-yes-alt' : 'dashicons-dismiss'; ?>" style="color: <?php echo $bot_protection_enabled ? '#46b450' : '#dc3232'; ?>;"></span>
                                    <strong>Bot Protection:</strong> <?php echo $bot_protection_enabled ? 'Connected' : 'Disabled'; ?>
                                </li>
                                <li style="margin-bottom: 10px; padding: 8px; border-left: 3px solid <?php echo $analytics_export_enabled ? '#46b450' : '#dc3232'; ?>; background: <?php echo $analytics_export_enabled ? '#f7fcf0' : '#fbeaea'; ?>;">
                                    <span class="dashicons <?php echo $analytics_export_enabled ? 'dashicons-yes-alt' : 'dashicons-dismiss'; ?>" style="color: <?php echo $analytics_export_enabled ? '#46b450' : '#dc3232'; ?>;"></span>
                                    <strong>Analytics Export:</strong> <?php echo $analytics_export_enabled ? 'Connected' : 'Disabled'; ?>
                                </li>
                                <li style="margin-bottom: 10px; padding: 8px; border-left: 3px solid <?php echo $performance_monitoring_enabled ? '#46b450' : '#dc3232'; ?>; background: <?php echo $performance_monitoring_enabled ? '#f7fcf0' : '#fbeaea'; ?>;">
                                    <span class="dashicons <?php echo $performance_monitoring_enabled ? 'dashicons-yes-alt' : 'dashicons-dismiss'; ?>" style="color: <?php echo $performance_monitoring_enabled ? '#46b450' : '#dc3232'; ?>;"></span>
                                    <strong>Performance Monitoring:</strong> <?php echo $performance_monitoring_enabled ? 'Connected' : 'Disabled'; ?>
                                </li>
                            </ul>
                        </div>
                    </div>
                    
                    <div class="postbox">
                        <h3 class="hndle">🛡️ Enhanced Protection</h3>
                        <div class="inside">
                            <h4>Cloudflare Integration</h4>
                            <p>Advanced bot protection and traffic analysis through Cloudflare's enterprise-grade platform.</p>
                            
                            <h4>Multi Locations Network</h4>
                            <p>Collective learning and threat intelligence sharing across all Multi Locations installations.</p>
                            
                            <ul style="margin-top: 15px;">
                                <li><strong>Shared Threat Intelligence:</strong> Block threats detected across the network</li>
                                <li><strong>Real-time Updates:</strong> Immediate protection against new attack patterns</li>
                                <li><strong>Machine Learning:</strong> Adaptive bot detection algorithms</li>
                                <li><strong>Zero Downtime:</strong> Protection updates without site interruption</li>
                            </ul>
                        </div>
                    </div>
                    
                    <div class="postbox" style="background-color: #fff3cd; border-left: 4px solid #ffc107;">
                        <h3 class="hndle">⚠️ Privacy & Security</h3>
                        <div class="inside">
                            <p><strong>Data Privacy:</strong> Only anonymized threat data is shared - IP patterns, user agents, and attack signatures. No personal data or site content is transmitted.</p>
                            
                            <p><strong>Secure Storage:</strong> API keys are encrypted and stored securely in your WordPress database.</p>
                            
                            <p><strong>Opt-out Anytime:</strong> You can disable collective learning by removing your Multi Locations API key.</p>
                        </div>
                    </div>
                    
                </div>
                
            </div>
            
            <script type="text/javascript">
            function testConnection() {
                const endpoint = document.getElementById('central_api_endpoint').value;
                const token = document.getElementById('site_registration_token').value;
                const statusElement = document.getElementById('connection-status');
                
                if (!endpoint || !token) {
                    statusElement.innerHTML = '<span style="color: orange;">⚠️ Please enter both endpoint and token</span>';
                    return;
                }
                
                statusElement.innerHTML = '<span style="color: blue;">🔄 Testing connection...</span>';
                
                // AJAX call to test connection
                jQuery.post(ajaxurl, {
                    action: 'ml_test_central_connection',
                    endpoint: endpoint,
                    token: token,
                    nonce: '<?php echo wp_create_nonce("ml_test_connection"); ?>'
                }, function(response) {
                    if (response.success) {
                        statusElement.innerHTML = '<span style="color: green;">✅ Connection successful!</span>';
                    } else {
                        statusElement.innerHTML = '<span style="color: red;">❌ Connection failed: ' + (response.data ? response.data.message || response.data : 'Unknown error') + '</span>';
                    }
                }).fail(function() {
                    statusElement.innerHTML = '<span style="color: red;">❌ Connection failed: Network error</span>';
                });
            }
            </script>
        </div>
        
    <?php else: ?>
        <div class="wrap">
            <h2><?php _e('Unknown Tab', 'cqp'); ?></h2>
            <p><?php printf(__('The requested tab "%s" does not exist.', 'cqp'), esc_html($active_tab)); ?></p>
        </div>
    <?php endif; ?>
    
</div>
