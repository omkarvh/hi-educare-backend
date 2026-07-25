@extends('adminlte::page')
@section('title', 'Add Fee Type')

@section('content_header')
<div class="tpl-page-head">
    <h3 class="mb-0">Add New Fee Type</h3>
    <small class="text-muted">Define a single charge that appears on receipts</small>
</div>
@stop

@section('content')
@include('school.partials._alerts')

<div class="row">
<div class="col-lg-8 mb-3">
<div class="tpl-card no-hover tpl-form">
    <div class="tpl-card-head">
        <h5 class="tpl-card-title"><i class="fas fa-tags"></i> New Fee Type</h5>
    </div>
    <form action="{{ route('school.fee-types.store') }}" method="POST">
        @csrf
        <div class="tpl-card-body">
            <div class="form-group">
                <label for="name">Fee Type Name <span class="text-danger">*</span></label>
                <input type="text" name="name" class="form-control @error('name') is-invalid @enderror" id="name" value="{{ old('name') }}" placeholder="e.g. Tuition Fee, Admission Fee" required>
                @error('name') <span class="invalid-feedback">{{ $message }}</span> @enderror
                <small class="text-muted mt-1 d-block">The exact name of the fee that will appear on student receipts.</small>
            </div>
            <div class="form-group">
                <label for="fee_code">Fee Code <span class="text-muted">(Optional)</span></label>
                <input type="text" name="fee_code" class="form-control" id="fee_code" value="{{ old('fee_code') }}" placeholder="e.g. TUIT2024">
                <small class="text-muted mt-1 d-block">Used by accountants to identify this fee category in reports.</small>
            </div>
            <div class="form-group mb-0">
                <label for="description">Description <span class="text-muted">(Optional)</span></label>
                <textarea name="description" class="form-control" id="description" rows="3" placeholder="Add internal notes about this fee…">{{ old('description') }}</textarea>
            </div>
        </div>
        <div class="tpl-card-foot">
            <a href="{{ route('school.fee-types.index') }}" class="btn tpl-btn-ghost">Cancel</a>
            <button type="submit" class="btn tpl-btn-primary"><i class="fas fa-save mr-1"></i> Create Fee Type</button>
        </div>
    </form>
</div>
</div>

<div class="col-lg-4 mb-3">
    <div class="tpl-card no-hover">
        <div class="tpl-card-body">
            <div class="tpl-aside-title"><div class="tpl-ico is-violet"><i class="fas fa-book-open"></i></div> How Fee Types work</div>
            <ul class="tpl-tips">
                <li><strong>Foundation</strong> — a single, distinct charge (e.g. January Transport, Book Fee, Tuition Installment 1).</li>
                <li><strong>No amounts here</strong> — you set amounts and due dates when you attach the type to a <strong>Fee Group</strong>.</li>
                <li><strong>Receipts</strong> — the exact name you type is printed line-by-line on the parent's receipt.</li>
            </ul>
            <div class="tpl-banner mt-2">
                <i class="fas fa-lightbulb"></i> Collecting monthly transport? Create 12 types (Transport – Jan, Feb, …) so each shows uniquely on receipts.
            </div>
        </div>
    </div>
</div>
</div>
@stop
