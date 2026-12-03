<?php
return [
    'general' => [
        'game_name' => 'Call of Duty',
        'detection_string' => 'Call of Duty',  // Appears in getstatus response
    ],

    'rcon_status_players' => [
        'num_start'               => 0,
        'num_length'              => 3,
        'score_start'             => 4,
        'score_length'            => 5,
        'ping_start'              => 10,
        'ping_length'             => 4,
        'guid_start'              => 15,
        'guid_length'             => 8,          // CoD1 uses 8-digit GUIDs
        'name_start_with_guid'    => 24,
        'name_start_without_guid' => 15,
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
        'fast_restart' => 'fast_restart',
        'map_rotate' => 'map_rotate',
        'kick_by_id' => 'clientkick {value}',
        'ban_by_id' => 'banClient {value}',
        'set_password' => 'g_password {value}',
        'hostname' => 'sv_hostname {value}',
    ],

    'gametype_map' => [
        'dm'  => 'Deathmatch',
        'tdm' => 'Team Deathmatch',
        'sd'  => 'Search & Destroy',
        're'  => 'Retrieval',
        'hq'  => 'Headquarters',
    ],

    'map_names' => [
        'mp_brecourt'      => 'Brecourt, France',
        'mp_carentan'      => 'Carentan, France',
        'mp_dawnville'     => 'St. Mere Eglise, France',
        'mp_depot'         => 'Depot',
        'mp_harbor'        => 'Harbor',
        'mp_hurtgen'       => 'Hurtgen',
        'mp_neuville'      => 'Neuville',
        'mp_pavlov'        => 'Pavlov\'s House',
        'mp_powcamp'       => 'POW Camp',
        'mp_railyard'      => 'Railyard',
        'mp_rocket'        => 'Rocket Base',
        'mp_ship'          => 'Battleship Tirpitz',
        'mp_stalingrad'    => 'Stalingrad',
        'mp_tigertown'     => 'Tiger Town',
    ],

    'map_gametype_support' => [
        'mp_brecourt'      => ['dm', 'tdm', 'sd', 're', 'hq'],
        'mp_carentan'      => ['dm', 'tdm', 'sd', 're', 'hq'],
        'mp_dawnville'     => ['dm', 'tdm', 'sd', 're', 'hq'],
        'mp_depot'         => ['dm', 'tdm', 'sd', 're', 'hq'],
        'mp_harbor'        => ['dm', 'tdm', 'sd', 're', 'hq'],
        'mp_hurtgen'       => ['dm', 'tdm', 'sd', 're', 'hq'],
        'mp_neuville'      => ['dm', 'tdm', 'sd', 're', 'hq'],
        'mp_pavlov'        => ['dm', 'tdm', 'sd', 're', 'hq'],
        'mp_powcamp'       => ['dm', 'tdm', 'sd', 're', 'hq'],
        'mp_railyard'      => ['dm', 'tdm', 'sd', 're', 'hq'],
        'mp_rocket'        => ['dm', 'tdm', 'sd', 're', 'hq'],
        'mp_ship'          => ['dm', 'tdm', 'sd', 're', 'hq'],
        'mp_stalingrad'    => ['dm', 'tdm', 'sd', 're', 'hq'],
        'mp_tigertown'     => ['dm', 'tdm', 'sd', 're', 'hq'],
    ],

    'rcon_supported' => true


];