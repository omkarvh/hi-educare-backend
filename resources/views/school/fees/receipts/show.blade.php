@extends('adminlte::page')
@section('title', 'Fee Receipt')

@section('content')
    <div class="invoice p-3 mb-3">
        <div class="row">
            <div class="col-12">
                <h4>
                    <i class="fas fa-school"></i> {{ $feeDeposit->school->name }}
                    <small class="float-right">Date: {{ now()->format('d/m/Y') }}</small>
                </h4>
            </div>
        </div>
        <div class="row invoice-info">
            <div class="col-sm-4 invoice-col">
                To
                <address>
                    <strong>{{ $feeDeposit->studentFee->student->first_name ?? '' }} {{ $feeDeposit->studentFee->student->last_name ?? '' }}</strong><br>
                    @term('class'): {{ $feeDeposit->studentFee?->student?->currentSession?->schoolClass?->name ?? 'N/A' }} ({{ $feeDeposit->studentFee?->student?->currentSession?->section?->name ?? 'N/A' }})<br>
                    Admission No: {{ $feeDeposit->studentFee->student->admission_no ?? 'N/A' }}<br>
                </address>
            </div>
            <div class="col-sm-4 invoice-col"></div>
            <div class="col-sm-4 invoice-col">
                <b>Receipt #{{ $feeDeposit->receipt_no }}</b><br>
                <b>Payment Date:</b> {{ \Carbon\Carbon::parse($feeDeposit->payment_date)->format('d/m/Y') }}<br>
            </div>
        </div>

        <div class="row">
            <div class="col-12 table-responsive">
                <table class="table table-striped">
                    <thead>
                    <tr>
                        <th>#</th>
                        <th>Particulars</th>
                        <th class="text-right">Amount Paid</th>
                    </tr>
                    </thead>
                    <tbody>
                    @foreach($feeDeposit->items as $item)
                    <tr>
                        <td>{{ $loop->iteration }}</td>
                        <td>
                            {{ $item->studentFeeItem?->feeType?->name ?? 'N/A' }}
                            @if($item->studentFeeItem?->due_date)
                                <span class="text-muted">({{ \Carbon\Carbon::parse($item->studentFeeItem->due_date)->format('M Y') }})</span>
                            @endif
                        </td>
                        <td class="text-right">{{ config('school.currency_symbol') . number_format($item->amount, 2) }}</td>
                    </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <div class="row">
            <div class="col-6">
                <p class="lead">Payment Method:</p>
                <p class="text-muted well well-sm shadow-none" style="margin-top: 10px;">
                    Paid via <strong>{{ $feeDeposit->payment_mode }}</strong>.
                </p>
            </div>
            <div class="col-6">
                <p class="lead">Amount Details</p>
                <div class="table-responsive">
                    <table class="table">
                        <tr>
                            <th style="width:50%">Total Paid:</th>
                            <td class="text-right"><strong>{{ config('school.currency_symbol') .number_format($feeDeposit->amount, 2) }}</strong></td>
                        </tr>
                    </table>
                </div>
            </div>
        </div>
        <div class="row no-print">
            <div class="col-12">
                <button onclick="window.print();" class="btn btn-primary"><i class="fas fa-print"></i> Print</button>
            </div>
        </div>
    </div>
@stop

@section('css')
<style>
    @media print {
        .main-footer, .btn, .main-header {
            display: none !important;
        }
        .content-wrapper {
            margin: 0 !important;
        }
        .invoice {
            border: none !important;
            box-shadow: none !important;
        }
    }
</style>
@stop