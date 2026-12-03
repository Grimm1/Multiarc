<?php
/**
 * CSS editor for monitor presets.
 *
 * @package MultiArc
 * @since 1.0.0
 */

namespace MultiArc;

/**
 * CssEditor class for managing monitor preset CSS styling.
 *
 * Provides admin interface for editing and creating monitor display presets
 * with live preview functionality and color/style controls.
 *
 * @since 1.0.0
 */
class CssEditor
{
    /**
     * Initialize CSS editor module.
     *
     * Registers admin menu page, scripts, and form handling.
     *
     * @since 1.0.0
     * @return void
     */
    public static function init()
    {
        add_action('admin_menu', [__CLASS__, 'add_page']);
        add_action('admin_enqueue_scripts', [__CLASS__, 'enqueue_scripts']);
        add_action('admin_post_multiarc_save_css_preset', [__CLASS__, 'save_preset']);
    }

    /**
     * Add CSS editor submenu page.
     *
     * @since 1.0.0
     * @return void
     */
    public static function add_page()
    {
        add_submenu_page(
            'multiarc',
            __('CSS Presets Editor', 'multiarc'), // Page title
            __('CSS Editor', 'multiarc'),         // Menu title
            'manage_options',
            'multiarc-css-editor',
            [__CLASS__, 'page']
        );
    }

