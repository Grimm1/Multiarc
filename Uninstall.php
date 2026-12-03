<?php
/**
 * MultiArc Uninstall
 *
 * Runs only when the plugin is deleted via WordPress admin.
 * Respects user's choice about whether to remove database tables and data.
 *
 * @package MultiArc
 */

if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

// Load the DB class (autoloader not available during uninstall)
require_once dirname(__FILE__) . '/includes/DB.php';

$choice = get_transient('multiarc_uninstall_remove_data');

if ($choice === 'yes') {
    \MultiArc\DB::uninstall_full();
} else {
    // Default: keep all user data (servers, maps, presets)
    \MultiArc\DB::uninstall_minimal();
}

// Clean up the transient regardless
delete_transient('multiarc_uninstall_remove_data');