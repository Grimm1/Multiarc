/**
 * MultiArc Monitor - Final Clean Production Version
 * Lazy initial load + automatic refresh every 60 seconds
 */

jQuery(function($) {

    $(document).on('mouseenter', '.multiarc-players-table td:first-child', function() {
        const viewport = this.querySelector('.multiarc-player-name');
        const name = this.querySelector('.multiarc-player-name-content');

        if (viewport && name && name.scrollWidth > viewport.clientWidth) {
            name.style.setProperty('--player-name-scroll-distance', `${viewport.clientWidth - name.scrollWidth}px`);
            name.classList.add('is-overflowing');
        }
    });

    $(document).on('click', '.ts6-channel-header', function() {
        const $channel = $(this).parent();
        $channel.toggleClass('ts6-collapsed');
        $(this).find('.ts6-toggle-icon').text(
            $channel.hasClass('ts6-collapsed') ? '▶' : '▼'
        );
    });

    // === INITIAL LAZY LOAD ===
    function loadLazyServers() {
        const lazyServers = $('.multiarc-server.multiarc-lazy[data-server-id]');

        lazyServers.each(function(index) {
            const $server = $(this);
            const serverId = $server.data('server-id');

            setTimeout(() => {
                $.post(multiarcMonitor.ajaxurl, {
                    action: 'multiarc_refresh_server',
                    nonce: multiarcMonitor.nonce,
                    id: serverId
                })
                .done(function(response) {
                    if (response.success && response.data && response.data.servers && response.data.servers[serverId]) {
                        $server.replaceWith(response.data.servers[serverId]);
                    }
                });
            }, index * 150); // gentle stagger
        });
    }

    // === PERIODIC REFRESH ===
    function startPeriodicRefresh() {
        setInterval(() => {
            const loadedServers = $('.multiarc-server:not(.multiarc-lazy)[data-server-id]');

            loadedServers.each(function() {
                const serverId = $(this).data('server-id');
                if (serverId) {
                    $.post(multiarcMonitor.ajaxurl, {
                        action: 'multiarc_refresh_server',
                        nonce: multiarcMonitor.nonce,
                        id: serverId
                    });
                }
            });
        }, 60000); // every 60 seconds
    }

    // Start everything
    loadLazyServers();
    startPeriodicRefresh();

});