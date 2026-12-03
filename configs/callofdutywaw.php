<?php
return [
    'general' => [
        'game_name' => 'Call of Duty: World at War',
        'detection_string' => 'World at War',
    ],
    'rcon_status_players' => [
        'num_start' => 0,
        'num_length' => 3,
        'score_start' => 4,
        'score_length' => 5,
        'ping_start' => 10,
        'ping_length' => 4,
        'guid_start' => 15,
        'guid_length' => 6,
        'name_start_with_guid' => 22,
        'name_start_without_guid' => 15,
        'has_color_codes' => true,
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
        'twar' => 'War',
        'ctf' => 'Capture the Flag',
    ],
    'map_names' => [
        // Base game
        'mp_airfield' => 'Airfield',
        'mp_asylum' => 'Asylum',
        'mp_castle' => 'Castle',
        'mp_courtyard' => 'Courtyard',
        'mp_dome' => 'Dome',
        'mp_downfall' => 'Downfall',
        'mp_hangar' => 'Hangar',
        'mp_makin' => 'Makin',
        'mp_outskirts' => 'Outskirts',
        'mp_roundhouse' => 'Roundhouse',
        'mp_seelow' => 'Seelow',

        // Bonus / Patch
        'mp_makin_day' => 'Makin Day',

        // DLC (retail PC, using console codenames where applicable)
        'mp_shrine' => 'Cliffside',
        'mp_suburban' => 'Upheaval',
        'mp_nachtfeuer' => 'Nightfire',
        'mp_subway' => 'Subway',
        'mp_kneedeep' => 'Knee Deep',
        'mp_docks' => 'Sub Pens',
        'mp_kwai' => 'Banzai',
        'mp_vodka' => 'Revolution',
        'mp_stalingrad' => 'Corrosion',

        // Map Pack 3
        'mp_bgate' => 'Breach',
        'mp_drum' => 'Battery',
    ],

    'map_gametype_support' => [
        // Base game
        'mp_airfield' => ['dm', 'tdm', 'sd', 'sab', 'dom', 'koth', 'twar', 'ctf'],
        'mp_asylum' => ['dm', 'tdm', 'sd', 'sab', 'dom', 'koth', 'twar', 'ctf'],
        'mp_castle' => ['dm', 'tdm', 'sd', 'sab', 'dom', 'koth', 'twar', 'ctf'],
        'mp_courtyard' => ['dm', 'tdm', 'sd', 'sab', 'dom', 'koth', 'twar', 'ctf'],
        'mp_dome' => ['dm', 'tdm', 'sd', 'sab', 'dom', 'koth', 'twar', 'ctf'],
        'mp_downfall' => ['dm', 'tdm', 'sd', 'sab', 'dom', 'koth', 'twar', 'ctf'],
        'mp_hangar' => ['dm', 'tdm', 'sd', 'sab', 'dom', 'koth', 'twar', 'ctf'],
        'mp_makin' => ['dm', 'tdm', 'sd', 'sab', 'dom', 'koth', 'twar', 'ctf'],
        'mp_outskirts' => ['dm', 'tdm', 'sd', 'sab', 'dom', 'koth', 'twar', 'ctf'],
        'mp_roundhouse' => ['dm', 'tdm', 'sd', 'sab', 'dom', 'koth', 'twar', 'ctf'],
        'mp_seelow' => ['dm', 'tdm', 'sd', 'sab', 'dom', 'koth', 'twar', 'ctf'],

        // Bonus
        'mp_makin_day' => ['dm', 'tdm', 'sd', 'sab', 'dom', 'koth', 'twar', 'ctf'],

        // DLC
        'mp_shrine' => ['dm', 'tdm', 'sd', 'sab', 'dom', 'koth', 'twar', 'ctf'], // Cliffside
        'mp_suburban' => ['dm', 'tdm', 'sd', 'sab', 'dom', 'koth', 'twar', 'ctf'], // Upheaval
        'mp_nachtfeuer' => ['dm', 'tdm', 'sd', 'sab', 'dom', 'koth', 'ctf'],        // Nightfire (no War)
        'mp_subway' => ['dm', 'tdm', 'sd', 'sab', 'dom', 'koth', 'twar', 'ctf'], // Subway
        'mp_kneedeep' => ['dm', 'tdm', 'sd', 'sab', 'dom', 'koth', 'twar', 'ctf'], // Knee Deep
        'mp_docks' => ['dm', 'tdm', 'sd', 'sab', 'dom', 'koth', 'twar', 'ctf'], // Sub Pens
        'mp_kwai' => ['dm', 'tdm', 'sd', 'sab', 'dom', 'koth', 'twar', 'ctf'], // Banzai
        'mp_vodka' => ['dm', 'tdm', 'sd', 'sab', 'dom', 'koth', 'twar', 'ctf'], // Revolution
        'mp_stalingrad' => ['dm', 'tdm', 'sd', 'sab', 'dom', 'koth', 'twar', 'ctf'], // Corrosion

        // Map Pack 3
        'mp_bgate' => ['dm', 'tdm', 'sd', 'sab', 'dom', 'koth', 'twar', 'ctf'], // Breach
        'mp_drum' => ['dm', 'tdm', 'sd', 'sab', 'dom', 'koth', 'ctf'],        // Battery (no War)
    ],

    'player_parse_regex' => [
        [
            'regex' => '/^(\d+)\s+(\d+)\s+"(.+)"$/',
            'mapping' => ['score' => 1, 'ping' => 2, 'name' => 3],
        ],
    ],
    'rcon_supported' => true


];