<?php
return [
    'general' => [
        'game_name' => 'Call of Duty: United Offensive',
        'detection_string' => 'United Offensive',  // Check for 'fs_game' cvar = 'uo' if needed
    ],

    'rcon_status_players' => [
        'num_start'               => 0,
        'num_length'              => 3,
        'score_start'             => 4,
        'score_length'            => 5,
        'ping_start'              => 10,
        'ping_length'             => 4,
        'guid_start'              => 15,
        'guid_length'             => 8,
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
        'dm'    => 'Deathmatch',
        'tdm'   => 'Team Deathmatch',
        'sd'    => 'Search & Destroy',
        'retr'  => 'Retrieval',
        'bel'   => 'Behind Enemy Lines',
        'dom'   => 'Domination',
        'ctf'   => 'Capture the Flag',
    ],

    'map_names' => [
        // UO-specific maps
        'mp_uo_arnhem'         => 'Arnhem, Netherlands',
        'mp_uo_berlin'         => 'Berlin, Germany',
        'mp_uo_foy'            => 'Foy, Belgium',
        'mp_uo_italy'          => 'Sicily, Italy',
        'mp_uo_kharkov'        => 'Kharkov, Ukraine',
        'mp_uo_kursk'          => 'Kursk, Russia',
        'mp_uo_ponyri'         => 'Ponyri, Russia',
        'mp_uo_rhinevalley'    => 'Rhine Valley, Germany',
        'mp_uo_sicily'         => 'Sicily, Italy',
        'mp_uo_stanjel'        => 'Stanjel, Slovenia',
        'mp_uo_vimyridge'      => 'Vimy Ridge, France',
        // CoD1 maps playable in UO (prefixed with mp_ in UO)
        'mp_brecourt'          => 'Brecourt, France',
        'mp_carentan'          => 'Carentan, France',
        'mp_dawnville'         => 'St. Mere Eglise, France',
        'mp_depot'             => 'Depot',
        'mp_harbor'            => 'Harbor',
        'mp_hurtgen'           => 'Hurtgen',
        'mp_neuville'          => 'Neuville',
        'mp_pavlov'            => 'Pavlov\'s House',
        'mp_powcamp'           => 'POW Camp',
        'mp_railyard'          => 'Railyard',
        'mp_rocket'            => 'Rocket Base',
        'mp_ship'              => 'Battleship Tirpitz',
        'mp_stalingrad'        => 'Stalingrad',
        'mp_tigertown'         => 'Tiger Town',
    ],

    'map_gametype_support' => [
        // UO-specific maps (support all UO gametypes)
        'mp_uo_arnhem'         => ['dm', 'tdm', 'sd', 'retr', 'bel', 'dom', 'ctf'],
        'mp_uo_berlin'         => ['dm', 'tdm', 'sd', 'retr', 'bel', 'dom', 'ctf'],
        'mp_uo_foy'            => ['dm', 'tdm', 'sd', 'retr', 'bel', 'dom', 'ctf'],
        'mp_uo_italy'          => ['dm', 'tdm', 'sd', 'retr', 'bel', 'dom', 'ctf'],
        'mp_uo_kharkov'        => ['dm', 'tdm', 'sd', 'retr', 'bel', 'dom', 'ctf'],
        'mp_uo_kursk'          => ['dm', 'tdm', 'sd', 'retr', 'bel', 'dom', 'ctf'],
        'mp_uo_ponyri'         => ['dm', 'tdm', 'sd', 'retr', 'bel', 'dom', 'ctf'],
        'mp_uo_rhinevalley'    => ['dm', 'tdm', 'sd', 'retr', 'bel', 'dom', 'ctf'],
        'mp_uo_sicily'         => ['dm', 'tdm', 'sd', 'retr', 'bel', 'dom', 'ctf'],
        'mp_uo_stanjel'        => ['dm', 'tdm', 'sd', 'retr', 'bel', 'dom', 'ctf'],
        'mp_uo_vimyridge'      => ['dm', 'tdm', 'sd', 'retr', 'bel', 'dom', 'ctf'],
        // CoD1 maps in UO
        // These support base CoD1 modes + BEL (all maps)
        // DOM and CTF only on select maps per UO patch notes
        'mp_brecourt'          => ['dm', 'tdm', 'sd', 'retr', 'bel'],
        'mp_carentan'          => ['dm', 'tdm', 'sd', 'retr', 'bel', 'dom', 'ctf'], // DOM/CTF added in UO patch
        'mp_dawnville'         => ['dm', 'tdm', 'sd', 'retr', 'bel', 'dom', 'ctf'], // DOM/CTF added
        'mp_depot'             => ['dm', 'tdm', 'sd', 'retr', 'bel'],
        'mp_harbor'            => ['dm', 'tdm', 'sd', 'retr', 'bel'],
        'mp_hurtgen'           => ['dm', 'tdm', 'sd', 'retr', 'bel'],
        'mp_neuville'          => ['dm', 'tdm', 'sd', 'retr', 'bel'],
        'mp_pavlov'            => ['dm', 'tdm', 'sd', 'retr', 'bel'],
        'mp_powcamp'           => ['dm', 'tdm', 'sd', 'retr', 'bel'],
        'mp_railyard'          => ['dm', 'tdm', 'sd', 'retr', 'bel'],
        'mp_rocket'            => ['dm', 'tdm', 'sd', 'retr', 'bel'],
        'mp_ship'              => ['dm', 'tdm', 'sd', 'retr', 'bel'],
        'mp_stalingrad'        => ['dm', 'tdm', 'sd', 'retr', 'bel'],
        'mp_tigertown'         => ['dm', 'tdm', 'sd', 'retr', 'bel', 'dom', 'ctf'], // DOM/CTF added
    ],

    'rcon_supported' => true


];