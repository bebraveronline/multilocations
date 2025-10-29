=== Multi-Locations Pro ===
Contributors: Jody Nesbitt, hosting.io
Donate link: 
Tags: local SEO, multi-location, subdomain, location pages, geo-targeting, local business
Requires at least: 6.4
Tested up to: 6.8
Requires PHP: 8.1
Stable tag: 3.3.0
License: GPLv2 or later
License URI: http://www.gnu.org/licenses/gpl-2.0.html

Create unlimited location-specific pages and subdomains for powerful local SEO. Transform your single-location site into a multi-location powerhouse.


== License ==
WP Locations is free software: you can redistribute it and/or modify it under the terms of the GNU General Public License as published by the Free Software Foundation, either version 3 of the License, or (at your option) any later version.

WP Locations distributed in the hope that it will be useful, but WITHOUT ANY WARRANTY; without even the implied warranty of MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the GNU General Public License for more details.

You should have received a copy of the GNU General Public License along with WP Auto Locations. If not, see <http://www.gnu.org/licenses/>.

License: GPLv2 or later
License URI: http://www.gnu.org/licenses/gpl-2.0.html

== Description ==

Transform your single-location website into a powerful multi-location SEO machine. Multi-Locations Pro automatically creates location-specific pages and subdomains that rank for local searches in unlimited geographic areas.

**Perfect for businesses serving multiple locations:**
* Wedding photographers covering different regions
* Service companies with multiple territories  
* Franchises with various locations
* Any business wanting to dominate local search results

**Key Features:**

🎯 **Location-Specific Content Generation**
* Automatically replace [town], [county], [country] placeholders with real location data
* Create unlimited location variations from single templates
* Generate unique meta titles and descriptions for each location
* SEO-optimized URLs like `/london/wedding-photography/`

🌍 **Comprehensive Geographic Database**
* Pre-loaded with thousands of towns, counties, and countries
* Easy installation of regional data (UK, US, Canada, Australia, etc.)
* Custom location management and organization
* Hierarchical location structure (Country > County > Town)

⚡ **Performance Optimized**
* Advanced caching system for fast page loads
* Efficient database queries with proper indexing
* Optimized for large-scale deployments (1000+ locations)
* Bot protection to preserve server resources

🔧 **Content Management Tools**
* Visual page builder integration (Elementor, Gutenberg)
* Content spinning for variation across locations
* Template system for consistent branding
* Bulk operations for efficient management

🛡️ **Enterprise Security**
* WordPress security best practices
* SQL injection protection
* CSRF and XSS prevention
* Regular security audits and updates

Whether you're scaling from 10 locations to 10,000, Multi-Locations Pro provides the tools and performance needed to dominate local search results across all your target markets.

== Installation ==

**Automatic Installation (Recommended):**
1. Log in to your WordPress admin dashboard
2. Navigate to Plugins → Add New
3. Search for "Multi-Locations Pro"
4. Click "Install Now" and then "Activate"

**Manual Installation:**
1. Download the plugin ZIP file
2. Upload to `/wp-content/plugins/` directory and extract
3. Activate the plugin through the 'Plugins' menu in WordPress

**Getting Started:**
1. Go to Multi-Locations in your WordPress admin menu
2. Install your regional database (UK, US, Canada, etc.)
3. Create your first location template
4. Add location placeholders like [town] and [county] to your content
5. Select target locations and publish

Your location-specific pages will be automatically generated and accessible via SEO-friendly URLs.

== Frequently Asked Questions ==

= How many locations can I create? =
Unlimited. The plugin is optimized to handle thousands of locations efficiently. We've tested deployments with 10,000+ locations successfully.

= Does this work with page builders like Elementor? =
Yes! Multi-Locations Pro integrates seamlessly with Elementor, Gutenberg, and other popular page builders. Simply add location placeholders like [town] and [county] to your templates.

= How do I create location-specific URLs? =
URLs are automatically generated based on your location data. For example, if you have a "wedding-photography" template and select "London" as a location, the URL becomes `/london/wedding-photography/`.

= Can I customize the URL structure? =
Yes, you can configure custom URL patterns in the plugin settings. Options include `/location/service/`, `/service/location/`, or custom formats.

= Does this affect my site's SEO? =
Positively! Each location page is treated as unique content by search engines, helping you rank for local searches in multiple areas. The plugin generates unique meta titles and descriptions for each location.

