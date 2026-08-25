@extends('adminlte::page')
@section('title', 'Staff Attendance Report')

@section('plugins.Select2', true)
@section('plugins.DateRangePicker', true)

@section('content_header')
 <x-reports.quick-menu />
    <h3>Staff Attendance Report</h3>
@stop

@section('content')
<div class="card card-primary card-outline">
    <div class="card-header"><h3 class="card-title">Filter Records</h3></div>
    <div class="card-body">
        <form id="filter-form" action="{{ route('school.reports.staff-attendance.index') }}" method="GET">
            <input type="hidden" name="filter" value="1">
            <div class="row">
                <div class="col-md-3 form-group">
                    <label for="report_type">Report Type</label>
                    <select name="report_type" id="report_type" class="form-control">
                        <option value="monthly_register" {{ $reportType == 'monthly_register' ? 'selected' : '' }}>Monthly Register</option>
                        <option value="monthly_detailed" {{ $reportType == 'monthly_detailed' ? 'selected' : '' }}>Monthly Detailed (punch times)</option>
                        <option value="daily_report" {{ $reportType == 'daily_report' ? 'selected' : '' }}>Daily Report</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <x-adminlte-select2 name="department_id" label="Department" id="department_id">
                        <option value="">All Departments</option>
                        @foreach($departments as $department)
                        <option value="{{ $department->id }}" {{ request()->input('department_id') == $department->id ? 'selected' : '' }}>{{ $department->name }}</option>
                        @endforeach
                    </x-adminlte-select2>
                </div>

                <div class="col-md-4">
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
                    <div id="daily_filter" class="form-group" style="display:none;">
                        @php $config = ["singleDatePicker" => true, "showDropdowns" => true, "autoApply" => true, "locale" => ["format" => "MM/DD/YYYY"]]; @endphp
                        <x-adminlte-date-range name="date" label="Select Date" :config="$config" value="{{ request('date', now()->format('m/d/Y')) }}"/>
                    </div>
                </div>
                
                <div class="col-md-2 d-flex align-items-end">
                    <div class="form-group w-100"><button type="submit" class="btn btn-primary btn-block">Generate Report</button></div>
                </div>
            </div>
        </form>
    </div>
</div>

@if(request()->has('filter') && isset($reportData))
    @if($reportType === 'monthly_register')
        @include('school.reports.partials.staff_attendance_register', ['reportData' => $reportData])
    @elseif($reportType === 'monthly_detailed')
        @include('school.reports.partials.staff_attendance_monthly_detailed', ['reportData' => $reportData])
    @elseif($reportType === 'daily_report')
        @include('school.reports.partials.staff_attendance_daily', ['reportData' => $reportData])
    @endif
@endif
@stop

@section('js')
<script>
$(document).ready(function() {
    const reportTypeSelector = $('#report_type');
    function toggleDateFilters() {
        const selectedType = reportTypeSelector.val();
        $('#monthly_filters, #daily_filter').hide();
        if (selectedType === 'monthly_register' || selectedType === 'monthly_detailed') $('#monthly_filters').show();
        else if (selectedType === 'daily_report') $('#daily_filter').show();
    }
    toggleDateFilters();
    reportTypeSelector.on('change', toggleDateFilters);
});
</script>
@stop