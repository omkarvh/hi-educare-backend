@extends('adminlte::page')

@section('title', 'OSM — ' . $session->title)

@section('content_header')@stop

@php
    $statusBadge = [
        'draft'=>'secondary','uploading'=>'info','ready'=>'info',
        'evaluating'=>'warning','moderation'=>'primary','completed'=>'success','archived'=>'secondary',
    ];
    $sheetBadge = [
        'pending'=>'secondary','assigned'=>'info','evaluating'=>'warning',
        'evaluated'=>'success','moderation'=>'primary','finalized'=>'success','rejected'=>'danger',
    ];
@endphp

@section('content')
@include('school.osm.partials.header', ['activeTab' => 'sessions'])

@if(session('success'))
    <div class="alert alert-success alert-dismissible"><button type="button" class="close" data-dismiss="alert">×</button>{{ session('success') }}</div>
@endif
@if(session('error'))
    <div class="alert alert-warning alert-dismissible"><button type="button" class="close" data-dismiss="alert">×</button>{{ session('error') }}</div>
@endif

{{-- Summary bar --}}
<div class="card shadow-sm mb-3">
    <div class="card-body d-flex flex-wrap justify-content-between align-items-center">
        <div>
            <h4 class="font-weight-bold mb-1">{{ $session->title }}
                <span class="badge badge-{{ $statusBadge[$session->status] ?? 'secondary' }} ml-1">{{ ucfirst($session->status) }}</span>
                @if($session->anonymous_mode)<span class="badge badge-dark">Anonymous</span>@endif
            </h4>
            <div class="text-muted" style="font-size:0.85rem;">
                {{ $session->subject->name ?? '—' }} ·
                {{ $session->schoolClass->name ?? '—' }}@if($session->section) / {{ $session->section->name }}@endif ·
                Max {{ rtrim(rtrim(number_format($session->total_marks,2),'0'),'.') }} marks
                @if($session->exam) · Linked: {{ $session->exam->name }}@endif
            </div>
        </div>
        <div class="text-right">
            <div class="d-flex" style="gap:18px;">
                <div><div class="h4 mb-0 font-weight-bold">{{ $summary['sheets'] }}</div><small class="text-muted">Sheets</small></div>
                <div><div class="h4 mb-0 font-weight-bold text-warning">{{ $summary['pending'] }}</div><small class="text-muted">Pending</small></div>
                <div><div class="h4 mb-0 font-weight-bold text-success">{{ $summary['evaluated'] }}</div><small class="text-muted">Evaluated</small></div>
                <div><div class="h4 mb-0 font-weight-bold">{{ $summary['questions'] }}</div><small class="text-muted">Questions</small></div>
            </div>
            <a href="{{ route('school.osm.sessions.edit', $session) }}" class="btn btn-sm btn-outline-primary mt-2"><i class="fas fa-edit"></i> Edit</a>
            @if($session->sync_to_report_card)
                <form action="{{ route('school.osm.sessions.sync-marks', $session) }}" method="POST" class="d-inline" onsubmit="return confirm('Push finalized scores to the report card (exam marks)?');">
                    @csrf
                    <button class="btn btn-sm btn-outline-success mt-2"><i class="fas fa-sync-alt"></i> Sync to Report Card</button>
                </form>
            @endif
            <a href="{{ route('school.osm.reports.analytics', $session) }}" class="btn btn-sm btn-outline-secondary mt-2"><i class="fas fa-chart-pie"></i> Analytics</a>
        </div>
    </div>
</div>

<ul class="nav nav-tabs" id="osmTabs" role="tablist">
    <li class="nav-item"><a class="nav-link active" data-toggle="tab" href="#tab-questions"><i class="fas fa-list-ol mr-1"></i> Question Paper</a></li>
    <li class="nav-item"><a class="nav-link" data-toggle="tab" href="#tab-sheets"><i class="fas fa-file-upload mr-1"></i> Answer Sheets ({{ $summary['sheets'] }})</a></li>
    <li class="nav-item"><a class="nav-link" data-toggle="tab" href="#tab-evaluators"><i class="fas fa-users mr-1"></i> Evaluators</a></li>
</ul>

