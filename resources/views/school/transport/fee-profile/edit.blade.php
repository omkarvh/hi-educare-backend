@extends('adminlte::page')

@section('title', 'Transport Fee Settings')

@section('content_header')
<div class="tpl-page-head">
    <h3 class="mb-0">Transport Fee Settings</h3>
    <small class="text-muted">How transport fees are generated when students are assigned to routes</small>
</div>
@stop

@section('content')
@include('school.partials._alerts')

@php $billingMonths = (int) old('billing_months', $profile->billing_months ?? 12); @endphp

<div class="row">
    <div class="col-lg-8 mb-3">
        <div class="tpl-card no-hover tpl-form">
            <div class="tpl-card-head">
                <h5 class="tpl-card-title"><i class="fas fa-file-invoice-dollar"></i> Billing Configuration</h5>
                <span class="tpl-chip {{ old('is_active', $profile->is_active) ? 'is-green' : 'is-muted' }}">
                    {{ old('is_active', $profile->is_active) ? 'Billing on' : 'Billing off' }}
                </span>
            </div>
            <form action="{{ route('school.transport.fee-settings.update') }}" method="POST">
                @csrf
                @method('PUT')
                <div class="tpl-card-body">

                    <div class="row">
                        <div class="col-md-6 form-group">
                            <label for="fee_type_id">Transport Fee Type <span class="text-danger">*</span></label>
                            <select name="fee_type_id" id="fee_type_id" class="form-control @error('fee_type_id') is-invalid @enderror" required>
                                <option value="">-- Select Fee Type --</option>
                                @foreach($feeTypes as $type)
                                    <option value="{{ $type->id }}" {{ old('fee_type_id', $profile->fee_type_id) == $type->id ? 'selected' : '' }}>
                                        {{ $type->name }}{{ $type->code ? ' (' . $type->code . ')' : '' }}
                                    </option>
                                @endforeach
                            </select>
                            @error('fee_type_id') <span class="invalid-feedback">{{ $message }}</span> @enderror
                            <small class="form-text text-muted">Commonly &ldquo;Transport Fee&rdquo; or &ldquo;Bus Fee&rdquo;.</small>
                        </div>

                        <div class="col-md-6 form-group">
                            <label for="fee_group_id">Fee Group <span class="text-danger">*</span></label>
                            <select name="fee_group_id" id="fee_group_id" class="form-control @error('fee_group_id') is-invalid @enderror" required>
                                <option value="">-- Select Fee Group --</option>
                                @foreach($feeGroups as $group)
                                    <option value="{{ $group->id }}" {{ old('fee_group_id', $profile->fee_group_id) == $group->id ? 'selected' : '' }}>
                                        {{ $group->name }}
                                    </option>
                                @endforeach
                            </select>
                            @error('fee_group_id') <span class="invalid-feedback">{{ $message }}</span> @enderror
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-4 form-group">
                            <label for="billing_months">Billing Months (per session) <span class="text-danger">*</span></label>
                            <input type="number" name="billing_months" id="billing_months"
                                   class="form-control @error('billing_months') is-invalid @enderror"
                                   value="{{ old('billing_months', $profile->billing_months ?? 12) }}" min="1" max="12" required>
                            @error('billing_months') <span class="invalid-feedback">{{ $message }}</span> @enderror
                        </div>

                        <div class="col-md-4 form-group">
                            <label for="session_start_date">Session Start Month <span class="text-danger">*</span></label>
                            <input type="date" name="session_start_date" id="session_start_date"
                                   class="form-control @error('session_start_date') is-invalid @enderror"
                                   value="{{ old('session_start_date', $profile->session_start_date ? $profile->session_start_date->format('Y-m-d') : '') }}" required>
                            @error('session_start_date') <span class="invalid-feedback">{{ $message }}</span> @enderror
                            <small class="form-text text-muted">Fees are generated starting from this month.</small>
                        </div>

                        <div class="col-md-4 form-group">
                            <label for="due_day_of_month">Monthly Due Day <span class="text-danger">*</span></label>
                            <input type="number" name="due_day_of_month" id="due_day_of_month"
                                   class="form-control @error('due_day_of_month') is-invalid @enderror"
                                   value="{{ old('due_day_of_month', $profile->due_day_of_month ?? 10) }}" min="1" max="28" required>
                            @error('due_day_of_month') <span class="invalid-feedback">{{ $message }}</span> @enderror
                            <small class="form-text text-muted">Capped at 28 so every month has the day.</small>
                        </div>
                    </div>

                    {{-- Toggles --}}
                    <div class="tfs-toggles">
                        <div class="tfs-toggle">
                            <input type="hidden" name="auto_assign_on_route" value="0">
                            {{-- mb-0 needed: .tpl-form label outranks .tpl-switch's own margin reset. --}}
                            <label class="tpl-switch mb-0">
                                <input type="checkbox" name="auto_assign_on_route" id="autoAssign" value="1"
                                       {{ old('auto_assign_on_route', $profile->auto_assign_on_route) ? 'checked' : '' }}>
                                <span class="slider"></span>
                            </label>
                            <div>
                                <label for="autoAssign" class="mb-0 font-weight-normal" style="cursor:pointer;">
                                    Auto-assign fees when a student joins a route
                                </label>
                                <small class="d-block text-muted">
                                    Creates <strong id="billing-months-echo">{{ $billingMonths }}</strong> monthly fee
                                    <span id="billing-months-word">{{ Str::plural('item', $billingMonths) }}</span>
                                    automatically. If the fare is
                                    {{ school_currency_symbol(Auth::user()->school ?? null) }}0, no fees are created.
                                </small>
                            </div>
                        </div>

                        <div class="tfs-toggle">
                            <input type="hidden" name="is_active" value="0">
                            <label class="tpl-switch mb-0">
                                <input type="checkbox" name="is_active" id="isActive" value="1"
                                       {{ old('is_active', $profile->is_active) ? 'checked' : '' }}>
                                <span class="slider"></span>
                            </label>
                            <div>
                                <label for="isActive" class="mb-0" style="cursor:pointer;">Enable Transport Billing Module</label>
                                <small class="d-block text-muted">Turn off to stop all transport fee generation without losing this configuration.</small>
                            </div>
                        </div>
                    </div>

                </div>
                <div class="tpl-card-foot">
                    <a href="{{ route('school.transport.routes.index') }}" class="btn tpl-btn-ghost">Back to Routes</a>
                    <button type="submit" class="btn tpl-btn-primary"><i class="fas fa-save mr-1"></i> Save Settings</button>
                </div>
            </form>
        </div>
    </div>

    <div class="col-lg-4 mb-3">
        <div class="tpl-card no-hover">
            <div class="tpl-card-body">
                <div class="tpl-aside-title"><div class="tpl-ico is-amber"><i class="fas fa-exclamation-triangle"></i></div> Important notes</div>
                <ul class="tpl-tips">
                    <li><strong>One fee type</strong> &mdash; a single <code>FeeType</code> (e.g. &ldquo;Transport Fee&rdquo;) is used for every route, which keeps the ledger clean.</li>
                    <li><strong>Stop-wise pricing</strong> &mdash; individual prices are set on the Routes / Stops management pages, not here.</li>
                    <li><strong>Accounting safety</strong> &mdash; fare changes <strong>do not</strong> affect students already assigned or who have paid. They apply to new assignments only.</li>
                    <li><strong>Deletion guards</strong> &mdash; routes and stops cannot be deleted while they have active fee records attached.</li>
                </ul>
            </div>
        </div>
    </div>
</div>
@stop

@section('css')
<style>
    .tfs-toggles {
        border-top: 1px solid var(--tpl-divider);
        margin-top: 4px;
        padding-top: 14px;
    }
    .tfs-toggle {
        display: flex;
        align-items: flex-start;
        gap: 12px;
        padding: 10px 0;
    }
    .tfs-toggle + .tfs-toggle { border-top: 1px solid var(--tpl-divider); }
    .tfs-toggle small { font-size: 12px; margin-top: 2px; }

    .tpl-tips code {
        background: var(--tpl-primary-soft);
        color: var(--tpl-primary);
        border-radius: 4px;
        padding: 1px 5px;
        font-size: 11.5px;
    }
</style>
@stop

@section('js')
<script>
    // Keep the auto-assign hint in step with the billing-months field.
    $(document).ready(function () {
        $('#billing_months').on('input', function () {
            var n = parseInt(this.value, 10);
            if (isNaN(n)) return;
            $('#billing-months-echo').text(n);
            $('#billing-months-word').text(n === 1 ? 'item' : 'items');
        });
    });
</script>
@stop
