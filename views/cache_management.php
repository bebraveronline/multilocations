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
    .cache-stats {
        background: #f9f9f9;
        border: 1px solid #ddd;
        border-radius: 5px;
        padding: 15px;
        margin-bottom: 20px;
    }
    .cache-stats ul {
        margin: 0;
        list-style: none;
    }
    .cache-stats li {
        margin-bottom: 8px;
        padding: 5px 0;
        border-bottom: 1px solid #eee;
    }
</style>
<div class="wrap">
    <div class="success_message" style="display: none;"></div>
    
    <style>
    .cache-widgets {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 20px;
        margin-top: 20px;
    }
    
    @media (max-width: 768px) {
        .cache-widgets {
            grid-template-columns: 1fr;
        }
    }
    
    .cache-widget {
        background: #fff;
        border: 1px solid #c3c4c7;
        border-radius: 4px;
        box-shadow: 0 1px 1px rgba(0,0,0,.04);
    }
    
    .cache-widget-header {
        background: #f6f7f7;
        border-bottom: 1px solid #c3c4c7;
        padding: 12px 20px;
        font-weight: 600;
        border-radius: 4px 4px 0 0;
    }
    
    .cache-widget-content {
        padding: 20px;
    }
    
    .cache-info-box {
        background: #f0f6fc;
        border: 1px solid #c3d4e7;
        border-radius: 4px;
        padding: 15px;
        margin-bottom: 15px;
    }
    
    .cache-action-box {
        margin-top: 15px;
        padding: 15px;
        border-radius: 4px;
    }
    
    .cache-action-box.warning {
        background: #fff3cd;
        border: 1px solid #ffeaa7;
    }
    
    .cache-settings-table {
        width: 100%;
    }
    
    .cache-settings-table td {
        padding: 10px 0;
        border-bottom: 1px solid #f0f0f1;
    }
    
    .cache-settings-table td:first-child {
        font-weight: 600;
        width: 35%;
    }
    
    .cache-tabs {
        margin-bottom: 20px;
    }
    
    .cache-tab-wrapper h2 {
        border-bottom: 1px solid #c3c4c7;
        margin: 0;
        padding: 0;
    }
    
    .cache-tab-wrapper .nav-tab {
        border-bottom: none;
        margin-bottom: -1px;
    }
    
    .cache-tab-content {
        display: none;
        padding: 20px 0;
    }
    
    .cache-tab-content.active {
        display: block;
    }
    
    .cache-action-section {
        margin-bottom: 30px;
        padding: 20px;
        border: 1px solid #e0e0e0;
        border-radius: 4px;
    }
    
    .cache-action-section.emergency {
        background: #fff3cd;
        border-color: #ffeaa7;
    }
    </style>
    
    <div class="cache-widgets">
        
        <!-- Cache Statistics Widget -->
        <div class="cache-widget">
            <div class="cache-widget-header">
                📊 Cache Statistics
            </div>
            <div class="cache-widget-content">
                <div id="cache_stats">
                    <p>Loading cache statistics...</p>
                </div>
                <button type="button" id="refresh_cache_stats" class="button button-secondary">Refresh Stats</button>
            </div>
        </div>
        
        <!-- Tabbed Settings/Actions Widget -->
        <div class="cache-widget">
            <div class="cache-widget-header">
                <div style="display: flex; justify-content: space-between; align-items: center; width: 100%;">
                    <span>⚙️ Cache Management</span>
                    <div class="nav-tab-wrapper" style="margin: 0; border: none;">
                        <a href="#cache-actions" class="nav-tab nav-tab-active" id="actions-tab" style="font-size: 12px; padding: 4px 12px;">Actions</a>
                        <a href="#cache-settings" class="nav-tab" id="settings-tab" style="font-size: 12px; padding: 4px 12px;">Settings</a>
                    </div>
                </div>
            </div>
            <div class="cache-widget-content">
                    
                    <!-- Actions Tab Content -->
                    <div id="cache-actions-content" class="cache-tab-content active">
                        
                        <!-- Regular Cache Clear -->
                        <div class="cache-action-section">
                            <h4>🗑️ Clear Cache</h4>
                            <table class="cache-settings-table">
                                <tr>
                                    <td>Standard Clear:</td>
                                    <td>
                                        <button type="button" id="clear_cache_spin" class="button button-secondary">Clear All Cache</button>
                                        <p class="description">Removes all cached spinner content</p>
                                    </td>
                                </tr>
                            </table>
                        </div>
                        
                        <!-- Emergency Cache Clear -->
                        <div class="cache-action-section emergency">
                            <h4>🧹 Emergency Cache Cleaner</h4>
                            <p><strong>🚨 Troubleshooting Tool:</strong> Clear ALL caches if experiencing broken footer/content issues.</p>
                            <p>Clears WordPress transients, WP Cache, object cache, and OPcache if available.</p>
                            
                            <div style="margin-top: 15px;">
                                <button id="emergency_clear_cache" class="button button-secondary" style="background: #dc3545; color: white; border-color: #dc3545;">
                                    🧹 Emergency Clear All Caches
                                </button>
                                <p class="description" style="margin-top: 10px;">⚠️ This clears ALL cached content system-wide. Use only when troubleshooting.</p>
                            </div>
                        </div>
                        
                    </div>
                    
                    <!-- Settings Tab Content -->
                    <div id="cache-settings-content" class="cache-tab-content">
                        <form method="post" action="javascript:void(0);" enctype="multipart/form-data">
                            <?php wp_nonce_field('multilocation_nonce', 'multilocation_nonce'); ?>
                            
                            <table class="cache-settings-table">
                                <tr>
                                    <td>Cache Duration:</td>
                                    <td>
                                        <input name="cache_spin" type="number" value="<?php echo esc_attr($cache_spin ?? '24'); ?>" id="cache_spin" min="0" step="1" style="width: 80px;" /> hours
                                        <p class="description">Set to 0 to disable caching</p>
                                    </td>
                                </tr>
                                <tr>
                                    <td>Disable Cache:</td>
                                    <td>
                                        <label for="disableCache">
                                            <input <?php checked($disableCache ?? false); ?> type="checkbox" value="1" id="disableCache" name="disableCache">
                                            Completely disable all caching
                                        </label>
                                        <p class="description">⚠️ May impact performance</p>
                                    </td>
                                </tr>
                            </table>
                            
                            <div style="margin-top: 15px;">
                                <button class="button button-primary savesettings">Save Settings</button>
                            </div>
                        </form>
                    </div>
                </div>
                
            </div>
        </div>
        
    </div> <!-- End cache-widgets -->
