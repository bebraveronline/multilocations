# Multi-Locations Plugin: Shortcode Implementation Guide

## Overview

The Multi-Locations plugin uses a hybrid approach for content replacement that combines WordPress shortcodes with custom content processing. Understanding this system is crucial for implementing new shortcodes correctly.

## Two Content Processing Systems

### 1. WordPress Shortcode System (RECOMMENDED for new shortcodes)

**Used by:** `[town-image]`, `[town-image1]` through `[town-image5]`, `[town-unique]`, `[town-unique1]` through `[town-unique5]`, location-specific content

**How it works:**
- Registered via `add_shortcode()`
- Processed through WordPress's `do_shortcode()` system
- Works in Elementor, Gutenberg, and all page builders
- Robust location detection via `multilocation_get_current_town_for_shortcode()`

**Example implementation:**
```php
function my_new_shortcode($atts = []) {
    $atts = shortcode_atts(['fallback' => ''], $atts, 'my-shortcode');
    
    // Use the PROVEN working location detection method
    require_once __DIR__ . '/includes/town-images.php';
    $townExist = MultiLocations_TownImages::get_current_town();
    
    if ($townExist) {
        $content = $townExist['some_field'];
        if (!empty($content)) {
            // Apply formatting and location variables
            $content = wpautop($content);
            $content = do_shortcode($content);
            $content = preg_replace('/' . preg_quote('[town]') . '/i', $townExist['town_name'], $content);
            return $content;
        }
    }
    
    return $atts['fallback'];
}

// Register on init hook for reliability
add_action('init', function() {
    add_shortcode('my-shortcode', 'my_new_shortcode');
}, 5);
```

### 2. Content Filter System (Legacy)

**Used by:** Basic `[NAME]`, `{NAME}` replacements in older content

**How it works:**
- Processed via `the_content` filter in `display_post_content()`
- Uses `preg_replace()` for string substitution
- More complex location detection logic
- Can be inconsistent with page builders

**Location:** `/includes/content-processing.php`

## Location Detection Methods

### Current Best Practice: `MultiLocations_TownImages::get_current_town()`

**IMPORTANT**: Always use the location detection method that's proven to work:

```php
// Load the town images class
require_once __DIR__ . '/includes/town-images.php';

// Use the PROVEN working location detection method
$townExist = MultiLocations_TownImages::get_current_town();
if ($townExist) {
    // Town data available as array:
    // $townExist['town_name'], $townExist['town_slug'], 
    // $townExist['business_description1'], etc.
}
```

**Why this method:**
- ✅ **Proven to work** on both local and live servers
- ✅ **Same method used by working `[town-image]` shortcodes**
- ✅ **Supports both page mode (`/la-mon-wedding-photography/`) and subdomain mode**
- ✅ **Handles URL parsing edge cases reliably**
- ✅ **Works in admin, frontend, and page builder contexts**

**Avoid**: `multilocation_get_current_town_for_shortcode()` - unreliable on live servers

### Legacy Methods (Avoid for new shortcodes)

- Custom URL parsing in each function
- Content filter system location detection
- Inconsistent behavior across contexts

## Successful Implementation Examples

### Working Shortcodes

1. **`[town-image]`** - Random town image (page-consistent)
2. **`[town-image1]` through `[town-image5]`** - Specific numbered images for precise control
3. **`[town-unique]`** - General town unique content
4. **`[town-unique1]` through `[town-unique5]`** - Numbered unique content blocks for variety
5. **`[town]`** - Simple name replacement (via content filters)

### Key Success Factors

1. **Use WordPress shortcode system** - More reliable than content filters
2. **Use proven location detection** - `multilocation_get_current_town_for_shortcode()`
3. **Apply consistent formatting** - `wpautop()`, `do_shortcode()`, location variables
4. **Test in multiple contexts** - Elementor, Gutenberg, direct pages

## Database Integration

### Adding New Fields

1. **Update database schema** in `multilocation_update_database_schema()`:
```php
$wpdb->query("ALTER TABLE {$wpdb->prefix}mlocation_town ADD COLUMN my_field text default NULL");
```

2. **Update plugin version** to trigger schema update

3. **Add admin form fields** in `/views/admin_edittown.php`

4. **Add form processing** in `/lib/admin.php` edittown function

### Field Naming Convention

- Use descriptive names: `business_description1`, `contact_info`, `opening_hours`
- Add to all location tables if needed: `mlocation_town`, `mlocation_county`, `mlocation_country`

## Common Pitfalls and Solutions

### Issue: Shortcode returns empty content

**Causes:**
- Location detection failing
- Database field empty
- Wrong location detection method

**Solution:**
- Use `multilocation_get_current_town_for_shortcode()`
- Check database content via admin panel
- Add debugging to trace execution

### Issue: Shortcode not processed (shows as literal text)

**Causes:**
- Not registered with `add_shortcode()`
- Function name conflicts
- Loading order issues
- Content filters running before shortcode processing

