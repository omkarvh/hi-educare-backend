@php
    $val = fn($field, $default = null) => old($field, $session->$field ?? $default);
@endphp

@if($errors->any())
    <div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
@endif

<div class="row">
    <div class="col-md-8 form-group">
        <label>Title <span class="text-danger">*</span></label>
        <input type="text" name="title" class="form-control" value="{{ $val('title') }}" placeholder="e.g. Term 1 – Mathematics – Class 10A" required>
    </div>
    <div class="col-md-4 form-group">
        <label>Total Marks</label>
        <input type="number" step="0.01" min="0" name="total_marks" class="form-control" value="{{ $val('total_marks', 0) }}" placeholder="Auto-set from questions">
        <small class="text-muted">Auto-recalculated when you save the question paper.</small>
    </div>
</div>

<div class="row">
    <div class="col-md-4 form-group">
        <label>@term('class') <span class="text-danger">*</span></label>
        <select name="school_class_id" id="osm_class" class="form-control" required>
            <option value="">-- Select @term('class') --</option>
            @foreach($classes as $c)
                <option value="{{ $c->id }}" @selected((string)$val('school_class_id')===(string)$c->id)>{{ $c->name }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-4 form-group">
        <label>@term('section')</label>
        <select name="section_id" id="osm_section" class="form-control" data-selected="{{ $val('section_id') }}">
            <option value="">-- All sections --</option>
        </select>
    </div>
    <div class="col-md-4 form-group">
        <label>@term('subject') <span class="text-danger">*</span></label>
        <select name="subject_id" id="osm_subject" class="form-control" data-selected="{{ $val('subject_id') }}" required>
            <option value="">-- Select @term('subject') --</option>
            @foreach($subjects as $s)
                <option value="{{ $s->id }}" @selected((string)$val('subject_id')===(string)$s->id)>{{ $s->name }}</option>
            @endforeach
        </select>
    </div>
</div>

<div class="row">
    <div class="col-md-4 form-group">
        <label>Linked Exam <small class="text-muted">(optional)</small></label>
        <select name="exam_id" class="form-control">
            <option value="">— Standalone (no exam link) —</option>
            @foreach($exams as $e)
                <option value="{{ $e->id }}" @selected((string)$val('exam_id')===(string)$e->id)>{{ $e->name }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-4 form-group">
        <label>Exam Type <small class="text-muted">(for report-card sync)</small></label>
        <select name="exam_type_id" class="form-control">
            <option value="">—</option>
            @foreach($examTypes as $t)
                <option value="{{ $t->id }}" @selected((string)$val('exam_type_id')===(string)$t->id)>{{ $t->name }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-4 form-group">
        <label>Evaluation Deadline</label>
        <input type="date" name="evaluation_deadline" class="form-control"
               value="{{ $val('evaluation_deadline') ? \Illuminate\Support\Carbon::parse($val('evaluation_deadline'))->format('Y-m-d') : '' }}">
    </div>
</div>

<div class="row">
    <div class="col-md-4 form-group">
        <label>Moderation</label>
        <select name="moderation_level" class="form-control">
            @foreach([0=>'None — evaluator marks are final', 1=>'Single — head examiner reviews', 2=>'Two-level — moderator + chief'] as $k=>$label)
                <option value="{{ $k }}" @selected((string)$val('moderation_level',0)===(string)$k)>{{ $label }}</option>
            @endforeach
        </select>
        <small class="text-muted">When enabled, evaluated papers wait for a moderator to approve or override before they're finalized.</small>
    </div>
    <div class="col-md-4 form-group">
        <label>Report Card</label>
        <div class="custom-control custom-switch mt-2">
            <input type="hidden" name="sync_to_report_card" value="0">
            <input type="checkbox" class="custom-control-input" id="sync_to_report_card" name="sync_to_report_card" value="1" @checked($val('sync_to_report_card'))>
            <label class="custom-control-label" for="sync_to_report_card">Allow sync to report card (exam marks)</label>
        </div>
        <small class="text-muted">Requires a linked Exam + Exam Type. Sync is triggered from the session page.</small>
    </div>
    <div class="col-md-4 form-group">
        <label>Parent Portal</label>
        <div class="custom-control custom-switch mt-2">
            <input type="hidden" name="publish_to_parent" value="0">
            <input type="checkbox" class="custom-control-input" id="publish_to_parent" name="publish_to_parent" value="1" @checked($val('publish_to_parent'))>
            <label class="custom-control-label" for="publish_to_parent">Show evaluated copy to parents</label>
        </div>
        <small class="text-muted">Parents see finalized papers + per-question marks for their child.</small>
    </div>
</div>

<div class="row">
    <div class="col-md-6 form-group">
        <div class="custom-control custom-switch">
            <input type="hidden" name="anonymous_mode" value="0">
            <input type="checkbox" class="custom-control-input" id="anonymous_mode" name="anonymous_mode" value="1" @checked($val('anonymous_mode'))>
            <label class="custom-control-label" for="anonymous_mode">Anonymous evaluation (hide student identity from evaluators — coded papers)</label>
        </div>
    </div>
    <div class="col-md-6 form-group">
        <div class="custom-control custom-switch">
            <input type="hidden" name="allow_annotations" value="0">
            <input type="checkbox" class="custom-control-input" id="allow_annotations" name="allow_annotations" value="1" @checked($val('allow_annotations', true))>
            <label class="custom-control-label" for="allow_annotations">Allow on-image annotations (Phase 2)</label>
        </div>
    </div>
</div>

@if($session->exists)
    <div class="form-group col-md-4 px-0">
        <label>Status</label>
        <select name="status" class="form-control">
            @foreach(['draft','uploading','ready','evaluating','moderation','completed','archived'] as $st)
                <option value="{{ $st }}" @selected($val('status')===$st)>{{ ucfirst($st) }}</option>
            @endforeach
        </select>
    </div>
@endif

@push('js')
<script>
$(function () {
    var $class = $('#osm_class'), $section = $('#osm_section'), $subject = $('#osm_subject');

    function loadSections(preselect) {
        var classId = $class.val();
        $section.empty().append('<option value="">-- All sections --</option>');
        if (!classId) return;
        $.getJSON('{{ route("school.get-sections", ["class_id" => ":id"]) }}'.replace(':id', classId), function (data) {
            $.each(data, function (i, s) {
                $section.append('<option value="' + s.id + '"' + (String(s.id) === String(preselect) ? ' selected' : '') + '>' + s.name + '</option>');
            });
        });
    }
    function loadSubjects(preselect) {
        var classId = $class.val();
        if (!classId) return;
        $.getJSON('{{ route("school.get-subjects-by-class", ["school_class" => ":id"]) }}'.replace(':id', classId), function (data) {
            $subject.empty().append('<option value="">-- Select @term('subject') --</option>');
            $.each(data, function (i, s) {
                $subject.append('<option value="' + s.id + '"' + (String(s.id) === String(preselect) ? ' selected' : '') + '>' + s.name + '</option>');
            });
        });
    }

    $class.on('change', function () { loadSections(null); loadSubjects(null); });

    if ($class.val()) {
        loadSections($section.data('selected'));
        loadSubjects($subject.data('selected'));
    }
});
</script>
@endpush