</div>

<script type="text/javascript">
jQuery(document).ready(function($) {
    
    // Load cache statistics on page load
    loadCacheStats();
    
    function loadCacheStats() {
        jQuery.ajax(ajaxurl, {
            type: 'POST',
            data: {
                action: 'get_cache_stats',
                nonce: jQuery('#multilocation_nonce').val()
            },
            success: function(data, status) {
                if(data.success) {
                    var stats = data.data;
                    var html = '<ul>';
                    
                    // Check if we have new template-based cache info
                    if (stats.cache_type) {
                        html += '<li><strong><?php _e("Cache Type:", "cqp"); ?></strong> ' + stats.cache_type + '</li>';
                        html += '<li><strong><?php _e("Template Files:", "cqp"); ?></strong> ' + stats.template_files + '</li>';
                        html += '<li><strong><?php _e("Location Files:", "cqp"); ?></strong> ' + stats.location_files + '</li>';
                        html += '<li><strong><?php _e("Total Files:", "cqp"); ?></strong> ' + stats.total_files + '</li>';
                        html += '<li><strong><?php _e("Total Size:", "cqp"); ?></strong> ' + stats.total_size_mb + ' MB</li>';
                        if (stats.efficiency_ratio) {
                            html += '<li><strong><?php _e("Efficiency:", "cqp"); ?></strong> ' + stats.efficiency_ratio + '</li>';
                        }
                        html += '<li><strong><?php _e("Cache Status:", "cqp"); ?></strong> ' + (stats.cache_enabled ? '<?php _e("Enabled", "cqp"); ?>' : '<?php _e("Disabled", "cqp"); ?>') + '</li>';
                    } else {
                        // Fallback for old cache format
                        html += '<li><strong><?php _e("Files:", "cqp"); ?></strong> ' + stats.file_count + ' / ' + stats.max_files + '</li>';
                        html += '<li><strong><?php _e("Size:", "cqp"); ?></strong> ' + stats.size_mb + ' MB / ' + stats.max_size_mb + ' MB</li>';
                        html += '<li><strong><?php _e("Last Cleanup:", "cqp"); ?></strong> ' + stats.last_cleanup + '</li>';
                        html += '<li><strong><?php _e("Next Cleanup:", "cqp"); ?></strong> ' + stats.next_scheduled_cleanup + '</li>';
                    }
                    
                    html += '</ul>';
                    jQuery('#cache_stats').html(html);
                } else {
                    jQuery('#cache_stats').html('<p style="color:red;"><?php _e("Error loading cache statistics", "cqp"); ?></p>');
                }
            },
            error: function() {
                jQuery('#cache_stats').html('<p style="color:red;"><?php _e("Error loading cache statistics", "cqp"); ?></p>');
            }
        });
    }

    jQuery('#refresh_cache_stats').click(function(){
        loadCacheStats();
    });

    $('.savesettings').click(function (){
        jQuery.ajax(ajaxurl, {
            type: 'POST',
            data: {
                action: 'save_location_setting',
                nonce: jQuery('#multilocation_nonce').val(),
                cache_spin: jQuery('#cache_spin').val(),
                disableCache: jQuery('#disableCache').is(":checked")
            },
            success: function(data, status) {
                if(data.success) {
                    $('.success_message').html("<?php _e('Cache settings saved successfully', 'cqp'); ?>").show();
                } else {
                    alert('Error: ' + data.data);
                }
            }
        })
    });

    jQuery('#clear_cache_spin').click(function(){
        if(confirm('<?php _e("Are you sure you want to clear all spinner cache?", "cqp"); ?>')) {
            jQuery.ajax(ajaxurl, {
                type: 'POST',
                dataType: "json",
                data: {
                    action: 'clear_spinner_cache',
                    nonce: jQuery('#multilocation_nonce').val()
                },
                success: function(data, status) {
                    if (data['status'] == true) {
                        jQuery('.success_message').html(data['message']).show();
                        loadCacheStats(); // Refresh cache stats after clearing
                    }
                }
            });
        }
    });
    
    // Emergency cache cleaner
    jQuery('#emergency_clear_cache').click(function(){
        if(confirm('⚠️ This will clear ALL caches system-wide and may temporarily impact performance. Continue?')) {
            var button = jQuery(this);
            button.prop('disabled', true).text('🧹 Clearing...');
            
            jQuery.ajax(ajaxurl, {
                type: 'POST',
                dataType: "json",
                data: {
                    action: 'ml_emergency_clear_cache',
                    nonce: jQuery('#multilocation_nonce').val()
                },
                success: function(data, status) {
                    button.prop('disabled', false).text('🧹 Clear All Caches (Emergency)');
                    if (data.success) {
                        jQuery('.success_message').html('✅ All caches cleared successfully! (' + data.data.details + ')').show();
                        loadCacheStats(); // Refresh cache stats
                    } else {
                        jQuery('.success_message').html('❌ Cache clearing failed: ' + data.data).show().css('background-color', '#dc3545');
                    }
                },
                error: function() {
                    button.prop('disabled', false).text('🧹 Clear All Caches (Emergency)');
                    jQuery('.success_message').html('❌ Error occurred while clearing caches').show().css('background-color', '#dc3545');
                }
            });
        }
    });
    
    // Tab functionality for Settings/Actions
    jQuery('#settings-tab, #actions-tab').click(function(e) {
        e.preventDefault();
        
        // Remove active class from all tabs and content
        jQuery('.nav-tab').removeClass('nav-tab-active');
        jQuery('.cache-tab-content').removeClass('active');
        
        // Add active class to clicked tab
        jQuery(this).addClass('nav-tab-active');
        
        // Show corresponding content
        if (jQuery(this).attr('id') === 'actions-tab') {
            jQuery('#cache-actions-content').addClass('active');
        } else if (jQuery(this).attr('id') === 'settings-tab') {
            jQuery('#cache-settings-content').addClass('active');
        }
    });
});
</script>