/* ============================================================================
   tplDataTable() — shared DataTables initializer for the TPL design system
   ----------------------------------------------------------------------------
   Centralizes the toolbar layout (dom), export/colvis buttons and language
   strings so every DataTables screen ships the same chrome. The visual side
   lives in css/tpl-theme.css (DATATABLES SKIN section).

   Usage (replaces $('#table').DataTable({...})):

       var table = tplDataTable('#students-table', {
           serverSide: true,
           processing: true,
           ajax: { ... },
           columns: [ ... ],
           order: [[2, 'asc']]
       });

   Page options win over defaults. Pass your own `dom` or `buttons` to
   override them entirely; `language` is deep-merged so partial overrides
   (e.g. a custom searchPlaceholder) keep the rest of the defaults.
   ========================================================================== */
(function (window, $) {
    'use strict';

    if (!$ || !$.fn || !$.fn.DataTable) {
        return;
    }

    var defaults = {
        // One tpl-card containing: toolbar row / table / footer row (info + pagination),
        // separated by hairline dividers — the standard tpl list-card composition.
        dom: '<"tpl-card no-hover tpl-dt-card"<"tpl-dt-top"<"tpl-dt-tools"lB><"tpl-dt-search"f>><"tpl-dt-tablewrap"rt><"tpl-dt-bottom"ip>>',
        buttons: [
            { extend: 'copy', text: '<i class="fas fa-copy"></i>', titleAttr: 'Copy to clipboard' },
            { extend: 'csv', text: 'CSV', titleAttr: 'Export CSV' },
            { extend: 'excel', text: 'Excel', titleAttr: 'Export Excel' },
            { extend: 'pdf', text: 'PDF', titleAttr: 'Export PDF' },
            { extend: 'print', text: '<i class="fas fa-print"></i>', titleAttr: 'Print' },
            { extend: 'colvis', text: '<i class="fas fa-columns mr-1"></i> Columns', titleAttr: 'Show / hide columns' }
        ],
        language: {
            search: '',
            searchPlaceholder: 'Search…',
            lengthMenu: 'Show _MENU_',
            info: 'Showing _START_–_END_ of _TOTAL_',
            infoEmpty: 'No records',
            infoFiltered: '(filtered from _MAX_)',
            zeroRecords: 'No matching records found',
            emptyTable: 'No data available',
            processing: '<div class="tpl-dt-spinner"></div>',
            paginate: { previous: '‹', next: '›', first: '«', last: '»' }
        },
        pageLength: 10,
        autoWidth: false
    };

    window.tplDataTable = function (selector, opts) {
        opts = opts || {};

        // Shallow merge: page-level keys replace defaults wholesale (so a
        // custom `buttons` array is not element-wise merged into ours)...
        var merged = $.extend({}, defaults, opts);
        // ...except language, where partial overrides should keep the rest.
        merged.language = $.extend(true, {}, defaults.language, opts.language || {});

        // Adapter-only options (not passed to DataTables):
        // tplTitle: HTML for a tpl-card-head row above the toolbar,
        //           e.g. '<i class="fas fa-users"></i> Student Records'.
        // tplView:  list/grid toggle — ON by default with auto-generated cards
        //           (first titled column = card title, rest = labeled fields,
        //           "Actions" column = card footer). Pass
        //           { key: 'page-key', card: function(rowData){ return html } }
        //           for a hand-designed card, or `tplView: false` to disable.
        //           Cards re-render on every draw (server-side safe).
        // tplExtraButtons: extra button defs appended to the default set.
        var tplTitle = merged.tplTitle;
        var tplView = merged.tplView;
        var tplExtraButtons = merged.tplExtraButtons;
        delete merged.tplTitle;
        delete merged.tplView;
        delete merged.tplExtraButtons;

        if (tplExtraButtons && tplExtraButtons.length && merged.buttons === defaults.buttons) {
            merged.buttons = defaults.buttons.concat(tplExtraButtons);
        }

        var api = $(selector).addClass('tpl-table tpl-dt').DataTable(merged);
        var $card = $(api.table().container()).find('.tpl-dt-card').first();

        // Auto-numbering index column: any column flagged with the tpl-td-num
        // class (via columnDefs.className) is renumbered on every draw so the
        // sequence always follows the current sort/search/page — a static
        // server-rendered "#" would go stale the moment the user sorts.
        var tplIndexCol = null;
        api.settings()[0].aoColumns.forEach(function (col, i) {
            if ((col.sClass || '').split(/\s+/).indexOf('tpl-td-num') !== -1) tplIndexCol = i;
        });
        if (tplIndexCol !== null) {
            api.on('draw.dt', function () {
                var start = api.page.info().start;
                api.column(tplIndexCol, { order: 'applied', search: 'applied', page: 'current' })
                    .nodes().each(function (cell, i) { cell.innerHTML = start + i + 1; });
            });
            // Client-side tables already drew once (before the handler above was
            // attached), so number them now. Server-side tables number on their
            // first ajax draw, which the handler already covers.
            if (!merged.serverSide) api.draw(false);
        }

        if (tplTitle) {
            $card.prepend('<div class="tpl-card-head"><h5 class="tpl-card-title">' + tplTitle + '</h5></div>');
        }

        if (tplView !== false) {
            tplView = tplView || {};
            var dtSettings = api.settings()[0];
            var colMeta = dtSettings.aoColumns.map(function (col, i) {
                return { idx: i, title: $('<div>').html(col.sTitle || '').text().trim() };
            });

            // Fallback card built from column titles + row cells: first titled
            // column becomes the card title, "Actions" becomes the footer.
            function genericCard(rowIdx) {
                var title = '', fields = '', actions = '';
                colMeta.forEach(function (c) {
                    if (!c.title) return; // checkbox / expander columns
                    if ((dtSettings.aoColumns[c.idx].sClass || '').split(/\s+/).indexOf('tpl-td-num') !== -1) return; // index column
                    if (dtSettings.aoColumns[c.idx].bVisible === false) return; // respect colvis
                    var val = api.cell(rowIdx, c.idx).render('display');
                    if (val === null || val === undefined || val === '') val = '-';
                    if (/^actions?$/i.test(c.title)) { actions += val; return; }
                    if (!title) { title = '<div class="tpl-gc-title">' + val + '</div>'; return; }
                    fields += '<div class="tpl-gc-field"><span class="tpl-gc-label">' + c.title + '</span><div class="tpl-gc-value">' + val + '</div></div>';
                });
                return '<div class="tpl-dt-gcard">' + title + fields +
                    (actions ? '<div class="tpl-gc-actions">' + actions + '</div>' : '') + '</div>';
            }

            var $tablewrap = $card.find('.tpl-dt-tablewrap').first();
            var $grid = $('<div class="tpl-dt-grid tpl-card-body d-none"><div class="tpl-grid-cards"></div></div>').insertAfter($tablewrap);
            var $host = $card.find('.tpl-card-head').first();
            if (!$host.length) $host = $card.find('.tpl-dt-top').first();
            var $toggle = $(
                '<div class="tpl-view-toggle d-none d-md-inline-flex">' +
                '<button type="button" class="tpl-vt-btn" data-view="list" title="List view" aria-label="List view"><i class="fas fa-list"></i></button>' +
                '<button type="button" class="tpl-vt-btn" data-view="grid" title="Grid view" aria-label="Grid view"><i class="fas fa-th-large"></i></button>' +
                '</div>'
            ).appendTo($host);

            var storageKey = 'tpl-view:' + (tplView.key || window.location.pathname);

            function renderGrid() {
                var html = '';
                api.rows({ page: 'current' }).every(function (rowIdx) {
                    html += typeof tplView.card === 'function' ? tplView.card(this.data()) : genericCard(rowIdx);
                });
                $grid.children('.tpl-grid-cards').html(html);
            }

            function applyView(view) {
                $tablewrap.toggleClass('d-none', view === 'grid');
                $grid.toggleClass('d-none', view !== 'grid');
                $toggle.find('.tpl-vt-btn').each(function () {
                    $(this).toggleClass('active', this.dataset.view === view);
                });
            }

            api.on('draw', renderGrid);
            api.on('column-visibility', renderGrid);
            renderGrid();

            // Desktop: honor the persisted choice (default list).
            // Mobile (<768px): always cards — tables don't fit a phone.
            var mobileMq = window.matchMedia('(max-width: 767.98px)');
            var chosenView = 'list';
            try {
                var saved = localStorage.getItem(storageKey);
                if (saved === 'grid' || saved === 'list') chosenView = saved;
            } catch (e) {}

            function syncView() {
                applyView(mobileMq.matches ? 'grid' : chosenView);
            }
            syncView();
            if (mobileMq.addEventListener) mobileMq.addEventListener('change', syncView);
            else if (mobileMq.addListener) mobileMq.addListener(syncView);

            $toggle.on('click', '.tpl-vt-btn', function () {
                chosenView = this.dataset.view;
                applyView(chosenView);
                try { localStorage.setItem(storageKey, chosenView); } catch (e) {}
            });
        }

        return api;
    };
})(window, window.jQuery);
