<?php
add_filter( 'rank_math/sitemap/enable_caching', '__return_false');
if(!function_exists('rm_get_domain')){
function rm_get_domain($url)
{
  $pieces = parse_url($url);
  $domain = isset($pieces['host']) ? $pieces['host'] : $pieces['path'];
  if (preg_match('/(?P<domain>[a-z0-9][a-z0-9\-]{1,63}\.[a-z\.]{2,6})$/i', $domain, $regs)) {
    return $regs['domain'];
  }
  return false;
}
}
add_filter( 'rank_math/sitemap/index', function( $xml ) {
    $siteurl=site_url();
    global $wpdb;
	$countyarray = [];
    $slugs = [];
	$slugcount=0;
    $countries = $wpdb->get_results("SELECT * FROM {$wpdb->prefix}mlocation_country", ARRAY_A);
	$counties = $wpdb->get_results("SELECT * FROM {$wpdb->prefix}mlocation_county", ARRAY_A);
	$towns = $wpdb->get_results("SELECT * FROM {$wpdb->prefix}mlocation_town", ARRAY_A);
    
    // Check location mode
    $options = get_option('multilocation_setting_option', array());
    $location_mode = $options['location_mode'] ?? 'subdomain';
    
    $domain=rm_get_domain($siteurl);
    $sitemaplinks='<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
	
	foreach($countries as $country) {
        $slugs[] = $country['slug'];
		$slugcount++;
		if($slugcount==1000){
			break;
		}
    }
	foreach($counties as $county) {
        $slugs[] = $county['slug'];
		$slugcount++;
		if($slugcount==1000){
			break;
		}
    }
	foreach($towns as $town) {
        $slugs[] = $town['slug'];
		$slugcount++;
		if($slugcount==1000){
			break;
		}
    }
	$args = array(
    'post_type'      => 'page',
    'posts_per_page' => 1,
    'orderby'        => 'modified',
    'order'          => 'DESC',
);

$recent_page_query = new WP_Query($args);

if ($recent_page_query->have_posts()) {
    while ($recent_page_query->have_posts()) {
        $recent_page_query->the_post();
        $page_modified_time = get_the_modified_time('Y-m-d H:i + e');
        
        // Display the modified date
    }
}

// Restore original post data
wp_reset_postdata();
	$args = array(
    'post_type'      => 'post',
    'posts_per_page' => 1,
    'orderby'        => 'modified',
    'order'          => 'DESC',
);

$recent_page_query = new WP_Query($args);

if ($recent_page_query->have_posts()) {
    while ($recent_page_query->have_posts()) {
        $recent_page_query->the_post();
        $post_modified_time = get_the_modified_time('Y-m-d H:i + e');
        
        // Display the modified date
    }
}

// Restore original post data
wp_reset_postdata();
    if ($location_mode === 'page') {
        // Page-based mode: Add a locations sitemap for all location pages
        $xml .= '
		<sitemap>
			<loc>'.$siteurl.'/locations-sitemap.xml</loc>
			<lastmod>'.$page_modified_time.'</lastmod>
		</sitemap>';
    } else {
        // Subdomain mode: Generate subdomain-specific sitemaps
        foreach($slugs as $slug) {
            
            //$towns[$county['county_id']][] = $county;
            // $towncount++;
            $xml .= '
		<sitemap>
			<loc>https://'.$slug.'.'.$domain.'/post-sitemap.xml</loc>
			<lastmod>'.$post_modified_time.'</lastmod>
		</sitemap>';
            $xml .= '
		<sitemap>
			<loc>https://'.$slug.'.'.$domain.'/page-sitemap.xml</loc>
			<lastmod>'.$page_modified_time.'</lastmod>
		</sitemap>';
        }
    }
		
    // 	debug($towns);
    // 	die();
	// $xml .= '
	// 	<sitemap>
	// 		<loc>'.$siteurl.'/locations-sitemap.xml</loc>
	// 		<lastmod>2020-09-14T20:34:15+00:00</lastmod>
	// 	</sitemap>';
		return   $xml;
}, 11 );

// Register locations sitemap for RankMath
add_filter( 'rank_math/sitemap/providers', function( $providers ) {
    $options = get_option('multilocation_setting_option', array());
    $location_mode = $options['location_mode'] ?? 'subdomain';
    
    if ($location_mode === 'page') {
        $providers['locations'] = array(
            'handles' => array( 'locations' ),
            'name' => 'Location Pages',
        );
    }
    
    return $providers;
});

