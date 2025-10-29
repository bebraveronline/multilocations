# Service-Specific Shortcode Troubleshooting Guide

## ⚠️ **CRITICAL: If Shortcodes Display as Text Instead of Content**

When you see shortcodes like `[town-unique1-Wedding Videography]` displayed as plain text instead of being processed, follow these steps:

### **Step 1: Check Template Content Posts**

1. **Go to WordPress Admin → Template Content**
2. **Verify your service exists** (e.g., "Wedding Videography")
3. **Ensure the post is PUBLISHED** (not draft)
4. **Note the exact title** (spaces matter)

### **Step 2: Check Debug Logs**

1. **Enable ML Debug Logging** in Multi-Locations settings
2. **Refresh the page** where shortcodes should appear
3. **Check debug log** for messages like:
   ```
   SERVICE SHORTCODES: Found X template_content posts
   SERVICE SHORTCODES: Registered X shortcodes: town-unique1-Wedding Videography, town-unique1-wedding-videography, ...
   ```

### **Step 3: Verify Shortcode Registration**

If logs show "Found 0 template_content posts":
- Check if Template Content post type exists
- Verify posts are published
- Try deactivating and reactivating the plugin

### **Step 4: Test Different Shortcode Formats**

⚠️ **IMPORTANT**: WordPress shortcodes with spaces can be problematic. Always try the sanitized version first:

Try these variations in order:
1. `[town-unique1-wedding-videography]` (sanitized with dashes) **← TRY THIS FIRST**
2. `[town-unique1-Wedding Videography]` (exact title with spaces)
3. `[town-unique-generic1]` (fallback to generic content)
4. `[town-unique1-test]` (test shortcode to verify registration)

### **Step 5: Check Database Table**

If shortcodes work but show generic content:
1. **Check if service table exists:**
   ```sql
   SHOW TABLES LIKE 'wp_mlocation_town_service_content';
   ```
2. **If missing, deactivate and reactivate plugin**
3. **Add service content** in Multi-Locations → Edit Town

---

## 🔧 **Technical Implementation Details**

### **Shortcode Registration Process**

1. **Timing**: Shortcodes register on `wp_loaded` hook
2. **Source**: All published `template_content` posts
3. **Format**: `town-unique{1-5}-{ServiceTitle}`
4. **Variations**: Both exact title and sanitized versions

### **Database Requirements**

```sql
-- Required table
wp_mlocation_town_service_content (
    id, town_id, template_id, 
    service_description1, service_description2, 
    service_description3, service_description4, 
    service_description5, created, modified
)
```

### **Fallback Logic**

1. **Service-specific content** (from service table)
2. **Generic content** (from business_description fields)
3. **Empty** (if neither exists)

---

## 📝 **Shortcode Usage Examples**

### **Available Shortcodes**

For each Template Content post, these shortcodes are created:

```
[town-unique1-Wedding Photography]
[town-unique2-Wedding Photography]
[town-unique3-Wedding Photography]
[town-unique4-Wedding Photography]
[town-unique5-Wedding Photography]

[town-unique1-Videography]
[town-unique2-Videography]
... etc
```

### **Generic Content Shortcodes**

```
[town-unique-generic1]  → business_description1
[town-unique-generic2]  → business_description2
[town-unique-generic3]  → business_description3
[town-unique-generic4]  → business_description4
[town-unique-generic5]  → business_description5
```

### **Legacy Support**

Old shortcodes still work:
```
[town-unique1]  → business_description1
[town-unique2]  → business_description2
... etc
```

---

## 🚨 **Common Issues & Solutions**

### **Issue 1: Shortcodes Display as Text**

**Cause**: Shortcodes not registered properly
**Solution**: 
1. Check Template Content posts are published
2. Deactivate and reactivate plugin
3. Check debug logs for registration messages

### **Issue 2: Shows Generic Content Instead of Service Content**

**Cause**: Service table missing or no service content saved
**Solution**:
1. Verify database table exists
2. Go to Multi-Locations → Edit Town
3. Select service and add content
4. Save changes

### **Issue 3: Shortcode Works for Some Services, Not Others**

**Cause**: Template Content post missing or unpublished
**Solution**:
1. Check all Template Content posts are published
2. Verify exact spelling of service names
3. Clear any caching plugins

### **Issue 4: Location Variables Not Replacing**

**Cause**: Town detection not working
**Solution**:
1. Check URL structure matches location mode (page/subdomain)
2. Verify town exists in database
3. Test with working shortcodes like `[town-name]`

---

## 🛠️ **Debug Commands**

### **Check Template Content Posts**
```php
$templates = get_posts(array(
    'post_type' => 'template_content',
    'post_status' => 'publish',
    'posts_per_page' => -1
));
echo "Found " . count($templates) . " services";
```

### **Check Registered Shortcodes**
```php
global $shortcode_tags;
$service_shortcodes = array_filter(array_keys($shortcode_tags), function($key) {
    return strpos($key, 'town-unique') === 0;
});
print_r($service_shortcodes);
```

### **Test Service Content**
```php
global $wpdb;
$service_table = $wpdb->prefix . 'mlocation_town_service_content';
$results = $wpdb->get_results("SELECT * FROM {$service_table}");
print_r($results);
```

---

## 📋 **Checklist Before Using Shortcodes**

- [ ] Template Content posts exist and are published
- [ ] Service content table exists in database
- [ ] Plugin version is 3.2.87 or higher
- [ ] Service content has been added in admin
- [ ] Town detection is working (test with `[town-name]`)
- [ ] Debug logs show successful shortcode registration

---

## 🆘 **Emergency Fallback**

If service shortcodes don't work, use generic ones:
```
[town-unique-generic1] instead of [town-unique1-ServiceName]
[town-unique-generic2] instead of [town-unique2-ServiceName]
```

This ensures content always displays while troubleshooting.

---

**Version**: 3.2.88+  
**Last Updated**: July 16, 2025  
**Status**: Production Ready with Debug Support

## 🔍 **Quick Fix for Your Issue**

Based on the screenshots showing `[town-unique1-Wedding Videography]` as text instead of content:

### **SOLUTION: Use Sanitized Shortcode Names**

Instead of: `[town-unique1-Wedding Videography]`  
Use: `[town-unique1-wedding-videography]`

WordPress shortcodes with spaces can cause processing issues. The plugin now prioritizes sanitized names (spaces → dashes) for better compatibility.