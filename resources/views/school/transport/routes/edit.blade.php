@extends('adminlte::page')
@section('title', 'Edit Transport Route')

@section('content_header')
<div class="tpl-page-head d-flex flex-wrap justify-content-between align-items-center">
    <div>
        <h3 class="mb-0">Edit Route</h3>
        <small class="text-muted">{{ $route->name }}</small>
    </div>
    <a href="{{ route('school.transport.routes.show', $route) }}" class="btn tpl-btn-ghost">
        <i class="fas fa-map-signs mr-1"></i> Students &amp; Stops
    </a>
</div>
@stop

@section('content')
@include('school.partials._alerts')

<div class="row">
    <div class="col-lg-8 mb-3">
        <div class="tpl-card no-hover tpl-form">
            <div class="tpl-card-head">
                <h5 class="tpl-card-title"><i class="fas fa-route"></i> Route Details</h5>
                @if($route->vehicle)
                    <span class="tpl-chip is-indigo">{{ $route->vehicle->vehicle_number }}</span>
                @else
                    <span class="tpl-chip is-muted">No vehicle assigned</span>
                @endif
            </div>
            <form action="{{ route('school.transport.routes.update', $route) }}" method="POST">
                @method('PUT')
                @include('school.transport.routes._form', ['buttonText' => 'Update Route'])
            </form>
        </div>
    </div>
    <div class="col-lg-4 mb-3">
        <div class="tpl-card no-hover">
            <div class="tpl-card-body">
                <div class="tpl-aside-title"><div class="tpl-ico is-amber"><i class="fas fa-exclamation-triangle"></i></div> Changing the fare</div>
                <ul class="tpl-tips">
                    <li>A new fare applies to students assigned <strong>after</strong> the change. Fees already raised keep their original amount.</li>
                    <li>To correct an existing charge, adjust it from the student&rsquo;s fee record rather than here.</li>
                    <li>Reassigning the vehicle affects live tracking for this route straight away.</li>
                </ul>
            </div>
        </div>
    </div>
</div>
@stop
