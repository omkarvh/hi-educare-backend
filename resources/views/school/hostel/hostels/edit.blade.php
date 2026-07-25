@extends('adminlte::page')

@section('title', 'Edit Hostel')

@section('content_header')
<div class="tpl-page-head d-flex flex-wrap justify-content-between align-items-center">
    <div>
        <h3 class="mb-0">Edit Hostel</h3>
        <small class="text-muted">{{ $hostel->name }}</small>
    </div>
    <a href="{{ route('school.hostel.rooms.index') }}" class="btn tpl-btn-ghost">
        <i class="fas fa-door-open mr-1"></i> Manage Rooms
    </a>
</div>
@stop

@section('content')
@include('school.partials._alerts')

<div class="row">
    <div class="col-lg-7 mb-3">
        <div class="tpl-card no-hover tpl-form">
            <div class="tpl-card-head">
                <h5 class="tpl-card-title"><i class="fas fa-building"></i> Hostel Details</h5>
                @php $typeTones = ['boys' => 'is-blue', 'girls' => 'is-violet', 'combined' => 'is-indigo']; @endphp
                <span class="tpl-chip {{ $typeTones[$hostel->type] ?? 'is-muted' }}">{{ ucfirst($hostel->type) }}</span>
            </div>
            <form action="{{ route('school.hostel.hostels.update', $hostel) }}" method="POST">
                @method('PUT')
                @include('school.hostel.hostels._form', ['buttonText' => 'Update Hostel'])
            </form>
        </div>
    </div>
    <div class="col-lg-5 mb-3">
        <div class="tpl-card no-hover">
            <div class="tpl-card-body">
                <div class="tpl-aside-title"><div class="tpl-ico is-amber"><i class="fas fa-exclamation-triangle"></i></div> Before you change the type</div>
                <ul class="tpl-tips">
                    <li>Changing boys &harr; girls does not move anyone &mdash; students already allocated here keep their rooms.</li>
                    <li>Review the existing allocations after switching, so nobody is left in the wrong block.</li>
                    <li>Rooms and their capacities are managed separately from the Manage Rooms tab.</li>
                </ul>
            </div>
        </div>
    </div>
</div>
@stop
