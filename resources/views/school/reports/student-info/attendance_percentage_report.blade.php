@extends('adminlte::page')
@section('title', 'Attendance Percentage Report')

@section('content_header')
 <x-reports.quick-menu />
    <h3>Student Attendance Percentage Report</h3>
@stop

@section('content')
<div class="card card-primary card-outline">
    <div class="card-header"><h3 class="card-title">Filter Records</h3></div>
    <div class="card-body">
        <form action="{{ route('school.reports.student-info.attendance-percentage-report') }}" method="GET">
            <input type="hidden" name="filter" value="1">
            <div class="row">
                <div class="col-md-4">
                    <x-adminlte-select name="class_id" label="{{ term('class') }}" id="class_id" required>
                        <option>Select @term('class')</option>
                        @foreach($classes as $class)
                            <option value="{{ $class->id }}" {{ request('class_id') == $class->id ? 'selected' : '' }}>{{ $class->name }}</option>
                        @endforeach
                    </x-adminlte-select>
                </div>
                <div class="col-md-4">
                    <x-adminlte-select name="section_id" label="{{ term('section') }}" id="section_id" required>
                        <option>Select @term('section')</option>
                    </x-adminlte-select>
                </div>
                <div class="col-md-2 d-flex align-items-end">
                    <button type="submit" class="btn btn-primary btn-block">Generate</button>
                </div>
            </div>
        </form>
    </div>
</div>

@if(isset($reportData))
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h3 class="card-title">Attendance Percentage Summary</h3>
        <form action="{{ route('school.reports.student-info.export.attendance-percentage-report') }}" method="POST">
            @csrf
            <input type="hidden" name="class_id" value="{{ request('class_id') }}">
            <input type="hidden" name="section_id" value="{{ request('section_id') }}">
            <button type="submit" class="btn btn-sm btn-default"><i class="fas fa-file-pdf"></i> Export to PDF</button>
        </form>
    </div>
    <div class="card-body">
        <div class="mb-3">
            <strong>Total Working Days for this @term('section'):</strong> {{ $reportData['total_working_days'] }}
        </div>
        <table class="table table-bordered table-striped">
            <thead>
                <tr>
                    <th>Roll No</th>
                    <th>Student Name</th>
                    <th class="text-center">Days Present</th>
                    <th class="text-center">Attendance (%)</th>
                </tr>
            </thead>
            <tbody>
                @forelse($reportData['results'] as $item)
                <tr>
                    <td>{{ $item->student->roll_no }}</td>
                    <td>{{ $item->student->fullName }}</td>
                    <td class="text-center">{{ $item->present_days }}</td>
                    <td class="text-center font-weight-bold">{{ $item->percentage }}%</td>
                </tr>
                @empty
                <tr><td colspan="4" class="text-center">No students or attendance records found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endif
@stop

@push('js')
<script>
    // This JS is identical to previous reports
    $(document).ready(function() {
        var classId = $('#class_id').val();
        if(classId) { loadSections(classId, "{{ request('section_id') }}"); }
        $('#class_id').on('change', function() { loadSections($(this).val()); });
        function loadSections(classId, selectedSectionId = null) {
            var sectionSelect = $('#section_id');
            sectionSelect.html('<option>Loading...</option>');
            $.get('/school/get-sections/' + classId, function(data) {
                sectionSelect.html('<option>Select @term('section')</option>');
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