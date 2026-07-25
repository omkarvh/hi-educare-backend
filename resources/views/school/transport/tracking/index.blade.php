@extends('adminlte::page')

@section('title', 'Live Vehicle Tracking')

@section('content')
@include('school.transport.partials.header', ['activeTab' => 'tracking'])

<div class="card card-primary card-outline shadow pt-2">
    <div class="card-header">
        <h3 class="card-title">Select a Vehicle to Track</h3>
        <div class="card-tools">
            <a href="{{ route('school.transport.tracking.timeline') }}" class="btn btn-sm btn-primary">
                <i class="fas fa-route mr-1"></i> Trip Timeline
            </a>
        </div>
    </div>
    <div class="card-body">
        <div class="list-group">
            @forelse($vehicles as $vehicle)
                <a href="{{ route('school.transport.tracking.show', $vehicle) }}" class="list-group-item list-group-item-action flex-column align-items-start p-3">
                    <div class="d-flex w-100 justify-content-between">
                        <h5 class="mb-1 font-weight-bold">
                           <i class="fas fa-bus-alt text-primary mr-2"></i> {{ $vehicle->vehicle_number }} - <span class="text-muted font-weight-normal">{{ $vehicle->model }}</span>
                        </h5>
                        <i class="fas fa-chevron-right align-self-center"></i>
                    </div>
                    <p class="mb-1 ml-4">Driver: {{ $vehicle->driver_name ?? 'N/A' }}</p>
                </a>
            @empty
                <div class="alert alert-info">
                    You have no vehicles with tracking enabled. You can enable tracking from the "Manage Vehicles" page.
                </div>
            @endforelse
        </div>
    </div>
</div>
@stop