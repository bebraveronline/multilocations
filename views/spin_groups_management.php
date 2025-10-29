<style type="text/css">
    .spin-groups-container {
        max-width: 1200px;
        margin: 20px 0;
    }
    .spin-group-item {
        background: #fff;
        border: 1px solid #ddd;
        border-radius: 4px;
        margin-bottom: 20px;
        padding: 20px;
    }
    .spin-group-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 15px;
        border-bottom: 1px solid #eee;
        padding-bottom: 10px;
    }
    .spin-group-name {
        font-size: 18px;
        font-weight: 600;
        color: #23282d;
    }
    .spin-group-shortcode {
        background: #f7f7f7;
        padding: 4px 8px;
        border-radius: 3px;
        font-family: monospace;
        font-size: 14px;
        color: #666;
    }
    .spin-group-options {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
        margin-bottom: 15px;
    }
    .spin-option {
        background: #0073aa;
        color: white;
        padding: 4px 12px;
        border-radius: 12px;
        font-size: 13px;
    }
    .spin-group-stats {
        font-size: 13px;
        color: #666;
    }
    .add-group-form {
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
        height: 80px;
        resize: vertical;
    }
    .help-text {
        font-size: 13px;
        color: #666;
        margin-top: 5px;
    }
    .success-message {
        background-color: #d4edda;
        color: #155724;
        border: 1px solid #c3e6cb;
        border-radius: 4px;
        padding: 12px;
        margin-bottom: 20px;
    }
    .error-message {
        background-color: #f8d7da;
        color: #721c24;
        border: 1px solid #f5c6cb;
        border-radius: 4px;
        padding: 12px;
        margin-bottom: 20px;
    }
    .quick-insert-bar {
        background: #fff;
        border: 1px solid #ddd;
        border-radius: 4px;
        padding: 15px;
        margin-bottom: 20px;
    }
    .quick-insert-item {
        display: inline-block;
        margin: 5px 10px 5px 0;
        cursor: pointer;
    }
    .quick-insert-shortcode {
        background: #0073aa;
        color: white;
        padding: 6px 12px;
        border-radius: 3px;
        font-family: monospace;
        font-size: 13px;
        border: none;
        cursor: pointer;
    }
    .quick-insert-shortcode:hover {
        background: #005a87;
    }
</style>

