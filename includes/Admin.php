<?php
/**
 * Admin panel handler for MultiArc plugin.
 *
 * @package MultiArc
 * @since 1.0.0
 */

namespace MultiArc;

/**
 * Admin class for managing servers, maps, and presets.
 *
 * Handles admin menu pages, server management, custom maps, and AJAX endpoints
 * for the MultiArc plugin administration interface.
 *
 * @since 1.0.0
 */
class Admin
{
    /**
     * Initialize admin module.
     *
     * Registers all admin menu pages, scripts, and AJAX endpoints.
     *
     * @since 1.0.0
     * @return void
     */
    public static function init()
    {
        add_action('admin_menu', [__CLASS__, 'add_menu_pages']);
        add_action('admin_enqueue_scripts', [__CLASS__, 'enqueue_scripts']);

        // Server management AJAX
        add_action('wp_ajax_multiarc_get_server_form', [__CLASS__, 'ajax_get_server_form']);
        add_action('wp_ajax_multiarc_save_server_ajax', [__CLASS__, 'ajax_save_server']);
        add_action('wp_ajax_multiarc_delete_server_ajax', [__CLASS__, 'ajax_delete_server']);
        add_action('wp_ajax_multiarc_save_custom_map', [__CLASS__, 'ajax_save_custom_map']);
        add_action('wp_ajax_multiarc_delete_custom_map', [__CLASS__, 'ajax_delete_custom_map']);
        add_action('wp_ajax_multiarc_refresh_server', [__CLASS__, 'ajax_refresh_server']);
        add_action('wp_ajax_nopriv_multiarc_refresh_server', [__CLASS__, 'ajax_refresh_server']);
        add_action('wp_ajax_multiarc_update_server_order', [__CLASS__, 'ajax_update_server_order']);
        
        // Bulk actions
        add_action('wp_ajax_multiarc_bulk_delete_servers', [__CLASS__, 'ajax_bulk_delete_servers']);
        add_action('wp_ajax_multiarc_bulk_toggle_public', [__CLASS__, 'ajax_bulk_toggle_public']);

        // RCON Console handled in separate class
        \MultiArc\RconConsole::init();
    }

    /**
     * Enqueue admin scripts and styles.
     *
     * @since 1.0.0
     * @param string $hook Current admin page hook.
     * @return void
     */
    public static function enqueue_scripts($hook)
    {
        $allowed = ['toplevel_page_multiarc', 'multiarc_page_multiarc-css-editor', 'multiarc_page_multiarc-rcon'];
        if (!in_array($hook, $allowed)) {
            return;
        }

        // Enqueue shared admin CSS
        $css_file = MULTIARC_PATH . 'assets/css/admin.css';
        if (file_exists($css_file)) {
            wp_enqueue_style(
                'multiarc-admin-css',
                MULTIARC_URL . 'assets/css/admin.css',
                [],
                filemtime($css_file)
            );
        }

        // Existing JS (unchanged)
        $js_file = MULTIARC_PATH . 'assets/js/admin.js';
        if (file_exists($js_file)) {
            wp_enqueue_script(
                'multiarc-admin-js',
                MULTIARC_URL . 'assets/js/admin.js',
                ['jquery', 'jquery-ui-sortable'],
                filemtime($js_file),
                true
            );
        }

        wp_localize_script('multiarc-admin-js', 'multiarcAjax', [
            'url' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('multiarc_ajax_nonce'),
            'configs' => \MultiArc\load_all_configs(),
        ]);
    }

    /**
     * Register admin menu pages.
     *
     * @since 1.0.0
     * @return void
     */
    public static function add_menu_pages()
    {
        add_menu_page(
            __('MultiArc', 'multiarc'),
            __('MultiArc', 'multiarc'),
            'manage_options',
            'multiarc',
            [__CLASS__, 'servers_page'],
            'dashicons-cloud-saved'
        );
    }

