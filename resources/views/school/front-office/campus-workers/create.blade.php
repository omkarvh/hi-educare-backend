@extends('adminlte::page')

@section('title', 'Register Campus Worker')

@section('content_header')
<div class="tpl-page-head">
    <h3 class="mb-0">Register Campus Worker</h3>
    <small class="text-muted">Contract and third-party people — housekeeping, canteen, security, a one-day repair</small>
</div>
@stop

@section('content')
@include('school.partials._alerts')

<div class="tpl-card no-hover tpl-form">
    <div class="tpl-card-head">
        <h5 class="tpl-card-title"><i class="fas fa-hard-hat"></i> Worker Details</h5>
    </div>
    <form action="{{ route('school.front-office.campus-workers.store') }}" method="POST" enctype="multipart/form-data">
        @csrf
        @include('school.front-office.campus-workers._form', ['categories' => $categories])
        <div class="tpl-card-foot">
            <a href="{{ route('school.front-office.campus-workers.index') }}" class="btn tpl-btn-ghost">Cancel</a>
            <button type="submit" class="btn tpl-btn-primary"><i class="fas fa-id-badge mr-1"></i> Register &amp; Issue Badge</button>
        </div>
    </form>
</div>
@stop
