@extends('adminlte::page')
@section('title', 'Edit Role')
@section('content_header')
    <div class="d-flex justify-content-between align-items-center">
        <h3>Edit Role: {{ $role->name }}
            @if($isProtected)
                <span class="tpl-chip is-amber"><i class="fas fa-lock mr-1"></i>System Role</span>
            @endif
        </h3>
        <a href="{{ route('school.roles.index') }}" class="btn tpl-btn-ghost"><i class="fas fa-arrow-left mr-1"></i> Back</a>
    </div>
@stop
@section('content')

@if($isProtected)
    <div class="tpl-banner mb-3">
        <i class="fas fa-info-circle mr-1"></i>
        <strong>System Role:</strong> This role is required by the system. You can update its permissions, but the role name cannot be changed or deleted.
    </div>
@endif

{{-- Validation Errors --}}
@if($errors->any())
    <div class="alert alert-danger">
        <ul class="mb-0">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<form method="POST" action="{{ route('school.roles.update', $role->id) }}">
    <div class="tpl-card">
        <div class="tpl-card-body tpl-form">
            @method('PUT')
            @include('school.roles._form', ['isProtected' => $isProtected])
        </div>
    </div>
</form>
@stop