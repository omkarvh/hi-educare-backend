<div class="row">
    <div class="col-md-6">
        <div class="form-group">
            <label for="title">Title</label>
            <input type="text" name="title" id="title" class="form-control" value="{{ old('title', $homework->title ?? '') }}" required>
        </div>
        <div class="form-group">
            <label for="school_class_id">@term('class')</label>
            <select name="school_class_id" id="school_class_id" class="form-control" required>
                <option value="">Select @term('class')</option>
                @foreach($classes as $class)
                    <option value="{{ $class->id }}" @selected(old('school_class_id', $homework->school_class_id ?? '') == $class->id)>{{ $class->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="form-group">
            <label for="section_id">@term('section')</label>
            <select name="section_id" id="section_id" class="form-control" required><option value="">Select class first</option></select>
        </div>
        <div class="form-group">
            <label for="subject_id">@term('subject')</label>
            <select name="subject_id" id="subject_id" class="form-control" required><option value="">Select class first</option></select>
        </div>
        <div class="form-group">
            <label for="due_date">Due Date</label>
            <input type="date" name="due_date" id="due_date" class="form-control" value="{{ old('due_date', isset($homework) && $homework->due_date ? $homework->due_date->format('Y-m-d') : '') }}" required>
        </div>
    </div>
    <div class="col-md-6">
        <div class="form-group">
            <label for="description">Description</label>
            <textarea name="description" id="description" class="form-control" rows="3">{{ old('description', $homework->description ?? '') }}</textarea>
        </div>

        {{-- NEW TEACHER DROPDOWN --}}
        <div class="form-group">
            <label for="staff_id">Assigned By (Teacher)</label>
            <select name="staff_id" id="staff_id" class="form-control" required>
                <option value="">Select Teacher</option>
                @foreach($teachers as $teacher)
                    @if($teacher->user)
                    <option value="{{ $teacher->id }}" @selected(old('staff_id', $homework->staff_id ?? '') == $teacher->id)>
                        {{ $teacher->user->name }}
                    </option>
                    @endif
                @endforeach
            </select>
        </div>

        <div class="form-group">
            <label for="study_material_id">Link a Resource from Library (Optional)</label>
            <select name="study_material_id" id="study_material_id" class="form-control"><option value="">Select subject first</option></select>
        </div>
        <div class="form-group">
            <label for="file">Attach a New File (Optional)</label>
            <input type="file" name="file" class="form-control-file">
            @if(isset($homework) && $homework->file_path)
                <small class="form-text text-muted">Current file: <a href="{{ \App\Support\Media::url($homework->file_path) }}" target="_blank">View File</a></small>
            @endif
        </div>
    </div>
</div>

@push('js')

<script>
$(document).ready(function() {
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

    function loadStudyMaterials(subjectId, selectedMaterialId = null) {
        const materialSelect = $('#study_material_id');
        if (!subjectId) {
            materialSelect.html('<option value="">Select subject first</option>');
            return;
        }

        // Uses the named route for the materials-by-subject AJAX endpoint
        $.get(`{{ route('school.study-center.materials.by-subject', ['subject' => ':subjectId']) }}`.replace(':subjectId', subjectId), function(data) {
             materialSelect.html('<option value="">None</option>');
             $.each(data, function(key, value) {
                materialSelect.append(`<option value="${value.id}">${value.title}</option>`);
            });
            if (selectedMaterialId) materialSelect.val(selectedMaterialId);
        });
    }

    $('#school_class_id').change(function() {
        loadDependentData($(this).val());
    });
    
    $('#subject_id').change(function() {
        loadStudyMaterials($(this).val());
    });

    // On page load for edit form
    const initialClassId = $('#school_class_id').val();
    if (initialClassId) {
        loadDependentData(initialClassId, '{{ $homework->section_id ?? '' }}', '{{ $homework->subject_id ?? '' }}');
        loadStudyMaterials('{{ $homework->subject_id ?? '' }}', '{{ $homework->study_material_id ?? '' }}');
    }
});
</script>
@endpush