<div class="wrap">
    <?php
    // Load spin groups functionality
    if (!class_exists('MultiLocations_SpinGroups')) {
        require_once __DIR__ . '/../includes/spin-groups.php';
    }

    // Handle form submissions
    $message = '';
    $error = '';

    if ($_POST) {
        if (isset($_POST['action']) && $_POST['action'] === 'add_group') {
            if (wp_verify_nonce($_POST['_wpnonce'], 'add_spin_group')) {
                $group_name = sanitize_key($_POST['group_name'] ?? '');
                $group_options = $_POST['group_options'] ?? '';

                if (MultiLocations_SpinGroups::is_valid_group_name($group_name)) {
                    if (MultiLocations_SpinGroups::save_group($group_name, $group_options)) {
                        $message = "Spin group '{$group_name}' created successfully!";
                    } else {
                        $error = 'Failed to save spin group. Please check your options.';
                    }
                } else {
                    $error = 'Invalid group name. Use only letters, numbers, hyphens, and underscores.';
                }
            }
        } elseif (isset($_POST['action']) && $_POST['action'] === 'delete_group') {
            if (wp_verify_nonce($_POST['_wpnonce'], 'delete_spin_group')) {
                $group_name = sanitize_key($_POST['group_name'] ?? '');
                if (MultiLocations_SpinGroups::delete_group($group_name)) {
                    $message = "Spin group '{$group_name}' deleted successfully!";
                } else {
                    $error = 'Failed to delete spin group.';
                }
            }
        }
    }

    // Get current groups
    $groups = MultiLocations_SpinGroups::get_all_groups();
    $available_shortcodes = MultiLocations_SpinGroups::get_available_shortcodes();
    ?>

    <?php if ($message): ?>
        <div class="success-message"><?php echo esc_html($message); ?></div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="error-message"><?php echo esc_html($error); ?></div>
    <?php endif; ?>

    <!-- Quick Insert Bar -->
    <?php if (!empty($available_shortcodes)): ?>
        <div class="quick-insert-bar">
            <h3><?php _e('Quick Insert Shortcodes', 'cqp'); ?></h3>
            <p><?php _e('Click to copy shortcode to clipboard:', 'cqp'); ?></p>
            <?php foreach ($available_shortcodes as $shortcode_info): ?>
                <div class="quick-insert-item">
                    <button class="quick-insert-shortcode" onclick="copyToClipboard('<?php echo esc_js($shortcode_info['shortcode']); ?>')" 
                            title="<?php echo esc_attr($shortcode_info['description']); ?> (<?php echo $shortcode_info['variations']; ?> variations)">
                        <?php echo esc_html($shortcode_info['shortcode']); ?>
                    </button>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <!-- Add New Group Form -->
    <div class="add-group-form">
        <h2><?php _e('Add New Spin Group', 'cqp'); ?></h2>
        <form method="post">
            <?php wp_nonce_field('add_spin_group'); ?>
            <input type="hidden" name="action" value="add_group">
            
            <div class="form-row">
                <label for="group_name"><?php _e('Group Name', 'cqp'); ?></label>
                <input type="text" id="group_name" name="group_name" required>
                <div class="help-text">
                    <?php _e('Use lowercase letters, numbers, hyphens, and underscores only. This will be your shortcode name.', 'cqp'); ?>
                    <br><?php _e('Example: "venue" becomes [venue]', 'cqp'); ?>
                </div>
            </div>
            
            <div class="form-row">
                <label for="group_options"><?php _e('Spin Options', 'cqp'); ?></label>
                <textarea id="group_options" name="group_options" required 
                          placeholder="Belfast Castle, Dublin Cathedral, Cork Manor"></textarea>
                <div class="help-text">
                    <?php _e('Enter options separated by commas. Each option will be randomly chosen.', 'cqp'); ?>
                </div>
            </div>
            
            <button type="submit" class="button button-primary"><?php _e('Create Spin Group', 'cqp'); ?></button>
        </form>
    </div>

    <!-- Existing Groups -->
    <div class="spin-groups-container">
        <h2><?php _e('Existing Spin Groups', 'cqp'); ?></h2>
        
        <?php if (empty($groups)): ?>
            <p><?php _e('No spin groups created yet. Create your first group above!', 'cqp'); ?></p>
        <?php else: ?>
            <?php foreach ($groups as $group_name => $options): ?>
                <div class="spin-group-item">
                    <div class="spin-group-header">
                        <div>
                            <span class="spin-group-name"><?php echo esc_html($group_name); ?></span>
                            <span class="spin-group-shortcode">[<?php echo esc_html($group_name); ?>]</span>
                        </div>
                        <div>
                            <form method="post" style="display: inline;" onsubmit="return confirm('Are you sure you want to delete this group?');">
                                <?php wp_nonce_field('delete_spin_group'); ?>
                                <input type="hidden" name="action" value="delete_group">
                                <input type="hidden" name="group_name" value="<?php echo esc_attr($group_name); ?>">
                                <button type="submit" class="button button-secondary button-small">
                                    <?php _e('Delete', 'cqp'); ?>
                                </button>
                            </form>
                        </div>
                    </div>
                    
                    <div class="spin-group-options">
                        <?php foreach ($options as $option): ?>
                            <span class="spin-option"><?php echo esc_html($option); ?></span>
                        <?php endforeach; ?>
                    </div>
                    
                    <div class="spin-group-stats">
                        <?php printf(__('%d variations available', 'cqp'), count($options)); ?>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <!-- Usage Instructions -->
    <div class="postbox">
        <h2 class="hndle"><span><?php _e('How to Use Spin Groups', 'cqp'); ?></span></h2>
        <div class="inside">
            <ol>
                <li><strong><?php _e('Create a group:', 'cqp'); ?></strong> <?php _e('Add a group name like "venue" and options like "Belfast Castle, Dublin Cathedral, Cork Manor"', 'cqp'); ?></li>
                <li><strong><?php _e('Use in content:', 'cqp'); ?></strong> <?php _e('Type [venue] in any post, page, or widget', 'cqp'); ?></li>
                <li><strong><?php _e('Consistent spinning:', 'cqp'); ?></strong> <?php _e('Each visitor will see the same choice throughout their session', 'cqp'); ?></li>
            </ol>
            
            <h4><?php _e('Example Usage:', 'cqp'); ?></h4>
            <p><code>Visit [venue] for an amazing experience with [atmosphere].</code></p>
            <p><?php _e('Results in:', 'cqp'); ?> <em>Visit Belfast Castle for an amazing experience with breathtaking scenery.</em></p>
        </div>
    </div>
</div>

<script>
function copyToClipboard(text) {
    navigator.clipboard.writeText(text).then(function() {
        // Show temporary feedback
        const button = event.target;
        const originalText = button.textContent;
        button.textContent = 'Copied!';
        button.style.background = '#00a32a';
        
        setTimeout(() => {
            button.textContent = originalText;
            button.style.background = '#0073aa';
        }, 1500);
    }).catch(function(err) {
        console.error('Could not copy text: ', err);
        // Fallback for older browsers
        prompt('Copy this shortcode:', text);
    });
}
</script>