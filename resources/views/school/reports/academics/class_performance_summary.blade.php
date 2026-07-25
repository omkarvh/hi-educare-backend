@extends('adminlte::page')
@section('title', term('class') . ' Performance Summary')

@section('content_header')
<x-reports.quick-menu />
<h3>@term('class') Performance Summary</h3>
@stop

@section('content')
<div class="card card-primary card-outline">
    <div class="card-header">
        <h3 class="card-title">Filter Records</h3>
    </div>
    <div class="card-body">
        {{-- The filter form is identical to the exam_marks_report.blade.php --}}
        <form action="{{ route('school.reports.academics.class-performance-summary') }}" method="GET">
            <input type="hidden" name="filter" value="1">
            <div class="row">
                <div class="col-md-4">
                    <x-adminlte-select name="exam_id" label="Exam" required>
                        @foreach($exams as $exam)
                        <option value="{{ $exam->id }}" {{ request('exam_id') == $exam->id ? 'selected' : '' }}>{{ $exam->name }} ({{$exam->academicSession->name}})</option>
                        @endforeach
                    </x-adminlte-select>
                </div>
                <div class="col-md-3">
                    <x-adminlte-select name="class_id" label="{{ term('class') }}" id="class_id" required>
                        <option>Select @term('class')</option>
                        @foreach($classes as $class)
                        <option value="{{ $class->id }}" {{ request('class_id') == $class->id ? 'selected' : '' }}>{{ $class->name }}</option>
                        @endforeach
                    </x-adminlte-select>
                </div>
                <div class="col-md-3">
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
        <h3 class="card-title">Performance Summary</h3>
        <div class="d-flex" style="gap: 10px;">
            <form action="{{ route('school.reports.academics.export-excel.class-performance-summary') }}" method="POST">
                @csrf
                <input type="hidden" name="exam_id" value="{{ request('exam_id') }}">
                <input type="hidden" name="class_id" value="{{ request('class_id') }}">
                <input type="hidden" name="section_id" value="{{ request('section_id') }}">
                <button type="submit" class="btn btn-sm btn-success"><i class="fas fa-file-excel"></i> Export Excel</button>
            </form>
            <form action="{{ route('school.reports.academics.export.class-performance-summary') }}" method="POST">
                @csrf
                <input type="hidden" name="exam_id" value="{{ request('exam_id') }}">
                <input type="hidden" name="class_id" value="{{ request('class_id') }}">
                <input type="hidden" name="section_id" value="{{ request('section_id') }}">
                <button type="submit" class="btn btn-sm btn-default"><i class="fas fa-file-pdf"></i> Export to PDF</button>
            </form>
        </div>
    </div>
    <div class="card-body">
        <table class="table table-bordered table-striped">
            <thead>
                <tr>
                    <th>@term('subject')</th>
                    <th class="text-center">Students Appeared</th>
                    <th class="text-center">Students Passed</th>
                    <th class="text-center">Students Failed</th>
                    <th class="text-center">Pass Percentage</th>
                    <th class="text-center">Average Score (%)</th>
                </tr>
            </thead>
            <tbody>
                @forelse($reportData as $summary)
                <tr>
                    <td>{{ $summary->subject_name }}</td>
                    <td class="text-center">{{ $summary->students_appeared }}</td>
                    <td class="text-center text-success">{{ $summary->students_passed }}</td>
                    <td class="text-center text-danger">{{ $summary->students_failed }}</td>
                    <td class="text-center font-weight-bold">{{ $summary->pass_percentage }}%</td>
                    <td class="text-center font-weight-bold">{{ $summary->average_score }}%</td>
                </tr>
                @empty
                <tr>
                    <td colspan="6" class="text-center">No data found to generate a summary.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endif
@stop

@push('js')
<script>
    // This JS is identical to the exam_marks_report.blade.php
    $(document).ready(function() {
        var classId = $('#class_id').val();
        if (classId) {
            loadSections(classId, "{{ request('section_id') }}");
        }
        $('#class_id').on('change', function() {
            loadSections($(this).val());
        });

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