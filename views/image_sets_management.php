<style type="text/css">
    .image-sets-container {
        max-width: 1200px;
        margin: 20px 0;
    }
    .image-set-item {
        background: #fff;
        border: 1px solid #ddd;
        border-radius: 4px;
        margin-bottom: 20px;
        padding: 20px;
    }
    .image-set-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 15px;
        border-bottom: 1px solid #eee;
        padding-bottom: 10px;
    }
    .image-set-name {
        font-size: 18px;
        font-weight: 600;
        color: #23282d;
        background: #f7f7f7;
        padding: 4px 12px;
        border-radius: 3px;
        font-family: monospace;
    }
    .image-set-usage {
        font-size: 12px;
        color: #666;
        background: #e1f5fe;
        padding: 2px 8px;
        border-radius: 10px;
    }
    .image-gallery {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(150px, 1fr));
        gap: 15px;
        margin-bottom: 15px;
    }
    .image-item {
        position: relative;
        border: 2px solid #ddd;
        border-radius: 4px;
        overflow: hidden;
        aspect-ratio: 1;
        background: #f9f9f9;
    }
    .image-item img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        display: block;
    }
    .image-delete {
        position: absolute;
        top: 5px;
        right: 5px;
        background: #f44336;
        color: white;
        border: none;
        border-radius: 50%;
        width: 24px;
        height: 24px;
        font-size: 12px;
        cursor: pointer;
        display: none;
    }
    .image-item:hover .image-delete {
        display: block;
    }
    .image-delete:hover {
        background: #d32f2f;
    }
    .upload-area {
        border: 2px dashed #ccc;
        border-radius: 4px;
        padding: 20px;
        text-align: center;
        background: #fafafa;
        cursor: pointer;
        transition: border-color 0.3s;
    }
    .upload-area:hover {
        border-color: #2196f3;
        background: #f0f8ff;
    }
    .upload-area.dragover {
        border-color: #2196f3;
        background: #e3f2fd;
    }
    .stats-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 20px;
        margin-bottom: 30px;
    }
    .stat-card {
        background: #fff;
        border: 1px solid #ddd;
        border-radius: 4px;
        padding: 20px;
        text-align: center;
    }
    .stat-number {
        font-size: 32px;
        font-weight: bold;
        color: #0073aa;
        display: block;
    }
    .stat-label {
        font-size: 14px;
        color: #666;
        margin-top: 5px;
    }
    .add-set-form {
        background: #f9f9f9;
        border: 1px solid #ddd;
        border-radius: 4px;
        padding: 20px;
        margin-bottom: 30px;
    }
    .form-row {
        margin-bottom: 15px;
    }
    .form-row label {
        display: block;
        margin-bottom: 5px;
        font-weight: 600;
    }
    .form-row input, .form-row textarea {
        width: 100%;
        max-width: 500px;
        padding: 8px;
        border: 1px solid #ddd;
        border-radius: 3px;
    }
    .form-row textarea {
        height: 60px;
        resize: vertical;
    }
    .help-text {
        font-size: 13px;
        color: #666;
        margin-top: 5px;
    }
    .shortcode-example {
        background: #f0f8ff;
        border: 1px solid #b3d9ff;
        border-radius: 3px;
        padding: 10px;
        margin-top: 10px;
        font-family: monospace;
        font-size: 13px;
    }
    .image-set-stats {
        font-size: 13px;
        color: #666;
        margin-top: 10px;
    }
    .upload-progress {
        margin-top: 10px;
        display: none;
    }
    .progress-bar {
        width: 100%;
        height: 20px;
        background: #f0f0f0;
        border-radius: 10px;
        overflow: hidden;
    }
    .progress-fill {
        height: 100%;
        background: #4caf50;
        transition: width 0.3s;
    }
</style>

