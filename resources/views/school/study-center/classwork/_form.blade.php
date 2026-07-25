<div class="row">
    <div class="col-md-4">
        <div class="form-group">
            <label for="type">Entry Type</label>
            <select name="type" id="type" class="form-control" required>
                <option value="classwork" @selected(old('type', $classwork->type ?? '') == 'classwork')>Classwork</option>
                <option value="logbook" @selected(old('type', $classwork->type ?? '') == 'logbook')>Logbook</option>
                <option value="notes" @selected(old('type', $classwork->type ?? '') == 'notes')>Notes</option>
            </select>
        </div>
        <div class="form-group">
            <label for="date">Date</label>
            <input type="date" name="date" id="date" class="form-control" value="{{ old('date', isset($classwork) && $classwork->date ? $classwork->date->format('Y-m-d') : date('Y-m-d')) }}" required>
        </div>
        <div class="form-group">
            <label for="school_class_id">@term('class')</label>
            <select name="school_class_id" id="school_class_id" class="form-control" required>
                <option value="">Select @term('class')</option>
                @foreach($classes as $class)
                    <option value="{{ $class->id }}" @selected(old('school_class_id', $classwork->school_class_id ?? '') == $class->id)>{{ $class->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="form-group">
            <label for="section_id">@term('section')</label>
            <select name="section_id" id="section_id" class="form-control" required><option value="">Select class first</option></select>
        </div>
        <div class="form-group" id="subject-group">
            <label for="subject_id">@term('subject')</label>
            <select name="subject_id" id="subject_id" class="form-control" required><option value="">Select class first</option></select>
        </div>
        <div class="form-group">
            <label for="staff_id">Teacher</label>
            @if(!empty($isTeacher))
                {{-- Teachers always log as themselves; the server forces this too. --}}
                @php $self = $teachers->first(); @endphp
                <input type="text" class="form-control" value="{{ optional(optional($self)->user)->name ?? 'You' }}" readonly>
                <small class="form-text text-muted">Entries are recorded under your name.</small>
            @else
                <select name="staff_id" id="staff_id" class="form-control" required>
                    <option value="">Select Teacher</option>
                    @foreach($teachers as $teacher)
                        @if($teacher->user)
                        <option value="{{ $teacher->id }}" @selected(old('staff_id', $classwork->staff_id ?? '') == $teacher->id)>
                            {{ $teacher->user->name }}
                        </option>
                        @endif
                    @endforeach
                </select>
            @endif
        </div>
        <div class="form-group">
            <label for="file">Attachment (Optional)</label>
            <div class="custom-file mb-2">
                <input type="file" name="file" id="file" class="custom-file-input">
                <label class="custom-file-label" for="file">Choose file...</label>
            </div>
            @error('file')
                <div class="text-danger small mb-1">{{ $message }}</div>
            @enderror
            <small class="form-text text-muted">You can select a file. (PDF, Word, Images)</small>
            @if(isset($classwork) && is_array($classwork->attachments) && count($classwork->attachments) > 0)
                <div class="mt-3 p-3 bg-light rounded" x-data>
                    <strong><i class="fas fa-paperclip mr-1"></i> Current Attachments:</strong>
                    @php
                        $docViewerPayload = collect($classwork->attachments)->map(function($path, $index) {
                            $url = \App\Support\Media::url($path);
                            $ext = pathinfo($path, PATHINFO_EXTENSION);
                            return [
                                'name' => 'Attachment ' . ($index + 1) . '.' . $ext,
                                'url' => $url,
                                'ext' => $ext
                            ];
                        })->toJson();
                    @endphp
                    <ul class="list-unstyled mt-2 mb-0">
                    @foreach($classwork->attachments as $index => $attachment)
                        <li class="mb-2">
                            <a href="javascript:void(0)" class="btn btn-sm btn-outline-info font-weight-bold" @click="$dispatch('open-document-viewer', { documents: {{ $docViewerPayload }}, index: {{ $index }} })">
                                <i class="fas fa-eye mr-1"></i> View File {{ $index + 1 }}
                            </a>
                        </li>
                    @endforeach
                    </ul>
                </div>
            @endif
        </div>
    </div>
    
    <div class="col-md-8">
        <div class="form-group">
            <label for="topic">Topic / Title</label>
            <input type="text" name="topic" id="topic" class="form-control" value="{{ old('topic', $classwork->topic ?? '') }}" required>
        </div>
        <div class="form-group">
            <label for="content">Content / Notes</label>
            <textarea name="content" id="content" class="form-control summernote">{{ old('content', $classwork->content ?? '') }}</textarea>
        </div>
    </div>
</div>

@push('js')
<script>
$(document).ready(function() {
    // Initialize Summernote
    $('.summernote').summernote({
        height: 300,
        toolbar: [
            ['style', ['style']],
            ['font', ['bold', 'underline', 'clear']],
            ['color', ['color']],
            ['para', ['ul', 'ol', 'paragraph']],
            ['table', ['table']],
            ['insert', ['link', 'picture', 'video']],
            ['view', ['fullscreen', 'codeview', 'help']]
        ]
    });

    // â”€â”€ Subject visibility toggle for Logbook type â”€â”€
    function toggleSubjectField() {
        const type = $('#type').val();
        const subjectGroup = $('#subject-group');
        const subjectSelect = $('#subject_id');
        if (type === 'logbook') {
            subjectGroup.slideUp(200);
            subjectSelect.removeAttr('required').val('');
        } else {
            subjectGroup.slideDown(200);
            subjectSelect.attr('required', 'required');
        }
    }

    $('#type').on('change', toggleSubjectField);
    // Run on page load (handles edit mode where type is already logbook)
    toggleSubjectField();

    let sectionsData = {};
    let subjectsData = {};

    function loadDependentData(classId, selectedSectionId = null, selectedSubjectId = null) {
        if (!classId) return;

        const sectionSelect = $('#section_id');
        const subjectSelect = $('#subject_id');

        // Fetch Sections
        $.get(`{{ url('/school/get-sections') }}/${classId}`, function(data) {
            sectionsData = data;
            sectionSelect.html('<option value="">Select @term('section')</option>');
            $.each(data, function(key, value) {
                sectionSelect.append(`<option value="${value.id}">${value.name}</option>`);
            });
            if (selectedSectionId) sectionSelect.val(selectedSectionId);
        });

        // Fetch Subjects
        $.get(`{{ url('/school/get-subjects-by-class') }}/${classId}`, function(data) {
            subjectsData = data;
            subjectSelect.html('<option value="">Select @term('subject')</option>');
            $.each(data, function(key, value) {
                subjectSelect.append(`<option value="${value.id}">${value.name}</option>`);
            });
            if (selectedSubjectId) subjectSelect.val(selectedSubjectId).trigger('change');
        });
    }

    $('#school_class_id').change(function() {
        loadDependentData($(this).val());
    });
    
    // On page load for edit form
    const initialClassId = $('#school_class_id').val();
    if (initialClassId) {
        loadDependentData(initialClassId, '{{ $classwork->section_id ?? '' }}', '{{ $classwork->subject_id ?? '' }}');
    }
    
    // Initialize custom file input
    if (typeof bsCustomFileInput !== 'undefined') {
        bsCustomFileInput.init();
    }
});
</script>
@endpush

<x-document-viewer />