**Solution:**
- Verify shortcode registration on `init` hook
- Use unique function names  
- Place registration after function definition
- Ensure content filters run AFTER shortcodes (priority > 11)

### Issue: Works in some contexts but not others

**Causes:**
- Using content filter system instead of WordPress shortcodes
- Elementor compatibility issues
- Cache problems

**Solution:**
- Always use WordPress shortcode system for new shortcodes
- Test in multiple page builders
- Clear all caches when testing

## Testing Checklist

When implementing new shortcodes:

- [ ] Test in Elementor shortcode widget
- [ ] Test in Elementor text editor widget  
- [ ] Test in Gutenberg shortcode block
- [ ] Test in classic editor
- [ ] Test with different location URLs
- [ ] Test with no location context
- [ ] Test fallback behavior
- [ ] Verify database field saving
- [ ] Check HTML output formatting

## File Locations

- **Main shortcode functions:** `/multi-locations.php`
- **Location detection helper:** `/multi-locations.php` (`multilocation_get_current_town_for_shortcode()`)
- **Image shortcodes:** `/includes/town-images.php`
- **Admin forms:** `/views/admin_edittown.php`
- **Form processing:** `/lib/admin.php`
- **Legacy content filters:** `/includes/content-processing.php`

## Best Practices Summary

1. **Always use WordPress shortcode system** for new shortcodes
2. **Use `multilocation_get_current_town_for_shortcode()`** for location detection
3. **Apply consistent content formatting** (`wpautop`, location variables)
4. **Test across multiple page builders** and contexts
5. **Document your shortcodes** with clear usage examples
6. **Follow existing patterns** from working shortcodes like `[town-unique1]`

---

## Critical Fixes Applied

### Fix 1: Content Filter Priority
**Issue**: Shortcodes showing as literal text on live sites but working locally.
**Root cause**: Content filters were running before WordPress processed shortcodes.
**Solution**: Changed content filter priority from 50 to 12.

### Fix 2: Location Detection Method (MOST IMPORTANT)
**Issue**: `[town-unique]` shortcodes registered correctly but returned empty content on live server.
**Root cause**: Different location detection methods between working and non-working shortcodes.

**Problem discovered**: 
- `[town-image]` shortcodes used `MultiLocations_TownImages::get_current_town()` ✅ WORKED
- `[town-unique]` shortcodes used `multilocation_get_current_town_for_shortcode()` ❌ FAILED on live

**Solution applied**:
```php
// OLD - Failed on live server
$townExist = multilocation_get_current_town_for_shortcode();

// NEW - Uses same proven method as working [town-image] shortcodes  
require_once __DIR__ . '/includes/town-images.php';
$townExist = MultiLocations_TownImages::get_current_town();
```

**Result**: All shortcodes now work identically on both local and live environments.

## Available Shortcodes

### Image Shortcodes
- `[town-image]` - Random town image (consistent per page)
- `[town-image1]` - First specific image  
- `[town-image2]` - Second specific image
- `[town-image3]` - Third specific image
- `[town-image4]` - Fourth specific image  
- `[town-image5]` - Fifth specific image
- `[town-image-random]` - Truly random image each load

### Content Shortcodes  
- `[town-unique]` - General unique content field
- `[town-unique1]` - First numbered unique content
- `[town-unique2]` - Second numbered unique content
- `[town-unique3]` - Third numbered unique content
- `[town-unique4]` - Fourth numbered unique content
- `[town-unique5]` - Fifth numbered unique content

### Service-Specific Unique Content (NEW in v3.2.85+)
- `[town-unique1-wedding-photography]` - First unique content for Wedding Photography service
- `[town-unique2-wedding-photography]` - Second unique content for Wedding Photography service
- `[town-unique1-wedding-videography]` - First unique content for Wedding Videography service
- `[town-unique2-wedding-videography]` - Second unique content for Wedding Videography service
- Pattern: `[town-unique{1-5}-{service-slug}]` where service-slug is the template slug

### Global Generic Content (Legacy/Fallback)
- `[town-unique-generic1]` - First generic fallback content (renamed from [town-unique1])
- `[town-unique-generic2]` - Second generic fallback content
- `[town-unique-generic3]` - Third generic fallback content
- `[town-unique-generic4]` - Fourth generic fallback content
- `[town-unique-generic5]` - Fifth generic fallback content

### Service-Specific Global Override Content (NEW in v3.2.87)
- `[town-unique-generic1-wedding-photography]` - Override template generic 1 for Wedding Photography
- `[town-unique-generic2-wedding-photography]` - Override template generic 2 for Wedding Photography
- `[town-unique-generic1-wedding-videography]` - Override template generic 1 for Wedding Videography
- Pattern: `[town-unique-generic{1-5}-{service-slug}]` for service-specific generic overrides

### Footer Shortcodes
- `[town-footer-text]` - Location-specific footer text with placeholder fallback
- `[town-footer-image]` - Location-specific footer image with placeholder fallback

