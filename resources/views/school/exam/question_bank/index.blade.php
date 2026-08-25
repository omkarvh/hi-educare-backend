@extends('adminlte::page')

@section('title', 'Question Bank')

@section('plugins.Datatables', true)

@section('content_header')
<div class="tpl-page-head">
    <h3 class="mb-0">Question Bank</h3>
    <small class="text-muted">All questions available for online exams</small>
</div>
@stop

@section('content')
@include('school.partials._alerts')

@if(session('bulk_errors'))
<div class="alert alert-warning alert-dismissible fade show" role="alert">
    <p><strong><i class="fas fa-exclamation-triangle"></i> Some questions could not be uploaded.</strong></p>
    <p>Successfully processed {{ session('success_count') }} out of {{ session('total_rows') }} rows.</p>
    <p>Details for failed rows:</p>
    <ul class="list-unstyled">
        @foreach(session('bulk_errors') as $error)
        <li>
            <strong>Line {{ $error['line'] }}:</strong>
            <ul>
                @foreach($error['messages'] as $msg)
                <li>{{ $msg }}</li>
                @endforeach
            </ul>
        </li>
        @endforeach
    </ul>
    <button type="button" class="close" data-dismiss="alert" aria-label="Close">
        <span aria-hidden="true">&times;</span>
    </button>
</div>
@endif

