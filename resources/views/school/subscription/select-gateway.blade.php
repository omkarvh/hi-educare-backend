@extends('adminlte::page')
@section('title', 'Choose Payment Method')
@section('content_header')<h1>Choose Payment Method</h1>@stop

@section('css')
<style>
    .gw-pick-btn {
        display: block;
        width: 100%;
        background: #fff;
        border: 1px solid var(--tpl-border);
        border-radius: var(--tpl-radius-sm);
        padding: 14px 16px;
        margin-bottom: 10px;
        font-weight: 600;
        color: var(--tpl-text-2);
        text-align: center;
        transition: border-color .15s ease, box-shadow .15s ease, color .15s ease;
    }
    .gw-pick-btn:hover {
        border-color: var(--tpl-primary-border);
        box-shadow: var(--tpl-shadow);
        color: var(--tpl-primary);
    }
</style>
@stop

@section('content')
<div class="row d-flex justify-content-center">
    <div class="col-md-7">
        <div class="tpl-card">
            <div class="tpl-card-head">
                <div class="tpl-card-title"><i class="fas fa-receipt"></i> Order Summary</div>
            </div>
            <div class="tpl-card-body">
                <ul class="list-group list-group-flush mb-4">
                    <li class="list-group-item d-flex justify-content-between">
                        <span>Plan</span><strong>{{ $plan->name }} ({{ ucfirst($billingType) }})</strong>
                    </li>
                    <li class="list-group-item d-flex justify-content-between" style="background: var(--tpl-primary-soft); border-radius: var(--tpl-radius-sm);">
                        <h5 class="mb-0">Amount To Pay</h5>
                        <h5 class="mb-0 font-weight-bold" style="color: var(--tpl-primary);">{{ $platformCurrencySymbol }} {{ number_format($amount, 2) }}</h5>
                    </li>
                </ul>

                <h5 class="font-weight-bold mb-3" style="color: var(--tpl-text);">Select how you would like to pay:</h5>
                <div>
                    @foreach($activeGateways as $gateway)
                    <form action="{{ route('school.subscription.process') }}" method="POST" class="d-grid">
                        @csrf
                        <input type="hidden" name="plan_id" value="{{ $plan->id }}">
                        <input type="hidden" name="type" value="{{ $billingType }}">
                        <input type="hidden" name="gateway_id" value="{{ $gateway->id }}">
                        <button type="submit" class="gw-pick-btn">
                            <i class="fas fa-credit-card mr-2 text-muted"></i> Pay with <strong>{{ $gateway->name }}</strong>
                        </button>
                    </form>
                    @endforeach
                </div>
            </div>
        </div>
        <div class="text-center mt-3">
            <a href="{{ route('school.subscription.index') }}" class="text-muted">Cancel and go back</a>
        </div>
    </div>
</div>
@stop
