<?php
// c:\wamp64\www\wp-content\plugins\multiarc\configs\wolfensteinenemyterritory.php this is currently untested
return [
    'general' => [
        'game_name' => 'Wolfenstein: Enemy Territory',
        'detection_string' => 'ET',
    ],

    'rcon_status_players' => [
        'num_start'               => 0,
        'num_length'              => 3,
        'score_start'             => 4,
        'score_length'            => 6,
        'ping_start'              => 11,
        'ping_length'             => 5,
        'guid_start'              => 0,  // No GUID in player lines
        'name_start_with_guid'    => 17,
        'name_start_without_guid' => 17,
        'has_color_codes'         => true,
    ],

    'query' => [
        'requires_separate_qport' => false,
    ],

    'query_behavior' => [
        'has_statusResponse_header' => true,
        'getstatus_includes_players' => true,
    ],

    'protocol' => [
        'query_packet' => "\xFF\xFF\xFF\xFFgetstatus",
        'rcon_packet' => "\xFF\xFF\xFF\xFFrcon",
    ],

    'cvars' => [
        'server_name' => 'sv_hostname',
        'map' => 'mapname',
        'gametype_raw' => 'g_gametype',
        'max_players' => 'sv_maxclients',
    ],

    'rcon_commands' => [
        'change_map' => 'map {value}',
        'change_gametype' => 'g_gametype {value}',
        'change_hostname' => 'sv_hostname {value}',
        'restart_map' => 'map_restart',
        'map_rotate' => 'map_rotate',
        'kick_by_id' => 'clientkick {value}',
        'ban_by_id' => 'n/a',  // ET uses ban lists differently
        'set_password' => 'g_password {value}',
    ],

    'gametype_map' => [
        '2' => 'Multiplayer',      // Default MP
        '3' => 'Objective',
        '4' => 'Stopwatch',
        '5' => 'Campaign',
        '6' => 'Last Man Standing',
    ],

    'map_names' => [
        'battery'     => 'Seawall Battery',
        'goldrush'    => 'Gold Rush',
        'oasis'       => 'Siwa Oasis',
        'radar'       => 'Würzburg Radar',
        'railgun'     => 'Rail Gun',
        'fueldump'    => 'Fuel Dump',
    ],

    'map_gametype_support' => [
        // Most official maps support Objective/Stopwatch/Campaign
        'battery'     => ['3', '4', '5'],
        'goldrush'    => ['3', '4', '5'],
        'oasis'       => ['3', '4', '5'],
        'radar'       => ['3', '4', '5'],
        'railgun'     => ['3', '4', '5'],
        'fueldump'    => ['3', '4', '5'],
    ],
    'rcon_supported' => true


];