<div class="tab-content card card-outline shadow-sm border-top-0" style="border-radius:0 0 .25rem .25rem;">
    {{-- ===================== QUESTION PAPER ===================== --}}
    <div class="tab-pane fade show active p-3" id="tab-questions">
        <form action="{{ route('school.osm.sessions.questions', $session) }}" method="POST">
            @csrf
            <p class="text-muted">Define each question, its full text (optional rich text — formatting, sub-parts, images, equations), and its maximum marks. Compulsory questions must be marked before a paper can be finished.</p>
            <div id="q-list">
                @foreach($session->questions as $i => $q)
                    <div class="card border osm-q-card mb-2">
                        <div class="card-body py-2">
                            <input type="hidden" name="questions[{{ $i }}][id]" value="{{ $q->id }}">
                            <div class="form-row align-items-end">
                                <div class="col-md-2 form-group mb-1">
                                    <label class="small text-muted mb-1">Q. No. <span class="text-danger">*</span></label>
                                    <input type="text" name="questions[{{ $i }}][question_number]" class="form-control form-control-sm" value="{{ $q->question_number }}" required>
                                </div>
                                <div class="col-md-5 form-group mb-1">
                                    <label class="small text-muted mb-1">Short label (optional)</label>
                                    <input type="text" name="questions[{{ $i }}][question_label]" class="form-control form-control-sm" value="{{ $q->question_label }}" placeholder="e.g. Algebra — quadratic roots">
                                </div>
                                <div class="col-md-2 form-group mb-1">
                                    <label class="small text-muted mb-1">Max marks <span class="text-danger">*</span></label>
                                    <input type="number" step="0.01" min="0" name="questions[{{ $i }}][max_marks]" class="form-control form-control-sm" value="{{ rtrim(rtrim(number_format($q->max_marks,2),'0'),'.') }}" required>
                                </div>
                                <div class="col-md-2 form-group mb-1 text-center">
                                    <label class="small text-muted mb-1 d-block">Compulsory</label>
                                    <input type="checkbox" name="questions[{{ $i }}][is_compulsory]" value="1" @checked($q->is_compulsory)>
                                </div>
                                <div class="col-md-1 form-group mb-1 text-right">
                                    <button type="button" class="btn btn-xs btn-outline-danger q-remove" title="Remove question"><i class="fas fa-times"></i></button>
                                </div>
                            </div>
                            <div class="mt-1">
                                <label class="small text-muted mb-1">Question text (optional rich text)</label>
                                <textarea name="questions[{{ $i }}][question_text]" class="osm-q-editor">{{ $q->question_text }}</textarea>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
            <button type="button" class="btn btn-sm btn-outline-secondary" id="q-add"><i class="fas fa-plus mr-1"></i> Add Question</button>
            <button type="submit" class="btn btn-sm btn-osm-primary float-right"><i class="fas fa-save mr-1"></i> Save Question Paper</button>
        </form>
    </div>

    {{-- ===================== ANSWER SHEETS ===================== --}}
    <div class="tab-pane fade p-3" id="tab-sheets">
        @can('osm.upload.manage')
        <div class="card bg-light mb-3">
            <div class="card-body">
                <h6 class="font-weight-bold"><i class="fas fa-file-upload mr-1"></i> Bulk Upload Answer Sheets</h6>
                <p class="text-muted mb-2" style="font-size:0.85rem;">
                    Select all scanned scripts at once (PDF or image, ≤ 20 MB each). Files are auto-matched to students
                    when the <strong>roll number</strong> or <strong>admission number</strong> appears in the filename
                    (e.g. <code>YISADM-241.pdf</code>). Review the matches below and fix any marked <span class="badge badge-warning">Unmatched</span> before uploading. Re-uploading for a student replaces their previous file.
                </p>
                <form action="{{ route('school.osm.sessions.upload-sheets', $session) }}" method="POST" enctype="multipart/form-data" id="u-form">
                    @csrf
                    <div class="custom-file mb-2" style="max-width:480px;">
                        <input type="file" name="files[]" id="bulkFiles" class="custom-file-input" accept=".pdf,.jpg,.jpeg,.png" multiple>
                        <label class="custom-file-label" for="bulkFiles">Choose scripts…</label>
                    </div>
                    <div id="u-summary" class="small text-muted mb-2"></div>
                    <div class="table-responsive">
                        <table class="table table-sm d-none" id="u-table">
                            <thead><tr><th style="width:40%;">File</th><th>Student</th><th style="width:120px;" class="text-center">Match</th></tr></thead>
                            <tbody></tbody>
                        </table>
                    </div>
                    <button type="submit" class="btn btn-sm btn-osm-primary float-right" id="u-submit" disabled><i class="fas fa-upload mr-1"></i> Upload <span id="u-count"></span></button>
                </form>
            </div>
        </div>
        @endcan

        <div class="table-responsive">
            <table class="table table-hover">
                <thead class="text-muted" style="font-size:0.74rem;text-transform:uppercase;">
                    <tr><th>{{ $session->anonymous_mode ? 'Code' : 'Student' }}</th><th class="text-center">Pages</th><th>Evaluator</th><th class="text-center">Score</th><th>Status</th><th class="text-right">Actions</th></tr>
                </thead>
                <tbody>
                    @forelse($sheets as $sheet)
                        <tr>
                            <td>
                                @if($session->anonymous_mode)
                                    <span class="badge badge-dark" style="font-family:monospace;">{{ $sheet->code }}</span>
                                @else
                                    <span style="font-weight:600;">{{ $sheet->student?->full_name ?? '—' }}</span>
                                    <div class="text-muted" style="font-size:0.72rem;">Roll {{ $sheet->student->roll_no ?? '—' }} · {{ $sheet->student->admission_no ?? '' }}</div>
                                @endif
                            </td>
                            <td class="text-center">{{ $sheet->page_count }}</td>
                            <td style="font-size:0.82rem;">{{ $sheet->assignedEvaluator?->user?->name ?? '—' }}</td>
                            <td class="text-center">{{ $sheet->total_score !== null ? rtrim(rtrim(number_format($sheet->total_score,2),'0'),'.') : '—' }}</td>
                            <td><span class="badge badge-{{ $sheetBadge[$sheet->status] ?? 'secondary' }}">{{ ucfirst($sheet->status) }}</span></td>
                            <td class="text-right">
                                <a href="{{ route('school.osm.file', $sheet) }}" target="_blank" class="btn btn-xs btn-outline-secondary" title="View file"><i class="fas fa-file-pdf"></i></a>
                                <a href="{{ route('school.osm.file.evaluated-pdf', $sheet) }}" target="_blank" class="btn btn-xs btn-outline-info" title="Evaluated copy"><i class="fas fa-file-download"></i></a>
                                @can('osm.evaluate.manage')
                                    <a href="{{ route('school.osm.evaluate.start', $sheet) }}" class="btn btn-xs btn-outline-primary" title="Evaluate"><i class="fas fa-pen-nib"></i></a>
                                @endcan
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted py-4">No answer sheets uploaded yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $sheets->links() }}
    </div>

    {{-- ===================== EVALUATORS ===================== --}}
    <div class="tab-pane fade p-3" id="tab-evaluators">
        <div class="row">
            <div class="col-md-5">
                <div class="card bg-light">
                    <div class="card-body">
                        <h6 class="font-weight-bold"><i class="fas fa-user-plus mr-1"></i> Assign Evaluators</h6>
                        <p class="text-muted" style="font-size:0.85rem;">Selected evaluators share the currently-unassigned papers round-robin. Existing assignments are preserved.</p>
                        <form action="{{ route('school.osm.sessions.assign-evaluators', $session) }}" method="POST">
                            @csrf
                            <select name="staff_ids[]" id="osm-evaluators" class="form-control" multiple>
                                @foreach($evaluators as $ev)
                                    <option value="{{ $ev->id }}">{{ $ev->user?->name ?? '—' }}</option>
                                @endforeach
                            </select>
                            <small class="text-muted">Pick one or more — papers are shared round-robin.</small>
                            <button type="submit" class="btn btn-sm btn-osm-primary btn-block mt-2"><i class="fas fa-random mr-1"></i> Assign &amp; Distribute</button>
                        </form>
                    </div>
                </div>
            </div>
            <div class="col-md-7">
                <table class="table table-sm">
                    <thead class="text-muted" style="font-size:0.74rem;text-transform:uppercase;"><tr><th>Evaluator</th><th class="text-center">Assigned</th><th class="text-center">Completed</th><th>Status</th></tr></thead>
                    <tbody>
                        @forelse($assignments as $a)
                            <tr>
                                <td>{{ $a->staff?->user?->name ?? '—' }}</td>
                                <td class="text-center">{{ $a->assigned_count }}</td>
                                <td class="text-center">{{ $a->completed_count }}</td>
                                <td><span class="badge badge-{{ $a->status === 'completed' ? 'success' : ($a->status === 'in_progress' ? 'warning' : 'info') }}">{{ ucfirst(str_replace('_',' ',$a->status)) }}</span></td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-center text-muted py-3">No evaluators assigned yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
                <a href="{{ route('school.osm.reports.evaluator', $session) }}" class="btn btn-xs btn-outline-secondary"><i class="fas fa-chart-line mr-1"></i> Evaluator performance</a>
            </div>
        </div>
    </div>
