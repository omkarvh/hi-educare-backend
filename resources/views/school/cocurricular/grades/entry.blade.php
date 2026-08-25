@extends('adminlte::page')

@section('title', 'Enter Cocurricular Grades')

@section('content_header')
<h3>Enter Cocurricular Grades</h3>
@stop

@section('content')
@if(session('success'))
<div class="alert alert-success alert-dismissible fade show">{{ session('success') }}<button type="button" class="close" data-dismiss="alert"><span>&times;</span></button></div>
@endif
@if(session('error'))
<div class="alert alert-danger alert-dismissible fade show">{{ session('error') }}<button type="button" class="close" data-dismiss="alert"><span>&times;</span></button></div>
@endif

<div class="card">
    <div class="card-header">
        <h3 class="card-title">Select @term('class') & @term('section')</h3>
    </div>
    <div class="card-body">
        <form method="GET" action="{{ route('school.cocurricular-grades.index') }}">
            <div class="row">
                <div class="col-md-3">
                    <div class="form-group">
                        <label>@term('class')</label>
                        <select name="class_id" id="class_id" class="form-control" required>
                            <option value="">Select @term('class')</option>
                            @foreach($classes as $class)
                            <option value="{{ $class->id }}" {{ $selectedClassId == $class->id ? 'selected' : '' }}>{{ $class->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="form-group">
                        <label>@term('section')</label>
                        <select name="section_id" id="section_id" class="form-control" required>
                            @if($sections->isNotEmpty())
                            @foreach($sections as $section)
                            <option value="{{ $section->id }}" {{ $selectedSectionId == $section->id ? 'selected' : '' }}>{{ $section->name }}</option>
                            @endforeach
                            @else
                            <option value="">-- Select @term('class') First --</option>
                            @endif
                        </select>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="form-group">
                        <label>Term (Exam)</label>
                        <select name="exam_id" class="form-control">
                            <option value="">-- Session Level (All Terms) --</option>
                            @if(isset($exams) && $exams->isNotEmpty())
                            @foreach($exams as $exam)
                            <option value="{{ $exam->id }}" {{ (isset($selectedExamId) && $selectedExamId == $exam->id) ? 'selected' : '' }}>{{ $exam->name }}</option>
                            @endforeach
                            @endif
                        </select>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="form-group">
                        @include('school.exams.partials.enrollment_scope_filter', ['scope' => $enrollmentScope ?? 'register'])
                    </div>
                </div>
                <div class="col-md-3 align-self-end">
                    <div class="form-group">
                        <button type="submit" class="btn btn-primary btn-block"><i class="fas fa-search mr-1"></i>Search Students</button>
                    </div>
                </div>
            </div>
        </form>
    </div>
</div>

@if($students->count() > 0 && $cocurricularAreas->count() > 0)
<form method="POST" action="{{ route('school.cocurricular-grades.store') }}">
    @csrf
    <input type="hidden" name="class_id" value="{{ $selectedClassId }}">
    <input type="hidden" name="section_id" value="{{ $selectedSectionId }}">
    <input type="hidden" name="exam_id" value="{{ $selectedExamId ?? '' }}">
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Enter Grades for @term('section')</h3>
            <div class="card-tools">
                <span class="badge badge-info">{{ $students->count() }} Students</span>
                <span class="badge badge-success">{{ $cocurricularAreas->count() }} Areas</span>
            </div>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-bordered table-striped table-hover" id="grades-table">
                    <thead class="bg-light">
                        <tr>
                            <th>#</th>
                            <th>Roll No</th>
                            <th>Adm. No</th>
                            <th>Student Name</th>
                            @foreach($cocurricularAreas as $area)
                            <th class="text-center">{{ $area->name }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($students as $student)
                        <tr>
                            <td>{{ $loop->iteration }}</td>
                            <td><span class="badge badge-secondary">{{ $student->roll_no ?? '--' }}</span></td>
                            <td><code>{{ $student->admission_no ?? '--' }}</code></td>
                            <td class="font-weight-bold">{{ $student->full_name }}@include('school.exams.partials.enrollment_badge', ['student' => $student])</td>
                            @foreach($cocurricularAreas as $area)
                            @php
                            $gradeKey = $student->id . '-' . $area->id;
                            $existingGrade = $existingGrades->get($gradeKey);
                            @endphp
                            <td style="min-width: 160px;">
                                <input type="text" name="grades[{{ $student->id }}][{{ $area->id }}][grade]"
                                    class="form-control form-control-sm mb-1"
                                    placeholder="Grade (A+, B..)"
                                    value="{{ optional($existingGrade)->grade }}">
                                <input type="text" name="grades[{{ $student->id }}][{{ $area->id }}][remarks]"
                                    class="form-control form-control-sm"
                                    placeholder="Remarks..."
                                    value="{{ optional($existingGrade)->remarks }}">
                            </td>
                            @endforeach
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        <div class="card-footer">
            <button type="submit" class="btn btn-success float-right"><i class="fas fa-save mr-1"></i>Save All Grades</button>
        </div>
    </div>
</form>
@elseif($selectedClassId && $selectedSectionId)
<div class="alert alert-warning"><i class="fas fa-exclamation-triangle mr-2"></i>No students found for this section, or no Cocurricular Areas have been assigned to this class. <a href="{{ route('school.cocurricular-areas.create') }}">Add areas here</a>.</div>
@elseif($selectedClassId && !$selectedSectionId)
<div class="alert alert-info"><i class="fas fa-info-circle mr-2"></i>Please select both a @term('class') and @term('section') to view students.</div>
@endif
@stop

@push('js')
<script>
    $(document).ready(function() {
        if ($('#grades-table').length) {
            var totalCols = $('#grades-table thead th').length;
            var nonSortable = [];
            for (var i = 4; i < totalCols; i++) {
                nonSortable.push(i);
            }

            $('#grades-table').DataTable({
                paging: false,
                info: true,
                searching: true,
                ordering: true,
                order: [
                    [1, 'asc']
                ],
                columnDefs: [{
                    orderable: false,
                    targets: nonSortable
                }],
                language: {
                    search: "Quick Filter:",
                    info: "Showing _TOTAL_ students",
                    infoEmpty: "No students found",
                }
            });
        }

        $('#class_id').change(function() {
            var classId = $(this).val();
            var sectionSelect = $('#section_id');
            sectionSelect.empty().append('<option value="">-- Loading... --</option>');
            if (classId) {
                var url = '{{ route("school.get-sections", ["class_id" => ":class_id"]) }}'.replace(':class_id', classId);
                $.getJSON(url, function(data) {
                    sectionSelect.empty().append('<option value="">-- Select @term('section') --</option>');
                    if (data.length > 0) {
                        $.each(data, function(key, value) {
                            sectionSelect.append('<option value="' + value.id + '">' + value.name + '</option>');
                        });
                    } else {
                        sectionSelect.empty().append('<option value="">-- No @terms('section') Found --</option>');
                    }
                });
            } else {
                sectionSelect.empty().append('<option value="">-- Select @term('class') First --</option>');
            }
        });
    });
</script>
@endpush