= What regional databases are included? =
We include comprehensive databases for UK, US, Canada, Australia, and other major regions. You can also add custom locations manually or import your own data.

= Will this slow down my website? =
No. The plugin includes advanced caching and performance optimization specifically designed for large-scale location deployments. Most sites see improved performance.

= Can I use this for different services in different locations? =
Absolutely! Create different templates for different services, then select which locations apply to each service. Perfect for businesses offering varied services across different regions.

= Is technical support included? =
Yes, we provide comprehensive support for setup, configuration, and troubleshooting. Documentation and video tutorials are also available.

= Can I migrate from other location plugins? =
Yes, we provide migration tools and support for moving from other location-based plugins. Contact support for assistance with your specific setup.

== Changelog ==
= 3.3.0 =
* Major Architectural Change: Security monitoring features moved to standalone CSI (Collective Security Intelligence) plugin
* Enhancement: Improved plugin modularity and reduced core plugin size by removing security monitoring overhead
* Enhancement: Dedicated AI-powered security monitoring now available as separate specialized plugin
* Performance: Reduced memory footprint and improved loading times
* Compatibility: Seamless integration with CSI plugin for users requiring advanced security features
* Notice: Legacy Cloudflare API field remains for basic compatibility (enhanced features in CSI plugin)

= 3.2.90 =
* Critical SEO Fix: Fixed sitemap generation for page-based mode URLs  
* Major Issue: Sitemap was generating subdomain-style URLs even in page-based mode
* Fixed: RankMath integration now correctly generates flat URLs (domain.com/town-service) for page mode
* Fixed: Added location pages to main page sitemap for proper search engine discovery
* Enhancement: Created dedicated locations-sitemap.xml for comprehensive location page indexing
* Enhancement: Automatic mode detection - works correctly for both page and subdomain modes
* Enhancement: Template-specific snippet fallback system completed with proper Yoast SEO integration
* Enhancement: Added page-based URL support to Yoast SEO title and meta description processing
* Enhancement: Removed redundant Generic Content meta box from Template Content editor
* SEO Impact: Ensures all dynamically generated location pages are discoverable by search engines
* Performance: Efficient sitemap generation with proper lastmod, changefreq, and priority values
* UX: Cleaner admin interface with removal of confusing duplicate functionality

= 3.2.89 =
* Major Feature: Snippet-Based Meta Description System - Revolutionary scalable meta description uniqueness
* Feature: Added 5 snippet fields (snippet1-snippet5) to town database table for modular meta description content
* Feature: New admin interface section "Meta Description Snippets" with character limits and usage examples
* Feature: [snippet1] through [snippet5] placeholder support in all SEO integrations (Yoast, gtag, page handler)
* Feature: Intelligent snippet system allows gradual rollout - empty snippets are cleanly removed from output
* Enhancement: Mix and match snippets for infinite unique meta description combinations
* Enhancement: Modular approach: "Natural, relaxed photography in [town], [county], [snippet1]. [snippet2]. [snippet3]"
* Enhancement: Flexible usage - single snippet for full custom descriptions or multiple snippets for modular content
* Enhancement: 100 character limit per snippet with helpful placeholder examples in admin interface
* Enhancement: Immediate SEO wins with minimal effort - add snippet1 to get unique "near [landmark]" descriptions
* Enhancement: Perfect for scaling from 10 to 1000+ locations with manageable content creation workload
* Performance: Efficient database schema with proper varchar(255) sizing for snippet storage
* UX: Clear admin interface with usage examples and character count guidance
* Compatibility: Works with existing placeholder system ([town], [county], [NAME]) without conflicts
* Scalability: Transform generic meta descriptions into highly targeted local variations effortlessly

= 3.2.88 =
* Critical Bug Fix: Fixed [county] placeholder not being replaced in SEO meta descriptions
* Enhancement: Added [county] and [town] placeholder support to Yoast SEO title and meta description filters
* Enhancement: Added [county] placeholder support to Google Analytics gtag integration for proper location tracking
* Enhancement: Added [county] placeholder support to template meta description processing in page URL handler
* Bug Fix: SEO meta descriptions now properly display county names (e.g., "Antrim", "Down") instead of literal [county] text
* Bug Fix: Fixed inconsistency where [county] worked in page content but not in meta descriptions
* Enhancement: Complete placeholder system now supports all location variables across all SEO integrations
* Compatibility: Maintains backward compatibility with existing [town] and [NAME] placeholder usage
* Performance: Optimized county data retrieval for meta description processing
* UX: Improved SEO consistency across all location-based content and meta data

