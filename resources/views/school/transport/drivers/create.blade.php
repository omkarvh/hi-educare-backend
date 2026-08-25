@extends('adminlte::page')

@section('title', 'Add Driver')

@section('content_header')
    <div class="d-flex flex-wrap align-items-center justify-content-between tpl-page-head">
        <div>
            <h3 class="mb-0">Add driver</h3>
            <small class="text-muted">Issues a Driver ID and a setup QR</small>
        </div>
        <div class="tpl-head-actions">
            <a href="{{ route('school.transport.drivers.index') }}" class="btn tpl-btn-ghost">
                <i class="fas fa-arrow-left mr-1"></i> Back to drivers
            </a>
        </div>
    </div>
@stop

@section('content')
@include('school.partials._alerts')

<div class="tpl-banner">
    <i class="fas fa-info-circle mr-1"></i>
    A unique <strong>Driver ID</strong> is generated automatically when you save. The driver signs in with that ID and
    a PIN they choose themselves by scanning a setup QR — they are never given the school's email address.
</div>

<form action="{{ route('school.transport.drivers.store') }}" method="POST">
    @csrf
    @include('school.transport.drivers._form')
</form>
@stop