### Unique Content Image Shortcodes (NEW)
- `[town-unique1-image]` - First unique content image with placeholder fallback
- `[town-unique2-image]` - Second unique content image with placeholder fallback  
- `[town-unique3-image]` - Third unique content image with placeholder fallback
- `[town-unique4-image]` - Fourth unique content image with placeholder fallback
- `[town-unique5-image]` - Fifth unique content image with placeholder fallback

---

## Debug Tools Added

### Admin Bar Cache Management
- **Location Cache** dropdown in WordPress admin bar
- **Quick access** to clear cache, emergency clear, and view statistics
- **Debug log viewer** for troubleshooting shortcode issues

### Automatic Log Cleanup
- Debug logs auto-truncate when over 1MB
- Keeps last 50 entries for performance
- Access via admin bar → Location Cache → Debug Log

---

## Footer Content System (NEW in v3.2.74)

### Overview
A complete footer content management system with location-specific content and global fallbacks for non-location pages.

### Features Added
1. **Global Footer Placeholders** - Set default footer text and image via admin settings
2. **Location-Specific Footer Content** - Add unique footer text and images per town
3. **Smart Fallback System** - Automatically falls back to placeholders on non-location pages
4. **Database Integration** - Added `footer_text` and `footer_image` columns to `mlocation_town` table

### Usage Examples
```html
<!-- Basic usage -->
[town-footer-text]
[town-footer-image]

<!-- With custom attributes -->
[town-footer-text fallback="Contact us for more information"]
[town-footer-image class="custom-footer-img" alt="Footer image"]
```

### Fallback Logic
1. **Location Page**: Shows town-specific footer content if available
2. **Non-Location Page**: Shows global placeholder content
3. **No Content**: Shows fallback attribute if provided, otherwise empty

### Admin Management
- **Global Settings**: Admin → Multi Locations → Placeholder Images → Footer Placeholders
- **Town-Specific**: Edit Town → Footer Content section

---

---

## Global Placeholder System (NEW in v3.2.78)

### Overview
A comprehensive placeholder system that provides fallback content for all unique content shortcodes when used on non-location pages.

### Features Added
1. **Global Unique Content Placeholders** - Set default text and images for unique1-5 via admin settings
2. **Smart Fallback Logic** - Automatically falls back to placeholders when no location context
3. **New Image Shortcodes** - Added `[town-unique1-image]` through `[town-unique5-image]` with placeholder support
4. **Admin Management** - Easy placeholder management via Admin → Multi Locations → Placeholder Images

### Placeholder Fallback Logic
1. **Location Page**: Shows town-specific content if available
2. **Non-Location Page**: Shows global placeholder content
3. **No Placeholder**: Shows fallback attribute if provided, otherwise empty

### Usage Examples
```html
<!-- Text placeholders -->
[town-unique1] <!-- Shows location content OR global placeholder -->
[town-unique2 fallback="Default text"] <!-- Shows location OR placeholder OR fallback -->

<!-- Image placeholders -->
[town-unique1-image] <!-- Shows placeholder image on non-location pages -->
[town-unique2-image alt="Custom alt text" class="my-class"]
```

### Admin Management
- **Global Settings**: Admin → Multi Locations → Placeholder Images → Unique Content Placeholders
- **Town-Specific**: Edit Town → Unique Content sections (business_description1-5)

## Service-Specific Content Architecture (v3.2.87)

### 4-Tier Content Hierarchy
The plugin now supports a sophisticated fallback system for maximum content flexibility:

1. **Location-Specific Service Content** (highest priority)
   - `[town-unique1-wedding-photography]` → `mlocation_town_service_content` table
   - Unique content per service per location
   
2. **Service-Specific Global Override** (new in v3.2.87)
   - `[town-unique-generic1-wedding-photography]` → WordPress options table
   - Override template generic content per service
   
3. **Template Generic Content** (fallback)
   - `[town-unique-generic1]` → Template Content post meta
   - Service-agnostic generic content
   
4. **Global Placeholder** (final fallback)
   - Global placeholder content for non-location pages

### Admin Interface Updates (v3.2.87)
- **Global Override Content**: Shows contextually after service selection
- **Service-specific field names**: Dynamic naming prevents cross-contamination
- **AJAX content loading**: Loads existing service-specific overrides
- **Smart field clearing**: Prevents wrong content showing across services

*Last updated: 2025-07-17*
*Successful implementations: [town-image], [town-image1-5], [town-unique], [town-unique1-5], [town-footer-text], [town-footer-image], [town-unique1-5-image], service-specific unique content, service-specific global overrides*
*Critical fixes: Content filter priority + location detection method unified + service-specific global override system*
*Status: ✅ ALL SHORTCODES WORKING ON BOTH LOCAL AND LIVE SERVERS*
*Latest: ✅ SERVICE-SPECIFIC GLOBAL OVERRIDE SYSTEM IMPLEMENTED - ELIMINATES CONTENT CROSS-CONTAMINATION*