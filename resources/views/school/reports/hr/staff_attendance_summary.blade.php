@extends('adminlte::page')
@section('title', 'Staff Attendance Summary')

@section('content_header')
 <x-reports.quick-menu />
    <h3>Staff Attendance Summary</h3>
@stop

@section('content')
@php
    $months = [ 1 => 'January', 2 => 'February', 3 => 'March', 4 => 'April', 5 => 'May', 6 => 'June', 7 => 'July', 8 => 'August', 9 => 'September', 10 => 'October', 11 => 'November', 12 => 'December'];
@endphp
<div class="card card-primary card-outline">
    <div class="card-header"><h3 class="card-title">Filter Records</h3></div>
    <div class="card-body">
        <form action="{{ route('school.reports.hr.staff-attendance-summary') }}" method="GET">
            <input type="hidden" name="filter" value="1">
            <div class="row">
                <div class="col-md-3">
                    <x-adminlte-select name="month" label="Select Month">
                        @foreach($months as $num => $name)
                            <option value="{{ $num }}" {{ request('month', now()->month) == $num ? 'selected' : '' }}>{{ $name }}</option>
                        @endforeach
                    </x-adminlte-select>
                </div>
                <div class="col-md-3">
                     <x-adminlte-input name="year" label="Year" value="{{ request('year', now()->year) }}" />
                </div>
                <div class="col-md-3">
                    <x-adminlte-select name="department_id" label="Department (Optional)">
                        <option value="">All Departments</option>
                        @foreach($departments as $department)
                            <option value="{{ $department->id }}" {{ request('department_id') == $department->id ? 'selected' : '' }}>{{ $department->name }}</option>
                        @endforeach
                    </x-adminlte-select>
                </div>
                <div class="col-md-3">
                    <x-adminlte-select name="designation_id" label="Designation (Optional)">
                        <option value="">All Designations</option>
                        @foreach($designations as $designation)
                            <option value="{{ $designation->id }}" {{ request('designation_id') == $designation->id ? 'selected' : '' }}>{{ $designation->name }}</option>
                        @endforeach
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
        <h3 class="card-title">Attendance Summary for {{ $reportData['monthName'] }}, {{ request('year') }}</h3>
        <form action="{{ route('school.reports.hr.export.staff-attendance-summary') }}" method="POST">
            @csrf
            <input type="hidden" name="month" value="{{ request('month') }}">
            <input type="hidden" name="year" value="{{ request('year') }}">
            <input type="hidden" name="department_id" value="{{ request('department_id') }}">
            <input type="hidden" name="designation_id" value="{{ request('designation_id') }}">
            <button type="submit" class="btn btn-sm btn-default"><i class="fas fa-file-pdf"></i> Export to PDF</button>
        </form>
    </div>
    <div class="card-body">
        <table class="table table-bordered table-striped">
            <thead>
                <tr>
                    <th>Staff Name</th>
                    <th>Department</th>
                    <th class="text-center">Present</th>
                    <th class="text-center">Late</th>
                    <th class="text-center">Absent</th>
                    <th class="text-center">Half Day</th>
                </tr>
            </thead>
            <tbody>
                @forelse($reportData['summary'] as $item)
                <tr>
                    <td>{{ $item->staff->user->name }}</td>
                    <td>{{ $item->staff->department }}</td>
                    <td class="text-center">{{ $item->present }}</td>
                    <td class="text-center">{{ $item->late }}</td>
                    <td class="text-center">{{ $item->absent }}</td>
                    <td class="text-center">{{ $item->half_day }}</td>
                </tr>
                @empty
                <tr><td colspan="6" class="text-center">No staff members or attendance records found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endif
@stop