<?php
/**
 * Database initialization and management.
 *
 * @package MultiArc
 * @since 1.0.0
 */

namespace MultiArc;

/**
 * DB class for handling database setup and lifecycle events.
 */
class DB
{
    /**
     * Option key for storing database version.
     */
    const VERSION_OPTION = 'multiarc_db_version';

    /**
     * Current database schema version.
     */
    const CURRENT_VERSION = '3.1';   // bumped for TS6 apikey column

    public static function activate()
    {
        global $wpdb;
        $charset_collate = $wpdb->get_charset_collate();

        $servers_table = "
        CREATE TABLE {$wpdb->prefix}multiarc_servers (
            id                  bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            title               varchar(100)        NOT NULL DEFAULT '' COLLATE utf8mb4_unicode_ci,
            game                varchar(30)         NOT NULL COLLATE utf8mb4_unicode_ci,
            ip                  varchar(45)         NOT NULL COLLATE utf8mb4_unicode_ci,
            port                int(5) UNSIGNED     NOT NULL,
            qport               int(5) UNSIGNED     NULL DEFAULT NULL,
            rcon_password       varchar(100)        NOT NULL DEFAULT '' COLLATE utf8mb4_unicode_ci,
            webrcon_port        int(5) UNSIGNED     NULL DEFAULT NULL,
            webrcon_username    varchar(50)         NOT NULL DEFAULT 'Admin' COLLATE utf8mb4_unicode_ci,
            apikey              varchar(255)        NOT NULL DEFAULT '' COLLATE utf8mb4_unicode_ci,
            monitor_preset      varchar(50)         NOT NULL DEFAULT 'default' COLLATE utf8mb4_unicode_ci,
            is_public           tinyint(1)          NOT NULL DEFAULT 1,
            sort_order          int(5)              NOT NULL DEFAULT 0,
            date_added          datetime            NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY  (id),
            KEY game (game),
            KEY is_public (is_public),
            KEY monitor_preset (monitor_preset)
        ) $charset_collate;";

        $maps_table = "
        CREATE TABLE {$wpdb->prefix}multiarc_custom_maps (
            id                bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            server_id         bigint(20) UNSIGNED NOT NULL,
            game_slug         varchar(50)         NOT NULL COLLATE utf8mb4_unicode_ci,
            map_filename      varchar(100)        NOT NULL COLLATE utf8mb4_unicode_ci,
            human_name        varchar(100)        NOT NULL COLLATE utf8mb4_unicode_ci,
            allowed_gametypes text                NULL COLLATE utf8mb4_unicode_ci,
            date_added        datetime            NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY  (id),
            UNIQUE KEY server_map (server_id, map_filename),
            KEY server_id (server_id),
            KEY game_slug (game_slug)
        ) $charset_collate;";

        $presets_table = "
        CREATE TABLE {$wpdb->prefix}multiarc_monitor_presets (
            id          bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            slug        varchar(50)         NOT NULL COLLATE utf8mb4_unicode_ci,
            name        varchar(100)        NOT NULL COLLATE utf8mb4_unicode_ci,
            css         longtext            NOT NULL COLLATE utf8mb4_unicode_ci,
            is_default  tinyint(1)          NOT NULL DEFAULT 0,
            date_added  datetime            NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY  (id),
            UNIQUE KEY slug (slug)
        ) $charset_collate;";

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        dbDelta($servers_table);
        dbDelta($maps_table);
        dbDelta($presets_table);

        $upload_dir = MULTIARC_PATH . 'images/maps/';
        if (!file_exists($upload_dir)) {
            wp_mkdir_p($upload_dir);
        }
        foreach (glob(MULTIARC_PATH . 'configs/*.php') as $file) {
            $slug = pathinfo($file, PATHINFO_FILENAME);
            wp_mkdir_p($upload_dir . $slug);
        }

        $exists = $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}multiarc_monitor_presets");
        if (!$exists) {
            $sql = "
            INSERT INTO {$wpdb->prefix}multiarc_monitor_presets (slug, name, css, is_default)
            VALUES
                ('default', 'Default', '/* MultiArc Default Monitor Style */
.multiarc-preset-default { width: 280px; margin: 0 auto; }
.multiarc-preset-default .multiarc-server { background: #111; color: #eee; padding: 20px; border: 2px solid #444; border-radius: 12px; font-size: 16px; }
.multiarc-preset-default .multiarc-header h3 { color: #0f0; font-size: 24px; }
.multiarc-preset-default .multiarc-status.online { background: #0f0; color: #000; }
.multiarc-preset-default .multiarc-status.offline { background: #c00; color: #fff; }
.multiarc-preset-default .multiarc-server-info p { font-size: 18px; }
.multiarc-preset-default .multiarc-server-info p strong:first-child + br + strong { font-size: 16px; }
.multiarc-preset-default .multiarc-players-table th { color: #0dd; }
.multiarc-preset-default .multiarc-players-table tbody tr:hover { background: rgba(255,255,255,0.08); }
.multiarc-preset-default .multiarc-map-wrapper { background: #222; padding: 15px 0 !important; margin: 0 -20px !important; border-top: 2px solid #444; border-bottom: 2px solid #444; width: calc(100% + 40px) !important; box-sizing: border-box; }
.multiarc-preset-default .multiarc-game-name { color: #0dd; font-size: 15px; font-weight: 600; text-shadow: 0 1px 2px rgba(0,0,0,0.6); }
.multiarc-preset-default .multiarc-players h4 { color: #0dd; font-size: 16px; }
.multiarc-preset-default .multiarc-players-table { border: 1px solid #444; }
.multiarc-preset-default .multiarc-players-table th, .multiarc-preset-default .multiarc-players-table td { border: 1px dashed #333; }
.multiarc-preset-default .multiarc-players-table th:first-child, .multiarc-preset-default .multiarc-players-table td:first-child { border-left: none; }
.multiarc-preset-default .multiarc-players-table thead th { border-top: none; }
.multiarc-preset-default .multiarc-players-table tbody tr:last-child td { border-bottom: none; }', 1),
                ('Militarygreen', 'Military Green', '/* MultiArc Military Green Monitor Style */ .multiarc-preset-militarygreen { width: 244px; margin: 0 auto; } .multiarc-preset-militarygreen .multiarc-server { background: #1b2418; color: #e2e5d5; padding: 20px; border: 2px solid #3a4a32; border-radius: 12px; font-size: 16px; } .multiarc-preset-militarygreen .multiarc-header h3 { color: #a4c27a; font-size: 18px; } .multiarc-preset-militarygreen .multiarc-status.online { background: #0f0; color: #000; } .multiarc-preset-militarygreen .multiarc-status.offline { background: #c00; color: #fff; } .multiarc-preset-militarygreen .multiarc-server-info p { font-size: 13px; } .multiarc-preset-militarygreen .multiarc-server-info p strong:first-child + br + strong { font-size: 16px; } .multiarc-preset-militarygreen .multiarc-players-table th { color: #b7d48a; } .multiarc-preset-militarygreen .multiarc-players-table tbody tr:hover { background: rgba(255,255,255,0.06); } .multiarc-preset-militarygreen .multiarc-map-wrapper { background: #2a3a28; padding: 15px 0 !important; margin: 0 -20px !important; border-top: 4px solid #3a4a32; border-bottom: 4px solid #3a4a32; width: calc(100% + 20px * 2) !important; box-sizing: border-box; } .multiarc-preset-militarygreen .multiarc-map-image { max-width: 100%; height: auto; display: block; margin: 0 auto; border-radius: 6px; }', 0),
                ('Militarytan', 'Military Tan', '/* MultiArc Military Tan Monitor Style */ .multiarc-preset-militarytan { width: 240px; margin: 0 auto; } .multiarc-preset-militarytan .multiarc-server { background: #fbcb83; color: #0f0d0d; padding: 20px; border: 2px solid #dd9933; border-radius: 12px; font-size: 16px; } .multiarc-preset-militarytan .multiarc-header h3 { color: #0a0404; font-size: 18px; } .multiarc-preset-militarytan .multiarc-status.online { background: #0f0; color: #000; } .multiarc-preset-militarytan .multiarc-status.offline { background: #c00; color: #fff; } .multiarc-preset-militarytan .multiarc-server-info p { font-size: 13px; } .multiarc-preset-militarytan .multiarc-server-info p strong:first-child + br + strong { font-size: 16px; } .multiarc-preset-militarytan .multiarc-players-table th { color: #0f0909; } .multiarc-preset-militarytan .multiarc-players-table tbody tr:hover { background: rgba(255,255,255,0.06); } .multiarc-preset-militarytan .multiarc-map-wrapper { background: #b5964d; padding: 15px 0 !important; margin: 0 -20px !important; border-top: 4px solid #dd9933; border-bottom: 4px solid #dd9933; width: calc(100% + 20px * 2) !important; box-sizing: border-box; } .multiarc-preset-militarytan .multiarc-map-image { max-width: 100%; height: auto; display: block; margin: 0 auto; border-radius: 6px; }', 0)
            ON DUPLICATE KEY UPDATE name = VALUES(name), css = VALUES(css), is_default = VALUES(is_default);
            ";

            $wpdb->query($sql);
        }

        update_option(self::VERSION_OPTION, self::CURRENT_VERSION);
    }

    public static function deactivate() {}

    public static function uninstall_full()
    {
        if (!defined('WP_UNINSTALL_PLUGIN')) return;
        global $wpdb;
        $wpdb->query("DROP TABLE IF EXISTS {$wpdb->prefix}multiarc_monitor_presets");
        $wpdb->query("DROP TABLE IF EXISTS {$wpdb->prefix}multiarc_custom_maps");
        $wpdb->query("DROP TABLE IF EXISTS {$wpdb->prefix}multiarc_servers");
        delete_option(self::VERSION_OPTION);
    }

    public static function uninstall_minimal()
    {
        if (!defined('WP_UNINSTALL_PLUGIN')) return;
        delete_option(self::VERSION_OPTION);
    }

    public static function add_uninstall_action_links($links)
    {
        if (!current_user_can('delete_plugins')) return $links;
        if (get_transient('multiarc_uninstall_remove_data')) return $links;

        $delete_url = wp_nonce_url(
            add_query_arg(['action' => 'delete-selected', 'checked[]' => plugin_basename(MULTIARC_PLUGIN_FILE)], admin_url('plugins.php')),
            'bulk-plugins'
        );

        $yes_url = add_query_arg('multiarc_uninstall', 'yes', $delete_url);
        $no_url  = add_query_arg('multiarc_uninstall', 'no', $delete_url);

        $custom_links = '<span style="color:#a00; font-weight:bold;"> | ';
        $custom_links .= '<a href="' . esc_url($yes_url) . '" style="color:#c00;">Delete all data</a> | ';
        $custom_links .= '<a href="' . esc_url($no_url) . '">Keep data</a>';
        $custom_links .= '</span>';

        array_unshift($links, $custom_links);
        return $links;
    }

    public static function capture_uninstall_feedback()
    {
        if (!isset($_GET['multiarc_uninstall']) || !current_user_can('delete_plugins')) return;
        check_admin_referer('bulk-plugins');
        $choice = ($_GET['multiarc_uninstall'] === 'yes') ? 'yes' : 'no';
        set_transient('multiarc_uninstall_remove_data', $choice, WEEK_IN_SECONDS);
        wp_redirect(remove_query_arg(['multiarc_uninstall', '_wpnonce', 'action', 'checked']));
        exit;
    }
}