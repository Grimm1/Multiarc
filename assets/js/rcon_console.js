/**
 * MultiArc RCON Console – Admin Backend
 *
 * Full-featured remote console for classic id Tech 3 game servers.
 * Used on the wp-admin RCON page.
 *
 * @package MultiArc
 * @since 1.0.0
 */

jQuery(document).ready(function ($) {
    let currentServerId = null;
    let serverConfig = null;

    const ajaxurl = multiarcRcon.ajaxurl;
    const nonce = multiarcRcon.nonce;

    // Cached DOM elements
    const $serverSelect = $('#rcon-server-select');
    const $console = $('#rcon-console');
    const $statusMsg = $('#rcon-status-msg');
    const $mapSelect = $('#rcon-map-select');
    const $gametypeSelect = $('#rcon-gametype-select');
    const $kickSelect = $('#rcon-kick-select');
    const $banSelect = $('#rcon-ban-select');
    const $kickBtn = $('#rcon-kick-player');
    const $banBtn = $('#rcon-ban-player');
    const $changeMapBtn = $('#rcon-change-map');
    const $changeGametypeBtn = $('#rcon-change-gametype');
    const $sendBtn = $('#rcon-send');
    const $output = $('#rcon-output');
    const $playersTable = $('#rcon-players-table');
    const $currentMapSection = $('#rcon-current-map');
    const $mapImage = $('#rcon-map-image');
    const $mapName = $('#rcon-map-name');
    const $webrconContainer = $('#webrcon-link-container');
    const $webrconLink = $('#webrcon-link');

    /**
     * Set status message with color
     * @param {string} text
     * @param {string} type - 'success'|'error'|'warning'|'info'
     */
    function setStatus(text, type = 'info') {
        $statusMsg.show().text(text);
        const colors = { success: '#0f0', error: '#f00', warning: '#ff0', info: '#0dd' };
        $statusMsg.css('color', colors[type] || '#fff');
    }

    /**
     * Reset console UI to loading state
     */
    function resetConsole() {
        $output.text('');
        $statusMsg.text('').hide();
        $playersTable.html('<em>Loading players...</em>');
        $currentMapSection.hide();
        $mapSelect.prop('disabled', true);
        $gametypeSelect.prop('disabled', true).html('<option>— Select Map First —</option>');
        $kickSelect.prop('disabled', true).html('<option>— No players —</option>');
        $banSelect.prop('disabled', true).html('<option>— No players —</option>');
        $kickBtn.prop('disabled', true);
        $banBtn.prop('disabled', true);
        $webrconContainer.hide();
    }

    function updateWebrconLink() {
        if (!serverConfig || !serverConfig.webrcon_supported || !serverConfig.webrcon_port) {
            $webrconContainer.hide();
            return;
        }

        const username = serverConfig.webrcon_username || 'Admin';
        const password = serverConfig.rcon_password || '';
        const ip = serverConfig.ip || '';
        const port = serverConfig.webrcon_port;

        if (ip) {
            const creds = password ? `${encodeURIComponent(username)}:${encodeURIComponent(password)}@` : `${encodeURIComponent(username)}@`;
            const url = `http://${creds}${ip}:${port}/ServerAdmin`;
            $webrconLink.attr('href', url);
            $webrconContainer.show();
        } else {
            $webrconContainer.hide();
        }
    }

    /**
     * Populate a player dropdown (kick or ban)
     */
    function populatePlayerDropdown($select, $button, available, playerOptions) {
        $select.empty();

        if (playerOptions.length === 0 || !available) {
            $select.append('<option value="">— No players online —</option>').prop('disabled', true);
            $button.prop('disabled', true);
        } else {
            $select.append($('<option>', { value: '', text: '— Select player —' }));
            playerOptions.forEach(p => {
                $select.append($('<option>', {
                    value: p.num,
                    text: `#${p.num} - ${p.name}`
                }));
            });
            $select.prop('disabled', false);
            $button.prop('disabled', false);
        }
    }

    /**
     * Parse status output and populate both kick/ban dropdowns
     */
    function populatePlayerDropdowns(playerOptions) {
        populatePlayerDropdown($kickSelect, $kickBtn, !!serverConfig.kick_command, playerOptions);
        populatePlayerDropdown($banSelect, $banBtn, !!serverConfig.ban_command, playerOptions);
    }

    function disablePlayerActions() {
        $kickSelect.html('<option value="">— No players —</option>').prop('disabled', true);
        $banSelect.html('<option value="">— No players —</option>').prop('disabled', true);
        $kickBtn.prop('disabled', true);
        $banBtn.prop('disabled', true);
    }

    function updateGametypeDropdown(selectedMap) {
        $gametypeSelect.empty().prop('disabled', true);

        if (!selectedMap) {
            $gametypeSelect.append('<option>— Select Map First —</option>');
            return;
        }

        const supported = serverConfig.gametype_support[selectedMap];
        const hasRestrictions = supported !== undefined && supported !== null;
        const supportedList = hasRestrictions ? supported : Object.keys(serverConfig.gametypes);

        if (supportedList.length === 0) {
            $gametypeSelect.append('<option>No supported gametypes</option>');
            return;
        }

        $gametypeSelect.append('<option value="">— Select Gametype —</option>');
        $.each(serverConfig.gametypes, function (raw, name) {
            if (supportedList.includes(raw)) {
                const selected = raw === serverConfig.current_gametype ? 'selected' : '';
                $gametypeSelect.append(`<option value="${raw}" ${selected}>${name}</option>`);
            }
        });
        $gametypeSelect.prop('disabled', false);
    }

    function executeRcon(commandType, value, statusText) {
        let commandTemplate = commandType === 'kick_command' ? serverConfig.kick_command :
            commandType === 'ban_command' ? serverConfig.ban_command :
                serverConfig.rcon_commands?.[commandType];

        if (!commandTemplate) {
            setStatus('Command not supported for this game', 'error');
            return;
        }

        const command = commandTemplate.replace('{value}', value);
        setStatus(statusText, 'warning');

        $.post(ajaxurl, {
            action: 'multiarc_rcon_execute',
            nonce: nonce,
            server_id: currentServerId,
            command_type: 'raw_command',
            value: command
        })
        .done(function (res) {
            setStatus(res.success ? 'Success!' : 'Failed', res.success ? 'success' : 'error');
            setTimeout(() => loadServerControlsAndStatus(), 1500);
        })
        .fail(function () {
            setStatus('Network error', 'error');
        });
    }

    // Server selection
    $serverSelect.on('change', function () {
        currentServerId = $(this).val();

        if (!currentServerId) {
            $console.hide();
            return;
        }

        resetConsole();
        $console.show();
        loadServerControlsAndStatus();
    });

    // Load server info, maps, current status
    function loadServerControlsAndStatus() {
        setStatus('Loading server info...', 'warning');

        $.post(ajaxurl, {
            action: 'multiarc_get_server_controls',
            nonce: nonce,
            server_id: currentServerId
        })
        .done(function (res) {
            if (!res.success || !res.data) {
                setStatus('Failed to load server data', 'error');
                console.error(res);
                return;
            }

            serverConfig = res.data;
            updateWebrconLink();

            // Show/hide RCON controls
            if (!res.data.rcon_supported) {
                $('.rcon-control-panel, .rcon-raw-card, .rcon-raw-command-panel').hide();
                $('#rcon-no-support').show();
            } else {
                $('.rcon-control-panel, .rcon-raw-card, .rcon-raw-command-panel').show();
                $('#rcon-no-support').hide();
            }

            // Populate maps
            $mapSelect.empty().append('<option value="">— Select Map —</option>');
            $.each(serverConfig.maps, function (raw, name) {
                const selected = raw === serverConfig.current_map ? 'selected' : '';
                $mapSelect.append(`<option value="${raw}" ${selected}>${name}</option>`);
            });
            $mapSelect.prop('disabled', false);

            updateGametypeDropdown(serverConfig.current_map);

            // Current map display
            if (serverConfig.current_map) {
                const mapName = serverConfig.maps[serverConfig.current_map] || serverConfig.current_map;
                $mapName.text(mapName);

                if (serverConfig.current_map_image) {
                    $mapImage.attr('src', serverConfig.current_map_image + '?t=' + Date.now()).show();
                } else {
                    $mapImage.hide();
                }
                $currentMapSection.show();
            } else {
                $currentMapSection.hide();
            }

            // Hostname
            if (serverConfig.current_hostname) {
                $('#rcon-hostname-current').text(serverConfig.current_hostname);
                $('#rcon-hostname-input').val(serverConfig.current_hostname);
                $('#rcon-current-hostname').show();
            } else {
                $('#rcon-current-hostname').hide();
            }

            setStatus('Ready', 'success');
            loadPlayers();
        })
        .fail(function (xhr) {
            setStatus('Connection failed', 'error');
            console.error(xhr.responseText);
        });
    }

    $mapSelect.on('change', function () {
        updateGametypeDropdown($(this).val());
    });

    // Load players via status command
    function loadPlayers() {
        $playersTable.html('<em>Fetching players...</em>');

        $.post(ajaxurl, {
            action: 'multiarc_rcon_command',
            nonce: nonce,
            server_id: currentServerId,
            command: 'status',
            players_only: 1
        })
        .done(function (res) {
            if (res.success && res.data && res.data.output) {
                $playersTable.html(res.data.output);
                populatePlayerDropdowns(res.data.players || []);
            } else {
                $playersTable.html('<em style="color:#f90;">No response or empty player list</em>');
                disablePlayerActions();
            }
        })
        .fail(function () {
            $playersTable.html('<em style="color:#f00;">Request failed</em>');
            disablePlayerActions();
        });
    }

    // Button actions (unchanged)
    $changeMapBtn.on('click', function () {
        const map = $mapSelect.val();
        const mapName = $mapSelect.find('option:selected').text();
        if (!map) return alert('Please select a map');
        if (!confirm(`Change map to "${mapName}"?\n\nThis will end the current round immediately.`)) return;
        executeRcon('change_map', map, 'Changing map...');
    });

    $changeGametypeBtn.on('click', function () {
        const gt = $gametypeSelect.val();
        const gtName = $gametypeSelect.find('option:selected').text();
        if (!gt) return alert('Please select a gametype');
        if (!confirm(`Change gametype to "${gtName}"?\n\nThis will reload the current map.`)) return;
        executeRcon('change_gametype', gt, 'Changing gametype...');
    });

    $kickBtn.on('click', function () {
        const playerId = $kickSelect.val();
        const playerText = $kickSelect.find('option:selected').text();
        if (!playerId) return alert('Please select a player');
        if (!confirm(`Kick player ${playerText}?\n\nThey will be disconnected.`)) return;
        executeRcon('kick_command', playerId, 'Kicking player...');
    });

    $banBtn.on('click', function () {
        const playerId = $banSelect.val();
        const playerText = $banSelect.find('option:selected').text();
        if (!playerId) return alert('Please select a player');
        if (!confirm(`BAN player ${playerText}?\n\nThis is permanent until manually removed.`)) return;
        executeRcon('ban_command', playerId, 'Banning player...');
    });

    $('#rcon-change-hostname').on('click', function () {
        let newHostname = $('#rcon-hostname-input').val().trim();
        if (!newHostname) return alert('Please enter a hostname');
        if (newHostname === serverConfig.current_hostname) return alert('Hostname is unchanged');
        if (!confirm(`Change server hostname to:\n"${newHostname}"?\n\nThis will update sv_hostname immediately.`)) return;
        executeRcon('change_hostname', newHostname, 'Changing hostname...');
    });

    // Raw command
    $sendBtn.on('click', function () {
        const cmd = $('#rcon-command').val().trim();
        if (!cmd) return alert('Enter a command');

        $output.html('<em>Sending...</em>');
        setStatus('Sending command...', 'warning');

        $.post(ajaxurl, {
            action: 'multiarc_rcon_command',
            nonce: nonce,
            server_id: currentServerId,
            command: cmd
        })
        .done(function (res) {
            if (res.success && res.data && res.data.output) {
                $output.html(res.data.output);
                setStatus('Command sent', 'success');
            } else {
                $output.html('<span style="color:#f00;">Error or no response</span>');
                setStatus('Failed', 'error');
            }
        })
        .fail(function () {
            $output.html('<span style="color:#f00;">Request failed</span>');
            setStatus('Network error', 'error');
        });
    });

    // Auto-refresh players every 30 seconds
    setInterval(function () {
        if (currentServerId && $console.is(':visible')) {
            loadPlayers();
        }
    }, 30000);
});