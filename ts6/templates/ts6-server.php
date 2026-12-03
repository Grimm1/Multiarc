<?php
// TS6 Collapsible Nested Channel Tree - Clean Final Version

$server_online = !empty($serverinfo);
$server_name = $serverinfo[0]['virtualserver_name'] ?? 'TeamSpeak 6 Server';
$max_clients = $serverinfo[0]['virtualserver_maxclients'] ?? '?';
$client_data = $clients ?? null;
$clients_available = is_array($client_data);
$clients = $clients_available ? $client_data : [];
$server_id = is_object($server ?? null)
    ? ($server->id ?? null)
    : (is_array($server ?? null) ? ($server['id'] ?? null) : null);
$icon_path = MULTIARC_PATH . 'images/maps/ts6/icon.png';
$icon_url = file_exists($icon_path) ? MULTIARC_URL . 'images/maps/ts6/icon.png' : '';

$real_clients = [];
if (!empty($clients) && is_array($clients)) {
    foreach ($clients as $client) {
        if (isset($client['client_type']) && $client['client_type'] == 1) continue;
        $real_clients[] = $client;
    }
}

$online_count = count($real_clients);
?>

<div class="multiarc-server ts6-server-box" id="multiarc-server-<?php echo esc_attr($server_id ?? 'ts6'); ?>"<?php if (!empty($server_id)): ?> data-server-id="<?php echo esc_attr($server_id); ?>"<?php endif; ?>>
    <?php if ($icon_url): ?>
        <div class="multiarc-server-icon" style="background-image:url('<?php echo esc_url($icon_url); ?>');" aria-label="<?php echo esc_attr__('TeamSpeak 6', 'multiarc'); ?>"></div>
    <?php endif; ?>
    <div class="multiarc-header">
        <span class="multiarc-status <?php echo $server_online ? 'online' : 'offline'; ?>"><?php echo $server_online ? esc_html__('ONLINE', 'multiarc') : esc_html__('OFFLINE', 'multiarc'); ?></span>
        <h3><?php echo esc_html($server_name); ?></h3>
        <div class="multiarc-game-name">TeamSpeak 6</div>
    </div>
    <?php if (!$server_online): ?>
        <div class="multiarc-server-info"><p><em>Unable to connect to TeamSpeak 6 server.</em></p></div>
    <?php else: ?>
        <div class="multiarc-server-info">
            <p><strong><?php echo esc_html__('Online:', 'multiarc'); ?></strong> <?php echo esc_html($clients_available ? $online_count : '?'); ?> / <?php echo esc_html($max_clients); ?></p>
        </div>

    <div class="ts6-channels multiarc-players">
        <h4><?php echo esc_html__('Channels & users', 'multiarc'); ?></h4>
        <?php 
        if (!empty($channels) && is_array($channels)) {

            $channel_by_id = [];
            $channel_tree  = [];

            foreach ($channels as $chan) {
                $cid = $chan['cid'] ?? 0;
                $pid = $chan['pid'] ?? 0;
                $channel_by_id[$cid] = $chan;

                if (!isset($channel_tree[$pid])) $channel_tree[$pid] = [];
                $channel_tree[$pid][] = $cid;
            }

            $render_channel = function ($cid) use (&$render_channel, $channel_by_id, $channel_tree, $real_clients) {
                $chan      = $channel_by_id[$cid] ?? [];
                $chan_name = $chan['channel_name'] ?? 'Unnamed Channel';

                $is_empty = true;
                foreach ($real_clients as $client) {
                    if (isset($client['cid']) && (string)$client['cid'] === (string)$cid) {
                        $is_empty = false;
                        break;
                    }
                }

                $has_subchannels = !empty($channel_tree[$cid]);
                $collapsed_class = ($is_empty && !$has_subchannels) ? 'ts6-collapsed' : '';

                echo '<div class="ts6-channel ' . $collapsed_class . '">';
                
                echo '<div class="ts6-channel-header">';
                echo '<span class="ts6-toggle-icon">' . ($is_empty && !$has_subchannels ? '▶' : '▼') . '</span> ';
                echo '🔉 <strong style="font-size: 0.8em;">' . esc_html($chan_name) . '</strong>';
                if ($is_empty && !$has_subchannels) echo ' <span class="ts6-empty-label">(empty)</span>';
                echo '</div>';

                echo '<div class="ts6-channel-content">';

                foreach ($real_clients as $client) {
                    if (isset($client['cid']) && (string)$client['cid'] === (string)$cid) {
                        $name    = $client['client_nickname'] ?? 'Unknown';
                        $talking = (!empty($client['client_talking']) && $client['client_talking']) ? ' <span class="ts6-talking">● Talking</span>' : '';
                        $away    = (!empty($client['client_away']) && $client['client_away']) ? ' <span class="ts6-away">(Away)</span>' : '';

                        echo '<div class="ts6-user" title="User is online">';
                        echo '👤 ' . esc_html($name) . $talking . $away;
                        echo '</div>';
                    }
                }

                if ($has_subchannels) {
                    foreach ($channel_tree[$cid] as $child_cid) {
                        $render_channel($child_cid);
                    }
                }

                echo '</div></div>';
            };

            // Render root channels
            foreach (array_keys($channel_tree) as $root_cid) {
                if (isset($channel_by_id[$root_cid]) && ($channel_by_id[$root_cid]['pid'] ?? 0) == 0) {
                    $render_channel($root_cid);
                }
            }

        } else {
            echo '<p>No channel data available.</p>';
        }
        ?>
    </div>
    <?php endif; ?>
</div>