    /**
     * Enqueue CSS editor scripts and styles.
     *
     * Loads jQuery UI, color picker, and custom editor JavaScript.
     *
     * @since 1.0.0
     * @param string $hook Current admin page hook.
     * @return void
     */
    public static function enqueue_scripts($hook)
    {
        if ($hook !== 'multiarc_page_multiarc-css-editor') {
            return;
        }

        wp_enqueue_style('wp-color-picker');
        wp_enqueue_script('wp-color-picker');
        wp_enqueue_script('jquery-ui-slider');
        wp_enqueue_style('jquery-ui', 'https://code.jquery.com/ui/1.13.2/themes/smoothness/jquery-ui.css');

        $base_css = MULTIARC_PATH . 'assets/css/monitor-base.css';
        if (file_exists($base_css)) {
            wp_enqueue_style(
                'multiarc-monitor-base-css',
                MULTIARC_URL . 'assets/css/monitor-base.css',
                [],
                filemtime($base_css)
            );
        }

        wp_add_inline_script('jquery-ui-slider', '
        jQuery(function($) {
            function initSlider(sliderId, inputId, min, max, step = 1) {
                const $input = $("#" + inputId);
                const val = parseInt($input.val()) || min;

                $("#" + sliderId).slider({
                    range: "min",
                    min: min,
                    max: max,
                    value: val,
                    step: step,
                    slide: function(event, ui) {
                        $input.val(ui.value);
                        updatePreview();
                    }
                });
            }

            // Initialise all sliders
            initSlider("monitor-width-slider", "monitor_width", 200, 800, 10);
            initSlider("border-size-slider", "border_size", 0, 20);
            initSlider("font-size-slider", "font_size", 10, 32);
            initSlider("header-font-size-slider", "header_font_size", 12, 40);
            initSlider("map-font-size-slider", "map_font_size", 10, 28);
            initSlider("mode-font-size-slider", "mode_font_size", 10, 24);
            initSlider("game-name-font-size-slider", "game_name_font_size", 10, 24);
            initSlider("players-header-font-size-slider", "players_header_font_size", 12, 28);
            initSlider("padding-slider", "padding_size", 0, 50, 5);
            initSlider("border-radius-slider", "border_radius", 0, 30);
            initSlider("map-band-padding-slider", "map_band_padding", 0, 50, 5);
            initSlider("map-band-top-border-slider", "map_band_top_border", 0, 10);
            initSlider("map-band-bottom-border-slider", "map_band_bottom_border", 0, 10);

            $(".color-picker").wpColorPicker({
                change: function() { setTimeout(updatePreview, 100); },
                clear: function() { updatePreview(); }
            });

            $("input").on("input change blur", function() {
                updatePreview();
            });

            function updatePreview() {
                const slug = $("#preview-slug").val() || "preview";
                const css = generateCss(slug);
                $("#multiarc-preview-style").html(css);
            }

            function generateCss(slug) {
                const width = $("#monitor_width").val() + "px";
                const bg = $("#background_color").val();
                const borderColor = $("#border_color").val();
                const borderSize = $("#border_size").val() + "px";
                const text = $("#text_color").val();
                const fontSize = $("#font_size").val() + "px";
                const headerSize = $("#header_font_size").val() + "px";
                const mapSize = $("#map_font_size").val() + "px";
                const modeSize = $("#mode_font_size").val() + "px";
                const gameNameSize = $("#game_name_font_size").val() + "px";
                const gameNameColor = $("#game_name_color").val();
                const playersHeaderSize = $("#players_header_font_size").val() + "px";
                const playersHeaderColor = $("#players_header_color").val();
                const padding = $("#padding_size").val() + "px";
                const radius = $("#border_radius").val() + "px";
                const onlineBg = $("#online_bg").val();
                const onlineText = $("#online_text").val();
                const offlineBg = $("#offline_bg").val();
                const offlineText = $("#offline_text").val();
                const headerText = $("#header_text_color").val();
                const tableHeader = $("#table_header_color").val();
                const hoverBg = $("#hover_bg").val();
                const mapBandBg = $("#map_band_bg").val();
                const mapBandPadding = $("#map_band_padding").val() + "px";
                const mapBandTop = $("#map_band_top_border").val() + "px";
                const mapBandTopColor = $("#map_band_top_border_color").val();
                const mapBandBottom = $("#map_band_bottom_border").val() + "px";
                const mapBandBottomColor = $("#map_band_bottom_border_color").val();

                return `
.multiarc-preset-${slug} {
    width: ${width};
    margin: 0 auto;
}
.multiarc-preset-${slug} .multiarc-server {
    background: ${bg};
    color: ${text};
    padding: ${padding};
    border: ${borderSize} solid ${borderColor};
    border-radius: ${radius};
    font-size: ${fontSize};
}
.multiarc-preset-${slug} .multiarc-header h3 {
    color: ${headerText};
    font-size: ${headerSize};
}
.multiarc-preset-${slug} .multiarc-game-name {
    color: ${gameNameColor};
    font-size: ${gameNameSize};
}
.multiarc-preset-${slug} .multiarc-players h4 {
    color: ${playersHeaderColor};
    font-size: ${playersHeaderSize};
}
.multiarc-preset-${slug} .multiarc-status.online  {
    background: ${onlineBg};
    color: ${onlineText};
}
.multiarc-preset-${slug} .multiarc-status.offline {
    background: ${offlineBg};
    color: ${offlineText};
}
.multiarc-preset-${slug} .multiarc-server-info p {
    font-size: ${mapSize};
}
.multiarc-preset-${slug} .multiarc-server-info p strong:first-child + br + strong {
    font-size: ${modeSize};
}
.multiarc-preset-${slug} .multiarc-players-table th {
    color: ${tableHeader};
}
.multiarc-preset-${slug} .multiarc-players-table tbody tr:hover {
    background: ${hoverBg};
}
.multiarc-preset-${slug} .multiarc-map-wrapper {
    background: ${mapBandBg};
    padding: ${mapBandPadding} 0 !important;
    margin: 0 calc(-1 * ${padding}) !important;
    border-top: ${mapBandTop} solid ${mapBandTopColor};
    border-bottom: ${mapBandBottom} solid ${mapBandBottomColor};
    width: calc(100% + 2 * ${padding}) !important;
    box-sizing: border-box;
}
.multiarc-preset-${slug} .multiarc-map-image {
    max-width: 100%;
    height: auto;
    display: block;
    margin: 0 auto;
    border-radius: calc(${radius} / 2);
}
                `;
            }

            // Initial preview
            updatePreview();

            // Update preview when slug changes
            $("#preset_slug").on("input", function() {
                let slug = $(this).val().toLowerCase().replace(/[^a-z0-9\-_]/g, "");
                if (!slug) slug = "preview";
                $("#preview-slug").val(slug);
                $(".multiarc-preview-card .multiarc-preset-test")
                    .removeClass()
                    .addClass("multiarc-preset-test multiarc-preset-" + slug);
                updatePreview();
            });
        });
        ');
    }

    /**
     * Render CSS editor page.
     *
     * Displays editor interface with form for creating and editing monitor presets.
     *
     * @since 1.0.0
     * @return void Outputs HTML directly.
     */
    public static function page()
    {
        global $wpdb;
        $presets = $wpdb->get_results("SELECT * FROM {$wpdb->prefix}multiarc_monitor_presets ORDER BY is_default DESC, name");

        $preset_id = isset($_GET['edit']) ? intval($_GET['edit']) : 0;
        $preset = $preset_id ? $wpdb->get_row($wpdb->prepare("SELECT * FROM {$wpdb->prefix}multiarc_monitor_presets WHERE id = %d", $preset_id)) : null;

        $defaults = [
            'background_color' => '#111',
            'border_color' => '#444',
            'border_size' => 2,
            'text_color' => '#eee',
            'font_size' => 16,
            'header_font_size' => 24,
            'map_font_size' => 18,
            'mode_font_size' => 16,
            'game_name_font_size' => 15,
            'game_name_color' => '#0dd',
            'players_header_font_size' => 16,
            'players_header_color' => '#0dd',
            'padding_size' => 20,
            'border_radius' => 12,
            'monitor_width' => 280,
            'online_bg' => '#0f0',
            'online_text' => '#000',
            'offline_bg' => '#c00',
            'offline_text' => '#fff',
            'header_text_color' => '#0f0',
            'table_header_color' => '#0dd',
            'hover_bg' => 'rgba(255,255,255,0.08)',
            'map_band_bg' => '#222',
            'map_band_padding' => 15,
            'map_band_top_border' => 2,
            'map_band_top_border_color' => '#444',
            'map_band_bottom_border' => 2,
            'map_band_bottom_border_color' => '#444',
        ];

        if ($preset && !empty($preset->css)) {
            $css = $preset->css;

            // Existing parsing...
            if (preg_match('/width:\s*(\d+)px;/is', $css, $m)) $defaults['monitor_width'] = intval($m[1]);
            if (preg_match('/\.multiarc-server\s*\{[^}]*background:\s*([^;\}]+);/is', $css, $m)) $defaults['background_color'] = trim($m[1]);
            if (preg_match('/\.multiarc-server\s*\{[^}]*border:\s*(\d+)px\s+solid\s+([^;\}]+);/is', $css, $m)) {
                $defaults['border_size'] = intval($m[1]);
                $defaults['border_color'] = trim($m[2]);
            }
            if (preg_match('/\.multiarc-server\s*\{[^}]*color:\s*([^;\}]+);/is', $css, $m)) $defaults['text_color'] = trim($m[1]);
            if (preg_match('/\.multiarc-server\s*\{[^}]*font-size:\s*(\d+)px;/is', $css, $m)) $defaults['font_size'] = intval($m[1]);
            if (preg_match('/\.multiarc-header h3\s*\{[^}]*font-size:\s*(\d+)px/is', $css, $m)) $defaults['header_font_size'] = intval($m[1]);
            if (preg_match('/\.multiarc-server-info p\s*\{[^}]*font-size:\s*(\d+)px/is', $css, $m)) $defaults['map_font_size'] = intval($m[1]);
            if (preg_match('/strong:first-child \+ br \+ strong\s*\{[^}]*font-size:\s*(\d+)px/is', $css, $m)) $defaults['mode_font_size'] = intval($m[1]);
            if (preg_match('/\.multiarc-server\s*\{[^}]*padding:\s*(\d+)px;/is', $css, $m)) $defaults['padding_size'] = intval($m[1]);
            if (preg_match('/\.multiarc-server\s*\{[^}]*border-radius:\s*(\d+)px;/is', $css, $m)) $defaults['border_radius'] = intval($m[1]);
            if (preg_match('/\.online\s*\{[^}]*background:\s*([^;\}]+);/is', $css, $m)) $defaults['online_bg'] = trim($m[1]);
            if (preg_match('/\.online\s*\{[^}]*color:\s*([^;\}]+);/is', $css, $m)) $defaults['online_text'] = trim($m[1]);
            if (preg_match('/\.offline\s*\{[^}]*background:\s*([^;\}]+);/is', $css, $m)) $defaults['offline_bg'] = trim($m[1]);
            if (preg_match('/\.offline\s*\{[^}]*color:\s*([^;\}]+);/is', $css, $m)) $defaults['offline_text'] = trim($m[1]);
            if (preg_match('/\.multiarc-header h3\s*\{[^}]*color:\s*([^;\}]+);/is', $css, $m)) $defaults['header_text_color'] = trim($m[1]);
            if (preg_match('/th\s*\{[^}]*color:\s*([^;\}]+);/is', $css, $m)) $defaults['table_header_color'] = trim($m[1]);
            if (preg_match('/tr:hover\s*\{[^}]*background:\s*([^;\}]+);/is', $css, $m)) $defaults['hover_bg'] = trim($m[1]);
            if (preg_match('/\.multiarc-map-wrapper\s*\{[^}]*background:\s*([^;\}]+);/is', $css, $m)) $defaults['map_band_bg'] = trim($m[1]);
            if (preg_match('/padding:\s*(\d+)px\s*0/is', $css, $m)) $defaults['map_band_padding'] = intval($m[1]);
            if (preg_match('/border-top:\s*(\d+)px\s+solid\s+([^;\}]+);/is', $css, $m)) {
                $defaults['map_band_top_border'] = intval($m[1]);
                $defaults['map_band_top_border_color'] = trim($m[2]);
            }
            if (preg_match('/border-bottom:\s*(\d+)px\s+solid\s+([^;\}]+);/is', $css, $m)) {
                $defaults['map_band_bottom_border'] = intval($m[1]);
                $defaults['map_band_bottom_border_color'] = trim($m[2]);
            }

            // New parsing for game name and players header
            if (preg_match('/\.multiarc-game-name\s*\{[^}]*font-size:\s*(\d+)px/is', $css, $m)) $defaults['game_name_font_size'] = intval($m[1]);
            if (preg_match('/\.multiarc-game-name\s*\{[^}]*color:\s*([^;\}]+);/is', $css, $m)) $defaults['game_name_color'] = trim($m[1]);
            if (preg_match('/\.multiarc-players h4\s*\{[^}]*font-size:\s*(\d+)px/is', $css, $m)) $defaults['players_header_font_size'] = intval($m[1]);
            if (preg_match('/\.multiarc-players h4\s*\{[^}]*color:\s*([^;\}]+);/is', $css, $m)) $defaults['players_header_color'] = trim($m[1]);
        }

        if (isset($_GET['saved'])) {
            echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__('Preset saved successfully!', 'multiarc') . '</p></div>';
        } elseif (isset($_GET['error'])) {
            echo '<div class="notice notice-error is-dismissible"><p>' . sprintf(
                esc_html__('Error: %s', 'multiarc'),
                esc_html(urldecode($_GET['error']))
            ) . '</p></div>';
        }
        ?>
        <div class="wrap multiarc-admin-wrap">
            <div class="multiarc-admin-header">
                <h1>
                    <span class="multiarc-title"><?php _e('CSS Presets Editor', 'multiarc'); ?></span>
                    <span class="multiarc-subtitle"><?php _e('Customize the look of your server monitors', 'multiarc'); ?></span>
                </h1>
            </div>

            <div class="multiarc-card">
                <div class="multiarc-card-header">
                    <h2><?php _e('Existing Presets', 'multiarc'); ?></h2>
                    <p class="multiarc-stats">
                        <?php
                        printf(
                            _n('%d preset available', '%d presets available', count($presets), 'multiarc'),
                            count($presets)
                        );
                        ?>
                    </p>
                </div>
                <div class="multiarc-table-container">
                    <table class="wp-list-table widefat fixed striped multiarc-table">
                        <thead>
                            <tr>
                                <th><?php _e('Name', 'multiarc'); ?></th>
                                <th><?php _e('Slug', 'multiarc'); ?></th>
                                <th><?php _e('Default', 'multiarc'); ?></th>
                                <th style="width:140px;"><?php _e('Actions', 'multiarc'); ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($presets as $p): ?>
                                <tr>
                                    <td><strong><?php echo esc_html($p->name); ?></strong><?php echo $p->is_default ? ' <span class="multiarc-status-badge status-yes">' . esc_html__('Default', 'multiarc') . '</span>' : ''; ?></td>
                                    <td><code><?php echo esc_html($p->slug); ?></code></td>
                                    <td><?php echo $p->is_default ? esc_html__('Yes', 'multiarc') : '—'; ?></td>
                                    <td>
                                        <a href="?page=multiarc-css-editor&edit=<?php echo $p->id; ?>"
                                            class="button button-small"><?php _e('Edit', 'multiarc'); ?></a>
                                        <?php if (!$p->is_default): ?>
                                            <a href="?page=multiarc-css-editor&delete=<?php echo $p->id; ?>"
                                                class="button button-small button-link-delete"
                                                onclick="return confirm('<?php echo esc_js(__('Delete this preset?', 'multiarc')); ?>')"><?php _e('Delete', 'multiarc'); ?></a>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Hidden input for current preview slug -->
            <input type="hidden" id="preview-slug" value="<?php echo esc_attr($preset ? $preset->slug : 'preview'); ?>">

            <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 30px; align-items: start;">
                <div class="multiarc-card">
                    <div class="multiarc-card-header">
                        <h2><?php echo $preset_id ? esc_html__('Edit Preset', 'multiarc') : esc_html__('Create New Preset', 'multiarc'); ?></h2>
                    </div>

                    <form method="post" action="<?php echo admin_url('admin-post.php'); ?>">
                        <input type="hidden" name="action" value="multiarc_save_css_preset">
                        <input type="hidden" name="preset_id" value="<?php echo esc_attr($preset_id); ?>">
                        <?php wp_nonce_field('multiarc_save_css_preset'); ?>

                        <div class="multiarc-form-grid">
                            <!-- Preset Info -->
                            <div class="multiarc-form-row">
                                <label><strong><?php _e('Preset Name', 'multiarc'); ?></strong></label>
                                <input type="text" name="preset_name" id="preset_name" value="<?php echo esc_attr($preset->name ?? ''); ?>"
                                    required class="regular-text">
                            </div>
                            <div class="multiarc-form-row">
                                <label><strong><?php _e('Slug', 'multiarc'); ?></strong></label>
                                <input type="text" name="preset_slug" id="preset_slug" value="<?php echo esc_attr($preset->slug ?? ''); ?>"
                                    required class="regular-text">
                            </div>
                            <div class="multiarc-form-row">
                                <label><strong><?php _e('Default Preset', 'multiarc'); ?></strong></label>
                                <input type="checkbox" name="is_default" <?php checked($preset->is_default ?? 0, 1); ?>>
                            </div>

                            <!-- General Appearance -->
                            <h3 class="multiarc-section-title"><?php _e('General Appearance', 'multiarc'); ?></h3>

                            <div class="multiarc-form-row">
                                <label><?php _e('Monitor Width (px)', 'multiarc'); ?></label>
                                <div class="slider-input-group">
                                    <div id="monitor-width-slider"></div>
                                    <input type="number" name="monitor_width" id="monitor_width"
                                        value="<?php echo esc_attr($defaults['monitor_width']); ?>" min="200" max="800" step="10">
                                </div>
                            </div>

                            <div class="multiarc-form-row">
                                <label><?php _e('Background Color', 'multiarc'); ?></label>
                                <input type="text" name="background_color" id="background_color"
                                    value="<?php echo esc_attr($defaults['background_color']); ?>" class="color-picker">
                            </div>

                            <div class="multiarc-form-row">
                                <label><?php _e('Border Color', 'multiarc'); ?></label>
                                <input type="text" name="border_color" id="border_color"
                                    value="<?php echo esc_attr($defaults['border_color']); ?>" class="color-picker">
                            </div>

                            <div class="multiarc-form-row">
                                <label><?php _e('Border Size (px)', 'multiarc'); ?></label>
                                <div class="slider-input-group">
                                    <div id="border-size-slider"></div>
                                    <input type="number" name="border_size" id="border_size"
                                        value="<?php echo esc_attr($defaults['border_size']); ?>" min="0" max="20" step="1">
                                </div>
                            </div>

                            <div class="multiarc-form-row">
                                <label><?php _e('Border Radius (px)', 'multiarc'); ?></label>
                                <div class="slider-input-group">
                                    <div id="border-radius-slider"></div>
                                    <input type="number" name="border_radius" id="border_radius"
                                        value="<?php echo esc_attr($defaults['border_radius']); ?>" min="0" max="30" step="1">
                                </div>
                            </div>

                            <div class="multiarc-form-row">
                                <label><?php _e('Text Color', 'multiarc'); ?></label>
                                <input type="text" name="text_color" id="text_color"
                                    value="<?php echo esc_attr($defaults['text_color']); ?>" class="color-picker">
                            </div>

                            <div class="multiarc-form-row">
                                <label><?php _e('Base Font Size (px)', 'multiarc'); ?></label>
                                <div class="slider-input-group">
                                    <div id="font-size-slider"></div>
                                    <input type="number" name="font_size" id="font_size"
                                        value="<?php echo esc_attr($defaults['font_size']); ?>" min="10" max="32" step="1">
                                </div>
                            </div>

                            <div class="multiarc-form-row">
                                <label><?php _e('Padding (px)', 'multiarc'); ?></label>
                                <div class="slider-input-group">
                                    <div id="padding-slider"></div>
                                    <input type="number" name="padding_size" id="padding_size"
                                        value="<?php echo esc_attr($defaults['padding_size']); ?>" min="0" max="50" step="5">
                                </div>
                            </div>

                            <!-- Header & Text Sizes -->
                            <h3 class="multiarc-section-title"><?php _e('Header & Text Sizes', 'multiarc'); ?></h3>

                            <div class="multiarc-form-row">
                                <label><?php _e('Server Name Size (px)', 'multiarc'); ?></label>
                                <div class="slider-input-group">
                                    <div id="header-font-size-slider"></div>
                                    <input type="number" name="header_font_size" id="header_font_size"
                                        value="<?php echo esc_attr($defaults['header_font_size']); ?>" min="12" max="40" step="1">
                                </div>
                            </div>

                            <div class="multiarc-form-row">
                                <label><?php _e('Server Name Color', 'multiarc'); ?></label>
                                <input type="text" name="header_text_color" id="header_text_color"
                                    value="<?php echo esc_attr($defaults['header_text_color']); ?>" class="color-picker">
                            </div>

                            <div class="multiarc-form-row">
                                <label><?php _e('Game Name Size (px)', 'multiarc'); ?></label>
                                <div class="slider-input-group">
                                    <div id="game-name-font-size-slider"></div>
                                    <input type="number" name="game_name_font_size" id="game_name_font_size"
                                        value="<?php echo esc_attr($defaults['game_name_font_size']); ?>" min="10" max="24" step="1">
                                </div>
                            </div>

                            <div class="multiarc-form-row">
                                <label><?php _e('Game Name Color', 'multiarc'); ?></label>
                                <input type="text" name="game_name_color" id="game_name_color"
                                    value="<?php echo esc_attr($defaults['game_name_color']); ?>" class="color-picker">
                            </div>

                            <div class="multiarc-form-row">
                                <label><?php _e('Players Header Size (px)', 'multiarc'); ?></label>
                                <div class="slider-input-group">
                                    <div id="players-header-font-size-slider"></div>
                                    <input type="number" name="players_header_font_size" id="players_header_font_size"
                                        value="<?php echo esc_attr($defaults['players_header_font_size']); ?>" min="12" max="28" step="1">
                                </div>
                            </div>

                            <div class="multiarc-form-row">
                                <label><?php _e('Players Header Color', 'multiarc'); ?></label>
                                <input type="text" name="players_header_color" id="players_header_color"
                                    value="<?php echo esc_attr($defaults['players_header_color']); ?>" class="color-picker">
                            </div>

                            <div class="multiarc-form-row">
                                <label><?php _e('Map Name Size (px)', 'multiarc'); ?></label>
                                <div class="slider-input-group">
                                    <div id="map-font-size-slider"></div>
                                    <input type="number" name="map_font_size" id="map_font_size"
                                        value="<?php echo esc_attr($defaults['map_font_size']); ?>" min="10" max="28" step="1">
                                </div>
                            </div>

                            <div class="multiarc-form-row">
                                <label><?php _e('Mode Size (px)', 'multiarc'); ?></label>
                                <div class="slider-input-group">
                                    <div id="mode-font-size-slider"></div>
                                    <input type="number" name="mode_font_size" id="mode_font_size"
                                        value="<?php echo esc_attr($defaults['mode_font_size']); ?>" min="10" max="24" step="1">
                                </div>
                            </div>

                            <!-- Map Band Appearance -->
                            <h3 class="multiarc-section-title"><?php _e('Map Band Appearance', 'multiarc'); ?></h3>

                            <div class="multiarc-form-row">
                                <label><?php _e('Map Band Background', 'multiarc'); ?></label>
                                <input type="text" name="map_band_bg" id="map_band_bg"
                                    value="<?php echo esc_attr($defaults['map_band_bg']); ?>" class="color-picker">
                            </div>

                            <div class="multiarc-form-row">
                                <label><?php _e('Map Band Padding (px)', 'multiarc'); ?></label>
                                <div class="slider-input-group">
                                    <div id="map-band-padding-slider"></div>
                                    <input type="number" name="map_band_padding" id="map_band_padding"
                                        value="<?php echo esc_attr($defaults['map_band_padding']); ?>" min="0" max="50" step="5">
                                </div>
                            </div>

                            <div class="multiarc-form-row">
                                <label><?php _e('Map Band Top Border (px)', 'multiarc'); ?></label>
                                <div class="slider-input-group">
                                    <div id="map-band-top-border-slider"></div>
                                    <input type="number" name="map_band_top_border" id="map_band_top_border"
                                        value="<?php echo esc_attr($defaults['map_band_top_border']); ?>" min="0" max="10" step="1">
                                </div>
                            </div>

                            <div class="multiarc-form-row">
                                <label><?php _e('Map Band Top Border Color', 'multiarc'); ?></label>
                                <input type="text" name="map_band_top_border_color" id="map_band_top_border_color"
                                    value="<?php echo esc_attr($defaults['map_band_top_border_color']); ?>" class="color-picker">
                            </div>

                            <div class="multiarc-form-row">
                                <label><?php _e('Map Band Bottom Border (px)', 'multiarc'); ?></label>
                                <div class="slider-input-group">
                                    <div id="map-band-bottom-border-slider"></div>
                                    <input type="number" name="map_band_bottom_border" id="map_band_bottom_border"
                                        value="<?php echo esc_attr($defaults['map_band_bottom_border']); ?>" min="0" max="10" step="1">
                                </div>
                            </div>

                            <div class="multiarc-form-row">
                                <label><?php _e('Map Band Bottom Border Color', 'multiarc'); ?></label>
                                <input type="text" name="map_band_bottom_border_color" id="map_band_bottom_border_color"
                                    value="<?php echo esc_attr($defaults['map_band_bottom_border_color']); ?>" class="color-picker">
                            </div>

                            <!-- Status Indicators & Table -->
                            <h3 class="multiarc-section-title"><?php _e('Status Indicators & Table', 'multiarc'); ?></h3>

                            <div class="multiarc-form-row">
                                <label><?php _e('Online Status BG', 'multiarc'); ?></label>
                                <input type="text" name="online_bg" id="online_bg"
                                    value="<?php echo esc_attr($defaults['online_bg']); ?>" class="color-picker">
                            </div>

                            <div class="multiarc-form-row">
                                <label><?php _e('Online Status Text', 'multiarc'); ?></label>
                                <input type="text" name="online_text" id="online_text"
                                    value="<?php echo esc_attr($defaults['online_text']); ?>" class="color-picker">
                            </div>

                            <div class="multiarc-form-row">
                                <label><?php _e('Offline Status BG', 'multiarc'); ?></label>
                                <input type="text" name="offline_bg" id="offline_bg"
                                    value="<?php echo esc_attr($defaults['offline_bg']); ?>" class="color-picker">
                            </div>

                            <div class="multiarc-form-row">
                                <label><?php _e('Offline Status Text', 'multiarc'); ?></label>
                                <input type="text" name="offline_text" id="offline_text"
                                    value="<?php echo esc_attr($defaults['offline_text']); ?>" class="color-picker">
                            </div>

                            <div class="multiarc-form-row">
                                <label><?php _e('Table Header Color', 'multiarc'); ?></label>
                                <input type="text" name="table_header_color" id="table_header_color"
                                    value="<?php echo esc_attr($defaults['table_header_color']); ?>" class="color-picker">
                            </div>

                            <div class="multiarc-form-row">
                                <label><?php _e('Row Hover BG', 'multiarc'); ?></label>
                                <input type="text" name="hover_bg" id="hover_bg"
                                    value="<?php echo esc_attr($defaults['hover_bg']); ?>" class="color-picker">
                            </div>

                            <!-- Submit -->
                            <div class="multiarc-form-row" style="grid-column: 1 / -1; text-align: center; margin-top: 40px;">
                                <?php submit_button(
                                    $preset_id ? __('Update Preset', 'multiarc') : __('Create Preset', 'multiarc'),
                                    'primary large',
                                    'submit',
                                    false
                                ); ?>
                            </div>
                        </div>
                    </form>
                </div>

                <!-- Live Preview Card -->
                <div class="multiarc-preview-card">
                    <div class="multiarc-card-header">
                        <h3><?php _e('Live Preview', 'multiarc'); ?></h3>
                    </div>
                    <div class="multiarc-preview-container">
                        <style id="multiarc-preview-style"></style>
                        <div class="multiarc-preset-test multiarc-preset-<?php echo esc_attr($preset ? $preset->slug : 'preview'); ?>">
                            <div class="multiarc-monitor-wrapper">
                                <div class="multiarc-server">
                                    <div class="multiarc-header">
                                        <span class="multiarc-status online"><?php _e('ONLINE', 'multiarc'); ?></span>
                                        <h3><?php _e('Server Name', 'multiarc'); ?></h3>
                                        <div class="multiarc-game-name"><?php _e('Call of Duty 2', 'multiarc'); ?></div>
                                        <div class="multiarc-server-address"><strong><?php _e('IP:', 'multiarc'); ?></strong> 123.456.789.000:28960</div>
                                    </div>
                                    <div class="multiarc-map-wrapper">
                                        <img src="<?php echo esc_url(MULTIARC_URL . 'images/maps/callofduty2/mp_carentan.png'); ?>"
                                            class="multiarc-map-image" alt="mp_carentan">
                                    </div>
                                    <div class="multiarc-server-info">
                                        <p><strong><?php _e('Map:', 'multiarc'); ?></strong> Carentan<br><strong><?php _e('Mode:', 'multiarc'); ?></strong> Team Deathmatch</p>
                                    </div>
                                    <div class="multiarc-players">
                                        <h4><?php _e('Players (3/32)', 'multiarc'); ?></h4>
                                        <table class="multiarc-players-table">
                                            <thead>
                                                <tr>
                                                    <th><?php _e('Name', 'multiarc'); ?></th>
                                                    <th class="text-right"><?php _e('Score', 'multiarc'); ?></th>
                                                    <th class="text-right"><?php _e('Ping', 'multiarc'); ?></th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <tr>
                                                    <td>^1PlayerOne</td>
                                                    <td class="text-right">45</td>
                                                    <td class="text-right">28ms</td>
                                                </tr>
                                                <tr>
                                                    <td>^2PlayerTwo</td>
                                                    <td class="text-right">32</td>
                                                    <td class="text-right">45ms</td>
                                                </tr>
                                                <tr>
                                                    <td>^3PlayerThree</td>
                                                    <td class="text-right">18</td>
                                                    <td class="text-right">89ms</td>
                                                </tr>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <?php
        // Delete handler
        if (isset($_GET['delete'])) {
            $delete_id = intval($_GET['delete']);
            $wpdb->delete("{$wpdb->prefix}multiarc_monitor_presets", ['id' => $delete_id]);
            wp_redirect(admin_url('admin.php?page=multiarc-css-editor'));
            exit;
        }
    }

    /**
     * Save preset via form submission.
     *
     * @since 1.0.0
     * @return void Redirects after saving or on error.
     */
    public static function save_preset()
    {
        check_admin_referer('multiarc_save_css_preset');

        if (!current_user_can('manage_options')) {
            wp_die(__('Insufficient permissions.', 'multiarc'));
        }

        global $wpdb;
        $table = $wpdb->prefix . 'multiarc_monitor_presets';

        $preset_id = intval($_POST['preset_id'] ?? 0);

        $name = sanitize_text_field($_POST['preset_name'] ?? '');
        $slug = sanitize_key($_POST['preset_slug'] ?? '');
        $is_default = isset($_POST['is_default']) ? 1 : 0;

        if (empty($name) || empty($slug)) {
            wp_redirect(add_query_arg('error', rawurlencode(__('Missing required fields', 'multiarc')), admin_url('admin.php?page=multiarc-css-editor')));
            exit;
        }

        $values = [
            'background_color' => sanitize_hex_color($_POST['background_color'] ?? '#111'),
            'border_color' => sanitize_hex_color($_POST['border_color'] ?? '#444'),
            'border_size' => intval($_POST['border_size'] ?? 2),
            'text_color' => sanitize_hex_color($_POST['text_color'] ?? '#eee'),
            'font_size' => intval($_POST['font_size'] ?? 16),
            'header_font_size' => intval($_POST['header_font_size'] ?? 24),
            'map_font_size' => intval($_POST['map_font_size'] ?? 18),
            'mode_font_size' => intval($_POST['mode_font_size'] ?? 16),
            'game_name_font_size' => intval($_POST['game_name_font_size'] ?? 15),
            'game_name_color' => sanitize_hex_color($_POST['game_name_color'] ?? '#0dd'),
            'players_header_font_size' => intval($_POST['players_header_font_size'] ?? 16),
            'players_header_color' => sanitize_hex_color($_POST['players_header_color'] ?? '#0dd'),
            'padding_size' => intval($_POST['padding_size'] ?? 20),
            'border_radius' => intval($_POST['border_radius'] ?? 12),
            'monitor_width' => max(200, min(800, intval($_POST['monitor_width'] ?? 280))),
            'online_bg' => sanitize_hex_color($_POST['online_bg'] ?? '#0f0'),
            'online_text' => sanitize_hex_color($_POST['online_text'] ?? '#000'),
            'offline_bg' => sanitize_hex_color($_POST['offline_bg'] ?? '#c00'),
            'offline_text' => sanitize_hex_color($_POST['offline_text'] ?? '#fff'),
            'header_text_color' => sanitize_hex_color($_POST['header_text_color'] ?? '#0f0'),
            'table_header_color' => sanitize_hex_color($_POST['table_header_color'] ?? '#0dd'),
            'hover_bg' => sanitize_text_field($_POST['hover_bg'] ?? 'rgba(255,255,255,0.08)'),
            'map_band_bg' => sanitize_hex_color($_POST['map_band_bg'] ?? '#222'),
            'map_band_padding' => intval($_POST['map_band_padding'] ?? 15),
            'map_band_top_border' => intval($_POST['map_band_top_border'] ?? 2),
            'map_band_top_border_color' => sanitize_hex_color($_POST['map_band_top_border_color'] ?? '#444'),
            'map_band_bottom_border' => intval($_POST['map_band_bottom_border'] ?? 2),
            'map_band_bottom_border_color' => sanitize_hex_color($_POST['map_band_bottom_border_color'] ?? '#444'),
        ];

        $scoped_css = "
.multiarc-preset-{$slug} {
    width: {$values['monitor_width']}px;
    margin: 0 auto;
}
.multiarc-preset-{$slug} .multiarc-server {
    background: {$values['background_color']};
    color: {$values['text_color']};
    padding: {$values['padding_size']}px;
    border: {$values['border_size']}px solid {$values['border_color']};
    border-radius: {$values['border_radius']}px;
    font-size: {$values['font_size']}px;
}
.multiarc-preset-{$slug} .multiarc-header h3 {
    color: {$values['header_text_color']};
    font-size: {$values['header_font_size']}px;
}
.multiarc-preset-{$slug} .multiarc-game-name {
    color: {$values['game_name_color']};
    font-size: {$values['game_name_font_size']}px;
}
.multiarc-preset-{$slug} .multiarc-players h4 {
    color: {$values['players_header_color']};
    font-size: {$values['players_header_font_size']}px;
}
.multiarc-preset-{$slug} .multiarc-status.online {
    background: {$values['online_bg']};
    color: {$values['online_text']};
}
.multiarc-preset-{$slug} .multiarc-status.offline {
    background: {$values['offline_bg']};
    color: {$values['offline_text']};
}
.multiarc-preset-{$slug} .multiarc-server-info p {
    font-size: {$values['map_font_size']}px;
}
.multiarc-preset-{$slug} .multiarc-server-info p strong:first-child + br + strong {
    font-size: {$values['mode_font_size']}px;
}
.multiarc-preset-{$slug} .multiarc-players-table th {
    color: {$values['table_header_color']};
}
.multiarc-preset-{$slug} .multiarc-players-table tbody tr:hover {
    background: {$values['hover_bg']};
}
.multiarc-preset-{$slug} .multiarc-map-wrapper {
    background: {$values['map_band_bg']};
    padding: {$values['map_band_padding']}px 0 !important;
    margin: 0 calc(-1 * {$values['padding_size']}px) !important;
    border-top: {$values['map_band_top_border']}px solid {$values['map_band_top_border_color']};
    border-bottom: {$values['map_band_bottom_border']}px solid {$values['map_band_bottom_border_color']};
    width: calc(100% + 2 * {$values['padding_size']}px) !important;
    box-sizing: border-box;
}
.multiarc-preset-{$slug} .multiarc-map-image {
    max-width: 100%;
    height: auto;
    display: block;
    margin: 0 auto;
    border-radius: calc({$values['border_radius']}px / 2);
}
";

        $data = [
            'name' => $name,
            'slug' => $slug,
            'css' => trim($scoped_css),
            'is_default' => $is_default,
        ];

        if ($preset_id) {
            $result = $wpdb->update($table, $data, ['id' => $preset_id]);
        } else {
            $result = $wpdb->insert($table, $data);
        }

        if ($result === false) {
            $error_msg = __('Database error', 'multiarc');
            if (str_contains($wpdb->last_error, 'Duplicate entry')) {
                $error_msg = __('Slug already exists — please choose a unique slug.', 'multiarc');
            }
            wp_redirect(add_query_arg('error', rawurlencode($error_msg), admin_url('admin.php?page=multiarc-css-editor')));
            exit;
        }

        $current_id = $preset_id ?: $wpdb->insert_id;

        if ($is_default) {
            $wpdb->query($wpdb->prepare("UPDATE {$table} SET is_default = 0 WHERE id != %d", $current_id));
        }

        wp_redirect(add_query_arg('saved', '1', admin_url('admin.php?page=multiarc-css-editor')));
        exit;
    }
}