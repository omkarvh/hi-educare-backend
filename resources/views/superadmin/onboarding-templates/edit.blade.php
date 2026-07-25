@extends('adminlte::page')

@section('title', 'Edit Onboarding Template')

@section('content_header')
<div class="d-flex flex-wrap align-items-center justify-content-between">
    <div>
        <h3 class="mb-0">Edit Template</h3>
        <small class="text-muted">{{ $template->name }}</small>
    </div>
    <a href="{{ route('superadmin.onboarding-templates.index') }}" class="btn tpl-btn-ghost">
        <i class="fas fa-arrow-left mr-1"></i> Back to Templates
    </a>
</div>
@stop

@section('content')
    @include('superadmin.onboarding-templates._form', [
        'action' => route('superadmin.onboarding-templates.update', $template),
        'method' => 'PUT',
    ])
@stop
