<?php
return [
    'general' => [
        'game_name' => 'Call of Duty 4: Modern Warfare (incl. CoD4X)',
        'detection_string' => 'CoD4',
    ],
'rcon_status_players' => [
    'num_start'               => 0,
    'num_length'              => 3,
    'score_start'             => 4,
    'score_length'            => 5,
    'ping_start'              => 10,
    'ping_length'             => 4,
    'guid_start'              => 15,           // start of playerID
    'guid_length'             => 50,           // large buffer to skip both IDs
    'name_start_with_guid'    => 65,           // safe fallback if needed
    'name_start_without_guid' => 15,
    'has_color_codes'         => true,
    'dynamic_name'            => true,         // NEW: enables dynamic name detection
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
        'sab' => 'Sabotage',
        'dom' => 'Domination',
        'koth' => 'Headquarters',
        'war' => 'War',
    ],

    'map_names' => [
        'mp_afghan' => 'Afghan',
        'mp_backlot' => 'Backlot',
        'mp_bloc' => 'Bloc',
        'mp_bog' => 'Bog',
        'mp_broadcast' => 'Broadcast',
        'mp_carentan' => 'Chinatown',
        'mp_cargoship' => 'Wet Work',
        'mp_citystreets' => 'District',
        'mp_convoy' => 'Ambush',
        'mp_countdown' => 'Countdown',
        'mp_crash' => 'Crash',
        'mp_creek' => 'Creek',
        'mp_crossfire' => 'Crossfire',
        'mp_farm' => 'Downpour',
        'mp_killhouse' => 'Killhouse',
        'mp_overgrown' => 'Overgrown',
        'mp_pipeline' => 'Pipeline',
        'mp_shipment' => 'Shipment',
        'mp_showdown' => 'Showdown',
        'mp_strike' => 'Strike',
        'mp_vacant' => 'Vacant',
    ],

    'map_gametype_support' => [
        'mp_afghan' => ['dm', 'tdm', 'sd', 'sab', 'dom', 'koth', 'war'],
        'mp_backlot' => ['dm', 'tdm', 'sd', 'sab', 'dom', 'koth', 'war'],
        'mp_bloc' => ['dm', 'tdm', 'sd', 'sab', 'dom', 'koth', 'war'],
        'mp_bog' => ['dm', 'tdm', 'sd', 'sab', 'dom', 'koth', 'war'],
        'mp_broadcast' => ['dm', 'tdm', 'sd', 'sab', 'dom', 'koth', 'war'],
        'mp_carentan' => ['dm', 'tdm', 'sd', 'sab', 'dom', 'koth', 'war'],
        'mp_cargoship' => ['dm', 'tdm', 'sd', 'sab', 'dom', 'koth', 'war'],
        'mp_citystreets' => ['dm', 'tdm', 'sd', 'sab', 'dom', 'koth', 'war'],
        'mp_convoy' => ['dm', 'tdm', 'sd', 'sab', 'dom', 'koth', 'war'],
        'mp_countdown' => ['dm', 'tdm', 'sd', 'sab', 'dom', 'koth', 'war'],
        'mp_crash' => ['dm', 'tdm', 'sd', 'sab', 'dom', 'koth', 'war'],
        'mp_creek' => ['dm', 'tdm', 'sd', 'sab', 'dom', 'koth', 'war'],
        'mp_crossfire' => ['dm', 'tdm', 'sd', 'sab', 'dom', 'koth', 'war'],
        'mp_farm' => ['dm', 'tdm', 'sd', 'sab', 'dom', 'koth', 'war'],
        'mp_killhouse' => ['dm', 'tdm', 'sd', 'sab', 'dom', 'koth', 'war'],
        'mp_overgrown' => ['dm', 'tdm', 'sd', 'sab', 'dom', 'koth', 'war'],
        'mp_pipeline' => ['dm', 'tdm', 'sd', 'sab', 'dom', 'koth', 'war'],
        'mp_shipment' => ['dm', 'tdm', 'sd', 'sab', 'dom', 'koth', 'war'],
        'mp_showdown' => ['dm', 'tdm', 'sd', 'sab', 'dom', 'koth', 'war'],
        'mp_strike' => ['dm', 'tdm', 'sd', 'sab', 'dom', 'koth', 'war'],
        'mp_vacant' => ['dm', 'tdm', 'sd', 'sab', 'dom', 'koth', 'war'],
    ],

    'player_parse_regex' => [
        [
            'regex' => '/^(\d+)\s+(\d+)\s+"(.+)"$/',
            'mapping' => ['score' => 1, 'ping' => 2, 'name' => 3],
        ],
    ],

    'rcon_supported' => true


];