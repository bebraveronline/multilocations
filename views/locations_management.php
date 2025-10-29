<div class="wrap">
    <h2 class="nav-tab-wrapper">
        <?php 
        $active_tab = $_GET['subtab'] ?? 'towns';
        ?>
        <a href="<?php echo admin_url('admin.php?page=location-settings&tab=locations&subtab=towns'); ?>" class="nav-tab <?php echo $active_tab == 'towns' ? 'nav-tab-active' : ''; ?>"><?php _e('Towns', 'cqp'); ?></a>
        <a href="<?php echo admin_url('admin.php?page=location-settings&tab=locations&subtab=countries'); ?>" class="nav-tab <?php echo $active_tab == 'countries' ? 'nav-tab-active' : ''; ?>"><?php _e('Countries', 'cqp'); ?></a>
        <a href="<?php echo admin_url('admin.php?page=location-settings&tab=locations&subtab=counties'); ?>" class="nav-tab <?php echo $active_tab == 'counties' ? 'nav-tab-active' : ''; ?>"><?php _e('Counties', 'cqp'); ?></a>
        <a href="<?php echo admin_url('admin.php?page=location-settings&tab=locations&subtab=placeholder-images'); ?>" class="nav-tab <?php echo $active_tab == 'placeholder-images' ? 'nav-tab-active' : ''; ?>"><?php _e('Placeholders', 'cqp'); ?></a>
        <a href="<?php echo admin_url('admin.php?page=location-settings&tab=locations&subtab=quick-install'); ?>" class="nav-tab <?php echo $active_tab == 'quick-install' ? 'nav-tab-active' : ''; ?>"><?php _e('Install Regions', 'cqp'); ?></a>
    </h2>
    
    <?php
    if (isset($data['admin'])) {
        $admin = $data['admin'];
        switch($active_tab) {
            case 'counties':
                $admin->list_counties_page();
                break;
            case 'towns':
                $admin->list_towns_page();
                break;
            case 'placeholder-images':
                include __DIR__ . '/placeholder_images_management.php';
                break;
            case 'quick-install':
                // Handle SQLite quick install requests
                if (isset($_POST['quick_install_region']) && wp_verify_nonce($_POST['quick_install_nonce'], 'ml_quick_install')) {
                    require_once __DIR__ . '/../includes/sqlite-location-importer.php';
                    $results = MultiLocations_SQLiteLocationImporter::import_locations();
                    if ($results['success']) {
                        echo '<div class="notice notice-success"><p><strong>🎉 Quick Install Successful!</strong><br>';
                        echo 'Imported ' . $results['countries_imported'] . ' countries, ';
                        echo $results['counties_imported'] . ' counties, and ';
                        echo $results['towns_imported'] . ' towns.</p></div>';
                    } else {
                        echo '<div class="notice notice-error"><p><strong>Quick Install Failed:</strong><br>' . implode('<br>', $results['errors']) . '</p></div>';
                    }
                }
                include __DIR__ . '/quick_install.php';
                break;
            default:
                $admin->list_towns_page();
                break;
        }
    } else {
        echo '<div class="notice notice-error"><p>' . __('Admin object not available for location management.', 'cqp') . '</p></div>';
        echo '<p>Available data keys: ' . implode(', ', array_keys($data ?? array())) . '</p>';
    }
    ?>
</div>