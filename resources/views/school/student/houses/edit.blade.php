@extends('adminlte::page')
@section('title', 'Edit Student House')

@section('content_header')
<div class="tpl-page-head">
    <h3 class="mb-0">Edit Student House</h3>
    <small class="text-muted">Update house details</small>
</div>
@stop

@section('content')
@include('school.partials._alerts')

<div class="row">
<div class="col-lg-7 mb-3">
<div class="tpl-card no-hover tpl-form">
    <div class="tpl-card-head">
        <h5 class="tpl-card-title"><i class="fas fa-home"></i> Edit House: {{ $studentHouse->name }}</h5>
    </div>
    <form action="{{ route('school.student-houses.update', $studentHouse->id) }}" method="POST">
        @csrf
        @method('PUT')
        <div class="tpl-card-body">
            <div class="form-group mb-0">
                <label for="name">House Name <span class="text-danger">*</span></label>
                <input type="text" name="name" class="form-control @error('name') is-invalid @enderror" id="name" value="{{ old('name', $studentHouse->name) }}" required>
                @error('name') <span class="invalid-feedback">{{ $message }}</span> @enderror
            </div>
        </div>
        <div class="tpl-card-foot">
            <a href="{{ route('school.student-houses.index') }}" class="btn tpl-btn-ghost">Cancel</a>
            <button type="submit" class="btn tpl-btn-primary"><i class="fas fa-save mr-1"></i> Update House</button>
        </div>
    </form>
</div>
</div>
<div class="col-lg-5 mb-3">
    <div class="tpl-card no-hover">
        <div class="tpl-card-body">
            <div class="tpl-aside-title"><div class="tpl-ico is-violet"><i class="fas fa-info-circle"></i></div> Renaming a house</div>
            <ul class="tpl-tips">
                <li>Renaming updates the house <strong>everywhere</strong> it's shown — students stay assigned.</li>
                <li>The <strong>Students</strong> count on the list reflects everyone currently in this house.</li>
                <li>To empty a house, reassign its students from their profiles before deleting it.</li>
            </ul>
        </div>
    </div>
</div>
</div>
@stop
