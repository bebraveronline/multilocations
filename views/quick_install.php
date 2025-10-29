<div class="wrap">
    <h2><?php _e('Install Database Regions', 'cqp'); ?></h2>
    
    <div class="notice notice-info">
        <p><strong><?php _e('Granular Installation:', 'cqp'); ?></strong> <?php _e('Choose specific UK regions to install. Perfect for targeted location datasets or when you only need certain areas.', 'cqp'); ?></p>
    </div>
    
    <style type="text/css">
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
    
    <div class="success_message" style="display: none;"></div>
    
    <?php
    // Get SQLite database path - standardized to match other files
    $db_path = plugin_dir_path(dirname(__FILE__)) . 'locations/location.sqlite';
    
    if (file_exists($db_path)) {
        $db = new SQLite3($db_path);
        $results = $db->query('SELECT COUNT(*) AS total, region FROM location GROUP BY region');
        if ($results) {
            ?>
            <div id="poststuff" class="metabox-holder ppw-settings location_install">
                <div class="postbox" id="ppw_global_postbox">
                    <?php
                    global $wpdb;
                    while ($row = $results->fetchArray()) {
                        $installed = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$wpdb->prefix}mlocation_county WHERE region = %s", $row['region']), ARRAY_A); 
                        ?>
                        <div class="location_box">
                            <div class="location_detail">
                                <h3><?php echo esc_html($row['region']); ?></h3>
                                <p><?php printf(__('Contains <b>%d</b> locations', 'cqp'), absint($row['total'])); ?></p>
                            </div>
                            <?php if ($installed): ?> 
                                <div class="location_action">
                                    <button class="button button-default uns_location" data-region="<?php echo esc_attr($row['region']);?>">
                                        <span class="uns_db"><?php _e('Uninstall Database', 'cqp'); ?></span>
                                    </button>
                                </div>  
                            <?php else: ?> 
                                <div class="location_action">
                                    <button class="button button-primary ins_location" data-region="<?php echo esc_attr($row['region']);?>">
                                        <span class="ins_db"><?php _e('Install Database', 'cqp'); ?></span>
                                    </button>
                                </div>  
                            <?php endif; ?>
                        </div>
                        <?php 
                    } 
                    $db->close();
                    ?>
                </div>
            </div>
            
            <?php wp_nonce_field('multilocation_nonce', 'multilocation_nonce'); ?>
            
            <script>
            jQuery(document).ready(function(){
                // Ensure ajaxurl is available
                if (typeof ajaxurl === 'undefined') {
                    var ajaxurl = '<?php echo admin_url('admin-ajax.php'); ?>';
                }
                
                jQuery('#ppw_global_postbox').on('click', '.ins_location',function(){
                    jQuery(this).children('.ins_db').text('<?php _e("Installing ...", "cqp"); ?>');
                    var region = jQuery(this).data('region');
                    var that = this;
                    
                    jQuery.ajax({
                        url: ajaxurl,
                        type: 'POST',
                        dataType: 'json',
                        data: {
                            action: 'install_location',
                            nonce: jQuery('#multilocation_nonce').val(),
                            region: region
                        },
                        success: function(data, status) {
                            if (data && data.success) {
                                var html = '<button class="button button-default uns_location" data-region="'+region+'"><span class="uns_db"><?php _e("Uninstall Database", "cqp"); ?></span></button>';
                                jQuery(that).parents('.location_action').html(html);
                                jQuery('.success_message').html(data.data || '<?php _e("Database installed successfully", "cqp"); ?>').show();
                            } else {
                                var errorMsg = data && data.data ? data.data : '<?php _e("Installation failed", "cqp"); ?>';
                                alert(errorMsg);
                                jQuery(that).children('.ins_db').text('<?php _e("Install Database", "cqp"); ?>');
                            }
                        },
                        error: function(xhr, status, error) {
                            console.error('AJAX Error:', error, xhr.responseText);
                            alert('<?php _e("AJAX error occurred. Please try again.", "cqp"); ?>');
                            jQuery(that).children('.ins_db').text('<?php _e("Install Database", "cqp"); ?>');
                        }
                    });
                });

                jQuery('#ppw_global_postbox').on('click', '.uns_location',function(){
                    jQuery(this).children('.uns_db').text('<?php _e("Uninstalling ...", "cqp"); ?>');
                    var region = jQuery(this).data('region');
                    var that = this;
                    
                    jQuery.ajax({
                        url: ajaxurl,
                        type: 'POST',
                        dataType: 'json',
                        data: {
                            action: 'uninstall_location',
                            nonce: jQuery('#multilocation_nonce').val(),
                            region: region
                        },
                        success: function(data, status) {
                            if (data && data.success) {
                                var html = '<button class="button button-primary ins_location" data-region="'+region+'"><span class="ins_db"><?php _e("Install Database", "cqp"); ?></span></button>';
                                jQuery(that).parents('.location_action').html(html);   
                                jQuery('.success_message').html(data.data || '<?php _e("Database uninstalled successfully", "cqp"); ?>').show();
                            } else {
                                var errorMsg = data && data.data ? data.data : '<?php _e("Uninstall failed", "cqp"); ?>';
                                alert(errorMsg);
                                jQuery(that).children('.uns_db').text('<?php _e("Uninstall Database", "cqp"); ?>');
                            }
                        },
                        error: function(xhr, status, error) {
                            console.error('AJAX Error:', error, xhr.responseText);
                            alert('<?php _e("AJAX error occurred. Please try again.", "cqp"); ?>');
                            jQuery(that).children('.uns_db').text('<?php _e("Uninstall Database", "cqp"); ?>');
                        }
                    });
                });
            });
            </script>
            <?php
        } else {
            echo '<div class="notice notice-error"><p>' . __('Error: Unable to read from SQLite database.', 'cqp') . '</p></div>';
        }
    } else {
        echo '<div class="notice notice-error"><p>' . __('Error: SQLite database file not found at: ', 'cqp') . '<code>' . esc_html($db_path) . '</code></p></div>';
    }
    ?>
    
    <div class="postbox">
        <h3 class="hndle"><span><?php _e('What Happens After Installation?', 'cqp'); ?></span></h3>
        <div class="inside">
            <ul>
                <li><strong><?php _e('Database Tables:', 'cqp'); ?></strong> <?php _e('Location data stored in your WordPress database', 'cqp'); ?></li>
                <li><strong><?php _e('Relationships:', 'cqp'); ?></strong> <?php _e('Proper parent-child relationships between countries, counties, and towns', 'cqp'); ?></li>
                <li><strong><?php _e('Coordinates:', 'cqp'); ?></strong> <?php _e('GPS coordinates included for mapping and distance calculations', 'cqp'); ?></li>
                <li><strong><?php _e('SEO Ready:', 'cqp'); ?></strong> <?php _e('Clean slugs and names ready for URL generation', 'cqp'); ?></li>
                <li><strong><?php _e('Performance:', 'cqp'); ?></strong> <?php _e('Optimized indexes for fast location lookups', 'cqp'); ?></li>
            </ul>
        </div>
    </div>
</div>