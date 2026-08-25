@extends('adminlte::page')
@section('title', 'Student List Report')

@section('content_header')
 <x-reports.quick-menu />
    <h3>Student List Report</h3>
@stop

@section('content')
<div class="card card-primary card-outline">
    <div class="card-header"><h3 class="card-title">Filter Records</h3></div>
    <div class="card-body">
        <form action="{{ route('school.reports.student-info.student-list-report') }}" method="GET">
            <input type="hidden" name="filter" value="1">
            <div class="row">
                <div class="col-md-3">
                    <x-adminlte-select name="class_id" label="{{ term('class') }}" id="class_id">
                        <option value="">All @terms('class')</option>
                        @foreach($classes as $class)
                            <option value="{{ $class->id }}" {{ request('class_id') == $class->id ? 'selected' : '' }}>{{ $class->name }}</option>
                        @endforeach
                    </x-adminlte-select>
                </div>
                <div class="col-md-3">
                    <x-adminlte-select name="section_id" label="{{ term('section') }}" id="section_id">
                        <option value="">All @terms('section')</option>
                    </x-adminlte-select>
                </div>
                <div class="col-md-3">
                     <x-adminlte-select name="student_category_id" label="Category">
                        <option value="">All Categories</option>
                        @foreach($categories as $category)
                            <option value="{{ $category->id }}" {{ request('student_category_id') == $category->id ? 'selected' : '' }}>{{ $category->name }}</option>
                        @endforeach
                    </x-adminlte-select>
                </div>
                <div class="col-md-3">
                     <x-adminlte-select name="gender" label="Gender">
                        <option value="">All Genders</option>
                        <option value="Male" {{ request('gender') == 'Male' ? 'selected' : '' }}>Male</option>
                        <option value="Female" {{ request('gender') == 'Female' ? 'selected' : '' }}>Female</option>
                        <option value="Other" {{ request('gender') == 'Other' ? 'selected' : '' }}>Other</option>
                    </x-adminlte-select>
                </div>
            </div>
            <div class="row">
                 <div class="col-md-2">
                    <button type="submit" class="btn btn-primary btn-block">Generate</button>
                </div>
            </div>
        </form>
    </div>
</div>

@if(isset($reportData))
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h3 class="card-title">Student List</h3>
        <form action="{{ route('school.reports.student-info.export.student-list-report') }}" method="POST">
            @csrf
            <input type="hidden" name="class_id" value="{{ request('class_id') }}">
            <input type="hidden" name="section_id" value="{{ request('section_id') }}">
            <input type="hidden" name="student_category_id" value="{{ request('student_category_id') }}">
            <input type="hidden" name="gender" value="{{ request('gender') }}">
            <button type="submit" class="btn btn-sm btn-default"><i class="fas fa-file-pdf"></i> Export to PDF</button>
        </form>
    </div>
    <div class="card-body table-responsive">
        <table class="table table-bordered table-striped">
            <thead>
                <tr>
                    <th>Adm No.</th>
                    <th>Student Name</th>
                    <th>@term('class') (@term('section'))</th>
                    <th>Outcome</th>
                    <th>Gender</th>
                    <th>Birth Date</th>
                    <th>Age</th>
                    <th>Category</th>
                    <th>Father's Name</th>
                    <th>Father's Phone</th>
                </tr>
            </thead>
            <tbody>
                @forelse($reportData['students'] as $student)
                <tr>
                    <td>{{ $student->admission_no }}</td>
                    <td>{{ $student->fullName }}</td>
                    <td>{{ $student->sessions->first()->schoolClass->name ?? '' }} ({{ $student->sessions->first()->section->name ?? '' }})</td>
                    <td>
                        <span class="badge badge-{{ \App\Models\StudentSession::outcomeBadge($student->enrollment_status) }}">
                            {{ \App\Models\StudentSession::outcomeLabel($student->enrollment_status) }}
                        </span>
                    </td>
                    <td>{{ $student->gender }}</td>
                    <td>{{ optional($student->date_of_birth)->format('d-M-Y') ?? '—' }}</td>
                    <td>{{ $student->date_of_birth ? \Carbon\Carbon::parse($student->date_of_birth)->age : '—' }}</td>
                    <td>{{ $student->studentCategory->name ?? 'N/A' }}</td>
                    <td>{{ $student->father_name }}</td>
                    <td>{{ $student->father_phone }}</td>
                </tr>
                @empty
                <tr><td colspan="10" class="text-center">No students found for the selected criteria.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endif
@stop

@push('js')
<script>
    // This JS is identical to the previous reports
    $(document).ready(function() {
        var classId = $('#class_id').val();
        if(classId) { loadSections(classId, "{{ request('section_id') }}"); }
        $('#class_id').on('change', function() { loadSections($(this).val()); });
        function loadSections(classId, selectedSectionId = null) {
            var sectionSelect = $('#section_id');
            sectionSelect.html('<option value="">All @terms('section')</option>');
            if (!classId) return;
            $.get('/school/get-sections/' + classId, function(data) {
                $.each(data, function(key, value) {
                    var option = new Option(value.name, value.id);
                    if (selectedSectionId && value.id == selectedSectionId) {
                        $(option).prop('selected', true);
                    }
                    sectionSelect.append(option);
                });
            });
        }
    });
</script>
@endpush