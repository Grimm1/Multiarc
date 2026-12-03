<?php
/**
 * RCON Console Class
 *
 * Manages the RCON (Remote Console) functionality for the MultiArc plugin.
 * Provides an admin interface for remote administration of game servers.
 *
 * For UT99 and UT2004: shows only the WebAdmin link if webrcon_port is set.
 *
 * @package MultiArc
 * @since 1.0.0
 */

namespace MultiArc;

class RconConsole
{
    public static function init()
    {
        add_action('admin_menu', [__CLASS__, 'add_rcon_page']);
        add_action('wp_ajax_multiarc_get_server_controls', [__CLASS__, 'ajax_get_server_controls']);
        add_action('wp_ajax_multiarc_rcon_execute', [__CLASS__, 'ajax_rcon_execute']);
        add_action('wp_ajax_multiarc_rcon_command', [__CLASS__, 'ajax_rcon_command']);
        add_action('admin_enqueue_scripts', [__CLASS__, 'enqueue_scripts']);
    }

    public static function enqueue_scripts($hook)
    {
        if (strpos($hook, 'multiarc-rcon') === false && strpos($hook, 'multiarc') === false) {
            return;
        }

        wp_enqueue_style('multiarc-admin-css', MULTIARC_URL . 'assets/css/admin.css', [], '1.0');

        $css_file = MULTIARC_PATH . 'assets/css/rcon-console.css';
        if (file_exists($css_file)) {
            wp_enqueue_style(
                'multiarc-rcon-console-css',
                MULTIARC_URL . 'assets/css/rcon-console.css',
                ['multiarc-admin-css'],
                filemtime($css_file)
            );
        }

        $js_file = MULTIARC_PATH . 'assets/js/rcon_console.js';
        if (file_exists($js_file)) {
            wp_enqueue_script(
                'multiarc-rcon-console-js',
                MULTIARC_URL . 'assets/js/rcon_console.js',
                ['jquery'],
                filemtime($js_file),
                true
            );
        }

        wp_localize_script('multiarc-rcon-console-js', 'multiarcRcon', [
            'ajaxurl' => admin_url('admin-ajax.php'),
            'nonce'   => wp_create_nonce('multiarc_rcon'),
        ]);
    }

    public static function add_rcon_page()
    {
        add_submenu_page(
            'multiarc',
            __('RCON Console', 'multiarc'),
            __('RCON Console', 'multiarc'),
            'manage_options',
            'multiarc-rcon',
            [__CLASS__, 'rcon_page']
        );
    }

