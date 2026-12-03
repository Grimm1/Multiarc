<?php
/**
 * Game Configuration Template for MultiArc Plugin
 *
 * This is a template file that defines how the plugin queries, parses, and manages a game server.
 * Copy this file to configs/your-game-slug.php (e.g., configs/mynewgame.php)
 * and customize it for your specific game.
 *
 * Key sections:
 * - general: Basic game info for detection and display
 * - query: Port settings for querying
 * - query_behavior: How to handle response format (header, extra bytes, players)
 * - protocol: Query and RCON packets
 * - cvars: Mapping of server variables to standard keys
 * - rcon_commands: RCON commands for admin actions
 * - gametype_map: Human-readable gametype names
 * - map_names: Human-readable map names
 * - map_gametype_support: Which gametypes each map supports (optional)
 * - player_parse_regex: Custom regex for parsing player lines (optional, for line-based players)
 * - player_format: For games that embed players in cvars (optional)
 *
 * Required: 'general' and 'cvars' sections.
 * Highly recommended: 'query_behavior' with 'has_statusResponse_header' and 'getstatus_includes_players'.
 */

// ======================================
// General Game Information
// ======================================
return [
    'general' => [
        'game_name' => 'Your Game Name (e.g., My Custom Game)', // Display name in admin/frontend
        'detection_string' => 'UniqueStringInResponse', // Used to auto-detect game type (case-sensitive)
    ],

    // ======================================
    // Query Port Settings
    // ======================================
    'query' => [
        'requires_separate_qport' => false, // true if query port differs from game port (e.g., Source engine)
    ],

    // ======================================
    // Response Parsing Behavior
    // ======================================
    'query_behavior' => [
        'skip_extra_byte_after_prefix' => false, // true if game adds extra byte after \xFF\xFF\xFF\xFF (e.g., MoHAA)
        'has_statusResponse_header' => true,     // true if response starts with "statusResponse" (most id Tech games)
        'getstatus_includes_players' => true,    // true if player lines are in getstatus response
    ],

    // ======================================
    // Protocol Packets
    // ======================================
    'protocol' => [
        'query_packet' => "\xFF\xFF\xFF\xFFgetstatus", // Query packet (getstatus, getinfo, etc.)
        'rcon_packet' => "\xFF\xFF\xFF\xFFrcon",       // RCON prefix (if RCON supported)
    ],

    // ======================================
    // Cvar Mapping (Required)
    // ======================================
    'cvars' => [
        'server_name' => 'sv_hostname',      // Server name cvar
        'map' => 'mapname',                  // Current map cvar
        'gametype_raw' => 'g_gametype',      // Raw gametype value (e.g., 'tdm')
        'max_players' => 'sv_maxclients',    // Max players cvar
        'score_limit' => 'scr_dm_scorelimit', // Optional: score limit, etc.
    ],

    // ======================================
    // RCON Commands (Optional)
    // ======================================
    'rcon_commands' => [
        'change_map' => 'map {value}',              // Command to change map
        'change_gametype' => 'g_gametype {value}',  // Change gametype
        'change_hostname' => 'sv_hostname {value}', // Change server name
        'restart_map' => 'map_restart',             // Restart current map
        'fast_restart' => 'fast_restart',           // Quick restart (if available)
        'map_rotate' => 'map_rotate',               // Next map in rotation
        'kick_by_id' => 'clientkick {value}',          // Kick player by slot/ID
        'ban_by_id' => 'banClient {value}',            // Ban player by slot/ID
        'set_password' => 'g_password {value}',     // Set server password
    ],

    // ======================================
    // Gametype Mapping (Optional)
    // ======================================
    'gametype_map' => [
        'dm' => 'Deathmatch',
        'tdm' => 'Team Deathmatch',
        'sd' => 'Search & Destroy',
        // Add your game's gametype codes and names
    ],

    // ======================================
    // Map Names (Optional)
    // ======================================
    'map_names' => [
        'mp_breakout' => 'Villers-Bocage, France',
        'mp_carentan' => 'Carentan, France',
        // Add map filename => human name
    ],

    // ======================================
    // Map Gametype Support (Optional)
    // ======================================
    'map_gametype_support' => [
        'mp_breakout' => ['dm', 'tdm', 'sd'], // Which gametypes this map supports
        // Add per-map support
    ],

    // ======================================
    // Player Parsing (Optional - Line-Based)
    // ======================================
    'player_parse_regex' => [
        // Array of rules (tried in order)
        [
            'regex' => '/^(\d+)\s+(\d+)\s+"(.+)"$/', // Example for CoD: score ping "name"
            'mapping' => [
                'score' => 1,
                'ping'  => 2,
                'name'  => 3,
            ],
        ],
        // Add fallback for variants (e.g., no score)
        [
            'regex' => '/^(\d+)\s+"(.+)"$/',
            'mapping' => [
                'score' => 'N/A',
                'ping'  => 1,
                'name'  => 2,
            ],
        ],
    ],

    // ======================================
    // Player Format (Optional - Cvar-Based)
    // ======================================
    'player_format' => [
        'type' => 'indexed_cvar', // 'indexed_cvar' for games with player_0_name, player_0_score, etc.
        'max_players' => 64,
        'name_key' => 'player_{i}_name',
        'score_key' => 'player_{i}_score',
        'ping_key' => 'player_{i}_ping',
        'fallback_count_cvar' => 'sv_numclients', // Optional: cvar for player count if parsing fails
    ],
];