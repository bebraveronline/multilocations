<?php
// Load current settings
$options = get_option('multilocation_setting_option', array());

// Handle both serialized (old) and unserialized (new) formats
if (is_string($options) && !empty($options)) {
    $unserialized = @unserialize($options);
    if ($unserialized !== false) {
        $options = $unserialized;
    } else {
        $options = array();
    }
}

// Ensure options is an array
if (!is_array($options)) {
    $options = array();
}

// Set variables for the form
$seo_plugin = $options['seo_plugin'] ?? 'none';
$location_mode = $options['location_mode'] ?? 'subdomain';
?>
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
</style>
<div class="wrap">
    <div class="success_message" style="display: none;"></div>

    <!-- Location Mode Settings -->
    <div class="postbox">
        <h2 class="hndle"><span><?php _e('Location URL Mode', 'cqp'); ?></span></h2>
        <div class="inside">
            <form method="post" action="javascript:void(0);" enctype="multipart/form-data">
                <?php wp_nonce_field('multilocation_nonce', 'multilocation_nonce'); ?>
                
                <table class="form-table">
                    <tr>
                        <th scope="row">
                            <label for="location_mode"><?php _e('URL Generation Mode', 'cqp'); ?></label>
                        </th>
                        <td>
                            <?php
                            require_once __DIR__ . '/../includes/url-generator-factory.php';
                            $current_mode = MultiLocations_UrlGeneratorFactory::get_current_mode();
                            $available_modes = MultiLocations_UrlGeneratorFactory::get_available_modes();
                            ?>
                            <select name="location_mode" id="location_mode" class="regular-text">
                                <?php foreach ($available_modes as $mode_value => $mode_label): ?>
                                    <option value="<?php echo esc_attr($mode_value); ?>" <?php selected($current_mode, $mode_value); ?>>
                                        <?php echo esc_html($mode_label); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <p class="description">
                                <strong><?php _e('Subdomain Mode:', 'cqp'); ?></strong> <?php _e('Creates location URLs like location.yourdomain.com', 'cqp'); ?><br>
                                <strong><?php _e('Page Mode:', 'cqp'); ?></strong> <?php _e('Creates location URLs like yourdomain.com/location/location-name', 'cqp'); ?>
                            </p>
                            <div class="notice notice-error inline">
                                <p><strong><?php _e('SEO WARNING:', 'cqp'); ?></strong> <?php _e('Changing this mode on an existing site will break all current location URLs and cause significant SEO damage. This setting should only be changed on new installations or development sites.', 'cqp'); ?></p>
                            </div>
                        </td>
                    </tr>
                </table>
            </form>
        </div>
    </div>

    <!-- SEO Integration Settings -->
    <div class="postbox">
        <h2 class="hndle"><span><?php _e('SEO Plugin Integration', 'cqp'); ?></span></h2>
        <div class="inside">
            <form method="post" action="javascript:void(0);" enctype="multipart/form-data">
                <table class="form-table">
                    <tr>
                        <th scope="row">
                            <label for="seo_plugin"><?php _e('SEO Plugin', 'cqp'); ?></label>
                        </th>
                        <td>
                            <select name="seo_plugin" id="seo_plugin" class="regular-text">
                                <option value="none" <?php selected($seo_plugin, 'none'); ?>><?php _e('None', 'cqp'); ?></option>
                                <option value="yoast" <?php selected($seo_plugin, 'yoast'); ?>><?php _e('Yoast SEO', 'cqp'); ?></option>
                                <option value="rankmath" <?php selected($seo_plugin, 'rankmath'); ?>><?php _e('RankMath', 'cqp'); ?></option>
                            </select>
                            <p class="description"><?php _e('Select which SEO plugin to integrate with for location-based optimization', 'cqp'); ?></p>
                        </td>
                    </tr>
                </table>
            </form>
        </div>
    </div>
    
    <!-- Google Analytics Settings -->
    <div class="postbox">
        <h2 class="hndle"><span><?php _e('Google Analytics Integration', 'cqp'); ?></span></h2>
        <div class="inside">
            <form method="post" action="javascript:void(0);" enctype="multipart/form-data">
                <table class="form-table">
                    <tr>
                        <th scope="row">
                            <label for="google_analytics_id"><?php _e('Google Analytics Tag ID', 'cqp'); ?></label>
                        </th>
                        <td>
                            <input type="text" name="google_analytics_id" id="google_analytics_id" value="<?php echo esc_attr($options['google_analytics_id'] ?? ''); ?>" class="regular-text" placeholder="G-XXXXXXXXXX or UA-XXXXXXXXXX">
                            <p class="description">
                                <?php _e('Enter your Google Analytics Tag ID (e.g., G-XXXXXXXXXX). This ensures location pages are properly tracked with correct URLs like /town-service-name/ instead of generic template URLs.', 'cqp'); ?>
                            </p>
                        </td>
                    </tr>
                </table>
            </form>
        </div>
    </div>
    
    <!-- Save Settings -->
    <div class="postbox">
        <div class="inside">
            <p class="submit">
                <button class="button button-primary savesettings"><?php _e('Save General Settings', 'cqp'); ?></button>
            </p>
        </div>
    </div>

</div>

<script type="text/javascript">
jQuery(document).ready(function($) {
    $('.savesettings').click(function (){
        jQuery.ajax(ajaxurl, {
            type: 'POST',
            data: {
                action: 'save_location_setting',
                nonce: jQuery('#multilocation_nonce').val(),
                seo_plugin: jQuery('#seo_plugin').val(),
                location_mode: jQuery('#location_mode').val(),
                google_analytics_id: jQuery('#google_analytics_id').val(),
            },
            success: function(data, status) {
                if(data.success) {
                    $('.success_message').html("<?php _e('General settings saved successfully', 'cqp'); ?>").show();
                    setTimeout(function() {
                        $('.success_message').fadeOut();
                    }, 3000);
                } else {
                    alert('Error: ' + data.data);
                }
            }
        });
    });
});
</script>