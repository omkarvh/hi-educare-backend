@extends('adminlte::page')
@section('title', 'Student Transport Report')

@section('content_header')
 <x-reports.quick-menu />
    <h3>Transport: Student Route List</h3>
@stop

@section('content')
<div class="card card-primary card-outline">
    <div class="card-header"><h3 class="card-title">Filter Records</h3></div>
    <div class="card-body">
        <form action="{{ route('school.reports.transport.student-transport-report') }}" method="GET">
            <div class="row">
                <div class="col-md-4">
                    <label class="small text-muted text-uppercase mb-1">Select Transport Route</label>
                    <select name="route_id" class="form-control">
                        <option value="">All Routes</option>
                        @foreach($routes as $route)
                            <option value="{{ $route->id }}" {{ request('route_id') == $route->id ? 'selected' : '' }}>{{ $route->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2 d-flex align-items-end">
                    <input type="hidden" name="filter" value="1">
                    <button type="submit" class="btn btn-primary btn-block"><i class="fas fa-filter mr-1"></i> Generate</button>
                </div>
            </div>
        </form>
    </div>
</div>

@if(isset($reportData))
<div class="card">
    <div class="card-header bg-light d-flex justify-content-between align-items-center">
        <h3 class="card-title text-primary font-weight-bold">
            <i class="fas fa-bus mr-1"></i> Student List for: {{ $reportData['routeName'] }}
        </h3>
        <div class="card-tools ml-auto">
            <a href="{{ route('school.reports.transport.export-excel.student-transport-report', request()->all()) }}" class="btn btn-sm btn-success mr-2" target="_blank">
                <i class="fas fa-file-excel mr-1"></i> Export Excel
            </a>
            <a href="{{ route('school.reports.transport.export.student-transport-report', request()->all()) }}" class="btn btn-sm btn-danger" target="_blank">
                <i class="fas fa-file-pdf mr-1"></i> Export PDF
            </a>
        </div>
    </div>
    <div class="card-body">
        <table class="table table-bordered">
            <thead>
                <tr>
                    <th>Adm No.</th>
                    <th>Student Name</th>
                    <th>@term('class') (@term('section'))</th>
                    <th>Father Name</th>
                    <th>Route</th>
                    <th>Stop Name</th>
                    <th>Contact No</th>
                </tr>
            </thead>
            <tbody>
                @forelse($reportData['assignments'] as $item)
                <tr>
                    <td>{{ $item->student->admission_no }}</td>
                    <td>
                        <strong>{{ $item->student->first_name }} {{ $item->student->last_name }}</strong>
                    </td>
                    <td>{{ $item->student->sessions->first()?->schoolClass?->name ?? '' }} ({{ $item->student->sessions->first()?->section?->name ?? '' }})</td>
                    <td>{{ $item->student->father_name ?? 'N/A' }}</td>
                    <td><span class="badge badge-info">{{ $item->route->name }}</span></td>
                    <td>{{ $item->routeStop->name }}</td>
                    <td class="text-muted"><i class="fas fa-phone mr-1"></i> {{ $item->student->father_phone ?? $item->student->guardian_phone ?? $item->student->student_phone ?? 'N/A' }}</td>
                </tr>
                @empty
                <tr><td colspan="7" class="text-center py-4 text-muted">No students found matching your criteria.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endif
@stop