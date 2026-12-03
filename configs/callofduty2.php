<?php
return [
    'general' => [
        'game_name' => 'Call of Duty 2',
        'detection_string' => 'Call of Duty 2',
    ],
// Add this to each config file under 'rcon_status_players'

'rcon_status_players' => [
    'num_start'               => 0,
    'num_length'              => 3,
    'score_start'             => 4,
    'score_length'            => 5,
    'ping_start'              => 10,
    'ping_length'             => 4,
    'guid_start'              => 15,
    'guid_length'             => 6,
    'name_start_with_guid'    => 22,
    'name_start_without_guid' => 15,
    'has_color_codes'         => true,   // false for MOHAA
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
        'score_limit' => 'scr_dm_scorelimit',
    ],

    'rcon_commands' => [
        'change_map' => 'map {value}',
        'change_gametype' => 'g_gametype {value}',
        'change_hostname' => 'sv_hostname {value}',
        'restart_map' => 'map_restart',
        'fast_restart' => 'fast_restart',
        'map_rotate' => 'map_rotate',
        'kick_by_id' => 'clientkick {value}',
        'ban_by_id' => 'banClient {value}',
        'set_password' => 'g_password {value}',
        'hostname' => 'sv_hostname {value}',
    ],

    'gametype_map' => [
        'dm' => 'Deathmatch',
        'tdm' => 'Team Deathmatch',
        'sd' => 'Search & Destroy',
        'hq' => 'Headquarters',
        'ctf' => 'Capture the Flag',
        'dom' => 'Domination',
    ],

    'map_names' => [
        'mp_breakout' => 'Villers-Bocage, France',
        'mp_brecourt' => 'Brecourt, France',
        'mp_burgundy' => 'Burgundy, France',
        'mp_carentan' => 'Carentan, France',
        'mp_dawnville' => 'St. Mere Eglise, France',
        'mp_decoy' => 'El Alamein, Egypt',
        'mp_downtown' => 'Moscow, Russia',
        'mp_farmhouse' => 'Beltot, France',
        'mp_leningrad' => 'Leningrad, Russia',
        'mp_matmata' => 'Matmata, Tunisia',
        'mp_harbor' => 'Rostov, Russia',
        'mp_railyard' => 'Stalingrad, Russia',
        'mp_toujane' => 'Toujane, Tunisia',
        'mp_trainstation' => 'Caen, France',
        'mp_rhine' => 'Wallendar, Germany',
    ],

    'map_gametype_support' => [
        'mp_breakout' => ['dm', 'tdm', 'sd', 'hq', 'ctf'],
        'mp_brecourt' => ['dm', 'tdm', 'sd', 'hq', 'ctf'],
        'mp_burgundy' => ['dm', 'tdm', 'sd', 'hq', 'ctf'],
        'mp_carentan' => ['dm', 'tdm', 'sd', 'hq', 'ctf'],
        'mp_dawnville' => ['dm', 'tdm', 'sd', 'hq', 'ctf'],
        'mp_decoy' => ['dm', 'tdm', 'sd', 'hq', 'ctf'],
        'mp_downtown' => ['dm', 'tdm', 'sd', 'hq', 'ctf'],
        'mp_farmhouse' => ['dm', 'tdm', 'sd', 'hq', 'ctf'],
        'mp_leningrad' => ['dm', 'tdm', 'sd', 'hq', 'ctf'],
        'mp_matmata' => ['dm', 'tdm', 'sd', 'hq', 'ctf'],
        'mp_harbor' => ['dm', 'tdm', 'sd', 'hq', 'ctf'],
        'mp_railyard' => ['dm', 'tdm', 'hq', 'sd', 'ctf'],
        'mp_toujane' => ['dm', 'tdm', 'hq', 'sd', 'ctf'],
        'mp_trainstation' => ['dm', 'tdm', 'sd', 'hq', 'ctf'],
        'mp_rhine' => ['dm', 'tdm', 'sd', 'hq', 'ctf'],
    ],

    'player_parse_regex' => [
        [
            'regex' => '/^(\d+)\s+(\d+)\s+"(.+)"$/',
            'mapping' => ['score' => 1, 'ping' => 2, 'name' => 3],
        ],
    ],

    'rcon_supported' => true


];