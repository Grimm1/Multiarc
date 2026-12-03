
# MultiArc RCON Protocol Implementation

MultiArc uses classic id Tech 3 UDP RCON for supported Quake 3, MOHAA, Wolfenstein: Enemy Territory, and Call of Duty configurations. Unreal Tournament 99/2004 and TeamSpeak 6 are handled through separate query/API implementations and do not use this UDP packet format.

## Packet Format

- Prefix: `\xFF\xFF\xFF\xFFrcon`
- Space + RCON password
- Space + command
- Null byte terminator `\0`

Example raw packet:
`\xFF\xFF\xFF\xFFrcon mypassword status\0`

## Response Handling (`includes/RCON.php`)

- Strips OOB prefix `\xFF\xFF\xFF\xFF`
- Removes MOHAA/ET leading control chars + "print"
- Trims whitespace/nulls
- Returns clean response string

## Player Parsing (`get_players_from_status()`)

- Fixed-width column parsing based on config (`rcon_status_players`)
- Handles color codes (^1–^9) where enabled
- Filters bots and invalid lines

## Game-Specific Notes

- Q3A/CoD: Standard fixed columns
- MOHAA: No color codes, simpler name parsing
- ET: Wider score field

All handled via per-game config arrays.