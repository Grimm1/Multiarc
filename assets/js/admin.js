/**
 * MultiArc Admin JavaScript
 *
 * Handles server management, bulk actions, filtering, sorting, and form interactions.
 *
 * @package MultiArc
 * @since 1.0.0
 */

jQuery(function ($) {
    const ajax = window.multiarcAjax || {};

    let debounceTimer = null;

    function updateBulkActionsVisibility() {
        const checkedCount = $('.server-checkbox:checked').length;
        const $toolbar = $('#bulk-actions-toolbar');
        const $selectedCount = $('#selected-count');

        if (checkedCount > 0) {
            $toolbar.show();
            $selectedCount.text(`${checkedCount} server${checkedCount !== 1 ? 's' : ''} selected`);
        } else {
            $toolbar.hide();
        }
    }

    $(document).on('change', '.server-checkbox, .select-game-servers', function () {
        clearTimeout(debounceTimer);
        debounceTimer = setTimeout(updateBulkActionsVisibility, 100);
    });

    // Load server form (Add New or Edit)
    $(document).on('click', '#add-server-btn, .edit-server', function (e) {
        e.preventDefault();
        e.stopPropagation();
        const id = parseInt($(this).data('id'), 10) || 0;

        $.post(ajax.url, {
            action: 'multiarc_get_server_form',
            nonce: ajax.nonce,
            id: id
        })
        .done(function (res) {
            if (res.success) {
                $('#server-form-container').html(res.data).slideDown();

                // Critical fix: Re-trigger game change handler so Web RCON fields show when editing
                setTimeout(function () {
                    $('#game').trigger('change');
                }, 150);

                $('html, body').animate({
                    scrollTop: $('#server-form-container').offset().top - 100
                }, 600);
            } else {
                alert('Failed to load form: ' + (res.data || 'Unknown error'));
            }
        })
        .fail(function (xhr) {
            console.error('AJAX error:', xhr.responseText);
            alert('Network error while loading form.');
        });
        return false;
    });

    /** Cancel form */
    $(document).on('click', '#cancel-form', function (e) {
        e.preventDefault();
        $('#server-form-container').slideUp().empty();
    });

    /** Save server */
    $(document).on('submit', '#multiarc-server-form', function (e) {
        e.preventDefault();
        const formData = $(this).serializeArray();
        formData.push({ name: 'action', value: 'multiarc_save_server_ajax' });
        formData.push({ name: 'nonce', value: $('input[name="server_nonce"]').val() });

        $.post(ajax.url, formData)
            .done(function (res) {
                if (res.success) {
                    alert('Server saved!');
                    location.reload();
                } else {
                    alert('Error: ' + (res.data?.message || 'Unknown error'));
                }
            })
            .fail(function () {
                alert('Network error while saving server.');
            });
    });

    /** Save custom map */
    $(document).on('submit', '#custom-map-form', function (e) {
        e.preventDefault();
        const formElement = this;
        const formData = new FormData(formElement);

        $.ajax({
            url: ajax.url,
            method: 'POST',
            data: formData,
            processData: false,
            contentType: false,
        })
        .done(function (res) {
            if (res.success) {
                alert('Map added successfully.');
                location.reload();
            } else {
                alert('Error: ' + (res.data?.message || 'Unknown error'));
            }
        })
        .fail(function (xhr) {
            let msg = 'Network error while saving map.';
            if (xhr.responseText) {
                msg += '\n' + xhr.responseText;
            }
            alert(msg);
        });
    });

    /** Delete custom map */
    $(document).on('click', '.delete-custom-map', function (e) {
        e.preventDefault();
        if (!confirm('Delete this custom map?')) {
            return;
        }

        const mapId = $(this).data('id');
        if (!mapId) {
            return alert('Invalid map ID.');
        }

        $.post(ajax.url, {
            action: 'multiarc_delete_custom_map',
            nonce: ajax.nonce,
            id: mapId,
        })
        .done(function (res) {
            if (res.success) {
                alert('Custom map deleted.');
                location.reload();
            } else {
                alert('Error: ' + (res.data?.message || 'Unknown error'));
            }
        })
        .fail(function () {
            alert('Network error while deleting custom map.');
        });
    });

    /** Delete single server */
    $(document).on('click', '.delete-server', function (e) {
        e.preventDefault();
        if (!confirm('Delete this server?')) return;

        $.post(ajax.url, {
            action: 'multiarc_delete_server_ajax',
            nonce: ajax.nonce,
            id: $(this).data('id')
        })
        .done(() => location.reload())
        .fail(() => alert('Failed to delete server.'));
    });

    /** Show/hide Query Port and Web RCON fields based on game */
    $(document).on('change', '#game', function () {
        const gameSlug = $(this).val();
        const config = ajax.configs && ajax.configs[gameSlug];

        // Query Port
        $('#qport-row').toggle(!!(config?.query?.requires_separate_qport));

        // Web RCON fields (only for UT99 and UT2004)
        const isUTGame = (gameSlug === 'unrealtournament99' || gameSlug === 'unrealtournament2004');
        $('#webrcon-row, #webrcon-username-row').toggle(isUTGame);
    });

    /**
     * Apply bulk action
     */
    window.applyBulkAction = function () {
        const action = $('#bulk-action-select').val();
        const serverIds = $('.server-checkbox:checked').map(function () {
            return this.value;
        }).get();

        if (!action) return alert('Please select an action');
        if (serverIds.length === 0) return alert('Please select at least one server');

        let confirmMsg = '';
        if (action === 'delete') confirmMsg = `Delete ${serverIds.length} server(s)? This cannot be undone.`;
        else if (action === 'enable-public') confirmMsg = `Make ${serverIds.length} server(s) public?`;
        else if (action === 'disable-public') confirmMsg = `Make ${serverIds.length} server(s) private?`;

        if (!confirm(confirmMsg)) return;

        const ajaxAction = action === 'delete' ? 'multiarc_bulk_delete_servers' : 'multiarc_bulk_toggle_public';
        const data = {
            action: ajaxAction,
            nonce: ajax.nonce,
            server_ids: serverIds
        };

        if (action !== 'delete') {
            data.status = action === 'enable-public' ? 1 : 0;
        }

        $.post(ajax.url, data)
            .done(function (res) {
                if (res.success) {
                    alert(res.data.message);
                    location.reload();
                } else {
                    alert('Error: ' + (res.data?.message || 'Unknown error'));
                }
            })
            .fail(function () {
                alert('Network error during bulk action.');
            });
    };

    window.applyServerFilters = function () {
        const search = $('#server-search').val().trim();
        const publicFilter = $('#server-public-filter').val();

        let url = window.location.pathname + '?page=multiarc';
        if (search) url += '&search=' + encodeURIComponent(search);
        if (publicFilter !== '') url += '&public_filter=' + encodeURIComponent(publicFilter);

        window.location.href = url;
    };

    initReorderTable();

    $(document).on('click', '.sort-header', function (e) {
        e.preventDefault();
        const sortBy = $(this).data('sort');
        const params = new URLSearchParams(window.location.search);
        let sortOrder = 'asc';
        if (params.get('sort_by') === sortBy && params.get('sort_order') === 'asc') {
            sortOrder = 'desc';
        }

        let url = window.location.pathname + '?page=multiarc';
        url += '&sort_by=' + sortBy + '&sort_order=' + sortOrder;
        if (params.get('search')) url += '&search=' + params.get('search');
        if (params.get('public_filter')) url += '&public_filter=' + params.get('public_filter');

        window.location.href = url;
    });

    function initReorderTable() {
        const $tbody = $('#reorder-servers-table tbody');
        if (!$tbody.length || !$.fn.sortable) {
            return;
        }

        $tbody.sortable({
            handle: '.drag-handle',
            axis: 'y',
            placeholder: 'ui-state-highlight',
            helper: function (e, ui) {
                ui.children().each(function () {
                    $(this).width($(this).width());
                });
                return ui;
            }
        });
    }

    $(document).on('click', '#save-server-order', function (e) {
        e.preventDefault();

        const order = $('#reorder-servers-table tbody tr').map(function () {
            return $(this).data('server-id');
        }).get();

        if (order.length === 0) {
            return alert('No servers found to reorder.');
        }

        $.post(ajax.url, {
            action: 'multiarc_update_server_order',
            nonce: ajax.nonce,
            order: order
        })
        .done(function (res) {
            if (res.success) {
                alert(res.data.message || 'Display order saved.');
                location.reload();
            } else {
                alert('Error: ' + (res.data?.message || 'Unknown error'));
            }
        })
        .fail(function () {
            alert('Network error while saving display order.');
        });
    });

    // Initial visibility check
    updateBulkActionsVisibility();

    // Filters
    $('#server-search').on('keypress', function (e) {
        if (e.which === 13) {
            e.preventDefault();
            applyServerFilters();
        }
    });
    $('#server-public-filter').on('change', applyServerFilters);
});