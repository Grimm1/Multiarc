<?php
// c:\wamp64\www\wp-content\plugins\multiarc\configs\quake3arena.php
return [
    'general' => [
        'game_name' => 'Quake 3 Arena',
        'detection_string' => 'Q3A',
    ],

    'rcon_status_players' => [
        'num_start'               => 0,
        'num_length'              => 3,
        'score_start'             => 4,
        'score_length'            => 5,
        'ping_start'              => 10,
        'ping_length'             => 4,
        'guid_start'              => 0,  // No GUID
        'name_start_with_guid'    => 15,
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
        'ban_by_id' => 'banclient {value}',
        'set_password' => 'g_password {value}',
    ],

    'gametype_map' => [
        '0' => 'Free For All',
        '1' => 'Tournament (1v1)',
        '3' => 'Team Deathmatch',
        '4' => 'Capture The Flag',
    ],

    'map_names' => [
        'q3dm1'   => 'Arena Gate',
        'q3dm2'   => 'House of Pain',
        'q3dm3'   => 'Arena of Death',
        'q3dm4'   => 'The Place of Many Deaths',
        'q3dm5'   => 'The Forgotten Place',
        'q3dm6'   => 'The Camping Grounds',
        'q3dm7'   => 'Temple of Retribution',
        'q3dm8'   => 'Brimstone Abbey',
        'q3dm9'   => 'Hero\'s Keep',
        'q3dm10'  => 'The Nameless Place',
        'q3dm11'  => 'Deva Station',
        'q3dm12'  => 'The Dredwerkz',
        'q3dm13'  => 'Lost World',
        'q3dm14'  => 'Grim Dungeons',
        'q3dm15'  => 'Demon Keep',
        'q3dm16'  => 'Boulder Ravine',
        'q3dm17'  => 'The Longest Yard',
        'q3dm18'  => 'Space Chamber',
        'q3dm19'  => 'Apocalypse Void',
        'q3tourney1' => 'Power Station 0218',
        'q3tourney2' => 'The Proving Grounds',
        'q3tourney3' => 'Hell\'s Gate',
        'q3tourney4' => 'Vertical Vengeance',
        'q3tourney5' => 'Fatal Instinct',
        'q3tourney6' => 'Beyond Reality',
        'q3ctf1'  => 'Dueling Keeps',
        'q3ctf2'  => 'Troubled Waters',
        'q3ctf3'  => 'The Stronghold',
        'q3ctf4'  => 'Space CTF',
    ],

'map_gametype_support' => [
    // Standard DM maps (mostly single/ffa + some team)
    'q3dm1'   => ['0', '1'],                  // single ffa tourney
    'q3dm2'   => ['0', '1'],                  // single ffa tourney
    'q3dm3'   => ['0'],                       // single ffa
    'q3dm4'   => ['0'],                       // single ffa
    'q3dm5'   => ['0'],                       // single ffa
    'q3dm6'   => ['0', '3'],                  // single ffa team
    'q3dm7'   => ['0', '3'],                  // single ffa team
    'q3dm8'   => ['0', '3'],                  // single ffa team
    'q3dm9'   => ['0', '3'],                  // single ffa team
    'q3dm10'  => ['0'],                       // single ffa
    'q3dm11'  => ['0'],                       // single ffa
    'q3dm12'  => ['0', '3'],                  // single ffa team
    'q3dm13'  => ['0'],                       // single ffa
    'q3dm14'  => ['0', '3'],                  // single ffa team
    'q3dm15'  => ['0', '3'],                  // single ffa team
    'q3dm16'  => ['0'],                       // single ffa (The Bouncy Map)
    'q3dm17'  => ['0'],                       // single ffa (The Longest Yard)
    'q3dm18'  => ['0'],                       // single ffa (Space Chamber)
    'q3dm19'  => ['0'],                       // single ffa (Apocalypse Void)

    // Tourney maps (primarily 1v1 but often support others)
    'q3tourney1' => ['0', '1'],               // single ffa tourney
    'q3tourney2' => ['0', '1'],               // single ffa tourney
    'q3tourney3' => ['0', '1'],               // single ffa tourney
    'q3tourney4' => ['0', '1', '3'],          // single ffa tourney team
    'q3tourney5' => ['0', '1'],               // single ffa tourney
    'q3tourney6' => ['0', '1'],               // single ffa tourney (The Very End Of You)

    // Dedicated CTF maps (only CTF)
    'q3ctf1'  => ['4'],                       // ctf
    'q3ctf2'  => ['4'],                       // ctf
    'q3ctf3'  => ['4'],                       // ctf
    'q3ctf4'  => ['4'],                       // ctf

    // Extra CTF variant
    'q3tourney6_ctf' => ['4'],                // ctf

    // Pro/point release maps (enhanced versions)
    'pro-q3tourney2' => ['0', '1', '3'],      // tourney ffa team
    'pro-q3tourney4' => ['0', '1', '3'],      // tourney ffa team
    'pro-q3dm6'      => ['0', '1', '3'],      // tourney ffa team
    'pro-q3dm13'     => ['0', '1', '3'],      // tourney ffa team
],
'rcon_supported' => true


];