<?php
/**
 * Frontend RCON Console Template
 *
 * Used by the [multiarc_rcon] shortcode.
 * Includes WebAdmin link for UT99 / UT2004.
 *
 * @package MultiArc
 * @since 1.0.0
 */

global $wpdb;
$servers = $wpdb->get_results("
    SELECT id, title, game, ip, port, webrcon_port, webrcon_username, rcon_password 
    FROM {$wpdb->prefix}multiarc_servers 
    ORDER BY title
");
?>

<div class="multiarc-rcon-frontend">
    <!-- Header -->
    <div class="rcon-header">
        <h1><?php _e('RCON Console', 'multiarc'); ?></h1>
        <p class="subtitle"><?php _e('Remote server administration', 'multiarc'); ?></p>
    </div>

    <!-- Main Card -->
    <div class="rcon-main-card">
        <!-- Server Selector -->
        <div class="rcon-server-selector">
            <label for="rcon-server-select" class="selector-label"><?php _e('Select Server', 'multiarc'); ?></label>
            <select id="rcon-server-select">
                <option value=""><?php _e('— Choose a server —', 'multiarc'); ?></option>
                <?php foreach ($servers as $s): ?>
                    <option value="<?php echo esc_attr($s->id); ?>"
                            data-game="<?php echo esc_attr($s->game); ?>"
                            data-ip="<?php echo esc_attr($s->ip); ?>"
                            data-port="<?php echo esc_attr($s->port); ?>"
                            data-webrcon-port="<?php echo esc_attr($s->webrcon_port); ?>"
                            data-webrcon-username="<?php echo esc_attr($s->webrcon_username); ?>"
                            data-rcon-password="<?php echo esc_attr($s->rcon_password); ?>">
                        <?php echo esc_html($s->title . ' (' . $s->ip . ':' . $s->port . ')'); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <!-- WebAdmin Link -->
        <div id="webrcon-link-container" style="display:none; margin:20px 0; text-align:center;">
            <a id="webrcon-link" href="#" target="_blank" class="button button-primary" style="font-size:16px; padding:12px 24px;">
                <?php _e('Open WebAdmin in New Tab', 'multiarc'); ?>
            </a>
            <p style="margin-top:10px; color:#666; font-size:0.9em;">
                <?php _e('For Unreal Tournament 99 / 2004 — opens WebAdmin (HTTP)', 'multiarc'); ?>
            </p>
        </div>

        <div id="rcon-no-support" style="display:none; margin:20px 0; text-align:center; color:#999;">
            <p><strong><?php _e('RCON is not available for this server.', 'multiarc'); ?></strong></p>
            <p><?php _e('Use the WebAdmin link above for Unreal Tournament servers or select another server with RCON support.', 'multiarc'); ?></p>
        </div>

        <!-- Console Content -->
        <div id="rcon-console" class="rcon-console-content">
            <!-- Top Section: Map + Players -->
            <div class="rcon-info-section">
                <div class="rcon-map-card">
                    <div id="rcon-current-map">
                        <h3><?php _e('Current Map', 'multiarc'); ?></h3>
                        <img id="rcon-map-image" src="" alt="<?php esc_attr_e('Current Map', 'multiarc'); ?>">
                        <p id="rcon-map-name"></p>
                    </div>
                </div>

                <div class="rcon-players-card">
                    <h3><?php _e('Players Online', 'multiarc'); ?></h3>
                    <div id="rcon-players-table">
                        <em><?php _e('Select a server to load players...', 'multiarc'); ?></em>
                    </div>
                </div>
            </div>

            <!-- Bottom Section: Controls + Raw Commands -->
            <div class="rcon-actions-section">
                <!-- Controls -->
                <div class="rcon-controls-card">
                    <h3><?php _e('Controls', 'multiarc'); ?></h3>

                    <div class="control-group">
                        <label><?php _e('Change Map', 'multiarc'); ?></label>
                        <div class="input-row">
                            <select id="rcon-map-select"></select>
                            <button id="rcon-change-map" class="action-btn primary"><?php _e('Change', 'multiarc'); ?></button>
                        </div>
                    </div>

                    <div class="control-group">
                        <label><?php _e('Change Gametype', 'multiarc'); ?></label>
                        <div class="input-row">
                            <select id="rcon-gametype-select" disabled></select>
                            <button id="rcon-change-gametype" class="action-btn primary"><?php _e('Change', 'multiarc'); ?></button>
                        </div>
                    </div>

                    <div class="control-group">
                        <label><?php _e('Kick Player', 'multiarc'); ?></label>
                        <div class="input-row">
                            <select id="rcon-kick-select" disabled></select>
                            <button id="rcon-kick-player" class="action-btn primary" disabled><?php _e('Kick', 'multiarc'); ?></button>
                        </div>
                    </div>

                    <div class="control-group">
                        <label><?php _e('Ban Player', 'multiarc'); ?></label>
                        <div class="input-row">
                            <select id="rcon-ban-select" disabled></select>
                            <button id="rcon-ban-player" class="action-btn danger" disabled><?php _e('Ban', 'multiarc'); ?></button>
                        </div>
                    </div>

                    <div class="control-group" id="rcon-current-hostname">
                        <label><?php _e('Change Hostname', 'multiarc'); ?></label>
                        <div class="input-row">
                            <input type="text" id="rcon-hostname-input" placeholder="<?php esc_attr_e('Enter new hostname', 'multiarc'); ?>">
                            <button id="rcon-change-hostname" class="action-btn primary"><?php _e('Change', 'multiarc'); ?></button>
                        </div>
                    </div>

                    <div id="rcon-status-msg" class="status-msg"></div>
                </div>

                <!-- Raw Commands -->
                <div class="rcon-raw-card">
                    <h3><?php _e('Raw Commands', 'multiarc'); ?></h3>
                    <div class="command-group">
                        <div class="input-row">
                            <input type="text" id="rcon-command" placeholder="<?php esc_attr_e('e.g. status, say Hello, clientkick 3', 'multiarc'); ?>">
                            <button id="rcon-send" class="action-btn primary"><?php _e('Send', 'multiarc'); ?></button>
                        </div>
                    </div>
                    <pre id="rcon-output"></pre>
                </div>
            </div>
        </div>
    </div>
</div>