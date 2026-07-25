@extends('adminlte::page')

@section('title', 'Edit Vehicle')

@section('content_header')
<div class="tpl-page-head">
    <h3 class="mb-0">Edit Vehicle</h3>
    <small class="text-muted">{{ $vehicle->vehicle_number }}</small>
</div>
@stop

@section('content')
@include('school.partials._alerts')

<div class="tpl-card no-hover tpl-form">
    <div class="tpl-card-head">
        <h5 class="tpl-card-title"><i class="fas fa-bus"></i> Vehicle Details</h5>
        <span class="tpl-chip {{ $vehicle->tracking_enabled ? 'is-green' : 'is-muted' }}">
            {{ $vehicle->tracking_enabled ? 'Tracking enabled' : 'Tracking disabled' }}
        </span>
    </div>
    <form action="{{ route('school.transport.vehicles.update', $vehicle) }}" method="POST">
        @method('PUT')
        @include('school.transport.vehicles._form', ['buttonText' => 'Update Vehicle'])
    </form>
</div>
@stop