    public static function rcon_page()
    {
        global $wpdb;
        $servers = $wpdb->get_results("SELECT id, title, game, ip, port FROM {$wpdb->prefix}multiarc_servers ORDER BY title");
        ?>
        <div class="wrap multiarc-admin-wrap">
            <div class="multiarc-admin-header">
                <h1>
                    <span class="multiarc-title"><?php _e('RCON Console', 'multiarc'); ?></span>
                    <span class="multiarc-subtitle"><?php _e('Remote administration for your classic servers', 'multiarc'); ?></span>
                </h1>
            </div>

            <div class="multiarc-card">
                <div class="multiarc-card-header">
                    <h2><?php _e('Select Server', 'multiarc'); ?></h2>
                </div>

                <div class="rcon-console-wrapper">
                    <select id="rcon-server-select">
                        <option value=""><?php _e('— Choose a server —', 'multiarc'); ?></option>
                        <?php foreach ($servers as $s): ?>
                            <option value="<?php echo esc_attr($s->id); ?>">
                                <?php echo esc_html($s->title . ' (' . $s->ip . ':' . $s->port . ')'); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>

                    <div id="rcon-console">
                        <div class="rcon-console-layout">
                            <!-- Left: Map + Players -->
                            <div class="rcon-console-left">
                                <div id="rcon-current-map">
                                    <h3><?php _e('Current Map', 'multiarc'); ?></h3>
                                    <img id="rcon-map-image" src="" alt="<?php esc_attr_e('Current Map', 'multiarc'); ?>">
                                    <p id="rcon-map-name"></p>
                                </div>

                                <div id="rcon-players-table">
                                    <em><?php _e('Select a server to load players...', 'multiarc'); ?></em>
                                </div>
                            </div>

                            <!-- Right: Controls -->
                            <div class="rcon-console-right">
                                <!-- RCON not supported message OR WebAdmin link for UT games -->
                                <div id="rcon-no-support" style="display:none; padding: 30px; text-align: center; color: #999;">
                                    <p><strong><?php _e('RCON is not supported for this game', 'multiarc'); ?></strong></p>
                                    <p><?php _e('You can still view live server status, map, and players.', 'multiarc'); ?></p>
                                </div>

                                <!-- WebAdmin Link for UT99 / UT2004 -->
                                <div id="webrcon-link-container" style="display:none; margin:20px 0; text-align:center;">
                                    <a id="webrcon-link" href="#" target="_blank" class="button button-primary">
                                        <?php _e('Open WebAdmin', 'multiarc'); ?>
                                    </a>
                                </div>

                                <div class="rcon-control-panel">
                                    <h3><?php _e('Server Control', 'multiarc'); ?></h3>

                                    <div class="rcon-control-group">
                                        <label class="rcon-control-label"><?php _e('Change Map:', 'multiarc'); ?></label>
                                        <select id="rcon-map-select" class="rcon-control-select"></select>
                                        <button id="rcon-change-map" class="button button-primary rcon-control-button"><?php _e('Change Map', 'multiarc'); ?></button>
                                    </div>

                                    <div class="rcon-control-group">
                                        <label class="rcon-control-label"><?php _e('Change Gametype:', 'multiarc'); ?></label>
                                        <select id="rcon-gametype-select" class="rcon-control-select" disabled></select>
                                        <button id="rcon-change-gametype" class="button button-primary rcon-control-button"><?php _e('Change Gametype', 'multiarc'); ?></button>
                                    </div>

                                    <div class="rcon-control-group">
                                        <label class="rcon-control-label"><?php _e('Kick Player:', 'multiarc'); ?></label>
                                        <select id="rcon-kick-select" class="rcon-control-select" disabled></select>
                                        <button id="rcon-kick-player" class="button button-primary rcon-control-button" disabled><?php _e('Kick', 'multiarc'); ?></button>
                                    </div>

                                    <div class="rcon-control-group">
                                        <label class="rcon-control-label"><?php _e('Ban Player:', 'multiarc'); ?></label>
                                        <select id="rcon-ban-select" class="rcon-control-select" disabled></select>
                                        <button id="rcon-ban-player" class="button button-secondary rcon-control-button" disabled><?php _e('Ban', 'multiarc'); ?></button>
                                    </div>

                                    <div class="rcon-control-group" id="rcon-current-hostname">
                                        <label class="rcon-control-label"><?php _e('Change Hostname:', 'multiarc'); ?></label>
                                        <input type="text" id="rcon-hostname-input" class="rcon-control-input">
                                        <button id="rcon-change-hostname" class="button button-primary rcon-control-button"><?php _e('Change Hostname', 'multiarc'); ?></button>
                                    </div>

                                    <div id="rcon-status-msg"></div>
                                </div>

                                <div class="rcon-raw-command-panel">
                                    <h3><?php _e('Send Raw Command', 'multiarc'); ?></h3>
                                    <div class="rcon-command-input-wrapper">
                                        <input type="text" id="rcon-command" placeholder="<?php esc_attr_e('e.g. status, say Hello, clientkick 3', 'multiarc'); ?>">
                                        <button id="rcon-send" class="button button-primary"><?php _e('Send', 'multiarc'); ?></button>
                                    </div>
                                    <pre id="rcon-output"></pre>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <?php
    }

