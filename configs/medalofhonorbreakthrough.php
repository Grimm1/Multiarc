<?php
return [
    'general' => [
        'game_name' => 'Medal of Honor: Allied Assault – Breakthrough',
        'detection_string' => 'Breakthrough',  // Or fallback to 'MOHAA' if needed
    ],
    'rcon_status_scores' => true,

    'rcon_status_players' => [
        'strip_address_from_name' => true,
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
        'has_color_codes' => false,
    ],

    'query' => [
        'requires_separate_qport' => false,
    ],

    'query_behavior' => [
        'skip_extra_byte_after_prefix' => true,
        'has_statusResponse_header' => true,
        'getstatus_includes_players' => true,
    ],

    'protocol' => [
        'query_packet' => "\xFF\xFF\xFF\xFF\x02getstatus ",
        'rcon_packet' => "\xFF\xFF\xFF\xFF\x02rcon",
    ],

    'map_format' => [
        'require_slash_path' => true,
        'validation_pattern' => '#^[a-z]+/[a-z0-9_]+$#i',
        'error_message' => 'Map name must be in format: folder/mapname (e.g., dm/mohdm1 or obj/obj_team2)',
    ],

    'cvars' => [
        'server_name' => 'sv_hostname',
        'map' => 'mapname',
        'gametype_raw' => 'g_gametype',
        'max_players' => 'sv_maxclients',
        'score_limit' => 'fraglimit',
    ],

    'rcon_commands' => [
        'change_map' => 'map {value}',
        'change_gametype' => 'g_gametype {value}',
        'change_hostname' => 'sv_hostname {value}',
        'restart_map' => 'map_restart',
        'fast_restart' => 'n/a',
        'map_rotate' => 'map_rotate',
        'kick_by_id' => 'clientkick {value}',
        'ban_by_id' => 'n/a',
        'set_password' => 'g_password {value}',
        'hostname' => 'sv_hostname {value}',
    ],

    'gametype_map' => [
        '1' => 'Free for All',
        '2' => 'Team Deathmatch',
        '3' => 'Round-Based Match',
        '4' => 'Objective Match',
        '5' => 'Tug of War',
        '6' => 'Liberation',
    ],

    'map_names' => [
        // Base MOHAA DM maps
        'dm/mohdm1' => 'Southern France',
        'dm/mohdm2' => 'Destroyed Village',
        'dm/mohdm3' => 'Remagen',
        'dm/mohdm4' => 'The Crossroads',
        'dm/mohdm5' => 'Snowy Park',
        'dm/mohdm6' => 'Stalingrad',
        'dm/mohdm7' => 'Algiers',

        // Base Objective maps
        'obj/obj_team1' => 'The Hunt',
        'obj/obj_team2' => 'V2 Rocket Facility',
        'obj/obj_team3' => 'Omaha Beach',
        'obj/obj_team4' => 'The Bridge',

        // Spearhead maps
        'dm/mp_ardennes_tow' => 'Ardennes',
        'dm/mp_bahnhof_dm' => 'Bahnhof',
        'dm/mp_bazaar_dm' => 'Bazaar',
        'dm/mp_berlin_tow' => 'Berlin',
        'dm/mp_brest_dm' => 'Brest',
        'dm/mp_druckkammern_tow' => 'Druckkammern',
        'dm/mp_flughafen_tow' => 'Flughafen',
        'dm/mp_gewitter_dm' => 'Gewitter',
        'dm/mp_holland_dm' => 'Holland',
        'dm/mp_malta_dm' => 'Malta',
        'dm/mp_stadt_dm' => 'Stadt',
        'dm/mp_unterseite_dm' => 'Unterseite',
        'dm/mp_verschneit_dm' => 'Verschneit',

        // Breakthrough new maps
        'dm/mp_anzio_lib' => 'Anzio',
        'obj/mp_bizertefort_obj' => 'Bizerte Fortress',
        'lib/mp_bizerteharbor_lib' => 'Bizerte Harbor',
        'obj/mp_bologna_obj' => 'Bologna',
        'obj/mp_castello_obj' => 'Castello',
        'tow/mp_kasserline_tow' => 'Kasserine Pass',
        'tow/mp_montebattaglia_tow' => 'Monte Battaglia',
        'tow/mp_montecassino_tow' => 'Monte Cassino',
        'obj/mp_palermo_obj' => 'Palermo',
        'lib/mp_ship_lib' => 'Stuckguter',
        'lib/mp_tunisia_lib' => 'Tunisia',
    ],

    'map_gametype_support' => [
        // Base DM maps – support 1,2,3
        'dm/mohdm1' => ['1', '2', '3'],
        'dm/mohdm2' => ['1', '2', '3'],
        'dm/mohdm3' => ['1', '2', '3'],
        'dm/mohdm4' => ['1', '2', '3'],
        'dm/mohdm5' => ['1', '2', '3'],
        'dm/mohdm6' => ['1', '2', '3'],
        'dm/mohdm7' => ['1', '2', '3'],

        // Base Objective – only 4
        'obj/obj_team1' => ['4'],
        'obj/obj_team2' => ['4'],
        'obj/obj_team3' => ['4'],
        'obj/obj_team4' => ['4'],

        // Spearhead DM-style – support 1,2,3
        'dm/mp_ardennes_tow' => ['1', '2', '3'],
        'dm/mp_bahnhof_dm' => ['1', '2', '3'],
        'dm/mp_bazaar_dm' => ['1', '2', '3'],
        'dm/mp_berlin_tow' => ['1', '2', '3'],
        'dm/mp_brest_dm' => ['1', '2', '3'],
        'dm/mp_druckkammern_tow' => ['1', '2', '3'],
        'dm/mp_flughafen_tow' => ['1', '2', '3'],
        'dm/mp_gewitter_dm' => ['1', '2', '3'],
        'dm/mp_holland_dm' => ['1', '2', '3'],
        'dm/mp_malta_dm' => ['1', '2', '3'],
        'dm/mp_stadt_dm' => ['1', '2', '3'],
        'dm/mp_unterseite_dm' => ['1', '2', '3'],
        'dm/mp_verschneit_dm' => ['1', '2', '3'],

        // Tug of War maps – support 5 (and often 1,2,3 too)
        'dm/mp_ardennes_tow' => ['1', '2', '3', '5'],
        'dm/mp_berlin_tow' => ['1', '2', '3', '5'],
        'dm/mp_druckkammern_tow' => ['1', '2', '3', '5'],
        'dm/mp_flughafen_tow' => ['1', '2', '3', '5'],

        // Breakthrough new maps
        'dm/mp_anzio_lib' => ['1', '2', '3', '6'], // Liberation
        'obj/mp_bizertefort_obj' => ['1', '2', '3', '4'],
        'lib/mp_bizerteharbor_lib' => ['1', '2', '3', '6'],
        'obj/mp_bologna_obj' => ['1', '2', '3', '4'],
        'obj/mp_castello_obj' => ['1', '2', '3', '4'],
        'tow/mp_kasserline_tow' => ['1', '2', '3', '5'],
        'tow/mp_montebattaglia_tow' => ['1', '2', '3', '5'],
        'tow/mp_montecassino_tow' => ['1', '2', '3', '5'],
        'obj/mp_palermo_obj' => ['1', '2', '3', '4'],
        'lib/mp_ship_lib' => ['1', '2', '3', '6'],
        'lib/mp_tunisia_lib' => ['1', '2', '3', '6'],
    ],

    'player_parse_regex' => [
        [
            'regex' => '/^(\d+)\s+"(.+)"$/',
            'mapping' => ['score' => 'N/A', 'ping' => 1, 'name' => 2],
        ],
    ],
    'rcon_supported' => true


];