// Add location pages to the main page sitemap for page-based mode
add_filter( 'rank_math/sitemap/page/content', function( $content ) {
    $options = get_option('multilocation_setting_option', array());
    $location_mode = $options['location_mode'] ?? 'subdomain';
    
    if ($location_mode !== 'page') {
        return $content; // Only modify in page mode
    }
    
    global $wpdb;
    $siteurl = site_url();
    
    // Get towns and templates
    $towns = $wpdb->get_results("SELECT slug FROM {$wpdb->prefix}mlocation_town", ARRAY_A);
    $templates = get_posts(array(
        'post_type' => 'template_content',
        'post_status' => 'publish',
        'posts_per_page' => -1
    ));
    
    $additional_urls = '';
    
    // Generate location page URLs
    foreach($towns as $town) {
        foreach($templates as $template) {
            $pagelink = $siteurl.'/'.$town['slug'].'-'.$template->post_name.'/';
            $additional_urls .= '
        <url>
            <loc>'.$pagelink.'</loc>
            <lastmod>'.date('c').'</lastmod>
            <changefreq>weekly</changefreq>
            <priority>0.8</priority>
        </url>';
        }
    }
    
    // Insert the additional URLs before the closing </urlset> tag
    $content = str_replace('</urlset>', $additional_urls . '
    </urlset>', $content);
    
    return $content;
});

// Debug function removed for production use
add_filter( 'rank_math/sitemap/locations/content', function() {
    $siteurl=site_url();
    $host = get_domain($_SERVER['SERVER_NAME']);
   
    // Check location mode
    $options = get_option('multilocation_setting_option', array());
    $location_mode = $options['location_mode'] ?? 'subdomain';
    
    $pageslimits=1000;
    $towncount=0;
    global $wpdb;
    $counties = $wpdb->get_results("SELECT * FROM {$wpdb->prefix}mlocation_county c JOIN {$wpdb->prefix}mlocation_town t ON t.county_id=c.id", ARRAY_A);

    $countyarray = [];
    $temp = [];
    $towns = [];
    $sitemaplinks='<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
    foreach($counties as $county) {
        
        $towns[$county['county_id']][] = $county;
        $towncount++;
    }
	
    $page_for_posts = get_option( 'page_for_posts' );
    $page_on_front = get_option( 'page_on_front' );
    $pagestoget=(floor($pageslimits/$towncount)??1)+20;
    $pages = get_pages(['number'=>$pagestoget,'exclude'=>[$page_for_posts,$page_on_front]]); 
    $recent_posts = wp_get_recent_posts(array(
		'numberposts' => $pagestoget, // Number of recent posts thumbnails to display
		'post_status' => 'publish' // Show only the published posts
	));
    // debug($recent_posts);die();
    /* Include homa page link for towns */
   // debug($towns);
	// die();
    if ($location_mode === 'page') {
        // Page-based mode: Generate flat URLs like domain.com/town-service
        // Get available templates
        $templates = get_posts(array(
            'post_type' => 'template_content',
            'post_status' => 'publish',
            'posts_per_page' => -1
        ));
        
        foreach($towns as $countytowns){
            if(!empty($countytowns)){
                foreach($countytowns as $town){
                    // Generate URLs for each template service
                    foreach($templates as $template) {
                        $pagelink = $siteurl.'/'.$town['slug'].'-'.$template->post_name.'/';
                        $sitemaplinks.='
                    <url>
                        <loc>'.$pagelink.'</loc>
                        <lastmod>2020-09-14T20:34:15+00:00</lastmod>
                    </url>';
                    }
                }
            }
        }
    } else {
        // Subdomain mode: Generate subdomain URLs
        foreach($towns as $countytowns){
            
            if(!empty($countytowns)){
                foreach($countytowns as $town){
                    $homepagelink='https://'.$town['slug'].'.'.$host;
                    $sitemaplinks.='
                    <url>
                        <loc>'.$homepagelink.'/</loc>$countyarray
                        <lastmod>2020-09-14T20:34:15+00:00</lastmod>
                    </url>';
                    
                    foreach ( $pages as $page ) {
                        $pagelink=$homepagelink.'/'.$page->post_name;
                        $sitemaplinks.='
                    <url>
                        <loc>'.$pagelink.'/</loc>
                        <lastmod>2020-09-14T20:34:15+00:00</lastmod>
                    </url>';
                    }
                    foreach ( $recent_posts as $post ) {
                        $postlink=$homepagelink.'/'.$post['post_name'];
                        $sitemaplinks.='
                    <url>
                        <loc>'.$postlink.'/</loc>
                        <lastmod>2020-09-14T20:34:15+00:00</lastmod>
                    </url>';
                    }
                }
            }
           
        }
    }
    // debug($host);
    // debug($towns);
    // die();
	return $sitemaplinks.'
    </urlset>';
} );