{{-- Headline counts. Compact tiles (icon left, number right) so the whole
     strip stays short — a low band of colour, not four tall cards. Hues are
     the online-exam module's own palette, deliberately independent of
     --tpl-primary so they read the same in every school's theme. --}}
<div class="qb-stats mb-3">
    <div class="qb-stat is-blue">
        <div class="qb-stat-ico"><i class="fas fa-database"></i></div>
        <div class="qb-stat-body">
            <div class="qb-stat-value">{{ number_format($stats['total']) }}</div>
            <div class="qb-stat-label">Total questions</div>
        </div>
    </div>
    <div class="qb-stat is-purple">
        <div class="qb-stat-ico"><i class="fas fa-shapes"></i></div>
        <div class="qb-stat-body">
            <div class="qb-stat-value">{{ number_format($stats['type_count']) }}</div>
            <div class="qb-stat-label">Question types</div>
        </div>
    </div>
    <div class="qb-stat is-green">
        <div class="qb-stat-ico"><i class="fas fa-star"></i></div>
        <div class="qb-stat-body">
            <div class="qb-stat-value">{{ number_format($stats['total_marks']) }}</div>
            <div class="qb-stat-label">Total marks</div>
        </div>
    </div>
    <div class="qb-stat is-teal">
        <div class="qb-stat-ico"><i class="fas fa-check-circle"></i></div>
        <div class="qb-stat-body">
            <div class="qb-stat-value">{{ number_format($stats['used']) }}</div>
            <div class="qb-stat-label">Used on papers</div>
        </div>
    </div>
    <div class="qb-stat is-amber">
        <div class="qb-stat-ico"><i class="fas fa-inbox"></i></div>
        <div class="qb-stat-body">
            <div class="qb-stat-value">{{ number_format($stats['unused']) }}</div>
            <div class="qb-stat-label">Never used</div>
        </div>
    </div>
    {{-- Distinct from "Never used": that is finished work waiting for a paper,
         this is unfinished work no paper can reach yet. --}}
    <div class="qb-stat is-slate">
        <div class="qb-stat-ico"><i class="fas fa-pen-nib"></i></div>
        <div class="qb-stat-body">
            <div class="qb-stat-value">{{ number_format($stats['drafts']) }}</div>
            <div class="qb-stat-label">Drafts</div>
        </div>
    </div>
</div>

<div class="d-flex flex-wrap justify-content-end align-items-center mb-3" style="gap: 8px;">
    <a href="{{ route('school.online-exam.question-bank.bulk-upload.create') }}" class="btn tpl-btn-ghost">
        <i class="fas fa-upload mr-1"></i> Bulk Upload
    </a>
    <a href="{{ route('school.online-exam.question-bank.create') }}" class="btn tpl-btn-primary">
        <i class="fas fa-plus mr-1"></i> Add New Question
    </a>
</div>

{{-- Filter rail. Every one of these is applied SERVER-SIDE — the previous
     version pulled the whole bank and searched it in the browser, which stops
     being usable at a few thousand questions. --}}
<div class="tpl-card no-hover mb-3">
    <div class="tpl-card-body pb-2">
        <div class="row">
            <div class="col-md-2 form-group mb-2">
                <label class="small text-muted mb-1">Type</label>
                <select id="f-type" class="form-control form-control-sm">
                    <option value="">All types</option>
                    @foreach($typeOptions as $key => $label)
                        <option value="{{ $key }}">{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2 form-group mb-2">
                <label class="small text-muted mb-1">Difficulty</label>
                <select id="f-difficulty" class="form-control form-control-sm">
                    <option value="">All levels</option>
                    @foreach($bandOptions as $key => $label)
                        <option value="{{ $key }}">{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2 form-group mb-2">
                <label class="small text-muted mb-1">@term('class')</label>
                <select id="f-class" class="form-control form-control-sm">
                    <option value="">All</option>
                    @foreach($classes as $class)
                        <option value="{{ $class->id }}">{{ $class->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2 form-group mb-2">
                <label class="small text-muted mb-1">@term('subject')</label>
                <select id="f-subject" class="form-control form-control-sm">
                    <option value="">All</option>
                    @foreach($subjects as $subject)
                        <option value="{{ $subject->id }}" data-classes="{{ json_encode($subjectClassMap[$subject->id] ?? []) }}">{{ $subject->name }}{{ $subject->subject_code ? ' ('.$subject->subject_code.')' : '' }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2 form-group mb-2">
                <label class="small text-muted mb-1">Topic</label>
                <select id="f-topic" class="form-control form-control-sm">
                    <option value="">All</option>
                    @foreach($topics as $topic)
                        <option value="{{ $topic->id }}">{{ $topic->fullName() }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2 form-group mb-2">
                <label class="small text-muted mb-1">Status</label>
                <select id="f-state" class="form-control form-control-sm">
                    <option value="">All</option>
                    <option value="published">Published</option>
                    <option value="draft">Draft</option>
                </select>
            </div>
            <div class="col-md-2 form-group mb-2">
                <label class="small text-muted mb-1">Code</label>
                <input type="text" id="f-code" class="form-control form-control-sm" placeholder="que_…">
            </div>
        </div>
        <div class="d-flex align-items-center flex-wrap" style="gap:12px;">
            <label class="small mb-0 d-flex align-items-center">
                <input type="checkbox" id="f-unused" class="mr-1"> Never used on a paper
            </label>
            <button type="button" id="f-reset" class="btn btn-xs tpl-btn-ghost">Clear filters</button>

            <span class="ml-auto small text-muted" id="bulk-hint" style="display:none;"></span>

            {{-- Bulk re-tag: after a paper runs, calibration tells you which
                 questions were mis-tagged. This is how you act on twenty of
                 them without opening twenty forms. --}}
            <div class="input-group input-group-sm" style="width:280px;" id="bulk-box">
                <select id="bulk-difficulty" class="form-control form-control-sm">
                    <option value="">Re-tag selected as…</option>
                    @foreach($bandOptions as $key => $label)
                        <option value="{{ $key }}">{{ $label }}</option>
                    @endforeach
                </select>
                <div class="input-group-append">
                    <button class="btn btn-sm tpl-btn-primary" type="button" id="bulk-apply">Apply</button>
                </div>
            </div>
        </div>
    </div>
</div>

<table id="questions-table" class="table tpl-table" style="width:100%">
    <thead>
        <tr>
            <th style="width:28px;"><input type="checkbox" id="check-all"></th>
            <th class="tpl-td-num">#</th>
            <th>Question</th>
            <th>Type</th>
            <th>Level</th>
            <th>@term('class')</th>
            <th>@term('subject')</th>
            <th>Topic</th>
            <th>Status</th>
            <th class="text-right">Marks</th>
            <th class="text-right">Used</th>
            <th class="text-right">Actions</th>
        </tr>
    </thead>
    <tbody></tbody>
</table>
@stop

@push('css')
<style>
    /* Compact status strip: auto-fits into one low band on desktop, wraps on
       phones. Icon left, number right — keeps each tile short. */
    .qb-stats {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(160px, 1fr));
        gap: 10px;
    }
    .qb-stat {
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 10px 14px;
        border-radius: 12px;
        border: 0;
    }
    .qb-stat-ico {
        flex: 0 0 auto;
        width: 38px;
        height: 38px;
        border-radius: 10px;
        background: rgba(255, 255, 255, .7);
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 16px;
    }
    .qb-stat-value { font-size: 22px; font-weight: 800; line-height: 1.1; }
    .qb-stat-label { font-size: 11px; font-weight: 600; opacity: .9; }

    .qb-stat.is-blue   { background: #e6f1fb; color: #185fa5; }
    .qb-stat.is-blue   .qb-stat-ico, .qb-stat.is-blue   .qb-stat-value { color: #0c447c; }
    .qb-stat.is-purple { background: #eeedfe; color: #534ab7; }
    .qb-stat.is-purple .qb-stat-ico, .qb-stat.is-purple .qb-stat-value { color: #3c3489; }
    .qb-stat.is-green  { background: #e1f5ee; color: #0f6e56; }
    .qb-stat.is-green  .qb-stat-ico, .qb-stat.is-green  .qb-stat-value { color: #085041; }
    .qb-stat.is-teal   { background: #e0f3f5; color: #0e6d78; }
    .qb-stat.is-teal   .qb-stat-ico, .qb-stat.is-teal   .qb-stat-value { color: #08505a; }
    .qb-stat.is-amber  { background: #faeeda; color: #854f0b; }
    .qb-stat.is-amber  .qb-stat-ico, .qb-stat.is-amber  .qb-stat-value { color: #633806; }
    /* Deliberately the quietest tile in the strip — a draft count is a to-do,
       not an achievement, and it should not compete with the bank's size. */
    .qb-stat.is-slate  { background: #eceef2; color: #4a5262; }
    .qb-stat.is-slate  .qb-stat-ico, .qb-stat.is-slate  .qb-stat-value { color: #333a48; }

    /* Row status pill. Published is intentionally understated — it is the
       normal case; the draft is what needs to catch the eye. */
    .qb-state {
        display: inline-block;
        font-size: 11px;
        font-weight: 700;
        letter-spacing: .03em;
        padding: 3px 8px;
        border-radius: 4px;
        white-space: nowrap;
    }
    .qb-state.is-published { background: #e1f5ee; color: #0f6e56; }
    .qb-state.is-draft     { background: #faeeda; color: #854f0b; }
</style>
@endpush

@section('js')
<script>
$(document).ready(function () {
    var selected = new Set();

    var table = tplDataTable('#questions-table', {
        tplTitle: '<i class="fas fa-question-circle"></i> All Questions',
        tplView: false,
        processing: true,
        serverSide: true,
        responsive: true,
        ajax: {
            url: "{{ route('school.online-exam.question-bank.data') }}",
            data: function (d) {
                d.question_type     = $('#f-type').val();
                d.difficulty        = $('#f-difficulty').val();
                d.school_class_id   = $('#f-class').val();
                d.subject_id        = $('#f-subject').val();
                d.question_topic_id = $('#f-topic').val();
                d.code              = $('#f-code').val();
                d.state             = $('#f-state').val();
                d.only_unused       = $('#f-unused').is(':checked') ? 1 : '';
            }
        },
        columns: [
            {
                data: 'id', orderable: false, searchable: false,
                render: function (id) {
                    return '<input type="checkbox" class="row-check" value="' + id + '"'
                        + (selected.has(String(id)) ? ' checked' : '') + '>';
                }
            },
            { data: null, name: 'index', orderable: false, searchable: false, className: 'tpl-td-num', defaultContent: '' },
            { data: 'question_preview', name: 'question' },
            { data: 'type_label', name: 'question_type' },
            { data: 'difficulty_label', name: 'difficulty' },
            { data: 'class_name', name: 'schoolClass.name' },
            { data: 'subject_name', name: 'subject.name' },
            { data: 'topic_name', name: 'topic.name' },
            { data: 'state', name: 'is_active' },
            { data: 'marks', name: 'marks', className: 'text-right' },
            { data: 'usage', name: 'usage_count', className: 'text-right' },
            { data: 'actions', name: 'actions', orderable: false, searchable: false, className: 'text-right' }
        ],
        autoWidth: false,
        order: [],
        language: { searchPlaceholder: 'Search questions…' }
    });

    function reload() { table.ajax.reload(); }

    // ── Subject filter follows Class filter ──────────────────────────────
    // Pick a class and the Subject list narrows to that class's subjects,
    // so it stops being every class's subjects at once. No class = show all.
    var $subjectSel = $('#f-subject');
    var subjectOptions = $subjectSel.find('option').toArray();
    function syncSubjects() {
        var cid = parseInt($('#f-class').val(), 10);
        var hasClass = !!$('#f-class').val();
        subjectOptions.forEach(function (opt) {
            if (!opt.value) return; // keep "All"
            var ids;
            try { ids = JSON.parse(opt.getAttribute('data-classes') || '[]'); }
            catch (e) { ids = []; }
            // No class picked → show all (globals included). Class picked →
            // only that class's subjects, matching the rest of the module.
            var show = !hasClass || ids.indexOf(cid) !== -1;
            opt.hidden = !show;
            opt.disabled = !show;
        });
        var cur = $subjectSel[0].options[$subjectSel[0].selectedIndex];
        if (cur && cur.value && cur.hidden) $subjectSel.val(''); // reset if hidden
    }
    syncSubjects();

    $('#f-type, #f-difficulty, #f-subject, #f-topic, #f-state, #f-unused').on('change', reload);
    // Class change re-narrows subjects first, then reloads with the valid pair.
    $('#f-class').on('change', function () { syncSubjects(); reload(); });

    var codeTimer = null;
    $('#f-code').on('input', function () {
        clearTimeout(codeTimer);
        codeTimer = setTimeout(reload, 300);
    });

    $('#f-reset').on('click', function () {
        $('#f-type, #f-difficulty, #f-class, #f-subject, #f-topic, #f-state').val('');
        $('#f-code').val('');
        $('#f-unused').prop('checked', false);
        syncSubjects();
        reload();
    });

    // ── selection + bulk re-tag ──────────────────────────────────────────
    function refreshBulkHint() {
        var hint = $('#bulk-hint');
        if (selected.size === 0) { hint.hide(); return; }
        hint.text(selected.size + ' selected').show();
    }

    $('#questions-table').on('change', '.row-check', function () {
        var id = String($(this).val());
        if (this.checked) selected.add(id); else selected.delete(id);
        refreshBulkHint();
    });

    $('#check-all').on('change', function () {
        var on = this.checked;
        $('#questions-table .row-check').each(function () {
            this.checked = on;
            var id = String($(this).val());
            if (on) selected.add(id); else selected.delete(id);
        });
        refreshBulkHint();
    });

    $('#bulk-apply').on('click', function () {
        var band = $('#bulk-difficulty').val();

        if (!band) { alert('Choose a difficulty level first.'); return; }
        if (selected.size === 0) { alert('Select at least one question.'); return; }

        $.ajax({
            url: "{{ route('school.online-exam.question-bank.bulk-difficulty') }}",
            method: 'POST',
            data: {
                _token: "{{ csrf_token() }}",
                ids: Array.from(selected),
                difficulty: band
            },
            success: function (res) {
                selected.clear();
                $('#check-all').prop('checked', false);
                refreshBulkHint();
                reload();
                alert(res.message);
            },
            error: function () { alert('Could not re-tag those questions.'); }
        });
    });
});
</script>
@stop