= 3.2.87 =
* Major Feature: Service-Specific Generic Content System - Revolutionary content scaling architecture
* Feature: Template Content posts now include 5 service-specific generic content fields as fallbacks
* Feature: Enhanced 3-tier fallback hierarchy: Location-specific → Template-specific → Global generic → Empty
* Feature: Eliminates content duplication across services (83% reduction in duplicate content)
* Enhancement: Perfect for dual-mode deployment (page mode + subdomain mode) with same content system
* Enhancement: Scales from 30 locations to 1000+ locations with minimal content management overhead
* Enhancement: Universal system works for local services (photography) and national businesses (mediation)
* Enhancement: Template Content admin interface with clear shortcode usage documentation
* Enhancement: Town edit page labels updated to "Global Generic Content 1-5" for hierarchy clarity
* Performance: Optimized fallback logic with efficient meta field queries
* UX: Comprehensive UI documentation showing fallback order and scaling benefits
* Architecture: Service-specific generics prevent cross-contamination between photography/videography content
* Scalability: 3 services × 5 generics = 15 base pieces vs 450 unique pieces (97% content efficiency)
* Compatibility: Maintains backward compatibility with existing generic content system

= 3.2.86 =
* Critical Fix: Resolved dynamic shortcode registration system for service-specific content
* Critical Fix: Fixed location detection for all Template Content posts (not just hardcoded services)
* Bug Fix: Removed hardcoded videography redirect rules that conflicted with dynamic URL generation
* Enhancement: Dynamic shortcode registration now creates [town-unique1-5-{template-slug}] for ALL Template Content posts
* Enhancement: Location detection regex pattern now dynamically includes all published Template Content slugs
* Enhancement: Service-specific shortcodes now work consistently across photography, videography, and all custom services
* Bug Fix: Fixed town detection failing on videographer pages while working on photography pages
* Bug Fix: Removed conflicting URL rewrite rules for old videography→videographer redirects
* Performance: Optimized shortcode registration to use closures instead of individual handler functions
* Compatibility: Ensures all Template Content posts automatically generate working shortcodes and location detection
* UX: Consistent behavior across all service types - no more hardcoded service limitations

= 3.2.85 =
* Feature: Service-Specific Unique Content System - Revolutionary scalable content management for multi-service businesses
* Feature: Unlimited unique content per service per location (10 services × 5 paragraphs = 50 unique content blocks per location)
* Feature: New database table `mlocation_town_service_content` for service-specific content storage
* Feature: Service selector dropdown in admin interface (PAGES mode) populated from published Template Content posts
* Feature: New shortcode system `[town-unique1-ServiceName]` for service-specific content with template title matching
* Feature: 3-tier fallback system: service-specific content → generic content → empty (prevents content gaps)
* Enhancement: Renamed existing shortcodes from `[town-unique1-5]` to `[town-unique-generic1-5]` for clarity
* Enhancement: Removed Display Option 1 & 2 fields for PAGES mode (not needed for page-based locations)
* Enhancement: Scalable admin interface - content fields appear dynamically based on selected service
* Enhancement: Prevents thin content issues for multi-service businesses (photography + videography + entertainment)
* Enhancement: Perfect for growing family businesses and service expansion
* Performance: Efficient service-specific content queries with proper indexing and foreign key relationships
* UX: Intuitive admin workflow - select service, add content, use shortcodes in templates
* Documentation: Comprehensive SERVICE_SPECIFIC_UNIQUE_CONTENT.md guide with implementation examples
* Backward Compatibility: Existing generic content preserved and accessible via new shortcode names

= 3.2.84 =
* Feature: Added Google Analytics integration with admin settings for Tag ID configuration
* Feature: Location pages now track with proper SEO-friendly URLs (e.g., /belfast-wedding-photography/)
* Enhancement: Google Analytics automatically injects on location pages with correct page titles
* Enhancement: Real-time tracking shows individual location performance instead of generic template URLs
* Fix: Resolved double-counting issue where single visits were tracked multiple times
* Fix: Fixed infinite loop and white page issues with URL filtering
* Performance: Optimized script enqueuing for location pages to ensure proper analytics loading
* UX: Added clear admin interface for Google Analytics Tag ID input in General Settings

