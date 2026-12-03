<?php
return [
    'general' => [
        'game_name' => 'Medal of Honor: Allied Assault',
        'detection_string' => 'MOHAA',
    ],
    'rcon_status_scores' => true,
    'rcon_status_players' => [
    'strip_address_from_name' => true,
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
    'has_color_codes'         => false,  // No ^7 color codes in MOHAA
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
    ],

    'map_names' => [
        'dm/mohdm1' => 'Southern France',
        'dm/mohdm2' => 'Destroyed Village',
        'dm/mohdm3' => 'Remagen',
        'dm/mohdm4' => 'Crossroads',
        'dm/mohdm5' => 'Snowy Park',
        'dm/mohdm6' => 'Stalingrad',
        'dm/mohdm7' => 'Algiers',
        'obj/obj_team1' => 'The Hunt',
        'obj/obj_team2' => 'V2 Rocket Facility',
        'obj/obj_team3' => 'Omaha Beach',
        'obj/obj_team4' => 'The Bridge',
    ],

    'map_gametype_support' => [
        'dm/mohdm1' => ['1', '2', '3'],
        'dm/mohdm2' => ['1', '2', '3'],
        'dm/mohdm3' => ['1', '2', '3'],
        'dm/mohdm4' => ['1', '2', '3'],
        'dm/mohdm5' => ['1', '2', '3'],
        'dm/mohdm6' => ['1', '2', '3'],
        'dm/mohdm7' => ['1', '2', '3'],
        'obj/obj_team1' => ['4'],
        'obj/obj_team2' => ['4'],
        'obj/obj_team3' => ['4'],
        'obj/obj_team4' => ['4'],
    ],

    'player_parse_regex' => [
        [
            'regex' => '/^(\d+)\s+"(.+)"$/',
            'mapping' => ['score' => 'N/A', 'ping' => 1, 'name' => 2],
        ],
    ],
    'rcon_supported' => true


];