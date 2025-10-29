<?php
/**
 * Placeholder Images Management View
 * 
 * Manages fallback images for country, county, and town levels
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// Handle form submissions
if ($_POST && wp_verify_nonce($_POST['_wpnonce'] ?? '', 'placeholder_images_action')) {
    if (isset($_POST['upload_placeholder'])) {
        $level = sanitize_text_field($_POST['level']);
        
        if (!empty($_FILES['placeholder_image']['name'])) {
            $uploaded_file = $_FILES['placeholder_image'];
            
            // WordPress file upload handling
            if (!function_exists('wp_handle_upload')) {
                require_once(ABSPATH . 'wp-admin/includes/file.php');
            }
            
            $upload_overrides = array('test_form' => false);
            $movefile = wp_handle_upload($uploaded_file, $upload_overrides);
            
            if ($movefile && !isset($movefile['error'])) {
                // Store in options table
                update_option("ml_placeholder_image_{$level}", $movefile['url']);
                echo '<div class="notice notice-success"><p><strong>Success!</strong> ' . ucfirst($level) . ' placeholder image uploaded.</p></div>';
            } else {
                echo '<div class="notice notice-error"><p><strong>Error:</strong> ' . $movefile['error'] . '</p></div>';
            }
        }
    }
    
    if (isset($_POST['delete_placeholder'])) {
        $level = sanitize_text_field($_POST['level']);
        delete_option("ml_placeholder_image_{$level}");
        echo '<div class="notice notice-success"><p><strong>Success!</strong> ' . ucfirst($level) . ' placeholder image deleted.</p></div>';
    }
    
    // Handle footer content submissions
    if (isset($_POST['save_footer_content'])) {
        $footer_text = wp_kses_post($_POST['footer_text'] ?? '');
        update_option('ml_placeholder_footer_text', $footer_text);
        echo '<div class="notice notice-success"><p><strong>Success!</strong> Footer placeholder text saved.</p></div>';
    }
    
    
    if (isset($_POST['upload_footer_image'])) {
        if (!empty($_FILES['footer_image']['name'])) {
            $uploaded_file = $_FILES['footer_image'];
            
            // WordPress file upload handling
            if (!function_exists('wp_handle_upload')) {
                require_once(ABSPATH . 'wp-admin/includes/file.php');
            }
            
            $upload_overrides = array('test_form' => false);
            $movefile = wp_handle_upload($uploaded_file, $upload_overrides);
            
            if ($movefile && !isset($movefile['error'])) {
                update_option('ml_placeholder_footer_image', $movefile['url']);
                echo '<div class="notice notice-success"><p><strong>Success!</strong> Footer placeholder image uploaded.</p></div>';
            } else {
                echo '<div class="notice notice-error"><p><strong>Error:</strong> ' . $movefile['error'] . '</p></div>';
            }
        }
    }
    
    
    // Handle template-specific placeholder submissions (NEW)
    if (isset($_POST['save_template_placeholder'])) {
        $template_id = absint($_POST['template_id']);
        $field_number = absint($_POST['field_number']);
        
        if ($template_id > 0 && $field_number >= 1 && $field_number <= 5) {
            $template_content = wp_kses_post($_POST['template_content'] ?? '');
            $option_name = "ml_template_placeholder_{$template_id}_{$field_number}";
            update_option($option_name, $template_content);
            
            // Get template title for success message
            $template_title = get_the_title($template_id);
            echo '<div class="notice notice-success"><p><strong>Success!</strong> Template placeholder ' . $field_number . ' for "' . esc_html($template_title) . '" saved.</p></div>';
        }
    }
    
    // Handle template-specific snippet submissions (NEW)
    if (isset($_POST['save_template_snippet'])) {
        $template_id = absint($_POST['template_id']);
        $snippet_number = absint($_POST['snippet_number']);
        
        if ($template_id > 0 && $snippet_number >= 1 && $snippet_number <= 5) {
            $template_snippet = sanitize_text_field($_POST['template_snippet'] ?? '');
            $option_name = "ml_template_snippet_{$template_id}_{$snippet_number}";
            update_option($option_name, $template_snippet);
            
            // Get template title for success message
            $template_title = get_the_title($template_id);
            echo '<div class="notice notice-success"><p><strong>Success!</strong> Template snippet ' . $snippet_number . ' for "' . esc_html($template_title) . '" saved.</p></div>';
        }
    }
    
    // Handle service-specific image uploads
    if (isset($_POST['upload_service_image'])) {
        $level = sanitize_text_field($_POST['service_image_level']);
        $template_id = absint($_POST['service_template_id']);
        
        if (!empty($_FILES['service_image']['name']) && $template_id > 0) {
            $uploaded_file = $_FILES['service_image'];
            
            // WordPress file upload handling
            if (!function_exists('wp_handle_upload')) {
                require_once(ABSPATH . 'wp-admin/includes/file.php');
            }
            
            $upload_overrides = array('test_form' => false);
            $movefile = wp_handle_upload($uploaded_file, $upload_overrides);
            
            if ($movefile && !isset($movefile['error'])) {
                // Store in options table with service-specific key
                update_option("ml_service_image_{$level}_{$template_id}", $movefile['url']);
                $template_title = get_the_title($template_id);
                echo '<div class="notice notice-success"><p><strong>Success!</strong> ' . ucfirst($level) . ' service image for "' . esc_html($template_title) . '" uploaded.</p></div>';
            } else {
                echo '<div class="notice notice-error"><p><strong>Error:</strong> ' . $movefile['error'] . '</p></div>';
            }
        }
    }
    
    // Handle service-specific image deletions
    if (isset($_POST['delete_service_image'])) {
        $delete_key = sanitize_text_field($_POST['delete_service_image']);
        list($level, $template_id) = explode('_', $delete_key, 2);
        
        if ($level && $template_id) {
            delete_option("ml_service_image_{$level}_{$template_id}");
            $template_title = get_the_title($template_id);
            echo '<div class="notice notice-success"><p><strong>Success!</strong> ' . ucfirst($level) . ' service image for "' . esc_html($template_title) . '" deleted.</p></div>';
        }
    }
    
    // Handle service-specific footer text
    if (isset($_POST['save_service_footer_text'])) {
        $template_id = absint($_POST['service_footer_template_id']);
        
        if ($template_id > 0) {
            $footer_text = wp_kses_post($_POST['service_footer_text'] ?? '');
            update_option("ml_service_footer_text_{$template_id}", $footer_text);
            
            $template_title = get_the_title($template_id);
            echo '<div class="notice notice-success"><p><strong>Success!</strong> Footer text for "' . esc_html($template_title) . '" saved.</p></div>';
        }
    }
    
    // Handle service-specific footer image uploads
    if (isset($_POST['upload_service_footer_image'])) {
        $template_id = absint($_POST['service_footer_template_id']);
        
        if (!empty($_FILES['service_footer_image']['name']) && $template_id > 0) {
            $uploaded_file = $_FILES['service_footer_image'];
            
            // WordPress file upload handling
            if (!function_exists('wp_handle_upload')) {
                require_once(ABSPATH . 'wp-admin/includes/file.php');
            }
            
            $upload_overrides = array('test_form' => false);
            $movefile = wp_handle_upload($uploaded_file, $upload_overrides);
            
            if ($movefile && !isset($movefile['error'])) {
                update_option("ml_service_footer_image_{$template_id}", $movefile['url']);
                $template_title = get_the_title($template_id);
                echo '<div class="notice notice-success"><p><strong>Success!</strong> Footer image for "' . esc_html($template_title) . '" uploaded.</p></div>';
            } else {
                echo '<div class="notice notice-error"><p><strong>Error:</strong> ' . $movefile['error'] . '</p></div>';
            }
        }
    }
    
    // Handle service-specific footer image deletions
    if (isset($_POST['delete_service_footer_image'])) {
        $template_id = absint($_POST['delete_service_footer_image']);
        
        if ($template_id > 0) {
            delete_option("ml_service_footer_image_{$template_id}");
            $template_title = get_the_title($template_id);
            echo '<div class="notice notice-success"><p><strong>Success!</strong> Footer image for "' . esc_html($template_title) . '" deleted.</p></div>';
        }
    }
    
    if (isset($_POST['delete_footer_image'])) {
        delete_option('ml_placeholder_footer_image');
        echo '<div class="notice notice-success"><p><strong>Success!</strong> Footer placeholder image deleted.</p></div>';
    }
}

// Get current placeholder images
$country_placeholder = get_option('ml_placeholder_image_country', '');
$county_placeholder = get_option('ml_placeholder_image_county', '');
$town_placeholder = get_option('ml_placeholder_image_town', '');

// Get current footer placeholders
$footer_text = get_option('ml_placeholder_footer_text', '');
$footer_image = get_option('ml_placeholder_footer_image', '');


// Get available templates for template-specific placeholders (NEW)
$templates = get_posts(array(
    'post_type' => 'template_content',
    'post_status' => 'publish',
    'posts_per_page' => -1,
    'orderby' => 'title',
    'order' => 'ASC'
));

// Get template placeholders for all templates
$template_placeholders = array();
foreach ($templates as $template) {
    $template_placeholders[$template->ID] = array();
    for ($i = 1; $i <= 5; $i++) {
        $template_placeholders[$template->ID][$i] = get_option("ml_template_placeholder_{$template->ID}_{$i}", '');
    }
}
?>

<div class="wrap">
    <h1><?php _e('Placeholders Management', 'cqp'); ?></h1>



    <!-- Service-Specific Placeholders Widget -->
    <div class="postbox" style="margin-bottom: 20px;">
        <div class="postbox-header">
            <h2 class="hndle">🎯 Service-Specific Placeholders</h2>
        </div>
        <div class="inside">
            <div style="background: #fff3cd; padding: 15px; border: 1px solid #ffc107; border-radius: 5px; margin-bottom: 20px;">
                <h4 style="margin: 0 0 8px 0; color: #856404;">⚡ Complete Service Management</h4>
                <p style="margin: 0; font-size: 13px; color: #856404;">
                    <strong>Purpose:</strong> Set content, images, and footer placeholders specific to each service.
                    <br><strong>Use case:</strong> Wedding Photography vs Videography need different content, images, and footer styles.
                    <br><strong>Benefit:</strong> Higher conversion rates with targeted content for each service type.
                </p>
            </div>
            
            <?php if (empty($templates)): ?>
                <div style="padding: 30px; background: #f9f9f9; border: 2px dashed #ddd; text-align: center;">
                    <h4>No Template Content Found</h4>
                    <p>Create some Template Content posts first, then return here to set template-specific placeholders.</p>
                    <a href="<?php echo admin_url('edit.php?post_type=template_content'); ?>" class="button button-primary">Create Template Content</a>
                </div>
            <?php else: ?>
                
                <!-- Service Selector -->
                <div style="margin-bottom: 20px;">
                    <label for="template_selector" style="font-weight: bold;">Select Service:</label>
                    <select id="template_selector" onchange="showTemplateFields(this.value)" style="margin-left: 10px; padding: 5px;">
                        <option value="">-- Choose a service --</option>
                        <option value="global">🌍 Global Placeholders (Fallback for all services)</option>
                        <?php foreach ($templates as $template): ?>
                            <option value="<?php echo esc_attr($template->ID); ?>"><?php echo esc_html($template->post_title); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <!-- Global Placeholders Section -->
                <div id="template-fields-global" class="template-fields" style="display: none; border: 1px solid #ddd; padding: 20px; border-radius: 5px; background: #fafafa;">
                    <h3 style="margin-top: 0; color: #2271b1;">🌍 Global Placeholders (Fallback for All Services)</h3>
                    
                    <!-- Global Image Section -->
                    <div style="background: white; padding: 15px; border-radius: 5px; margin-bottom: 20px;">
                        <h4 style="margin-top: 0; color: #f57c00;">🖼️ Global Image Placeholders</h4>
                        <p style="font-size: 13px; color: #666; margin-bottom: 15px;">
                            These images are used when no service-specific images are available. They serve as the final fallback for all image shortcodes.
                        </p>
                        
                        <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 15px;">
                            <!-- Country Level -->
                            <div style="border: 1px solid #e0e0e0; padding: 15px; border-radius: 4px; background: #fafafa;">
                                <h5 style="color: #d32f2f; margin-top: 0;">Country Level</h5>
                                <p style="font-size: 11px; color: #666;">Final fallback when no other images available</p>
                                
                                <?php if ($country_placeholder): ?>
                                    <div style="margin: 10px 0;">
                                        <img src="<?php echo esc_url($country_placeholder); ?>" style="max-width: 100%; height: auto; border: 1px solid #ddd;" alt="Country Placeholder">
                                        <p style="font-size: 10px; margin: 5px 0;"><small>Current country placeholder</small></p>
                                        
                                        <form method="post" style="margin-top: 5px;">
                                            <?php wp_nonce_field('placeholder_images_action'); ?>
                                            <input type="hidden" name="level" value="country">
                                            <button type="submit" name="delete_placeholder" class="button button-secondary button-small" onclick="return confirm('Delete country placeholder?')">Delete</button>
                                        </form>
                                    </div>
                                <?php else: ?>
                                    <div style="padding: 15px; background: #f9f9f9; border: 2px dashed #ddd; text-align: center; margin: 10px 0; font-size: 11px;">
                                        <p>No country placeholder set</p>
                                    </div>
                                <?php endif; ?>
                                
                                <form method="post" enctype="multipart/form-data">
                                    <?php wp_nonce_field('placeholder_images_action'); ?>
                                    <input type="hidden" name="level" value="country">
                                    <p style="margin: 8px 0;">
                                        <input type="file" name="placeholder_image" accept="image/*" required style="font-size: 11px;">
                                    </p>
                                    <p style="margin-top: 5px;">
                                        <button type="submit" name="upload_placeholder" class="button button-primary button-small">Upload</button>
                                    </p>
                                </form>
                            </div>

                            <!-- County Level -->
                            <div style="border: 1px solid #e0e0e0; padding: 15px; border-radius: 4px; background: #fafafa;">
                                <h5 style="color: #f57c00; margin-top: 0;">County Level</h5>
                                <p style="font-size: 11px; color: #666;">When no town or service images available</p>
                                
                                <?php if ($county_placeholder): ?>
                                    <div style="margin: 10px 0;">
                                        <img src="<?php echo esc_url($county_placeholder); ?>" style="max-width: 100%; height: auto; border: 1px solid #ddd;" alt="County Placeholder">
                                        <p style="font-size: 10px; margin: 5px 0;"><small>Current county placeholder</small></p>
                                        
                                        <form method="post" style="margin-top: 5px;">
                                            <?php wp_nonce_field('placeholder_images_action'); ?>
                                            <input type="hidden" name="level" value="county">
                                            <button type="submit" name="delete_placeholder" class="button button-secondary button-small" onclick="return confirm('Delete county placeholder?')">Delete</button>
                                        </form>
                                    </div>
                                <?php else: ?>
                                    <div style="padding: 15px; background: #f9f9f9; border: 2px dashed #ddd; text-align: center; margin: 10px 0; font-size: 11px;">
                                        <p>No county placeholder set</p>
                                    </div>
                                <?php endif; ?>
                                
                                <form method="post" enctype="multipart/form-data">
                                    <?php wp_nonce_field('placeholder_images_action'); ?>
                                    <input type="hidden" name="level" value="county">
                                    <p style="margin: 8px 0;">
                                        <input type="file" name="placeholder_image" accept="image/*" required style="font-size: 11px;">
                                    </p>
                                    <p style="margin-top: 5px;">
                                        <button type="submit" name="upload_placeholder" class="button button-primary button-small">Upload</button>
                                    </p>
                                </form>
                            </div>

                            <!-- Town Level -->
                            <div style="border: 1px solid #e0e0e0; padding: 15px; border-radius: 4px; background: #fafafa;">
                                <h5 style="color: #388e3c; margin-top: 0;">Town Level</h5>
                                <p style="font-size: 11px; color: #666;">When no service-specific images available</p>
                                
                                <?php if ($town_placeholder): ?>
                                    <div style="margin: 10px 0;">
                                        <img src="<?php echo esc_url($town_placeholder); ?>" style="max-width: 100%; height: auto; border: 1px solid #ddd;" alt="Town Placeholder">
                                        <p style="font-size: 10px; margin: 5px 0;"><small>Current town placeholder</small></p>
                                        
                                        <form method="post" style="margin-top: 5px;">
                                            <?php wp_nonce_field('placeholder_images_action'); ?>
                                            <input type="hidden" name="level" value="town">
                                            <button type="submit" name="delete_placeholder" class="button button-secondary button-small" onclick="return confirm('Delete town placeholder?')">Delete</button>
                                        </form>
                                    </div>
                                <?php else: ?>
                                    <div style="padding: 15px; background: #f9f9f9; border: 2px dashed #ddd; text-align: center; margin: 10px 0; font-size: 11px;">
                                        <p>No town placeholder set</p>
                                    </div>
                                <?php endif; ?>
                                
                                <form method="post" enctype="multipart/form-data">
                                    <?php wp_nonce_field('placeholder_images_action'); ?>
                                    <input type="hidden" name="level" value="town">
                                    <p style="margin: 8px 0;">
                                        <input type="file" name="placeholder_image" accept="image/*" required style="font-size: 11px;">
                                    </p>
                                    <p style="margin-top: 5px;">
                                        <button type="submit" name="upload_placeholder" class="button button-primary button-small">Upload</button>
                                    </p>
                                </form>
                            </div>
                        </div>
                    </div>

                    <!-- Global Footer Section -->
                    <div style="background: white; padding: 15px; border-radius: 5px; margin-bottom: 20px;">
                        <h4 style="margin-top: 0; color: #673ab7;">🦶 Global Footer Placeholders</h4>
                        <p style="font-size: 13px; color: #666; margin-bottom: 15px;">
                            These footer placeholders are used when no service-specific footer content is available. Used with <code>[town-footer-text]</code> and <code>[town-footer-image]</code> shortcodes.
                        </p>
                        
                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
                            <!-- Footer Text -->
                            <div style="border: 1px solid #e0e0e0; padding: 15px; border-radius: 4px; background: #fafafa;">
                                <h5 style="color: #673ab7; margin-top: 0;">📝 Footer Text</h5>
                                <p style="font-size: 11px; color: #666;">Global footer text fallback</p>
                                
                                <form method="post">
                                    <?php wp_nonce_field('placeholder_images_action'); ?>
                                    <div style="margin: 10px 0;">
                                        <textarea name="footer_text" rows="3" style="width: 100%;" placeholder="Global footer text..."><?php echo esc_textarea($footer_text); ?></textarea>
                                    </div>
                                    <p style="margin-top: 8px;">
                                        <button type="submit" name="save_footer_content" class="button button-primary button-small">Save Footer Text</button>
                                    </p>
                                </form>
                                
                                <?php if ($footer_text): ?>
                                    <div style="background: #f0f8ff; padding: 8px; border-left: 3px solid #2196f3; margin: 10px 0; font-size: 11px;">
                                        <strong>Current:</strong> <?php echo esc_html(wp_trim_words($footer_text, 15, '...')); ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                            
                            <!-- Footer Image -->
                            <div style="border: 1px solid #e0e0e0; padding: 15px; border-radius: 4px; background: #fafafa;">
                                <h5 style="color: #673ab7; margin-top: 0;">🖼️ Footer Image</h5>
                                <p style="font-size: 11px; color: #666;">Global footer image fallback</p>
                                
                                <?php if ($footer_image): ?>
                                    <div style="margin: 10px 0;">
                                        <img src="<?php echo esc_url($footer_image); ?>" style="max-width: 100%; height: auto; border: 1px solid #ddd;" alt="Footer Placeholder">
                                        <p style="font-size: 10px; margin: 5px 0;"><small>Current footer image</small></p>
                                        
                                        <form method="post" style="margin-top: 5px;">
                                            <?php wp_nonce_field('placeholder_images_action'); ?>
                                            <button type="submit" name="delete_footer_image" class="button button-secondary button-small" onclick="return confirm('Delete footer image?')">Delete</button>
                                        </form>
                                    </div>
                                <?php else: ?>
                                    <div style="padding: 15px; background: #f9f9f9; border: 2px dashed #ddd; text-align: center; margin: 10px 0; font-size: 11px;">
                                        <p>No footer image set</p>
                                    </div>
                                <?php endif; ?>
                                
                                <form method="post" enctype="multipart/form-data">
                                    <?php wp_nonce_field('placeholder_images_action'); ?>
                                    <p style="margin: 8px 0;">
                                        <input type="file" name="footer_image" accept="image/*" required style="font-size: 11px;">
                                    </p>
                                    <p style="margin-top: 5px;">
                                        <button type="submit" name="upload_footer_image" class="button button-primary button-small">Upload</button>
                                    </p>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Service-specific content fields (initially hidden) -->
                <?php foreach ($templates as $template): ?>
                    <div id="template-fields-<?php echo $template->ID; ?>" class="template-fields" style="display: none; border: 1px solid #ddd; padding: 20px; border-radius: 5px; background: #fafafa;">
                        <h3 style="margin-top: 0; color: #2271b1;">🎯 <?php echo esc_html($template->post_title); ?> Service Placeholders</h3>
                        
                        <!-- Content Section -->
                        <div style="background: white; padding: 15px; border-radius: 5px; margin-bottom: 20px;">
                            <h4 style="margin-top: 0; color: #d32f2f;">📝 Content Placeholders</h4>
                            <p style="font-size: 13px; color: #666; margin-bottom: 15px;">
                                These placeholders will be used when <code>[town-unique1-<?php echo strtolower(str_replace(' ', '-', $template->post_title)); ?>]</code> through <code>[town-unique5-<?php echo strtolower(str_replace(' ', '-', $template->post_title)); ?>]</code> shortcodes are used but no location-specific content exists.
                            </p>
                            
                            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                    <div style="border: 1px solid #e0e0e0; padding: 15px; border-radius: 4px; background: #fafafa;">
                                        <h5 style="color: #d32f2f; margin-top: 0;">Content <?php echo $i; ?></h5>
                                        <p style="font-size: 11px; color: #666; margin-bottom: 8px;">
                                            <code>[town-unique<?php echo $i; ?>-<?php echo strtolower(str_replace(' ', '-', $template->post_title)); ?>]</code>
                                        </p>
                                        
                                        <form method="post">
                                            <?php wp_nonce_field('placeholder_images_action'); ?>
                                            <input type="hidden" name="template_id" value="<?php echo $template->ID; ?>">
                                            <input type="hidden" name="field_number" value="<?php echo $i; ?>">
                                            
                                            <div style="margin: 10px 0;">
                                                <textarea name="template_content" rows="3" style="width: 100%;" placeholder="Content for <?php echo esc_attr($template->post_title); ?> unique <?php echo $i; ?>..."><?php echo esc_textarea($template_placeholders[$template->ID][$i]); ?></textarea>
                                            </div>
                                            
                                            <p style="margin-top: 8px;">
                                                <button type="submit" name="save_template_placeholder" class="button button-primary button-small">Save</button>
                                            </p>
                                        </form>
                                        
                                        <?php if ($template_placeholders[$template->ID][$i]): ?>
                                            <div style="background: #f0f8ff; padding: 6px; border-left: 3px solid #2196f3; margin: 8px 0; font-size: 11px;">
                                                <strong>Current:</strong> <?php echo esc_html(wp_trim_words($template_placeholders[$template->ID][$i], 10, '...')); ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                <?php endfor; ?>
                            </div>
                        </div>

                        <!-- Snippet Placeholders Section -->
                        <div style="background: white; padding: 15px; border-radius: 5px; margin-bottom: 20px;">
                            <h4 style="margin-top: 0; color: #1976d2;">🎯 Meta Description Snippets</h4>
                            <p style="font-size: 13px; color: #666; margin-bottom: 15px;">
                                Service-specific fallback snippets for <code>[snippet1]</code> through <code>[snippet5]</code> placeholders when location-specific snippets don't exist.
                            </p>
                            
                            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                    <div style="border: 1px solid #e0e0e0; padding: 15px; border-radius: 4px; background: #fafafa;">
                                        <h5 style="color: #1976d2; margin-top: 0;">Snippet <?php echo $i; ?></h5>
                                        <p style="font-size: 11px; color: #666; margin-bottom: 8px;">
                                            <code>[snippet<?php echo $i; ?>]</code> fallback for <?php echo esc_html($template->post_title); ?>
                                        </p>
                                        
                                        <form method="post">
                                            <?php wp_nonce_field('placeholder_images_action'); ?>
                                            <input type="hidden" name="template_id" value="<?php echo $template->ID; ?>">
                                            <input type="hidden" name="snippet_number" value="<?php echo $i; ?>">
                                            
                                            <div style="margin: 10px 0;">
                                                <input type="text" name="template_snippet" maxlength="100" style="width: 100%;" placeholder="Snippet <?php echo $i; ?> fallback for <?php echo esc_attr($template->post_title); ?>..." value="<?php echo esc_attr(get_option("ml_template_snippet_{$template->ID}_{$i}", '')); ?>">
                                            </div>
                                            
                                            <p style="margin-top: 8px;">
                                                <button type="submit" name="save_template_snippet" class="button button-primary button-small">Save</button>
                                            </p>
                                        </form>
                                        
                                        <?php 
                                        $snippet_value = get_option("ml_template_snippet_{$template->ID}_{$i}", '');
                                        if ($snippet_value): ?>
                                            <div style="background: #f0f8ff; padding: 6px; border-left: 3px solid #2196f3; margin: 8px 0; font-size: 11px;">
                                                <strong>Current:</strong> <?php echo esc_html(wp_trim_words($snippet_value, 10, '...')); ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                <?php endfor; ?>
                            </div>
                        </div>
                        
                        <div style="margin-top: 20px; padding: 15px; background: #e3f2fd; border-left: 4px solid #2196f3;">
                            <h4 style="margin: 0 0 8px 0;">📊 Fallback Order for <?php echo esc_html($template->post_title); ?>:</h4>
                            <ol style="margin: 0; font-size: 13px;">
                                <li><strong>Location Content:</strong> Town-specific content (highest priority)</li>
                                <li><strong>Template Placeholder:</strong> These placeholders (what you're setting here)</li>
                                <li><strong>Global Placeholder:</strong> The global unique content placeholders above</li>
                                <li><strong>Empty:</strong> No content shown</li>
                            </ol>
                        </div>
                    </div>
                <?php endforeach; ?>
                
            <?php endif; ?>
        </div>
    </div>

    <!-- Usage Tips Widget -->
    <div class="postbox">
        <div class="postbox-header">
            <h2 class="hndle">💡 Usage Tips & Best Practices</h2>
        </div>
        <div class="inside">
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 30px;">
                <div>
                    <h4>Image Guidelines:</h4>
                    <ul style="font-size: 13px;">
                        <li><strong>Generic Images:</strong> Use images that work well for any location in that level</li>
                        <li><strong>Consistent Sizing:</strong> Keep all placeholders the same dimensions for consistent layouts</li>
                        <li><strong>SEO Friendly:</strong> Choose images that are relevant to your business/service</li>
                        <li><strong>Recommended Sizes:</strong> 800×600px or 1200×800px for best results</li>
                    </ul>
                </div>
                <div>
                    <h4>Content Guidelines:</h4>
                    <ul style="font-size: 13px;">
                        <li><strong>Generic Content:</strong> Write content that works for any location</li>
                        <li><strong>Brand Consistent:</strong> Keep messaging aligned with your brand voice</li>
                        <li><strong>Call-to-Action:</strong> Include relevant CTAs in placeholder content</li>
                        <li><strong>SEO Optimized:</strong> Use relevant keywords and phrases</li>
                    </ul>
                </div>
            </div>
            
            <div style="background: #f0f8ff; padding: 15px; border-left: 4px solid #2196f3; margin: 15px 0;">
                <h4 style="margin-top: 0;">📋 Available Shortcodes:</h4>
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; font-size: 12px;">
                    <div>
                        <strong>Footer Content:</strong><br>
                        <code>[town-footer-text]</code><br>
                        <code>[town-footer-image]</code>
                    </div>
                    <div>
                        <strong>Location Images:</strong><br>
                        <code>[town-image]</code><br>
                        <code>[town-image1]</code> through <code>[town-image5]</code>
                    </div>
                </div>
                <div style="margin-top: 15px; padding: 10px; background: #fff3cd; border-radius: 4px;">
                    <strong>📝 Template-Specific Content:</strong><br>
                    Service-specific shortcodes like <code>[town-unique1-wedding-photography]</code>, <code>[town-unique1-wedding-videography]</code>, etc.<br>
                    <small>Each template service has completely separate fallback content for maximum flexibility.</small>
                </div>
        </div>
    </div>

    <!-- Info Widget (moved to bottom for better UX) -->
    <div class="postbox" style="margin-bottom: 20px;">
        <div class="postbox-header">
            <h2 class="hndle">📸 How Placeholders Work</h2>
        </div>
        <div class="inside">
            <p><strong>Purpose:</strong> Placeholders provide fallback content when shortcodes are used on non-location pages.</p>
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin: 15px 0;">
                <div>
                    <h4>Image Placeholder Fallback Order:</h4>
                    <ol style="font-size: 13px;">
                        <li><strong>Town Images:</strong> First tries location-specific images</li>
                        <li><strong>Town Placeholder:</strong> If no town images</li>
                        <li><strong>County Placeholder:</strong> If no town placeholder</li>
                        <li><strong>Country Placeholder:</strong> If no county placeholder</li>
                        <li><strong>Default:</strong> Generic plugin placeholder</li>
                    </ol>
                </div>
                <div>
                    <h4>Content Placeholder Fallback Order:</h4>
                    <ol style="font-size: 13px;">
                        <li><strong>Location Content:</strong> Town-specific content</li>
                        <li><strong>Global Placeholder:</strong> Admin-set fallback content</li>
                        <li><strong>Fallback Attribute:</strong> Shortcode fallback parameter</li>
                        <li><strong>Empty:</strong> No content shown</li>
                    </ol>
                </div>
            </div>
            <p><strong>Recommended Sizes:</strong> 800×600px or 1200×800px for best results across all layouts.</p>
        </div>
    </div>
</div>

<script type="text/javascript">
// JavaScript for template field visibility
function showTemplateFields(templateId) {
    // Hide all template fields
    var templateFields = document.querySelectorAll('.template-fields');
    templateFields.forEach(function(field) {
        field.style.display = 'none';
    });
    
    // Show selected template fields
    if (templateId) {
        var selectedField = document.getElementById('template-fields-' + templateId);
        if (selectedField) {
            selectedField.style.display = 'block';
        }
    }
}
</script>