    public static function ajax_get_server_controls()
    {
        check_ajax_referer('multiarc_rcon', 'nonce');

        $server_id = intval($_POST['server_id'] ?? 0);
        if (!$server_id) {
            wp_send_json_error(__('Invalid server', 'multiarc'));
        }

        global $wpdb;
        $server = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}multiarc_servers WHERE id = %d",
            $server_id
        ));

        if (!$server) {
            wp_send_json_error(__('Server not found', 'multiarc'));
        }

        $config_file = MULTIARC_PATH . "configs/{$server->game}.php";
        if (!file_exists($config_file)) {
            wp_send_json_error(__('Game config not found', 'multiarc'));
        }

        $config = include $config_file;

        $rcon_supported = !empty($config['rcon_supported']) && $config['rcon_supported'] !== false;

        $query = new \MultiArc\Query($server);
        $status = $query->get_status();

        $current_hostname = $status['server_name'] ?? '(unknown)';
        $current_map = $status['map'] ?? '';
        $current_gametype_raw = $status['gametype_raw'] ?? '';

        $all_maps = $config['map_names'] ?? [];
        $custom_maps = $wpdb->get_results($wpdb->prepare(
            "SELECT map_filename, human_name, allowed_gametypes FROM {$wpdb->prefix}multiarc_custom_maps WHERE server_id = %d",
            $server_id
        ));

        $custom_gametype_support = [];
        foreach ($custom_maps as $custom) {
            $all_maps[$custom->map_filename] = $custom->human_name;
            if (!empty($custom->allowed_gametypes)) {
                $custom_gametype_support[$custom->map_filename] = array_map('trim', explode(',', $custom->allowed_gametypes));
            }
        }

        $support = array_merge($config['map_gametype_support'] ?? [], $custom_gametype_support);
        $gametype_map = $config['gametype_map'] ?? [];

        $map_image_url = '';
        if ($current_map) {
            $normalized_map = \MultiArc\normalize_map_filename($current_map);
            $img_path = MULTIARC_PATH . "images/maps/{$server->game}/{$normalized_map}.png";
            $img_url = MULTIARC_URL . "images/maps/{$server->game}/{$normalized_map}.png";

            if (!file_exists($img_path)) {
                $fallback = MULTIARC_PATH . "images/maps/{$server->game}/default.png";
                $img_url = file_exists($fallback) ? MULTIARC_URL . "images/maps/{$server->game}/default.png" : '';
            }
            $map_image_url = $img_url;
        }

        // === SIMPLE WEBADMIN LINK FOR UT GAMES ===
        $webrcon_supported = false;
        if (in_array($server->game, ['unrealtournament99', 'unrealtournament2004']) && !empty($server->webrcon_port)) {
            $webrcon_supported = true;
        }

        wp_send_json_success([
            'rcon_supported'       => $rcon_supported,
            'current_map'          => $current_map,
            'current_gametype'     => $current_gametype_raw,
            'current_map_image'    => $map_image_url,
            'current_hostname'     => $current_hostname,
            'maps'                 => $all_maps,
            'gametype_support'     => $support,
            'gametypes'            => $gametype_map,
            'kick_command'         => $rcon_supported ? ($config['rcon_commands']['kick_by_id'] ?? 'clientkick {value}') : null,
            'ban_command'          => $rcon_supported ? ($config['rcon_commands']['ban_by_id'] ?? null) : null,
            'rcon_commands'        => $rcon_supported ? ($config['rcon_commands'] ?? []) : [],

            // WebAdmin link data
            'webrcon_supported'    => $webrcon_supported,
            'webrcon_port'         => $server->webrcon_port,
            'webrcon_username'     => $server->webrcon_username ?: 'Admin',
            'ip'                   => $server->ip,
            'rcon_password'        => $server->rcon_password,
        ]);
    }
    
    public static function ajax_rcon_execute()
    {
        check_ajax_referer('multiarc_rcon', 'nonce');

        $server_id = intval($_POST['server_id'] ?? 0);
        $command_type = sanitize_text_field($_POST['command_type'] ?? '');
        $value = sanitize_text_field($_POST['value'] ?? '');

        if (!$server_id || !$command_type || $value === '') {
            wp_send_json_error(__('Missing data', 'multiarc'));
        }

        global $wpdb;
        $server = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}multiarc_servers WHERE id = %d",
            $server_id
        ));

        if (!$server || empty($server->rcon_password)) {
            wp_send_json_error(__('Server not found or no RCON password', 'multiarc'));
        }

        $config = include MULTIARC_PATH . "configs/{$server->game}.php";
        $commands = $config['rcon_commands'] ?? [];

        require_once MULTIARC_PATH . 'includes/RCON.php';
        $rcon = new \MultiArc\RCON($server);

        $responses = [];

        if ($command_type === 'raw_command') {
            $command = $value;
            $final_response = $rcon->send($command);
        } elseif ($command_type === 'change_gametype') {
            $gt_cmd = str_replace('{value}', $value, $commands['change_gametype'] ?? '');
            $resp1 = $rcon->send($gt_cmd);
            $responses[] = sprintf(__('Gametype set to %s', 'multiarc'), $value);

            $status_resp = $rcon->send('status');
            preg_match('/map:\s*(\S+)/i', $status_resp, $matches);
            $current_map = $matches[1] ?? '';

            if ($current_map) {
                $map_cmd = str_replace('{value}', $current_map, $commands['change_map'] ?? '');
                $resp2 = $rcon->send($map_cmd);
                $responses[] = sprintf(__('Map reloaded: %s', 'multiarc'), $current_map);
            } else {
                $resp2 = $rcon->send($commands['restart_map'] ?? 'map_restart');
                $responses[] = __('Map restarted (fallback)', 'multiarc');
            }

            $final_response = implode("\n", array_filter([$resp1, $resp2]));
        } elseif ($command_type === 'change_map') {
            $cmd_template = $commands[$command_type] ?? null;
            if (!$cmd_template) {
                wp_send_json_error(__('Command not supported', 'multiarc'));
            }
            $command = str_replace('{value}', $value, $cmd_template);
            $final_response = $rcon->send($command);
        } else {
            $cmd_template = $commands[$command_type] ?? null;
            if (!$cmd_template) {
                wp_send_json_error(__('Command not supported', 'multiarc'));
            }
            $command = str_replace('{value}', $value, $cmd_template);
            $final_response = $rcon->send($command);
        }

        if ($final_response === false) {
            wp_send_json_error(__('RCON failed', 'multiarc'));
        }

        wp_send_json_success([
            'response' => $final_response,
            'messages' => $responses ?: [__('Command sent', 'multiarc')]
        ]);
    }

    public static function ajax_rcon_command()
    {
        check_ajax_referer('multiarc_rcon', 'nonce');

        if (!current_user_can('manage_options')) {
            wp_send_json_error(__('Permission denied', 'multiarc'));
        }

        $server_id = intval($_POST['server_id'] ?? 0);
        $command = sanitize_text_field($_POST['command'] ?? '');
        $players_only = !empty($_POST['players_only']);

        if (!$server_id) {
            wp_send_json_error(__('Missing server ID', 'multiarc'));
        }

        global $wpdb;
        $server = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}multiarc_servers WHERE id = %d",
            $server_id
        ));

        if (!$server || empty($server->rcon_password)) {
            wp_send_json_error(__('Server not found or no RCON password set', 'multiarc'));
        }

        require_once MULTIARC_PATH . 'includes/RCON.php';
        $rcon = new \MultiArc\RCON($server);
        $player_options = [];

        if ($players_only && strtolower(trim($command)) === 'status') {
            $data = $rcon->get_players_from_status();
            $player_options = array_map(static function ($player) {
                return [
                    'num' => $player['num'] ?? '',
                    'name' => $player['name'] ?? '',
                ];
            }, $data['players']);

            if ($data['total'] === 0) {
                $output = "<strong>" . esc_html__('No players online', 'multiarc') . "</strong>\n" . esc_html__('Server is empty.', 'multiarc');
            } else {
                $output = "<strong>" . sprintf(__('Players Online (%d)', 'multiarc'), $data['total']) . "</strong>\n\n";
                $output .= sprintf("%-4s %-8s %-10s %s\n", "#", __('Score', 'multiarc'), __('Ping', 'multiarc'), __('Name', 'multiarc'));
                $output .= str_repeat("-", 60) . "\n";

                foreach ($data['players'] as $p) {
                    $output .= sprintf(
                        "%-4s %-8s %-10s %s\n",
                        $p['num'],
                        $p['score'],
                        $p['ping'],
                        htmlspecialchars($p['name'], ENT_NOQUOTES)
                    );
                }
            }

            $output = '<pre class="rcon-players-output">' . $output . '</pre>';
        } else {
            if (!$command) {
                wp_send_json_error(__('Missing command', 'multiarc'));
            }

            $response = $rcon->send($command);

            if ($response === false) {
                wp_send_json_error(__('Failed to connect or invalid password', 'multiarc'));
            }

            $output = htmlspecialchars($response ?: '(no output)', ENT_NOQUOTES);
            $output = '<pre>' . $output . '</pre>';
        }

        wp_send_json_success([
            'output' => $output,
            'players' => $player_options,
        ]);
    }
}