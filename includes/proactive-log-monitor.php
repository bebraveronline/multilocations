<?php
/**
 * DISABLED: Proactive Log Monitor functionality has been moved to the 
 * standalone "Collective Security Intelligence" plugin.
 * 
 * This file has been disabled to avoid conflicts.
 * 
 * To use security monitoring features, please install and activate
 * the "Collective Security Intelligence" plugin.
 */

// This file is disabled - functionality moved to CSI plugin
if (!defined('ABSPATH')) {
    exit;
}

// Log the transition message
if (function_exists('ml_log')) {
    ml_log("Log monitoring functionality has been moved to Collective Security Intelligence plugin");
}