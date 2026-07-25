@extends('adminlte::page')
@section('title', 'Complete Payment')
@section('content_header')
<h1>Complete Your Payment</h1>
@stop

@section('content')
<div class="row d-flex justify-content-center">
    <div class="col-md-7">
        @if(session('error'))
        <x-adminlte-alert theme="danger" title="Error">{{ session('error') }}</x-adminlte-alert>
        @endif

        <div class="card card-primary card-outline">
            <div class="card-header"><h3 class="card-title">Bank / Manual Transfer</h3></div>
            <div class="card-body">
                <p>Please transfer <strong>{{ $currencySymbol }} {{ number_format($amount, 2) }}</strong> using the details below, then upload your proof of payment. Your payment will be confirmed by the school once verified.</p>

                <ul class="list-group list-group-flush mb-3">
                    <li class="list-group-item d-flex justify-content-between">
                        <span>Amount</span><strong>{{ $currencySymbol }} {{ number_format($amount, 2) }}</strong>
                    </li>
                    <li class="list-group-item d-flex justify-content-between">
                        <span>Payment Reference</span><strong>{{ $orderId }}</strong>
                    </li>
                    @foreach($payee as $label => $val)
                        @if(!empty($val))
                        <li class="list-group-item d-flex justify-content-between">
                            <span>{{ ucwords(str_replace('_', ' ', $label)) }}</span><strong>{{ $val }}</strong>
                        </li>
                        @endif
                    @endforeach
                </ul>

                @if($instructions)
                <div class="alert alert-info"><i class="fas fa-info-circle"></i> {{ $instructions }}</div>
                @endif
            </div>
        </div>

        <div class="card card-success card-outline">
            <div class="card-header"><h3 class="card-title">Upload Proof of Payment</h3></div>
            <div class="card-body">
                <form action="{{ route('parent.fees.upload-proof') }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    <input type="hidden" name="order_id" value="{{ $orderId }}">
                    <div class="form-group">
                        <label>Transaction Reference / UTR</label>
                        <input type="text" name="transaction_ref" class="form-control" required maxlength="50" placeholder="Bank transaction reference">
                    </div>
                    <div class="form-group">
                        <label>Proof (screenshot or PDF)</label>
                        <input type="file" name="proof_file" class="form-control-file" accept="image/*,application/pdf" required>
                        <small class="form-text text-muted">JPG, PNG or PDF, up to 5 MB.</small>
                    </div>
                    <button type="submit" class="btn btn-success">Submit for Verification</button>
                </form>
            </div>
        </div>
    </div>
</div>
@stop
