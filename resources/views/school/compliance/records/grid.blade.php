@extends('adminlte::page')

@section('title', 'Bulk Compliance Entry')

@section('content_header')
@stop

@section('content')
    @include('school.compliance._styles')
    @include('school.partials._alerts')

    <div class="d-flex flex-wrap align-items-center justify-content-between tpl-page-head">
        <div>
            <h3 class="mb-0"><i class="fas fa-table mr-2"></i>Bulk Compliance Entry</h3>
            <small class="text-muted">Fill pack fields for a whole class at once, or round-trip the data through Excel.</small>
        </div>
        <div class="tpl-head-actions">
            <a href="{{ route('school.compliance.records.template', request()->query() + ['owner_type' => $ownerType]) }}"
               class="btn tpl-btn-ghost"><i class="fas fa-file-csv mr-1"></i> Download CSV</a>
            <button type="button" class="btn tpl-btn-ghost" data-toggle="modal" data-target="#cmpImportModal">
                <i class="fas fa-file-import mr-1"></i> Import CSV
            </button>
        </div>
    </div>

    {{-- Owner + view tabs --}}
    <div class="d-flex flex-wrap align-items-center mb-3" style="gap:1rem;">
        <div class="tpl-toolbar mb-0">
            <a class="tpl-pill {{ $ownerType === 'student' ? 'active' : '' }}" href="{{ route('school.compliance.records.grid', ['owner_type' => 'student']) }}">Students</a>
            <a class="tpl-pill {{ $ownerType === 'staff' ? 'active' : '' }}" href="{{ route('school.compliance.records.grid', ['owner_type' => 'staff']) }}">Staff</a>
        </div>
        <div class="tpl-toolbar mb-0">
            <a class="tpl-pill" href="{{ route('school.compliance.records.index', request()->query() + ['owner_type' => $ownerType]) }}"><i class="fas fa-list mr-1"></i>List</a>
            <a class="tpl-pill active" href="{{ route('school.compliance.records.grid', request()->query() + ['owner_type' => $ownerType]) }}"><i class="fas fa-table mr-1"></i>Grid</a>
        </div>
    </div>

    @if($scopeNote)
        <div class="tpl-banner mb-3"><i class="fas fa-info-circle mr-1"></i>{{ $scopeNote }}</div>
    @endif

    @if(session('import_notes'))
        <div class="tpl-banner is-warning mb-3">
            <strong><i class="fas fa-exclamation-triangle mr-1"></i>Import notes</strong>
            <ul class="mb-0 mt-1 pl-3">
                @foreach(session('import_notes') as $note)<li>{{ $note }}</li>@endforeach
            </ul>
        </div>
    @endif

    @if($fields->isEmpty())
        <div class="tpl-card no-hover"><div class="tpl-empty">
            <div class="tpl-empty-ico"><i class="fas fa-sliders-h"></i></div>
            <div class="tpl-empty-title">No compliance fields active for {{ $ownerType }}</div>
            <div class="tpl-empty-sub"><a href="{{ route('school.compliance.packs.index') }}">Install a pack</a> or enable fields in <a href="{{ route('school.compliance.fields.index', ['applies_to' => $ownerType]) }}">Field Settings</a>.</div>
        </div></div>
    @else
        {{-- Filters --}}
        <form method="GET" class="tpl-form mb-3">
            <input type="hidden" name="owner_type" value="{{ $ownerType }}">
            <div class="d-flex flex-wrap align-items-end" style="gap:.6rem;">
                <div style="flex:1 1 220px;max-width:300px;">
                    <label class="small mb-1">Search</label>
                    <input type="text" name="q" class="form-control" placeholder="{{ $ownerType === 'student' ? 'Name or admission no…' : 'Name or employee code…' }}" value="{{ $search }}">
                </div>

                @if($ownerType === 'student')
                    <div style="flex:0 0 180px;">
                        <label class="small mb-1">Class</label>
                        <select name="class_id" class="form-control" onchange="this.form.submit()">
                            <option value="">All classes</option>
                            @foreach($classes as $c)
                                <option value="{{ $c->id }}" @selected($classId === $c->id)>{{ $c->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div style="flex:0 0 180px;">
                        <label class="small mb-1">Section</label>
                        <select name="section_id" class="form-control">
                            <option value="">All sections</option>
                            @foreach($sections as $s)
                                <option value="{{ $s->id }}" @selected($sectionId === $s->id)>{{ $s->name }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif

                <div style="flex:0 0 130px;">
                    <label class="small mb-1">Rows</label>
                    <select name="per_page" class="form-control" onchange="this.form.submit()">
                        @foreach($gridSizes as $size)
                            <option value="{{ $size }}" @selected($perPage === $size)>{{ $size }} / page</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <button class="btn tpl-btn-primary"><i class="fas fa-filter mr-1"></i> Filter</button>
                    @if($search || $classId || $sectionId)
                        <a href="{{ route('school.compliance.records.grid', ['owner_type' => $ownerType]) }}" class="btn tpl-btn-ghost"><i class="fas fa-times mr-1"></i> Clear</a>
                    @endif
                </div>
            </div>
        </form>

        @if($errors->any())
            <div class="tpl-banner is-warning mb-3">
                <strong><i class="fas fa-exclamation-triangle mr-1"></i>Nothing was saved — fix these first:</strong>
                <ul class="mb-0 mt-1 pl-3">
                    @foreach(array_slice($errors->all(), 0, 10) as $err)<li>{{ $err }}</li>@endforeach
                    @if(count($errors->all()) > 10)<li>…and {{ count($errors->all()) - 10 }} more.</li>@endif
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('school.compliance.records.grid.save') }}" id="cmpGridForm">
            @csrf
            @method('PUT')
            <input type="hidden" name="owner_type" value="{{ $ownerType }}">
            <input type="hidden" name="return_to" value="{{ request()->fullUrl() }}">

            <div class="tpl-card no-hover">
                <div class="tpl-card-head">
                    <h5 class="tpl-card-title"><i class="fas fa-table"></i> {{ $ownerType === 'student' ? 'Students' : 'Staff' }}</h5>
                    <span class="text-muted" style="font-size:12px;">
                        {{ $records->total() }} record(s) · {{ $fields->count() }} field(s)
                    </span>
                </div>

                <div class="cmp-grid-scroll">
                    <table class="table tpl-table cmp-grid">
                        <thead>
                            <tr>
                                <th class="cmp-grid-id">{{ $ownerType === 'student' ? 'Student' : 'Staff' }}</th>
                                @foreach($fields as $f)
                                    <th title="{{ $f['help'] ?: $f['key'] }}">
                                        <div class="cmp-grid-th">
                                            <span>
                                                {{ $f['label'] }}
                                                @if($f['required'])<span class="text-danger">*</span>@endif
                                            </span>
                                            <button type="button" class="cmp-fill-down" data-col="{{ $loop->index + 1 }}"
                                                    title="Copy the first row's value down this whole column">
                                                <i class="fas fa-angle-double-down"></i>
                                            </button>
                                        </div>
                                    </th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($records as $rec)
                                <tr>
                                    <td class="cmp-grid-id">
                                        <div style="font-weight:600;">
                                            {{ $ownerType === 'student'
                                                ? trim($rec->first_name . ' ' . $rec->last_name)
                                                : (optional($rec->user)->name ?? ('Staff #' . $rec->id)) }}
                                        </div>
                                        <div class="tpl-card-meta">
                                            {{ $ownerType === 'student' ? ($rec->admission_no ?: '—') : ($rec->employee_code ?: '—') }}
                                            @if($ownerType === 'student' && $rec->enrollment_class_id)
                                                · {{ $classMap[$rec->enrollment_class_id] ?? '' }}{{ $rec->enrollment_section_id ? ' / ' . ($sectionMap[$rec->enrollment_section_id] ?? '') : '' }}
                                            @endif
                                        </div>
                                    </td>

                                    @foreach($fields as $f)
                                        @include('school.compliance.records._cell', [
                                            'f'        => $f,
                                            'recordId' => $rec->id,
                                            'value'    => $values[$rec->id][$f['key']] ?? null,
                                        ])
                                    @endforeach
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="{{ $fields->count() + 1 }}">
                                        <div class="tpl-empty">
                                            <div class="tpl-empty-title">No records in this scope.</div>
                                            <div class="tpl-empty-sub">Try clearing the filters or switching academic session.</div>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if($records->isNotEmpty())
                    <div class="cmp-grid-bar">
                        <button class="btn tpl-btn-primary" id="cmpGridSave"><i class="fas fa-save mr-1"></i> Save this page</button>
                        <span class="cmp-grid-dirty" id="cmpGridDirty" hidden></span>
                        <span class="text-muted ml-auto" style="font-size:12px;">
                            <kbd>Tab</kbd> next · <kbd>Enter</kbd>/<kbd>↑</kbd><kbd>↓</kbd> move rows ·
                            <i class="fas fa-angle-double-down"></i> fills a column · only this page is saved.
                        </span>
                    </div>
                @endif
            </div>
        </form>

        <div class="mt-3">{{ $records->appends(['owner_type' => $ownerType])->links() }}</div>
    @endif

    {{-- Import modal --}}
    <div class="modal fade" id="cmpImportModal" tabindex="-1" role="dialog" aria-labelledby="cmpImportTitle" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <form method="POST" action="{{ route('school.compliance.records.import') }}" enctype="multipart/form-data" class="modal-content tpl-form">
                @csrf
                <input type="hidden" name="owner_type" value="{{ $ownerType }}">
                <div class="modal-header">
                    <h5 class="modal-title" id="cmpImportTitle"><i class="fas fa-file-import mr-2"></i>Import compliance CSV</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                </div>
                <div class="modal-body">
                    <p class="tpl-card-meta">
                        Download the CSV first, edit it in Excel, then upload it back. Rows are matched on the
                        <strong>id</strong> column — keep it intact. Only columns named after a compliance field are read;
                        name, class and admission number are there for readability and are ignored on import.
                    </p>
                    <div class="form-group">
                        <label>CSV file</label>
                        <input type="file" name="file" class="form-control-file" accept=".csv,text/csv" required>
                        <small class="tpl-card-meta d-block mt-1">Max 10 MB / 5,000 rows per file.</small>
                    </div>
                    <div class="tpl-banner">
                        <i class="fas fa-info-circle mr-1"></i>
                        Rows that fail validation are skipped and listed back to you — the valid rows still import.
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn tpl-btn-ghost" data-dismiss="modal">Cancel</button>
                    <button class="btn tpl-btn-primary"><i class="fas fa-upload mr-1"></i> Import</button>
                </div>
            </form>
        </div>
    </div>
@stop

@section('js')
<script>
(function () {
    var form = document.getElementById('cmpGridForm');
    if (!form) return;

    var dirty = new Set();
    var badge = document.getElementById('cmpGridDirty');

    function paint() {
        if (!badge) return;
        if (dirty.size === 0) {
            badge.hidden = true;
            return;
        }
        badge.hidden = false;
        badge.textContent = dirty.size + ' unsaved change' + (dirty.size === 1 ? '' : 's');
    }

    // Mark a cell as changed against the value it was rendered with, so undoing
    // an edit clears the flag rather than leaving a false "unsaved" state.
    form.addEventListener('input', onEdit);
    form.addEventListener('change', onEdit);

    function onEdit(e) {
        var el = e.target;
        if (!el.name || el.name.indexOf('rows[') !== 0) return;

        var cell = el.closest('td');
        var original = el.dataset.original != null ? el.dataset.original : '';
        var current = el.type === 'checkbox' ? (el.checked ? '1' : '0') : el.value;

        if (current === original) {
            dirty.delete(el.name);
            if (cell) cell.classList.remove('is-dirty');
        } else {
            dirty.add(el.name);
            if (cell) cell.classList.add('is-dirty');
        }
        paint();
    }

    form.addEventListener('submit', function () {
        dirty.clear();
        window.removeEventListener('beforeunload', warn);
    });

    function warn(e) {
        if (dirty.size === 0) return;
        e.preventDefault();
        e.returnValue = '';
    }
    window.addEventListener('beforeunload', warn);

    // --- spreadsheet keyboard nav ----------------------------------------
    // Enter and Up/Down move between rows in the same column. Arrows are safe
    // on single-line inputs (they do nothing there), but NOT on a select, where
    // Up/Down natively change the selected option — so selects are skipped.
    function moveRow(fromInput, delta) {
        var cell = fromInput.closest('td');
        var row = cell && cell.parentElement;
        if (!row) return;
        var target = delta > 0 ? row.nextElementSibling : row.previousElementSibling;
        if (!target) return;
        var idx = Array.prototype.indexOf.call(row.children, cell);
        var next = target.children[idx];
        var input = next && next.querySelector('input, select, textarea');
        if (input) { input.focus(); if (input.select) input.select(); }
    }

    form.addEventListener('keydown', function (e) {
        var el = e.target;
        if (!el.name || el.name.indexOf('rows[') !== 0) return;
        if (el.tagName === 'TEXTAREA') return;

        if (e.key === 'Enter') {
            e.preventDefault();
            moveRow(el, 1);
        } else if ((e.key === 'ArrowDown' || e.key === 'ArrowUp') && el.tagName !== 'SELECT') {
            e.preventDefault();
            moveRow(el, e.key === 'ArrowDown' ? 1 : -1);
        }
    });

    // --- fill down --------------------------------------------------------
    // Copy the first row's value down the whole column. This is the reason the
    // grid exists: "every student in this class is Minority Group = None" is
    // one click, not 40 keystrokes.
    document.addEventListener('click', function (e) {
        var btn = e.target.closest('.cmp-fill-down');
        if (!btn || !form.contains(btn)) return;

        var colIndex = parseInt(btn.dataset.col, 10);
        var rows = form.querySelectorAll('tbody tr');
        if (rows.length < 2) return;

        var firstCell = rows[0].children[colIndex];
        var source = firstCell && firstCell.querySelector('input, select, textarea');
        if (!source) return;

        var value = source.type === 'checkbox' ? source.checked : source.value;
        if (value === '' || value === null) {
            if (!window.confirm('The first row is empty — clear this column for all ' + rows.length + ' rows?')) return;
        }

        var changed = 0;
        for (var i = 1; i < rows.length; i++) {
            var cell = rows[i].children[colIndex];
            var input = cell && cell.querySelector('input, select, textarea');
            if (!input) continue;
            if (input.type === 'checkbox') { input.checked = value; }
            else { input.value = value; }
            // Route through the same handler so dirty tracking stays truthful.
            input.dispatchEvent(new Event('input', { bubbles: true }));
            input.dispatchEvent(new Event('change', { bubbles: true }));
            changed++;
        }

        btn.classList.add('is-done');
        setTimeout(function () { btn.classList.remove('is-done'); }, 700);
    });
})();
</script>
@stop
