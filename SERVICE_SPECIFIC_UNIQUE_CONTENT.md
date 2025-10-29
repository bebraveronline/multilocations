# Service-Specific Unique Content System

## ⚠️ **IMPORTANT: Database Table Requirement**

**Before using this system, ensure the database table is created:**

```sql
-- Check if table exists
SHOW TABLES LIKE 'wp_mlocation_town_service_content';

-- If table doesn't exist, create it:
CREATE TABLE IF NOT EXISTS wp_mlocation_town_service_content (
    id int(11) unsigned NOT NULL AUTO_INCREMENT,
    town_id int(11) unsigned NOT NULL,
    template_id int(11) unsigned NOT NULL,
    service_description1 text DEFAULT NULL,
    service_description2 text DEFAULT NULL,
    service_description3 text DEFAULT NULL,
    service_description4 text DEFAULT NULL,
    service_description5 text DEFAULT NULL,
    created datetime DEFAULT CURRENT_TIMESTAMP,
    modified datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY unique_town_template (town_id, template_id),
    KEY idx_town_id (town_id),
    KEY idx_template_id (template_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

**🔍 Debugging Note:** If service content is not saving, the first step should always be to verify the database table exists. This is the most common cause of failure.

---

## Multi-Locations Plugin Enhanced Content Management

**Version:** 3.2.87+  
**Date:** July 17, 2025  
**Purpose:** Scalable unique content system for multi-service businesses with service-specific global overrides  

---

## 🎯 **Problem Solved**

### Original Limitation
- **5 unique content fields per location** total
- Works for single service businesses
- **Thin content problem** with multiple services:
  - Photography + Videography + Entertainment = limited content per service
  - Not scalable for growing service offerings

### Solution Implemented
- **Service-specific unique content** system
- **Unlimited scalability**: Each service gets 5 unique content fields per location
- **Fallback system** maintains existing content as generic backup

---

## 🔧 **Technical Implementation**

### Database Structure

#### Existing Table (Preserved)
```sql
mlocation_town
├── business_description1-5  → Generic content (fallback)
├── Other existing fields...
```

#### New Table (Added)
```sql
mlocation_town_service_content
├── id (primary key)
├── town_id (foreign key → mlocation_town.id)
├── template_id (foreign key → template_content posts)
├── service_description1 (text)
├── service_description2 (text)
├── service_description3 (text)
├── service_description4 (text)
├── service_description5 (text)
├── created (datetime)
├── modified (datetime)
```

### Admin Interface Changes

#### PAGES Mode Only
- **Removed**: Display Option 1 & 2 fields (not needed for pages)
- **Added**: Service selector dropdown
- **Added**: 5 unique content fields per selected service
- **Added**: 5 service-specific global override fields (v3.2.87)

#### Service Selector
- **Source**: Published `template_content` posts
- **Display**: Post title (e.g., "Wedding Photography", "Videography")
- **Filter**: Only published templates shown

#### Service-Specific Global Override Section (NEW v3.2.87)
- **Visibility**: Hidden by default, shows only after service selection
- **Dynamic labeling**: "Global Content Overrides for [Service Name]"
- **Dynamic field names**: `global_override_{template_id}_{field_number}`
- **Service-specific shortcodes**: Updates to show service-specific shortcode examples
- **AJAX loading**: Loads existing service-specific override content
- **Data storage**: WordPress options table with unique keys per service

---

## 📝 **Shortcode System**

### Existing Shortcodes (Renamed)
```
OLD: [town-unique1] → business_description1
NEW: [town-unique-generic1] → business_description1
NEW: [town-unique-generic2] → business_description2
NEW: [town-unique-generic3] → business_description3
NEW: [town-unique-generic4] → business_description4
NEW: [town-unique-generic5] → business_description5
```

### New Service-Specific Shortcodes
```
Format: [town-unique{1-5}-{Template Title}]

Examples:
[town-unique1-Wedding Photography] → service_description1 for Wedding Photography
[town-unique2-Wedding Photography] → service_description2 for Wedding Photography
[town-unique1-Videography] → service_description1 for Videography
[town-unique1-Entertainment] → service_description1 for Entertainment
```

### Fallback Logic (4-Tier System - NEW in v3.2.87)
1. **Location-specific service content** (highest priority) - `mlocation_town_service_content` table
2. **Service-specific global override** (NEW) - WordPress options table per service
3. **Template generic content** (fallback) - Template Content post meta
4. **Global placeholder** (final fallback) - Global admin settings

### New Service-Specific Global Override Shortcodes (v3.2.87)
```
Format: [town-unique-generic{1-5}-{Template Title}]

