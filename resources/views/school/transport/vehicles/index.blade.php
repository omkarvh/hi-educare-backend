@extends('adminlte::page')

@section('title', 'Manage Vehicles')

{{-- Enable the Datatables plugin --}}
@section('plugins.Datatables', true)

@section('content')
@include('school.transport.partials.header', ['activeTab' => 'vehicles'])
@include('school.partials._alerts')

<div class="d-flex justify-content-end mb-3">
    <a href="{{ route('school.transport.vehicles.create') }}" class="btn tpl-btn-primary">
        <i class="fas fa-plus mr-1"></i> Add New Vehicle
    </a>
</div>

<table id="vehicles-table" class="table tpl-table" style="width:100%">
    <thead>
        <tr>
            <th class="tpl-td-num">#</th>
            <th>Vehicle Number</th>
            <th>Model</th>
            <th class="text-center">Capacity</th>
            <th>Driver</th>
            <th>Tracking</th>
            <th class="text-right">Actions</th>
        </tr>
    </thead>
    <tbody>
        @foreach($vehicles as $vehicle)
        <tr>
            <td class="tpl-td-num">{{ $loop->iteration }}</td>
            <td class="veh-number">{{ $vehicle->vehicle_number }}</td>
            <td>{{ $vehicle->model ?: '—' }}</td>
            <td class="text-center">{{ $vehicle->capacity ?: '—' }}</td>
            <td>
                @if($vehicle->driver_name)
                    {{ $vehicle->driver_name }}
                    @if($vehicle->driver_phone)
                        <div class="veh-sub">{{ $vehicle->driver_phone }}</div>
                    @endif
                @else
                    <span class="text-muted">—</span>
                @endif
            </td>
            <td>
                @if($vehicle->tracking_enabled)
                    <span class="tpl-chip is-green"><i class="fas fa-satellite-dish mr-1"></i>Enabled</span>
                @else
                    <span class="tpl-chip is-muted">Disabled</span>
                @endif
            </td>
            <td class="text-right text-nowrap">
                <a href="{{ route('school.transport.vehicles.edit', $vehicle) }}" class="tpl-icon-btn" title="Edit vehicle">
                    <i class="fas fa-pen"></i>
                </a>
                <form action="{{ route('school.transport.vehicles.destroy', $vehicle) }}" method="POST" class="d-inline m-0"
                      onsubmit="return confirm('Are you sure you want to delete this vehicle?');">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="tpl-icon-btn is-danger" title="Delete vehicle">
                        <i class="fas fa-trash"></i>
                    </button>
                </form>
            </td>
        </tr>
        @endforeach
    </tbody>
</table>
@stop

@section('css')
<style>
    .veh-number { font-weight: 600; color: var(--tpl-text); letter-spacing: .02em; }
    .veh-sub { font-size: 11.5px; color: var(--tpl-text-3); }
</style>
@stop

@section('js')
<script>
$(document).ready(function() {
    tplDataTable('#vehicles-table', {
        tplTitle: '<i class="fas fa-bus"></i> All Vehicles',
        tplView: { key: 'school-transport-vehicles' },
        columnDefs: [
            { targets: 0, orderable: false, searchable: false, className: 'tpl-td-num' },
            { targets: -1, orderable: false, searchable: false }
        ],
        order: [[1, 'asc']],
        language: { searchPlaceholder: 'Search vehicles…' }
    });
});
</script>
@stop
