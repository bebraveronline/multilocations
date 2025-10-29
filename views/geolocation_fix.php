<div class="wrap">
    <h2>🚨 Geocoding Performance Fix</h2>
    
    <?php
    // Check for current geocoding cron issues
    $possible_hooks = array(
        'add_towns_location',
        'update_lat_lng', 
        'multilocation_geocode',
        'location_geocoding'
    );
    
    $current_scheduled = array();
    $has_issues = false;
    
    foreach ($possible_hooks as $hook) {
        $scheduled = wp_next_scheduled($hook);
        if ($scheduled) {
            $current_scheduled[$hook] = $scheduled;
            $has_issues = true;
        }
    }
    
    // Check cron array for entries
    $cron_array = get_option('cron', array());
    $cron_entries_found = 0;
    foreach ($cron_array as $timestamp => $cron) {
        foreach ($possible_hooks as $hook) {
            if (isset($cron[$hook])) {
                $cron_entries_found++;
            }
        }
    }
    
    if ($cron_entries_found > 0) {
        $has_issues = true;
    }
    ?>
    
    <div class="postbox">
        <div class="inside">
            <?php if ($has_issues): ?>
                <div class="notice notice-warning">
                    <p><strong>⚠️ Geocoding Performance Issues Detected!</strong></p>
                    <p>Your site has problematic geocoding cron jobs that are causing performance issues by making failed API requests to data.campaigns.io every 20 minutes.</p>
                </div>
                
                <h4>Issues Found:</h4>
                <table class="form-table">
                    <?php if (!empty($current_scheduled)): ?>
                        <tr>
                            <th>Scheduled Events</th>
                            <td>
                                <?php foreach ($current_scheduled as $hook => $timestamp): ?>
                                    <div style="color: red;">⚠️ <code><?php echo esc_html($hook); ?></code> - Next run: <?php echo date('Y-m-d H:i:s', $timestamp); ?></div>
                                <?php endforeach; ?>
                            </td>
                        </tr>
                    <?php endif; ?>
                    
                    <?php if ($cron_entries_found > 0): ?>
                        <tr>
                            <th>Cron Database Entries</th>
                            <td style="color: red;">⚠️ <?php echo $cron_entries_found; ?> problematic cron entries found in database</td>
                        </tr>
                    <?php endif; ?>
                    
                    <tr>
                        <th>Impact</th>
                        <td>
                            <ul>
                                <li>Failed HTTP requests every 20 minutes</li>
                                <li>Server resource waste and potential timeouts</li>
                                <li>Redis memory bloat on large sites</li>
                                <li>Error log pollution</li>
                            </ul>
                        </td>
                    </tr>
                </table>
                
                <form method="post" style="margin-top: 20px;">
                    <?php wp_nonce_field('ml_geocoding_fix', 'geocoding_fix_nonce'); ?>
                    <input type="hidden" name="fix_geocoding_crons" value="1">
                    <button type="submit" class="button button-primary" onclick="return confirm('This will remove all problematic geocoding cron jobs. Continue?');">
                        🚀 Fix Geocoding Performance Issues
                    </button>
                </form>
                
            <?php else: ?>
                <div class="notice notice-success inline">
                    <p><strong>✅ No Geocoding Issues Found</strong></p>
                    <p>Your site is clean of problematic geocoding cron jobs. No action needed.</p>
                </div>
                
                <table class="form-table">
                    <tr>
                        <th>Hooks Checked</th>
                        <td><?php echo implode(', ', array_map('esc_html', $possible_hooks)); ?></td>
                    </tr>
                    <tr>
                        <th>Scheduled Events</th>
                        <td style="color: green;">✅ None found</td>
                    </tr>
                    <tr>
                        <th>Cron Database Entries</th>
                        <td style="color: green;">✅ Clean</td>
                    </tr>
                    <tr>
                        <th>Last Check</th>
                        <td><?php echo current_time('mysql'); ?></td>
                    </tr>
                </table>
                
                <p><em>If you suspect issues persist, you can re-run the check by refreshing this page.</em></p>
            <?php endif; ?>
        </div>
    </div>
    
    <?php if (function_exists('wp_get_schedules')): ?>
        <div class="postbox" style="margin-top: 20px;">
            <h3 class="hndle"><span>📊 Current Cron Schedule Status</span></h3>
            <div class="inside">
                <table class="widefat striped">
                    <thead>
                        <tr>
                            <th>Hook Name</th>
                            <th>Next Run</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $all_crons = get_option('cron', array());
                        $shown_hooks = array();
                        
                        foreach ($all_crons as $timestamp => $cron_jobs) {
                            foreach ($cron_jobs as $hook => $details) {
                                if (in_array($hook, $possible_hooks) && !in_array($hook, $shown_hooks)) {
                                    $shown_hooks[] = $hook;
                                    ?>
                                    <tr style="background-color: #ffebee;">
                                        <td><code><?php echo esc_html($hook); ?></code></td>
                                        <td><?php echo date('Y-m-d H:i:s', $timestamp); ?></td>
                                        <td style="color: red;">⚠️ PROBLEMATIC</td>
                                    </tr>
                                    <?php
                                }
                            }
                        }
                        
                        foreach ($possible_hooks as $hook) {
                            if (!in_array($hook, $shown_hooks)) {
                                ?>
                                <tr>
                                    <td><code><?php echo esc_html($hook); ?></code></td>
                                    <td>-</td>
                                    <td style="color: green;">✅ Clean</td>
                                </tr>
                                <?php
                            }
                        }
                        ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>
    
    <div class="postbox" style="margin-top: 20px;">
        <h3 class="hndle"><span>ℹ️ About This Fix</span></h3>
        <div class="inside">
            <p>This tool checks for and removes problematic geocoding cron jobs that were making failed API requests to <code>data.campaigns.io</code>.</p>
            
            <h4>What it does:</h4>
            <ul>
                <li>✅ Scans for problematic cron hooks: <code>add_towns_location</code>, <code>update_lat_lng</code>, <code>multilocation_geocode</code>, <code>location_geocoding</code></li>
                <li>✅ Removes scheduled events using <code>wp_unschedule_event()</code> and <code>wp_clear_scheduled_hook()</code></li>
                <li>✅ Cleans cron database entries manually from wp_options</li>
                <li>✅ Flushes object cache to ensure changes take effect immediately</li>
                <li>✅ Safe to run multiple times - only acts when problems are found</li>
            </ul>
            
            <h4>Why this is needed:</h4>
            <ul>
                <li>The old geocoding system was making HTTP requests to a dead API every 20 minutes</li>
                <li>On large sites (10,000+ locations), this created 720,000+ failed requests per day</li>
                <li>This caused Redis memory bloat (506MB+ observed) and server resource exhaustion</li>
                <li>The fix is permanent once applied - the cron jobs won't recreate themselves</li>
            </ul>
        </div>
    </div>
</div>