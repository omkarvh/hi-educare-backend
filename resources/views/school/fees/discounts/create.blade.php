@extends('adminlte::page')
@section('title', 'Add Discount')

@section('content_header')
<div class="tpl-page-head">
    <h3 class="mb-0">Add New Fee Discount</h3>
    <small class="text-muted">Define a discount rule you can assign to students</small>
</div>
@stop

@section('content')
@include('school.partials._alerts')

<div class="row">
<div class="col-lg-8 mb-3">
<div class="tpl-card no-hover tpl-form">
    <div class="tpl-card-head">
        <h5 class="tpl-card-title"><i class="fas fa-percent"></i> New Discount</h5>
    </div>
    <form action="{{ route('school.fee-discounts.store') }}" method="POST">
        @csrf
        <div class="tpl-card-body">
            <div class="row">
                <div class="col-md-6 form-group">
                    <label for="name">Discount Name <span class="text-danger">*</span></label>
                    <input type="text" name="name" class="form-control @error('name') is-invalid @enderror" id="name" value="{{ old('name') }}" placeholder="e.g. Sibling Discount" required>
                    @error('name') <span class="invalid-feedback">{{ $message }}</span> @enderror
                </div>
                <div class="col-md-6 form-group">
                    <label for="discount_code">Discount Code <span class="text-danger">*</span></label>
                    <input type="text" name="discount_code" class="form-control @error('discount_code') is-invalid @enderror" id="discount_code" value="{{ old('discount_code') }}" placeholder="e.g. SIBLING10" required>
                    @error('discount_code') <span class="invalid-feedback">{{ $message }}</span> @enderror
                </div>
                <div class="col-md-6 form-group">
                    <label for="type">Discount Type <span class="text-danger">*</span></label>
                    <select name="type" id="type" class="form-control" required>
                        <option value="fixed" {{ old('type') == 'fixed' ? 'selected' : '' }}>Fixed</option>
                        <option value="percentage" {{ old('type') == 'percentage' ? 'selected' : '' }}>Percentage</option>
                    </select>
                </div>
                <div class="col-md-6 form-group">
                    <label for="amount">Amount / Percentage <span class="text-danger">*</span></label>
                    <input type="number" name="amount" class="form-control @error('amount') is-invalid @enderror" id="amount" step="0.01" value="{{ old('amount') }}" placeholder="e.g. 10" required>
                    @error('amount') <span class="invalid-feedback">{{ $message }}</span> @enderror
                </div>
                <div class="col-12 form-group mb-0">
                    <label for="description">Description</label>
                    <textarea name="description" id="description" class="form-control" rows="3" placeholder="Optional notes about this discount…">{{ old('description') }}</textarea>
                </div>
            </div>
        </div>
        <div class="tpl-card-foot">
            <a href="{{ route('school.fee-discounts.index') }}" class="btn tpl-btn-ghost">Cancel</a>
            <button type="submit" class="btn tpl-btn-primary"><i class="fas fa-save mr-1"></i> Create Discount</button>
        </div>
    </form>
</div>
</div>

<div class="col-lg-4 mb-3">
    <div class="tpl-card no-hover">
        <div class="tpl-card-body">
            <div class="tpl-aside-title"><div class="tpl-ico is-violet"><i class="fas fa-info-circle"></i></div> How discounts work</div>
            <ul class="tpl-tips">
                <li><strong>Fixed</strong> deducts an exact flat amount (e.g. {{ platform_currency_symbol() }}500).</li>
                <li><strong>Percentage</strong> scales with the total fee (e.g. 10%).</li>
                <li>Assign the code to students under <strong>Assign Fees</strong>; it applies automatically at collection.</li>
            </ul>
        </div>
    </div>
</div>
</div>
@stop
