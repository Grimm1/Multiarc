<?php
/**
 * Admin server form template.
 *
 * Renders the form for adding and editing server configurations.
 * Variables available: $server, $server_id, $games, $presets, $custom_maps
 *
 * @package MultiArc
 * @since 1.0.0
 */
?>
<form id="multiarc-server-form">
    <input type="hidden" name="action" value="multiarc_save_server_ajax">
    <input type="hidden" name="id" value="<?php echo esc_attr($server_id); ?>">
    <?php wp_nonce_field('multiarc_ajax_nonce', 'server_nonce'); ?>

    <table class="form-table">
        <tr>
            <th><label for="title"><?php _e('Title *', 'multiarc'); ?></label></th>
            <td><input name="title" id="title" type="text" value="<?php echo esc_attr($server->title ?? ''); ?>" required class="regular-text"></td>
        </tr>

        <tr>
            <th><label for="game"><?php _e('Game *', 'multiarc'); ?></label></th>
            <td>
                <select name="game" id="game" required>
                    <option value=""><?php _e('— Select —', 'multiarc'); ?></option>
                    <?php foreach ($games as $slug => $name): ?>
                        <option value="<?php echo esc_attr($slug); ?>" <?php selected($server->game ?? '', $slug); ?>>
                            <?php echo esc_html($name); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </td>
        </tr>

        <!-- TS6 API Key - shown only for TeamSpeak 6 -->
        <tr id="ts6-apikey-row" style="display: none;">
            <th><label for="apikey"><?php _e('API Key *', 'multiarc'); ?></label></th>
            <td>
                <input name="apikey" id="apikey" type="text" 
                       value="<?php echo esc_attr($server->apikey ?? ''); ?>" 
                       class="regular-text" 
                       placeholder="Enter your long TS6 API key">
                <p class="description"><?php _e('Generate with: <code>apikeyadd scope=manage lifetime=0</code> on your TS6 server query console.', 'multiarc'); ?></p>
            </td>
        </tr>

        <tr>
            <th><label for="ip"><?php _e('Address *', 'multiarc'); ?></label></th>
            <td>
                <input name="ip" id="ip" type="text" 
                       value="<?php echo esc_attr($server->ip ?? ''); ?>" 
                       required class="regular-text">
                <p class="description"><?php _e('Enter the server hostname, IP, or full URL such as https://example.com/ts6. The port field is kept for direct API connections and can be overridden by a URL port.', 'multiarc'); ?></p>
            </td>
        </tr>

        <tr>
            <th><label for="port"><?php _e('Port *', 'multiarc'); ?></label></th>
            <td>
                <input name="port" id="port" type="number" 
                       value="<?php echo esc_attr($server->port ?? ($server->game === 'ts6' ? '10080' : '')); ?>" 
                       required min="1" max="65535" class="small-text">
            </td>
        </tr>

        <!-- RCON fields - hidden for TS6 -->
        <tr id="rcon-row">
            <th><label for="rcon_password"><?php _e('RCON Password', 'multiarc'); ?></label></th>
            <td><input name="rcon_password" id="rcon_password" type="password" 
                       value="<?php echo esc_attr($server->rcon_password ?? ''); ?>" autocomplete="off"></td>
        </tr>

        <tr id="qport-row" style="display:none;">
            <th><label for="qport"><?php _e('Query Port', 'multiarc'); ?></label></th>
            <td><input name="qport" id="qport" type="number" 
                       value="<?php echo esc_attr($server->qport ?? ''); ?>" min="1" max="65535"></td>
        </tr>

        <tr id="webrcon-row" style="display:none;">
            <th><label for="webrcon_port"><?php _e('Web RCON Port', 'multiarc'); ?></label></th>
            <td>
                <input name="webrcon_port" id="webrcon_port" type="number" 
                       value="<?php echo esc_attr($server->webrcon_port ?? ''); ?>" min="1" max="65535">
            </td>
        </tr>

        <tr id="webrcon-username-row" style="display:none;">
            <th><label for="webrcon_username"><?php _e('Web RCON Username', 'multiarc'); ?></label></th>
            <td>
                <input name="webrcon_username" id="webrcon_username" type="text" 
                       value="<?php echo esc_attr($server->webrcon_username ?? 'Admin'); ?>">
            </td>
        </tr>

        <tr>
            <th><label for="monitor_preset"><?php _e('Monitor Preset', 'multiarc'); ?></label></th>
            <td>
                <select name="monitor_preset" id="monitor_preset">
                    <?php foreach ($presets as $p): ?>
                        <option value="<?php echo esc_attr($p->slug); ?>" 
                                <?php selected($server->monitor_preset ?? 'default', $p->slug); ?>>
                            <?php echo esc_html($p->name); ?>
                            <?php echo $p->is_default ? ' (' . __('Default', 'multiarc') . ')' : ''; ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </td>
        </tr>

        <tr>
            <th><?php _e('Public', 'multiarc'); ?></th>
            <td>
                <label>
                    <input name="is_public" type="checkbox" value="1" 
                           <?php checked($server->is_public ?? 1, 1); ?>>
                    <?php _e('Show on frontend', 'multiarc'); ?>
                </label>
            </td>
        </tr>
    </table>

    <p class="submit">
        <button type="submit" id="save-server-btn" class="button button-primary button-large">
            <?php echo $server_id ? __('Update Server', 'multiarc') : __('Add Server', 'multiarc'); ?>
        </button>
        <button type="button" id="cancel-form" class="button"><?php _e('Cancel', 'multiarc'); ?></button>
    </p>
