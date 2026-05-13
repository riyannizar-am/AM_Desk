<?php
// /auto_create_fixed_events.php
// This script should be run via cron job on the 1st of every month.

// If running from web, restrict to admin or localhost
if (php_sapi_name() !== 'cli' && (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin')) {
    // Basic IP check for extra security if not CLI
    if ($_SERVER['REMOTE_ADDR'] !== '127.0.0.1') {
        die("Unauthorized access.");
    }
}

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/functions.php';

try {
    $count = run_fixed_event_automation();
    if (php_sapi_name() === 'cli') {
        echo "Automation complete. Created $count events.\n";
    }
} catch (Exception $e) {
    error_log("Fixed Event Automation Error: " . $e->getMessage());
    if (php_sapi_name() === 'cli') {
        echo "Error: " . $e->getMessage() . "\n";
    }
}
