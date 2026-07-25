@extends('adminlte::page')

@section('title', 'Pay with UPI QR')

@section('content_header')
<h1>Pay with UPI QR</h1>
@stop

@section('content')
<div class="row justify-content-center">
    <div class="col-md-8">
        @if(session('error'))
        <div class="alert alert-danger alert-dismissible">
            <button type="button" class="close" data-dismiss="alert" aria-hidden="true">×</button>
            {{ session('error') }}
        </div>
        @endif
        @if(session('success'))
        <div class="alert alert-success alert-dismissible">
            <button type="button" class="close" data-dismiss="alert" aria-hidden="true">×</button>
            {{ session('success') }}
        </div>
        @endif
        @if($errors->any())
        <div class="alert alert-danger text-left">
            <ul>
                @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
        @endif

        <div class="tpl-card">
            <div class="tpl-card-head">
                <div class="tpl-card-title"><i class="fas fa-qrcode"></i> Scan QR Code to Pay</div>
                <span class="tpl-chip is-blue">UPI</span>
            </div>
            <div class="tpl-card-body text-center">
                <div class="tpl-banner mb-3 text-left">
                    <i class="fas fa-info-circle"></i> Please key in the Transaction ID from your UPI App after payment.
                </div>

                <div class="row">
                    <div class="col-md-6" style="border-right: 1px solid var(--tpl-border);">
                        <h5>Order Total: <strong style="color: var(--tpl-primary);">{{ $currencySymbol }} {{ number_format($amount, 2) }}</strong></h5>
                        <p>Plan: {{ $plan->name }}</p>

                        <div class="mt-4">
                            <img src="{{ $qrUrl }}" alt="UPI QR Code" class="img-fluid p-2" style="max-width: 250px; border: 1px solid var(--tpl-border); border-radius: var(--tpl-radius-sm);">
                        </div>
                        <p class="mt-2 text-muted">Scan with GPay, PhonePe, Paytm, etc.</p>

                        @if(isset($upiString))
                        <div class="mt-3">
                            <small class="text-muted">UPI String (for debugging):</small>
                            <code class="d-block text-break">{{ $upiString }}</code>
                        </div>
                        @endif
                    </div>

                    <div class="col-md-6 tpl-form">
                        <h5 class="mb-4 font-weight-bold" style="color: var(--tpl-text);">Upload Payment Proof</h5>

                        <form action="{{ route('school.subscription.upload_proof') }}" method="POST" enctype="multipart/form-data">
                            @csrf
                            <input type="hidden" name="db_order_id" value="{{ $dbOrderId }}">

                            <div class="form-group text-left">
                                <label>Transaction ID / UTR Number <span class="text-danger">*</span></label>
                                <input type="text" name="transaction_ref" class="form-control" placeholder="e.g. 123456789012" required>
                            </div>

                            <div class="form-group text-left">
                                <label>Upload Screenshot <span class="text-danger">*</span></label>
                                <input type="file" name="proof_file" class="form-control-file" accept="image/*,application/pdf" required>
                            </div>

                            <button type="submit" class="btn tpl-btn-primary btn-lg btn-block mt-4">
                                <i class="fas fa-paper-plane mr-1"></i> Submit Payment Proof
                            </button>
                        </form>
                    </div>
                </div>
            </div>
            <div class="tpl-card-foot" style="justify-content:center;">
                <a href="{{ route('school.subscription.index') }}" class="btn tpl-btn-ghost">Cancel Payment</a>
            </div>
        </div>
    </div>
</div>
@stop
