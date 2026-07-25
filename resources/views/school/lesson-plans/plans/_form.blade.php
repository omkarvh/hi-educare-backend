@php
    $val = fn($field, $default = null) => old($field, $plan->$field ?? $default);
    $methodsSel = collect(old('teaching_methods', $plan->teaching_methods ?? []))->map(fn($x) => (string) $x)->all();
    $aidsSel    = collect(old('teaching_aids', $plan->teaching_aids ?? []))->map(fn($x) => (string) $x)->all();
    $topicSel   = collect(old('syllabus_ids', $selectedTopics ?? []))->map(fn($x) => (string) $x)->all();
    $adhocVal   = old('adhoc_topics', $plan->exists ? $plan->topics->whereNull('syllabus_id')->pluck('topic_text')->implode("\n") : '');
@endphp

@if($errors->any())
    <div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
@endif

<div class="row">
    @unless($isTeacher)
        <div class="col-md-4 form-group">
            <label>Teacher <span class="text-danger">*</span></label>
            <select name="staff_id" class="form-control" required>
                <option value="">-- Select teacher --</option>
                @foreach($teachers as $t)
                    <option value="{{ $t->id }}" @selected((string)$val('staff_id')===(string)$t->id)>{{ $t->user->name ?? ('Staff #'.$t->id) }}</option>
                @endforeach
            </select>
        </div>
    @endunless
    <div class="{{ $isTeacher ? 'col-md-4' : 'col-md-4' }} form-group">
        <label>@term('class') <span class="text-danger">*</span></label>
        <select name="school_class_id" id="lp_class" class="form-control" required>
            <option value="">-- Select class --</option>
            @foreach($classes as $c)
                <option value="{{ $c->id }}" @selected((string)$val('school_class_id')===(string)$c->id)>{{ $c->name }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-4 form-group">
        <label>@term('section') <span class="text-danger">*</span></label>
        <select name="section_id" id="lp_section" class="form-control" data-selected="{{ $val('section_id') }}" required>
            <option value="">-- Select section --</option>
        </select>
    </div>
    <div class="col-md-4 form-group">
        <label>@term('subject') <span class="text-danger">*</span></label>
        <select name="subject_id" id="lp_subject" class="form-control" data-selected="{{ $val('subject_id') }}" required>
            <option value="">-- Select subject --</option>
        </select>
    </div>
</div>

<div class="row">
    <div class="col-md-4 form-group">
        <label>Period start <span class="text-danger">*</span></label>
        <input type="date" name="week_start_date" id="lp_week_start" class="form-control" value="{{ $val('week_start_date') ? \Illuminate\Support\Carbon::parse($val('week_start_date'))->format('Y-m-d') : '' }}" required>
        <small class="form-text text-muted">Can be a week, a month, or any custom range (up to 90 days).</small>
    </div>
    <div class="col-md-4 form-group">
        <label>Period end <span class="text-danger">*</span></label>
        <input type="date" name="week_end_date" id="lp_week_end" class="form-control" value="{{ $val('week_end_date') ? \Illuminate\Support\Carbon::parse($val('week_end_date'))->format('Y-m-d') : '' }}" required>
    </div>
    <div class="col-md-4 form-group">
        <label>Planned periods <small class="text-muted">(suggested from timetable)</small></label>
        <input type="number" name="planned_periods" id="lp_periods" class="form-control" min="0" max="200" value="{{ $val('planned_periods') }}" placeholder="e.g. 5">
    </div>
</div>

<div class="form-group">
    <label>Title <small class="text-muted">(optional — auto-generated if blank)</small></label>
    <input type="text" name="title" class="form-control" value="{{ $val('title') }}" placeholder="e.g. Photosynthesis — Grade 7 (week of 09 Jun)">
</div>

<div class="form-group">
    <label>Chapter / unit names <small class="text-muted">(one per line)</small></label>
    <textarea name="chapter_names" class="form-control" rows="2" placeholder="e.g. Missing Numbers&#10;Numbers 1-30&#10;After Numbers and Before Numbers">{{ $val('chapter_names') }}</textarea>
</div>

<div class="form-group">
    <label>Learning objectives <span class="text-danger">*</span> <small class="text-muted">(required to submit)</small></label>
    <textarea name="learning_objectives" class="form-control" rows="3" placeholder="What should students be able to do by the end of the period?">{{ $val('learning_objectives') }}</textarea>
</div>

<div class="row">
    <div class="col-md-6 form-group">
        <label>Teaching methods</label>
        <div class="d-flex flex-wrap" style="gap:6px 16px;">
            @foreach($methods as $k => $label)
                <div class="custom-control custom-checkbox">
                    <input type="checkbox" class="custom-control-input" id="m_{{ $k }}" name="teaching_methods[]" value="{{ $k }}" @checked(in_array($k, $methodsSel, true))>
                    <label class="custom-control-label" for="m_{{ $k }}">{{ $label }}</label>
                </div>
            @endforeach
        </div>
    </div>
    <div class="col-md-6 form-group">
        <label>Teaching aids</label>
        <div class="d-flex flex-wrap" style="gap:6px 16px;">
            @foreach($aids as $k => $label)
                <div class="custom-control custom-checkbox">
                    <input type="checkbox" class="custom-control-input" id="a_{{ $k }}" name="teaching_aids[]" value="{{ $k }}" @checked(in_array($k, $aidsSel, true))>
                    <label class="custom-control-label" for="a_{{ $k }}">{{ $label }}</label>
                </div>
            @endforeach
        </div>
    </div>
</div>

<div class="form-group">
    <label>Resources required <small class="text-muted">(materials, equipment, etc.)</small></label>
    <textarea name="resources_required" class="form-control" rows="2" placeholder="e.g. Black board, chalk, flashcards, chart, crayon">{{ $val('resources_required') }}</textarea>
</div>

<div class="form-group">
    <label>Syllabus topics <small class="text-muted">(pick chapters/topics from the syllabus — hold Ctrl/Cmd to select several)</small></label>
    <select name="syllabus_ids[]" id="lp_topics" class="form-control" multiple size="6" data-selected="{{ implode(',', $topicSel) }}">
    </select>
    <small class="form-text text-muted" id="lp_topics_hint">Select a class and subject to load syllabus topics.</small>
</div>

<div class="form-group">
    <label>Additional topics <small class="text-muted">(one per line — for anything not in the syllabus)</small></label>
    <textarea name="adhoc_topics" class="form-control" rows="2" placeholder="e.g. Revision of last week&#10;Surprise quiz">{{ $adhocVal }}</textarea>
</div>

<div class="form-group">
    <label>Homework / assignments planned</label>
    <textarea name="homework_planned" class="form-control" rows="2" placeholder="Homework / assignments you intend to set (e.g. Monthly evaluation, worksheets)">{{ $val('homework_planned') }}</textarea>
</div>

@push('js')
<script>
$(function () {
    var $class = $('#lp_class'), $section = $('#lp_section'), $subject = $('#lp_subject'),
        $topics = $('#lp_topics'), $hint = $('#lp_topics_hint'), $periods = $('#lp_periods'),
        $wStart = $('#lp_week_start'), $wEnd = $('#lp_week_end');

    var routes = {
        sections: '{{ route("school.get-sections", ["class_id" => ":id"]) }}',
        subjects: '{{ route("school.lesson-plans.options.subjects") }}',
        topics:   '{{ route("school.lesson-plans.options.topics") }}',
        periods:  '{{ route("school.lesson-plans.options.periods") }}'
    };

    /**
     * Load sections for the selected class.
     * @param {string|null} preselect  Section ID to auto-select after load.
     * @param {Function|null} done     Callback fired after AJAX completes.
     */
    function loadSections(preselect, done) {
        var classId = $class.val();
        $section.empty().append('<option value="">-- Select section --</option>');
        if (!classId) { if (done) done(); return; }
        $.getJSON(routes.sections.replace(':id', classId), function (data) {
            $.each(data, function (i, s) {
                $section.append($('<option>').val(s.id).text(s.name).prop('selected', String(s.id) === String(preselect)));
            });
            if (done) done();
        }).fail(function () { if (done) done(); });
    }

    /**
     * Load subjects for the selected class.
     * @param {string|null} preselect  Subject ID to auto-select after load.
     * @param {Function|null} done     Callback fired after AJAX completes.
     */
    function loadSubjects(preselect, done) {
        var classId = $class.val();
        $subject.empty().append('<option value="">-- Select subject --</option>');
        if (!classId) { if (done) done(); return; }
        $.getJSON(routes.subjects, { class_id: classId }, function (data) {
            $.each(data, function (i, s) {
                $subject.append($('<option>').val(s.id).text(s.name).prop('selected', String(s.id) === String(preselect)));
            });
            if (done) done();
        }).fail(function () { if (done) done(); });
    }

    /**
     * Load syllabus topics for the selected class+subject.
     * @param {string|null} preselect  Comma-separated syllabus IDs to pre-select.
     * @param {string|null} subjectId  Explicit subject ID (for initial load before DOM is ready).
     */
    function loadTopics(preselect, subjectId) {
        var classId = $class.val();
        var sid = subjectId || $subject.val();
        $topics.empty();
        if (!classId || !sid) { $hint.text('Select a class and subject to load syllabus topics.'); return; }
        $hint.text('Loading topics…');
        $.getJSON(routes.topics, { class_id: classId, subject_id: sid }, function (data) {
            if (!data.length) { $hint.text('No syllabus topics found for this class/subject — use "Additional topics" below.'); return; }
            var sel = (preselect || '').toString().split(',');
            $.each(data, function (i, t) {
                $topics.append($('<option>').val(t.id).text(t.title).prop('selected', sel.indexOf(String(t.id)) !== -1));
            });
            $hint.text(data.length + ' topic(s) available.');
        });
    }

    function suggestPeriods() {
        var sectionId = $section.val(), subjectId = $subject.val();
        if (!sectionId || !subjectId || $periods.val()) return; // don't overwrite a manual value
        $.getJSON(routes.periods, { section_id: sectionId, subject_id: subjectId }, function (r) {
            if (r && r.periods > 0 && !$periods.val()) $periods.val(r.periods);
        });
    }

    // Auto-fill period end = start + end of month when end is empty.
    $wStart.on('change', function () {
        if (this.value && !$wEnd.val()) {
            var d = new Date(this.value);
            // Default to end of the same month (smarter than +6 days for monthly plans).
            var lastDay = new Date(d.getFullYear(), d.getMonth() + 1, 0);
            $wEnd.val(lastDay.toISOString().slice(0, 10));
        }
    });

    // When user changes class, reset section/subject/topics and reload.
    $class.on('change', function () {
        loadSections(null);
        loadSubjects(null);
        $topics.empty();
        $hint.text('Select a subject to load topics.');
    });
    // When user changes subject, reload topics.
    $subject.on('change', function () { loadTopics(null); suggestPeriods(); });
    $section.on('change', suggestPeriods);

    // ---- Initial hydrate (edit page / validation redraw) ----
    // The key fix: chain AJAX calls so subjects finish loading BEFORE
    // topics try to read $subject.val(). Without chaining, loadTopics()
    // fires while loadSubjects() is still in-flight, finds no subject
    // selected, and shows "Select a class and subject" even on edit.
    if ($class.val()) {
        var savedSection  = $section.data('selected');
        var savedSubject  = $subject.data('selected');
        var savedTopics   = $topics.data('selected');

        // Load sections and subjects in parallel, then load topics
        // once subjects are done (topics depends on subject value).
        loadSections(savedSection);
        loadSubjects(savedSubject, function () {
            // Now $subject.val() is populated — safe to load topics.
            loadTopics(savedTopics, savedSubject);
            suggestPeriods();
        });
    }

    // Double-submit protection (Bug 7): disable buttons on submit.
    $('form').on('submit', function () {
        var $form = $(this);
        // Small delay so the form actually submits before disabling.
        setTimeout(function () {
            $form.find('button[type="submit"]').prop('disabled', true).addClass('disabled');
        }, 50);
    });
});
</script>
@endpush

