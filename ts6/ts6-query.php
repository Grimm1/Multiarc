<?php
/**
 * TeamSpeak 6 Query Class
 */

if (!defined('ABSPATH')) {
    exit;
}

class TS6_Query {

    private $base_url;
    private $api_key;
    private $cache_time = 5; // seconds

    public function __construct($base_url, $api_key) {
        $this->base_url = $this->normalize_base_url($base_url);
        $this->api_key  = trim((string) $api_key);
    }

    private function normalize_base_url($base_url) {
        $base_url = trim((string) $base_url);
        if ($base_url === '') {
            return '';
        }

        if (!preg_match('#^https?://#i', $base_url)) {
            $base_url = 'http://' . $base_url;
        }

        $parts = parse_url($base_url);
        if ($parts === false || empty($parts['scheme']) || empty($parts['host'])) {
            return rtrim($base_url, '/') . '/';
        }

        $path = $parts['path'] ?? '/';
        $path = rtrim($path, '/');
        if ($path === '') {
            $path = '';
        }

        $port = isset($parts['port']) ? ':' . $parts['port'] : '';
        return rtrim($parts['scheme'] . '://' . $parts['host'] . $port . $path, '/') . '/';
    }

    private function normalize_response($payload) {
        if (is_array($payload)) {
            if (isset($payload['body'])) {
                return $this->normalize_response($payload['body']);
            }

            if (isset($payload['data']) && is_array($payload['data'])) {
                return $this->normalize_response($payload['data']);
            }

            if (isset($payload['result']) && is_array($payload['result'])) {
                return $this->normalize_response($payload['result']);
            }

            if (isset($payload['response']) && is_array($payload['response'])) {
                return $this->normalize_response($payload['response']);
            }

            if (isset($payload['virtualserver_name']) || isset($payload['client_nickname']) || isset($payload['cid'])) {
                return [$payload];
            }

            if (isset($payload['clients']) && is_array($payload['clients'])) {
                return $payload['clients'];
            }

            if (isset($payload['channels']) && is_array($payload['channels'])) {
                return $payload['channels'];
            }
        }

        return $payload;
    }

    private function request($endpoint) {
        $cache_key = 'ts6_' . md5($this->base_url . $endpoint . $this->api_key);

        if (false !== ($cached = get_transient($cache_key))) {
            return $cached;
        }

        $url = rtrim($this->base_url, '/') . '/' . ltrim($endpoint, '/');

        $response = wp_remote_get($url, [
            'headers' => [
                'x-api-key' => $this->api_key,
                'User-Agent' => 'WordPress-TS6-Monitor',
                'Accept' => 'application/json',
            ],
            'timeout' => 15,
            'sslverify' => false,
            'redirection' => 5,
        ]);

        $status = is_wp_error($response) ? 0 : wp_remote_retrieve_response_code($response);
        $body = is_wp_error($response) ? '' : wp_remote_retrieve_body($response);

        //error_log('TS6 Request URL: ' . $url);
        //error_log('TS6 HTTP Status: ' . $status);
        //error_log('TS6 Raw Response: ' . print_r($response, true));
        //error_log('TS6 Raw Body: ' . $body);

        if (is_wp_error($response)) {
            //error_log('TS6 wp_remote_get error: ' . $response->get_error_message());
            return false;
        }

        if ($status < 200 || $status >= 300) {
            //error_log('TS6 API returned non-200 status: ' . $status);
            return false;
        }

        if (empty($body)) {
            //error_log('TS6 API returned an empty response body.');
            return false;
        }

        $data = json_decode($body, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            //error_log('TS6 API returned non-JSON response: ' . $body);
            return false;
        }

        $result = $this->normalize_response($data);
        if ($result === null || $result === false || $result === '') {
            //error_log('TS6 API response did not contain usable data. Received: ' . print_r($data, true));
            return false;
        }

        set_transient($cache_key, $result, $this->cache_time);
        return $result;
    }

    public function get_serverinfo() {
        return $this->request('1/serverinfo');
    }

    public function get_clientlist() {
        return $this->request('1/clientlist?-ip?-country?-voice?-away?-times?-clientinfo?-connectioninfo?-info');
    }

    public function get_channellist() {
        return $this->request('1/channellist?-topic?-flags?-voice?-limits');
    }

    public function get_status() {
        $serverinfo = $this->get_serverinfo();
        if (!is_array($serverinfo) || empty($serverinfo[0]) || !is_array($serverinfo[0])) {
            return false;
        }

        $clientlist = $this->get_clientlist();
        $players = [];
        if (is_array($clientlist)) {
            foreach ($clientlist as $client) {
                if (!is_array($client) || (isset($client['client_type']) && (int) $client['client_type'] === 1)) {
                    continue;
                }

                $players[] = [
                    'name' => $client['client_nickname'] ?? 'Unknown',
                    'score' => '—',
                    'ping' => '—',
                ];
            }
        }

        $info = $serverinfo[0];

        return [
            'online' => true,
            'server_name' => $info['virtualserver_name'] ?? 'TeamSpeak 6 Server',
            'map' => '',
            'gametype' => '',
            'max_players' => isset($info['virtualserver_maxclients']) ? (int) $info['virtualserver_maxclients'] : null,
            'online_players' => is_array($clientlist) ? count($players) : null,
            'players_available' => is_array($clientlist),
            'players' => $players,
        ];
    }
}
