<?php
/**
 * Frontend monitor for displaying server status.
 *
 * @package MultiArc
 * @since 1.0.0
 */

namespace MultiArc;

class Monitor
{
    public static function init()
    {
        add_shortcode('multiarc', [__CLASS__, 'render']);
        add_action('wp_enqueue_scripts', [__CLASS__, 'enqueue_assets']);
        add_action('wp_ajax_multiarc_refresh_server', [__CLASS__, 'ajax_refresh_server']);
        add_action('wp_ajax_nopriv_multiarc_refresh_server', [__CLASS__, 'ajax_refresh_server']);
    }

    public static function enqueue_assets()
    {
        wp_enqueue_style(
            'multiarc-monitor',
            MULTIARC_URL . 'assets/css/monitor-base.css',
            [],
            filemtime(MULTIARC_PATH . 'assets/css/monitor-base.css')
        );
        wp_enqueue_script('multiarc-monitor-js', MULTIARC_URL . 'assets/js/monitor.js', ['jquery'], '1.1', true);
        wp_localize_script('multiarc-monitor-js', 'multiarcMonitor', [
            'ajaxurl' => admin_url('admin-ajax.php'),
            'nonce'   => wp_create_nonce('multiarc_refresh'),
        ]);
    }

    public static function render($atts)
    {
        $atts = shortcode_atts([
            'id'      => 0,
            'columns' => 1,
            'lazy'    => 0,
        ], $atts, 'multiarc');

        $server_id = intval($atts['id']);
        $columns   = max(1, min(6, intval($atts['columns'])));
        $lazy      = !empty($atts['lazy']);

        global $wpdb;

        if ($server_id) {
            $servers = $wpdb->get_results($wpdb->prepare(
                "SELECT * FROM {$wpdb->prefix}multiarc_servers WHERE id = %d",
                $server_id
            ));
        } else {
            $servers = $wpdb->get_results(
                "SELECT * FROM {$wpdb->prefix}multiarc_servers WHERE is_public = 1 ORDER BY sort_order ASC, id ASC"
            );
        }

        if (empty($servers)) {
            if ($server_id) {
                return '<p>' . esc_html(sprintf(__('Server %d was not found.', 'multiarc'), $server_id)) . '</p>';
            }

            return '<p>' . esc_html__('No public servers found.', 'multiarc') . '</p>';
        }

        $used_preset_slugs = [];
        foreach ($servers as $server) {
            $slug = !empty($server->monitor_preset) ? $server->monitor_preset : 'default';
            $used_preset_slugs[$slug] = true;
        }

        $preset_css = '';
        if (!empty($used_preset_slugs)) {
            $slugs = array_keys($used_preset_slugs);
            $placeholders = implode(',', array_fill(0, count($slugs), '%s'));

            $presets = $wpdb->get_results($wpdb->prepare(
                "SELECT slug, css FROM {$wpdb->prefix}multiarc_monitor_presets WHERE slug IN ($placeholders)",
                ...$slugs
            ));

            foreach ($presets as $preset) {
                if (!empty($preset->css)) {
                    $preset_css .= $preset->css . "\n";
                }
            }
        }

        ob_start();

        if ($preset_css) {
            echo '<style id="multiarc-inline-presets">' . wp_strip_all_tags($preset_css) . '</style>';
        }

        ?>
        <div class="multiarc-grid" style="display: grid; gap: 30px; grid-template-columns: repeat(<?php echo esc_attr($columns); ?>, 1fr); justify-content: center; max-width: 100%; margin: 0 auto; padding: 0 15px; box-sizing: border-box;">
            <?php foreach ($servers as $server):
                $preset_slug = !empty($server->monitor_preset) ? $server->monitor_preset : 'default';
            ?>
                <div class="multiarc-grid-item multiarc-preset-<?php echo esc_attr($preset_slug); ?>">
                    <?php if ($lazy): ?>
                        <div class="multiarc-server multiarc-lazy" data-server-id="<?php echo esc_attr($server->id); ?>">
                            <div class="multiarc-header">
                                <span class="multiarc-status offline">LOADING</span>
                                <h3><?php echo esc_html($server->title); ?></h3>
                            </div>
                            <div class="multiarc-server-info">
                                <p><em>Loading server status...</em></p>
                            </div>
                        </div>
                    <?php else: ?>
                        <?php self::render_single_server($server, false); ?>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>

        <style>
            @media (max-width: 1200px) { .multiarc-grid { grid-template-columns: repeat(<?php echo $columns >= 4 ? 3 : ($columns >= 3 ? 2 : 1); ?>, 1fr); } }
            @media (max-width: 900px)  { .multiarc-grid { grid-template-columns: repeat(<?php echo $columns >= 3 ? 2 : 1; ?>, 1fr); } }
            @media (max-width: 600px)  { .multiarc-grid { grid-template-columns: 1fr; } }
        </style>
        <?php

        return ob_get_clean();
    }

