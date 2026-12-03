# MultiArc Usage Guide

## Overview

MultiArc monitors classic game servers and TeamSpeak 6 servers and provides optional RCON or WebAdmin administration from WordPress.

## Features

- Server name, online state, map, gametype, player count, and player list
- Public/private server visibility and configurable display order
- Grid and lazy-loading shortcode options
- Custom map names, gametypes, and images
- Monitor CSS presets
- RCON controls for supported id Tech 3 servers
- Unreal Tournament WebAdmin links
- TeamSpeak 6 API monitoring

## Installation

1. Upload the `multiarc` folder to `/wp-content/plugins/`
2. Activate the plugin through the WordPress admin
3. Configure your game servers in the MultiArc admin menu

## Server Configuration

### Adding a Server

1. Go to **MultiArc** > **Servers** in your WordPress admin
2. Click **Add New Server**
3. Fill in the details:
   - **Title**: Display name for the server
   - **Game**: Select the game type
   - **Address**: IP address, hostname, or full URL
   - **Port**: Game/API port
   - **Query Port**: Optional separate query port
   - **RCON Password**: Required only for RCON-enabled games
   - **Web RCON**: Unreal Tournament WebAdmin port and username
   - **API Key**: TeamSpeak 6 manage/API key
   - **Monitor Preset**: CSS appearance for this server
   - **Public**: Include the server in `[multiarc]`

### Custom Maps

After adding a server, you can add custom map names:

1. Edit the server
2. In the "Custom Maps" section, add map filenames and their display names
3. This helps users identify custom maps with readable names

## Shortcodes

### [multiarc] - Server Monitor

Display server status monitors on any page or post.

#### Basic Usage
```
[multiarc]
```
Displays all public servers in the selected grid.

#### Parameters
- `id`: Display one server by its database ID
- `columns`: Number of desktop columns (1–6, default: 1)
- `lazy`: Load statuses asynchronously (1 = on, 0 = off, default: 0)

#### Examples
```
[multiarc id="1"]
[multiarc columns="3"]
[multiarc lazy="1"]
[multiarc columns="2" lazy="1"]
```

### [multiarc_rcon] - Frontend RCON Console

Provides a web-based RCON console for administrators.

```
[multiarc_rcon]
```

Only logged-in users with the `manage_options` capability can see or use the console. The console provides status and supported controls for RCON-capable servers and an external WebAdmin link for UT99/UT2004.

## Supported Games

- Call of Duty: United Offensive
- Call of Duty 1
- Call of Duty 2
- Call of Duty 4: Modern Warfare
- Call of Duty: World at War
- Medal of Honor: Allied Assault
- Medal of Honor: Breakthrough
- Medal of Honor: Spearhead
- Quake 3 Arena
- Unreal Tournament 99
- Unreal Tournament 2004
- TeamSpeak 6
- Wolfenstein: Enemy Territory

UT99 and UT2004 use their game query protocols and optional WebAdmin links; they do not provide UDP RCON controls in the current implementation.

## Customization

### CSS Presets

Create custom CSS presets for different server styles:

1. Go to **MultiArc** > **CSS Editor**
2. Create a new preset
3. Assign presets to servers in the server settings

### Adding New Games

To add support for additional games:

1. Create a new config file in `configs/yourgame.php`
2. Define the game configuration array with protocol, query, and parsing rules
3. See existing config files for examples

## Troubleshooting

### Server Not Showing Online

- Check server IP and ports
- Ensure the server is publicly accessible
- Verify game configuration matches the server

### RCON Not Working

- Confirm RCON password is correct
- Check server RCON settings
- Ensure proper permissions

### Performance Issues

- Use lazy loading for multiple servers
- Reduce the number of columns on mobile devices
- Check server response times

## Requirements

- WordPress 5.8 or newer
- PHP 8.0 or newer
- Network access to the configured game/API ports

## Support

For issues or feature requests, check the plugin documentation or contact the developer.
