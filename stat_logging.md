# Multi-Locations Plugin: Statistics Logging System

## Overview
The Multi-Locations plugin includes a comprehensive traffic and statistics logging system designed for integration with the Central Management Platform. This document outlines the database tables, data flow, and API integration requirements.

## Database Tables

### 1. Traffic Logging Table: `wp_mlocation_traffic_log`

**Purpose**: Aggregated traffic statistics for all location pages

**Structure**:
```sql
CREATE TABLE wp_mlocation_traffic_log (
    id int(11) unsigned NOT NULL AUTO_INCREMENT,
    location_id int(11) NOT NULL,
    location_type varchar(20) NOT NULL DEFAULT 'town',
    hits int(11) unsigned NOT NULL DEFAULT 0,
    last_visit datetime DEFAULT NULL,
    created datetime DEFAULT CURRENT_TIMESTAMP,
    modified datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY unique_location (location_id, location_type),
    KEY idx_hits (hits),
    KEY idx_last_visit (last_visit)
)
```

**Data Flow**:
- One record per location (town/county/country)
- Hit count increments on each visit
- `last_visit` updates with most recent timestamp
- Automatically created when dashboard widgets load

### 2. Location Data Tables (for context)

**Towns**: `wp_mlocation_town`
- Links to traffic via `location_id = town.id`
- Contains town names, slugs, business info

**Counties**: `wp_mlocation_county` 
- For county-level aggregation

**Countries**: `wp_mlocation_country`
- For country-level aggregation

## Traffic Logging Implementation

### Trigger Points
- **Primary**: Shortcode processing in `town-images.php:get_current_town()`
- **Method**: `MultiLocations_Admin::track_location_hit($location_id, 'town')`
- **Frequency**: Once per page load (static variable prevents duplicates)

### Code Location
- **File**: `/includes/town-images.php` lines 214-218
- **Admin Methods**: `/lib/admin.php` lines 3443-3489
- **Dashboard Widgets**: `/lib/admin.php` lines 3113-3279

### Sample Data Generation
- **Method**: `add_sample_traffic_data()` in admin.php
- **Purpose**: Testing and demonstration
- **AJAX**: `ml_add_sample_traffic` action

## Central Management API Requirements

### Data Export Endpoints Needed

#### 1. Traffic Statistics Export
```
GET /wp-json/multi-locations/v1/traffic-stats
```

**Response Format**:
```json
{
    "total_hits": 1247,
    "active_locations": 15,
    "locations": [
        {
            "location_id": 4,
            "location_type": "town",
            "town_name": "Belfast",
            "hits": 89,
            "last_visit": "2025-07-13 07:33:49",
            "created": "2025-07-13 08:33:09",
            "modified": "2025-07-13 08:33:49"
        }
    ]
}
```

#### 2. Top Performers Export
```
GET /wp-json/multi-locations/v1/traffic-stats/top/{limit}
```

#### 3. Recent Activity Export
```
GET /wp-json/multi-locations/v1/traffic-stats/recent/{days}
```

### Data Push Schedule
- **Frequency**: Hourly or daily sync
- **Method**: Incremental updates (only modified records)
- **Conflict Resolution**: Central system timestamp wins

## Dashboard Integration

### WordPress Dashboard Widgets
- **Location Traffic Widget**: Shows top/bottom performers
- **Cache Overview**: Performance metrics
- **Auto-refresh**: Every 5 minutes via AJAX

### Central Management Dashboard
- **Site Comparison**: Cross-site traffic analysis  
- **Performance Alerts**: Low-traffic location notifications
- **Historical Trends**: Traffic over time visualization

## Implementation Notes

### Current Status ✅
- Traffic logging fully implemented and tested
- Database table created automatically
- Dashboard widgets functional
- Debug logging available

### API Integration Checklist
- [ ] Create REST API endpoints for traffic data export
- [ ] Implement authentication for Central Management access
- [ ] Add incremental sync capability
- [ ] Test data format compatibility with Central Management
- [ ] Add error handling for sync failures

### Performance Considerations
- **Database Indexing**: Optimized for dashboard queries
- **Aggregation**: Reduces storage compared to individual visit logs
- **Caching**: Dashboard data cached for 5 minutes
- **Cleanup**: Consider archiving old records after 1 year

## Troubleshooting

### Debug Logging
Enable debug logging to monitor traffic recording:
```php
// Check debug logs at: wp-content/ml-debug.log
// Look for: "ML TRAFFIC LOG: Successfully logged hit"
```

### Manual Testing
```sql
-- Check traffic data
SELECT l.*, t.town_name 
FROM wp_mlocation_traffic_log l 
LEFT JOIN wp_mlocation_town t ON l.location_id = t.id 
ORDER BY l.hits DESC;

-- Reset traffic data (testing)
TRUNCATE TABLE wp_mlocation_traffic_log;
```

### Common Issues
1. **No traffic recorded**: Check if shortcodes are processing on location pages
2. **Duplicate entries**: Unique constraint should prevent this
3. **Missing table**: Auto-created on dashboard widget load

## Security Notes
- All database queries use prepared statements
- AJAX actions require admin capabilities
- Central Management API requires authentication
- No sensitive user data stored in traffic logs