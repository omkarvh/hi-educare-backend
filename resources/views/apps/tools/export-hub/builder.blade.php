@extends('adminlte::page')

@section('title', $source->label() . ' Export — Export Hub')

@section('content_header')
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center">
        <h1 class="m-0 text-dark h3">
            <i class="{{ $source->icon() }} xh-accent mr-2"></i> {{ $source->label() }} Export
        </h1>
        <ol class="breadcrumb mt-2 mt-md-0 mb-0 d-none d-md-flex">
            <li class="breadcrumb-item"><a href="{{ route('school.apps.index') }}">Apps Center</a></li>
            <li class="breadcrumb-item"><a href="{{ route('school.apps.export.index') }}">Export Hub</a></li>
            <li class="breadcrumb-item active">{{ $source->label() }}</li>
        </ol>
    </div>
@stop

@section('content')
<div class="xh-wrap" id="xh-builder"
     data-preview-url="{{ route('school.apps.export.preview', $source->key()) }}"
     data-download-url="{{ route('school.apps.export.download', $source->key()) }}"
     data-preset-store-url="{{ route('school.apps.export.presets.store', $source->key()) }}"
     data-preset-destroy-url="{{ route('school.apps.export.presets.destroy', ':id') }}"
     data-csrf="{{ csrf_token() }}">

    <div class="row">
        {{-- ═══════════ LEFT: filters + export actions ═══════════ --}}
        <div class="col-lg-4 mb-3">
            <div class="card xh-panel mb-3">
                <div class="card-header border-0 pb-0">
                    <h3 class="card-title font-weight-bold"><i class="fas fa-filter text-muted mr-2"></i>Filters</h3>
                </div>
                <div class="card-body pt-2">
                    @foreach($filterSchema as $filter)
                        <div class="form-group xh-filter" data-filter-key="{{ $filter['key'] }}">
                            <label class="xh-label">{{ $filter['label'] }}</label>

                            @if($filter['type'] === 'radio')
                                @foreach($filter['options'] as $opt)
                                    <div class="custom-control custom-radio">
                                        <input type="radio" class="custom-control-input xh-filter-input"
                                               id="f-{{ $filter['key'] }}-{{ $opt['value'] }}"
                                               name="filter-{{ $filter['key'] }}"
                                               value="{{ $opt['value'] }}"
                                               @checked(($filter['default'] ?? '') === $opt['value'])>
                                        <label class="custom-control-label font-weight-normal"
                                               for="f-{{ $filter['key'] }}-{{ $opt['value'] }}">{{ $opt['label'] }}</label>
                                    </div>
                                @endforeach
                            @else
                                <select class="form-control xh-filter-input" name="filter-{{ $filter['key'] }}"
                                        @isset($filter['depends_on']) data-depends-on="{{ $filter['depends_on'] }}" @endisset>
                                    @isset($filter['placeholder'])
                                        <option value="">{{ $filter['placeholder'] }}</option>
                                    @endisset
                                    @foreach($filter['options'] as $opt)
                                        <option value="{{ $opt['value'] }}"
                                                @isset($opt['parent']) data-parent="{{ $opt['parent'] }}" @endisset
                                                @selected(($filter['default'] ?? null) === $opt['value'])>{{ $opt['label'] }}</option>
                                    @endforeach
                                </select>
                            @endif

                            @isset($filter['help'])
                                <small class="text-muted">{{ $filter['help'] }}</small>
                            @endisset
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="card xh-panel">
                <div class="card-header border-0 pb-0">
                    <h3 class="card-title font-weight-bold"><i class="fas fa-file-download text-muted mr-2"></i>Export</h3>
                </div>
                <div class="card-body pt-2">
                    <div class="xh-count-box mb-3">
                        <div>
                            <div class="xh-count" id="xh-total">—</div>
                            <div class="xh-count-label">matching rows</div>
                        </div>
                        <div class="text-right">
                            <div class="xh-count" id="xh-col-count">0</div>
                            <div class="xh-count-label">columns selected</div>
                        </div>
                    </div>

                    <label class="xh-label">Format</label>
                    <div class="btn-group btn-group-toggle w-100 mb-3" data-toggle="buttons">
                        <label class="btn xh-toggle active">
                            <input type="radio" name="xh-format" value="xlsx" checked> <i class="far fa-file-excel mr-1"></i> Excel
                        </label>
                        <label class="btn xh-toggle">
                            <input type="radio" name="xh-format" value="csv"> <i class="far fa-file-alt mr-1"></i> CSV
                        </label>
                    </div>

                    <div id="xh-sensitive-note" class="alert xh-alert-warn py-2 px-3 d-none">
                        <i class="fas fa-shield-alt mr-1"></i>
                        Includes sensitive columns: <span id="xh-sensitive-list"></span>
                    </div>

                    <button type="button" class="btn xh-btn-primary btn-block" id="xh-download">
                        <i class="fas fa-download mr-1"></i> Download Export
                    </button>
                </div>
            </div>
        </div>

        {{-- ═══════════ RIGHT: column picker + preview ═══════════ --}}
        <div class="col-lg-8">
            <div class="card xh-panel mb-3">
                <div class="card-header border-0 pb-0 d-flex align-items-center">
                    <h3 class="card-title font-weight-bold mb-0"><i class="fas fa-magic text-muted mr-2"></i>Quick Presets</h3>
                    <button type="button" class="btn btn-sm xh-btn-ghost ml-auto" id="xh-save-preset">
                        <i class="far fa-save mr-1"></i> Save current selection
                    </button>
                </div>
                <div class="card-body pt-2 pb-3">
                    <div class="xh-pills" id="xh-bundle-pills">
                        @foreach($bundles as $bundle)
                            <button type="button" class="xh-pill xh-pill-bundle" data-bundle="{{ $bundle['key'] }}">
                                <i class="fas fa-bolt mr-1"></i>{{ $bundle['name'] }}
                            </button>
                        @endforeach
                    </div>
                    <div class="xh-pills mt-1" id="xh-preset-pills">
                        {{-- saved presets rendered by JS --}}
                    </div>
                    <div class="text-muted small mt-1 {{ count($bundles) || $presets->isNotEmpty() ? 'd-none' : '' }}" id="xh-presets-empty">
                        No presets yet — pick your columns and click “Save current selection”.
                    </div>
                </div>
            </div>

            <div class="card xh-panel mb-3">
                <div class="card-header border-0 pb-0 d-flex flex-wrap align-items-center">
                    <h3 class="card-title font-weight-bold mb-0"><i class="fas fa-columns text-muted mr-2"></i>Columns</h3>
                    <div class="ml-auto d-flex align-items-center mt-2 mt-sm-0">
                        <input type="text" class="form-control form-control-sm xh-search mr-2" id="xh-search" placeholder="Search columns…">
                        <button type="button" class="btn btn-sm xh-btn-ghost mr-1" id="xh-select-all">All</button>
                        <button type="button" class="btn btn-sm xh-btn-ghost" id="xh-clear-all">None</button>
                    </div>
                </div>
                <div class="card-body pt-2">
                    @foreach($columnGroups as $group => $cols)
                        <div class="xh-group" data-group="{{ $group }}">
                            <div class="xh-group-head">
                                <div class="custom-control custom-checkbox">
                                    <input type="checkbox" class="custom-control-input xh-group-toggle" id="g-{{ Str::slug($group) }}">
                                    <label class="custom-control-label xh-group-name" for="g-{{ Str::slug($group) }}">{{ $group }}</label>
                                </div>
                                <span class="xh-group-count text-muted"></span>
                            </div>
                            <div class="xh-group-cols">
                                @foreach($cols as $def)
                                    <div class="custom-control custom-checkbox xh-col" data-search="{{ Str::lower($def['label'] . ' ' . $def['key']) }}">
                                        <input type="checkbox" class="custom-control-input xh-col-check"
                                               id="c-{{ $def['key'] }}" value="{{ $def['key'] }}"
                                               data-label="{{ $def['label'] }}"
                                               data-sensitive="{{ !empty($def['sensitive']) ? '1' : '0' }}"
                                               @checked(in_array($def['key'], $defaultColumns, true))>
                                        <label class="custom-control-label font-weight-normal" for="c-{{ $def['key'] }}">
                                            {{ $def['label'] }}
                                            @if(!empty($def['sensitive']))
                                                <i class="fas fa-shield-alt xh-sensitive-icon" title="Sensitive data"></i>
                                            @endif
                                        </label>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="card xh-panel">
                <div class="card-header border-0 pb-0 d-flex align-items-center">
                    <h3 class="card-title font-weight-bold mb-0"><i class="fas fa-eye text-muted mr-2"></i>Preview <small class="text-muted ml-1">(first 10 rows)</small></h3>
                    <span class="ml-auto text-muted small" id="xh-preview-status"></span>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive xh-preview-scroll">
                        <table class="table table-sm table-hover mb-0 xh-table" id="xh-preview-table">
                            <thead></thead>
                            <tbody>
                                <tr><td class="text-center text-muted py-4">Select columns to see a live preview.</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@stop

