<?php
/**
 * Error Logs Admin View
 * 
 * @package MultiLocations
 * @since 3.2.76
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}
?>

<div class="wrap">
    <h1><?php _e('Multi Locations - Error Logs', 'cqp'); ?></h1>
    
    <div class="ml-error-logs-container">
        
        <!-- Logging Controls -->
        <div class="ml-logging-controls card">
            <h2><?php _e('Logging Controls', 'cqp'); ?></h2>
            
            <div class="ml-logging-status">
                <p><strong><?php _e('Status:', 'cqp'); ?></strong> 
                    <span id="ml-logging-status-text" class="<?php echo $logging_enabled ? 'enabled' : 'disabled'; ?>">
                        <?php echo $logging_enabled ? __('Enabled', 'cqp') : __('Disabled', 'cqp'); ?>
                    </span>
                </p>
                
                <button id="ml-toggle-logging" class="button button-primary" 
                        data-enabled="<?php echo $logging_enabled ? '1' : '0'; ?>" 
                        data-nonce="<?php echo esc_attr($admin_nonce); ?>">
                    <?php echo $logging_enabled ? __('Disable Logging', 'cqp') : __('Enable Logging', 'cqp'); ?>
                </button>
                
                
                <p class="description">
                    <?php _e('When enabled, the plugin will log debug information, errors, and warnings. When disabled, all logs are cleared automatically.', 'cqp'); ?>
                    <br><strong><?php _e('Note:', 'cqp'); ?></strong> <?php _e('Logging is disabled by default to prevent excessive log files. Only enable for troubleshooting.', 'cqp'); ?>
                </p>
            </div>
        </div>
        
        <!-- Log Statistics -->
        <div class="ml-log-stats card">
            <h2><?php _e('Log Statistics', 'cqp'); ?></h2>
            
            <div id="ml-log-stats-content">
                <?php if ($log_stats['exists']): ?>
                    <p><strong><?php _e('File Size:', 'cqp'); ?></strong> <?php echo esc_html($log_stats['size_formatted']); ?></p>
                    <p><strong><?php _e('Total Lines:', 'cqp'); ?></strong> <?php echo esc_html($log_stats['lines']); ?></p>
                    <p><strong><?php _e('Last Modified:', 'cqp'); ?></strong> <?php echo date('Y-m-d H:i:s', $log_stats['last_modified']); ?></p>
                <?php else: ?>
                    <p><?php _e('No log file exists.', 'cqp'); ?></p>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Log Management -->
        <div class="ml-log-management card">
            <h2><?php _e('Log Management', 'cqp'); ?></h2>
            
            <div class="ml-log-actions">
                <button id="ml-refresh-logs" class="button button-secondary" 
                        data-nonce="<?php echo esc_attr($admin_nonce); ?>">
                    <?php _e('Refresh Logs', 'cqp'); ?>
                </button>
                
                <button id="ml-clear-logs" class="button button-secondary" 
                        data-nonce="<?php echo esc_attr($admin_nonce); ?>"
                        <?php echo !$log_stats['exists'] ? 'disabled' : ''; ?>>
                    <?php _e('Clear Logs', 'cqp'); ?>
                </button>
                
                <button id="ml-download-logs" class="button button-secondary" 
                        data-nonce="<?php echo esc_attr($admin_nonce); ?>"
                        <?php echo !$log_stats['exists'] ? 'disabled' : ''; ?>>
                    <?php _e('Download Logs', 'cqp'); ?>
                </button>
            </div>
        </div>
        
        <!-- Log Filters -->
        <div class="ml-log-filters card">
            <h2><?php _e('Log Filters', 'cqp'); ?></h2>
            
            <div class="ml-filter-controls">
                <input type="text" id="ml-log-filter" placeholder="<?php _e('Filter logs...', 'cqp'); ?>" class="regular-text">
                
                <select id="ml-log-limit">
                    <option value="50"><?php _e('Show 50 lines', 'cqp'); ?></option>
                    <option value="100" selected><?php _e('Show 100 lines', 'cqp'); ?></option>
                    <option value="250"><?php _e('Show 250 lines', 'cqp'); ?></option>
                    <option value="500"><?php _e('Show 500 lines', 'cqp'); ?></option>
                    <option value="0"><?php _e('Show all lines', 'cqp'); ?></option>
                </select>
                
                <button id="ml-apply-filter" class="button button-secondary">
                    <?php _e('Apply Filter', 'cqp'); ?>
                </button>
            </div>
        </div>
        
        <!-- Log Display -->
        <div class="ml-log-display card">
            <h2><?php _e('Log Contents', 'cqp'); ?></h2>
            
            <div id="ml-log-contents">
                <div class="ml-log-loading">
                    <p><?php _e('Loading logs...', 'cqp'); ?></p>
                </div>
            </div>
        </div>
        
    </div>
</div>

<style>
.ml-error-logs-container {
    max-width: 1200px;
}

.ml-error-logs-container .card {
    background: #fff;
    border: 1px solid #ccd0d4;
    border-radius: 4px;
    margin-bottom: 20px;
    padding: 20px;
    box-shadow: 0 1px 1px rgba(0,0,0,.04);
}

.ml-error-logs-container .card h2 {
    margin-top: 0;
    border-bottom: 1px solid #eee;
    padding-bottom: 10px;
}

.ml-logging-status .enabled {
    color: #46b450;
    font-weight: bold;
}

.ml-logging-status .disabled {
    color: #dc3232;
    font-weight: bold;
}

.ml-log-actions {
    margin-top: 10px;
}

.ml-log-actions button {
    margin-right: 10px;
}

.ml-filter-controls {
    display: flex;
    gap: 10px;
    align-items: center;
    flex-wrap: wrap;
}

.ml-filter-controls input,
.ml-filter-controls select {
    margin-bottom: 0;
}

#ml-log-contents {
    max-height: 600px;
    overflow-y: auto;
    border: 1px solid #ddd;
    border-radius: 4px;
    background: #f9f9f9;
    padding: 15px;
    font-family: monospace;
    font-size: 12px;
    line-height: 1.4;
}

.ml-log-entry {
    margin-bottom: 5px;
    padding: 5px;
    border-radius: 3px;
    word-wrap: break-word;
}

.ml-log-entry.error {
    background: #ffebee;
    border-left: 4px solid #f44336;
}

.ml-log-entry.warning {
    background: #fff3e0;
    border-left: 4px solid #ff9800;
}

.ml-log-entry.info {
    background: #e3f2fd;
    border-left: 4px solid #2196f3;
}

.ml-log-entry.debug {
    background: #f3e5f5;
    border-left: 4px solid #9c27b0;
}

.ml-log-loading {
    text-align: center;
    padding: 20px;
    color: #666;
}

.ml-log-empty {
    text-align: center;
    padding: 20px;
    color: #666;
    font-style: italic;
}

.ml-log-timestamp {
    color: #666;
    font-weight: bold;
}

.ml-log-level {
    font-weight: bold;
    padding: 2px 6px;
    border-radius: 3px;
    font-size: 10px;
}

.ml-log-level.error {
    background: #f44336;
    color: white;
}

.ml-log-level.warning {
    background: #ff9800;
    color: white;
}

.ml-log-level.info {
    background: #2196f3;
    color: white;
}

.ml-log-level.debug {
    background: #9c27b0;
    color: white;
}

.ml-log-message {
    margin-left: 10px;
}

@media (max-width: 768px) {
    .ml-filter-controls {
        flex-direction: column;
        align-items: stretch;
    }
    
    .ml-filter-controls input,
    .ml-filter-controls select,
    .ml-filter-controls button {
        width: 100%;
        margin-bottom: 10px;
    }
}
</style>

<script>
jQuery(document).ready(function($) {
    
    // Load logs on page load
    loadLogs();
    
    // Toggle logging
    $('#ml-toggle-logging').on('click', function() {
        const button = $(this);
        const enabled = button.attr('data-enabled') === '1';
        const nonce = button.attr('data-nonce');
        
        
        button.prop('disabled', true);
        
        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'ml_toggle_logging',
                enabled: !enabled,
                nonce: nonce
            },
            success: function(response) {
                console.log('Toggle Logging AJAX Response:', response);
                if (response.success) {
                    location.reload();
                } else {
                    alert('Error: ' + (response.data ? response.data.message : 'Unknown error'));
                }
            },
            error: function(xhr, status, error) {
                console.log('Toggle Logging AJAX Error:', xhr, status, error);
                alert('Error communicating with server: ' + error);
            },
            complete: function() {
                button.prop('disabled', false);
            }
        });
    });
    
    // Clear logs
    $('#ml-clear-logs').on('click', function() {
        if (!confirm('Are you sure you want to clear all logs?')) {
            return;
        }
        
        const button = $(this);
        const nonce = button.data('nonce');
        
        button.prop('disabled', true);
        
        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'ml_clear_logs',
                nonce: nonce
            },
            success: function(response) {
                if (response.success) {
                    location.reload();
                } else {
                    alert('Error: ' + response.data.message);
                }
            },
            error: function() {
                alert('Error communicating with server');
            },
            complete: function() {
                button.prop('disabled', false);
            }
        });
    });
    
    // Download logs
    $('#ml-download-logs').on('click', function() {
        const nonce = $(this).data('nonce');
        const ajaxUrl = typeof ajaxurl !== 'undefined' ? ajaxurl : '<?php echo admin_url('admin-ajax.php'); ?>';
        const url = ajaxUrl + '?action=ml_download_logs&nonce=' + nonce;
        window.location.href = url;
    });
    
    // Refresh logs
    $('#ml-refresh-logs').on('click', function() {
        loadLogs();
    });
    
    // Apply filter
    $('#ml-apply-filter').on('click', function() {
        loadLogs();
    });
    
    // Filter on Enter key
    $('#ml-log-filter').on('keypress', function(e) {
        if (e.which === 13) {
            loadLogs();
        }
    });
    
    // Load logs function
    function loadLogs() {
        const filter = $('#ml-log-filter').val();
        const limit = $('#ml-log-limit').val();
        const nonce = $('#ml-toggle-logging').data('nonce');
        
        $('#ml-log-contents').html('<div class="ml-log-loading"><p>Loading logs...</p></div>');
        
        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'ml_get_logs',
                filter: filter,
                limit: limit,
                nonce: nonce
            },
            success: function(response) {
                if (response.success) {
                    displayLogs(response.data.logs);
                    updateStats(response.data.stats);
                } else {
                    $('#ml-log-contents').html('<div class="ml-log-empty"><p>Error loading logs</p></div>');
                }
            },
            error: function() {
                $('#ml-log-contents').html('<div class="ml-log-empty"><p>Error communicating with server</p></div>');
            }
        });
    }
    
    // Display logs function
    function displayLogs(logs) {
        if (!logs || logs.length === 0) {
            $('#ml-log-contents').html('<div class="ml-log-empty"><p>No logs found</p></div>');
            return;
        }
        
        let html = '';
        logs.forEach(function(log) {
            const parsed = parseLogEntry(log);
            html += '<div class="ml-log-entry ' + parsed.level.toLowerCase() + '">';
            html += '<span class="ml-log-timestamp">' + parsed.timestamp + '</span> ';
            html += '<span class="ml-log-level ' + parsed.level.toLowerCase() + '">' + parsed.level + '</span>';
            html += '<span class="ml-log-message">' + escapeHtml(parsed.message) + '</span>';
            html += '</div>';
        });
        
        $('#ml-log-contents').html(html);
    }
    
    // Parse log entry
    function parseLogEntry(logLine) {
        const match = logLine.match(/^\[([^\]]+)\]\s+\[([^\]]+)\]\s+(.+)$/);
        if (match) {
            return {
                timestamp: match[1],
                level: match[2],
                message: match[3]
            };
        }
        
        return {
            timestamp: '',
            level: 'INFO',
            message: logLine
        };
    }
    
    // Update stats
    function updateStats(stats) {
        let html = '';
        if (stats.exists) {
            html += '<p><strong>File Size:</strong> ' + stats.size_formatted + '</p>';
            html += '<p><strong>Total Lines:</strong> ' + stats.lines + '</p>';
            html += '<p><strong>Last Modified:</strong> ' + new Date(stats.last_modified * 1000).toLocaleString() + '</p>';
        } else {
            html += '<p>No log file exists.</p>';
        }
        
        $('#ml-log-stats-content').html(html);
    }
    
    // Escape HTML
    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }
});
</script>