/**
 * MultiArc Frontend RCON Console
 *
 * Powers the [multiarc_rcon] shortcode.
 * Now includes WebAdmin link for UT99 / UT2004.
 *
 * @package MultiArc
 * @since 1.0.0
 */

jQuery(document).ready(function ($) {
    let currentServerId = null;
    let serverConfig = null;

    const ajaxurl = multiarcRcon.ajaxurl;
    const nonce = multiarcRcon.nonce;

    const $serverSelect = $('#rcon-server-select');
    const $console = $('#rcon-console');
    const $webrconContainer = $('#webrcon-link-container');
    const $webrconLink = $('#webrcon-link');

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

    function setStatus(text, type = 'info') {
        $statusMsg.show().text(text);
        const colors = { success: '#0f0', error: '#f00', warning: '#ff0', info: '#0dd' };
        $statusMsg.css('color', colors[type] || '#fff');
    }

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
        $('.rcon-controls-card').hide();
        $('#rcon-no-support').hide();
    }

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

    function populatePlayerDropdowns(playerOptions) {
        populatePlayerDropdown($kickSelect, $kickBtn, !!serverConfig.kick_command, playerOptions);
        populatePlayerDropdown($banSelect, $banBtn, !!serverConfig.ban_command, playerOptions);
    }

    function updateGametypeDropdown(selectedMap) {
        $gametypeSelect.empty().prop('disabled', true);
        if (!selectedMap) {
            $gametypeSelect.append('<option>— Select Map First —</option>');
            return;
        }
        const supported = serverConfig.gametype_support[selectedMap] || Object.keys(serverConfig.gametypes);
        $gametypeSelect.append('<option value="">— Select Gametype —</option>');
        $.each(serverConfig.gametypes, function (raw, name) {
            if (supported.includes(raw)) {
                const selected = raw === serverConfig.current_gametype ? 'selected' : '';
                $gametypeSelect.append(`<option value="${raw}" ${selected}>${name}</option>`);
            }
        });
        $gametypeSelect.prop('disabled', false);
    }

    // Build and show WebAdmin link
    function updateWebrconLink() {
        if (!serverConfig.webrcon_supported || !serverConfig.webrcon_port) {
            $webrconContainer.hide();
            return;
        }

        const username = serverConfig.webrcon_username || 'Admin';
        const password = serverConfig.rcon_password || '';
        const ip = serverConfig.ip || '';
        const port = serverConfig.webrcon_port;

        if (ip && password) {
            const url = `http://${encodeURIComponent(username)}:${encodeURIComponent(password)}@${ip}:${port}/ServerAdmin`;
            $webrconLink.attr('href', url);
            $webrconContainer.show();
        } else {
            $webrconContainer.hide();
        }
    }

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
                return;
            }

            serverConfig = res.data;
            updateWebrconLink();   // Show WebAdmin button if applicable

            if (!res.data.rcon_supported) {
                $('.rcon-controls-card, .rcon-raw-card').hide();
                $('#rcon-no-support').show();
            } else {
                $('.rcon-controls-card, .rcon-raw-card').show();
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

            if (serverConfig.current_map) {
                const mapName = serverConfig.maps[serverConfig.current_map] || serverConfig.current_map;
                $mapName.text(mapName);
                if (serverConfig.current_map_image) {
                    $mapImage.attr('src', serverConfig.current_map_image + '?t=' + Date.now()).show();
                }
                $currentMapSection.show();
            } else {
                $currentMapSection.hide();
            }

            setStatus('Ready', 'success');
            loadPlayers();
        })
        .fail(function () {
            setStatus('Connection failed', 'error');
        });
    }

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
            }
        })
        .fail(function () {
            $playersTable.html('<em style="color:#f00;">Request failed</em>');
        });
    }

    // Button handlers (unchanged from your original)
    $changeMapBtn.on('click', function () {
        const map = $mapSelect.val();
        if (!map) return alert('Please select a map');
        if (!confirm('Change map?')) return;
        executeRcon('change_map', map, 'Changing map...');
    });

    $changeGametypeBtn.on('click', function () {
        const gt = $gametypeSelect.val();
        if (!gt) return alert('Please select a gametype');
        if (!confirm('Change gametype?')) return;
        executeRcon('change_gametype', gt, 'Changing gametype...');
    });

    $kickBtn.on('click', function () {
        const playerId = $kickSelect.val();
        if (!playerId) return alert('Please select a player');
        if (!confirm('Kick player?')) return;
        executeRcon('kick_command', playerId, 'Kicking player...');
    });

    $banBtn.on('click', function () {
        const playerId = $banSelect.val();
        if (!playerId) return alert('Please select a player');
        if (!confirm('Ban player?')) return;
        executeRcon('ban_command', playerId, 'Banning player...');
    });

    $('#rcon-change-hostname').on('click', function () {
        let newHostname = $('#rcon-hostname-input').val().trim();
        if (!newHostname) return alert('Please enter a hostname');
        if (!confirm('Change hostname?')) return;
        executeRcon('change_hostname', newHostname, 'Changing hostname...');
    });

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

    function executeRcon(commandType, value, statusText) {
        let commandTemplate = commandType === 'kick_command' ? serverConfig.kick_command :
            commandType === 'ban_command' ? serverConfig.ban_command :
                serverConfig.rcon_commands?.[commandType];

        if (!commandTemplate) {
            setStatus('Command not supported', 'error');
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

    // Auto-refresh players
    setInterval(function () {
        if (currentServerId && $console.is(':visible')) {
            loadPlayers();
        }
    }, 30000);
});