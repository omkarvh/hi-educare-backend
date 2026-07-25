@extends('adminlte::page')

@section('title', 'Manage Transport Routes')

{{-- Enable the Datatables plugin --}}
@section('plugins.Datatables', true)

@section('content')
@include('school.transport.partials.header', ['activeTab' => 'routes'])
@include('school.partials._alerts')

<div class="d-flex flex-wrap justify-content-end mb-3" style="gap:8px;">
    <a href="{{ route('school.transport.fee-settings.edit') }}" class="btn tpl-btn-ghost">
        <i class="fas fa-cog mr-1"></i> Fee Settings
    </a>
    <a href="{{ route('school.transport.routes.create') }}" class="btn tpl-btn-primary">
        <i class="fas fa-plus mr-1"></i> Add New Route
    </a>
</div>

@php $currency = school_currency_symbol(Auth::user()->school ?? null); @endphp

<table id="routes-table" class="table tpl-table" style="width:100%">
    <thead>
        <tr>
            <th class="tpl-td-num">#</th>
            <th>Route Name</th>
            <th>Assigned Vehicle</th>
            <th class="text-right">Fare</th>
            <th class="text-right">Actions</th>
        </tr>
    </thead>
    <tbody>
        @foreach($routes as $route)
        <tr>
            <td class="tpl-td-num">{{ $loop->iteration }}</td>
            <td class="rt-name">{{ $route->name }}</td>
            <td>
                @if($route->vehicle)
                    <span class="tpl-chip is-indigo">{{ $route->vehicle->vehicle_number }}</span>
                @else
                    <span class="tpl-chip is-muted">Not assigned</span>
                @endif
            </td>
            <td class="text-right text-nowrap rt-fare">{{ $currency }}{{ number_format($route->fare, 2) }}</td>
            <td class="text-right text-nowrap">
                <a href="{{ route('school.transport.routes.show', $route) }}" class="btn tpl-btn-ghost btn-sm mr-1">
                    <i class="fas fa-map-signs mr-1"></i> Students &amp; Stops
                </a>
                <a href="{{ route('school.transport.routes.edit', $route) }}" class="tpl-icon-btn" title="Edit route">
                    <i class="fas fa-pen"></i>
                </a>
                <form action="{{ route('school.transport.routes.destroy', $route) }}" method="POST" class="d-inline m-0"
                      onsubmit="return confirm('Are you sure you want to delete this route?');">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="tpl-icon-btn is-danger" title="Delete route">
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
    .rt-name { font-weight: 600; color: var(--tpl-text); }
    .rt-fare { font-weight: 600; color: var(--tpl-text); }
</style>
@stop

@section('js')
<script>
$(document).ready(function() {
    tplDataTable('#routes-table', {
        tplTitle: '<i class="fas fa-route"></i> All Transport Routes',
        tplView: { key: 'school-transport-routes' },
        columnDefs: [
            { targets: 0, orderable: false, searchable: false, className: 'tpl-td-num' },
            { targets: -1, orderable: false, searchable: false }
        ],
        order: [[1, 'asc']],
        language: { searchPlaceholder: 'Search routes…' }
    });
});
</script>
@stop
