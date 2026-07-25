@extends('adminlte::page')
@section('title', 'Hostel Occupancy Report')

@section('content_header')
 <x-reports.quick-menu />
    <h3>Hostel: Occupancy Report</h3>
@stop

@section('content')
<div class="card card-primary card-outline">
    <div class="card-header"><h3 class="card-title">Filter Records</h3></div>
    <div class="card-body">
        <form action="{{ route('school.reports.hostel.hostel-occupancy-report') }}" method="GET">
            <div class="row">
                <div class="col-md-4">
                    <x-adminlte-select name="hostel_id" label="Select Hostel" required>
                        <option>Please select a hostel</option>
                        @foreach($hostels as $hostel)
                            <option value="{{ $hostel->id }}" {{ request('hostel_id') == $hostel->id ? 'selected' : '' }}>{{ $hostel->name }}</option>
                        @endforeach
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
        <h3 class="card-title">Occupancy List</h3>
        <form action="{{ route('school.reports.hostel.export.hostel-occupancy-report') }}" method="POST">
            @csrf
            <input type="hidden" name="hostel_id" value="{{ request('hostel_id') }}">
            <button type="submit" class="btn btn-sm btn-default"><i class="fas fa-file-pdf"></i> Export to PDF</button>
        </form>
    </div>
    <div class="card-body">
        <table class="table table-bordered">
            <thead>
                <tr>
                    <th>Room No.</th>
                    <th>Room Type</th>
                    <th>Student Name</th>
                    <th>@term('class')</th>
                    <th>Father's Phone</th>
                </tr>
            </thead>
            <tbody>
                @forelse($reportData['allocations'] as $item)
                <tr>
                    <td>{{ $item->hostelRoom->room_number }}</td>
                    <td>{{ $item->hostelRoom->roomType->name }}</td>
                    <td>{{ $item->student->fullName }}</td>
                    <td>{{ $item->student->currentSession->schoolClass->name ?? '' }}</td>
                    <td>{{ $item->student->father_phone }}</td>
                </tr>
                @empty
                <tr><td colspan="5" class="text-center">No students allocated in this hostel.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endif
@stop