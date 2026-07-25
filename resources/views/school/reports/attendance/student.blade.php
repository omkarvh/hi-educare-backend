@extends('adminlte::page')
@section('title', 'Student Attendance Report')

{{-- Enable necessary plugins --}}
@section('plugins.Select2', true)
@section('plugins.DateRangePicker', true)

@section('content_header')
 <x-reports.quick-menu />
    <h3>Student Attendance Report</h3>
@stop

@section('content')

<div class="card card-primary card-outline">
    <div class="card-header">
        <h3 class="card-title">Filter Records</h3>
    </div>
    <div class="card-body">
        <form id="filter-form" action="{{ route('school.reports.attendance.student') }}" method="GET">
            <input type="hidden" name="filter" value="1">
            
            <div class="row">
                {{-- Master Report Type Selector --}}
                <div class="col-md-3 form-group">
                    <label for="report_type">Report Type</label>
                    <select name="report_type" id="report_type" class="form-control">
                        <option value="monthly_register" {{ $reportType == 'monthly_register' ? 'selected' : '' }}>Monthly Register</option>
                        <option value="daily_report" {{ $reportType == 'daily_report' ? 'selected' : '' }}>Daily Report</option>
                        <option value="biometric_log" {{ $reportType == 'biometric_log' ? 'selected' : '' }}>Biometric Log</option>
                        <option value="punch_log" {{ $reportType == 'punch_log' ? 'selected' : '' }}>Punch In/Out Log</option>
                        <option value="single_student" {{ $reportType == 'single_student' ? 'selected' : '' }}>Single Student Report</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <x-adminlte-select2 name="class_id" label="{{ term('class') }}" id="class_id" required>
                        <option value="">Select a @term('class')</option>
                        @foreach($classes as $class)
                        <option value="{{ $class->id }}" {{ request()->input('class_id') == $class->id ? 'selected' : '' }}>{{ $class->name }}</option>
                        @endforeach
                    </x-adminlte-select2>
                </div>
                <div class="col-md-2">
                     <x-adminlte-select2 name="section_id" label="{{ term('section') }}" id="section_id" required>
                        <option value="">Select a @term('section')</option>
                    </x-adminlte-select2>
                </div>
                <div class="col-md-3" id="student_selector_wrapper" style="display:none;">
                    <x-adminlte-select2 name="student_id" label="Student" id="student_id">
                        <option value="">Select a Student</option>
                    </x-adminlte-select2>
                </div>

                {{-- Dynamic Date Filters Container --}}
                <div class="col-md-3">
                    {{-- Monthly Filters --}}
                    <div id="monthly_filters" class="form-row">
                        <div class="col-6 form-group">
                             @php $months = \Carbon\CarbonPeriod::create('2023-01-01', '1 month', '2023-12-01')->map(fn($d) => $d->format('F')); @endphp
                            <x-adminlte-select name="month" label="Month">
                                @foreach($months as $num => $name)
                                    <option value="{{ $num + 1 }}" {{ request()->input('month', date('n')) == ($num + 1) ? 'selected' : '' }}>{{ $name }}</option>
                                @endforeach
                            </x-adminlte-select>
                        </div>
                        <div class="col-6 form-group">
                            <x-adminlte-select name="year" label="Year">
                                @for($y = date('Y'); $y >= 2020; $y--)
                                    <option value="{{ $y }}" {{ request()->input('year', date('Y')) == $y ? 'selected' : '' }}>{{ $y }}</option>
                                @endfor
                            </x-adminlte-select>
                        </div>
                    </div>
                    {{-- Daily Filter --}}
                    <div id="daily_filter" class="form-group" style="display:none;">
                        @php $config = ["singleDatePicker" => true, "showDropdowns" => true, "autoApply" => true, "locale" => ["format" => "MM/DD/YYYY"]]; @endphp
                        <x-adminlte-date-range name="date" label="Select Date" :config="$config" value="{{ request('date', now()->format('m/d/Y')) }}"/>
                    </div>
                    {{-- Date Range Filter --}}
                    <div id="date_range_filter" class="form-group" style="display:none;">
                        @php $defaultDateRange = now()->subDays(6)->format('m/d/Y') . ' - ' . now()->format('m/d/Y'); @endphp
                        @php $config = ["showDropdowns" => true, "autoApply" => true, "locale" => ["format" => "MM/DD/YYYY"]]; @endphp
                        <x-adminlte-date-range name="date_range" label="Select Date Range" :config="$config" value="{{ request('date_range', $defaultDateRange) }}"/>
                    </div>
                </div>
                
                <div class="col-md-2 d-flex align-items-end">
                    <div class="form-group w-100">
                        <button type="submit" class="btn btn-primary btn-block">Generate Report</button>
                    </div>
                </div>
            </div>
        </form>
    </div>
