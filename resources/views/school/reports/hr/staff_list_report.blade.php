@extends('adminlte::page')
@section('title', 'Staff List Report')

@section('content_header')
 <x-reports.quick-menu />
    <h3>Staff List Report</h3>
@stop

@section('content')
<div class="card card-primary card-outline">
    <div class="card-header"><h3 class="card-title">Filter Records</h3></div>
    <div class="card-body">
        <form action="{{ route('school.reports.hr.staff-list-report') }}" method="GET">
            <input type="hidden" name="filter" value="1">
            <div class="row">
                <div class="col-md-4">
                    <x-adminlte-select name="department_id" label="Department">
                        <option value="">All Departments</option>
                        @foreach($departments as $department)
                            <option value="{{ $department->id }}" {{ request('department_id') == $department->id ? 'selected' : '' }}>{{ $department->name }}</option>
                        @endforeach
                    </x-adminlte-select>
                </div>
                <div class="col-md-4">
                    <x-adminlte-select name="designation_id" label="Designation">
                        <option value="">All Designations</option>
                        @foreach($designations as $designation)
                            <option value="{{ $designation->id }}" {{ request('designation_id') == $designation->id ? 'selected' : '' }}>{{ $designation->name }}</option>
                        @endforeach
                    </x-adminlte-select>
                </div>
                <div class="col-md-2 d-flex align-items-end">
                    <div class="form-group w-100">
                        <button type="submit" class="btn btn-primary btn-block">Generate</button>
                    </div>
                </div>
            </div>
        </form>
    </div>
</div>

@if(isset($reportData))
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h3 class="card-title">Staff List</h3>
        <form action="{{ route('school.reports.hr.export.staff-list-report') }}" method="POST">
            @csrf
            <input type="hidden" name="department_id" value="{{ request('department_id') }}">
            <input type="hidden" name="designation_id" value="{{ request('designation_id') }}">
            <button type="submit" class="btn btn-sm btn-default"><i class="fas fa-file-pdf"></i> Export to PDF</button>
        </form>
    </div>
    <div class="card-body">
        <table class="table table-bordered table-striped">
            <thead>
                <tr>
                    <th>Staff ID</th>
                    <th>Name</th>
                    <th>Designation</th>
                    <th>Department</th>
                    <th>Phone</th>
                    <th>Joining Date</th>
                </tr>
            </thead>
            <tbody>
                @forelse($reportData['staff'] as $member)
                <tr>
                    <td>{{ $member->staff_id_card }}</td>
                    <td>{{ $member->user->name }}</td>
                    <td>{{ $member->designation }}</td>
                    <td>{{ $member->department }}</td>
                    <td>{{ $member->phone }}</td>
                    <td>{{ $member->date_of_joining ? $member->date_of_joining->format('d/m/Y') : 'N/A' }}</td>
                </tr>
                @empty
                <tr><td colspan="6" class="text-center">No staff members found for the selected criteria.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endif
@stop