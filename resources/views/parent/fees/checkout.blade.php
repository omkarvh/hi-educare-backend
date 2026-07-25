@extends('adminlte::page')

@section('title', 'Complete Payment')

@section('content_header')
    <h1>Complete Your Payment</h1>
@stop

@section('content')
<div class="row d-flex justify-content-center">
    <div class="col-md-6">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">Payment Summary</h3>
            </div>
            <div class="card-body">
                <ul class="list-group list-group-flush mb-3">
                     <li class="list-group-item d-flex justify-content-between">
                        <span>Student</span>
                        <strong>{{ $student->full_name }}</strong>
                    </li>
                    <li class="list-group-item d-flex justify-content-between">
                        <span>Invoice</span>
                        <strong>{{ $studentFee->feeGroup->name ?? 'Fee Group' }}</strong>
                    </li>
                    <li class="list-group-item d-flex justify-content-between">
                        <span>Fee Amount</span>
                        <strong>{{ $currencySymbol }} {{ number_format($baseAmount, 2) }}</strong>
                    </li>
                    <li class="list-group-item d-flex justify-content-between">
                        <span>Gateway Charge</span>
                        <strong>{{ $currencySymbol }} {{ number_format($gatewayCharge, 2) }}</strong>
                    </li>
                     <li class="list-group-item d-flex justify-content-between bg-light">
                        <h5>Total Payable</h5>
                        <h5>{{ $currencySymbol }} {{ number_format($totalAmount, 2) }}</h5>
                    </li>
                </ul>
                <div class="text-center">
                    {{-- This button text is now dynamic and only shows for JS-based gateways --}}
                    @if($gatewayName === 'Razorpay')
                        <button id="pay-button" class="btn btn-lg btn-success">Pay Securely with {{ $gatewayName }}</button>
                    @else
                        {{-- Fallback for other potential JS gateways or information --}}
                        <p class="text-muted">Please follow the payment instructions.</p>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>

{{-- ========================================================================= --}}
{{-- DYNAMIC SCRIPT LOADING --}}
{{-- ========================================================================= --}}

@if($gatewayName === 'Razorpay')
    {{-- Razorpay Checkout Script --}}
    <script src="https://checkout.razorpay.com/v1/checkout.js"></script>
    <script>
    document.addEventListener("DOMContentLoaded", function(event) {
        var options = {
            "key": "{{ $keyId }}",
            "amount": "{{ $amountInPaise }}",
            "currency": "{{ $currencyCode }}",
            "name": "{{ $student->school->name }}",
            "description": "Fee Payment for {{ $studentFee->feeGroup->name ?? 'Fee' }}",
            "order_id": "{{ $orderId }}",
            "handler": function (response){
                // On success, redirect to the generic success page.
                window.location.href = "{{ route('parent.fees.success') }}";
            },
            "prefill": {
                "name": "{{ $student->guardian_name }}",
                "email": "{{ $student->guardian_email }}",
                "contact": "{{ $student->guardian_phone }}"
            },
            "theme": {
                "color": "#3399cc"
            }
        };
        var rzp1 = new Razorpay(options);
        
        // Automatically open the checkout if the button exists
        var payButton = document.getElementById('pay-button');
        if (payButton) {
            payButton.onclick = function(e){
                rzp1.open();
                e.preventDefault();
            }
            // Optional: Automatically trigger the checkout for a super-fast experience
            // rzp1.open(); 
        }
    });
    </script>
@endif

{{-- You can add @elseif($gatewayName === 'OtherJSGateway') here in the future --}}

@stop