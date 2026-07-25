@extends('adminlte::page')

@section('title', 'Live Class Provider Settings')

@section('content_header')
<div class="tpl-page-head d-flex flex-wrap justify-content-between align-items-center">
    <div>
        <h3 class="mb-0"><i class="fas fa-video mr-2"></i> Live Class Providers</h3>
        <small class="text-muted">Pick who hosts your live classes and store their credentials</small>
    </div>
    <a href="{{ route('school.study-center.live-classes.index') }}" class="btn tpl-btn-ghost">
        <i class="fas fa-arrow-left mr-1"></i> Back to Live Classes
    </a>
</div>
@stop

@section('content')
    @include('school.partials._alerts')
    @include('school.study-center.live-classes._settings_body')
@stop
