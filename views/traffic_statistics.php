<?php
/**
 * Traffic Statistics View
 * Comprehensive traffic statistics for all locations
 */

// Get admin instance
if (!isset($data['admin']) || !is_object($data['admin'])) {
    echo '<div class="notice notice-error"><p>Admin instance not available for traffic statistics.</p></div>';
    return;
}

$admin = $data['admin'];

// Handle CSV export
if (isset($_GET['action']) && $_GET['action'] === 'export_csv' && wp_verify_nonce($_GET['nonce'], 'ml_export_traffic_csv')) {
    $filters = array();
    if (!empty($_GET['date_range'])) $filters['date_range'] = sanitize_text_field($_GET['date_range']);
    if (!empty($_GET['search'])) $filters['search'] = sanitize_text_field($_GET['search']);
    if (!empty($_GET['page_select'])) $filters['page_select'] = sanitize_text_field($_GET['page_select']);
    if (!empty($_GET['location_type'])) $filters['location_type'] = sanitize_text_field($_GET['location_type']);
    
    $admin->export_traffic_statistics_csv($filters);
    return;
}

// Get current parameters
$current_page = isset($_GET['paged']) ? max(1, intval($_GET['paged'])) : 1;
$per_page = isset($_GET['per_page']) ? max(5, min(100, intval($_GET['per_page']))) : 25;
$orderby = isset($_GET['orderby']) ? sanitize_text_field($_GET['orderby']) : 'hits';
$order = isset($_GET['order']) && in_array(strtoupper($_GET['order']), array('ASC', 'DESC')) ? strtoupper($_GET['order']) : 'DESC';

// Get filters
$filters = array();
if (!empty($_GET['date_range'])) $filters['date_range'] = sanitize_text_field($_GET['date_range']);
if (!empty($_GET['search'])) $filters['search'] = sanitize_text_field($_GET['search']);
if (!empty($_GET['page_select'])) $filters['page_select'] = sanitize_text_field($_GET['page_select']);
if (!empty($_GET['location_type'])) $filters['location_type'] = sanitize_text_field($_GET['location_type']);

// Get statistics data
$stats_data = $admin->get_comprehensive_traffic_statistics($current_page, $per_page, $orderby, $order, $filters);

// Helper function to create sortable column headers
function get_sortable_link($column, $title, $current_orderby, $current_order) {
    $new_order = ($current_orderby === $column && $current_order === 'ASC') ? 'DESC' : 'ASC';
    $arrow = '';
    if ($current_orderby === $column) {
        $arrow = $current_order === 'ASC' ? ' ↑' : ' ↓';
    }
    
    $url = add_query_arg(array(
        'orderby' => $column,
        'order' => $new_order
    ));
    
    return '<a href="' . esc_url($url) . '">' . esc_html($title) . $arrow . '</a>';
}

// Helper function to preserve current filters in URLs
function preserve_filters_url($additional_args = array()) {
    $current_filters = array();
    if (!empty($_GET['date_range'])) $current_filters['date_range'] = $_GET['date_range'];
    if (!empty($_GET['search'])) $current_filters['search'] = $_GET['search'];
    if (!empty($_GET['per_page'])) $current_filters['per_page'] = $_GET['per_page'];
    if (!empty($_GET['location_type'])) $current_filters['location_type'] = $_GET['location_type'];
    if (!empty($_GET['page_select'])) $current_filters['page_select'] = $_GET['page_select'];
    
    return add_query_arg(array_merge($current_filters, $additional_args));
}
?>

<style type="text/css">
.ml-stats-container {
    background: #fff;
    padding: 20px;
    border: 1px solid #ccd0d4;
    border-radius: 4px;
    margin-top: 20px;
}

.ml-stats-summary {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 15px;
    margin-bottom: 25px;
    padding: 20px;
    background: #f8f9fa;
    border-radius: 5px;
}

.ml-summary-item {
    text-align: center;
    padding: 10px;
}

