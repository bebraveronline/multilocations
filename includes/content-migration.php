<?php
/**
 * Content Migration Utility
 * 
 * Migrates content from wp-social-seo plugin to multi-locations content blocks
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

class MultiLocations_ContentMigration {
    
    const SOURCE_POST_TYPE = 'social_random_texts';
    const SOURCE_TAXONOMY = 'randomizer_category';
    const TARGET_POST_TYPE = 'ml_content_block';
    const TARGET_TAXONOMY = 'ml_content_category';
    
    /**
     * Run the migration process
     */
    public static function migrate_content() {
        $results = array(
            'success' => false,
            'migrated_posts' => 0,
            'migrated_categories' => 0,
            'errors' => array(),
            'details' => array()
        );
        
        try {
            // Check if source content exists
            $source_posts = get_posts(array(
                'post_type' => self::SOURCE_POST_TYPE,
                'post_status' => 'any',
                'posts_per_page' => -1
            ));
            
            if (empty($source_posts)) {
                $results['errors'][] = 'No content found in wp-social-seo to migrate';
                return $results;
            }
            
            // Migrate categories first
            $category_mapping = self::migrate_categories();
            $results['migrated_categories'] = count($category_mapping);
            $results['details']['category_mapping'] = $category_mapping;
            
            // Migrate posts
            foreach ($source_posts as $source_post) {
                $migrated_post = self::migrate_single_post($source_post, $category_mapping);
                if ($migrated_post) {
                    $results['migrated_posts']++;
                    $results['details']['migrated_posts'][] = array(
                        'source_id' => $source_post->ID,
                        'target_id' => $migrated_post,
                        'title' => $source_post->post_title
                    );
                } else {
                    $results['errors'][] = 'Failed to migrate post: ' . $source_post->post_title;
                }
            }
            
            $results['success'] = true;
            
        } catch (Exception $e) {
            $results['errors'][] = 'Migration error: ' . $e->getMessage();
        }
        
        return $results;
    }
    
    /**
     * Migrate categories from source to target taxonomy
     */
    private static function migrate_categories() {
        $category_mapping = array();
        
        // Get all source categories
        $source_categories = get_terms(array(
            'taxonomy' => self::SOURCE_TAXONOMY,
            'hide_empty' => false
        ));
        
        if (is_wp_error($source_categories)) {
            return $category_mapping;
        }
        
        foreach ($source_categories as $source_category) {
            // Check if target category already exists
            $existing_term = get_term_by('slug', $source_category->slug, self::TARGET_TAXONOMY);
            
            if ($existing_term) {
                $category_mapping[$source_category->term_id] = $existing_term->term_id;
            } else {
                // Create new category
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
                }
            }
        }
        
        return $category_mapping;
    }
    
    /**
     * Migrate a single post
     */
    private static function migrate_single_post($source_post, $category_mapping) {
        // Create new content block
        $new_post_data = array(
            'post_title' => $source_post->post_title,
            'post_content' => $source_post->post_content,
            'post_excerpt' => $source_post->post_excerpt,
            'post_status' => 'publish',
            'post_type' => self::TARGET_POST_TYPE,
            'post_date' => $source_post->post_date,
            'post_author' => $source_post->post_author
        );
        
        $new_post_id = wp_insert_post($new_post_data);
        
        if (is_wp_error($new_post_id) || !$new_post_id) {
            return false;
        }
        
        // Migrate categories
        $source_categories = wp_get_post_terms($source_post->ID, self::SOURCE_TAXONOMY);
        if (!is_wp_error($source_categories) && !empty($source_categories)) {
            $target_category_ids = array();
            
            foreach ($source_categories as $source_category) {
                if (isset($category_mapping[$source_category->term_id])) {
                    $target_category_ids[] = $category_mapping[$source_category->term_id];
                }
            }
            
            if (!empty($target_category_ids)) {
                wp_set_post_terms($new_post_id, $target_category_ids, self::TARGET_TAXONOMY);
            }
        }
        
        // Copy featured image if exists
        $featured_image_id = get_post_thumbnail_id($source_post->ID);
        if ($featured_image_id) {
            set_post_thumbnail($new_post_id, $featured_image_id);
        }
        
        // Add migration meta
        update_post_meta($new_post_id, '_migrated_from_wp_social_seo', $source_post->ID);
        update_post_meta($new_post_id, '_migration_date', current_time('mysql'));
        
        return $new_post_id;
    }
    
    /**
     * Get migration status
     */
    public static function get_migration_status() {
        $status = array(
            'source_content_available' => false,
            'source_posts_count' => 0,
            'source_categories_count' => 0,
            'target_posts_count' => 0,
            'target_categories_count' => 0,
            'migration_completed' => false,
            'migrated_posts' => array()
        );
        
        // Check source content
        $source_posts = get_posts(array(
            'post_type' => self::SOURCE_POST_TYPE,
            'post_status' => 'any',
            'posts_per_page' => -1
        ));
        
        if (!empty($source_posts)) {
            $status['source_content_available'] = true;
            $status['source_posts_count'] = count($source_posts);
        }
        
        $source_categories = get_terms(array(
            'taxonomy' => self::SOURCE_TAXONOMY,
            'hide_empty' => false
        ));
        
        if (!is_wp_error($source_categories)) {
            $status['source_categories_count'] = count($source_categories);
        }
        
        // Check target content
        $target_posts = get_posts(array(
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
        
        $status['target_posts_count'] = count($target_posts);
        
        $target_categories = get_terms(array(
            'taxonomy' => self::TARGET_TAXONOMY,
            'hide_empty' => false
        ));
        
        if (!is_wp_error($target_categories)) {
            $status['target_categories_count'] = count($target_categories);
        }
        
        // Check if migration is completed
        if ($status['source_posts_count'] > 0 && $status['target_posts_count'] >= $status['source_posts_count']) {
            $status['migration_completed'] = true;
        }
        
        // Get migrated posts details
        foreach ($target_posts as $post) {
            $source_id = get_post_meta($post->ID, '_migrated_from_wp_social_seo', true);
            $migration_date = get_post_meta($post->ID, '_migration_date', true);
            $categories = wp_get_post_terms($post->ID, self::TARGET_TAXONOMY, array('fields' => 'names'));
            
            $status['migrated_posts'][] = array(
                'id' => $post->ID,
                'title' => $post->post_title,
                'source_id' => $source_id,
                'migration_date' => $migration_date,
                'categories' => is_array($categories) ? $categories : array()
            );
        }
        
        return $status;
    }
    
    /**
     * Create sample content for testing
     */
    public static function create_sample_content() {
        // Create sample categories
        $categories = array(
            'footer' => 'Footer content blocks',
            'header' => 'Header content blocks', 
            'sidebar' => 'Sidebar content blocks',
            'testimonials' => 'Customer testimonials'
        );
        
        $created_categories = array();
        foreach ($categories as $slug => $description) {
            $term = wp_insert_term($slug, self::TARGET_TAXONOMY, array(
                'description' => $description,
                'slug' => $slug
            ));
            
            if (!is_wp_error($term)) {
                $created_categories[$slug] = $term['term_id'];
            }
        }
        
        // Create sample content blocks
        $sample_content = array(
            array(
                'title' => 'Footer Contact Info',
                'content' => '<p>Contact us today for your {service} needs in {town}, {county}. Call us on <strong>028 1234 5678</strong> or email info@example.com</p>',
                'category' => 'footer'
            ),
            array(
                'title' => 'Footer Social Links', 
                'content' => '<p>Follow us on social media for the latest updates about our {service} services in {county}.</p><div class="social-links">Facebook | Twitter | Instagram</div>',
                'category' => 'footer'
            ),
            array(
                'title' => 'Welcome Header',
                'content' => '<h2>Welcome to {county}\'s Premier {service} Provider</h2><p>Serving {town} and surrounding areas with excellence since 2010.</p>',
                'category' => 'header'
            ),
            array(
                'title' => 'Customer Testimonial',
                'content' => '<blockquote>"Excellent service in {town}! Highly recommended for anyone looking for quality {service} in {county}." - Happy Customer</blockquote>',
                'category' => 'testimonials'
            )
        );
        
        $created_posts = array();
        foreach ($sample_content as $content) {
            if (isset($created_categories[$content['category']])) {
                $post_id = wp_insert_post(array(
                    'post_title' => $content['title'],
                    'post_content' => $content['content'],
                    'post_status' => 'publish',
                    'post_type' => self::TARGET_POST_TYPE
                ));
                
                if (!is_wp_error($post_id) && $post_id) {
                    wp_set_post_terms($post_id, array($created_categories[$content['category']]), self::TARGET_TAXONOMY);
                    $created_posts[] = $post_id;
                }
            }
        }
        
        return array(
            'categories' => count($created_categories),
            'posts' => count($created_posts),
            'category_ids' => $created_categories,
            'post_ids' => $created_posts
        );
    }
    
    /**
     * Clean up migrated content (for testing)
     */
    public static function cleanup_migrated_content() {
        $deleted = array('posts' => 0, 'categories' => 0);
        
        // Delete migrated posts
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
        
        foreach ($migrated_posts as $post) {
            if (wp_delete_post($post->ID, true)) {
                $deleted['posts']++;
            }
        }
        
        // Delete empty categories
        $categories = get_terms(array(
            'taxonomy' => self::TARGET_TAXONOMY,
            'hide_empty' => true
        ));
        
        if (!is_wp_error($categories)) {
            foreach ($categories as $category) {
                if ($category->count == 0) {
                    if (wp_delete_term($category->term_id, self::TARGET_TAXONOMY)) {
                        $deleted['categories']++;
                    }
                }
            }
        }
        
        return $deleted;
    }
    
    /**
     * Generate comparison report
     */
    public static function generate_comparison_report() {
        $report = array(
            'shortcodes' => array(
                'old_format' => array(),
                'new_format' => array(),
                'migration_guide' => array()
            ),
            'categories' => array(),
            'content_blocks' => array()
        );
        
        // Get source categories
        $source_categories = get_terms(array(
            'taxonomy' => self::SOURCE_TAXONOMY,
            'hide_empty' => false
        ));
        
        if (!is_wp_error($source_categories)) {
            foreach ($source_categories as $category) {
                $report['shortcodes']['old_format'][] = '[wps-random-content cat="' . $category->slug . '"]';
                $report['shortcodes']['new_format'][] = '[ml-content cat="' . $category->slug . '"]';
                $report['shortcodes']['migration_guide'][] = array(
                    'category' => $category->name,
                    'old' => '[wps-random-content cat="' . $category->slug . '"]',
                    'new' => '[ml-content cat="' . $category->slug . '"]',
                    'description' => 'Replace in templates, pages, and widgets'
                );
                
                $report['categories'][] = array(
                    'name' => $category->name,
                    'slug' => $category->slug,
                    'count' => $category->count,
                    'description' => $category->description
                );
            }
        }
        
        return $report;
    }
}