<div class="wrap">
    <div style="background: #f0f0f1; padding: 15px; margin: 20px 0; border-left: 4px solid #0073aa;">
        <h3>🔧 Troubleshooting</h3>
        <p>If shortcodes aren't updating or images aren't showing, try clearing all caches:</p>
        <button type="button" id="force-clear-cache" class="button button-secondary">
            Clear All Caches & Refresh Shortcodes
        </button>
        <span id="cache-clear-status" style="margin-left: 10px;"></span>
        <br><br>
        <p><strong>Alternative:</strong> <a href="<?php echo add_query_arg('ml_force_cache_clear', '1'); ?>" class="button button-secondary">Force Clear via PHP</a></p>
        <p><strong>Nuclear Option:</strong> <a href="<?php echo add_query_arg('ml_reset_everything', '1'); ?>" class="button button-secondary" onclick="return confirm('This will completely reset the plugin and clear all caches. Continue?')">Complete Plugin Reset</a></p>
        <p><strong>Emergency Cache Clear:</strong> <a href="<?php echo add_query_arg('ml_emergency_cache_clear', '1'); ?>" class="button button-secondary">Emergency Cache Clear + Force Refresh</a></p>
        <p><strong>Elementor Emergency:</strong> <a href="<?php echo add_query_arg('ml_fix_elementor', '1'); ?>" class="button button-secondary" onclick="return confirm('This will convert your Elementor pages back to WordPress editor so you can edit them. Continue?')">Convert Elementor Pages to WordPress Editor</a></p>
    </div>
    
    <?php
    // Handle PHP-based cache clearing
    if (isset($_GET['ml_force_cache_clear']) && current_user_can('manage_options')) {
        if (class_exists('MultiLocations_ImageSets')) {
            MultiLocations_ImageSets::force_refresh();
            echo '<div class="notice notice-success"><p>✓ All caches cleared successfully via PHP!</p></div>';
        }
    }
    
    // Handle complete plugin reset
    if (isset($_GET['ml_reset_everything']) && current_user_can('manage_options')) {
        if (class_exists('MultiLocations_ImageSets')) {
            // Clear ALL plugin options
            delete_option('ml_image_sets_tables_created');
            delete_option('ml_image_sets_version');
            delete_option('ml_shortcodes_registered');
            delete_option('ml_template_content_rewrites_flushed');
            delete_option('ml_url_handler_version');
            
            // Force recreate everything
            MultiLocations_ImageSets::create_tables();
            MultiLocations_ImageSets::force_refresh();
            
            echo '<div class="notice notice-success"><p>✓ Complete plugin reset completed! All systems reinitialized.</p></div>';
        }
    }
    
    // Handle emergency cache clear
    if (isset($_GET['ml_emergency_cache_clear']) && current_user_can('manage_options')) {
        // Clear absolutely everything
        if (class_exists('MultiLocations_ImageSets')) {
            MultiLocations_ImageSets::force_refresh();
        }
        
        // Clear all WordPress caches
        wp_cache_flush();
        
        // Clear all options caches
        wp_cache_delete('alloptions', 'options');
        wp_cache_delete('notoptions', 'options');
        
        // Clear all transients
        global $wpdb;
        $wpdb->query("DELETE FROM {$wpdb->options} WHERE option_name LIKE '_transient_%'");
        $wpdb->query("DELETE FROM {$wpdb->options} WHERE option_name LIKE '_site_transient_%'");
        
        // Force rewrite rules flush
        flush_rewrite_rules(true);
        
        // Add timestamp to force browser refresh
        $timestamp = time();
        
        echo '<div class="notice notice-success"><p>✓ Emergency cache clear completed! Timestamp: ' . $timestamp . '</p></div>';
        echo '<script>
            setTimeout(function() {
                window.location.href = window.location.pathname + "?page=ml-image-sets&cache_cleared=' . $timestamp . '";
            }, 2000);
        </script>';
    }
    
    // Handle Elementor emergency fix
    if (isset($_GET['ml_fix_elementor']) && current_user_can('manage_options')) {
        // Get all pages that use Elementor
        $elementor_pages = get_posts(array(
            'post_type' => 'page',
            'posts_per_page' => -1,
            'meta_query' => array(
                array(
                    'key' => '_elementor_edit_mode',
                    'compare' => 'EXISTS'
                )
            )
        ));
        
        $converted_count = 0;
        foreach ($elementor_pages as $page) {
            MultiLocations_ImageSets::convert_page_to_gutenberg($page->ID);
            $converted_count++;
        }
        
        echo '<div class="notice notice-success"><p>✓ Converted ' . $converted_count . ' Elementor pages to WordPress editor. You can now edit them normally!</p></div>';
    }
    ?>

    <?php
    // Load image sets functionality
    if (!class_exists('MultiLocations_ImageSets')) {
        require_once __DIR__ . '/../includes/image-sets.php';
    }

    // Handle form submissions
    $message = '';
    $error = '';

    if ($_POST) {
        if (isset($_POST['action']) && $_POST['action'] === 'add_image_set') {
            if (wp_verify_nonce($_POST['_wpnonce'], 'add_image_set')) {
                $set_name = sanitize_text_field($_POST['set_name'] ?? '');
                $description = sanitize_textarea_field($_POST['description'] ?? '');

                if (!empty($set_name)) {
                    $set_id = MultiLocations_ImageSets::add_image_set($set_name, $description);
                    if ($set_id) {
                        $message = "Image set '{$set_name}' created successfully!";
                    } else {
                        $error = 'Failed to create image set. Name may already exist.';
                    }
                } else {
                    $error = 'Please provide a set name.';
                }
            }
        } elseif (isset($_POST['action']) && $_POST['action'] === 'delete_image_set') {
            if (wp_verify_nonce($_POST['_wpnonce'], 'delete_image_set')) {
                $id = intval($_POST['set_id'] ?? 0);
                if (MultiLocations_ImageSets::delete_image_set($id)) {
                    $message = "Image set deleted successfully!";
                } else {
                    $error = 'Failed to delete image set.';
                }
            }
        }
    }

    // Get current image sets and stats
    $image_sets = MultiLocations_ImageSets::get_all_image_sets();
    $stats = MultiLocations_ImageSets::get_statistics();
    ?>

    <?php if ($message): ?>
        <div class="notice notice-success"><p><?php echo esc_html($message); ?></p></div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="notice notice-error"><p><?php echo esc_html($error); ?></p></div>
    <?php endif; ?>

    <!-- Statistics -->
    <div class="stats-grid">
        <div class="stat-card">
            <span class="stat-number"><?php echo $stats['total_sets']; ?></span>
            <div class="stat-label">Image Sets</div>
        </div>
        <div class="stat-card">
            <span class="stat-number"><?php echo $stats['total_images']; ?></span>
            <div class="stat-label">Total Images</div>
        </div>
        <div class="stat-card">
            <span class="stat-number"><?php echo $stats['total_size_mb']; ?>MB</span>
            <div class="stat-label">Storage Used</div>
        </div>
        <div class="stat-card">
            <span class="stat-number"><?php echo $stats['most_used_count']; ?></span>
            <div class="stat-label">Most Used: <?php echo esc_html($stats['most_used_set']); ?></div>
        </div>
    </div>

    <!-- Add New Image Set Form -->
    <div class="add-set-form">
        <h2><?php _e('Create New Image Set', 'cqp'); ?></h2>
        <form method="post" id="image-set-form">
            <?php wp_nonce_field('add_image_set'); ?>
            <input type="hidden" name="action" value="add_image_set">
            
            <div class="form-row">
                <label for="set_name"><?php _e('Set Name', 'cqp'); ?></label>
                <input type="text" id="set_name" name="set_name" required 
                       placeholder="wedding-venue" pattern="[a-zA-Z0-9\-_]+" onblur="updateShortcodeExample()">
                <div class="help-text">
                    <?php _e('Use lowercase letters, numbers, hyphens, and underscores only. This becomes your shortcode name.', 'cqp'); ?>
                </div>
                <div id="shortcode-example" class="shortcode-example" style="display: none;">
                    <strong>Shortcode:</strong> [ml=gallery"<span id="shortcode-name">set-name</span>"]
                </div>
            </div>
            
            <div class="form-row">
                <label for="description"><?php _e('Description', 'cqp'); ?></label>
                <textarea id="description" name="description" 
                          placeholder="Describe what type of images this set contains..."></textarea>
                <div class="help-text">
                    <?php _e('Optional description to help you remember what this image set is for.', 'cqp'); ?>
                </div>
            </div>
            
            <button type="submit" class="button button-primary"><?php _e('Create Image Set', 'cqp'); ?></button>
        </form>
    </div>

    <!-- Existing Image Sets -->
    <div class="image-sets-container">
        <h2><?php _e('Existing Image Sets', 'cqp'); ?></h2>
        
        <?php if (empty($image_sets)): ?>
            <p><?php _e('No image sets created yet. Create your first image set above!', 'cqp'); ?></p>
        <?php else: ?>
            <?php foreach ($image_sets as $set): ?>
                <div class="image-set-item">
                    <div class="image-set-header">
                        <div>
                            <span class="image-set-name">[gallery-<?php echo esc_html($set['set_name']); ?>]</span>
                            <?php if ($set['image_count'] > 0): ?>
                                <span class="image-set-usage"><?php echo $set['image_count']; ?> images</span>
                            <?php endif; ?>
                            <?php if ($set['usage_count'] > 0): ?>
                                <span class="image-set-usage"><?php echo $set['usage_count']; ?> uses</span>
                            <?php endif; ?>
                        </div>
                        <div>
                            <form method="post" style="display: inline;" onsubmit="return confirm('Are you sure you want to delete this image set and all its images?');">
                                <?php wp_nonce_field('delete_image_set'); ?>
                                <input type="hidden" name="action" value="delete_image_set">
                                <input type="hidden" name="set_id" value="<?php echo esc_attr($set['id']); ?>">
                                <button type="submit" class="button button-secondary button-small">
                                    <?php _e('Delete Set', 'cqp'); ?>
                                </button>
                            </form>
                        </div>
                    </div>
                    
                    <?php if (!empty($set['description'])): ?>
                        <p><em><?php echo esc_html($set['description']); ?></em></p>
                    <?php endif; ?>
                    
                    <!-- Image Gallery -->
                    <div class="image-gallery" id="gallery-<?php echo $set['id']; ?>">
                        <?php
                        $images = MultiLocations_ImageSets::get_set_images($set['id']);
                        foreach ($images as $image):
                        ?>
                            <div class="image-item" data-image-id="<?php echo $image->id; ?>">
                                <img src="<?php echo esc_url($image->image_url); ?>" 
                                     alt="<?php echo esc_attr($image->image_alt); ?>" 
                                     title="<?php echo esc_attr($image->image_title); ?>">
                                <button class="image-delete" onclick="deleteImage(<?php echo $image->id; ?>, this)" title="Delete this image">×</button>
                            </div>
                        <?php endforeach; ?>
                        
                        <!-- Upload Area -->
                        <div class="upload-area" onclick="document.getElementById('upload-<?php echo $set['id']; ?>').click()">
                            <div>📷</div>
                            <div>Click or drag images here</div>
                            <div style="font-size: 12px; color: #666;">JPG, PNG, GIF, WebP</div>
                            <input type="file" id="upload-<?php echo $set['id']; ?>" 
                                   multiple accept="image/*" style="display: none;" 
                                   onchange="uploadImages(<?php echo $set['id']; ?>, this.files)">
                        </div>
                    </div>
                    
                    <!-- Upload Progress -->
                    <div class="upload-progress" id="progress-<?php echo $set['id']; ?>">
                        <div class="progress-bar">
                            <div class="progress-fill" style="width: 0%"></div>
                        </div>
                        <div class="progress-text">Uploading...</div>
                    </div>
                    
                    <div class="image-set-stats">
                        <?php printf(__('Created: %s | Shortcode: [ml=gallery"%s"]', 'cqp'), 
                            date('M j, Y', strtotime($set['created'])), 
                            esc_html($set['set_name'])
                        ); ?>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <!-- Usage Instructions -->
    <div class="postbox">
        <h2 class="hndle"><span><?php _e('How to Use Image Sets', 'cqp'); ?></span></h2>
        <div class="inside">
            <ol>
                <li><strong><?php _e('Create image sets:', 'cqp'); ?></strong> <?php _e('Define a set name like "wedding-venue" and upload 5+ images', 'cqp'); ?></li>
                <li><strong><?php _e('Use in content:', 'cqp'); ?></strong> <?php _e('Type [gallery-wedding-venue] anywhere in your content', 'cqp'); ?></li>
                <li><strong><?php _e('Location variation:', 'cqp'); ?></strong> <?php _e('Each location will randomly display a different image from the set', 'cqp'); ?></li>
            </ol>
            
            <h4><?php _e('Shortcode Options:', 'cqp'); ?></h4>
            <p><code>[gallery-wedding-venue]</code> - Basic usage</p>
            <p><code>[gallery-wedding-venue width="300" height="200"]</code> - With dimensions</p>
            <p><code>[images-photographer-action class="hero-image"]</code> - With custom CSS class</p>
            
            <h4><?php _e('Benefits:', 'cqp'); ?></h4>
            <ul>
                <li>✅ Different images across location pages automatically</li>
                <li>✅ Same location always shows same image (consistent)</li>
                <li>✅ Works with both pages and subdomains</li>
                <li>✅ Easy drag & drop image management</li>
                <li>✅ Supports all common image formats</li>
            </ul>
        </div>
    </div>
