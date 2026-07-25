@php
    $currentClassId = old('school_class_id', $assessment->school_class_id);
    $currentSectionId = old('section_id', $assessment->section_id);
    $currentSubjectId = old('subject_id', $assessment->subject_id);
    // $subjects / $sections come from the controller already scoped to the
    // selected class (and to the teacher's assignments). Empty until a class is
    // chosen — the JS below repopulates them on change.
    $currentSections = $sections ?? collect();
@endphp

<div class="form-row">
    <div class="col-md-6 form-group">
        <label>Title <span class="text-danger">*</span></label>
        <input type="text" name="title" class="form-control" required
               value="{{ old('title', $assessment->title) }}" placeholder="e.g. Unit 3 Quiz">
    </div>
    <div class="col-md-3 form-group">
        <label>Type <span class="text-danger">*</span></label>
        <select name="type" class="form-control" required>
            @foreach($types as $value => $label)
                <option value="{{ $value }}" @selected(old('type', $assessment->type?->value) === $value)>{{ $label }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-3 form-group">
        <label>Conducted via</label>
        <select name="conducted_via" class="form-control">
            <option value="">— Not recorded —</option>
            @foreach($conductedVia as $value => $label)
                <option value="{{ $value }}" @selected(old('conducted_via', $assessment->conducted_via?->value) === $value)>{{ $label }}</option>
            @endforeach
        </select>
    </div>
</div>

<div class="form-row">
    <div class="col-md-4 form-group">
        <label>@term('class') <span class="text-danger">*</span></label>
        <select name="school_class_id" id="assessment-class" class="form-control" required>
            <option value="">Select class</option>
            @foreach($classes as $class)
                <option value="{{ $class->id }}" @selected((string) $currentClassId === (string) $class->id)>{{ $class->name }}</option>
            @endforeach
        </select>
        <small class="form-text text-muted">Pick the class first — its subjects and sections load below.</small>
    </div>
    <div class="col-md-4 form-group">
        <label>@term('subject') <span class="text-danger">*</span></label>
        <select name="subject_id" id="assessment-subject" class="form-control" required
                data-selected="{{ $currentSubjectId }}">
            <option value="">{{ $currentClassId ? 'Select subject' : 'Select a class first' }}</option>
            @foreach($subjects as $subject)
                <option value="{{ $subject->id }}" @selected((string) $currentSubjectId === (string) $subject->id)>{{ $subject->name }}</option>
            @endforeach
        </select>
        <small class="form-text text-muted">Only subjects taught in the selected class are listed.</small>
    </div>
    <div class="col-md-4 form-group">
        <label>@term('section') <small class="text-muted">(blank = whole class)</small></label>
        <select name="section_id" id="assessment-section" class="form-control"
                data-selected="{{ $currentSectionId }}">
            <option value="">Whole class</option>
            @foreach($currentSections as $section)
                <option value="{{ $section->id }}" @selected((string) $currentSectionId === (string) $section->id)>{{ $section->name }}</option>
            @endforeach
        </select>
    </div>
</div>

<div class="form-row">
    <div class="col-md-3 form-group">
        <label>Total marks <span class="text-danger">*</span></label>
        <input type="number" step="0.01" min="1" name="total_marks" class="form-control" required
               value="{{ old('total_marks', $assessment->total_marks) }}">
    </div>
    <div class="col-md-3 form-group">
        <label>Passing marks</label>
        <input type="number" step="0.01" min="0" name="passing_marks" class="form-control"
               value="{{ old('passing_marks', $assessment->passing_marks) }}">
    </div>
    <div class="col-md-3 form-group">
        <label>Recurrence <span class="text-danger">*</span></label>
        <select name="frequency" class="form-control" required>
            @foreach($frequencies as $value => $label)
                <option value="{{ $value }}" @selected(old('frequency', $assessment->frequency?->value) === $value)>{{ $label }}</option>
            @endforeach
        </select>
    </div>
    @unless($assessment->exists)
        <div class="col-md-3 form-group">
            <label>First sitting date <span class="text-danger">*</span></label>
            <input type="date" name="scheduled_date" class="form-control" required
                   value="{{ old('scheduled_date', now()->toDateString()) }}">
        </div>
    @endunless
</div>

<div class="form-group">
    <label>Instructions</label>
    <textarea name="instructions" rows="2" class="form-control" placeholder="Optional notes for this test">{{ old('instructions', $assessment->instructions) }}</textarea>
</div>

@push('js')
<script>
    $(function () {
        const $class   = $('#assessment-class');
        const $subject = $('#assessment-subject');
        const $section = $('#assessment-section');
        const optionsUrl = '{{ route("school.assessment.assessments.options") }}';

        function repopulate(classId) {
            $subject.html('<option value="">' + (classId ? 'Loading…' : 'Select a class first') + '</option>');
            $section.html('<option value="">Whole class</option>');
            if (!classId) return;

            const keepSubject = $subject.data('selected');
            const keepSection = $section.data('selected');

            $.getJSON(optionsUrl, { class_id: classId }, function (data) {
                $subject.html('<option value="">Select subject</option>');
                $.each(data.subjects, function (i, s) {
                    const sel = (String(s.id) === String(keepSubject)) ? ' selected' : '';
                    $subject.append('<option value="' + s.id + '"' + sel + '>' + s.name + '</option>');
                });
                $.each(data.sections, function (i, s) {
                    const sel = (String(s.id) === String(keepSection)) ? ' selected' : '';
                    $section.append('<option value="' + s.id + '"' + sel + '>' + s.name + '</option>');
                });
                if (!data.subjects.length) {
                    $subject.html('<option value="">No subjects mapped to this class</option>');
                }
            });
        }

        $class.on('change', function () {
            // A fresh class choice clears any remembered subject/section.
            $subject.data('selected', '');
            $section.data('selected', '');
            repopulate($(this).val());
        });
    });
</script>
@endpush