= 3.2.83 =
* Maintenance: Comprehensive debug logging cleanup removing all remaining development debug statements
* Maintenance: Removed debug logging from traffic statistics, dashboard widgets, and upload functions
* Performance: Eliminated unnecessary ML DEBUG logging statements from admin interfaces
* Maintenance: Cleaned up empty lines and debug comment blocks for cleaner codebase
* Enhancement: Maintained all functional debugging capabilities via admin settings when needed
* Quality: Systematic code cleanup ensuring no bloat or redundant debugging artifacts remain

= 3.2.82 =
* Performance: Major performance optimization - removed 92 debug logging statements that executed on every page load
* Performance: Eliminated performance-impacting error_log() and ml_log() calls from page-url-handler.php
* Performance: Significantly improved live site performance by removing constant logging overhead
* Enhancement: Preserved controlled logging capabilities via admin settings when debugging is needed
* Maintenance: Cleaned up development debug code while maintaining all functional features

= 3.2.81 =
* Feature: Added simple old schema redirect support for legacy URLs
* Enhancement: Non-interfering redirect system preserves core functionality
* Bug Fix: Maintains proper page content and styling while adding redirect capability
* Performance: Minimal impact redirect checking for 3-segment legacy URLs

= 3.2.80 =
* Bug Fix: Fixed dashboard widget undefined variable causing PHP errors and warnings
* Enhancement: Dashboard widget now displays both town and page traffic using unified UNION queries
* Enhancement: Added location type indicators (🏘️ Town, 📄 Page) in dashboard widget for better visibility
* Bug Fix: Fixed comprehensive traffic statistics SQL query issues with column references
* Bug Fix: Corrected WHERE clause filtering to work properly with UNION query structure
* Bug Fix: Fixed search, date, and hits filters to use proper column names in combined results
* Improvement: Dashboard widget and comprehensive stats now show consistent traffic data
* Performance: Optimized traffic statistics queries for better database performance

= 3.2.79 =
* Feature: Implemented comprehensive location traffic tracking system with aggregated hit counts
* Feature: Added Location Traffic dashboard widget showing top/bottom performing locations
* Enhancement: Traffic logging integrated into shortcode processing for accurate page visit tracking
* Enhancement: One-time per page visit logging to prevent duplicate hit counting
* Bug Fix: Fixed invalid town URLs (e.g., /no-town-wedding-photography) now return proper 404 responses instead of creating fake pages
* Bug Fix: Removed fake town object creation for testing, improving SEO and user experience
* Performance: Optimized traffic tracking with efficient database operations and proper indexing
* Security: Traffic logging uses prepared statements and validates town existence before logging
* Documentation: Added comprehensive stat_logging.md documentation for Central Management API integration

= 3.2.78 =
* Feature: Added WordPress Dashboard widget for Multi Locations cache overview
* Enhancement: Dashboard widget displays locations count (countries, counties, towns)
* Enhancement: Real-time cache performance metrics (entries, size, status)
* Enhancement: Integrated Clear Cache button in dashboard widget with AJAX functionality
* Enhancement: Recent activity tracking (towns updated in last 7 days, logging status)
* Bug Fix: Completely resolved apostrophe over-escaping with smart quote conversion
* Bug Fix: Fixed cache statistics synchronization between dashboard widget and cache management page
* UX Improvement: Quick access to location management and cache clearing from WordPress dashboard

= 3.2.77 =
* UI Enhancement: Moved Error Logs from submenu to General Settings tab
* UI Enhancement: Reordered Manage Locations with Towns first (previously third)
* UX Improvement: Town editing now stays on edit page after saving instead of redirecting to list
* Bug Fix: Fixed apostrophe over-escaping in shortcode text fields (footer text, descriptions)
* Performance: Improved admin workflow efficiency for managing multiple locations
* Clean Up: Removed temporary debug code and logging system optimizations

= 3.2.76 =
* Added comprehensive Error Logs admin interface with on/off toggle
* Implemented centralized logging system with file management
* Fixed PHP 8.1+ deprecated warnings for null parameter passing
* Added multiple initialization guards to prevent excessive loading
* Enhanced debugging capabilities with log filtering and download options

