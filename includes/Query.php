<?php
/**
 * Server query handler for retrieving game server status.
 *
 * @package MultiArc
 * @since 1.0.0
 */

namespace MultiArc;

/**
 * Query class for communicating with game servers via UDP.
 *
 * Handles server status queries, response parsing, and player list extraction
 * using configuration-driven protocols supporting multiple game types.
 *
 * @since 1.0.0
 */
class Query
{
    /**
     * Server object from database.
     *
     * @var object
     */
    private $server;

    /**
     * Game configuration array.
     *
     * @var array
     */
    private $config;

    /**
     * Query timeout in seconds.
     *
     * @var int
     */
    private $timeout;

    /**
     * Constructor.
     *
     * @since 1.0.0
     * @param object $server_object Server object containing IP, port, and game type.
     * @param int    $timeout       Socket timeout in seconds.
     */
    public function __construct($server_object, $timeout = 5)
    {
        $this->server = $server_object;
        $this->config = \MultiArc\get_game_config($server_object->game);
        $this->timeout = max(1, (int) $timeout);
        if (empty ($this->server->qport) && !empty($this->config['query ']['default_qport_offset'])) {
            $this->server->qport = $this->server->port + $this->config['query ']['default_qport_offset'];
        }
    }

    /**
     * Query server status via UDP.
     *
     * Sends a status query packet and retrieves server information including
     * map, game mode, player count, and player list.
     *
     * Supports multiple protocols via config:
     * - 'idtech3' (default): Quake 3 / CoD / MOHAA style
     * - 'ut99': Unreal Tournament 99 text pairs
     * - 'ut2004': Unreal Tournament 2004 binary packets
     *
     * @since 1.0.0
     * @return array|false Array with server status or false on failure.
     */
    public function get_status()
{
    $ip = \MultiArc\resolve_public_ip($this->server->ip);
    $port = (int) $this->server->port;

    // Use explicit qport if set, otherwise fall back to game port + offset
    $query_port = !empty($this->server->qport)
        ? (int) $this->server->qport
        : $port + ($this->config['query']['default_qport_offset'] ?? 0);

    // Don't pre-resolve hostnames - let socket_sendto() handle it naturally
    // This allows queries to work whether server is internal LAN or external

    $socket = @socket_create(AF_INET, SOCK_DGRAM, SOL_UDP);
    if (!$socket) {
        return false;
    }

    socket_set_option($socket, SOL_SOCKET, SO_RCVTIMEO, ['sec' => $this->timeout, 'usec' => 0]);
    socket_set_option($socket, SOL_SOCKET, SO_SNDTIMEO, ['sec' => $this->timeout, 'usec' => 0]);

    $protocol_type = $this->config['protocol']['type'] ?? 'idtech3';

    $response = '';
    $cvars = [];
    $players = [];

    switch ($protocol_type) {
        case 'idtech3':
            $packet = $this->config['protocol']['query_packet'] ?? "\xFF\xFF\xFF\xFFgetstatus";
            @socket_sendto($socket, $packet, strlen($packet), 0, $ip, $query_port);
            @socket_recvfrom($socket, $response, 8192, 0, $ip, $query_port);

            if (empty($response)) {
                socket_close($socket);
                return false;
            }

            // Standard id Tech 3 parsing (existing logic)
            if (substr($response, 0, 4) !== "\xFF\xFF\xFF\xFF") {
                socket_close($socket);
                return false;
            }

            $data = substr($response, 4);
            $qb = $this->config['query_behavior'] ?? [];
            $skip_extra_byte = !empty($qb['skip_extra_byte_after_prefix']);
            $has_header = $qb['has_statusResponse_header'] ?? true;
            $include_players = !empty($qb['getstatus_includes_players']);

            if ($skip_extra_byte && strlen($data) > 0) {
                $data = substr($data, 1);
            }

            $lines = [];

            if (!$has_header) {
                $parts = explode('\\', trim($data, "\\\n\r "));
                for ($i = 0; $i < count($parts) - 1; $i += 2) {
                    $cvars[$parts[$i]] = $parts[$i + 1] ?? '';
                }
            } else {
                if (strpos($data, "statusResponse") !== 0) {
                    socket_close($socket);
                    return false;
                }

                $data = substr($data, strlen("statusResponse"));
                if (substr($data, 0, 1) === "\n") {
                    $data = substr($data, 1);
                }

                $data = str_replace("\r\n", "\n", $data);
                $raw_lines = explode("\n", $data);

                foreach ($raw_lines as $raw_line) {
                    $line = trim($raw_line);
                    $line = rtrim($line, "\r");
                    if (!$line) continue;

                    if (strpos($line, '\\') === 0) {
                        $parts = explode('\\', substr($line, 1));
                        for ($i = 0; $i < count($parts) - 1; $i += 2) {
                            $cvars[$parts[$i]] = $parts[$i + 1] ?? '';
                        }
                    } else {
                        $lines[] = $line;
                    }
                }
            }

            // Player parsing (existing regex or indexed_cvar)
            if ($include_players && !empty($this->config['player_parse_regex'])) {
                foreach ($lines as $line) {
                    foreach ($this->config['player_parse_regex'] as $rule) {
                        if (preg_match($rule['regex'], $line, $m)) {
                            $player = [];
                            foreach ($rule['mapping'] as $key => $val) {
                                if (is_int($val)) {
                                    $raw_value = $m[$val] ?? '';
                                    if ($key === 'score' || $key === 'ping') {
                                        $player[$key] = (int) $raw_value;
                                    } else {
                                        $player[$key] = $raw_value;
                                    }
                                } else {
                                    $player[$key] = $val;
                                }
                            }
                            $players[] = $player;
                            break;
                        }
                    }
                }
            }

            // Fallback indexed cvar players
            $pf = $this->config['player_format'] ?? null;
            if ($pf && $include_players && empty($players)) {
                if ($pf['type'] === 'indexed_cvar') {
                    $max = $pf['max_players'] ?? 64;
                    $name_tmpl = $pf['name_key'] ?? 'player_{i}';
                    $score_tmpl = $pf['score_key'] ?? null;
                    $ping_tmpl = $pf['ping_key'] ?? null;

                    for ($i = 0; $i < $max; $i++) {
                        $name_key = str_replace('{i}', $i, $name_tmpl);
                        if (!isset($cvars[$name_key])) break;

                        $player = ['name' => $cvars[$name_key]];
                        if ($score_tmpl) {
                            $score_key = str_replace('{i}', $i, $score_tmpl);
                            $player['score'] = (int) ($cvars[$score_key] ?? 0);
                        }
                        if ($ping_tmpl) {
                            $ping_key = str_replace('{i}', $i, $ping_tmpl);
                            $player['ping'] = (int) ($cvars[$ping_key] ?? 0);
                        }
                        $players[] = $player;
                    }
                }
            }

            $online_players = count($players);
            if ($online_players === 0 && !empty($pf['fallback_count_cvar'])) {
                $online_players = (int) ($cvars[$pf['fallback_count_cvar']] ?? 0);
            }

            break;

        case 'ut99':
            $packet = $this->config['protocol']['query_packet'] ?? '\\status\\';
            @socket_sendto($socket, $packet, strlen($packet), 0, $ip, $query_port);
            @socket_recvfrom($socket, $response, 8192, 0, $ip, $query_port);

            if (empty($response)) {
                socket_close($socket);
                return false;
            }

            // Parse \\key\\value\\ pairs
            $parts = explode('\\', trim($response, "\\"));
            for ($i = 0; $i < count($parts) - 1; $i += 2) {
                $key = strtolower($parts[$i]);
                $cvars[$key] = $parts[$i + 1] ?? '';
            }

            // Use indexed_cvar player format (standard for UT99)
            $pf = $this->config['player_format'] ?? null;
            if ($pf && $pf['type'] === 'indexed_cvar') {
                $max = $pf['max_players'] ?? 32;
                $name_tmpl = $pf['name_key'] ?? 'player_{i}';
                $score_tmpl = $pf['score_key'] ?? 'frags_{i}';
                $ping_tmpl = $pf['ping_key'] ?? 'ping_{i}';

                for ($i = 0; $i < $max; $i++) {
                    $name_key = str_replace('{i}', $i, $name_tmpl);
                    if (!isset($cvars[$name_key])) break;

                    $players[] = [
                        'name' => $cvars[$name_key],
                        'score' => (int) ($cvars[str_replace('{i}', $i, $score_tmpl)] ?? 0),
                        'ping' => (int) ($cvars[str_replace('{i}', $i, $ping_tmpl)] ?? 0),
                    ];
                }
            }

            $online_players = count($players) ?: (int) ($cvars['numplayers'] ?? 0);
            break;

case 'ut2004': // === UT2004 STATUS PARSING DUE TO BINARY PROTOCOL ===
    $details_packet = "\x79\x00\x00\x00\x00";
    @socket_sendto($socket, $details_packet, 5, 0, $ip, $query_port);
    @socket_recvfrom($socket, $response, 4096, 0, $ip, $query_port);

    if (defined('WP_DEBUG_LOG') && WP_DEBUG_LOG) {
        //error_log("UT2004 Raw Response Hex: " . bin2hex($response));
        //error_log("UT2004 Response Length: " . strlen($response));
    }

    if (empty($response) || $response[0] !== "\x80") {
        if (defined('WP_DEBUG_LOG') && WP_DEBUG_LOG) {
            //error_log("UT2004: Invalid or no response");
        }
        socket_close($socket);
        return false;
    }

    // Skip first 26 bytes as per your analysis
    $offset = 18;

    // Hostname
    if ($offset >= strlen($response)) {
        $hostname = 'Unknown';
    } else {
        $hostnameLen = ord($response[$offset]);
        $offset++;

        if ($offset + $hostnameLen > strlen($response)) {
            $hostname = 'Unknown';
        } else {
            $hostname = substr($response, $offset, $hostnameLen);
            $hostname = rtrim($hostname, "\x00 ");
        }
        $offset += $hostnameLen;
    }

    // Map
    if ($offset >= strlen($response)) {
        $map = 'Unknown';
    } else {
        $mapLen = ord($response[$offset]);
        $offset++;

        if ($offset + $mapLen > strlen($response)) {
            $map = 'Unknown';
        } else {
            $map = substr($response, $offset, $mapLen);
            $map = rtrim($map, "\x00 ");
        }
        $offset += $mapLen;
    }

    // Gametype
    if ($offset >= strlen($response)) {
        $gametype = 'Unknown';
    } else {
        $gametypeLen = ord($response[$offset]);
        $offset++;

        if ($offset + $gametypeLen > strlen($response)) {
            $gametype = 'Unknown';
        } else {
            $gametype = substr($response, $offset, $gametypeLen);
            $gametype = rtrim($gametype, "\x00 ");
        }
        $offset += $gametypeLen;

    }

    // Player counts from end
    $currentPlayers = 0;
    $maxPlayers = 0;
    if ($offset + 8 <= strlen($response)) {
        $currentPlayers = unpack("V", substr($response, $offset, 4))[1];
        $maxPlayers = unpack("V", substr($response, $offset + 4, 4))[1];
    }

    $cvars = [
        'hostname' => $hostname,
        'mapname' => $map,
        'gametype' => $gametype,
        'numplayers' => $currentPlayers,
        'maxplayers' => $maxPlayers,
    ];

    if (defined('WP_DEBUG_LOG') && WP_DEBUG_LOG) {
        //error_log("UT2004: FINAL PARSED - Hostname: '$hostname', Map: '$map', Gametype: '$gametype', Players: $currentPlayers/$maxPlayers");
    }

    $online_players = $currentPlayers;

    // Parse player list
    $players = [];
    $players_packet = "\x79\x00\x00\x00\x02";

    @socket_sendto($socket, $players_packet, 5, 0, $ip, $query_port);
    @socket_recvfrom($socket, $playerResponse, 4096, 0, $ip, $query_port);

    // Log raw player packet only in debug mode
    if (!empty($playerResponse) && defined('WP_DEBUG_LOG') && WP_DEBUG_LOG) {
    //error_log("UT2004 Player Raw Response Hex: " . bin2hex($playerResponse));
    //error_log("UT2004 Player Response Length: " . strlen($playerResponse));
}

if (!empty($playerResponse) && substr($playerResponse, 0, 5) === "\x80\x00\x00\x00\x02") {
    $pOffset = 5; // Start after header

    while ($pOffset + 9 <= strlen($playerResponse)) {
        // Skip 4 unknown bytes
        $pOffset += 4;

        // Name length
        $nameLen = ord($playerResponse[$pOffset++]);

        if ($nameLen === 0 || $pOffset + $nameLen + 12 > strlen($playerResponse)) {
            break;
        }

        // Name (includes null terminator in length)
        $name = substr($playerResponse, $pOffset, $nameLen);
        $name = rtrim($name, "\x00 ");
        $pOffset += $nameLen;

        // Ping (4 bytes little-endian)
        $ping = unpack("V", substr($playerResponse, $pOffset, 4))[1] ?? 0;
        $pOffset += 4;

        // Score (4 bytes little-endian)
        $score = unpack("V", substr($playerResponse, $pOffset, 4))[1] ?? 0;
        $pOffset += 4;

        // Skip final 4 unknown bytes
        $pOffset += 4;

        if ($name !== '') {
            $players[] = [
                'name' => $name,
                'score' => $score,
                'ping' => $ping,
            ];
        }
    }
}

// Use real player count from list if available
$online_players = count($players) > 0 ? count($players) : $currentPlayers;

// Use player list count if we got real players, otherwise fall back to basic packet count
$online_players = count($players) > 0 ? count($players) : $currentPlayers;

if (defined('WP_DEBUG_LOG') && WP_DEBUG_LOG) {
    //error_log("UT2004: Final online_players used for display: $online_players (from packet: " . count($players) . ", fallback: $currentPlayers)");
}
    break;

        default:
            socket_close($socket);
            return false;
    }

    socket_close($socket);

    if (empty($cvars) && empty($players)) {
        return false;
    }

    $c = $this->config['cvars'];
    $gametype_key = $c['gametype'] ?? $c['gametype_raw'];

    return [
        'online' => true,
        'server_name' => $cvars[$c['server_name']] ?? 'Unknown',
        'map' => $cvars[$c['map']] ?? 'unknown',
        'gametype_raw' => $cvars[$gametype_key] ?? '',
        'gametype' => $this->config['gametype_map'][$cvars[$gametype_key]] ?? 'Unknown',
        'max_players' => (int) ($cvars[$c['max_players']] ?? 0),
        'online_players' => $online_players,
        'players' => $players,
    ];

}