Examples:
[town-unique-generic1-Wedding Photography] → Override template generic 1 for Wedding Photography
[town-unique-generic2-Wedding Photography] → Override template generic 2 for Wedding Photography
[town-unique-generic1-Videography] → Override template generic 1 for Videography
```

```php
// Updated 4-tier fallback logic (v3.2.87)
if (!empty($location_service_content)) {
    return $location_service_content; // Location-specific service content
} elseif (!empty($service_global_override)) {
    return $service_global_override; // Service-specific global override (NEW)
} elseif (!empty($template_generic_content)) {
    return $template_generic_content; // Template generic content
} elseif (!empty($global_placeholder)) {
    return $global_placeholder; // Global placeholder
} else {
    return $fallback_attribute; // Fallback attribute or empty
}
```

---

## 💼 **Business Use Cases**

### Multi-Service Photography Business
```
Services: Photography, Videography, Entertainment
Locations: Belfast, Dublin, Cork

Content Structure:
├── Belfast
│   ├── Generic (5 paragraphs) → [town-unique-generic1-5]
│   ├── Wedding Photography (5 paragraphs) → [town-unique1-5-Wedding Photography]
│   ├── Videography (5 paragraphs) → [town-unique1-5-Videography]
│   └── Entertainment (5 paragraphs) → [town-unique1-5-Entertainment]
```

### Scalability Benefits
- **10 services × 5 paragraphs = 50 unique content blocks per location**
- **Prevents thin content** issues
- **Service-specific SEO** optimization
- **Family business expansion** ready

---

## 🚀 **Usage Examples**

### Template Content Creation
```html
<!-- Wedding Photography Template -->
<h2>Wedding Photography in [town]</h2>
[town-unique1-Wedding Photography]

<h3>Our Photography Style</h3>
[town-unique2-Wedding Photography]

<h3>Local Expertise</h3>
[town-unique3-Wedding Photography]

<h3>Why Choose Us</h3>
[town-unique4-Wedding Photography]

<h3>Getting Started</h3>
[town-unique5-Wedding Photography]
```

### Videography Template
```html
<!-- Videography Template -->
<h2>Wedding Videography in [town]</h2>
[town-unique1-Videography]

<h3>Our Filming Approach</h3>
[town-unique2-Videography]