= 3.2.75 =
* Bug fixes in unique footers 

= 3.2.74 =
* created a seperate footer placeholder structure, to allow more unique footers across locations
* moved caching system for easy access to WP Nav

= 3.2.73 =
* added multiple images per town 

= 3.2.72 =
* updatd image ALT names in locations
* added ability to have 5 unique text boxes per location

= 3.2.71 =
* added ability for multiple town description boxes for truly unique content per location

= 3.2.68 =
* bug fix where could not delete image in towns

= 3.2.67 =
* major fix on visual elements of pages, stil has issues, but mostly OK now


= 3.2.66 =
* API foundation pages added
* removed URL management fixes page
* removed image cleanup pages
* roughly 1000 lines of code removed

= 3.2.65 =
* Bug fix in URL generation for Pages-locations
* Place holder content removed

= 3.2.64 =
* Adding Locations via DB Fixed
* Fix for editing content boxes in elementor

= 3.2.63 =
* Performance: Major caching system optimization
* Security: Fixed geocoding cron performance issue
* Security: Enhanced SQL injection protection
* Security: Improved XSS prevention across admin interfaces
* Compatibility: PHP 8.4 compatibility verified
* Feature: Advanced bot protection system
* Fix: Database migration system improvements
* Fix: Admin interface navigation enhancements

= 3.2.2 =
* Performance: Major improvements to caching logic
* Fix: Reduced server resource consumption
* Fix: Optimized database queries

= 3.1.3 =
* Security: Comprehensive security hardening update
* Security: SQL injection prevention
* Security: XSS protection enhancements
* Security: CSRF protection implementation
* Performance: Removed unused Google Maps integration
* Performance: Reduced plugin size by ~70KB
* Quality: WordPress coding standards compliance

= 3.1.2 =
* Security: Fixed multiple SQL injection vulnerabilities
* Security: Enhanced XSS protection
* Security: Added CSRF protection to forms
* Security: Improved file upload security
* Performance: Optimized database operations
* Compatibility: Modern PHP feature implementation

== Upgrade Notice ==

= 3.2.87 =
Revolutionary content scaling update introducing Service-Specific Generic Content System. Eliminates 83% of content duplication across services. Perfect for businesses scaling from 30 to 1000+ locations. Template Content posts now include service-specific fallback content. Enhanced 3-tier fallback hierarchy prevents thin content while enabling massive scale deployment. Essential for multi-service businesses and national expansion.

= 3.2.86 =
Critical update resolving dynamic shortcode and location detection issues. Fixes service-specific shortcodes not working for all Template Content posts. Removes hardcoded service limitations - now works with any custom service template. Essential for multi-service businesses using videography, photography, and custom services. Immediate upgrade recommended for proper functionality.

= 3.2.85 =
Revolutionary update introducing Service-Specific Unique Content System. Perfect for multi-service businesses needing substantial unique content per location per service. Unlimited scalability: 10 services × 5 paragraphs = 50 unique content blocks per location. Existing content preserved with new shortcode names. Includes comprehensive documentation and admin interface enhancements.

= 3.2.84 =
Major Google Analytics integration update. Location pages now track with proper SEO URLs like /belfast-wedding-photography/ instead of generic templates. Includes admin settings for Google Analytics Tag ID configuration and real-time location performance tracking.

= 3.2.83 =
Maintenance release completing debug logging cleanup. Removes all remaining development debug statements while preserving functional debugging capabilities through admin settings.

= 3.2.82 =
Critical performance update removing 92 debug logging statements that executed on every page load. Significantly improves live site performance while preserving all functionality and controlled debugging capabilities.

= 3.2.80 =
Important bug fix release resolving traffic statistics display issues. Dashboard widget and comprehensive stats now show consistent data. Fixes PHP errors and improves query performance.

= 3.2.79 =
Major update adding location traffic tracking and analytics. Fixes invalid URL handling for better SEO. Includes comprehensive dashboard widgets for performance monitoring.

= 3.2.63 =
Critical performance and security update. Includes fixes for geocoding performance issues and enhanced protection systems. Backup recommended before upgrading.

= 3.1.3 =
High priority security update containing critical vulnerability fixes. Update immediately for production sites.