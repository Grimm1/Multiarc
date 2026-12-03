<?php
/**
 * RCON handler for MultiArc plugin.
 *
 * Sends RCON commands using the game-specific protocol defined in configs.
 *
 * @package MultiArc
 * @since 1.0.0
 */

namespace MultiArc;

/**
 * Class RCON
 *
 * Simple Source-style RCON implementation (used by CoD, MoHAA, Quake3, etc.)
 * Packet format:
 *   - 4 bytes: 0xFFFFFFFF
 *   - rcon packet string (from config)
 *   - space + password
 *   - space + command
 *   - null byte termination
 */
class RCON
{
    /**
     * Game server object
     *
     * @var object
     */
    private $server;

    /**
     * Game-specific configuration array
     *
     * @var array
     */
    private $config;

    /**
     * RCON password for authentication
     *
     * @var string
     */
    private $password;

    /**
     * Constructor
     *
     * Initializes RCON handler with server details and loads game configuration.
     *
     * @param object $server_object The server database object containing IP, port, game, and RCON password
     */
    public function __construct($server_object)
    {
        $this->server = $server_object;
        $this->config = \MultiArc\get_game_config($server_object->game);
        $this->password = $server_object->rcon_password ?? '';
    }

    /**
     * Send an RCON command to the server via UDP socket
     *
     * Constructs and sends an RCON packet using the Source-style protocol.
     * Packet format: [OOB prefix] [rcon_packet] [password] [command] [null terminator]
     * Handles response parsing and cleans up protocol-specific headers.
     *
     * Security: Requires password to be set before execution.
     * Network: Uses UDP socket with 3-second timeout for both send and receive.
     *
     * @param string $command The command to send (without password)
     * @return string|false Raw response text on success, false on failure (no password, socket error, timeout, etc)
     */
    public function send($command)
    {
        if (empty($this->password)) {
            return false; // No password set
        }

        $ip = \MultiArc\resolve_public_ip($this->server->ip);
        $port = (int) $this->server->port;
        // Use public DNS-resolved IP for better external hostname resolution

        $socket = @socket_create(AF_INET, SOCK_DGRAM, SOL_UDP);
        if (!$socket) {
            return false;
        }

        socket_set_option($socket, SOL_SOCKET, SO_RCVTIMEO, ['sec' => 3, 'usec' => 0]);
        socket_set_option($socket, SOL_SOCKET, SO_SNDTIMEO, ['sec' => 3, 'usec' => 0]);

        $packet_prefix = $this->config['protocol']['rcon_packet'] ?? "\xFF\xFF\xFF\xFFrcon";
        $packet = $packet_prefix . ' ' . $this->password . ' ' . trim($command) . "\0";

        @socket_sendto($socket, $packet, strlen($packet), 0, $ip, $port);

        $response = '';
        $read = @socket_recvfrom($socket, $response, 8192, 0, $ip, $port);
        socket_close($socket);

        if ($read === false || $read === 0) {
            return false;
        }



        // Strip the standard OOB prefix
        if (substr($response, 0, 4) === "\xFF\xFF\xFF\xFF") {
            $response = substr($response, 4);
        }

        // === MOHAA / Spearhead specific: Remove leading control char + "print" or just "print\n" ===
        $response = preg_replace('/^[\x00-\x1F]*print[\n\r]?/i', '', $response);

        // Final cleanup: trim whitespace and null bytes
        $response = trim($response, " \t\r\n\0");




        return $response;
    }

