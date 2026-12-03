# MultiArc - Classic Server Monitor & RCON

MultiArc is a WordPress plugin for displaying live classic game server status and administering supported servers from WordPress.

## Features

- Live status monitors for public or individually selected servers
- Server name, online state, map, game mode, player count, and player list
- Lazy-loaded frontend monitors
- 1–6-column monitor layouts with responsive breakpoints
- Per-server monitor presets and a visual CSS preset editor
- Custom map names, game types, and uploaded map images
- Drag-and-drop server ordering and public/private server controls
- Bulk delete and public-status actions
- Server RCON with map, gametype, hostname, kick, ban, restart, and raw-command controls where supported
- Frontend RCON shortcode restricted to WordPress administrators
- Unreal Tournament 99/2004 WebAdmin links
- TeamSpeak 6 status, channel, and client monitoring
- Optional RCON status refresh for games whose regular status response omits scores
- Automatic query caching and DNS/public-address handling

## Supported Servers

MultiArc includes configurations for:

- Call of Duty
- Call of Duty: United Offensive
- Call of Duty 2
- Call of Duty 4: Modern Warfare / CoD4X
- Call of Duty: World at War
- Medal of Honor: Allied Assault
- Medal of Honor: Allied Assault - Spearhead
- Medal of Honor: Allied Assault - Breakthrough
- Quake 3 Arena
- Wolfenstein: Enemy Territory
- Unreal Tournament 99
- Unreal Tournament 2004
- TeamSpeak 6

TeamSpeak 6 support is still experimental because the TeamSpeak 6 API is subject to change.

## Requirements

- WordPress 5.8 or newer
- PHP 8.0 or newer
- Outbound network access from WordPress to the configured servers
- A game server or TeamSpeak 6 server with the required query/API access

## Installation

1. Upload the `multiarc` plugin directory to `wp-content/plugins/`.
2. Activate **MultiArc - Classic Server Monitor & RCON** in WordPress.
3. Open **MultiArc** in the WordPress admin.
4. Add a server with its title, game, address, port, and any required RCON password or API key.
5. Mark the server as public if it should appear in `[multiarc]`.

## Server Setup

For each server, the admin form supports:

- Hostname or IP address
- Game-specific port
- Optional separate query port
- RCON password
- Unreal Tournament WebAdmin port and username
- TeamSpeak 6 API key
- Monitor CSS preset
- Public/private visibility
- Sort position
- Custom map names and images

For TeamSpeak 6, enter a hostname or IP and API port (default `10080`) or a full URL such as `https://example.com/ts6`. TeamSpeak 6 API keys can be generated with `apikeyadd scope=manage lifetime=0` on the TeamSpeak 6 query console.

## Shortcodes

### Monitor

Display all public servers:

```text
[multiarc]
```

Display one server by database ID:

```text
[multiarc id="123"]
```

Set the desktop grid to 2–6 columns:

```text
[multiarc columns="3"]
```

Load server statuses asynchronously after the page has rendered:

```text
[multiarc lazy="1"]
```

Parameters can be combined:

```text
[multiarc id="123" columns="2" lazy="1"]
```

The plugin accepts `columns` from 1 through 6. At narrower screen widths, the grid automatically reduces to fewer columns and then to one column.

### Frontend RCON

```text
[multiarc_rcon]
```

The console is visible only to a logged-in administrator with the `manage_options` capability. It does not expose RCON credentials to frontend JavaScript. Unreal Tournament servers can open their configured WebAdmin interface instead of using the UDP RCON controls.

## Administration

- **Servers:** Add, edit, reorder, search, filter, and delete servers. Bulk actions can enable or disable public visibility.
- **RCON Console:** Select a server and run supported RCON actions or raw commands.
- **CSS Editor:** Create reusable monitor presets, edit presets, or set one preset as the default.
- **Custom Maps:** Add display names and allowed gametypes for custom maps and upload a matching map image.

Server and preset data is stored in WordPress database tables. Full data removal is optional when uninstalling the plugin.

## Documentation

- [Usage guide](docs/usage.md)
- [Game server configuration guide](docs/GameConfigs.md)
- [RCON protocol implementation](docs/rcon-protocol.md)
- [Processing additional languages](docs/processing-additional-languages.md)

## License

Unless a file or included third-party component states otherwise, MultiArc is licensed under the [GNU General Public License, version 2 or (at your option) any later version](LICENSE) (GPL-2.0-or-later). This is the license recommended by WordPress for plugin compatibility.

The GPL permits commercial use, modification, and redistribution. When distributing the plugin or a covered modified version, follow the GPL terms, including preserving notices and providing recipients the rights and source-code access the license requires. Included third-party materials may have separate terms; verify their licenses before redistributing them.