    /**
     * Render the servers management page.
     *
     * @since 1.0.0
     * @return void
     */
    public static function servers_page()
    {
        global $wpdb;
        
        // Get search and filter parameters
        $search = sanitize_text_field($_GET['search'] ?? '');
        $public_filter = sanitize_text_field($_GET['public_filter'] ?? '');
        $sort_by = sanitize_key($_GET['sort_by'] ?? 'id');
        $sort_order = sanitize_key($_GET['sort_order'] ?? 'asc');
        
        // Validate sort parameters
        $allowed_sorts = ['id', 'game', 'ip', 'public'];
        if (!in_array($sort_by, $allowed_sorts)) {
            $sort_by = 'id';
        }
        if (!in_array(strtolower($sort_order), ['asc', 'desc'])) {
            $sort_order = 'asc';
        }
        
        // Build sort clause
        $sort_clause = match($sort_by) {
            'game' => "s.game {$sort_order}, s.title ASC",
            'ip' => "INET_ATON(s.ip) {$sort_order}, s.port {$sort_order}",
            'public' => "s.is_public {$sort_order}, s.id ASC",
            default => "s.id {$sort_order}",
        };
        
        // Build query with filters
        $query = "
            SELECT s.*, p.name as preset_name
            FROM {$wpdb->prefix}multiarc_servers s
            LEFT JOIN {$wpdb->prefix}multiarc_monitor_presets p
                ON s.monitor_preset COLLATE utf8mb4_unicode_ci = p.slug COLLATE utf8mb4_unicode_ci
            WHERE 1=1
        ";
        
        if ($search) {
            $query .= $wpdb->prepare(" AND (s.title LIKE %s OR s.ip LIKE %s)", '%'.$search.'%', '%'.$search.'%');
        }
        
        if ($public_filter !== '') {
            $public_val = $public_filter ? 1 : 0;
            $query .= $wpdb->prepare(" AND s.is_public = %d", $public_val);
        }
        
        $query .= " ORDER BY {$sort_clause}";
        $servers = $wpdb->get_results($query);
        
        // Group servers by game
        $grouped_servers = [];
        foreach ($servers as $server) {
            if (!isset($grouped_servers[$server->game])) {
                $grouped_servers[$server->game] = [];
            }
            $grouped_servers[$server->game][] = $server;
        }

        // Server order list for display order management
        $order_servers = $wpdb->get_results(
            "SELECT s.*, p.name as preset_name
             FROM {$wpdb->prefix}multiarc_servers s
             LEFT JOIN {$wpdb->prefix}multiarc_monitor_presets p
                 ON s.monitor_preset COLLATE utf8mb4_unicode_ci = p.slug COLLATE utf8mb4_unicode_ci
             ORDER BY s.sort_order ASC, s.id ASC"
        );
        
        // Get game names for display
        $configs = \MultiArc\load_all_configs();
        ?>
        <div class="wrap multiarc-admin-wrap">
            <div class="multiarc-admin-header">
                <h1>
                    <span class="multiarc-title"><?php _e('MultiArc', 'multiarc'); ?></span>
                    <span class="multiarc-subtitle"><?php _e('Classic Server Monitor & RCON', 'multiarc'); ?></span>
                </h1>
                <div class="multiarc-header-actions">
                    <button id="add-server-btn" class="button button-primary button-hero">
                        <span class="dashicons dashicons-plus-alt2" style="vertical-align: middle;"></span>
                        <?php _e('Add New Server', 'multiarc'); ?>
                    </button>
                </div>
            </div>

            <div id="server-form-container" style="display:none; margin:30px 0;"></div>

            <div class="multiarc-card">
                <div class="multiarc-card-header">
                    <h2><?php _e('Your Servers', 'multiarc'); ?></h2>
                    <p class="multiarc-stats">
                        <?php
                        printf(
                            /* translators: %d: number of servers */
                            _n('%d server configured', '%d servers configured', count($servers), 'multiarc'),
                            count($servers)
                        );
                        ?>
                    </p>
                </div>

                <!-- Search & Filter Controls -->
                <div style="padding: 15px; background: #f8f9fa; border-bottom: 1px solid #ddd; display: flex; gap: 10px; align-items: center; flex-wrap: wrap;">
                    <input type="text" id="server-search" placeholder="<?php esc_attr_e('Search servers...', 'multiarc'); ?>" value="<?php echo esc_attr($search); ?>" style="padding: 8px; border: 1px solid #ddd; border-radius: 3px; flex: 1; min-width: 200px;">
                    
                    <select id="server-public-filter" style="padding: 8px; border: 1px solid #ddd; border-radius: 3px;">
                        <option value=""><?php _e('All Servers', 'multiarc'); ?></option>
                        <option value="1" <?php selected($public_filter, '1'); ?>><?php _e('Public Only', 'multiarc'); ?></option>
                        <option value="0" <?php selected($public_filter, '0'); ?>><?php _e('Private Only', 'multiarc'); ?></option>
                    </select>
                    
                    <button class="button" onclick="document.getElementById('server-search').value=''; document.getElementById('server-public-filter').value=''; applyServerFilters();">
                        <?php _e('Reset', 'multiarc'); ?>
                    </button>
                </div>

                <!-- Bulk Actions Toolbar -->
                <div id="bulk-actions-toolbar" style="padding: 10px; background: #fff3cd; border-bottom: 1px solid #ffc107; display: none; align-items: center; gap: 10px;">
                    <select id="bulk-action-select" style="padding: 5px; border: 1px solid #ddd; border-radius: 3px;">
                        <option value=""><?php _e('Bulk Actions', 'multiarc'); ?></option>
                        <option value="delete"><?php _e('Delete Selected', 'multiarc'); ?></option>
                        <option value="enable-public"><?php _e('Enable Public', 'multiarc'); ?></option>
                        <option value="disable-public"><?php _e('Disable Public', 'multiarc'); ?></option>
                    </select>
                    <button class="button" onclick="applyBulkAction();"><?php _e('Apply', 'multiarc'); ?></button>
                    <span id="selected-count" style="margin-left: auto; color: #666;"></span>
                </div>

                <div class="multiarc-table-container">
                    <?php if (empty($grouped_servers)): ?>
                        <div style="text-align: center; padding: 60px; color: #666;">
                            <div style="font-size: 48px; opacity: 0.3; margin-bottom: 20px;">📡</div>
                            <h3><?php _e('No servers configured yet', 'multiarc'); ?></h3>
                            <p><?php _e('Click "Add New Server" to get started!', 'multiarc'); ?></p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($grouped_servers as $game_slug => $game_servers): ?>
                            <div style="margin-bottom: 30px;">
                                <h3 style="padding: 15px; background: #f1f1f1; margin: 0; border-left: 4px solid #0073aa;">
                                    <?php echo esc_html($configs[$game_slug]['general']['game_name'] ?? ucfirst($game_slug)); ?>
                                    <span style="color: #666; font-size: 0.9em;">
                                        (<?php
                                        printf(
                                            /* translators: %d: number of servers in this game */
                                            _n('%d server', '%d servers', count($game_servers), 'multiarc'),
                                            count($game_servers)
                                        );
                                        ?>)
                                    </span>
                                </h3>
                                <table class="wp-list-table widefat fixed striped multiarc-table">
                                    <thead>
                                        <tr>
                                            <th style="width:40px;text-align: center;"><input type="checkbox" class="select-game-servers" data-game="<?php echo esc_attr($game_slug); ?>" title="<?php esc_attr_e('Select all in this game', 'multiarc'); ?>"></th>
                                            <th style="width:60px;text-align: center;"><a href="#" class="sort-header" data-sort="id" style="text-decoration: none; color: inherit;"><strong><?php _e('ID', 'multiarc'); ?></strong> <?php echo $sort_by === 'id' ? '<span style="color: #0073aa;">' . ($sort_order === 'asc' ? '↑' : '↓') . '</span>' : ''; ?></a></th>
                                            <th style="text-align: center;"><?php _e('Title', 'multiarc'); ?></th>
                                            <th style="text-align: center;"><a href="#" class="sort-header" data-sort="ip" style="text-decoration: none; color: inherit;"><?php _e('IP:Port', 'multiarc'); ?> <?php echo $sort_by === 'ip' ? '<span style="color: #0073aa;">' . ($sort_order === 'asc' ? '↑' : '↓') . '</span>' : ''; ?></a></th>
                                            <th style="text-align: center;"><?php _e('Preset', 'multiarc'); ?></th>
                                            <th style="text-align: center;"><a href="#" class="sort-header" data-sort="public" style="text-decoration: none; color: inherit;"><?php _e('Public', 'multiarc'); ?> <?php echo $sort_by === 'public' ? '<span style="color: #0073aa;">' . ($sort_order === 'asc' ? '↑' : '↓') . '</span>' : ''; ?></a></th>
                                            <th style="width:140px;text-align: center;"><?php _e('Actions', 'multiarc'); ?></th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($game_servers as $s): ?>
                                            <tr data-id="<?php echo esc_attr($s->id); ?>" class="server-row">
                                                <td style="text-align: center;"><input type="checkbox" class="server-checkbox" value="<?php echo esc_attr($s->id); ?>"></td>
                                                <td><code class="multiarc-id"><?php echo esc_html($s->id); ?></code></td>
                                                <td><strong><?php echo esc_html($s->title); ?></strong></td>
                                                <td><code><?php echo esc_html("{$s->ip}:{$s->port}"); ?></code></td>
                                                <td><?php echo esc_html($s->preset_name ?? __('Default', 'multiarc')); ?></td>
                                                <td>
                                                    <span class="multiarc-status-badge <?php echo $s->is_public ? 'status-yes' : 'status-no'; ?>">
                                                        <?php echo $s->is_public ? __('Yes', 'multiarc') : __('No', 'multiarc'); ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <a href="#" class="button button-small edit-server" data-id="<?php echo $s->id; ?>"><?php _e('Edit', 'multiarc'); ?></a>
                                                    <a href="#" class="button button-small button-link-delete delete-server" data-id="<?php echo $s->id; ?>"><?php _e('Delete', 'multiarc'); ?></a>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>

            <?php if (!empty($order_servers)): ?>
                <div class="multiarc-card" style="margin-top: 30px;">
                    <div class="multiarc-card-header">
                        <h2><?php _e('Reorder Display Order', 'multiarc'); ?></h2>
                        <p><?php _e('Drag servers to set the display order for the [multiarc] shortcode. The top server will appear first.', 'multiarc'); ?></p>
                    </div>
                    <div class="multiarc-table-container">
                        <table class="wp-list-table widefat fixed striped multiarc-table" id="reorder-servers-table">
                            <thead>
                                <tr>
                                    <th style="width: 40px; text-align: center;"><span class="dashicons dashicons-move"></span></th>
                                    <th><?php _e('Title', 'multiarc'); ?></th>
                                    <th><?php _e('Server', 'multiarc'); ?></th>
                                    <th><?php _e('Preset', 'multiarc'); ?></th>
                                    <th><?php _e('Public', 'multiarc'); ?></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($order_servers as $s): ?>
                                    <tr data-server-id="<?php echo esc_attr($s->id); ?>" class="reorder-row">
                                        <td class="drag-handle" style="cursor: move; text-align: center;">☰</td>
                                        <td><strong><?php echo esc_html($s->title); ?></strong></td>
                                        <td><code><?php echo esc_html("{$s->ip}:{$s->port}"); ?></code></td>
                                        <td><?php echo esc_html($s->preset_name ?? __('Default', 'multiarc')); ?></td>
                                        <td>
                                            <span class="multiarc-status-badge <?php echo $s->is_public ? 'status-yes' : 'status-no'; ?>">
                                                <?php echo $s->is_public ? __('Yes', 'multiarc') : __('No', 'multiarc'); ?>
                                            </span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                        <div style="padding: 15px 0; text-align: right;">
                            <button id="save-server-order" class="button button-primary"><?php _e('Save Display Order', 'multiarc'); ?></button>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

            <div class="multiarc-info-card">
                <h3><?php _e('📋 Shortcode Usage', 'multiarc'); ?></h3>
                <div class="multiarc-shortcode-examples" style="display: grid; grid-template-columns: 1fr 1fr; gap: 30px; margin-bottom: 30px;">
                    <div>
                        <h4 style="margin-top: 0; color: #0073aa;"><?php _e('All public servers', 'multiarc'); ?></h4>
                        <p><strong><?php _e('Display all servers:', 'multiarc'); ?></strong></p>
                        <code class="multiarc-code-block">[multiarc]</code>
                        <p class="multiarc-help-text"><?php _e('Shows all public servers in the default layout', 'multiarc'); ?></p>
                    </div>

                    <div>
                        <h4 style="margin-top: 0; color: #0073aa;"><?php _e('Single server by ID', 'multiarc'); ?></h4>
                        <p><strong><?php _e('Show specific server:', 'multiarc'); ?></strong></p>
                        <code class="multiarc-code-block">[multiarc id="123"]</code>
                        <p class="multiarc-help-text"><?php _e('Replace 123 with the ID from the table above', 'multiarc'); ?></p>
                    </div>

                    <div>
                        <h4 style="margin-top: 0; color: #0073aa;"><?php _e('Multi-column layout', 'multiarc'); ?></h4>
                        <p><strong><?php _e('Grid display:', 'multiarc'); ?></strong></p>
                        <code class="multiarc-code-block">[multiarc columns="3"]</code>
                        <p class="multiarc-help-text"><?php _e('Display servers in a grid with up to 6 columns', 'multiarc'); ?></p>
                    </div>

                    <div>
                        <h4 style="margin-top: 0; color: #0073aa;"><?php _e('Lazy loading', 'multiarc'); ?></h4>
                        <p><strong><?php _e('Faster page load:', 'multiarc'); ?></strong></p>
                        <code class="multiarc-code-block">[multiarc lazy="1"]</code>
                        <p class="multiarc-help-text"><?php _e('Load monitors without querying servers first, then update asynchronously', 'multiarc'); ?></p>
                    </div>
                </div>

                <div style="border-top: 2px solid #f1f1f1; padding-top: 20px;">
                    <h4 style="margin-top: 0; color: #0073aa;"><?php _e('RCON Console', 'multiarc'); ?></h4>
                    <p><strong><?php _e('Web RCON console (admin only):', 'multiarc'); ?></strong></p>
                    <code class="multiarc-code-block">[multiarc_rcon]</code>
                    <p class="multiarc-help-text"><?php _e('Display interactive web console for executing RCON commands. Only visible to administrators.', 'multiarc'); ?></p>
                </div>

                <div class="multiarc-info-note" style="margin-top: 20px; padding: 15px; background: #f1f1f1; border-left: 4px solid #007cba;">
                    <h4><?php _e('💡 Custom Maps & Server Configuration', 'multiarc'); ?></h4>
                    <p><?php _e('After adding a server, you can enhance it by editing the server to add custom map names, configure RCON settings, and more. Click the "Edit" button next to any server above to access these options.', 'multiarc'); ?></p>
                </div>
            </div>
        </div>

        <?php
    }

