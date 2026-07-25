@extends('adminlte::page')
@section('title', 'Add Behavior Record')

@section('content_header')
<div class="tpl-page-head">
    <h3 class="mb-0">Add New Behavior Record</h3>
    <small class="text-muted">Log a positive or negative note for a student</small>
</div>
@stop

@section('content')
@include('school.partials._alerts')

<div class="row">
<div class="col-lg-8 mb-3">
<div class="tpl-card no-hover tpl-form">
    <div class="tpl-card-head">
        <h5 class="tpl-card-title"><i class="fas fa-clipboard-list"></i> New Behavior Record</h5>
    </div>
    <form action="{{ route('school.student-behavior.store') }}" method="POST">
        @csrf
        <div class="tpl-card-body">
            <div class="row">
                <div class="col-md-6 form-group">
                    <label>@term('class') <span class="text-danger">*</span></label>
                    <select id="class_id" class="form-control" required>
                        <option value="">-- Select @term('class') --</option>
                        @foreach($classes as $class)
                            <option value="{{ $class->id }}">{{ $class->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-6 form-group">
                    <label>@term('section') <span class="text-danger">*</span></label>
                    <select id="section_id" class="form-control" required>
                        <option value="">-- Select @term('class') First --</option>
                    </select>
                </div>
            </div>
            <div class="form-group">
                <label>Student <span class="text-danger">*</span></label>
                <select name="student_id" id="student_id" class="form-control" required>
                    <option value="">-- Select @term('section') First --</option>
                </select>
            </div>
            <hr>
            @include('school.student.behavior._form')
        </div>
        <div class="tpl-card-foot">
            <a href="{{ route('school.student-behavior.index') }}" class="btn tpl-btn-ghost">Cancel</a>
            <button type="submit" class="btn tpl-btn-primary"><i class="fas fa-save mr-1"></i> Add Record</button>
        </div>
    </form>
</div>
</div>
<div class="col-lg-4 mb-3">
    <div class="tpl-card no-hover">
        <div class="tpl-card-body">
            <div class="tpl-aside-title"><div class="tpl-ico is-violet"><i class="fas fa-lightbulb"></i></div> Writing a good note</div>
            <ul class="tpl-tips">
                <li>Pick the <strong>@term('class')</strong> and <strong>@term('section')</strong> first — the student list loads from your choice.</li>
                <li>Use <strong>Positive</strong> for achievements and good conduct, <strong>Negative</strong> for misconduct.</li>
                <li>Keep the <strong>Title</strong> short and specific, e.g. "Helped a classmate".</li>
                <li>Put the full story in <strong>Description</strong>, and any follow-up under <strong>Action Taken</strong>.</li>
                <li>Records show up on the student's profile and (for negatives) can be shared with parents.</li>
            </ul>
        </div>
    </div>
</div>
</div>
@stop

@push('js')
<script>
    $(document).ready(function() {
        // Dynamic dropdown for sections
        $('#class_id').change(function() {
            var classId = $(this).val();
            if (classId) {
                $.ajax({
                    url: '{{ route("school.get-sections", ["class_id" => ":class_id"]) }}'.replace(':class_id', classId),
                    type: "GET",
                    dataType: "json",
                    success: function(data) {
                        $('#section_id').empty().append('<option value="">-- Select @term('section') --</option>');
                        $.each(data, function(key, value) {
                            $('#section_id').append('<option value="' + value.id + '">' + value.name + '</option>');
                        });
                        $('#student_id').empty().append('<option value="">-- Select @term('section') First --</option>');
                    }
                });
            } else {
                $('#section_id').empty().append('<option value="">-- Select @term('class') First --</option>');
                $('#student_id').empty().append('<option value="">-- Select @term('section') First --</option>');
            }
        });

        // Dynamic dropdown for students
        $('#section_id').change(function() {
            var sectionId = $(this).val();
            if (sectionId) {
                 $.ajax({
                    url: '{{ route("school.get-students-by-section", ["section_id" => ":section_id"]) }}'.replace(':section_id', sectionId),
                    type: "GET",
                    dataType: "json",
                    success: function(data) {
                        $('#student_id').empty().append('<option value="">-- Select Student --</option>');
                        $.each(data, function(key, value) {
                            $('#student_id').append('<option value="' + value.id + '">' + value.roll_no + ' - ' + value.first_name + ' ' + value.last_name + '</option>');
                        });
                    }
                });
            } else {
                 $('#student_id').empty().append('<option value="">-- Select @term('section') First --</option>');
            }
        });
    });
</script>
@endpush
