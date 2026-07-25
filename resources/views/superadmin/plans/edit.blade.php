@extends('adminlte::page')
@section('title', 'Edit Plan')
@section('content_header')<h1>Edit Subscription Plan</h1>@stop

@section('content')
@if (session('error'))
<div class="alert alert-danger alert-dismissible fade show">
    <button type="button" class="close" data-dismiss="alert">&times;</button>
    <i class="fas fa-ban"></i> {{ session('error') }}
</div>
@endif
<form method="POST" action="{{ route('superadmin.plans.update', $plan->id) }}">
    @csrf
    @method('PUT')
    <div class="card card-primary">
        <div class="card-header">
            <h3 class="card-title">Plan Details</h3>
        </div>
        <div class="card-body">
            <div class="form-group"><label>Plan Name <span class="text-danger">*</span></label><input type="text" name="name" class="form-control" value="{{ old('name', $plan->name) }}" required></div>
            <div class="row">
                <div class="col-md-4">
                    <div class="form-group"><label>Max Students <span class="text-danger">*</span></label><input type="number" name="max_students" class="form-control" value="{{ old('max_students', $plan->max_students) }}" required></div>
                </div>
                <div class="col-md-4">
                    <div class="form-group">
                        <label>Storage Limit (MB) <span class="text-danger">*</span></label>
                        <input type="number" name="storage_limit_mb" class="form-control" value="{{ old('storage_limit_mb', $plan->storage_limit_mb) }}" min="100" required>
                        <small class="text-muted">1024 MB = 1 GB</small>
                    </div>
                </div>
                <div class="col-md-4" id="trial-days-wrapper" style="transition: opacity 0.3s ease;">
                    <div class="form-group">
                        <label>Trial Duration (Days) <span class="text-danger">*</span></label>
                        <input type="number" name="trial_days" id="trial_days" class="form-control" value="{{ old('trial_days', $plan->trial_days ?: 14) }}" min="1" max="365">
                    </div>
                </div>
            </div>
            <div class="row">
                <div class="col-md-6">
                    <div class="form-group"><label>Monthly Price ({{ platform_currency_symbol() }}) <span class="text-danger">*</span></label><input type="number" step="0.01" name="price_monthly" class="form-control" value="{{ old('price_monthly', $plan->price_monthly) }}" required></div>
                </div>
                <div class="col-md-6">
                    <div class="form-group"><label>Yearly Price ({{ platform_currency_symbol() }}) <span class="text-danger">*</span></label><input type="number" step="0.01" name="price_yearly" class="form-control" value="{{ old('price_yearly', $plan->price_yearly) }}" required></div>
                </div>
            </div>
            <div class="form-group"><label>Description</label><textarea name="description" class="form-control" rows="3">{{ old('description', $plan->description) }}</textarea></div>

            <hr>
            <h5>Module Permissions (Optional)</h5>
            <p class="text-muted small">Core modules are automatically enabled and cannot be removed.</p>
            <div class="row">
                @php $planFeatures = is_array($plan->features) ? $plan->features : []; @endphp
                @foreach(config('modules') as $key => $module)
                @if(!$module['is_core'])
                <div class="col-md-4">
                    <div class="custom-control custom-checkbox mb-2">
                        <input class="custom-control-input" type="checkbox" name="features[]" id="module_{{ $key }}" value="{{ $key }}" {{ in_array($key, old('features', $planFeatures)) ? 'checked' : '' }}>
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
                        <input class="custom-control-input" type="checkbox" name="is_trial" id="is_trial" value="1" {{ old('is_trial', $plan->is_trial) ? 'checked' : '' }}>
                        <label for="is_trial" class="custom-control-label text-primary">
                            <i class="fas fa-magic mr-1"></i> Mark as "Trial Plan"?
                        </label>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="custom-control custom-switch mb-2">
                        <input class="custom-control-input" type="checkbox" name="is_popular" id="is_popular" value="1" {{ old('is_popular', $plan->is_popular) ? 'checked' : '' }}>
                        <label for="is_popular" class="custom-control-label text-success">
                            <i class="fas fa-star mr-1"></i> Mark as "Most Popular"?
                        </label>
                    </div>
                </div>
            </div>
        </div>
        <div class="card-footer">
            @if(config('app.demo_mode'))
            <button type="button" class="btn btn-primary" disabled title="Saving is disabled in demo mode for security"><i class="fas fa-lock mr-1"></i> Update disabled in demo mode</button>
            @else
            <button type="submit" class="btn btn-primary">Update Plan</button>
            @endif
        </div>
    </div>
</form>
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