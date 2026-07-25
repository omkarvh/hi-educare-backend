@extends('adminlte::page')
@section('title', 'Add New Transport Route')

@section('content_header')
<div class="tpl-page-head">
    <h3 class="mb-0">Add New Transport Route</h3>
    <small class="text-muted">Name the route and set its fare; stops and students are added afterwards</small>
</div>
@stop

@section('content')
@include('school.partials._alerts')

<div class="row">
    <div class="col-lg-8 mb-3">
        <div class="tpl-card no-hover tpl-form">
            <div class="tpl-card-head">
                <h5 class="tpl-card-title"><i class="fas fa-route"></i> Route Details</h5>
            </div>
            <form action="{{ route('school.transport.routes.store') }}" method="POST">
                @include('school.transport.routes._form', ['buttonText' => 'Create Route'])
            </form>
        </div>
    </div>
    <div class="col-lg-4 mb-3">
        <div class="tpl-card no-hover">
            <div class="tpl-card-body">
                <div class="tpl-aside-title"><div class="tpl-ico is-violet"><i class="fas fa-lightbulb"></i></div> Setting up a route</div>
                <ul class="tpl-tips">
                    <li><strong>Fare</strong> is the amount charged per student assigned to this route.</li>
                    <li><strong>Vehicle</strong> is optional here &mdash; you can create the route first and assign a bus later.</li>
                    <li><strong>Stops and students</strong> are managed from the route&rsquo;s own page once it exists.</li>
                </ul>
            </div>
        </div>
    </div>
</div>
@stop
