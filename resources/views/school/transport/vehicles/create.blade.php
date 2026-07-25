@extends('adminlte::page')

@section('title', 'Add New Vehicle')

@section('content_header')
<div class="tpl-page-head">
    <h3 class="mb-0">Add New Vehicle</h3>
    <small class="text-muted">Register a vehicle, its driver, and how it reports its location</small>
</div>
@stop

@section('content')
@include('school.partials._alerts')

<div class="tpl-card no-hover tpl-form">
    <div class="tpl-card-head">
        <h5 class="tpl-card-title"><i class="fas fa-bus"></i> Vehicle Details</h5>
    </div>
    <form action="{{ route('school.transport.vehicles.store') }}" method="POST">
        @include('school.transport.vehicles._form', ['buttonText' => 'Add Vehicle'])
    </form>
</div>
@stop
