@extends('adminlte::page')
@section('title', 'Edit Fee Type')

@section('content_header')
<div class="tpl-page-head">
    <h3 class="mb-0">Edit Fee Type</h3>
    <small class="text-muted">Update this fee type's details</small>
</div>
@stop

@section('content')
@include('school.partials._alerts')

<div class="row">
<div class="col-lg-8 mb-3">
<div class="tpl-card no-hover tpl-form">
    <div class="tpl-card-head">
        <h5 class="tpl-card-title"><i class="fas fa-tags"></i> Edit: {{ $feeType->name }}</h5>
    </div>
    <form action="{{ route('school.fee-types.update', $feeType->id) }}" method="POST">
        @csrf
        @method('PUT')
        <div class="tpl-card-body">
            <div class="form-group">
                <label for="name">Fee Type Name <span class="text-danger">*</span></label>
                <input type="text" name="name" class="form-control @error('name') is-invalid @enderror" id="name" value="{{ old('name', $feeType->name) }}" required>
                @error('name') <span class="invalid-feedback">{{ $message }}</span> @enderror
                <small class="text-muted mt-1 d-block">The exact name shown line-by-line on the parent's receipt.</small>
            </div>
            <div class="form-group">
                <label for="fee_code">Fee Code <span class="text-muted">(Optional)</span></label>
                <input type="text" name="fee_code" class="form-control" id="fee_code" value="{{ old('fee_code', $feeType->fee_code) }}">
            </div>
            <div class="form-group mb-0">
                <label for="description">Description <span class="text-muted">(Optional)</span></label>
                <textarea name="description" class="form-control" id="description" rows="3">{{ old('description', $feeType->description) }}</textarea>
            </div>
        </div>
        <div class="tpl-card-foot">
            <a href="{{ route('school.fee-types.index') }}" class="btn tpl-btn-ghost">Cancel</a>
            <button type="submit" class="btn tpl-btn-primary"><i class="fas fa-save mr-1"></i> Update Fee Type</button>
        </div>
    </form>
</div>
</div>

<div class="col-lg-4 mb-3">
    <div class="tpl-card no-hover">
        <div class="tpl-card-body">
            <div class="tpl-aside-title"><div class="tpl-ico is-violet"><i class="fas fa-info-circle"></i></div> Editing a fee type</div>
            <ul class="tpl-tips">
                <li>Renaming updates how this charge is <strong>printed on receipts</strong> going forward.</li>
                <li>Amounts are set on the <strong>Fee Group</strong>, not here.</li>
                <li>A type with financial history <strong>can't be deleted</strong> — only edited.</li>
            </ul>
        </div>
    </div>
</div>
</div>
@stop
