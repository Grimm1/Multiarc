<?php
/**
 * Shared utility functions for MultiArc plugin.
 *
 * Contains helper functions for text processing, configuration loading, and map handling.
 *
 * @package MultiArc
 * @since 1.0.0
 */

namespace MultiArc;

/**
 * Resolve hostname to IP with timeout and fallback logic.
 *
 * Used primarily for displaying public IP when hostname is provided.
 * Does NOT block indefinitely on bad DNS.
 *
 * @since 1.0.0
 * @param string $host Hostname or IP address.
 * @return string Resolved public IP, or original host if unresolvable/internal.
 */
function parse_host_and_port($address) {
    $address = trim($address);
    if ($address === '') {
        return ['host' => '', 'port' => null];
    }

    if (!preg_match('#^[a-z][a-z0-9+\-.]*://#i', $address)) {
        $address = 'tcp://' . $address;
    }

    $parsed = parse_url($address);
    if ($parsed === false || empty($parsed['host'])) {
        return ['host' => trim($address, " \t\n\r\0\x0B"), 'port' => null];
    }

    return [
        'host' => $parsed['host'],
        'port' => isset($parsed['port']) ? (int) $parsed['port'] : null,
    ];
}

/**
 * Normalize a hostname or URL to a bare host name or IP address.
 *
 * Strips URL schemes, paths, query strings, fragments and optional ports.
 * This is used for server address normalization and lookup.
 *
 * @param string $host Hostname, IP, or URL.
 * @return string Normalized hostname or IP.
 */
function normalize_host($host) {
    $details = parse_host_and_port($host);
    return trim($details['host']);
}

function is_internal_host($host) {
    $host = trim(strtolower($host));
    if ($host === '' || $host === 'localhost' || $host === '::1') {
        return true;
    }

    if (filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
        return preg_match('#^(127\.|10\.|192\.168\.|172\.(1[6-9]|2[0-9]|3[01])\.)#', $host) === 1;
    }

    return false;
}

function resolve_host_via_public_dns($host) {
    $host = normalize_host($host);
    if ($host === '') {
        return false;
    }

    static $host_cache = [];
    if (isset($host_cache[$host])) {
        return $host_cache[$host];
    }

    $transient_key = 'multiarc_dns_ip_' . substr(sha1($host), 0, 20);
    if (function_exists('get_transient')) {
        $cached_ip = get_transient($transient_key);
        if (filter_var($cached_ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
            return $host_cache[$host] = $cached_ip;
        }
    }

    if (!function_exists('wp_remote_get')) {
        return false;
    }

    $url = 'https://dns.google/resolve?name=' . rawurlencode($host) . '&type=A';
    $response = wp_remote_get($url, [
        'timeout' => 5,
        'headers' => [
            'Accept' => 'application/dns-json',
        ],
    ]);

    if (is_wp_error($response) || wp_remote_retrieve_response_code($response) !== 200) {
        return false;
    }

    $body = wp_remote_retrieve_body($response);
    $data = json_decode($body, true);
    if (!is_array($data) || ($data['Status'] ?? null) !== 0 || empty($data['Answer']) || !is_array($data['Answer'])) {
        return false;
    }

    foreach ($data['Answer'] as $answer) {
        if (($answer['type'] ?? 0) === 1 && filter_var($answer['data'] ?? '', FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
            $resolved_ip = $answer['data'];
            if (function_exists('set_transient')) {
                set_transient($transient_key, $resolved_ip, 1800);
            }
            return $host_cache[$host] = $resolved_ip;
        }
    }

    return false;
}

function resolve_public_ip($host) {
    $host = normalize_host($host);

    if ($host === '' || filter_var($host, FILTER_VALIDATE_IP)) {
        return $host;
    }

    if (is_internal_host($host)) {
        return $host;
    }

    $resolved = resolve_host_via_public_dns($host);
    if ($resolved !== false && $resolved !== '') {
        return $resolved;
    }

    $resolved = @gethostbyname($host);
    if ($resolved === $host || empty($resolved) || $resolved === false) {
        return $host;
    }

    return $resolved;
}

function resolve_ip($host) {
    return resolve_public_ip($host);
}

/**
 * Normalize map filename for storage and images.
 *
 * Replaces forward slashes with underscores and converts to lowercase
 * for consistent filename handling across different map naming conventions.
 *
 * @since 1.0.0
 * @param string $map_raw Raw map name (e.g., 'dm/mohdm1').
 * @return string Normalized filename suitable for storage and URLs.
 */
function normalize_map_filename($map_raw) {
    return strtolower(str_replace('/', '_', $map_raw));
}

/**
 * Colorize text using Quake-style color codes.
 *
 * Converts ^X format color codes to HTML span elements with corresponding colors.
 * Example: ^1red^7white becomes <span style="color:#FF0000">red</span><span style="color:#FFFFFF">white</span>
 *
 * @since 1.0.0
 * @param string $text Input text with color codes.
 * @return string HTML with colored spans or empty string if input is empty.
 */
function colorize_text($text) {
    if (empty($text)) {
        return '';
    }

    $colors = [
        '0' => '#000000', '1' => '#FF0000', '2' => '#00FF00', '3' => '#FFFF00',
        '4' => '#0000FF', '5' => '#00FFFF', '6' => '#FF00FF', '7' => '#FFFFFF',
        '8' => '#FF8800', '9' => '#888888',
    ];
    $text = esc_html($text);
    return preg_replace_callback('/\^([0-9])/', 
        fn($m) => '<span style="color:' . ($colors[$m[1]] ?? '#FFFFFF') . ';">', 
        $text) . '</span>';
}

/**
 * Load a single game configuration with in-memory caching.
 *
 * Loads a game config file and caches it in static memory to avoid repeated
 * file reads and includes for the same game.
 *
 * @since 1.0.0
 * @param string $game Game slug (filename without .php).
 * @return array|false Configuration array or false if file doesn't exist.
 */
function get_game_config($game) {
    static $config_cache = [];

    if (!isset($config_cache[$game])) {
        $file = MULTIARC_PATH . "configs/{$game}.php";
        if (file_exists($file)) {
            $config_cache[$game] = include $file;
        } else {
            $config_cache[$game] = false;
        }
    }

    return $config_cache[$game];
}

/**
 * Load all game configuration arrays from configs directory.
 *
 * Scans the configs/ directory and loads all game configuration files,
 * indexing them by filename slug. Uses static caching to avoid repeated calls.
 *
 * @since 1.0.0
 * @return array Associative array with slug keys and config value arrays.
 */
function load_all_configs() {
    static $cached_configs = null;

    if ($cached_configs !== null) {
        return $cached_configs;
    }

    $configs = [];
    foreach (glob(MULTIARC_PATH . 'configs/*.php') as $file) {
        $slug = pathinfo($file, PATHINFO_FILENAME);
        $cfg = get_game_config($slug);
        if ($cfg !== false && isset($cfg['general']['game_name'])) {
            $configs[$slug] = $cfg;
        }
    }

    $cached_configs = $configs;
    return $cached_configs;
}

/**
 * Check if a file exists with in-request caching.
 *
 * Caches file existence checks during the current request to avoid multiple
 * filesystem calls for the same file path.
 *
 * @since 1.0.0
 * @param string $file_path Absolute file path to check.
 * @return bool True if file exists, false otherwise.
 */
function file_exists_cached($file_path) {
    static $file_cache = [];

    if (!isset($file_cache[$file_path])) {
        $file_cache[$file_path] = file_exists($file_path);
    }

    return $file_cache[$file_path];
}