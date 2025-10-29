<?php
/**
 * Migration Admin Page
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// Migration is now accessed through General Settings tab
// No separate menu item needed

/**
 * Migrate old shortcode formats to new ML format
 */
function ml_migrate_old_shortcodes() {
    global $wpdb;
    
    $results = array(
        'success' => true,
        'posts_updated' => 0,
        'elementor_cleared' => 0,
        'transients_cleared' => 0,
        'errors' => array()
    );
    
    try {
        // Define all the shortcode migrations
        $migrations = array(
            // Old gallery: format to new ml= format
            'gallery:photographer-action' => 'ml=gallery"photographer-action"',
            'gallery:outdoor' => 'ml=gallery"outdoor"',
            'gallery:wedding-venue' => 'ml=gallery"wedding-venue"',
            'gallery:portfolio-samples' => 'ml=gallery"portfolio-samples"',
            'gallery:team-photos' => 'ml=gallery"team-photos"',
            'gallery:location-exterior' => 'ml=gallery"location-exterior"',
            
            // Old images: format to new ml= format  
            'images:photographer-action' => 'ml=gallery"photographer-action"',
            'images:outdoor' => 'ml=gallery"outdoor"',
            'images:wedding-venue' => 'ml=gallery"wedding-venue"',
            'images:portfolio-samples' => 'ml=gallery"portfolio-samples"',
            'images:team-photos' => 'ml=gallery"team-photos"',
            'images:location-exterior' => 'ml=gallery"location-exterior"',
            
            // Old gallery- format to new ml= format
            'gallery-photographer-action' => 'ml=gallery"photographer-action"',
            'gallery-outdoor' => 'ml=gallery"outdoor"',
            'gallery-wedding-venue' => 'ml=gallery"wedding-venue"',
            'gallery-portfolio-samples' => 'ml=gallery"portfolio-samples"',
            'gallery-team-photos' => 'ml=gallery"team-photos"',
            'gallery-location-exterior' => 'ml=gallery"location-exterior"'
        );
        
        // Update post content
        foreach ($migrations as $old_format => $new_format) {
            $old_shortcode = '[' . $old_format . ']';
            $new_shortcode = '[' . $new_format . ']';
            
            $count = $wpdb->query($wpdb->prepare("
                UPDATE {$wpdb->posts} 
                SET post_content = REPLACE(post_content, %s, %s)
                WHERE post_content LIKE %s
            ", $old_shortcode, $new_shortcode, '%' . $old_shortcode . '%'));
            
            $results['posts_updated'] += $count;
        }
        
        // Clear Elementor cache data
        $results['elementor_cleared'] = $wpdb->query("
            DELETE FROM {$wpdb->postmeta} 
            WHERE meta_key IN ('_elementor_data', '_elementor_css') 
            AND (meta_value LIKE '%gallery:%' OR meta_value LIKE '%images:%' OR meta_value LIKE '%gallery-photographer%')
        ");
        
        // Clear WordPress transients
        $results['transients_cleared'] = $wpdb->query("
            DELETE FROM {$wpdb->options} 
            WHERE option_name LIKE '_transient_%' 
            OR option_name LIKE '_site_transient_%'
        ");
        
        // Clear object cache if available
        if (function_exists('wp_cache_flush')) {
            wp_cache_flush();
        }
        
        // Flush rewrite rules
        flush_rewrite_rules();
        
    } catch (Exception $e) {
        $results['success'] = false;
        $results['errors'][] = $e->getMessage();
    }
    
    return $results;
}

/**
 * Check if shortcode migration is needed
 */
function ml_needs_shortcode_migration() {
    global $wpdb;
    
    $old_shortcodes = $wpdb->get_var("
        SELECT COUNT(*) 
        FROM {$wpdb->posts} 
        WHERE post_content LIKE '%gallery:%' 
           OR post_content LIKE '%images:%'
           OR post_content LIKE '%gallery-photographer%'
           OR post_content LIKE '%gallery-outdoor%'
    ");
    
    return $old_shortcodes > 0;
}

function ml_migration_admin_page() {
    // Ensure required classes are loaded
    if (!class_exists('MultiLocations_TablesMigration')) {
        require_once __DIR__ . '/tables-migration.php';
    }
    if (!class_exists('MultiLocations_ContentMigration')) {
        require_once __DIR__ . '/content-migration.php';
    }
    if (!class_exists('MultiLocations_MigrationFix')) {
        require_once __DIR__ . '/migration-fix.php';
    }
    if (!class_exists('MultiLocations_DataMigrationFix')) {
        require_once __DIR__ . '/data-migration-fix.php';
    }
    if (!class_exists('MultiLocations_SQLiteLocationImporter')) {
        require_once __DIR__ . '/sqlite-location-importer.php';
    }
    if (!class_exists('MultiLocations_V32DataMigrator')) {
        require_once __DIR__ . '/v32-data-migrator.php';
    }
    
    // Handle safe installation request
    if (isset($_POST['run_safe_install']) && wp_verify_nonce($_POST['safe_install_nonce'], 'ml_safe_install')) {
        $results = MultiLocations_DataMigrationFix::safe_install();
        echo '<div class="notice notice-' . ($results['success'] ? 'success' : 'error') . '"><p>';
        if ($results['success']) {
            echo '<strong>🎉 Safe Installation Successful!</strong><br>';
            echo 'Preserved ' . $results['data_preserved'] . ' existing records<br>';
            echo 'Created/Updated ' . $results['tables_created'] . ' tables<br>';
            echo 'Added ' . $results['columns_added'] . ' new columns<br>';
            echo '<strong>Details:</strong><br>' . implode('<br>', $results['details']);
        } else {
            echo '<strong>Safe Installation Failed:</strong><br>' . implode('<br>', $results['errors']);
        }
        echo '</p></div>';
    }
    
    // Handle execute migration request
    if (isset($_POST['execute_migration']) && wp_verify_nonce($_POST['execute_migration_nonce'], 'ml_execute_migration')) {
        $strategy = $_POST['migration_strategy'] ?? '';
        $results = MultiLocations_V32DataMigrator::execute_migration($strategy);
        echo '<div class="notice notice-' . ($results['success'] ? 'success' : 'error') . '"><p>';
        if ($results['success']) {
            echo '<strong>🎉 Migration Successful!</strong><br>';
            echo 'Strategy: ' . $results['strategy_executed'] . '<br>';
            echo 'Data preserved: ' . $results['data_preserved'] . ' records<br>';
            echo 'Actions taken:<br>' . implode('<br>', $results['actions_taken']);
        } else {
            echo '<strong>Migration Failed:</strong><br>' . implode('<br>', $results['errors']);
        }
        echo '</p></div>';
    }
    
    // Handle cleanup old tables request
    if (isset($_POST['cleanup_old_tables']) && wp_verify_nonce($_POST['cleanup_old_tables_nonce'], 'ml_cleanup_old_tables')) {
        $results = MultiLocations_V32DataMigrator::cleanup_old_tables();
        echo '<div class="notice notice-' . ($results['success'] ? 'success' : 'error') . '"><p>';
        if ($results['success']) {
            echo '<strong>🧹 Cleanup Successful!</strong><br>';
            echo 'Tables removed: ' . $results['tables_removed'] . '<br>';
            echo 'Actions taken:<br>' . implode('<br>', $results['actions_taken']);
        } else {
            echo '<strong>Cleanup Failed:</strong><br>' . implode('<br>', $results['errors']);
        }
        echo '</p></div>';
    }

    // Handle clean setup request
    if (isset($_POST['run_clean_setup']) && wp_verify_nonce($_POST['clean_setup_nonce'], 'ml_clean_setup')) {
        $results = MultiLocations_TablesMigration::clean_setup();
        echo '<div class="notice notice-' . ($results['success'] ? 'success' : 'error') . '"><p>';
        if ($results['success']) {
            echo '<strong>🎉 Clean Setup Successful!</strong><br>';
            echo implode('<br>', $results['details']);
        } else {
            echo '<strong>Clean Setup Failed:</strong><br>' . implode('<br>', $results['errors']);
        }
        echo '</p></div>';
    }
    
    // Handle tables migration request
    if (isset($_POST['run_tables_migration']) && wp_verify_nonce($_POST['tables_migration_nonce'], 'ml_tables_migration')) {
        $results = MultiLocations_TablesMigration::migrate_tables();
        echo '<div class="notice notice-' . ($results['success'] ? 'success' : 'error') . '"><p>';
        if ($results['success']) {
            echo '<strong>🎉 Tables Migration Successful!</strong><br>';
            echo implode('<br>', $results['details']);
        } else {
            echo '<strong>Tables Migration Failed:</strong><br>' . implode('<br>', $results['errors']);
        }
        echo '</p></div>';
    }
    
    // Handle sample data insertion
    if (isset($_POST['insert_sample_data']) && wp_verify_nonce($_POST['sample_data_nonce'], 'ml_sample_data')) {
        $results = MultiLocations_TablesMigration::insert_sample_data();
        echo '<div class="notice notice-' . ($results['success'] ? 'success' : 'error') . '"><p>';
        if ($results['success']) {
            echo '<strong>✅ Sample Data Inserted!</strong><br>';
            echo 'Inserted ' . $results['samples_inserted'] . ' sample quick pages.';
        } else {
            echo '<strong>Sample Data Insertion Failed:</strong><br>' . implode('<br>', $results['errors']);
        }
        echo '</p></div>';
    }
    
    // Handle Template Content import
    if (isset($_POST['import_template_content']) && wp_verify_nonce($_POST['template_import_nonce'], 'ml_template_import')) {
        $import_results = MultiLocations_TemplateContent::import_sample_templates();
        echo '<div class="notice notice-' . ($import_results['success'] ? 'success' : 'error') . '"><p>';
        if ($import_results['success']) {
            echo '<strong>🎉 Template Content Imported!</strong><br>';
            echo 'Created ' . $import_results['templates_created'] . ' wedding photography templates.';
        } else {
            echo '<strong>Import Failed:</strong><br>' . implode('<br>', $import_results['errors']);
        }
        echo '</p></div>';
    }
    
    // Handle content migration request
    if (isset($_POST['run_migration']) && wp_verify_nonce($_POST['migration_nonce'], 'ml_migration')) {
        $results = MultiLocations_ContentMigration::migrate_content();
        echo '<div class="notice notice-' . ($results['success'] ? 'success' : 'error') . '"><p>';
        if ($results['success']) {
            echo '<strong>Migration Successful!</strong><br>';
            echo 'Migrated ' . $results['migrated_categories'] . ' categories and ' . $results['migrated_posts'] . ' content blocks.';
        } else {
            echo '<strong>Migration Failed:</strong><br>' . implode('<br>', $results['errors']);
        }
        echo '</p></div>';
    }
    
    // Handle shortcode migration request
    if (isset($_POST['migrate_shortcodes']) && wp_verify_nonce($_POST['shortcode_migration_nonce'], 'ml_shortcode_migration')) {
        $results = ml_migrate_old_shortcodes();
        echo '<div class="notice notice-' . ($results['success'] ? 'success' : 'error') . '"><p>';
        if ($results['success']) {
            echo '<strong>🎉 Shortcode Migration Complete!</strong><br>';
            echo 'Updated ' . $results['posts_updated'] . ' posts<br>';
            echo 'Cleared ' . $results['elementor_cleared'] . ' Elementor cache entries<br>';
            echo 'Cleared ' . $results['transients_cleared'] . ' cached items';
        } else {
            echo '<strong>Migration Failed:</strong><br>' . implode('<br>', $results['errors']);
        }
        echo '</p></div>';
    }
    
    $status = MultiLocations_ContentMigration::get_migration_status();
    $tables_status = MultiLocations_TablesMigration::get_migration_status();
    $data_status = MultiLocations_DataMigrationFix::get_data_status();
    $sqlite_preview = MultiLocations_SQLiteLocationImporter::preview_import();
    $v32_detection = MultiLocations_V32DataMigrator::detect_v32_data();
    $migration_strategy = MultiLocations_V32DataMigrator::get_migration_strategy();
    ?>
    <div class="wrap">
        
        <style>
        .migration-widgets {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            margin-top: 20px;
        }
        
        @media (max-width: 768px) {
            .migration-widgets {
                grid-template-columns: 1fr;
            }
        }
        
        .migration-widget {
            background: #fff;
            border: 1px solid #c3c4c7;
            border-radius: 4px;
            box-shadow: 0 1px 1px rgba(0,0,0,.04);
        }
        
        .migration-widget-header {
            background: #f6f7f7;
            border-bottom: 1px solid #c3c4c7;
            padding: 12px 20px;
            font-weight: 600;
            border-radius: 4px 4px 0 0;
        }
        
        .migration-widget-content {
            padding: 20px;
        }
        
        .migration-status-table {
            width: 100%;
            margin: 15px 0;
        }
        
        .migration-status-table td {
            padding: 8px 0;
            border-bottom: 1px solid #f0f0f1;
        }
        
        .migration-status-table td:first-child {
            font-weight: 600;
            width: 40%;
        }
        
        .migration-action-box {
            margin-top: 15px;
            padding: 15px;
            border-radius: 4px;
        }
        
        .migration-action-box.info {
            background: #d1ecf1;
            border: 1px solid #bee5eb;
        }
        
        .migration-action-box.warning {
            background: #fff3cd;
            border: 1px solid #ffeaa7;
        }
        
        .migration-action-box.success {
            background: #d4edda;
            border: 1px solid #c3e6cb;
        }
        
        .migration-full-width {
            grid-column: 1 / -1;
        }
        </style>
        
        <div class="migration-widgets">
            
            <!-- Database Tables Widget -->
            <div class="migration-widget">
                <div class="migration-widget-header">
                    📊 Step 1: Database Tables
                </div>
                <div class="migration-widget-content">
                    <?php if ($tables_status['is_clean_install']): ?>
                        <p><strong>Setup fresh database tables</strong></p>
                    <?php else: ?>
                        <p><strong>Migrate from latest 3.2 version</strong></p>
                    <?php endif; ?>
                    
                    <table class="migration-status-table">
                <?php if ($tables_status['is_clean_install']): ?>
                <tr>
                    <td><strong>Installation Type:</strong></td>
                    <td>🆕 Clean Install (no existing tables)</td>
                </tr>
                <tr>
                    <td><strong>Counties Table:</strong></td>
                    <td><?php echo $tables_status['counties_table_exists'] ? '✅ Exists' : '❌ Needs Creation'; ?></td>
                </tr>
                <tr>
                    <td><strong>Towns Table:</strong></td>
                    <td><?php echo $tables_status['towns_table_exists'] ? '✅ Exists' : '❌ Needs Creation'; ?></td>
                </tr>
                <tr>
                    <td><strong>Custom Quick Pages Table:</strong></td>
                    <td><?php echo $tables_status['custom_quick_pages_exists'] ? '✅ Exists' : '❌ Needs Creation'; ?></td>
                </tr>
                <tr>
                    <td><strong>Setup Status:</strong></td>
                    <td><?php echo $tables_status['migration_needed'] ? '⚠️ Setup Required' : '✅ Complete'; ?></td>
                </tr>
                <?php else: ?>
                <tr>
                    <td><strong>Installation Type:</strong></td>
                    <td>🔄 Existing Installation (migration needed)</td>
                </tr>
                <tr>
                    <td><strong>Counties Table Enhanced:</strong></td>
                    <td><?php echo $tables_status['counties_pages_ready'] ? '✅ Ready' : '❌ Not Ready'; ?></td>
                </tr>
                <tr>
                    <td><strong>Towns Table Enhanced:</strong></td>
                    <td><?php echo $tables_status['towns_pages_ready'] ? '✅ Ready' : '❌ Not Ready'; ?></td>
                </tr>
                <tr>
                    <td><strong>Custom Quick Pages Table:</strong></td>
                    <td><?php echo $tables_status['custom_quick_pages_exists'] ? '✅ Exists' : '❌ Missing'; ?></td>
                </tr>
                <tr>
                    <td><strong>Migration Status:</strong></td>
                    <td><?php echo $tables_status['migration_needed'] ? '⚠️ Migration Needed' : '✅ Complete'; ?> (<?php echo $tables_status['enhanced_tables_count']; ?>/3 tables ready)</td>
                </tr>
                    <?php endif; ?>
                    </table>
                    
                    <?php if ($tables_status['migration_needed']): ?>
                        <?php if ($tables_status['is_clean_install']): ?>
                            <div class="migration-action-box info">
                                <p><strong>🆕 Fresh Installation Setup</strong></p>
                                <form method="post" action="">
                                    <?php wp_nonce_field('ml_clean_setup', 'clean_setup_nonce'); ?>
                                    <input type="submit" name="run_clean_setup" class="button button-primary" 
                                           value="🚀 Setup Tables" 
                                           onclick="return confirm('Set up database tables for Multi Locations?')">
                                </form>
                            </div>
                        <?php else: ?>
                            <div class="migration-action-box warning">
                                <p><strong>🔧 Migration Required</strong></p>
                                <form method="post" action="">
                                    <?php wp_nonce_field('ml_tables_migration', 'tables_migration_nonce'); ?>
                                    <input type="submit" name="run_tables_migration" class="button button-primary" 
                                           value="🚀 Migrate Tables" 
                                           onclick="return confirm('Enhance database tables for pages functionality?')">
                                </form>
                            </div>
                        <?php endif; ?>
                    <?php else: ?>
                        <div class="migration-action-box success">
                            <p><strong>✅ Tables Ready!</strong></p>
                            <form method="post" action="" style="display: inline-block; margin-right: 10px;">
                                <?php wp_nonce_field('ml_sample_data', 'sample_data_nonce'); ?>
                                <input type="submit" name="insert_sample_data" class="button button-secondary button-small" 
                                       value="📝 Sample Data" 
                                       onclick="return confirm('Insert sample quick pages?')">
                            </form>
                            <form method="post" action="" style="display: inline-block;">
                                <?php wp_nonce_field('ml_tables_migration', 'tables_migration_nonce'); ?>
                                <input type="submit" name="run_tables_migration" class="button button-secondary button-small" 
                                       value="🔄 Re-run" 
                                       onclick="return confirm('Re-run migration?')">
                            </form>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Data Migration Status -->
            <div class="migration-widget">
                <div class="migration-widget-header">
                    🚨 CRITICAL: Data Migration Fix
                </div>
                <div class="migration-widget-content">
                    <?php if ($v32_detection['has_existing_data']): ?>
                    <div style="background: #d1ecf1; border: 1px solid #bee5eb; padding: 15px; border-radius: 4px; margin-bottom: 15px;">
                        <p><strong>✅ EXISTING DATA DETECTED:</strong></p>
                        <p style="margin: 0;">Found actual location data from your 3.2 installation. Smart migration will preserve your data.</p>
                    </div>
                    <?php else: ?>
                    <div style="background: #fff3cd; border: 1px solid #ffeaa7; padding: 15px; border-radius: 4px; margin-bottom: 15px;">
                        <p><strong>⚠️ NO EXISTING DATA:</strong></p>
                        <p style="margin: 0;">No location data found. Import default UK locations from SQLite or start fresh.</p>
                    </div>
                    <?php endif; ?>
                    
                    <table class="migration-status-table">
                        <tr>
                            <td><strong>Current Data:</strong></td>
                            <td>
                                <?php echo $data_status['countries_count']; ?> countries, 
                                <?php echo $data_status['counties_count']; ?> counties, 
                                <?php echo $data_status['towns_count']; ?> towns
                            </td>
                        </tr>
                        <?php if (!empty($data_status['existing_data_sample'])): ?>
                        <tr>
                            <td><strong>Existing Data Sample:</strong></td>
                            <td>
                                <?php foreach ($data_status['existing_data_sample'] as $table => $samples): ?>
                                    <strong><?php echo str_replace('mlocation_', '', $table); ?>:</strong>
                                    <?php foreach ($samples as $sample): ?>
                                        <?php 
                                        $name_field = '';
                                        if (isset($sample['country_name'])) $name_field = $sample['country_name'];
                                        elseif (isset($sample['county_name'])) $name_field = $sample['county_name'];
                                        elseif (isset($sample['town_name'])) $name_field = $sample['town_name'];
                                        echo $name_field . ', ';
                                        ?>
                                    <?php endforeach; ?>
                                    <br>
                                <?php endforeach; ?>
                            </td>
                        </tr>
                        <?php endif; ?>
                        <tr>
                            <td><strong>SQLite Available:</strong></td>
                            <td><?php echo $data_status['sqlite_available'] ? '✅ Available' : '❌ Missing'; ?></td>
                        </tr>
                        <tr>
                            <td><strong>Data Status:</strong></td>
                            <td><?php echo $data_status['data_exists'] ? '✅ Data Present' : '⚠️ No Data'; ?></td>
                        </tr>
                        <?php if (!empty($v32_detection['debug_data'])): ?>
                        <tr>
                            <td><strong>Debug Info:</strong></td>
                            <td>
                                <details>
                                    <summary>• Click to see debug data</summary>
                                    <pre style="font-size: 11px; background: #f5f5f5; padding: 10px; margin: 5px 0;"><?php echo esc_html(print_r($v32_detection['debug_data'], true)); ?></pre>
                                </details>
                            </td>
                        </tr>
                        <?php endif; ?>
                    </table>
                    
                    <?php 
                    // Check if migration has been completed by looking for migrated data
                    $current_data = MultiLocations_DataMigrationFix::get_data_status();
                    $migration_completed = ($current_data['countries_count'] > 0 || $current_data['counties_count'] > 0 || $current_data['towns_count'] > 0);
                    $old_tables_exist = false;
                    
                    // Check if old tables still exist
                    global $wpdb;
                    $old_county_table = $wpdb->get_var("SHOW TABLES LIKE '{$wpdb->prefix}custom_page_county'");
                    $old_area_table = $wpdb->get_var("SHOW TABLES LIKE '{$wpdb->prefix}custom_page_area'");
                    $old_tables_exist = !empty($old_county_table) || !empty($old_area_table);
                    ?>
                    
                    <?php if (!$migration_completed): ?>
                    <div class="migration-action-box info" style="text-align: center; padding: 20px;">
                        <form method="post" action="">
                            <?php wp_nonce_field('ml_execute_migration', 'execute_migration_nonce'); ?>
                            <input type="hidden" name="migration_strategy" value="<?php echo $migration_strategy['recommended_action']; ?>">
                            <input type="submit" name="execute_migration" class="button button-primary" 
                                   value="🚀 Start Migration"
                                   onclick="return confirm('Execute the <?php echo $migration_strategy['strategy_name']; ?> strategy?')">
                        </form>
                    </div>
                    <?php else: ?>
                    <div class="migration-action-box success" style="text-align: center; padding: 20px;">
                        <h4 style="color: #2e7d32; margin-top: 0;">✅ Migration Completed!</h4>
                        <p>Your data has been successfully migrated to the new structure.</p>
                        
                        <?php if ($old_tables_exist): ?>
                        <div style="background: #fff3cd; border: 1px solid #ffeaa7; padding: 15px; border-radius: 4px; margin: 15px 0;">
                            <h5 style="margin-top: 0;">🧹 Post-Migration Cleanup</h5>
                            <p>Old 3.2 tables are still present for safety. You can now remove them to clean up your database.</p>
                            
                            <form method="post" action="" style="margin-top: 15px;">
                                <?php wp_nonce_field('ml_cleanup_old_tables', 'cleanup_old_tables_nonce'); ?>
                                <input type="submit" name="cleanup_old_tables" class="button button-secondary" 
                                       value="🗑️ Remove Old Tables" 
                                       onclick="return confirm('Are you sure? This will permanently delete the old custom_page_county and custom_page_area tables. This cannot be undone.');">
                            </form>
                            
                            <p style="margin-top: 10px; color: #666; font-size: 12px;">
                                <strong>Tables to be removed:</strong> custom_page_county, custom_page_area
                            </p>
                        </div>
                        <?php else: ?>
                        <div style="background: #d4edda; border: 1px solid #c3e6cb; padding: 15px; border-radius: 4px; margin: 15px 0;">
                            <p style="margin: 0; color: #155724;">✅ Database cleanup complete! Old tables have been removed.</p>
                        </div>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>
                    
                </div>
            </div>
            
            <!-- Template Content Import Widget -->
            <div class="migration-widget">
                <div class="migration-widget-header">
                    📝 Step 2: Template Content
                </div>
                <div class="migration-widget-content">
                    <p><strong>Import templates for page generation</strong></p>
                    
                    <?php
                    // Check Template Content status
                    $template_content_exists = post_type_exists('template_content');
                    $template_posts = $template_content_exists ? get_posts(array(
                        'post_type' => 'template_content',
                        'posts_per_page' => -1,
                        'post_status' => 'any'
                    )) : array();
                    ?>
                    
                    <table class="migration-status-table">
                <tr>
                    <td><strong>Template Content Post Type:</strong></td>
                    <td><?php echo $template_content_exists ? '✅ Registered' : '❌ Not Found'; ?></td>
                </tr>
                <tr>
                    <td><strong>Available Templates:</strong></td>
                    <td><?php echo count($template_posts); ?> templates</td>
                </tr>
                <tr>
                    <td><strong>Import Status:</strong></td>
                    <td><?php echo (count($template_posts) > 0) ? '✅ Templates Ready' : '⚠️ Import Needed'; ?></td>
                </tr>
            </table>
            
                    <?php if (!$template_content_exists || count($template_posts) === 0): ?>
                        <div class="migration-action-box warning">
                            <p><strong>📥 Import Required</strong></p>
                            <form method="post" action="">
                                <?php wp_nonce_field('ml_template_import', 'template_import_nonce'); ?>
                                <input type="submit" name="import_template_content" class="button button-primary" 
                                       value="📥 Import Templates" 
                                       onclick="return confirm('Import Template Content and sample templates?')">
                            </form>
                        </div>
                    <?php else: ?>
                        <div class="migration-action-box success">
                            <p><strong>✅ Templates Available!</strong></p>
                            <p><?php echo count($template_posts); ?> template(s) ready</p>
                            <a href="<?php echo admin_url('edit.php?post_type=template_content'); ?>" class="button button-primary button-small">
                                🚀 Manage Templates
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Content Migration Widget -->
            <div class="migration-widget">
                <div class="migration-widget-header">
                    📝 Step 3: Content Migration
                </div>
                <div class="migration-widget-content">
                    <p><strong>Migrate from wp-social-seo</strong></p>
                    
                    <table class="migration-status-table">
                        <tr>
                            <td>Source Content:</td>
                            <td><?php echo $status['source_content_available'] ? '✅ Available' : '❌ None'; ?></td>
                        </tr>
                        <tr>
                            <td>Source Posts:</td>
                            <td><?php echo $status['source_posts_count']; ?> posts</td>
                        </tr>
                        <tr>
                            <td>Already Migrated:</td>
                            <td><?php echo $status['target_posts_count']; ?> posts</td>
                        </tr>
                        <tr>
                            <td>Status:</td>
                            <td><?php echo $status['migration_completed'] ? '✅ Complete' : '⚠️ Pending'; ?></td>
                        </tr>
                    </table>
                    
                    <?php if ($status['source_content_available'] && !$status['migration_completed']) : ?>
                        <div class="migration-action-box warning">
                            <p><strong>🚀 Ready to Migrate!</strong></p>
                            <form method="post" action="">
                                <?php wp_nonce_field('ml_migration', 'migration_nonce'); ?>
                                <input type="submit" name="run_migration" class="button button-primary" 
                                       value="🎉 Run Migration" 
                                       onclick="return confirm('Migrate all content from wp-social-seo?')">
                            </form>
                        </div>
                    <?php elseif ($status['migration_completed']) : ?>
                        <div class="migration-action-box success">
                            <p><strong>✅ Migration Complete!</strong></p>
                            <a href="<?php echo admin_url('edit.php?post_type=ml_content_block'); ?>" class="button button-primary button-small">
                                📝 Manage Content
                            </a>
                        </div>
                    <?php else: ?>
                        <div class="migration-action-box info">
                            <p><strong>ℹ️ No Source Content</strong></p>
                            <p>No wp-social-seo content found to migrate.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Shortcode Migration Widget -->
            <div class="migration-widget">
                <div class="migration-widget-header">
                    🔄 Step 4: Shortcode Migration
                </div>
                <div class="migration-widget-content">
                    <p><strong>Update shortcode formats</strong></p>
                    
                    <?php $needs_migration = ml_needs_shortcode_migration(); ?>
                    
                    <table class="migration-status-table">
                        <tr>
                            <td>Status:</td>
                            <td><?php echo $needs_migration ? '⚠️ Needed' : '✅ Up to Date'; ?></td>
                        </tr>
                        <tr>
                            <td>Old Formats:</td>
                            <td><?php echo $needs_migration ? 'Found' : 'None'; ?></td>
                        </tr>
                    </table>
                    
                    <?php if ($needs_migration): ?>
                        <div class="migration-action-box warning">
                            <p><strong>⚠️ Migration Required</strong></p>
                            <form method="post">
                                <?php wp_nonce_field('ml_shortcode_migration', 'shortcode_migration_nonce'); ?>
                                <input type="submit" name="migrate_shortcodes" class="button button-primary" 
                                       value="🚀 Migrate Shortcodes" 
                                       onclick="return confirm('Update database content with new shortcode formats?');">
                            </form>
                        </div>
                    <?php else: ?>
                        <div class="migration-action-box success">
                            <p><strong>✅ All Updated</strong></p>
                            <p>Using standardized format.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            
        </div> <!-- End migration-widgets -->
    </div> <!-- End wrap -->
    <?php
}
?>