    /**
     * Parse server response packet.
     *
     * Handles both headerless and statusResponse header formats, extracts
     * server variables and player data according to config specifications.
     *
     * @since 1.0.0
     * @param string $data Raw response data from server.
     * @return array|false Parsed status array or false on parse error.
     */
private function parse_response($data)
{
    if (substr($data, 0, 4) !== "\xFF\xFF\xFF\xFF") {
        return false;
    }

    $data = substr($data, 4);

    $qb = $this->config['query_behavior'] ?? [];
    $skip_extra_byte = !empty($qb['skip_extra_byte_after_prefix']);
    $has_header = $qb['has_statusResponse_header'] ?? true;
    $include_players = !empty($qb['getstatus_includes_players']);

    if ($skip_extra_byte && strlen($data) > 0) {
        $data = substr($data, 1);
    }

    $cvars = [];
    $players = [];
    $lines = [];

    if (!$has_header) {
        $parts = explode('\\', trim($data, "\\\n\r "));
        for ($i = 0; $i < count($parts) - 1; $i += 2) {
            $cvars[$parts[$i]] = $parts[$i + 1] ?? '';
        }
    } else {
        if (strpos($data, "statusResponse") !== 0) {
            return false;
        }

        $data = substr($data, strlen("statusResponse"));
        if (substr($data, 0, 1) === "\n") {
            $data = substr($data, 1);
        }

        // Normalize line endings: replace \r\n with \n and explode
        $data = str_replace("\r\n", "\n", $data);
        $raw_lines = explode("\n", $data);

        foreach ($raw_lines as $raw_line) {
            $line = trim($raw_line);
            $line = rtrim($line, "\r"); // Extra safety for lingering \r
            if (!$line) {
                continue;
            }

            if (strpos($line, '\\') === 0) {
                $parts = explode('\\', substr($line, 1));
                for ($i = 0; $i < count($parts) - 1; $i += 2) {
                    $cvars[$parts[$i]] = $parts[$i + 1] ?? '';
                }
            } else {
                $lines[] = $line; // Clean player line
            }
        }
    }

    // Config-driven player parsing
    if ($include_players && !empty($this->config['player_parse_regex'])) {
        $parse_rules = $this->config['player_parse_regex'];

        foreach ($lines as $line) {
            foreach ($parse_rules as $rule) {
                if (preg_match($rule['regex'], $line, $m)) {
                    $player = [];
                    foreach ($rule['mapping'] as $key => $val) {
                        if (is_int($val)) {
                            $raw_value = $m[$val] ?? '';
                            // Cast to int only for numeric fields; keep as string otherwise
                            if ($key === 'score' || $key === 'ping') {
                                $player[$key] = (int) $raw_value;
                            } else {
                                $player[$key] = $raw_value;
                            }
                        } else {
                            $player[$key] = $val; // e.g., 'N/A'
                        }
                    }
                    $players[] = $player;
                    break;
                }
            }
        }
    }

    // Indexed cvar fallback (full code restored)
    $pf = $this->config['player_format'] ?? null;
    if ($pf && $include_players && empty($players)) {
        if ($pf['type'] === 'indexed_cvar') {
            $max = $pf['max_players'] ?? 64;
            $name_tmpl = $pf['name_key'] ?? 'player_{i}';
            $score_tmpl = $pf['score_key'] ?? null;
            $ping_tmpl = $pf['ping_key'] ?? null;

            for ($i = 0; $i < $max; $i++) {
                $name_key = str_replace('{i}', $i, $name_tmpl);

                if (!isset($cvars[$name_key])) {
                    break;
                }

                $player = ['name' => $cvars[$name_key]];

                if ($score_tmpl) {
                    $score_key = str_replace('{i}', $i, $score_tmpl);
                    $player['score'] = (int) ($cvars[$score_key] ?? 0);
                }

                if ($ping_tmpl) {
                    $ping_key = str_replace('{i}', $i, $ping_tmpl);
                    $player['ping'] = (int) ($cvars[$ping_key] ?? 0);
                }

                $players[] = $player;
            }
        }
    }

    $online_players = count($players);

    if ($online_players === 0 && !empty($pf['fallback_count_cvar'])) {
        $online_players = (int) ($cvars[$pf['fallback_count_cvar']] ?? 0);
    }

    if (empty($cvars)) {
        return false;
    }

    $c = $this->config['cvars'];

    return [
        'online' => true,
        'server_name' => $cvars[$c['server_name']] ?? 'Unknown',
        'map' => $cvars[$c['map']] ?? 'unknown',
        'gametype_raw' => $cvars[$c['gametype_raw']] ?? '',
        'gametype' => $this->config['gametype_map'][$cvars[$c['gametype_raw']]] ?? 'Unknown',
        'max_players' => (int) ($cvars[$c['max_players']] ?? 0),
        'online_players' => $online_players,
        'players' => $players,
    ];
}
}