@extends('adminlte::page')

@section('title', 'Add New Plan')

@section('content_header')
<h1>Add New Subscription Plan</h1>
@stop

@section('content')
@if (session('error'))
<div class="alert alert-danger alert-dismissible fade show">
    <button type="button" class="close" data-dismiss="alert">&times;</button>
    <i class="fas fa-ban"></i> {{ session('error') }}
</div>
@endif
<div class="card card-primary">
    <div class="card-header">
        <h3 class="card-title">Plan Details</h3>
    </div>
    <form method="POST" action="{{ route('superadmin.plans.store') }}">
        @csrf
        <div class="card-body">
            <div class="form-group">
                <label for="name">Plan Name <span class="text-danger">*</span></label>
                <input type="text" class="form-control @error('name') is-invalid @enderror" id="name" name="name" placeholder="e.g., Starter, Growth" value="{{ old('name') }}" required>
                @error('name') <span class="invalid-feedback" role="alert"><strong>{{ $message }}</strong></span> @enderror
            </div>
            <div class="row">
                <div class="col-md-4">
                    <div class="form-group">
                        <label for="max_students">Max Students <span class="text-danger">*</span></label>
                        <input type="number" class="form-control @error('max_students') is-invalid @enderror" id="max_students" name="max_students" placeholder="e.g., 200" value="{{ old('max_students') }}" required>
                        @error('max_students') <span class="invalid-feedback" role="alert"><strong>{{ $message }}</strong></span> @enderror
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="form-group">
                        <label for="storage_limit_mb">Storage Limit (MB) <span class="text-danger">*</span></label>
                        <input type="number" class="form-control @error('storage_limit_mb') is-invalid @enderror" id="storage_limit_mb" name="storage_limit_mb" placeholder="e.g., 1024" value="{{ old('storage_limit_mb', 1024) }}" min="100" required>
                        <small class="text-muted">1024 MB = 1 GB</small>
                        @error('storage_limit_mb') <span class="invalid-feedback" role="alert"><strong>{{ $message }}</strong></span> @enderror
                    </div>
                </div>
                <div class="col-md-4" id="trial-days-wrapper" style="transition: opacity 0.3s ease;">
                    <div class="form-group">
                        <label for="trial_days">Trial Duration (Days) <span class="text-danger">*</span></label>
                        <input type="number" class="form-control @error('trial_days') is-invalid @enderror" id="trial_days" name="trial_days" placeholder="e.g., 14" value="{{ old('trial_days', 14) }}" min="1" max="365">
                        @error('trial_days') <span class="invalid-feedback" role="alert"><strong>{{ $message }}</strong></span> @enderror
                    </div>
                </div>
            </div>
            <div class="row">
                <div class="col-md-6">
                    <div class="form-group">
                        <label for="price_monthly">Monthly Price ({{ platform_currency_symbol() }}) <span class="text-danger">*</span></label>
                        <input type="number" step="0.01" class="form-control @error('price_monthly') is-invalid @enderror" id="price_monthly" name="price_monthly" placeholder="e.g., 999.00" value="{{ old('price_monthly') }}" required>
                        @error('price_monthly') <span class="invalid-feedback" role="alert"><strong>{{ $message }}</strong></span> @enderror
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-group">
                        <label for="price_yearly">Yearly Price ({{ platform_currency_symbol() }}) <span class="text-danger">*</span></label>
                        <input type="number" step="0.01" class="form-control @error('price_yearly') is-invalid @enderror" id="price_yearly" name="price_yearly" placeholder="e.g., 9999.00" value="{{ old('price_yearly') }}" required>
                        @error('price_yearly') <span class="invalid-feedback" role="alert"><strong>{{ $message }}</strong></span> @enderror
                    </div>
                </div>
            </div>
            <div class="form-group">
                <label for="description">Description</label>
                <textarea class="form-control" id="description" name="description" rows="3" placeholder="Enter a short description of the plan">{{ old('description') }}</textarea>
            </div>

            <hr>
            <h5>Module Permissions (Optional)</h5>
            <p class="text-muted small">Core modules are automatically enabled and cannot be removed.</p>
            <div class="row">
                @foreach(config('modules') as $key => $module)
                @if(!$module['is_core'])
                <div class="col-md-4">
                    <div class="custom-control custom-checkbox mb-2">
                        <input class="custom-control-input" type="checkbox" name="features[]" id="module_{{ $key }}" value="{{ $key }}" {{ is_array(old('features')) && in_array($key, old('features')) ? 'checked' : '' }}>
                        <label for="module_{{ $key }}" class="custom-control-label">
                            <i class="{{ $module['icon'] }} mr-1"></i> {{ $module['name'] }}
                        </label>
                    </div>
                </div>
                @endif
                @endforeach
            </div>

            <hr>
            <div class="row">
                <div class="col-md-6">
                    <div class="custom-control custom-switch mb-2">
                        <input class="custom-control-input" type="checkbox" name="is_trial" id="is_trial" value="1" {{ old('is_trial') ? 'checked' : '' }}>
                        <label for="is_trial" class="custom-control-label text-primary">
                            <i class="fas fa-magic mr-1"></i> Mark as "Trial Plan"?
                        </label>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="custom-control custom-switch mb-2">
                        <input class="custom-control-input" type="checkbox" name="is_popular" id="is_popular" value="1" {{ old('is_popular') ? 'checked' : '' }}>
                        <label for="is_popular" class="custom-control-label text-success">
                            <i class="fas fa-star mr-1"></i> Mark as "Most Popular"?
                        </label>
                    </div>
                </div>
            </div>
        </div>
        <div class="card-footer">
            <button type="submit" class="btn btn-primary">Create Plan</button>
        </div>
    </form>
</div>
@stop

@push('js')
<script>
document.addEventListener('DOMContentLoaded', function() {
    const isTrialCheckbox = document.getElementById('is_trial');
    const trialDaysInput = document.getElementById('trial_days');
    const trialDaysWrapper = document.getElementById('trial-days-wrapper');

    function toggleTrialDays() {
        if (isTrialCheckbox.checked) {
            trialDaysInput.removeAttribute('disabled');
            trialDaysInput.setAttribute('required', 'required');
            trialDaysWrapper.style.opacity = '1';
        } else {
            trialDaysInput.setAttribute('disabled', 'disabled');
            trialDaysInput.removeAttribute('required');
            trialDaysWrapper.style.opacity = '0.5';
        }
    }

    isTrialCheckbox.addEventListener('change', toggleTrialDays);
    toggleTrialDays();
});
</script>
@endpush