</div>

<script>
// Ensure ajaxurl is available
if (typeof ajaxurl === 'undefined') {
    var ajaxurl = '<?php echo admin_url('admin-ajax.php'); ?>';
}

function updateShortcodeExample() {
    const setName = document.getElementById('set_name').value;
    const example = document.getElementById('shortcode-example');
    const nameSpan = document.getElementById('shortcode-name');
    
    if (setName) {
        // Clean the name for shortcode display
        const cleanName = setName.toLowerCase().replace(/[^a-zA-Z0-9\-_]/g, '-').replace(/-+/g, '-').replace(/^-|-$/g, '');
        nameSpan.textContent = cleanName;
        example.style.display = 'block';
    } else {
        example.style.display = 'none';
    }
}

function uploadImages(setId, files) {
    if (!files || files.length === 0) {
        return;
    }
    
    const progressContainer = document.getElementById('progress-' + setId);
    const progressFill = progressContainer.querySelector('.progress-fill');
    const progressText = progressContainer.querySelector('.progress-text');
    
    progressContainer.style.display = 'block';
    progressText.textContent = 'Uploading ' + files.length + ' image(s)...';
    
    const formData = new FormData();
    formData.append('action', 'ml_upload_images');
    formData.append('set_id', setId);
    formData.append('nonce', '<?php echo wp_create_nonce('ml_image_sets'); ?>');
    
    for (let i = 0; i < files.length; i++) {
        formData.append('images[]', files[i]);
    }
    
    const xhr = new XMLHttpRequest();
    
    xhr.upload.addEventListener('progress', function(e) {
        if (e.lengthComputable) {
            const percentComplete = (e.loaded / e.total) * 100;
            progressFill.style.width = percentComplete + '%';
        }
    });
    
    xhr.addEventListener('load', function() {
        progressContainer.style.display = 'none';
        
        try {
            const response = JSON.parse(xhr.responseText);
            if (response.success) {
                showMessage('Images uploaded successfully: ' + response.data.message, 'success');
                location.reload(); // Refresh to show new images
            } else {
                showMessage('Upload failed: ' + response.data, 'error');
            }
        } catch (e) {
            showMessage('Upload failed: Invalid response', 'error');
        }
    });
    
    xhr.addEventListener('error', function() {
        progressContainer.style.display = 'none';
        showMessage('Upload failed: Network error', 'error');
    });
    
    xhr.open('POST', ajaxurl);
    xhr.send(formData);
    
    // Reset file input
    document.getElementById('upload-' + setId).value = '';
}

