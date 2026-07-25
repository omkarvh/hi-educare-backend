@extends('adminlte::page')
@section('title', 'Create CBC Assessment')

@section('content_header')
    <h1><i class="fas fa-plus"></i> Create CBC Assessment</h1>
@stop

@section('content')
<div class="row justify-content-center">
    <div class="col-md-8">
        <div class="card card-primary card-outline">
            <div class="card-body">
                <form method="POST" action="{{ route('school.cbc.assessments.store') }}">
                    @csrf
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>@term('class') <span class="text-danger">*</span></label>
                                <select name="school_class_id" id="class-select" class="form-control select2" required>
                                    <option value="">-- Select --</option>
                                    @foreach($classes as $class)
                                        <option value="{{ $class->id }}">{{ $class->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>@term('section') <span class="text-danger">*</span></label>
                                <select name="section_id" id="section-select" class="form-control" required>
                                    <option value="">-- Select @term('class') First --</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>@term('subject') <span class="text-danger">*</span></label>
                                <select name="subject_id" class="form-control select2" required>
                                    <option value="">-- Select --</option>
                                    @foreach($subjects as $subject)
                                        <option value="{{ $subject->id }}">{{ $subject->name }} ({{ $subject->subject_code }} - {{ ucfirst($subject->type) }})</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Task Type <span class="text-danger">*</span></label>
                                <select name="task_type" class="form-control" required>
                                    <option value="Written">Written</option>
                                    <option value="Oral">Oral</option>
                                    <option value="Practical">Practical</option>
                                    <option value="Project">Project</option>
                                    <option value="Observation">Observation</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Assessment Name <span class="text-danger">*</span></label>
                                <input type="text" name="assessment_name" class="form-control" placeholder="e.g. Term 1 Task 1" required>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Date <span class="text-danger">*</span></label>
                                <input type="date" name="assessment_date" class="form-control" value="{{ date('Y-m-d') }}" required>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Max Rating <span class="text-danger">*</span></label>
                                <input type="number" name="max_rating" class="form-control" value="4" min="1" max="10" required>
                            </div>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-primary btn-block"><i class="fas fa-save"></i> Create Assessment</button>
                </form>
            </div>
        </div>
    </div>
</div>
@stop

@section('js')
<script>
document.getElementById('class-select').addEventListener('change', function() {
    let classId = this.value;
    let sectionSelect = document.getElementById('section-select');
    sectionSelect.innerHTML = '<option value="">Loading...</option>';
    if (!classId) { sectionSelect.innerHTML = '<option value="">-- Select @term('class') First --</option>'; return; }
    fetch(`{{ url('school/get-sections') }}/${classId}`)
        .then(r => r.json())
        .then(sections => {
            sectionSelect.innerHTML = '<option value="">-- Select --</option>';
            sections.forEach(s => { sectionSelect.innerHTML += `<option value="${s.id}">${s.name}</option>`; });
        });
});
</script>
@stop
