@extends('adminlte::page')
@section('title', 'Add Student House')

@section('content_header')
<div class="tpl-page-head">
    <h3 class="mb-0">Add Student House</h3>
    <small class="text-muted">Create a new house for sports &amp; activities</small>
</div>
@stop

@section('content')
@include('school.partials._alerts')

<div class="row">
<div class="col-lg-7 mb-3">
<div class="tpl-card no-hover tpl-form">
    <div class="tpl-card-head">
        <h5 class="tpl-card-title"><i class="fas fa-home"></i> New House</h5>
    </div>
    <form action="{{ route('school.student-houses.store') }}" method="POST">
        @csrf
        <div class="tpl-card-body">
            <div class="form-group mb-0">
                <label for="name">House Name <span class="text-danger">*</span></label>
                <input type="text" name="name" class="form-control @error('name') is-invalid @enderror" id="name" placeholder="e.g. Red House" value="{{ old('name') }}" required>
                @error('name') <span class="invalid-feedback">{{ $message }}</span> @enderror
            </div>
        </div>
        <div class="tpl-card-foot">
            <a href="{{ route('school.student-houses.index') }}" class="btn tpl-btn-ghost">Cancel</a>
            <button type="submit" class="btn tpl-btn-primary"><i class="fas fa-save mr-1"></i> Save House</button>
        </div>
    </form>
</div>
</div>
<div class="col-lg-5 mb-3">
    <div class="tpl-card no-hover">
        <div class="tpl-card-body">
            <div class="tpl-aside-title"><div class="tpl-ico is-violet"><i class="fas fa-lightbulb"></i></div> About houses</div>
            <ul class="tpl-tips">
                <li>Houses group students for <strong>sports days, competitions and points</strong>.</li>
                <li>Common examples: <strong>Red, Blue, Green, Yellow</strong> — or named after founders/values.</li>
                <li>After creating houses, assign each student to one from their profile.</li>
            </ul>
        </div>
    </div>
</div>
</div>
@stop
