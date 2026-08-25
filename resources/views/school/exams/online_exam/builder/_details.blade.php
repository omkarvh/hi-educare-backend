<div class="tpl-card no-hover tpl-form">
    <div class="tpl-card-head">
        <h5 class="tpl-card-title"><i class="fas fa-info-circle"></i> Paper Details</h5>
    </div>
    <form action="{{ route('school.online-exam.builder.details', $exam) }}" method="POST">
        @csrf @method('PUT')
        <div class="tpl-card-body">
            <div class="row">
                <div class="col-md-8 form-group">
                    <label>Title <span class="text-danger">*</span></label>
                    <input type="text" name="title" class="form-control" value="{{ old('title', $exam->title) }}" required>
                </div>
                <div class="col-md-4 form-group">
                    <label>Kind <span class="text-danger">*</span></label>
                    <select name="type" class="form-control">
                        <option value="exam" @selected($exam->type === 'exam')>Exam — timed, graded</option>
                        <option value="quiz" @selected($exam->type === 'quiz')>Quiz — short, lighter</option>
                        <option value="practice" @selected($exam->type === 'practice')>Practice set — untimed, repeatable</option>
                    </select>
                    <small class="form-text text-muted">
                        Practice sets ignore the schedule window and allow unlimited attempts.
                    </small>
                </div>
            </div>

            {{-- Class → Section → Subject. Shown here (not just at creation) so a
                 paper's target can be seen and corrected. Section and Subject
                 cascade off Class; changing Class reloads both from the server. --}}
            <div class="row">
                <div class="col-md-4 form-group">
                    <label>@term('class') <span class="text-danger">*</span></label>
                    <select name="school_class_id" id="oe-details-class" class="form-control" required>
                        @foreach($classes as $class)
                            <option value="{{ $class->id }}" @selected((int) old('school_class_id', $exam->school_class_id) === $class->id)>{{ $class->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4 form-group">
                    <label>@term('section') <span class="text-danger">*</span></label>
                    <select name="section_id" id="oe-details-section" class="form-control" required>
                        @foreach($sections->where('school_class_id', $exam->school_class_id) as $section)
                            <option value="{{ $section->id }}" @selected((int) old('section_id', $exam->section_id) === $section->id)>{{ $section->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4 form-group">
                    <label>@term('subject') <span class="text-danger">*</span></label>
                    {{-- Scoped to this paper's class so the list is that class's
                         subjects, not all 70-odd across the school. The current
                         subject stays selectable even if its class link drifted. --}}
                    <select name="subject_id" id="oe-details-subject" class="form-control" required>
                        @foreach($subjects as $subject)
                            @php $classIds = $subjectClassMap[$subject->id] ?? []; @endphp
                            @if(in_array((int) $exam->school_class_id, $classIds, true) || $subject->id === $exam->subject_id)
                                <option value="{{ $subject->id }}" @selected($exam->subject_id === $subject->id)>{{ $subject->name }}{{ $subject->subject_code ? ' ('.$subject->subject_code.')' : '' }}</option>
                            @endif
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="row">
                <div class="col-md-3 form-group">
                    <label>Duration (minutes) <span class="text-danger">*</span></label>
                    <input type="number" min="1" name="duration_minutes" class="form-control"
                           value="{{ old('duration_minutes', $exam->duration_minutes) }}" required>
                </div>
                <div class="col-md-3 form-group">
                    <label>Pass percentage</label>
                    <input type="number" step="0.5" min="0" max="100" name="pass_percentage" class="form-control"
                           value="{{ old('pass_percentage', $exam->pass_percentage) }}" placeholder="e.g. 40">
                    <small class="form-text text-muted">
                        Preferred over a fixed pass mark — it survives the paper's total changing.
                    </small>
                </div>
                <div class="col-md-3 form-group">
                    <label>Pass marks (fallback)</label>
                    <input type="number" min="0" name="passing_marks" class="form-control"
                           value="{{ old('passing_marks', $exam->passing_marks) }}">
                    <small class="form-text text-muted">Used only when no pass percentage is set.</small>
                </div>
                <div class="col-md-3 form-group">
                    <label>Total marks</label>
                    <input type="text" class="form-control" value="{{ $totalMarks }}" disabled>
                    <small class="form-text text-muted">Calculated from the questions on this paper.</small>
                </div>
            </div>

            <div class="form-group mb-0">
                <label>Instructions shown before the paper starts</label>
                <textarea name="instructions_html" class="form-control" rows="4">{{ old('instructions_html', $exam->instructions_html) }}</textarea>
            </div>
        </div>
        <div class="tpl-card-foot">
            <button type="submit" class="btn tpl-btn-primary"><i class="fas fa-save mr-1"></i> Save Details</button>
        </div>
    </form>
</div>

@push('js')
<script>
$(function () {
    var $class = $('#oe-details-class');
    if (!$class.length) return;
    var $section = $('#oe-details-section');
    var $subject = $('#oe-details-subject');

    // Changing the class re-scopes Section and Subject from the same endpoints
    // the create screen uses, so this step can never hold a mismatched trio.
    $class.on('change', function () {
        var cid = $(this).val();
        $section.html('<option value="">-- Loading… --</option>').prop('disabled', true);
        $subject.html('<option value="">-- Loading… --</option>').prop('disabled', true);
        if (!cid) {
            $section.html('<option value="">-- Select @term('class') first --</option>');
            $subject.html('<option value="">-- Select @term('class') first --</option>');
            return;
        }

        $.get('/school/get-sections/' + cid, function (rows) {
            $section.prop('disabled', false).empty();
            (rows || []).forEach(function (s) {
                $section.append($('<option>', { value: s.id, text: s.name }));
            });
        });

        $.get('/school/get-subjects-by-class/' + cid, function (rows) {
            $subject.prop('disabled', false).empty();
            (rows || []).forEach(function (s) {
                var name = s.name + (s.subject_code ? ' (' + s.subject_code + ')' : '');
                $subject.append($('<option>', { value: s.id, text: name }));
            });
        });
    });
});
</script>
@endpush
