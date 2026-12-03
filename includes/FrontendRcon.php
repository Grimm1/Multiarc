<?php
/**
 * Frontend RCON Console
 *
 * Provides a shortcode [multiarc_rcon] for logged-in administrators.
 * Now supports games without RCON by showing status only.
 *
 * @package MultiArc
 * @since 1.0.0
 */

namespace MultiArc;

class FrontendRcon
{
    public static function init()
    {
        add_shortcode('multiarc_rcon', [__CLASS__, 'render_shortcode']);
        add_action('wp_enqueue_scripts', [__CLASS__, 'enqueue_assets']);
    }

    public static function enqueue_assets()
    {
        global $post;

        if (!is_a($post, 'WP_Post') || !has_shortcode($post->post_content, 'multiarc_rcon')) {
            return;
        }

        $css_file = MULTIARC_PATH . 'assets/css/rcon-frontend.css';
        if (file_exists($css_file)) {
            wp_enqueue_style(
                'multiarc-rcon-frontend-css',
                MULTIARC_URL . 'assets/css/rcon-frontend.css',
                [],
                filemtime($css_file)
            );
        }

        wp_enqueue_style(
            'multiarc-admin-css',
            MULTIARC_URL . 'assets/css/admin.css',
            [],
            filemtime(MULTIARC_PATH . 'assets/css/admin.css')
        );

        $js_file = MULTIARC_PATH . 'assets/js/rcon_console_frontend.js';
        if (file_exists($js_file)) {
            wp_enqueue_script(
                'multiarc-rcon-frontend-js',
                MULTIARC_URL . 'assets/js/rcon_console_frontend.js',
                ['jquery'],
                filemtime($js_file),
                true
            );

            wp_localize_script('multiarc-rcon-frontend-js', 'multiarcRcon', [
                'ajaxurl' => admin_url('admin-ajax.php'),
                'nonce'   => wp_create_nonce('multiarc_rcon'),
            ]);
        }
    }

    public static function render_shortcode()
    {
        if (!is_user_logged_in() || !current_user_can('manage_options')) {
            return '<p>' . esc_html__('You do not have permission to use the RCON console.', 'multiarc') . '</p>';
        }

        global $wpdb;
        $servers = $wpdb->get_results("SELECT id, title, game, ip, port FROM {$wpdb->prefix}multiarc_servers ORDER BY title");

        if (empty($servers)) {
            return '<p>' . esc_html__('No servers configured yet.', 'multiarc') . '</p>';
        }

        ob_start();
        include MULTIARC_PATH . 'templates/frontend-rcon-console.php';
        return ob_get_clean();
    }
}