</div>

@php
    // Student directory for the bulk-upload auto-matcher.
    $studentDir = $students->map(fn ($st) => [
        'id'    => $st->id,
        'label' => trim(($st->roll_no ? $st->roll_no.' · ' : '').$st->full_name),
        'roll'  => strtolower(trim((string) $st->roll_no)),
        'adm'   => strtolower(trim((string) $st->admission_no)),
    ])->values();
@endphp

@section('css')
<link href="{{ asset('local-cdn-cache/cdn-jsdelivr-net-summernote-bs4.min.css') }}" rel="stylesheet">
<style>.osm-q-card .note-editor{margin-bottom:0;} .osm-q-card .note-editable{min-height:90px;}</style>
@stop

@push('js')
<script src="{{ asset('local-cdn-cache/cdn-jsdelivr-net-summernote-bs4.min.js') }}"></script>
<script>
$(function () {
    // ============ Question paper (rich text) ============
    var qIndex = {{ $session->questions->count() }};
    var summernoteOpts = {
        height: 110,
        toolbar: [
            ['style', ['bold', 'italic', 'underline', 'clear']],
            ['font', ['superscript', 'subscript']],
            ['fontsize', ['fontsize']],
            ['para', ['ul', 'ol', 'paragraph']],
            ['table', ['table']],
            ['insert', ['picture', 'link']],
            ['view', ['codeview']]
        ]
    };
    function initEditor($el) { $el.summernote(summernoteOpts); }
    $('.osm-q-editor').each(function () { initEditor($(this)); });

    $('#q-add').on('click', function () {
        var card = '<div class="card border osm-q-card mb-2"><div class="card-body py-2">' +
            '<div class="form-row align-items-end">' +
            '<div class="col-md-2 form-group mb-1"><label class="small text-muted mb-1">Q. No. <span class="text-danger">*</span></label><input type="text" name="questions['+qIndex+'][question_number]" class="form-control form-control-sm" required></div>' +
            '<div class="col-md-5 form-group mb-1"><label class="small text-muted mb-1">Short label (optional)</label><input type="text" name="questions['+qIndex+'][question_label]" class="form-control form-control-sm"></div>' +
            '<div class="col-md-2 form-group mb-1"><label class="small text-muted mb-1">Max marks <span class="text-danger">*</span></label><input type="number" step="0.01" min="0" name="questions['+qIndex+'][max_marks]" class="form-control form-control-sm" required></div>' +
            '<div class="col-md-2 form-group mb-1 text-center"><label class="small text-muted mb-1 d-block">Compulsory</label><input type="checkbox" name="questions['+qIndex+'][is_compulsory]" value="1" checked></div>' +
            '<div class="col-md-1 form-group mb-1 text-right"><button type="button" class="btn btn-xs btn-outline-danger q-remove" title="Remove question"><i class="fas fa-times"></i></button></div>' +
            '</div>' +
            '<div class="mt-1"><label class="small text-muted mb-1">Question text (optional rich text)</label>' +
            '<textarea name="questions['+qIndex+'][question_text]" class="osm-q-editor"></textarea></div>' +
            '</div></div>';
        var $card = $(card);
        $('#q-list').append($card);
        initEditor($card.find('.osm-q-editor'));
        qIndex++;
    });
    @if($session->questions->isEmpty()) $('#q-add').click(); @endif
    $(document).on('click', '.q-remove', function () {
        var $card = $(this).closest('.osm-q-card');
        var $ed = $card.find('.osm-q-editor');
        if ($ed.length && $ed.next('.note-editor').length) { $ed.summernote('destroy'); }
        $card.remove();
    });

    // ============ Bulk answer-sheet upload ============
    var students = @json($studentDir);
    var optionsHtml = '<option value="">— pick student —</option>';
    students.forEach(function (s) { optionsHtml += '<option value="'+s.id+'">'+$('<div>').text(s.label).html()+'</option>'; });

    // Find the best student match for a filename (admission no first, then roll as a token).
    function matchStudent(name) {
        var base = name.toLowerCase().replace(/\.[a-z0-9]+$/,'');
        var found = students.find(function (s) { return s.adm && base.indexOf(s.adm) !== -1; });
        if (found) return found.id;
        var tokens = base.split(/[^a-z0-9]+/).filter(Boolean);
        found = students.find(function (s) { return s.roll && tokens.indexOf(s.roll) !== -1; });
        return found ? found.id : '';
    }

    function refreshState() {
        var $rows = $('#u-table tbody tr');
        var chosen = {}, dups = 0, matched = 0;
        $rows.each(function () {
            var v = $(this).find('select').val();
            if (v) { matched++; if (chosen[v]) dups++; chosen[v] = (chosen[v]||0)+1; }
        });
        // Mark duplicates.
        $rows.each(function () {
            var v = $(this).find('select').val();
            $(this).toggleClass('table-warning', !!(v && chosen[v] > 1));
        });
        $('#u-count').text(matched ? '('+matched+')' : '');
        $('#u-submit').prop('disabled', matched === 0);
        var msg = $rows.length + ' file(s) selected · ' + matched + ' matched';
        if (dups) msg += ' · ⚠ same student picked more than once (later file wins)';
        $('#u-summary').text(msg);
    }

    $('#bulkFiles').on('change', function () {
        var files = this.files || [];
        $('.custom-file-label').text(files.length ? files.length + ' file(s) selected' : 'Choose scripts…');
        var $tb = $('#u-table tbody').empty();
        // student_ids[] are emitted in the SAME order as the FileList, keeping
        // each select aligned with its file index on submit.
        Array.prototype.forEach.call(files, function (f) {
            var match = matchStudent(f.name);
            var badge = match
                ? '<span class="badge badge-success">Matched</span>'
                : '<span class="badge badge-warning">Unmatched</span>';
            var $sel = $('<select name="student_ids[]" class="form-control form-control-sm osm-stu-select">'+optionsHtml+'</select>');
            $sel.val(match);
            var $tr = $('<tr>');
            $tr.append($('<td>').css('font-size','0.8rem').text(f.name));
            $tr.append($('<td>').append($sel));
            $tr.append($('<td class="text-center matchcell">').html(badge));
            $tb.append($tr);
        });
        $('#u-table').toggleClass('d-none', files.length === 0);
        $('.osm-stu-select').each(function () { $(this).select2 && $(this).select2({ width: '100%', dropdownParent: $('#tab-sheets') }); });
        refreshState();
    });

    $(document).on('change', '.osm-stu-select', function () {
        var $cell = $(this).closest('tr').find('.matchcell');
        $cell.html($(this).val() ? '<span class="badge badge-info">Set</span>' : '<span class="badge badge-warning">Unmatched</span>');
        refreshState();
    });

    $('#u-form').on('submit', function (e) {
        if ($('#u-submit').prop('disabled')) { e.preventDefault(); return; }
        $('#u-submit').prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-1"></i> Uploading…');
    });

    // ============ Evaluator picker ============
    if ($('#osm-evaluators').select2) { $('#osm-evaluators').select2({ width: '100%', placeholder: 'Select evaluators…' }); }
});
</script>
@endpush
@stop
