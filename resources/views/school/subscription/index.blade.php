@extends('adminlte::page')
@section('title', 'Manage Subscription')
@section('content_header')<h3>Manage Subscription</h3>@stop

@section('css')
<style>
    .sub-plan-card {
        border: 1px solid var(--tpl-border);
        border-radius: var(--tpl-radius-sm);
        padding: 16px;
        margin-bottom: 12px;
        background: #fff;
        transition: border-color .15s ease, box-shadow .15s ease;
    }
    .sub-plan-card:hover { border-color: var(--tpl-primary-border); box-shadow: var(--tpl-shadow); }
    .sub-plan-card.is-current { border-color: var(--tpl-primary-border); background: var(--tpl-primary-soft); }
    .sub-plan-actions { display: flex; flex-wrap: wrap; gap: 8px; }
    .sub-plan-actions form { flex: 1 1 160px; display: flex; }
    .sub-plan-actions .btn { flex: 1 1 auto; white-space: nowrap; }
</style>
@stop

@section('content')
<div class="row">
    <div class="col-md-12">
        @if(session('success'))
        <div class="alert alert-success alert-dismissible">
            <button type="button" class="close" data-dismiss="alert" aria-hidden="true">×</button>
            <h5><i class="icon fas fa-check"></i> Success!</h5>
            {{ session('success') }}
        </div>
        @endif

        @if(isset($pendingOrder))
        <div class="tpl-banner is-warning mb-3">
            <h5 class="mb-1"><i class="fas fa-clock"></i> Payment Verification Pending</h5>
            <p class="mb-0">
                You have submitted a payment proof for the <strong>{{ $pendingOrder->plan->name ?? 'Subscription' }}</strong> plan.
                <br>
                <strong>Transaction Reference:</strong> {{ $pendingOrder->provider_payment_id }}
                <br>
                Your subscription will be activated as soon as the administrator verifies your payment details.
            </p>
        </div>
        @endif
    </div>

    <div class="col-md-6">
        <div class="tpl-card mb-3">
            <div class="tpl-card-head">
                <div class="tpl-card-title"><i class="fas fa-id-card"></i> Current Plan Details</div>
                <span class="tpl-chip {{ $school->status === 'active' ? 'is-green' : 'is-red' }}">{{ ucfirst($school->status) }}</span>
            </div>
            <div class="tpl-card-body">
                <h4 class="font-weight-bold" style="color: var(--tpl-text);">{{ $school->plan->name ?? 'No Plan Active' }}</h4>
                <p class="text-muted">{{ $school->plan->description ?? '' }}</p>
                <ul class="list-group list-group-flush">
                    <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                        <strong>Max Students</strong>
                        <span class="tpl-chip is-blue">{{ $school->plan->max_students ?? 'N/A' }}</span>
                    </li>
                    <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                        <strong>Status</strong>
                        <span class="tpl-chip {{ $school->status === 'active' ? 'is-green' : 'is-red' }}">{{ ucfirst($school->status) }}</span>
                    </li>
                    <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                        <strong>Subscription Ends On</strong>
                        <span class="tpl-chip is-amber">{{ \Carbon\Carbon::parse($school->subscription_ends_at)->format('d M, Y') }}</span>
                    </li>
                </ul>
            </div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="tpl-card mb-3">
            <div class="tpl-card-head">
                <div class="tpl-card-title"><i class="fas fa-arrow-circle-up"></i> Renew or Upgrade Plan</div>
            </div>
            <div class="tpl-card-body">
                <p class="text-muted">Select a plan below to proceed to payment.</p>
                @foreach($plans as $plan)
                <div class="sub-plan-card {{ ($school->plan->id ?? null) == $plan->id ? 'is-current' : '' }}">
                    <div class="d-flex justify-content-between align-items-start" style="gap: 8px;">
                        <h5 class="font-weight-bold mb-1" style="color: var(--tpl-text);">{{ $plan->name }}</h5>
                        <div class="text-nowrap">
                            @if(($school->plan->id ?? null) == $plan->id)
                                <span class="tpl-chip is-indigo">Current</span>
                            @endif
                            <span class="tpl-chip is-blue">Up to {{ $plan->max_students }} students</span>
                        </div>
                    </div>
                    <p class="text-muted mb-2">{{ $plan->description }}</p>
                    <div class="sub-plan-actions">
                        <form action="{{ route('school.subscription.options') }}" method="POST">
                            @csrf
                            <input type="hidden" name="plan_id" value="{{ $plan->id }}">
                            <input type="hidden" name="type" value="monthly">
                            <button type="submit" class="btn tpl-btn-ghost">Pay Monthly - {{ $platformCurrencySymbol }}{{ number_format($plan->price_monthly) }}</button>
                        </form>
                        <form action="{{ route('school.subscription.options') }}" method="POST">
                            @csrf
                            <input type="hidden" name="plan_id" value="{{ $plan->id }}">
                            <input type="hidden" name="type" value="yearly">
                            <button type="submit" class="btn tpl-btn-primary">Pay Yearly - {{ $platformCurrencySymbol }}{{ number_format($plan->price_yearly) }}</button>
                        </form>
                    </div>
                </div>
                @endforeach
            </div>
        </div>
    </div>
</div>
@stop
