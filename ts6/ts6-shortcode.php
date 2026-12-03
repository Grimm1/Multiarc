<?php
/**
 * TeamSpeak 6 Shortcode
 */

if (!defined('ABSPATH')) {
    exit;
}

require_once __DIR__ . '/ts6-query.php';

function ts6_multiarc_shortcode($atts) {
    global $wpdb;

    // Allow selecting a server by ID or title
    $atts = shortcode_atts([
        'id'    => 0,
        'title' => '',
    ], $atts, 'ts6multiarc');

    // Build query
    if (!empty($atts['id'])) {
        $server = $wpdb->get_row(
            $wpdb->prepare("SELECT * FROM {$wpdb->prefix}multiarc_servers WHERE id = %d", $atts['id']),
            ARRAY_A
        );
    } elseif (!empty($atts['title'])) {
        $server = $wpdb->get_row(
            $wpdb->prepare("SELECT * FROM {$wpdb->prefix}multiarc_servers WHERE title = %s", $atts['title']),
            ARRAY_A
        );
    } else {
        return '<p style="color:red;">TS6 Error: No server ID or title provided.</p>';
    }

    if (!$server) {
        return '<p style="color:red;">TS6 Error: Server not found in database.</p>';
    }

    // Build TS6 API URL. Accept either a bare host/IP, an explicit URL, or a proxied URL path.
    $server_ip = trim((string) ($server['ip'] ?? ''));
    $server_port = !empty($server['port']) ? (int) $server['port'] : 10080;

    if (preg_match('#^https?://#i', $server_ip)) {
        $parsed = parse_url($server_ip);
        $scheme = $parsed['scheme'] ?? 'http';
        $host = $parsed['host'] ?? $server_ip;
        $path = isset($parsed['path']) ? rtrim($parsed['path'], '/') : '';
        $url = $scheme . '://' . $host . (!empty($parsed['port']) ? ':' . $parsed['port'] : ($server_port > 0 ? ':' . $server_port : '')) . $path;
    } else {
        $url = 'http://' . rtrim($server_ip, '/');
        if ($server_port > 0 && !preg_match('#:\d+$#', $url)) {
            $url .= ':' . $server_port;
        }
    }

    $apikey = $server['apikey'];

    // Query TS6
    $query = new TS6_Query($url, $apikey);

    $serverinfo = $query->get_serverinfo();
    $clients    = $query->get_clientlist();
    $channels   = $query->get_channellist();

    if (!$serverinfo) {
        return '<p>Unable to connect to TeamSpeak 6 server.</p>';
    }

    // Pass data to template
    ob_start();
    include __DIR__ . '/templates/ts6-server.php';
    return ob_get_clean();
}


// Register the shortcode
add_shortcode('ts6multiarc', 'ts6_multiarc_shortcode');