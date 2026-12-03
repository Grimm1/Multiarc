<?php
/**
 * Plugin Name:       MultiArc – Classic Server Monitor & Admin
 * Description:       Live server monitors + RCON for MOHAA, CoD1–WaW with per-server CSS
 * Version:           1.0.0
 * Author:            Grimm
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/old-licenses/gpl-2.0.html
 * Requires PHP:      8.0
 * Text Domain:       multiarc
 */

if (!defined('ABSPATH')) {
    wp_die();
}

/**
 * Define plugin constants.
 *
 * @since 1.0.0
 */
define('MULTIARC_VERSION', '1.0.0');
define('MULTIARC_PLUGIN_FILE', __FILE__);
define('MULTIARC_PATH', plugin_dir_path(__FILE__));
define('MULTIARC_URL',  plugin_dir_url(__FILE__));

require_once MULTIARC_PATH . 'includes/functions.php';
require_once MULTIARC_PATH . 'ts6/ts6-query.php';

/**
 * Register PSR-4 autoloader for MultiArc namespace.
 *
 * Loads classes from the includes/ directory following PSR-4 standards.
 *
 * @since 1.0.0
 */
spl_autoload_register(function ($class) {
    static $loaded = [];
    $prefix = 'MultiArc\\';
    $base_dir = MULTIARC_PATH . 'includes/';
    $len = strlen($prefix);
    if (strncmp($prefix, $class, $len) !== 0) {
        return;
    }
    $relative_class = substr($class, $len);
    $file = $base_dir . str_replace('\\', '/', $relative_class) . '.php';
    if (!isset($loaded[$file]) && file_exists($file)) {
        $loaded[$file] = true;
        require $file;
    }
});

/**
 * Register plugin lifecycle hooks.
 *
 * @since 1.0.0
 */
register_activation_hook(__FILE__, ['MultiArc\DB', 'activate']);
register_deactivation_hook(__FILE__, ['MultiArc\DB', 'deactivate']);
// NO uninstall hook here — we use uninstall.php instead

/**
 * Add uninstall feedback options on the Plugins page.
 */
add_filter('plugin_action_links_' . plugin_basename(__FILE__), ['\MultiArc\DB', 'add_uninstall_action_links']);
add_action('admin_init', ['\MultiArc\DB', 'capture_uninstall_feedback']);

/**
 * Bootstrap plugin after WordPress has fully loaded.
 *
 * Initializes all plugin modules including admin, monitor, and CSS editor.
 *
 * @since 1.0.0
 * @hook plugins_loaded
 */
add_action('plugins_loaded', function () {
    load_plugin_textdomain('multiarc', false, dirname(plugin_basename(__FILE__)) . '/languages');

    \MultiArc\Admin::init();
    \MultiArc\Monitor::init();
    \MultiArc\CssEditor::init();
    \MultiArc\FrontendRcon::init();
});