function deleteImage(imageId, button) {
    if (!confirm('Delete this image?')) {
        return;
    }
    
    const data = new FormData();
    data.append('action', 'ml_delete_single_image');
    data.append('image_id', imageId);
    data.append('nonce', '<?php echo wp_create_nonce('ml_image_sets'); ?>');
    
    fetch(ajaxurl, {
        method: 'POST',
        body: data
    })
    .then(response => response.json())
    .then(result => {
        if (result.success) {
            button.parentElement.remove();
            showMessage('Image deleted successfully', 'success');
        } else {
            showMessage('Failed to delete image: ' + result.data, 'error');
        }
    })
    .catch(error => {
        showMessage('Error: ' + error.message, 'error');
    });
}

function showMessage(message, type) {
    const div = document.createElement('div');
    div.className = 'notice notice-' + type;
    div.innerHTML = '<p>' + message + '</p>';
    div.style.position = 'fixed';
    div.style.top = '50px';
    div.style.right = '20px';
    div.style.zIndex = '9999';
    div.style.minWidth = '300px';
    
    document.body.appendChild(div);
    
    setTimeout(() => {
        div.remove();
    }, 3000);
}

// Drag and drop functionality
document.addEventListener('DOMContentLoaded', function() {
    const uploadAreas = document.querySelectorAll('.upload-area');
    
    uploadAreas.forEach(function(area) {
        area.addEventListener('dragover', function(e) {
            e.preventDefault();
            area.classList.add('dragover');
        });
        
        area.addEventListener('dragleave', function(e) {
            e.preventDefault();
            area.classList.remove('dragover');
        });
        
        area.addEventListener('drop', function(e) {
            e.preventDefault();
            area.classList.remove('dragover');
            
            const files = e.dataTransfer.files;
            const setId = area.querySelector('input[type="file"]').id.replace('upload-', '');
            uploadImages(parseInt(setId), files);
        });
    });
    
    // Cache clearing functionality
    document.getElementById('force-clear-cache').addEventListener('click', function() {
        const button = this;
        const status = document.getElementById('cache-clear-status');
        
        button.disabled = true;
        button.textContent = 'Clearing...';
        status.textContent = '';
        
        const data = new FormData();
        data.append('action', 'ml_force_clear_cache');
        
        // Make sure we have the AJAX URL
        const ajaxUrl = typeof ajaxurl !== 'undefined' ? ajaxurl : '<?php echo admin_url('admin-ajax.php'); ?>';
        
        fetch(ajaxUrl, {
            method: 'POST',
            body: data
        })
        .then(response => response.json())
        .then(result => {
            button.disabled = false;
            button.textContent = 'Clear All Caches & Refresh Shortcodes';
            
            if (result.success) {
                status.innerHTML = '<span style="color: green;">✓ Caches cleared successfully!</span>';
                setTimeout(() => {
                    status.textContent = '';
                }, 3000);
            } else {
                status.innerHTML = '<span style="color: red;">✗ Error: ' + result.data + '</span>';
            }
        })
        .catch(error => {
            button.disabled = false;
            button.textContent = 'Clear All Caches & Refresh Shortcodes';
            status.innerHTML = '<span style="color: red;">✗ Network error</span>';
        });
    });
});
</script>