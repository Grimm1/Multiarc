# MULTIARC – Game Server Configuration Files

## Overview

These PHP configuration files (located in `/configs/`) define exactly how MultiArc communicates with each supported classic game server. Each file returns a simple PHP array that tells the plugin:

- How to query server status
- How to parse responses
- How to send RCON commands
- How to display human-readable names

Most configs share a common array structure, although protocol-specific entries differ. TeamSpeak 6 is API-based and uses a small configuration containing display metadata.

---

## Query Port Handling

Most games (Quake 3 / id Tech 3 derivatives like MOHAA, CoD1–WaW) use the same port for both gameplay and status queries (getstatus / RCON). A few rare engines require a separate query port. To support both cases cleanly, we added:

```php
'query' => [
    'requires_separate_qport' => false,  // true only if query port ≠ game port
],
```

Currently, no supported game requires this — all use the same port. This flag exists for future compatibility (e.g., Source engine mods).

---

## Configuration Sections – Full Breakdown

### `general`

Basic identification and display info.

```php
'general' => [
    'game_name'        => 'Call of Duty 2',                 // Shown in monitor & admin
    'detection_string' => 'Call of Duty 2',                 // Auto-detects correct config
],
```

### `protocol`

Raw packet prefixes used for querying and RCON.

```php
'protocol' => [
    'query_packet' => "\xFF\xFF\xFF\xFFgetstatus",          // Status query packet
    'rcon_packet'  => "\xFF\xFF\xFF\xFFrcon",               // RCON prefix (password follows)
],
```

### `query`

Query-specific behavior.

```php
'query' => [
    'requires_separate_qport' => false,
],
```

### `cvars`

Maps game-specific variable names to standardized keys used throughout the plugin.

```php
'cvars' => [
    'server_name'   => 'sv_hostname',     // Current server name (shown everywhere)
    'map'           => 'mapname',
    'gametype_raw'  => 'g_gametype',
    'max_players'   => 'sv_maxclients',
    'score_limit'   => 'fraglimit',      // or scr_*_scorelimit in CoD
],
```

### `rcon_commands`

Templates for common admin actions. Use with `str_replace('{value}', $input, $template)`.

```php
'rcon_commands' => [
    'change_map'        => 'map {value}',
    'change_gametype'   => 'g_gametype {value}',
    'change_hostname'   => 'sv_hostname {value}',   // New: live name editing
    'restart_map'       => 'map_restart',
    'fast_restart'      => 'fast_restart',          // 'n/a' if not supported
    'map_rotate'        => 'map_rotate',
    'kick_by_id'        => 'clientkick {value}',
    'ban_by_id'         => 'banClient {value}',     // 'n/a' if not supported
    'set_password'      => 'g_password {value}',
],
```

### `rcon_status_scores` (Optional)

Set this to `true` for games whose public status query omits player scores but whose
RCON `status` command includes them. The monitor will use the configured RCON
password server-side to request the read-only `status` command, and only display
the returned player data when that request succeeds. Without an RCON password,
the monitor continues to use the normal query response. Results are cached for
10 seconds to limit extra requests. MOH configs also strip a trailing validated
player IP and port from the returned name before it can be displayed.

```php
'rcon_status_scores' => true,
```

### `gametype_map`

Converts raw gametype codes to readable names.

```php
'gametype_map' => [
    'dm'  => 'Deathmatch',
    'tdm' => 'Team Deathmatch',
    'sd'  => 'Search & Destroy',
    '1'   => 'Free for All',          // MOHAA uses numbers
],
```

### `map_names` (Optional but recommended)

Human-readable map names for display.

```php
'map_names' => [
    'mp_carentan'     => 'Carentan, France',
    'dm/mohdm1'       => 'Southern France',
    'mp_uo_berlin'    => 'Berlin, Germany',
],
```

### `map_gametype_support` (Optional)

Defines which gametypes are valid on each map (used in RCON console dropdowns).
Most idtech3 engine games have an Arena file (or files) that contain the gameptype support on a per map basis
Arena files can be used to compile the gametype support.

### `webrcon` (Optional – Unreal Tournament only)

**Available only for Unreal Tournament 99 and UT2004.** Enables link to the built-in web admin interface.

```php
'webrcon' => [
    'supported' => true,
    'default_port_offset' => 0,        // Port offset from game port (usually 0 = same port)
    'default_username' => 'admin',     // Default web admin username
    'uses_separate_password' => false, // Uses same AdminPassword as RCON
],
```

**How it works:**
- When you set `webrcon_port` on a UT server in the admin panel, a "WebAdmin" button appears in the RCON console
- Clicking it opens the server's built-in web interface (http://servername:port)
- Log in with `webrcon_username` and your server's admin password
- Access server config, player management, and map voting through the web UI

**Setup:**
1. In your UT server configuration, set `AdminPassword` (or keep the default)
2. Enable the web admin interface on your server (usually Port 8080 or 25595 for UT2004)
3. In MultiArc admin panel, enter the `WebAdmin Port` for that server (e.g., 8080)
4. Optionally set a custom `WebAdmin Username` (defaults to "Admin")

---

## Currently Supported Games

- `medalofhonoraa.php` → Medal of Honor: Allied Assault (base)
- `medalofhonorspearhead.php` → MOHAA: Spearhead
- `medalofhonorbreakthrough.php` → MOHAA: Breakthrough (supported but untested)
- `callofduty1.php` → Call of Duty 1
- `callofduty_uo.php` → Call of Duty: United Offensive
- `callofduty2.php` → Call of Duty 2
- `callofduty4.php` → Call of Duty 4: Modern Warfare / CoD4X
- `callofdutywaw.php` → Call of Duty: World at War
- `wolfensteinenemyterritory.php` → Wolfenstein E.T.
- `quake3arena.php` → Quake 3 Arena
- `unrealtournament99.php` → Unreal Tournament 99 (query-only; includes web admin support)
- `unrealtournament2004.php` → Unreal Tournament 2004 (query + web admin support)
- `ts6.php` → TeamSpeak 6 (API-based monitoring)

## Adding a New Game

1. Copy an existing config (e.g., `callofduty2.php`)
2. Rename to your game slug: `mynewgame.php`
3. Update:
   - `general` → game name & detection string
   - `protocol` → correct query/rcon packets
   - `cvars` → correct variable names
   - `rcon_commands` → supported commands
   - `gametype_map` → your gametype codes
   - (Optional) Add `map_names` and `map_gametype_support`

That's it — your new game will instantly appear in server setup and monitors!

---

Enjoy unified, rock-solid monitoring and control across all your classic servers!

**— Grimm**
**December 2025**

