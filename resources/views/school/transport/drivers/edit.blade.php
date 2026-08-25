@extends('adminlte::page')

@section('title', 'Edit Driver')

@section('content_header')
    <div class="d-flex flex-wrap align-items-center justify-content-between tpl-page-head">
        <div>
            <h3 class="mb-0">Edit driver</h3>
            <small class="text-muted">{{ $driver->name }} · Driver ID {{ $driver->login_code }}</small>
        </div>
        <div class="tpl-head-actions">
            <a href="{{ route('school.transport.drivers.show', $driver) }}" class="btn tpl-btn-ghost">
                <i class="fas fa-qrcode mr-1"></i> Sign-in details
            </a>
            <a href="{{ route('school.transport.drivers.index') }}" class="btn tpl-btn-ghost">
                <i class="fas fa-arrow-left mr-1"></i> Back to drivers
            </a>
        </div>
    </div>
@stop

@section('content')
@include('school.partials._alerts')

<form action="{{ route('school.transport.drivers.update', $driver) }}" method="POST">
    @csrf
    @method('PUT')
    @include('school.transport.drivers._form', ['driver' => $driver])
</form>

<div class="tpl-card no-hover">
    <div class="tpl-card-head">
        <h5 class="tpl-card-title"><i class="fas fa-trash"></i> Remove driver</h5>
    </div>
    <div class="tpl-card-body">
        <p class="text-muted mb-3" style="font-size:13px;">
            Removing signs the driver out everywhere and hides them from the list. Past trip records are kept.
        </p>
        <form action="{{ route('school.transport.drivers.destroy', $driver) }}" method="POST"
              onsubmit="return confirm('Remove {{ $driver->name }}? They will be signed out of every device.');">
            @csrf
            @method('DELETE')
            <button type="submit" class="btn tpl-btn-ghost text-danger">
                <i class="fas fa-trash mr-1"></i> Remove driver
            </button>
        </form>
    </div>
</div>
@stop