.ml-summary-value {
    font-size: 24px;
    font-weight: bold;
    color: #1976d2;
    display: block;
}

.ml-summary-label {
    font-size: 12px;
    color: #666;
    text-transform: uppercase;
    margin-top: 5px;
}

.ml-filters-form {
    background: #f9f9f9;
    padding: 15px;
    border-radius: 5px;
    margin-bottom: 20px;
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
    gap: 10px;
    align-items: end;
}

.ml-filter-group {
    display: flex;
    flex-direction: column;
}

.ml-filter-group label {
    font-size: 11px;
    font-weight: bold;
    margin-bottom: 3px;
    color: #555;
}

.ml-filter-group input, .ml-filter-group select {
    padding: 6px 8px;
    border: 1px solid #ddd;
    border-radius: 3px;
    font-size: 13px;
}

.ml-stats-table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 15px;
}

.ml-stats-table th,
.ml-stats-table td {
    padding: 12px 8px;
    text-align: left;
    border-bottom: 1px solid #eee;
}

.ml-stats-table th {
    background: #f1f1f1;
    font-weight: bold;
    font-size: 13px;
    color: #333;
}

.ml-stats-table th a {
    color: #333;
    text-decoration: none;
}

.ml-stats-table th a:hover {
    color: #0073aa;
}

.ml-stats-table td {
    font-size: 13px;
}

.ml-hits-cell {
    font-weight: bold;
    text-align: center;
}

