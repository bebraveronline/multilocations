<?php
/**
 * Migration Fix - Properly assign categories to migrated content
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

class MultiLocations_MigrationFix {
    
    const SOURCE_POST_TYPE = 'social_random_texts';
    const SOURCE_TAXONOMY = 'randomizer_category';
    const TARGET_POST_TYPE = 'ml_content_block';
    const TARGET_TAXONOMY = 'ml_content_category';
    
    /**
     * Fix category assignments for migrated content
     */
    public static function fix_category_assignments() {
        $results = array(
            'success' => false,
            'categories_created' => 0,
            'posts_fixed' => 0,
            'errors' => array(),
            'details' => array()
        );
        
        try {
            // Step 1: Get source categories directly from database (in case wp-social-seo is deactivated)
            global $wpdb;
            
            $source_categories_data = $wpdb->get_results($wpdb->prepare("
                SELECT DISTINCT t.term_id, t.name, t.slug, tt.description
                FROM {$wpdb->terms} t
                JOIN {$wpdb->term_taxonomy} tt ON t.term_id = tt.term_id
                WHERE tt.taxonomy = %s
            ", self::SOURCE_TAXONOMY));
            
            if (empty($source_categories_data)) {
                $results['errors'][] = 'No source categories found in taxonomy: ' . self::SOURCE_TAXONOMY;
                return $results;
            }
            
            $category_mapping = array();
            
            // Create target categories
            foreach ($source_categories_data as $source_category) {
                $existing_term = get_term_by('slug', $source_category->slug, self::TARGET_TAXONOMY);
                
                if ($existing_term) {
                    $category_mapping[$source_category->term_id] = $existing_term->term_id;
                } else {
                    $new_term = wp_insert_term(
                        $source_category->name,
                        self::TARGET_TAXONOMY,
                        array(
                            'slug' => $source_category->slug,
                            'description' => $source_category->description
                        )
                    );
                    
                    if (!is_wp_error($new_term)) {
                        $category_mapping[$source_category->term_id] = $new_term['term_id'];
                        $results['categories_created']++;
                        $results['details']['categories'][] = $source_category->name;
                    } else {
                        $results['errors'][] = 'Failed to create category: ' . $source_category->name . ' - ' . $new_term->get_error_message();
                    }
                }
            }
            
            // Step 2: Get all migrated posts and fix their category assignments
            $migrated_posts = get_posts(array(
                'post_type' => self::TARGET_POST_TYPE,
                'post_status' => 'any',
                'posts_per_page' => -1,
                'meta_query' => array(
                    array(
                        'key' => '_migrated_from_wp_social_seo',
                        'compare' => 'EXISTS'
                    )
                )
            ));
            
            foreach ($migrated_posts as $migrated_post) {
                $source_post_id = get_post_meta($migrated_post->ID, '_migrated_from_wp_social_seo', true);
                
                if ($source_post_id) {
                    // Get source post categories directly from database
                    $source_category_ids = $wpdb->get_col($wpdb->prepare("
                        SELECT tt.term_id
                        FROM {$wpdb->term_relationships} tr
                        JOIN {$wpdb->term_taxonomy} tt ON tr.term_taxonomy_id = tt.term_taxonomy_id
                        WHERE tr.object_id = %d AND tt.taxonomy = %s
                    ", $source_post_id, self::SOURCE_TAXONOMY));
                    
                    if (!empty($source_category_ids)) {
                        $target_category_ids = array();
                        
                        foreach ($source_category_ids as $source_category_id) {
                            if (isset($category_mapping[$source_category_id])) {
                                $target_category_ids[] = $category_mapping[$source_category_id];
                            }
                        }
                        
                        if (!empty($target_category_ids)) {
                            $result = wp_set_post_terms($migrated_post->ID, $target_category_ids, self::TARGET_TAXONOMY);
                            if (!is_wp_error($result)) {
                                $results['posts_fixed']++;
                                $results['details']['fixed_posts'][] = array(
                                    'title' => $migrated_post->post_title,
                                    'categories' => count($target_category_ids)
                                );
                            } else {
                                $results['errors'][] = 'Failed to assign categories to: ' . $migrated_post->post_title;
                            }
                        }
                    }
                }
            }
            
            $results['success'] = true;
            
        } catch (Exception $e) {
            $results['errors'][] = 'Fix error: ' . $e->getMessage();
        }
        
        return $results;
    }
    
    /**
     * Add admin page for the fix
     */
    public static function add_fix_admin_page() {
        // Migration fix is now integrated into the main migration under General Settings
        // No separate menu item needed
    }
    
    /**
     * Admin page for the fix
     */
    public static function fix_admin_page() {
        // Handle fix request
        if (isset($_POST['run_fix']) && wp_verify_nonce($_POST['fix_nonce'], 'ml_migration_fix')) {
            $results = self::fix_category_assignments();
            echo '<div class="notice notice-' . ($results['success'] ? 'success' : 'error') . '"><p>';
            if ($results['success']) {
                echo '<strong>🎉 Fix Successful!</strong><br>';
                echo 'Created ' . $results['categories_created'] . ' categories and fixed ' . $results['posts_fixed'] . ' posts.';
            } else {
                echo '<strong>Fix Failed:</strong><br>' . implode('<br>', $results['errors']);
            }
            echo '</p></div>';
        }
        
        // Check current status
        $migrated_posts = get_posts(array(
            'post_type' => self::TARGET_POST_TYPE,
            'post_status' => 'any',
            'posts_per_page' => -1,
            'meta_query' => array(
                array(
                    'key' => '_migrated_from_wp_social_seo',
                    'compare' => 'EXISTS'
                )
            )
        ));
        
        $posts_without_categories = 0;
        foreach ($migrated_posts as $post) {
            $categories = wp_get_post_terms($post->ID, self::TARGET_TAXONOMY);
            if (empty($categories) || is_wp_error($categories)) {
                $posts_without_categories++;
            }
        }
        
        ?>
        <div class="wrap">
            <h1>🔧 Migration Fix</h1>
            <p>Fix category assignments for migrated content blocks.</p>
            
            <div class="card">
                <h2>Current Status</h2>
                <table class="widefat">
                    <tr>
                        <td><strong>Total Migrated Posts:</strong></td>
                        <td><?php echo count($migrated_posts); ?></td>
                    </tr>
                    <tr>
                        <td><strong>Posts Without Categories:</strong></td>
                        <td style="color: <?php echo $posts_without_categories > 0 ? 'red' : 'green'; ?>;">
                            <?php echo $posts_without_categories; ?>
                        </td>
                    </tr>
                </table>
            </div>
            
            <?php if ($posts_without_categories > 0) : ?>
            <div class="card" style="border-left: 4px solid #ffaa00;">
                <h2>🔧 Category Assignment Fix Needed</h2>
                <p>Found <strong style="color: #d63638;"><?php echo $posts_without_categories; ?> posts</strong> without proper category assignments.</p>
                <p>This will:</p>
                <ul>
                    <li>Create missing categories from the source wp-social-seo data</li>
                    <li>Properly assign categories to all migrated posts</li>
                    <li>Enable proper shortcode functionality</li>
                </ul>
                
                <form method="post" action="" style="margin-top: 20px;">
                    <?php wp_nonce_field('ml_migration_fix', 'fix_nonce'); ?>
                    <p>
                        <input type="submit" name="run_fix" class="button button-primary button-large" 
                               value="🔧 Fix Category Assignments Now!" 
                               style="padding: 15px 30px; font-size: 16px;"
                               onclick="return confirm('This will fix category assignments for all migrated posts. Continue?')">
                    </p>
                </form>
            </div>
            <?php else : ?>
            <div class="card" style="border-left: 4px solid #00a32a; background: #f0fff0;">
                <h2>✅ All Categories Assigned!</h2>
                <p>All migrated posts have proper category assignments.</p>
            </div>
            <?php endif; ?>
        </div>
        <?php
    }
}

// Add the fix admin page
add_action('admin_menu', array('MultiLocations_MigrationFix', 'add_fix_admin_page'), 35);