@section('css')
<style>
    .xh-accent { color: var(--tpl-primary); }
    .xh-panel { border: 1px solid #EEF0F4; border-radius: 14px; box-shadow: 0 1px 3px rgba(17, 24, 39, .04); }
    .xh-label { font-size: .78rem; text-transform: uppercase; letter-spacing: .04em; color: #6B7280; font-weight: 700; }
    .xh-btn-primary { background: var(--tpl-primary); color: #fff; border-radius: 9px; font-weight: 600; }
    .xh-btn-primary:hover { background: var(--tpl-primary-deep); color: #fff; }
    .xh-btn-primary:disabled { background: var(--tpl-primary-border); }
    .xh-btn-ghost { color: var(--tpl-primary); background: var(--tpl-primary-soft); border-radius: 8px; font-weight: 600; }
    .xh-btn-ghost:hover { background: var(--tpl-primary-soft); color: var(--tpl-primary-deep); }
    .xh-toggle { border: 1px solid var(--tpl-border); color: #374151; font-weight: 600; }
    .xh-toggle.active { background: var(--tpl-primary) !important; border-color: var(--tpl-primary) !important; color: #fff !important; }
    .xh-count-box { display: flex; justify-content: space-between; background: #F9FAFB; border: 1px solid #F3F4F6; border-radius: 10px; padding: .75rem 1rem; }
    .xh-count { font-size: 1.4rem; font-weight: 800; color: #111827; line-height: 1.1; }
    .xh-count-label { font-size: .75rem; color: #6B7280; }
    .xh-group { border-top: 1px solid #F3F4F6; padding: .65rem 0; }
    .xh-group:first-child { border-top: 0; }
    .xh-group-head { display: flex; align-items: center; margin-bottom: .35rem; }
    .xh-group-name { font-weight: 700; color: #111827; }
    .xh-group-count { margin-left: auto; font-size: .78rem; }
    .xh-group-cols { display: grid; grid-template-columns: repeat(auto-fill, minmax(200px, 1fr)); gap: .15rem .75rem; padding-left: .25rem; }
    .xh-sensitive-icon { color: #D97706; font-size: .72rem; margin-left: .2rem; }
    .xh-alert-warn { background: #FFFBEB; border: 1px solid #FDE68A; color: #92400E; border-radius: 9px; font-size: .82rem; }
    .xh-search { max-width: 190px; border-radius: 8px; }
    .xh-preview-scroll { max-height: 420px; overflow: auto; }
    .xh-table thead th { border-top: 0; font-size: .74rem; text-transform: uppercase; letter-spacing: .03em; color: #6B7280; white-space: nowrap; position: sticky; top: 0; background: #fff; }
    .xh-table td { font-size: .84rem; white-space: nowrap; max-width: 260px; overflow: hidden; text-overflow: ellipsis; }
    .xh-col.d-none { display: none !important; }
    .xh-pills { display: flex; flex-wrap: wrap; gap: .4rem; }
    .xh-pill {
        border: 1px solid var(--tpl-primary-soft); background: var(--tpl-primary-soft); color: var(--tpl-primary-deep);
        border-radius: 999px; padding: .25rem .8rem; font-size: .82rem; font-weight: 600;
        cursor: pointer; transition: background .12s;
    }
    .xh-pill:hover { background: var(--tpl-primary-soft); }
    .xh-pill-saved { border-color: var(--tpl-border); background: #F9FAFB; color: #374151; display: inline-flex; align-items: center; }
    .xh-pill-saved:hover { background: #F3F4F6; }
    .xh-pill-del { border: 0; background: none; color: #9CA3AF; margin-left: .4rem; padding: 0; cursor: pointer; font-size: .78rem; }
    .xh-pill-del:hover { color: #DC2626; }
</style>
@stop

@section('js')
<script type="application/json" id="xh-bundles-data">@json($bundles)</script>
<script type="application/json" id="xh-presets-data">@json($presets)</script>
<script>
(function () {
    'use strict';

    var root        = document.getElementById('xh-builder');
    var previewUrl  = root.dataset.previewUrl;
    var downloadUrl = root.dataset.downloadUrl;
    var presetStoreUrl   = root.dataset.presetStoreUrl;
    var presetDestroyUrl = root.dataset.presetDestroyUrl;
    var csrf        = root.dataset.csrf;
    var debounceTimer = null;

    var bundles = JSON.parse(document.getElementById('xh-bundles-data').textContent || '[]');
    var presets = JSON.parse(document.getElementById('xh-presets-data').textContent || '[]');

    // ── Selection helpers ────────────────────────────────────────────────
    function selectedColumns() {
        return Array.prototype.slice.call(document.querySelectorAll('.xh-col-check:checked'));
    }

    function collectFilters() {
        var filters = {};
        document.querySelectorAll('.xh-filter').forEach(function (wrap) {
            var key = wrap.dataset.filterKey;
            var radio = wrap.querySelector('input[type="radio"]:checked');
            if (radio) { filters[key] = radio.value; return; }
            var select = wrap.querySelector('select');
            if (select && select.value !== '') { filters[key] = select.value; }
        });
        return filters;
    }

    function payload() {
        return {
            filters: collectFilters(),
            columns: selectedColumns().map(function (c) { return c.value; })
        };
    }

    // ── Dependent selects (e.g. Section depends on Class) ────────────────
    function applyDependentFilters() {
        document.querySelectorAll('select[data-depends-on]').forEach(function (child) {
            var parentWrap = document.querySelector('.xh-filter[data-filter-key="' + child.dataset.dependsOn + '"]');
            var parentVal = parentWrap ? (parentWrap.querySelector('select') || {}).value : '';
            var current = child.value;
            child.querySelectorAll('option[data-parent]').forEach(function (opt) {
                var show = !parentVal || opt.dataset.parent === parentVal;
                opt.hidden = !show;
                if (!show && opt.value === current) { child.value = ''; }
            });
        });
    }

    // ── Group toggles + counters ─────────────────────────────────────────
    function refreshGroupStates() {
        document.querySelectorAll('.xh-group').forEach(function (group) {
            var checks = group.querySelectorAll('.xh-col-check');
            var checked = group.querySelectorAll('.xh-col-check:checked');
            var toggle = group.querySelector('.xh-group-toggle');
            toggle.checked = checks.length > 0 && checked.length === checks.length;
            toggle.indeterminate = checked.length > 0 && checked.length < checks.length;
            group.querySelector('.xh-group-count').textContent = checked.length + ' / ' + checks.length;
        });
        document.getElementById('xh-col-count').textContent = selectedColumns().length;
        refreshSensitiveNote();
    }

    function refreshSensitiveNote() {
        var sensitive = selectedColumns().filter(function (c) { return c.dataset.sensitive === '1'; });
        var note = document.getElementById('xh-sensitive-note');
        if (sensitive.length) {
            document.getElementById('xh-sensitive-list').textContent =
                sensitive.map(function (c) { return c.dataset.label; }).join(', ');
            note.classList.remove('d-none');
        } else {
            note.classList.add('d-none');
        }
    }

    // ── Preview ──────────────────────────────────────────────────────────
    function schedulePreview() {
        clearTimeout(debounceTimer);
        debounceTimer = setTimeout(runPreview, 450);
    }

    function runPreview() {
        var body = payload();
        var status = document.getElementById('xh-preview-status');
        var table = document.getElementById('xh-preview-table');
        var thead = table.querySelector('thead');
        var tbody = table.querySelector('tbody');

        if (!body.columns.length) {
            thead.innerHTML = '';
            tbody.innerHTML = '<tr><td class="text-center text-muted py-4">Select columns to see a live preview.</td></tr>';
            document.getElementById('xh-total').textContent = '—';
            return;
        }

        status.textContent = 'Loading…';

        fetch(previewUrl, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
            body: JSON.stringify(body)
        })
        .then(function (r) { if (!r.ok) { throw new Error('Preview failed (' + r.status + ')'); } return r.json(); })
        .then(function (data) {
            document.getElementById('xh-total').textContent = Number(data.total).toLocaleString();

            thead.innerHTML = '';
            var hr = document.createElement('tr');
            data.headers.forEach(function (h) {
                var th = document.createElement('th');
                th.textContent = h;
                hr.appendChild(th);
            });
            thead.appendChild(hr);

            tbody.innerHTML = '';
            if (!data.rows.length) {
                tbody.innerHTML = '<tr><td colspan="' + data.headers.length + '" class="text-center text-muted py-4">No rows match the current filters.</td></tr>';
            }
            data.rows.forEach(function (row) {
                var tr = document.createElement('tr');
                row.forEach(function (cell) {
                    var td = document.createElement('td');
                    td.textContent = cell;
                    td.title = cell;
                    tr.appendChild(td);
                });
                tbody.appendChild(tr);
            });

            status.textContent = '';
        })
        .catch(function (e) { status.textContent = e.message; });
    }

    // ── Download ─────────────────────────────────────────────────────────
    function download() {
        var body = payload();
        if (!body.columns.length) { alert('Select at least one column first.'); return; }

        var sensitive = selectedColumns().filter(function (c) { return c.dataset.sensitive === '1'; });
        if (sensitive.length) {
            var ok = confirm(
                'This export includes SENSITIVE columns:\n\n• ' +
                sensitive.map(function (c) { return c.dataset.label; }).join('\n• ') +
                '\n\nHandle the file carefully. Continue?'
            );
            if (!ok) { return; }
        }

        var formatInput = document.querySelector('input[name="xh-format"]:checked');

        var form = document.createElement('form');
        form.method = 'POST';
        form.action = downloadUrl;
        form.style.display = 'none';

        function add(name, value) {
            var input = document.createElement('input');
            input.type = 'hidden';
            input.name = name;
            input.value = value;
            form.appendChild(input);
        }

        add('_token', csrf);
        add('format', formatInput ? formatInput.value : 'xlsx');
        body.columns.forEach(function (c) { add('columns[]', c); });
        Object.keys(body.filters).forEach(function (k) { add('filters[' + k + ']', body.filters[k]); });

        document.body.appendChild(form);
        form.submit();
        setTimeout(function () { form.remove(); }, 2000);
    }

    // ── Presets & bundles ────────────────────────────────────────────────
    function applySelection(columns, filters) {
        document.querySelectorAll('.xh-col-check').forEach(function (c) {
            c.checked = columns.indexOf(c.value) !== -1;
        });

        if (filters) {
            Object.keys(filters).forEach(function (key) {
                var wrap = document.querySelector('.xh-filter[data-filter-key="' + key + '"]');
                if (!wrap) { return; }
                var select = wrap.querySelector('select');
                if (select) { select.value = filters[key]; return; }
                var radio = wrap.querySelector('input[type="radio"][value="' + filters[key] + '"]');
                if (radio) { radio.checked = true; }
            });
            applyDependentFilters();
        }

        refreshGroupStates();
        schedulePreview();
    }

    function renderPresetPills() {
        var holder = document.getElementById('xh-preset-pills');
        holder.innerHTML = '';
        presets.forEach(function (p) {
            var pill = document.createElement('button');
            pill.type = 'button';
            pill.className = 'xh-pill xh-pill-saved';
            pill.textContent = p.name;

            var del = document.createElement('button');
            del.type = 'button';
            del.className = 'xh-pill-del';
            del.innerHTML = '<i class="fas fa-times"></i>';
            del.title = 'Delete preset';
            del.addEventListener('click', function (e) {
                e.stopPropagation();
                if (!confirm('Delete preset "' + p.name + '"?')) { return; }
                fetch(presetDestroyUrl.replace(':id', p.id), {
                    method: 'DELETE',
                    headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' }
                }).then(function (r) {
                    if (r.ok) {
                        presets = presets.filter(function (x) { return x.id !== p.id; });
                        renderPresetPills();
                    }
                });
            });

            pill.appendChild(del);
            pill.addEventListener('click', function () { applySelection(p.columns, p.filters); });
            holder.appendChild(pill);
        });

        var empty = document.getElementById('xh-presets-empty');
        if (empty) { empty.classList.toggle('d-none', presets.length > 0 || bundles.length > 0); }
    }

    document.querySelectorAll('.xh-pill-bundle').forEach(function (pill) {
        pill.addEventListener('click', function () {
            var bundle = bundles.find(function (b) { return b.key === pill.dataset.bundle; });
            if (bundle) { applySelection(bundle.columns, null); }
        });
    });

    document.getElementById('xh-save-preset').addEventListener('click', function () {
        var body = payload();
        if (!body.columns.length) { alert('Select at least one column first.'); return; }

        var name = prompt('Name this preset (e.g. "Aadhaar list for UDISE"):');
        if (!name || !name.trim()) { return; }

        fetch(presetStoreUrl, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
            body: JSON.stringify({ name: name.trim(), columns: body.columns, filters: body.filters })
        })
        .then(function (r) { if (!r.ok) { throw new Error('Could not save preset (' + r.status + ')'); } return r.json(); })
        .then(function (p) { presets.push(p); renderPresetPills(); })
        .catch(function (e) { alert(e.message); });
    });

    // ── Wiring ───────────────────────────────────────────────────────────
    document.querySelectorAll('.xh-filter-input').forEach(function (el) {
        el.addEventListener('change', function () { applyDependentFilters(); schedulePreview(); });
    });

    document.querySelectorAll('.xh-col-check').forEach(function (el) {
        el.addEventListener('change', function () { refreshGroupStates(); schedulePreview(); });
    });

    document.querySelectorAll('.xh-group-toggle').forEach(function (toggle) {
        toggle.addEventListener('change', function () {
            toggle.closest('.xh-group').querySelectorAll('.xh-col-check').forEach(function (c) {
                c.checked = toggle.checked;
            });
            refreshGroupStates();
            schedulePreview();
        });
    });

    document.getElementById('xh-select-all').addEventListener('click', function () {
        document.querySelectorAll('.xh-col-check').forEach(function (c) { c.checked = true; });
        refreshGroupStates();
        schedulePreview();
    });

    document.getElementById('xh-clear-all').addEventListener('click', function () {
        document.querySelectorAll('.xh-col-check').forEach(function (c) { c.checked = false; });
        refreshGroupStates();
        schedulePreview();
    });

    document.getElementById('xh-search').addEventListener('input', function () {
        var term = this.value.trim().toLowerCase();
        document.querySelectorAll('.xh-col').forEach(function (col) {
            col.classList.toggle('d-none', term !== '' && col.dataset.search.indexOf(term) === -1);
        });
    });

    document.getElementById('xh-download').addEventListener('click', download);

    applyDependentFilters();
    renderPresetPills();
    refreshGroupStates();
    runPreview();
})();
</script>
@stop
