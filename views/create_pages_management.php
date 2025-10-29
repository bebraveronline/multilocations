<div class="wrap">
    <h1>🚀 Create Pages</h1>
    <p>Generate location-specific pages from your templates.</p>
    
    <?php
    // Handle page generation
    if (isset($_POST['generate_pages']) && wp_verify_nonce($_POST['page_generation_nonce'], 'ml_page_generation')) {
        $location_type = $_POST['location_type'] ?? 'counties';
        $page_status = $_POST['page_status'] ?? 'draft';
        
        $total_pages_created = 0;
        $generation_errors = array();
        
        // Convert "both" to "all" for backend consistency
        if ($location_type === 'both') {
            $location_type = 'all';
        }
        
        // Use all available templates
        foreach ($template_posts as $template) {
            $generation_results = MultiLocations_TemplateContent::generate_pages_from_template($template->ID, $location_type, $page_status);
            if ($generation_results['success']) {
                $total_pages_created += $generation_results['pages_created'];
            } else {
                $generation_errors = array_merge($generation_errors, $generation_results['errors']);
            }
        }
        
        echo '<div class="notice notice-' . ($total_pages_created > 0 ? 'success' : 'error') . '"><p>';
        if ($total_pages_created > 0) {
            echo '<strong>🚀 Pages Generated Successfully!</strong><br>';
            echo 'Created ' . $total_pages_created . ' location-specific pages.';
            if (!empty($generation_errors)) {
                echo '<br><strong>Some errors occurred:</strong><br>' . implode('<br>', $generation_errors);
            }
        } else {
            echo '<strong>Page Generation Failed:</strong><br>' . implode('<br>', $generation_errors);
        }
        echo '</p></div>';
    }
    
    // Check if Template Content post type exists
    $template_content_exists = post_type_exists('template_content');
    $template_posts = $template_content_exists ? get_posts(array(
        'post_type' => 'template_content',
        'posts_per_page' => -1,
        'post_status' => 'any'
    )) : array();
    
    // Check if database tables are set up
    if (!class_exists('MultiLocations_TablesMigration')) {
        require_once plugin_dir_path(__FILE__) . '../includes/tables-migration.php';
    }
    $tables_status = MultiLocations_TablesMigration::get_migration_status();
    ?>
    
    <!-- Page Generation Section -->
    <div class="card" style="border-left: 4px solid #28a745;">
        <h2>🏗️ Page Generation</h2>
        <p>Generate location-specific pages from your templates.</p>
        
        <?php if (!$tables_status['migration_needed']): ?>
            <?php if ($template_content_exists): ?>
        
        <div class="page-generation-options" style="background: #f9f9f9; padding: 20px; border-radius: 5px; margin: 20px 0;">
            <h3>Page Generation Options:</h3>
            
            <form method="post" action="">
                <?php wp_nonce_field('ml_page_generation', 'page_generation_nonce'); ?>
                
                <?php if (empty($template_posts)): ?>
                <div style="padding: 15px; background: #fff3cd; border: 1px solid #ffeaa7; border-radius: 5px; margin-bottom: 20px;">
                    <p><strong>⚠️ No templates available</strong></p>
                    <p>You need to create templates first before generating pages.</p>
                    <p>
                        <a href="<?php echo admin_url('post-new.php?post_type=template_content'); ?>" class="button button-primary">Create New Template</a>
                        or 
                        <a href="<?php echo admin_url('edit.php?post_type=template_content'); ?>">manage templates</a> 
                        in the dedicated admin area.
                    </p>
                </div>
                <?php else: ?>
                <p style="margin-bottom: 20px;">
                    <strong><?php echo count($template_posts); ?> template(s)</strong> will be used for page generation. 
                    <a href="<?php echo admin_url('edit.php?post_type=template_content'); ?>">Manage templates</a> 
                    in the dedicated admin area.
                </p>
                <?php endif; ?>
                
                <table class="form-table">
                    <tr>
                        <th scope="row">Location Type:</th>
                        <td>
                            <label><input type="radio" name="location_type" value="counties" checked> Counties</label><br>
                            <label><input type="radio" name="location_type" value="towns"> Towns</label><br>
                            <label><input type="radio" name="location_type" value="both"> Both Counties and Towns</label>
                        </td>
                    </tr>
                    
                    <tr>
                        <th scope="row">Page Status:</th>
                        <td>
                            <select name="page_status">
                                <option value="draft">Draft (for review)</option>
                                <option value="publish">Publish immediately</option>
                            </select>
                        </td>
                    </tr>
                    
                    <tr>
                        <th scope="row">URL Structure:</th>
                        <td>
                            <code>/location/[location-slug]/[template-slug]/</code>
                            <p class="description">Example: <code>/location/belfast/wedding-entertainment/</code></p>
                        </td>
                    </tr>
                </table>
                
                <p style="margin-top: 20px;">
                    <input type="submit" name="generate_pages" class="button button-primary button-large" 
                           value="🚀 Generate Location Pages" 
                           onclick="return confirm('Generate pages for selected templates and locations? This may take a moment.')">
                </p>
            </form>
        </div>
        
            <?php else: ?>
            <div style="padding: 15px; background: #d1ecf1; border: 1px solid #bee5eb; border-radius: 5px;">
                <p><strong>📝 Template Content Setup:</strong></p>
                <p>The Template Content post type is registered but you don't have any templates yet. You can:</p>
                <p>
                    <a href="<?php echo admin_url('post-new.php?post_type=template_content'); ?>" class="button button-primary">Create New Template</a>
                    or 
                    <a href="<?php echo admin_url('admin.php?page=location-settings&tab=settings&subtab=migration'); ?>">Import Sample Templates</a>
                </p>
            </div>
            <?php endif; ?>
        <?php else: ?>
            <?php if ($tables_status['is_clean_install']): ?>
            <div style="padding: 15px; background: #d1ecf1; border: 1px solid #bee5eb; border-radius: 5px;">
                <p><strong>🆕 Fresh Installation Detected:</strong></p>
                <p>To get started with page generation:</p>
                <ol>
                    <li>First, set up your database tables on the <a href="<?php echo admin_url('admin.php?page=location-settings&tab=settings&subtab=migration'); ?>">Migration page</a></li>
                    <li>Then create or import templates for page generation</li>
                </ol>
                <p>
                    <a href="<?php echo admin_url('admin.php?page=location-settings&tab=settings&subtab=migration'); ?>" class="button button-primary">Go to Setup</a>
                </p>
            </div>
            <?php else: ?>
            <div style="padding: 15px; background: #fff3cd; border: 1px solid #ffeaa7; border-radius: 5px;">
                <p><strong>⚠️ Setup Required:</strong></p>
                <p>Database tables need to be set up before you can generate pages.</p>
                <p>
                    <a href="<?php echo admin_url('admin.php?page=location-settings&tab=settings&subtab=migration'); ?>" class="button button-primary">Complete Setup</a>
                </p>
            </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
    
    <!-- Generated Pages Status -->
    <div class="card" style="border-left: 4px solid #6c757d;">
        <h2>📊 Generated Pages Status</h2>
        
        <?php
        // Count generated pages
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
        
        $total_locations = 0;
        global $wpdb;
        $counties_count = $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}mlocation_county");
        $towns_count = $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}mlocation_town");
        $total_locations = $counties_count + $towns_count;
        ?>
        
        <table class="widefat">
            <tr>
                <td><strong>Total Locations:</strong></td>
                <td><?php echo $total_locations; ?> (<?php echo $counties_count; ?> counties, <?php echo $towns_count; ?> towns)</td>
            </tr>
            <tr>
                <td><strong>Available Templates:</strong></td>
                <td><?php echo count($template_posts); ?> templates</td>
            </tr>
            <tr>
                <td><strong>Generated Pages:</strong></td>
                <td><?php echo count($generated_pages); ?> pages</td>
            </tr>
            <tr>
                <td><strong>Potential Pages:</strong></td>
                <td><?php echo $total_locations * count($template_posts); ?> pages (if all generated)</td>
            </tr>
        </table>
        
        <?php if (!empty($generated_pages)): ?>
        <div style="margin-top: 15px;">
            <h4>Recent Generated Pages:</h4>
            <ul style="max-height: 200px; overflow-y: auto;">
                <?php foreach (array_slice($generated_pages, 0, 10) as $page): ?>
                <li>
                    <a href="<?php echo get_edit_post_link($page->ID); ?>" target="_blank">
                        <?php echo esc_html($page->post_title); ?>
                    </a>
                    <span style="color: #666; font-size: 12px;">
                        (<?php echo ucfirst($page->post_status); ?> - <?php echo get_the_date('M j, Y', $page->ID); ?>)
                    </span>
                </li>
                <?php endforeach; ?>
                <?php if (count($generated_pages) > 10): ?>
                <li><em>... and <?php echo count($generated_pages) - 10; ?> more pages</em></li>
                <?php endif; ?>
            </ul>
        </div>
        <?php endif; ?>
    </div>
</div>


<style>
.card {
    background: #fff;
    border: 1px solid #ccd0d4;
    border-radius: 4px;
    margin: 20px 0;
    padding: 20px;
}

.card h2 {
    margin-top: 0;
    font-size: 1.3em;
}

.form-table th {
    width: 200px;
    font-weight: 600;
}

.page-generation-options {
    border: 2px solid #28a745;
}

</style>