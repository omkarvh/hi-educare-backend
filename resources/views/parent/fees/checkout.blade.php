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
                    <button id="pay-button" class="btn btn-lg btn-success">Pay Securely with {{ $gatewayName }}</button>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Gateway-specific checkout script, resolved by the controller. --}}
@include($scriptPartial)

@stop