.ml-hits-high { color: #2e7d32; }
.ml-hits-medium { color: #f57c00; }
.ml-hits-low { color: #d32f2f; }
.ml-hits-zero { color: #999; font-style: italic; }

.ml-pagination {
    margin: 20px 0;
    text-align: center;
}

.ml-pagination .button {
    margin: 0 2px;
}

.ml-export-section {
    background: #fff3cd;
    border: 1px solid #ffc107;
    border-radius: 5px;
    padding: 15px;
    margin-bottom: 20px;
}

.ml-no-data {
    text-align: center;
    padding: 40px;
    color: #666;
    font-style: italic;
}

.ml-page-dropdown {
    width: 100%;
    padding: 6px 8px;
    border: 1px solid #ddd;
    border-radius: 3px;
    font-size: 13px;
}
</style>

<div class="wrap ml-stats-container">

    <?php if (!empty($stats_data['summary'])): ?>
        <!-- Summary Statistics -->
        <div class="ml-stats-summary">
            <div class="ml-summary-item">
                <span class="ml-summary-value"><?php echo number_format($stats_data['summary']['total_locations']); ?></span>
                <div class="ml-summary-label">Total Locations</div>
            </div>
            <div class="ml-summary-item">
                <span class="ml-summary-value"><?php echo number_format($stats_data['summary']['total_towns']); ?></span>
                <div class="ml-summary-label">Towns</div>
            </div>
            <div class="ml-summary-item">
                <span class="ml-summary-value"><?php echo number_format($stats_data['summary']['total_pages']); ?></span>
                <div class="ml-summary-label">Pages</div>
            </div>
            <div class="ml-summary-item">
                <span class="ml-summary-value"><?php echo number_format($stats_data['summary']['locations_with_traffic']); ?></span>
                <div class="ml-summary-label">With Traffic</div>
            </div>
            <div class="ml-summary-item">
                <span class="ml-summary-value"><?php echo number_format($stats_data['summary']['total_hits']); ?></span>
                <div class="ml-summary-label">Total Hits</div>
            </div>
            <div class="ml-summary-item">
                <span class="ml-summary-value"><?php echo number_format($stats_data['summary']['avg_hits_per_location'], 1); ?></span>
                <div class="ml-summary-label">Avg per Location</div>
            </div>
        </div>
    <?php endif; ?>

    <!-- Traffic Management Section -->
    <div class="ml-management-section" style="margin-top: 20px; display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 20px;">
        <!-- Export Data Box -->
        <div style="background: #fff; border: 1px solid #ccd0d4; border-radius: 4px; padding: 20px; box-shadow: 0 1px 1px rgba(0,0,0,.04);">
            <h4 style="margin: 0 0 8px 0; color: #1976d2;">📊 Export Data</h4>
            <p style="margin-bottom: 15px; font-size: 13px; color: #666;">Export filtered data to CSV.</p>
            <?php
            $export_url = add_query_arg(array(
                'action' => 'export_csv',
                'nonce' => wp_create_nonce('ml_export_traffic_csv'),
                'date_range' => isset($_GET['date_range']) ? $_GET['date_range'] : '',
                'search' => isset($_GET['search']) ? $_GET['search'] : '',
                'page_select' => isset($_GET['page_select']) ? $_GET['page_select'] : '',
                'location_type' => isset($_GET['location_type']) ? $_GET['location_type'] : ''
            ));
            ?>
            <a href="<?php echo esc_url($export_url); ?>" class="button button-primary">
                📥 Export to CSV
            </a>
        </div>
        
        <!-- Reset Stats Box -->
        <div style="background: #fff; border: 1px solid #ccd0d4; border-radius: 4px; padding: 20px; box-shadow: 0 1px 1px rgba(0,0,0,.04);">
            <h4 style="margin: 0 0 8px 0; color: #d63638;">🗑️ Reset Statistics</h4>
            <p style="margin-bottom: 15px; font-size: 13px; color: #666;">Permanently delete all traffic data.</p>
            <button id="ml-reset-stats" class="button button-secondary" data-nonce="<?php echo wp_create_nonce('ml_reset_traffic_stats'); ?>">
                Reset All Stats
            </button>
        </div>
        
        <!-- IP Whitelist Box -->
        <div style="background: #fff; border: 1px solid #ccd0d4; border-radius: 4px; padding: 20px; box-shadow: 0 1px 1px rgba(0,0,0,.04);">
            <h4 style="margin: 0 0 8px 0; color: #ff9800;">🚫 IP Whitelist</h4>
            <p style="margin-bottom: 15px; font-size: 13px; color: #666;">
                Exclude IPs from tracking.<br>Your IP: <code><?php echo esc_html($_SERVER['REMOTE_ADDR'] ?? 'Unknown'); ?></code>
            </p>
            <div style="display: flex; gap: 8px; margin-bottom: 15px;">
                <input type="text" id="ml-whitelist-ip" placeholder="Enter IP address" style="flex: 1; padding: 6px 8px; border: 1px solid #ddd; border-radius: 3px; font-size: 13px;">
                <button id="ml-add-whitelist" class="button button-secondary" data-nonce="<?php echo wp_create_nonce('ml_manage_ip_whitelist'); ?>" style="white-space: nowrap;">
                    ➕ Add
                </button>
            </div>
            
            <!-- Current Whitelist -->
            <div id="ml-current-whitelist" style="font-size: 13px;">
                <?php
                $whitelist = get_option('ml_ip_whitelist', array());
                if (!empty($whitelist)): ?>
                    <div style="margin-bottom: 8px; font-weight: 600; color: #333;">Whitelisted IPs:</div>
                    <div style="max-height: 100px; overflow-y: auto; border: 1px solid #ddd; border-radius: 3px; padding: 8px; background: #f9f9f9;">
                        <?php foreach ($whitelist as $ip): ?>
                            <div style="display: flex; justify-content: space-between; align-items: center; padding: 4px 0; border-bottom: 1px solid #eee;">
                                <code style="font-size: 12px; background: #fff; padding: 2px 4px; border-radius: 2px;"><?php echo esc_html($ip); ?></code>
                                <button class="ml-remove-ip button-link" data-ip="<?php echo esc_attr($ip); ?>" data-nonce="<?php echo wp_create_nonce('ml_manage_ip_whitelist'); ?>" style="color: #d63638; font-size: 11px; text-decoration: none; font-weight: bold;">×</button>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <em style="color: #999;">No IPs whitelisted.</em>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Filters Form -->
    <form method="get" class="ml-filters-form">
        <input type="hidden" name="page" value="location-settings">
        <input type="hidden" name="tab" value="stats">
        
        <div class="ml-filter-group">
            <label for="location_type">Type</label>
            <select id="location_type" name="location_type">
                <option value="" <?php selected(empty($_GET['location_type'])); ?>>All</option>
                <option value="town" <?php selected(isset($_GET['location_type']) ? $_GET['location_type'] : '', 'town'); ?>>Towns</option>
                <option value="page" <?php selected(isset($_GET['location_type']) ? $_GET['location_type'] : '', 'page'); ?>>Pages</option>
            </select>
        </div>
        
        <div class="ml-filter-group">
            <label for="search">Data</label>
            <input type="text" id="search" name="search" value="<?php echo esc_attr(isset($_GET['search']) ? $_GET['search'] : ''); ?>" placeholder="Location name...">
            <select id="page_select" name="page_select" style="display: none;" class="ml-page-dropdown">
                <option value="">All Pages</option>
                <?php
                // Get all template_content posts for the dropdown
                $templates = get_posts(array(
                    'post_type' => 'template_content',
                    'post_status' => 'publish',
                    'posts_per_page' => -1,
                    'orderby' => 'title',
                    'order' => 'ASC'
                ));
                
                $selected_page = isset($_GET['page_select']) ? $_GET['page_select'] : '';
                if (!empty($templates)) {
                    foreach ($templates as $template) {
                        $selected = ($selected_page == $template->post_name) ? 'selected' : '';
                        echo '<option value="' . esc_attr($template->post_name) . '" ' . $selected . '>' . esc_html($template->post_title) . '</option>';
                    }
                    // Debug comment for HTML source
                    echo '<!-- Found ' . count($templates) . ' template_content posts -->';
                } else {
                    echo '<option value="">No pages found</option>';
                    echo '<!-- No template_content posts found -->';
                }
                ?>
            </select>
        </div>
        
        <div class="ml-filter-group">
            <label for="date_range">Date Range</label>
            <select id="date_range" name="date_range">
                <option value="" <?php selected(empty($_GET['date_range'])); ?>>All Time</option>
                <option value="today" <?php selected(isset($_GET['date_range']) ? $_GET['date_range'] : '', 'today'); ?>>Today</option>
                <option value="7days" <?php selected(isset($_GET['date_range']) ? $_GET['date_range'] : '', '7days'); ?>>Last 7 Days</option>
                <option value="30days" <?php selected(isset($_GET['date_range']) ? $_GET['date_range'] : '', '30days'); ?>>Last 30 Days</option>
                <option value="90days" <?php selected(isset($_GET['date_range']) ? $_GET['date_range'] : '', '90days'); ?>>Last 90 Days</option>
            </select>
        </div>
        
        <div class="ml-filter-group">
            <label for="per_page">Per Page</label>
            <select id="per_page" name="per_page">
                <option value="10" <?php selected($per_page, 10); ?>>10</option>
                <option value="25" <?php selected($per_page, 25); ?>>25</option>
                <option value="50" <?php selected($per_page, 50); ?>>50</option>
                <option value="100" <?php selected($per_page, 100); ?>>100</option>
            </select>
        </div>
        
        <div class="ml-filter-group">
            <button type="submit" class="button button-primary">Apply Filters</button>
        </div>
        
        <div class="ml-filter-group">
            <a href="<?php echo admin_url('admin.php?page=location-settings&tab=stats'); ?>" class="button">Clear Filters</a>
        </div>
        
        <div class="ml-filter-group">
            <button type="button" id="ml-refresh-stats" class="button button-secondary">🔄 Refresh Data</button>
        </div>
    </form>

    <?php if (!empty($stats_data['data'])): ?>
        <!-- Results Info -->
        <div style="margin-bottom: 15px;">
            <strong>Showing <?php echo count($stats_data['data']); ?> of <?php echo number_format($stats_data['total_items']); ?> locations</strong>
            (Page <?php echo $current_page; ?> of <?php echo $stats_data['total_pages']; ?>)
        </div>

        <!-- Data Table -->
        <table class="ml-stats-table">
            <thead>
                <tr>
                    <th><?php echo get_sortable_link('location_name', 'Location Name', $orderby, $order); ?></th>
                    <th><?php echo get_sortable_link('location_type', 'Type', $orderby, $order); ?></th>
                    <th><?php echo get_sortable_link('hits', 'Total Hits', $orderby, $order); ?></th>
                    <th><?php echo get_sortable_link('last_visit', 'Last Visit', $orderby, $order); ?></th>
                    <th><?php echo get_sortable_link('created', 'First Visit', $orderby, $order); ?></th>
                    <th>Performance</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($stats_data['data'] as $location): 
                    $hits = intval($location['hits']);
                    $hits_class = 'ml-hits-zero';
                    if ($hits > 10) $hits_class = 'ml-hits-high';
                    elseif ($hits > 3) $hits_class = 'ml-hits-medium';
                    elseif ($hits > 0) $hits_class = 'ml-hits-low';
                    
                    $performance = 'No Data';
                    if ($hits === 0) $performance = '⚠️ No Traffic';
                    elseif ($hits < 5) $performance = '📈 Low';
                    elseif ($hits < 15) $performance = '✅ Good';
                    else $performance = '🚀 Excellent';
                    
                    $location_type_display = $location['location_type'] === 'page' ? '📄 Page' : '🏘️ Town';
                    $display_name = isset($location['location_display_name']) ? $location['location_display_name'] : $location['location_name'];
                ?>
                <tr>
                    <td><strong><?php echo esc_html($display_name); ?></strong></td>
                    <td><?php echo $location_type_display; ?></td>
                    <td class="ml-hits-cell <?php echo $hits_class; ?>"><?php echo number_format($hits); ?></td>
                    <td>
                        <?php if ($location['last_visit']): ?>
                            <?php echo esc_html(date('M j, Y g:i A', strtotime($location['last_visit']))); ?>
                        <?php else: ?>
                            <em>Never</em>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if ($location['created']): ?>
                            <?php echo esc_html(date('M j, Y', strtotime($location['created']))); ?>
                        <?php else: ?>
                            <em>N/A</em>
                        <?php endif; ?>
                    </td>
                    <td><?php echo $performance; ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <!-- Pagination -->
        <?php if ($stats_data['total_pages'] > 1): ?>
        <div class="ml-pagination">
            <?php if ($current_page > 1): ?>
                <a href="<?php echo esc_url(preserve_filters_url(array('paged' => $current_page - 1))); ?>" class="button">‹ Previous</a>
            <?php endif; ?>
            
            <?php 
            $start_page = max(1, $current_page - 2);
            $end_page = min($stats_data['total_pages'], $current_page + 2);
            
            for ($i = $start_page; $i <= $end_page; $i++): ?>
                <?php if ($i == $current_page): ?>
                    <span class="button button-primary"><?php echo $i; ?></span>
                <?php else: ?>
                    <a href="<?php echo esc_url(preserve_filters_url(array('paged' => $i))); ?>" class="button"><?php echo $i; ?></a>
                <?php endif; ?>
            <?php endfor; ?>
            
            <?php if ($current_page < $stats_data['total_pages']): ?>
                <a href="<?php echo esc_url(preserve_filters_url(array('paged' => $current_page + 1))); ?>" class="button">Next ›</a>
            <?php endif; ?>
        </div>
        <?php endif; ?>

    <?php else: ?>
        <div class="ml-no-data">
            <h3>No Data Found</h3>
            <p>No locations match your current filters. Try adjusting your search criteria or <a href="<?php echo admin_url('admin.php?page=location-settings&tab=stats'); ?>">clear all filters</a>.</p>
        </div>
    <?php endif; ?>

</div>

<script type="text/javascript">
jQuery(document).ready(function($) {
    // Handle location type change to show appropriate search field
    function toggleSearchField() {
        var locationType = $('#location_type').val();
        var searchInput = $('#search');
        var pageSelect = $('#page_select');
        var label = $('label[for="search"]');
        
        if (locationType === 'page') {
            // Show page dropdown for pages
            searchInput.hide();
            pageSelect.show();
            label.text('Data');
        } else {
            // Show text input for towns or all
            searchInput.show();
            pageSelect.hide();
            label.text('Data');
        }
    }
    
    // Initialize on page load
    setTimeout(function() {
        toggleSearchField();
    }, 100);
    
    // Handle location type dropdown change
    $('#location_type').on('change', function() {
        toggleSearchField();
        // Clear the hidden field when switching types
        if ($(this).val() === 'page') {
            $('#search').val('');
        } else {
            $('#page_select').val('');
        }
    });
    
    // Handle refresh button click
    $('#ml-refresh-stats').on('click', function() {
        var button = $(this);
        var originalText = button.text();
        
        // Show loading state
        button.prop('disabled', true).text('🔄 Refreshing...');
        
        // Collect current filter values
        var data = {
            action: 'ml_refresh_traffic_stats',
            nonce: '<?php echo wp_create_nonce('ml_refresh_traffic_stats'); ?>',
            page: <?php echo $current_page; ?>,
            per_page: <?php echo $per_page; ?>,
            orderby: '<?php echo esc_js($orderby); ?>',
            order: '<?php echo esc_js($order); ?>',
            search: $('input[name="search"]').val(),
            page_select: $('select[name="page_select"]').val(),
            location_type: $('select[name="location_type"]').val(),
            date_range: $('select[name="date_range"]').val()
        };
        
        // Make AJAX request
        $.post(ajaxurl, data, function(response) {
            if (response.success) {
                // Update table body
                $('.ml-stats-table tbody').html(response.data.html);
                
                // Update summary statistics
                if (response.data.summary) {
                    var summary = response.data.summary;
                    $('.ml-stats-summary .ml-summary-item').each(function(index) {
                        var value = '';
                        switch(index) {
                            case 0: value = parseInt(summary.total_locations).toLocaleString(); break;
                            case 1: value = parseInt(summary.locations_with_traffic).toLocaleString(); break;
                            case 2: value = parseInt(summary.total_hits).toLocaleString(); break;
                            case 3: value = parseFloat(summary.avg_hits_per_location).toFixed(1); break;
                            case 4: value = parseInt(summary.max_hits).toLocaleString(); break;
                            case 5: value = parseInt(summary.min_hits).toLocaleString(); break;
                        }
                        $(this).find('.ml-summary-value').text(value);
                    });
                }
                
                // Update results info
                var resultsInfo = 'Showing ' + response.data.html.split('<tr>').length - 1 + ' of ' + 
                    parseInt(response.data.total_items).toLocaleString() + ' locations ' +
                    '(Page ' + response.data.current_page + ' of ' + response.data.total_pages + ')';
                $('.ml-stats-table').prev('div').html('<strong>' + resultsInfo + '</strong>');
                
                // Show success message
                showNotice('Traffic statistics refreshed successfully!', 'success');
            } else {
                showNotice('Failed to refresh data: ' + (response.data ? response.data.message : 'Unknown error'), 'error');
            }
        })
        .fail(function() {
            showNotice('Network error occurred while refreshing data.', 'error');
        })
        .always(function() {
            // Reset button state
            button.prop('disabled', false).text(originalText);
        });
    });
    
    // Helper function to show notices
    function showNotice(message, type) {
        var noticeClass = 'notice-' + type;
        var notice = $('<div class="notice ' + noticeClass + ' is-dismissible" style="margin: 10px 0;"><p>' + message + '</p></div>');
        
        // Insert notice at the top of the container
        $('.ml-stats-container h1').after(notice);
        
        // Auto-dismiss after 3 seconds
        setTimeout(function() {
            notice.fadeOut(500, function() {
                $(this).remove();
            });
        }, 3000);
        
        // Make notice dismissible
        notice.on('click', '.notice-dismiss', function() {
            notice.fadeOut(500, function() {
                $(this).remove();
            });
        });
    }
    
    // Reset Traffic Stats
    $('#ml-reset-stats').on('click', function() {
        if (!confirm('Are you sure you want to permanently delete ALL traffic statistics? This action cannot be undone.')) {
            return;
        }
        
        var button = $(this);
        var originalText = button.text();
        
        button.prop('disabled', true).text('Resetting...');
        
        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'ml_reset_traffic_stats',
                nonce: button.data('nonce')
            },
            success: function(response) {
                if (response.success) {
                    showNotice('All traffic statistics have been reset successfully!', 'success');
                    // Refresh the page after 2 seconds
                    setTimeout(function() {
                        location.reload();
                    }, 2000);
                } else {
                    showNotice('Failed to reset statistics: ' + (response.data ? response.data.message : 'Unknown error'), 'error');
                }
            },
            error: function() {
                showNotice('Network error occurred while resetting statistics.', 'error');
            },
            complete: function() {
                button.prop('disabled', false).text(originalText);
            }
        });
    });
    
    // Add IP to Whitelist
    $('#ml-add-whitelist').on('click', function() {
        var button = $(this);
        var ipInput = $('#ml-whitelist-ip');
        var ip = ipInput.val().trim();
        
        if (!ip) {
            alert('Please enter an IP address.');
            return;
        }
        
        // Basic IP validation
        var ipRegex = /^(?:(?:25[0-5]|2[0-4][0-9]|[01]?[0-9][0-9]?)\.){3}(?:25[0-5]|2[0-4][0-9]|[01]?[0-9][0-9]?)$/;
        if (!ipRegex.test(ip)) {
            alert('Please enter a valid IP address (e.g., 192.168.1.100).');
            return;
        }
        
        button.prop('disabled', true);
        
        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'ml_add_ip_whitelist',
                nonce: button.data('nonce'),
                ip: ip
            },
            success: function(response) {
                if (response.success) {
                    showNotice('IP address added to whitelist successfully!', 'success');
                    ipInput.val('');
                    // Update the whitelist display
                    $('#ml-current-whitelist').html(response.data.html);
                } else {
                    showNotice('Failed to add IP: ' + (response.data ? response.data.message : 'Unknown error'), 'error');
                }
            },
            error: function() {
                showNotice('Network error occurred while adding IP.', 'error');
            },
            complete: function() {
                button.prop('disabled', false);
            }
        });
    });
    
    // Remove IP from Whitelist
    $(document).on('click', '.ml-remove-ip', function() {
        var button = $(this);
        var ip = button.data('ip');
        
        if (!confirm('Remove IP ' + ip + ' from whitelist?')) {
            return;
        }
        
        button.prop('disabled', true);
        
        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'ml_remove_ip_whitelist',
                nonce: button.data('nonce'),
                ip: ip
            },
            success: function(response) {
                if (response.success) {
                    showNotice('IP address removed from whitelist successfully!', 'success');
                    // Update the whitelist display
                    $('#ml-current-whitelist').html(response.data.html);
                } else {
                    showNotice('Failed to remove IP: ' + (response.data ? response.data.message : 'Unknown error'), 'error');
                }
            },
            error: function() {
                showNotice('Network error occurred while removing IP.', 'error');
            },
            complete: function() {
                button.prop('disabled', false);
            }
        });
    });
});
</script>