    public static function render_single_server($server, $include_wrapper = false)
    {
        global $wpdb;

        if ($server->game === 'ts6') {
            $address = trim((string) $server->ip);
            $scheme = 'http';
            $path = '';
            $port = (int) $server->port ?: 10080;

            if (preg_match('#^https?://#i', $address)) {
                $parts = parse_url($address);
                if ($parts !== false && !empty($parts['host'])) {
                    $scheme = $parts['scheme'] ?? $scheme;
                    $address = $parts['host'];
                    $path = isset($parts['path']) ? rtrim($parts['path'], '/') : '';
                    $port = isset($parts['port']) ? (int) $parts['port'] : $port;
                }
            }

            if (filter_var($address, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6)) {
                $address = '[' . $address . ']';
            }

            $base_url = $scheme . '://' . $address . ':' . $port . $path;
            $query = new \TS6_Query($base_url, $server->apikey ?? '');
            $serverinfo = $query->get_serverinfo();
            $clients = $serverinfo ? $query->get_clientlist() : false;
            $channels = $serverinfo ? $query->get_channellist() : false;
            $atts = ['title' => $server->title ?? 'TeamSpeak 6 Server'];

            if ($include_wrapper) {
                $preset_slug = !empty($server->monitor_preset) ? $server->monitor_preset : 'default';
                echo '<div class="multiarc-preset-' . esc_attr($preset_slug) . '">';
            }

            include MULTIARC_PATH . 'ts6/templates/ts6-server.php';

            if ($include_wrapper) {
                echo '</div>';
            }

            return;
        } else {
            $query = new Query($server, 3); // reduced timeout for faster feel
            $status = $query->get_status() ?: ['online' => false];
        }

        $online = $status['online'] ?? false;

        $config = \MultiArc\get_game_config($server->game);
        if ($online && !empty($config['rcon_status_scores']) && !empty($server->rcon_password)) {
            $cache_key = 'multiarc_rcon_status_players_v3_' . absint($server->id);
            $rcon_players = get_transient($cache_key);

            if ($rcon_players === false) {
                $rcon = new RCON($server);
                $rcon_data = $rcon->get_players_from_status();
                $rcon_players = $rcon_data['players'] ?? [];
                set_transient($cache_key, $rcon_players, 10);
            }

            if (!empty($rcon_players)) {
                $status['players'] = $rcon_players;
                $status['online_players'] = count($rcon_players);
            }
        }

        $map_raw = $status['map'] ?? '';
        $normalized_map = \MultiArc\normalize_map_filename($map_raw);
        $map_name = $config['map_names'][$map_raw] ?? ucwords(str_replace(['mp_', '_'], ['', ' '], $map_raw));

        if ($online && !empty($normalized_map)) {
            $custom = $wpdb->get_row($wpdb->prepare(
                "SELECT human_name FROM {$wpdb->prefix}multiarc_custom_maps WHERE server_id = %d AND map_filename = %s",
                $server->id, $normalized_map
            ));
            if ($custom) $map_name = $custom->human_name;
        }

        $img_url = MULTIARC_URL . "images/maps/{$server->game}/{$normalized_map}.png";
        $img_path = MULTIARC_PATH . "images/maps/{$server->game}/{$normalized_map}.png";
        $has_img = file_exists($img_path);

        if (!$has_img) {
            $fallback_url = MULTIARC_URL . "images/maps/{$server->game}/default.png";
            $fallback_path = MULTIARC_PATH . "images/maps/{$server->game}/default.png";
            if (file_exists($fallback_path)) {
                $img_url = $fallback_url;
                $has_img = true;
            }
        }

        $icon_url = '';
        $icon_path = MULTIARC_PATH . "images/maps/{$server->game}/icon.png";
        if (file_exists($icon_path)) {
            $icon_url = MULTIARC_URL . "images/maps/{$server->game}/icon.png";
        }

        $preset_slug = !empty($server->monitor_preset) ? $server->monitor_preset : 'default';

        if ($include_wrapper) echo '<div class="multiarc-preset-' . esc_attr($preset_slug) . '">';

        ?>
        <div class="multiarc-server" id="multiarc-server-<?php echo esc_attr($server->id); ?>" data-server-id="<?php echo esc_attr($server->id); ?>">

            <?php if ($icon_url): ?>
                <div class="multiarc-server-icon" style="background-image:url('<?php echo esc_url($icon_url); ?>');" aria-label="<?php echo esc_attr($config['general']['game_name'] ?? 'Game Icon'); ?>"></div>
            <?php endif; ?>

            <div class="multiarc-header">
                <span class="multiarc-status <?php echo $online ? 'online' : 'offline'; ?>">
                    <?php echo $online ? __('ONLINE', 'multiarc') : __('OFFLINE', 'multiarc'); ?>
                </span>
                <h3><?php echo \MultiArc\colorize_text($status['server_name'] ?? $server->title); ?></h3>
                <?php if (!empty($config['general']['game_name'])): ?>
                    <div class="multiarc-game-name"><?php echo esc_html($config['general']['game_name']); ?></div>
                <?php endif; ?>
            </div>

            <?php if ($online): ?>
                <?php if ($has_img): ?>
                    <div class="multiarc-map-wrapper">
                        <img src="<?php echo esc_url($img_url); ?>" class="multiarc-map-image" alt="<?php echo esc_attr($map_name); ?>">
                    </div>
                <?php endif; ?>

                <?php if ($server->game !== 'ts6'): ?>
                    <div class="multiarc-server-info">
                        <p>
                            <strong>Map:</strong> <?php echo esc_html($map_name); ?><br>
                            <strong>Mode:</strong> <?php echo esc_html($status['gametype'] ?? 'Unknown'); ?>
                        </p>
                    </div>
                <?php endif; ?>

                <div class="multiarc-players">
                    <h4>Players (<?php echo esc_html($status['online_players'] ?? '?'); ?>/<?php echo esc_html($status['max_players'] ?? '?'); ?>)</h4>
                    <?php if (isset($status['players_available']) && !$status['players_available']): ?>
                        <p><em>Player list unavailable</em></p>
                    <?php elseif (!empty($status['players'])): ?>
                        <table class="multiarc-players-table">
                            <thead><tr><th>Name</th><th class="text-right">Score</th><th class="text-right">Ping</th></tr></thead>
                            <tbody>
                                <?php foreach ($status['players'] as $p): ?>
                                    <tr>
                                        <td><span class="multiarc-player-name"><span class="multiarc-player-name-content"><?php echo \MultiArc\colorize_text($p['name'] ?? 'Unknown'); ?></span></span></td>
                                        <td class="text-right"><?php echo esc_html($p['score'] ?? '—'); ?></td>
                                        <td class="text-right"><?php echo esc_html($p['ping'] ?? '—'); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php else: ?>
                        <p><em>No players online</em></p>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <div class="multiarc-server-info">
                    <p><em>Server is offline or unreachable</em></p>
                </div>
            <?php endif; ?>
        </div>
        <?php

        if ($include_wrapper) echo '</div>';
    }

    public static function ajax_refresh_server()
    {
        check_ajax_referer('multiarc_refresh', 'nonce');

        $ids = [];
        if (!empty($_POST['id'])) {
            $ids = [intval($_POST['id'])];
        } elseif (!empty($_POST['ids']) && is_array($_POST['ids'])) {
            $ids = array_map('intval', $_POST['ids']);
        }

        if (empty($ids)) {
            wp_send_json_error('Invalid ID');
        }

        global $wpdb;
        $placeholders = implode(',', array_fill(0, count($ids), '%d'));
        $servers = $wpdb->get_results($wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}multiarc_servers WHERE id IN ($placeholders) AND is_public = 1",
            ...$ids
        ));

        if (empty($servers)) {
            wp_send_json_error('Server not found');
        }

        $html = [];
        foreach ($servers as $server) {
            ob_start();
            self::render_single_server($server, false);
            $html[$server->id] = ob_get_clean();
        }

        wp_send_json_success(['servers' => $html]);
    }
}