</div>

@if(request()->has('filter') && isset($reportData))
    {{-- This section now intelligently includes the correct partial based on the report type --}}
    @if($reportType === 'monthly_register')
        @include('school.reports.partials.attendance_register', ['reportData' => $reportData])
    @elseif($reportType === 'daily_report')
        @include('school.reports.partials.attendance_daily', ['reportData' => $reportData])
    @elseif($reportType === 'biometric_log')
        @include('school.reports.partials.attendance_log', ['reportData' => $reportData])
    @elseif($reportType === 'punch_log')
        @include('school.reports.partials.attendance_punch_log', ['reportData' => $reportData])
    @elseif($reportType === 'single_student')
        @include('school.reports.partials.attendance_single_student', ['reportData' => $reportData])
    @endif
@endif
@stop

@section('js')
<script>
$(document).ready(function() {
    // --- AJAX for fetching sections ---
    function fetchSections(classId, selectedSectionId = null) {
        if (!classId) { $('#section_id').html('<option value="">Select @term('class') First</option>').trigger('change'); return; }
        $.ajax({
            url: `{{ url('/school/get-sections') }}/${classId}`, type: 'GET',
            success: function(data) {
                let sectionSelect = $('#section_id');
                sectionSelect.html('<option value="">Select a @term('section')</option>');
                $.each(data, (key, value) => sectionSelect.append(`<option value="${value.id}">${value.name}</option>`));
                if(selectedSectionId) sectionSelect.val(selectedSectionId).trigger('change');
            }
        });
    }
    let initialClassId = $('#class_id').val();
    if(initialClassId) fetchSections(initialClassId, '{{ request()->input("section_id") }}');
    
    $('#class_id').on('change', () => {
        fetchSections($('#class_id').val());
        if($('#report_type').val() === 'single_student') fetchStudents();
    });
    
    $('#section_id').on('change', () => {
        if($('#report_type').val() === 'single_student') fetchStudents();
    });

    // --- AJAX for fetching students ---
    function fetchStudents(selectedStudentId = null) {
        let classId = $('#class_id').val();
        let sectionId = $('#section_id').val();
        if (!classId || !sectionId) { $('#student_id').html('<option value="">Select @term('class') & @term('section')</option>').trigger('change'); return; }
        $.ajax({
            url: `{{ route('school.get-students') }}`, type: 'GET',
            data: { class_id: classId, section_id: sectionId },
            success: function(data) {
                let studentSelect = $('#student_id');
                studentSelect.html('<option value="">Select a Student</option>');
                $.each(data, (key, value) => {
                    studentSelect.append(`<option value="${value.id}">${value.first_name} ${value.last_name} (${value.roll_no})</option>`);
                });
                if(selectedStudentId) studentSelect.val(selectedStudentId).trigger('change');
            }
        });
    }

    if('{{ request()->input("student_id") }}') fetchStudents('{{ request()->input("student_id") }}');

    // --- JS to dynamically show/hide filters ---
    const reportTypeSelector = $('#report_type');
    
    function toggleDateFilters() {
        const selectedType = reportTypeSelector.val();
        
        $('#monthly_filters, #daily_filter, #date_range_filter, #student_selector_wrapper').hide();
        $('#student_id').attr('required', false);

        if (selectedType === 'monthly_register' || selectedType === 'single_student') {
            $('#monthly_filters').show();
            if (selectedType === 'single_student') {
                $('#student_selector_wrapper').show();
                $('#student_id').attr('required', true);
                fetchStudents($('#student_id').val());
            }
        } else if (selectedType === 'daily_report' || selectedType === 'punch_log') {
            $('#daily_filter').show();
        } else if (selectedType === 'biometric_log') {
            $('#date_range_filter').show();
        }
    }

    toggleDateFilters();
    reportTypeSelector.on('change', toggleDateFilters);
});
</script>
@stop