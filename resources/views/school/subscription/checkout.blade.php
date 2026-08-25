@extends('adminlte::page')
@section('title', 'Complete Payment')
@section('content_header')<h3>Complete Payment</h3>@stop

@section('content')
<div class="row justify-content-center">
    <div class="col-md-6">
        <div class="tpl-card">
            <div class="tpl-card-head">
                <div class="tpl-card-title"><i class="fas fa-credit-card"></i> Order Summary</div>
                <span class="tpl-chip is-blue">{{ $gatewayName }}</span>
            </div>
            <div class="tpl-card-body text-center">
                <div class="tpl-ico mx-auto mb-3" style="width:56px; height:56px; font-size:1.5rem;"><i class="fas fa-file-invoice-dollar"></i></div>
                <h4 class="font-weight-bold mb-1" style="color: var(--tpl-text);">{{ $plan->name }}</h4>
                {{-- Use dynamic symbol and amount --}}
                <div class="h2 font-weight-bold mb-3" style="color: var(--tpl-primary);">{{ $currencySymbol }}{{ number_format($amountInPaise / 100, 2) }}</div>
                <p class="text-muted">Click the button below to complete your payment securely with {{ $gatewayName }}.</p>
                <button id="sub-pay-button" class="btn tpl-btn-primary btn-lg px-5"><i class="fas fa-lock mr-2"></i>Pay Now</button>
                <p class="text-muted small mt-3 mb-0"><i class="fas fa-shield-alt mr-1"></i> Payments are processed securely by {{ $gatewayName }}.</p>
            </div>
        </div>
        <div class="text-center mt-3">
            <a href="{{ route('school.subscription.index') }}" class="text-muted">Cancel and go back</a>
        </div>
    </div>
</div>

{{-- Gateway-specific checkout script, resolved by the controller. --}}
@include($scriptPartial)
@stop