    public static function ajax_get_server_form()
    {
        check_ajax_referer('multiarc_ajax_nonce', 'nonce');

        $server_id = intval($_POST['id'] ?? 0);
        global $wpdb;

        $server = $server_id ? $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}multiarc_servers WHERE id = %d",
            $server_id
        )) : null;

        $games = [];
        foreach (glob(MULTIARC_PATH . 'configs/*.php') as $file) {
            $config = include $file;
            if (isset($config['general']['game_name'])) {
                $slug = pathinfo($file, PATHINFO_FILENAME);
                $games[$slug] = $config['general']['game_name'];
            }
        }

        $presets = $wpdb->get_results("SELECT slug, name, is_default FROM {$wpdb->prefix}multiarc_monitor_presets ORDER BY is_default DESC, name");

        $custom_maps = $server_id ? $wpdb->get_results($wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}multiarc_custom_maps WHERE server_id = %d ORDER BY human_name",
            $server_id
        )) : [];

        extract([
            'server' => $server,
            'server_id' => $server_id,
            'games' => $games,
            'presets' => $presets,
            'custom_maps' => $custom_maps,
        ]);

        ob_start();
        include MULTIARC_PATH . 'templates/admin-server-form.php';
        wp_send_json_success(ob_get_clean());
    }

    public static function ajax_save_server()
    {
        check_ajax_referer('multiarc_ajax_nonce', 'nonce');

        if (!current_user_can('manage_options')) {
            wp_send_json_error(['message' => __('Permission denied', 'multiarc')]);
        }

        global $wpdb;
        $table = $wpdb->prefix . 'multiarc_servers';

        $title            = sanitize_text_field($_POST['title'] ?? '');
        $game             = sanitize_key($_POST['game'] ?? '');
        $raw_address      = trim($_POST['ip'] ?? '');
        $port             = intval($_POST['port'] ?? 0);
        $qport            = !empty($_POST['qport']) ? intval($_POST['qport']) : null;
        $rcon             = sanitize_text_field($_POST['rcon_password'] ?? '');
        
        $webrcon_port     = !empty($_POST['webrcon_port']) ? intval($_POST['webrcon_port']) : null;
        $webrcon_username = sanitize_text_field($_POST['webrcon_username'] ?? 'Admin');
        $apikey           = sanitize_text_field($_POST['apikey'] ?? '');   // TS6 support

        $address_details = \MultiArc\parse_host_and_port($raw_address);
        $address = trim($address_details['host']);
        if ($port < 1 && !empty($address_details['port'])) {
            $port = $address_details['port'];
        }

        $preset           = sanitize_key($_POST['monitor_preset'] ?? 'default');

        if (empty($title)) {
            wp_send_json_error(['message' => __('Server title is required', 'multiarc')]);
        }

        $valid_games = array_keys(\MultiArc\load_all_configs());
        if (!in_array($game, $valid_games)) {
            wp_send_json_error(['message' => __('Invalid game selected', 'multiarc')]);
        }

        if (empty($address)) {
            wp_send_json_error(['message' => __('Server address is required', 'multiarc')]);
        }

        if ($port < 1 || $port > 65535) {
            wp_send_json_error(['message' => __('Port must be between 1 and 65535', 'multiarc')]);
        }

        if ($webrcon_port !== null && ($webrcon_port < 1 || $webrcon_port > 65535)) {
            wp_send_json_error(['message' => __('Web RCON port must be between 1 and 65535', 'multiarc')]);
        }

        $preset_exists = $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM {$wpdb->prefix}multiarc_monitor_presets WHERE slug = %s",
            $preset
        ));
        if (!$preset_exists) {
            $preset = 'default';
        }

        $data = [
            'title'            => $title,
            'game'             => $game,
            'ip'               => $address,
            'port'             => $port,
            'qport'            => $qport,
            'rcon_password'    => $rcon,
            'webrcon_port'     => $webrcon_port,
            'webrcon_username' => $webrcon_username,
            'apikey'           => $apikey,                    // Saved for TS6 servers
            'monitor_preset'   => $preset,
            'is_public'        => isset($_POST['is_public']) ? 1 : 0,
        ];

        $id = !empty($_POST['id']) ? intval($_POST['id']) : 0;

        if ($id) {
            $result = $wpdb->update($table, $data, ['id' => $id]);
        } else {
            $max_order = (int) $wpdb->get_var("SELECT MAX(sort_order) FROM {$table}");
            $data['sort_order'] = $max_order + 1;
            $result = $wpdb->insert($table, $data);
        }

        if ($result === false) {
            wp_send_json_error(['message' => __('Database error: ' . $wpdb->last_error, 'multiarc')]);
        }

        wp_send_json_success(['message' => __('Server saved successfully', 'multiarc')]);
    }

    public static function ajax_update_server_order()
    {
        check_ajax_referer('multiarc_ajax_nonce', 'nonce');

        if (!current_user_can('manage_options')) {
            wp_send_json_error(['message' => __('Permission denied', 'multiarc')]);
        }

        $order = [];
        if (!empty($_POST['order'])) {
            if (is_array($_POST['order'])) {
                $order = array_map('intval', $_POST['order']);
            } else {
                $order = array_filter(array_map('intval', explode(',', sanitize_text_field((string) $_POST['order']))));
            }
        }

        if (empty($order)) {
            wp_send_json_error(['message' => __('Invalid order payload', 'multiarc')]);
        }

        global $wpdb;
        $table = $wpdb->prefix . 'multiarc_servers';
        $position = 1;

        foreach ($order as $server_id) {
            $wpdb->update($table, ['sort_order' => $position], ['id' => $server_id]);
            $position++;
        }

        wp_send_json_success(['message' => __('Display order updated successfully', 'multiarc')]);
    }

    public static function ajax_delete_server()
    {
        check_ajax_referer('multiarc_ajax_nonce', 'nonce');

        global $wpdb;
        $id = intval($_POST['id']);
        $wpdb->delete($wpdb->prefix . 'multiarc_servers', ['id' => $id]);
        $wpdb->delete($wpdb->prefix . 'multiarc_custom_maps', ['server_id' => $id]);

        wp_send_json_success();
    }

    public static function ajax_save_custom_map()
    {
        check_ajax_referer('multiarc_ajax_nonce', 'map_nonce');

        if (!current_user_can('manage_options')) {
            wp_send_json_error(['message' => __('Permission denied', 'multiarc')]);
        }

        $server_id = intval($_POST['server_id']);
        $game_slug = sanitize_key($_POST['game_slug']);
        $raw_map = sanitize_text_field($_POST['map_filename']);
        $human_name = sanitize_text_field($_POST['human_name']);

        if (empty($raw_map) || empty($human_name)) {
            wp_send_json_error(['message' => __('Map filename and name required', 'multiarc')]);
        }

        $config = include MULTIARC_PATH . "configs/{$game_slug}.php";
        if (!empty($config['map_format']['require_slash_path'])) {
            if (!preg_match($config['map_format']['validation_pattern'], $raw_map)) {
                wp_send_json_error(['message' => $config['map_format']['error_message'] ?? __('Invalid map format. Use folder/mapname (e.g., dm/mohdm1)', 'multiarc')]);
            }
        }

        $normalized_map = \MultiArc\normalize_map_filename($raw_map);

        $allowed_gametypes = '';
        if (!empty($_POST['allowed_gametypes']) && is_array($_POST['allowed_gametypes'])) {
            $gametypes = array_map('sanitize_key', $_POST['allowed_gametypes']);
            $allowed_gametypes = implode(',', $gametypes);
        }

        global $wpdb;

        if (isset($_FILES['map_image']) && $_FILES['map_image']['error'] === UPLOAD_ERR_OK) {
            $file_type = wp_check_filetype($_FILES['map_image']['name']);
            if (!in_array($file_type['type'], ['image/png', 'image/jpeg', 'image/gif'])) {
                wp_send_json_error(['message' => __('Invalid image type', 'multiarc')]);
            }
            if ($_FILES['map_image']['size'] > 2 * 1024 * 1024) {
                wp_send_json_error(['message' => __('Image too large', 'multiarc')]);
            }

            $upload_dir = MULTIARC_PATH . 'images/maps/';
            $game_dir = $upload_dir . $game_slug . '/';
            wp_mkdir_p($game_dir);

            $temp_file = $_FILES['map_image']['tmp_name'];
            $dest_file = $game_dir . $normalized_map . '.png';

            $save_error = null;
            $editor = wp_get_image_editor($temp_file);
            if (!is_wp_error($editor)) {
                $size = $editor->get_size();
                if ($size && !empty($size['width']) && !empty($size['height'])) {
                    $width = $size['width'];
                    $height = $size['height'];
                    $side = min($width, $height);
                    $crop_x = floor(($width - $side) / 2);
                    $crop_y = floor(($height - $side) / 2);

                    $cropped = $editor->crop($crop_x, $crop_y, $side, $side, 192, 192);
                    if (is_wp_error($cropped)) {
                        $save_error = $cropped->get_error_message();
                    }
                } else {
                    $resize = $editor->resize(192, 192, true);
                    if (is_wp_error($resize)) {
                        $save_error = $resize->get_error_message();
                    }
                }

                if (empty($save_error)) {
                    $saved = $editor->save($dest_file);
                    if (is_wp_error($saved)) {
                        $save_error = $saved->get_error_message();
                    }
                }
            } else {
                $save_error = $editor->get_error_message();
            }

            if (!empty($save_error)) {
                $image_text = file_get_contents($temp_file);
                $image = $image_text ? imagecreatefromstring($image_text) : false;
                if ($image !== false) {
                    $width = imagesx($image);
                    $height = imagesy($image);
                    $side = min($width, $height);
                    $crop_x = (int) floor(($width - $side) / 2);
                    $crop_y = (int) floor(($height - $side) / 2);
                    $new_image = imagecreatetruecolor(192, 192);
                    imagealphablending($new_image, false);
                    imagesavealpha($new_image, true);
                    imagecopyresampled(
                        $new_image,
                        $image,
                        0,
                        0,
                        $crop_x,
                        $crop_y,
                        192,
                        192,
                        $side,
                        $side
                    );
                    if (!imagepng($new_image, $dest_file)) {
                        wp_send_json_error(['message' => __('Unable to save map image', 'multiarc')]);
                    }
                    imagedestroy($image);
                    imagedestroy($new_image);
                } elseif ($file_type['type'] === 'image/png' && move_uploaded_file($temp_file, $dest_file)) {
                    // preserve original PNG
                } else {
                    wp_send_json_error(['message' => __('Unable to process the uploaded image', 'multiarc')]);
                }
            }
        }

        $result = $wpdb->replace("{$wpdb->prefix}multiarc_custom_maps", [
            'server_id' => $server_id,
            'game_slug' => $game_slug,
            'map_filename' => $normalized_map,
            'human_name' => $human_name,
            'allowed_gametypes' => $allowed_gametypes ?: null,
        ]);

        if ($result === false) {
            wp_send_json_error(['message' => __('Database error', 'multiarc')]);
        }

        wp_send_json_success(['message' => __('Custom map saved!', 'multiarc')]);
    }

    public static function ajax_delete_custom_map()
    {
        check_ajax_referer('multiarc_ajax_nonce', 'nonce');

        $map_id = intval($_POST['id']);
        global $wpdb;

        $map = $wpdb->get_row($wpdb->prepare(
            "SELECT game_slug, map_filename FROM {$wpdb->prefix}multiarc_custom_maps WHERE id = %d",
            $map_id
        ));

        if ($map) {
            $image_path = MULTIARC_PATH . "images/maps/{$map->game_slug}/{$map->map_filename}.png";
            if (file_exists($image_path)) {
                @unlink($image_path);
            }
        }

        $wpdb->delete("{$wpdb->prefix}multiarc_custom_maps", ['id' => $map_id]);

        wp_send_json_success();
    }

    public static function ajax_refresh_server()
    {
        check_ajax_referer('multiarc_refresh', 'nonce');

        $ids = [];
        if (!empty($_POST['ids'])) {
            if (is_array($_POST['ids'])) {
                $ids = array_map('intval', $_POST['ids']);
            } else {
                $ids = array_filter(array_map('intval', explode(',', sanitize_text_field((string) $_POST['ids']))));
            }
        } elseif (!empty($_POST['id'])) {
            $ids = [intval($_POST['id'])];
        }

        if (empty($ids)) {
            wp_send_json_error(__('Invalid server ID', 'multiarc'));
        }

        global $wpdb;
        $placeholders = implode(',', array_fill(0, count($ids), '%d'));
        $servers = $wpdb->get_results($wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}multiarc_servers WHERE id IN ($placeholders) AND is_public = 1",
            ...$ids
        ));

        if (empty($servers)) {
            wp_send_json_error(__('Server not found or not public', 'multiarc'));
        }

        $html = [];
        foreach ($servers as $server) {
            ob_start();
            \MultiArc\Monitor::render_single_server($server);
            $html[$server->id] = ob_get_clean();
        }

        wp_send_json_success(['servers' => $html]);
    }

    public static function ajax_bulk_delete_servers()
    {
        check_ajax_referer('multiarc_ajax_nonce', 'nonce');

        if (!current_user_can('manage_options')) {
            wp_send_json_error(['message' => __('Permission denied', 'multiarc')]);
        }

        $server_ids = array_map('intval', (array) $_POST['server_ids'] ?? []);
        if (empty($server_ids)) {
            wp_send_json_error(['message' => __('No servers selected', 'multiarc')]);
        }

        global $wpdb;
        $placeholders = implode(',', array_fill(0, count($server_ids), '%d'));
        
        $wpdb->query($wpdb->prepare(
            "DELETE FROM {$wpdb->prefix}multiarc_servers WHERE id IN ({$placeholders})",
            ...$server_ids
        ));
        
        $wpdb->query($wpdb->prepare(
            "DELETE FROM {$wpdb->prefix}multiarc_custom_maps WHERE server_id IN ({$placeholders})",
            ...$server_ids
        ));

        wp_send_json_success([
            'message' => sprintf(
                _n('%d server deleted successfully', '%d servers deleted successfully', count($server_ids), 'multiarc'),
                count($server_ids)
            )
        ]);
    }

    public static function ajax_bulk_toggle_public()
    {
        check_ajax_referer('multiarc_ajax_nonce', 'nonce');

        if (!current_user_can('manage_options')) {
            wp_send_json_error(['message' => __('Permission denied', 'multiarc')]);
        }

        $server_ids = array_map('intval', (array) $_POST['server_ids'] ?? []);
        $status = intval($_POST['status'] ?? 0);
        
        if (empty($server_ids)) {
            wp_send_json_error(['message' => __('No servers selected', 'multiarc')]);
        }

        global $wpdb;
        $placeholders = implode(',', array_fill(0, count($server_ids), '%d'));
        
        $wpdb->query($wpdb->prepare(
            "UPDATE {$wpdb->prefix}multiarc_servers SET is_public = %d WHERE id IN ({$placeholders})",
            $status,
            ...$server_ids
        ));

        $status_text = $status ? __('enabled as public', 'multiarc') : __('disabled as public', 'multiarc');
        wp_send_json_success([
            'message' => sprintf(
                _n('%1$d server %2$s', '%1$d servers %2$s', count($server_ids), 'multiarc'),
                count($server_ids),
                $status_text
            )
        ]);
    }
}