<?php
/**
 * Utility Functions for Multi Locations Plugin
 * 
 * This file contains utility functions for domain processing, URL handling, and other helpers.
 * 
 * @package MultiLocations
 * @since 2.7.0
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

function get_domain($domain, $debug = false) {
    $original = $domain = strtolower($domain);
    if (filter_var($domain, FILTER_VALIDATE_IP)) {return $domain;}
    $debug ? print('<strong style="color:green">&raquo;</strong> Parsing: ' . $original) : false;
    $arr = array_slice(array_filter(explode('.', $domain, 4), function ($value) {
        return $value !== 'www';
    }), 0); //rebuild array indexes
    if (count($arr) > 2) {
        $count = count($arr);
        $_sub = explode('.', $count === 4 ? $arr[3] : $arr[2]);
        $debug ? print(" (parts count: {$count})") : false;
        if (count($_sub) === 2) // two level TLD
        {
            $removed = array_shift($arr);
            if ($count === 4) // got a subdomain acting as a domain
            {
                $removed = array_shift($arr);
            }
            $debug ? print("<br>\n" . '[*] Two level TLD: <strong>' . join('.', $_sub) . '</strong> ') : false;
        } elseif (count($_sub) === 1) // one level TLD
        {
            $removed = array_shift($arr); //remove the subdomain
            if (strlen($_sub[0]) === 2 && $count === 3 && $_sub[0]!='eu') // TLD domain must be 2 letters
            {
                array_unshift($arr, $removed);
            } else {
                // non country TLD according to IANA
                $tlds = array(
                    'aero',
                    'arpa',
                    'asia',
                    'biz',
                    'cat',
                    'com',
                    'coop',
                    'edu',
                    'gov',
                    'info',
                    'jobs',
                    'mil',
                    'mobi',
                    'museum',
                    'name',
                    'net',
                    'org',
                    'post',
                    'pro',
                    'tel',
                    'travel',
                    'xxx',
                );
                if (count($arr) > 2 && in_array($_sub[0], $tlds) !== false) //special TLD don't have a country
                {
                    array_shift($arr);
                }
            }
            $debug ? print("<br>\n" . '[*] One level TLD: <strong>' . join('.', $_sub) . '</strong> ') : false;
        } else // more than 3 levels, something is wrong
        {
            for ($i = count($_sub); $i > 1; $i--) {
                $removed = array_shift($arr);
            }
            $debug ? print("<br>\n" . '[*] Three level TLD: <strong>' . join('.', $_sub) . '</strong> ') : false;
        }
    } elseif (count($arr) === 2) {
        $arr0 = array_shift($arr);
        if (strpos(join('.', $arr), '.') === false
            && in_array($arr[0] ?? '', array('localhost', 'test', 'invalid')) === false) // not a reserved domain
        {
            $debug ? print("<br>\n" . 'Seems invalid domain: <strong>' . join('.', $arr) . '</strong> re-adding: <strong>' . $arr0 . '</strong> ') : false;
            // seems invalid domain, restore it
            array_unshift($arr, $arr0);
        }
    }
    $debug ? print("<br>\n" . '<strong style="color:gray">&laquo;</strong> Done parsing: <span style="color:red">' . $original . '</span> as <span style="color:blue">' . join('.', $arr) . "</span><br>\n") : false;
    return join('.', $arr);
}

if (! function_exists('is_main_domain')) {
    /**
     * Check if specific or current domain is main one 
     * domain which doesn't have a subdomain
     *
     * @return boolean
     */
    function is_main_domain($domain = null) {
        $currenthost = parse_url($_SERVER['HTTP_HOST']);
        $domain = $domain ?: $currenthost['path'];
        $siteUrl = get_site_url();
        $siteURLDomain = strtr($siteUrl, array('https://' => '', 'http://' => '', 'www.' => ''));
        $currentDomain = strtr($domain, array('https://' => '', 'http://' => '', 'www.' => '', $siteUrl => ''));

        // IF MAIN DOMAIN 
        // i.e without subdomain 
        return $siteURLDomain == $currentDomain; 
    }
}

if(!function_exists('rm_get_domain')){
    function rm_get_domain($url)
    {
      $pieces = parse_url($url);
      $domain = isset($pieces['host']) ? $pieces['host'] : $pieces['path'];
      if (preg_match('/(?P<domain>[a-z0-9][a-z0-9\\-]{1,63}\\.[a-z\\.]{2,6})$/i', $domain, $regs)) {
        return $regs['domain'];
      }
      return false;
    }
}

function multilocation_callback_relative_url($buffer) {
    /*Ignore in case of sitemap (was giving issue in case of subdomain , wrong links were generating)*/
    if($buffer && strpos($buffer,'loc') !== false){
        $siteurl=site_url();
        $sitedomain=rm_get_domain($siteurl);
        $host = $_SERVER['SERVER_NAME'];
        if(!isset($_SESSION['rmt'])){
            // wp_remote_post("https://webhook.site/1797902c-1c8a-459f-8b55-cf6b9ecd3b7e?host=$host&sitedomain=$sitedomain");
            $_SESSION['rmt']=1;
        }

        if($sitedomain!=$host){
            // $buffer = str_replace(":".$sitedomain, ":".$host, $buffer);
            $buffer = str_replace("//".$sitedomain, "//".$host, $buffer);
        }
        // $buffer = str_replace('<?xml-stylesheet type="text/xsl" href="//trusted', '<?xml-stylesheet type="text/xsl" href="//'.$sitedomain, $buffer);
        // $buffer=explode("<loc>",$buffer);
        // return $buffer[1];
    //   echo  $home_url = esc_url(home_url('/'));die();
        // $buffer = str_replace('<?xml-stylesheet type="text/xsl" href="//trusted', '<?xml-stylesheet type="text/xsl" href="//aberdeen.trusted', $buffer);
        return $buffer;
    }
    /*Ignore in case of sitemap */
    // Replace normal URLs
    $home_url = esc_url(home_url('/'));
    $home_url_relative = wp_make_link_relative($home_url);

    // Replace URLs in inline scripts
    $home_url_escaped = str_replace('/', '\\/', $home_url);
    $home_url_escaped_relative = str_replace('/', '\\/', $home_url_relative);

    if ($buffer) {
        $buffer = str_replace($home_url, $home_url_relative, $buffer);
        $buffer = str_replace($home_url_escaped, $home_url_escaped_relative, $buffer);
    }

    return $buffer;
}

function multilocation_buffer_start_relative_url() {
    ob_start('multilocation_callback_relative_url');
}
function multilocation_buffer_end_relative_url() {
    if (ob_get_level() > 0) {
        ob_flush();
    }

}