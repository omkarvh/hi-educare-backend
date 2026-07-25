@extends('adminlte::page')

@section('title', 'Add New Hostel')

@section('content_header')
<div class="tpl-page-head">
    <h3 class="mb-0">Add New Hostel</h3>
    <small class="text-muted">Create the hostel first, then add its rooms and allocate students</small>
</div>
@stop

@section('content')
@include('school.partials._alerts')

<div class="row">
    <div class="col-lg-7 mb-3">
        <div class="tpl-card no-hover tpl-form">
            <div class="tpl-card-head">
                <h5 class="tpl-card-title"><i class="fas fa-building"></i> Hostel Details</h5>
            </div>
            <form action="{{ route('school.hostel.hostels.store') }}" method="POST">
                @include('school.hostel.hostels._form', ['buttonText' => 'Create Hostel'])
            </form>
        </div>
    </div>
    <div class="col-lg-5 mb-3">
        <div class="tpl-card no-hover">
            <div class="tpl-card-body">
                <div class="tpl-aside-title"><div class="tpl-ico is-violet"><i class="fas fa-lightbulb"></i></div> Setting up accommodation</div>
                <ul class="tpl-tips">
                    <li><strong>Hostel type</strong> decides who can be allocated here &mdash; boys, girls, or a combined block.</li>
                    <li><strong>Rooms</strong> are added from the Manage Rooms tab once the hostel exists, each with its own capacity.</li>
                    <li><strong>Room types</strong> (AC, Non AC&hellip;) carry the fare, so set those up before adding rooms.</li>
                </ul>
            </div>
        </div>
    </div>
</div>
@stop