<!-- Falls back to generic if videography content not set -->
<h3>Our Experience</h3>
[town-unique3-Videography]
```

---

## 🔄 **Migration Strategy**

### Existing Content (Preserved)
- **Current unique content remains** as generic fallbacks
- **No content loss** during upgrade
- **Backward compatibility** maintained

### New Content Workflow
1. **Admin selects service** from dropdown
2. **Fills 5 unique content fields** for that service
3. **Shortcodes automatically work** in templates
4. **Fallback to generic** if service content empty

---

## 🎨 **Admin Interface Workflow**

### Step 1: Edit Town
1. Navigate to **Multi Locations → Edit Town**
2. Scroll to **Unique Content** section

### Step 2: Select Service
1. **Service dropdown** shows published templates
2. Select **"Wedding Photography"** (example)
3. **5 content fields** appear for that service

### Step 3: Add Content
1. **Service Description 1-5** text areas
2. **Save** - content stored in service-specific table
3. **Switch services** - different content fields load

### Step 4: Use in Templates
1. **Template Content** posts use new shortcodes
2. **Automatic fallback** to generic content
3. **Service-specific SEO** content per location

---

## 📊 **Content Strategy Benefits**

### SEO Advantages
- **Service-specific content** per location
- **Substantial unique content** (100+ words per paragraph)
- **Prevents thin content** penalties
- **Multiple keyword targeting** opportunities

### Business Growth Support
- **Unlimited service expansion**
- **Family business ready** (photography → videography → entertainment)
- **Professional scalability**
- **Content organization** by service type

### User Experience
- **Relevant service content** per location
- **Consistent fallback** system
- **Admin efficiency** with service selection
- **Template reusability** across services

---

## 🛠️ **Technical Notes**

### Database Performance
- **Indexed foreign keys** for optimal performance
- **Separate table** prevents bloating main town table
- **Efficient queries** with proper relationships

### Shortcode Processing
- **Context-aware** shortcode detection
- **Template title matching** for service identification
- **Cached lookups** for performance

### Admin UX
- **Progressive disclosure** - content fields appear on service selection
- **Intuitive workflow** - select service, add content, use shortcodes
- **Clear labeling** - service-specific vs generic content

---

## 🎯 **Implementation Checklist**

### Database
- [x] Create `mlocation_town_service_content` table
- [x] Add proper indexes and foreign keys
- [x] Preserve existing content structure

### Admin Interface
- [x] Remove Display Options 1 & 2 (PAGES mode)
- [x] Add service selector dropdown
- [x] Add 5 service-specific content fields
- [x] Update form processing

### Shortcodes
- [x] Rename existing `[town-unique1-5]` to `[town-unique-generic1-5]`
- [x] Create new `[town-unique1-5-TemplateName]` shortcodes
- [x] Implement 3-tier fallback system
- [x] Dynamic shortcode registration for all template_content posts

### Documentation
- [x] Create this documentation
- [x] Update plugin readme
- [x] Update version number

---

## 🚀 **Future Enhancements**

### Potential Additions
- **Service-specific images** (similar to unique content)
- **Service-specific footer content**
- **Bulk content import** for multiple services
- **Content templates** for quick setup
- **Service content analytics**

### Advanced Features
- **Content scheduling** per service
- **A/B testing** for service content
- **Content performance tracking**
- **AI-generated content** suggestions

---

## 📈 **Success Metrics**

### Quantifiable Benefits
- **Content Volume**: 5 paragraphs → 50+ paragraphs per location
- **SEO Improvement**: Service-specific keyword targeting
- **Scalability**: Unlimited service expansion
- **Admin Efficiency**: Organized content management

### Business Impact
- **Reduced thin content** concerns
- **Better service differentiation**
- **Professional multi-service** presence
- **Family business expansion** support

---

---

## 🚀 **v3.2.87 Service-Specific Global Override System**

### Critical Problem Solved
**Issue**: Global override content was shared across all services, causing cross-contamination.
- Example: Adding "test content" to Video service Global Override 1 would show in Entertainment service
- Root cause: All services shared the same `business_description1-5` fields

### Technical Solution Implemented

#### Frontend Changes
1. **Dynamic field naming**: Changed from static `business_description1` to dynamic `global_override_{templateId}_{fieldNumber}`
2. **Service-specific shortcode display**: Shows `[town-unique-generic1-wedding-photography]` vs `[town-unique-generic1-wedding-videography]`
3. **Contextual visibility**: Global override section only appears after service selection
4. **AJAX content loading**: Loads existing service-specific override content when switching services

#### Backend Changes
1. **Form processing**: Regex pattern `/^global_override_(\d+)_(\d+)$/` captures service-specific fields
2. **Data storage**: WordPress options table with keys like `ml_town_7_global_override_2749_1`
3. **AJAX handler**: New `load_global_override_content_ajax()` function
4. **Service isolation**: Each service template ID has completely separate override content

#### Data Flow
- **Save**: `global_override_2749_1` → `ml_town_7_global_override_2749_1` (WordPress options)
- **Load**: Query by service template ID to populate correct fields
- **Result**: Video and Photo services have completely separate global override content

### Admin UX Improvements
- **Smart labeling**: "Global Content Overrides for Wedding Photography" vs "for Wedding Videography"  
- **Field clearing**: Automatically clears fields when switching services to prevent confusion
- **Service-specific shortcodes**: Dynamic shortcode examples update based on selected service

### 🎯 **Unified Placeholder Management Interface (v3.2.87 Enhancement)**

#### Major UX Architectural Improvement
**Issue**: Placeholder management was scattered across multiple standalone sections, creating long, cluttered pages with redundant functionality.

#### Complete Interface Redesign
1. **Progressive Disclosure System**: Single dropdown selector reveals relevant content
2. **Unified Service Management**: All placeholder types (content, images, footer) organized by service
3. **Logical Hierarchy**: Clear separation between global fallbacks and service-specific content

#### New Interface Structure
- **🌍 Global Placeholders** (dropdown option)
  - Global image placeholders (Country/County/Town levels)
  - Global footer placeholders (text + image)
  - Used when no service-specific content exists
  
- **🎯 Service-Specific Sections** (per template)
  - Content placeholders only (5 unique content fields)
  - Service-specific shortcode examples
  - Clean focus on content differentiation

#### Benefits Achieved
- **Eliminated redundancy**: No more duplicate image/footer sections per service
- **Shortened page length**: Progressive disclosure prevents overwhelming interface
- **Improved workflow**: Related content grouped logically by service type
- **Better targeting**: Global vs service-specific content clearly separated

#### Technical Implementation
- **Form processing**: Added handlers for service-specific image and footer management
- **Data storage**: Service-specific options using template ID keys
- **JavaScript enhancement**: Progressive field visibility based on dropdown selection
- **Clean separation**: Global placeholders managed separately from service-specific content

**Status:** ✅ **FULLY IMPLEMENTED**  
**Version:** 3.2.87+  
**Compatibility:** WordPress 5.0+, PHP 7.4+  
**Last Updated:** July 17, 2025  

---

## 📞 **Support & Usage**

For questions about this system:
1. Check existing shortcode examples in templates
2. Review admin interface tooltips
3. Test fallback behavior with different content combinations
4. Monitor SEO performance improvements

**Remember:** This system is designed for scalability - start with your core services and expand as your business grows!