    /**
     * Parse player list from server status response
     *
     * Executes 'status' command and parses output to extract player information.
     * Uses game-specific parsing configuration to handle different status formats.
     * Supports multiple status output variations including:
     * - Fixed-width field parsing (standard for most games)
     * - Dynamic parsing for games with variable-width fields (CoD4)
     * - GUID extraction for games that report it
     * - Color code handling for games with embedded color codes
     *
     * Filters out bots and invalid entries, formats ping display.
     *
     * @return array Array with keys:
     *   - 'players': Array of player objects with 'num', 'score', 'ping', 'name'
     *   - 'total': Integer count of players
     */
    public function get_players_from_status()
    {
        $raw = $this->send('status');

        if ($raw === false || trim($raw) === '') {
            return ['players' => [], 'total' => 0];
        }

        $config = $this->config['rcon_status_players'] ?? null;
        if (!$config) {
            return ['players' => [], 'total' => 0];
        }

        $lines = array_map('rtrim', explode("\n", $raw));
        $players = [];
        $in_player_section = false;

        foreach ($lines as $line_index => $line) {
            $line = rtrim($line);



            if ($line === '') {
                if ($in_player_section) {
                    break;
                }
                continue;
            }

            if (preg_match('/^[-]+\s+[-]+\s+[-]+/', $line)) {
                $in_player_section = true;
                continue;
            }

            if (!$in_player_section) {
                continue;
            }

            // Extract fixed fields
            $num_raw = substr($line, $config['num_start'], $config['num_length']);
            $score_raw = substr($line, $config['score_start'], $config['score_length']);
            $ping_raw = substr($line, $config['ping_start'], $config['ping_length']);

            $num = trim($num_raw);
            $score = trim($score_raw);
            $ping = trim($ping_raw);

            // Detect if GUID exists (for games that have it)
            $guid = substr($line, $config['guid_start'], $config['guid_length']);
            $has_guid = (strlen($guid) === $config['guid_length'] && ctype_digit($guid));

            // Default: use fixed name start
            $name_start = $has_guid ? $config['name_start_with_guid'] : $config['name_start_without_guid'];
            $name = trim(substr($line, $name_start));

            // Only use dynamic parsing if enabled in config (CoD4 only currently)
            if (!empty($config['dynamic_name']) && $config['dynamic_name']) {
                $name_raw = substr($line, 15);
                $parts_after_ping = preg_split('/\s+/', trim($name_raw));
                $name_parts = [];
                $skipped_count = 0;

                foreach ($parts_after_ping as $part) {
                    if (preg_match('/^\d{10,}$/', $part)) {
                        $skipped_count++;
                        if ($skipped_count >= 2) {
                            $name_parts = array_slice($parts_after_ping, array_key_first(array_filter($parts_after_ping, fn($k) => $parts_after_ping[$k] === $part, ARRAY_FILTER_USE_KEY)) + 1);
                            break;
                        }
                        continue;
                    }
                    if ($skipped_count >= 1) {
                        $name_parts[] = $part;
                    }
                }

                if (!empty($name_parts)) {
                    $name = trim(implode(' ', $name_parts));
                }
            }

            if (!empty($config['strip_address_from_name'])
                && preg_match('/^(.*?)\s+(?:\d+\s+)?(\[[0-9a-f:]+\]|(?:\d{1,3}\.){3}\d{1,3})(?::[-+]?\d+)?(?:\s+.*)?$/i', $name, $address_match)
            ) {
                $address = trim($address_match[2], '[]');
                if (filter_var($address, FILTER_VALIDATE_IP)) {
                    $name = trim($address_match[1]);
                }
            }

            // Names can contain spaces, color codes, and punctuation; don't parse
            // their contents as delimiters after extracting the configured field.
            $name = trim($name);

            if ($num === '' || $num === 'num' || empty($name) || stripos($name, 'bot') !== false) {
                continue;
            }

            $ping_display = match (true) {
                in_array(strtoupper($ping), ['999', 'CNL', 'ZMB', 'BOT']) => 'Connecting...',
                is_numeric($ping) && $ping !== '' => $ping . 'ms',
                default => $ping ?: '—'
            };

            $players[] = [
                'num' => $num,
                'score' => is_numeric($score) ? (int) $score : $score,
                'ping' => $ping_display,
                'name' => $name,
            ];
        }

        return [
            'players' => $players,
            'total' => count($players)
        ];
    }
}