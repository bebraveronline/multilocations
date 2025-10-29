<?php
class MultiLocations_Mod
{
    public function __construct()
    {
        
        $this->setMod();
    }

    public function setMod()
    {
        
        if (isset($_REQUEST['page'])) {
            if ($_REQUEST['page'] == 'get-county') {
     
                $this->getcounty();
            }

        }
    }

    public function getcounty()
    {
        // Basic security: Check if user is logged in and has admin privileges
        if (!is_admin() || !current_user_can('manage_options')) {
            wp_die('Access denied');
        }

        global $wpdb;
        
        // Security: Validate and sanitize input
        $countryid = absint($_POST['countryid'] ?? 0);
        if ($countryid <= 0) {
            $return['status'] = false;
            $return['message'] = 'Invalid country ID';
            wp_send_json($return);
            return;
        }
        
        // Security: Use prepared statement
        $county = $wpdb->get_results(
            $wpdb->prepare("SELECT * FROM {$wpdb->prefix}mlocation_county WHERE country_id = %d", $countryid), 
            ARRAY_A
        );
        
        if ($county) {
            $return['status'] = true;
            $return['county'] = $county;
        } else {
            $return['status'] = false;
            $return['message'] = 'No counties found';
        }
        
        wp_send_json($return);
    }

    private function redirectUrl($url)
    {

        //header('Location:'.$url);
        echo '<script>';
        echo 'window.location.href="' . $url . '"';
        echo '</script>';
    }
}
