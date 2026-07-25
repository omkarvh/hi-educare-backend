@extends('adminlte::page')

@section('title', 'Payment Status')

@section('content_header')
    <h1>Payment Status</h1>
@stop

@section('content')
<div class="row d-flex justify-content-center">
    <div class="col-md-8">
        
        {{-- CASE 1: MANUAL UPI UPLOAD (Pending Verification) --}}
        @if(session('payment_status') == 'pending_verification')
        <div class="card card-warning card-outline">
            <div class="card-header text-center">
                <h3><i class="fas fa-clock text-warning"></i> Payment Verification Pending</h3>
            </div>
            <div class="card-body">
                <div class="alert alert-warning">
                    <h5><i class="icon fas fa-exclamation-triangle"></i> IMPORTANT INSTRUCTIONS</h5>
                    <ul style="font-size: 1.1rem; line-height: 1.8;">
                        <li><strong>DO NOT PAY AGAIN:</strong> Your payment proof has been submitted. Paying again will result in a double transaction.</li>
                        <li><strong>Verification Time:</strong> It may take <strong>24-48 hours</strong> for the school accounts team to verify your transaction.</li>
                        <li><strong>Contact School:</strong> If your status does not change to "Paid" within 48 hours, please contact the school office with your Reference/UTR Number.</li>
                    </ul>
                </div>
                
                <p class="text-center text-muted mt-3">
                    You can check the status of this payment in your <a href="{{ route('parent.fees.history') }}">Payment History</a>.
                </p>

                <div class="text-center mt-4">
                    <a href="{{ route('parent.dashboard') }}" class="btn btn-primary">Go to Dashboard</a>
                    <a href="{{ route('parent.fees.history') }}" class="btn btn-outline-dark">View History</a>
                </div>
            </div>
        </div>

        {{-- CASE 2: AUTOMATIC GATEWAY SUCCESS (Razorpay, Stripe, etc) --}}
        @else
        <div class="card card-success card-outline">
            <div class="card-body text-center">
                <p class="lead">
                    <i class="fas fa-check-circle fa-4x text-success"></i>
                </p>
                <h3>Payment Successful!</h3>
                <p class="text-muted">
                    Your transaction has been processed successfully. The fee receipt has been generated.
                </p>
                <div class="text-center mt-4">
                    <a href="{{ route('parent.dashboard') }}" class="btn btn-primary">Return to Dashboard</a>
                    <a href="{{ route('parent.fees.history') }}" class="btn btn-secondary">View History</a>
                </div>
            </div>
        </div>
        @endif

    </div>
</div>
@stop