</form>

<?php if ($server_id): ?>
    <div id="custom-maps-section" style="margin-top:40px;">
        <h3><?php _e('Custom Maps', 'multiarc'); ?></h3>

        <?php if (!empty($custom_maps)): ?>
            <table class="wp-list-table widefat fixed striped">
                <thead>
                    <tr>
                        <th><?php _e('Map', 'multiarc'); ?></th>
                        <th><?php _e('Name', 'multiarc'); ?></th>
                        <th><?php _e('Image', 'multiarc'); ?></th>
                        <th><?php _e('Gametypes', 'multiarc'); ?></th>
                        <th><?php _e('Action', 'multiarc'); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($custom_maps as $m):
                        $img_url = MULTIARC_URL . "images/maps/{$server->game}/{$m->map_filename}.png";
                        $img_path = MULTIARC_PATH . "images/maps/{$server->game}/{$m->map_filename}.png";
                        ?>
                        <tr data-id="<?php echo esc_attr($m->id); ?>">
                            <td><code><?php echo esc_html($m->map_filename); ?></code></td>
                            <td><?php echo esc_html($m->human_name); ?></td>
                            <td>
                                <?php if (file_exists($img_path)): ?>
                                    <img src="<?php echo esc_url($img_url); ?>" width="64" height="64" alt="<?php esc_attr_e('Map preview', 'multiarc'); ?>">
                                <?php else: ?>
                                    <?php _e('—', 'multiarc'); ?>
                                <?php endif; ?>
                            </td>
                            <td><?php echo esc_html($m->allowed_gametypes ?: __('All', 'multiarc')); ?></td>
                            <td><a href="#" class="delete-custom-map" data-id="<?php echo $m->id; ?>"><?php _e('Delete', 'multiarc'); ?></a></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p><?php _e('No custom maps yet.', 'multiarc'); ?></p>
        <?php endif; ?>

        <h4><?php _e('Add Custom Map', 'multiarc'); ?></h4>
        <form id="custom-map-form" enctype="multipart/form-data">
            <input type="hidden" name="action" value="multiarc_save_custom_map">
            <input type="hidden" name="server_id" value="<?php echo $server_id; ?>">
            <input type="hidden" name="game_slug" value="<?php echo esc_attr($server->game); ?>">
            <?php wp_nonce_field('multiarc_ajax_nonce', 'map_nonce'); ?>

            <table class="form-table">
                <tr>
                    <th><?php _e('Filename *', 'multiarc'); ?></th>
                    <td><input name="map_filename" required class="regular-text"></td>
                </tr>
                <tr>
                    <th><?php _e('Name *', 'multiarc'); ?></th>
                    <td><input name="human_name" required class="regular-text"></td>
                </tr>
                <tr>
                    <th><?php _e('Gametypes', 'multiarc'); ?></th>
                    <td>
                        <?php
                        $game_config = @include MULTIARC_PATH . "configs/{$server->game}.php";
                        $gametype_map = $game_config['gametype_map'] ?? [];

                        if (empty($gametype_map)): ?>
                            <p><em><?php _e('No gametypes configured for this game.', 'multiarc'); ?></em></p>
                        <?php else: ?>
                            <fieldset style="border:1px solid #ccc; padding:10px; border-radius:4px;">
                                <legend style="padding:0 5px;"><?php _e('Select supported gametypes (leave empty for all):', 'multiarc'); ?></legend>
                                <div style="display:grid; grid-template-columns:repeat(auto-fill, minmax(150px, 1fr)); gap:10px;">
                                    <?php foreach ($gametype_map as $code => $name): ?>
                                        <label style="display:flex; align-items:center; gap:5px;">
                                            <input type="checkbox" name="allowed_gametypes[]" value="<?php echo esc_attr($code); ?>">
                                            <span><?php echo esc_html($name); ?></span>
                                        </label>
                                    <?php endforeach; ?>
                                </div>
                            </fieldset>
                        <?php endif; ?>
                    </td>
                </tr>
                <tr>
                    <th><?php _e('Image (128×128)', 'multiarc'); ?></th>
                    <td><input type="file" name="map_image" accept="image/*"></td>
                </tr>
            </table>
            <?php submit_button(__('Add Map', 'multiarc'), 'primary', 'map_submit'); ?>
        </form>
    </div>
<?php endif; ?>

<script>
jQuery(document).ready(function($) {
    function toggleTS6Fields() {
        if ($('#game').val() === 'ts6') {
            $('#ts6-apikey-row').show();
            $('#rcon-row').hide();
            $('#qport-row').hide();
            $('#webrcon-row').hide();
            $('#webrcon-username-row').hide();
        } else {
            $('#ts6-apikey-row').hide();
            $('#rcon-row').show();
            // Other fields remain visible for normal games
        }
    }

    $('#game').on('change', toggleTS6Fields);
    toggleTS6Fields(); // run once on load
});
</script>