@extends('adminlte::page')

@section('title', 'Pay Fees')

@section('content_header')
<div class="d-flex flex-wrap justify-content-between align-items-center tpl-page-head">
    <h1 class="m-0">Fee Invoices for {{ $student->full_name }}</h1>
</div>
@stop

@section('css')
<style>
    /* ── Fee invoices (fi-*) — built on the tpl design language ── */

    /* Summary tiles */
    .fi-stats {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(min(100%, 220px), 1fr));
        gap: 12px;
        margin-bottom: 18px;
    }
    /* Colour-coded money tiles. The colour IS the information here — assigned /
       paid / due / wallet are read at a glance — so these stay vivid rather
       than following the neutral card treatment used elsewhere. Each gradient
       is derived from a semantic token, with a solid fallback for browsers
       without color-mix(). */
    .fi-stat {
        display: flex;
        align-items: center;
        gap: 14px;
        border-radius: var(--tpl-radius);
        padding: 16px;
        color: #fff;
        box-shadow: 0 4px 14px rgba(17, 24, 39, .12);
    }
    .fi-stat.is-indigo { background: var(--tpl-primary); background: var(--tpl-grad); }
    .fi-stat.is-green {
        background: var(--tpl-green);
        background: linear-gradient(135deg, var(--tpl-green-2), var(--tpl-green));
    }
    .fi-stat.is-red {
        background: var(--tpl-red);
        background: linear-gradient(135deg, color-mix(in srgb, var(--tpl-red) 82%, #ffffff), var(--tpl-red));
    }
    .fi-stat.is-blue {
        background: var(--tpl-blue);
        background: linear-gradient(135deg, color-mix(in srgb, var(--tpl-blue) 68%, #ffffff), var(--tpl-blue));
    }

    .fi-stat-ico {
        width: 42px;
        height: 42px;
        flex-shrink: 0;
        border-radius: var(--tpl-radius-sm);
        background: rgba(255, 255, 255, .22);
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 17px;
    }
    .fi-stat-k {
        display: block;
        font-size: 11px;
        font-weight: 600;
        letter-spacing: .4px;
        text-transform: uppercase;
        opacity: .85;
    }
    .fi-stat-v { font-size: 1.3rem; font-weight: 700; line-height: 1.3; white-space: nowrap; }
    .fi-stat-sub { font-size: 11.5px; opacity: .8; }

    /* Invoice table */
    .fi-tablewrap { overflow-x: auto; }
    .fi-table { white-space: nowrap; }
    .fi-table .fi-type { font-weight: 600; color: var(--tpl-text); }

    /* Semantic money columns — the colour is what makes the row scannable. */
    .fi-c-disc { color: var(--tpl-blue); }
    .fi-c-fine { color: var(--tpl-amber); }
    .fi-c-paid { color: var(--tpl-green); font-weight: 600; }
    .fi-c-due  { color: var(--tpl-red); font-weight: 600; }
    .fi-c-zero { color: var(--tpl-text-3); font-weight: 400; }
    .fi-table thead th.fi-c-disc,
    .fi-table thead th.fi-c-fine,
    .fi-table thead th.fi-c-paid,
    .fi-table thead th.fi-c-due { color: inherit; }

    .fi-table tbody tr.fi-overdue { background-color: var(--tpl-red-soft); }

    .fi-table tfoot td {
        background: var(--tpl-bg-soft);
        border-top: 2px solid var(--tpl-border-strong);
        font-weight: 700;
        padding: 12px 16px;
        font-size: 13.5px;
    }
    .fi-foot-label { color: var(--tpl-text); }

    /* Payment modal */
    .fi-modal .modal-content { border: none; border-radius: var(--tpl-radius); overflow: hidden; }
    .fi-modal .modal-header,
    .fi-modal .modal-footer { border-color: var(--tpl-line); }
    .fi-modal .modal-title { font-size: 15px; font-weight: 700; color: var(--tpl-text); }
    .fi-breakdown { list-style: none; margin: 0; padding: 0; }
    .fi-breakdown li {
        display: flex;
        justify-content: space-between;
        gap: 12px;
        padding: 9px 0;
        font-size: 13.5px;
        color: var(--tpl-text-2);
        border-bottom: 1px solid var(--tpl-line);
    }
    .fi-breakdown li:last-child { border-bottom: 0; color: var(--tpl-text); }

    /* Mobile: tpl-table-stack handles thead/tbody, but not tfoot — stack the
       summary row here so the totals stay readable on a phone. */
    @media (max-width: 767.98px) {
        .fi-table { white-space: normal; }
        .fi-table tfoot { display: block; }
        .fi-table tfoot tr { display: block; }
        .fi-table tfoot td {
            display: flex;
            justify-content: space-between;
            gap: 12px;
            border: 0 !important;
            padding: 3px 16px;
            text-align: left !important;
        }
        .fi-table tfoot tr td:first-child {
            border-top: 2px solid var(--tpl-border-strong) !important;
            padding-top: 10px;
        }
        .fi-table tfoot tr td:last-child { padding-bottom: 12px; }
        .fi-table tfoot td[data-th]::before {
            content: attr(data-th);
            color: var(--tpl-text-3);
            font-size: 10.5px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: .4px;
        }
    }
</style>
@stop

@section('content')
@if(session('error'))
    <div class="tpl-banner is-danger mb-3"><i class="fas fa-exclamation-circle"></i> {{ session('error') }}</div>
@endif

@if($errors->any())
    <div class="tpl-banner is-danger mb-3">
        <i class="fas fa-exclamation-triangle"></i>
        <ul class="mb-0 mt-1 pl-3">
            @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
        </ul>
    </div>
@endif

@php
    $totalAssigned = $student->studentFees->sum('total_amount');
    $totalPaid = $student->studentFees->sum('paid_amount');
    $totalDue = $student->studentFees->sum('due_amount');
    $walletBalance = $student->wallet_balance ?? 0;
    $currency = $student->school->currency_symbol;
@endphp

{{-- Summary --}}
<div class="fi-stats">
    <div class="fi-stat is-indigo">
        <span class="fi-stat-ico"><i class="fas fa-file-invoice"></i></span>
        <div style="min-width:0">
            <span class="fi-stat-k">Total Assigned</span>
            <div class="fi-stat-v">{{ $currency }} {{ number_format($totalAssigned, 2) }}</div>
            <span class="fi-stat-sub">Overall lifetime billed</span>
        </div>
    </div>
    <div class="fi-stat is-green">
        <span class="fi-stat-ico"><i class="fas fa-arrow-down"></i></span>
        <div style="min-width:0">
            <span class="fi-stat-k">Total Paid</span>
            <div class="fi-stat-v">+ {{ $currency }} {{ number_format($totalPaid, 2) }}</div>
            <span class="fi-stat-sub">Successful receipts</span>
        </div>
    </div>
    <div class="fi-stat is-red">
        <span class="fi-stat-ico"><i class="fas fa-arrow-up"></i></span>
        <div style="min-width:0">
            <span class="fi-stat-k">Due Balance</span>
            <div class="fi-stat-v">- {{ $currency }} {{ number_format($totalDue, 2) }}</div>
            <span class="fi-stat-sub">Pending clearance</span>
        </div>
    </div>
    <div class="fi-stat is-blue">
        <span class="fi-stat-ico"><i class="fas fa-wallet"></i></span>
        <div style="min-width:0">
            <span class="fi-stat-k">Wallet Balance</span>
            <div class="fi-stat-v">{{ $currency }} {{ number_format($walletBalance, 2) }}</div>
            <span class="fi-stat-sub">Available funds</span>
        </div>
    </div>
</div>

@forelse($student->studentFees as $studentFee)
    @php
        $statusTone = match ($studentFee->status) {
            'paid' => 'is-green',
            'partial' => 'is-amber',
            'unpaid' => 'is-red',
            default => 'is-muted',
        };
    @endphp

    <div class="tpl-card no-hover mb-3">
        <div class="tpl-card-head">
            <h5 class="tpl-card-title"><i class="fas fa-file-invoice-dollar"></i> {{ $studentFee->feeGroup?->name ?? 'Fee Group' }}</h5>
            <span class="tpl-chip {{ $statusTone }}">{{ ucfirst($studentFee->status) }}</span>
        </div>

        <div class="fi-tablewrap">
            <table class="table tpl-table tpl-table-stack fi-table">
                <thead>
                    <tr>
                        <th>Fee Type</th>
                        <th>Due Date</th>
                        <th class="text-right">Amount</th>
                        <th class="text-right fi-c-disc">Discount</th>
                        <th class="text-right fi-c-fine">Fine</th>
                        <th class="text-right fi-c-paid">Paid (In)</th>
                        <th class="text-right fi-c-due">Due (Out)</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($studentFee->items as $item)
                        @php
                            $isOverdue = $item->due_date
                                && $item->status != 'paid'
                                && \Carbon\Carbon::parse($item->due_date)->startOfDay()->lessThan(\Carbon\Carbon::now()->startOfDay());
                        @endphp
                        <tr class="{{ $isOverdue ? 'fi-overdue' : '' }}">
                            <td class="tpl-cell-primary fi-type">{{ $item->feeType->name ?? 'N/A' }}</td>
                            <td data-th="Due Date">
                                @if($item->due_date)
                                    {{ \Carbon\Carbon::parse($item->due_date)->format('d M y, h:i A') }}
                                    @if($isOverdue)
                                        <span class="tpl-chip is-red ml-1"><i class="fas fa-exclamation-circle mr-1"></i> Overdue</span>
                                    @endif
                                @else
                                    <span class="text-muted">N/A</span>
                                @endif
                            </td>
                            <td data-th="Amount" class="text-right">{{ number_format($item->amount, 2) }}</td>
                            <td data-th="Discount" class="text-right {{ $item->discount_amount > 0 ? 'fi-c-disc' : 'fi-c-zero' }}">
                                {{ $item->discount_amount > 0 ? '-' . number_format($item->discount_amount, 2) : '0.00' }}
                            </td>
                            <td data-th="Fine" class="text-right {{ $item->fine_amount > 0 ? 'fi-c-fine' : 'fi-c-zero' }}">
                                {{ $item->fine_amount > 0 ? '+' . number_format($item->fine_amount, 2) : '0.00' }}
                            </td>
                            <td data-th="Paid" class="text-right {{ $item->paid_amount > 0 ? 'fi-c-paid' : 'fi-c-zero' }}">
                                {{ $item->paid_amount > 0 ? '+' . number_format($item->paid_amount, 2) : '0.00' }}
                            </td>
                            <td data-th="Due" class="text-right {{ $item->due_amount > 0 ? 'fi-c-due' : 'fi-c-zero' }}">
                                {{ $item->due_amount > 0 ? '-' . number_format($item->due_amount, 2) : '0.00' }}
                            </td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    @php $totalFine = $studentFee->items->sum('fine_amount'); @endphp
                    <tr>
                        <td class="fi-foot-label" colspan="2">Total Summary</td>
                        <td data-th="Amount" class="text-right">{{ number_format($studentFee->total_amount, 2) }}</td>
                        <td data-th="Discount" class="text-right {{ $studentFee->discount_amount > 0 ? 'fi-c-disc' : 'fi-c-zero' }}">
                            {{ $studentFee->discount_amount > 0 ? '-' . number_format($studentFee->discount_amount, 2) : '0.00' }}
                        </td>
                        <td data-th="Fine" class="text-right {{ $totalFine > 0 ? 'fi-c-fine' : 'fi-c-zero' }}">
                            {{ $totalFine > 0 ? '+' . number_format($totalFine, 2) : '0.00' }}
                        </td>
                        <td data-th="Paid" class="text-right fi-c-paid">+{{ number_format($studentFee->paid_amount, 2) }}</td>
                        <td data-th="Due" class="text-right {{ $studentFee->due_amount > 0 ? 'fi-c-due' : 'fi-c-zero' }}">
                            {{ $studentFee->due_amount > 0 ? '-' . number_format($studentFee->due_amount, 2) : '0.00' }}
                        </td>
                    </tr>
                </tfoot>
            </table>
        </div>

        @if($studentFee->due_amount > 0)
        <div class="tpl-card-foot">
            <button type="button" class="btn tpl-btn-primary" data-toggle="modal" data-target="#payModal_{{ $studentFee->id }}">
                <i class="fas fa-credit-card mr-2"></i> Pay Online
            </button>
        </div>
        @endif
    </div>

    {{-- Payment modal with live surcharge calculation --}}
    <div class="modal fade fi-modal" id="payModal_{{ $studentFee->id }}" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <form action="{{ route('parent.fees.create-order') }}" method="POST" class="tpl-form">
                    @csrf
                    <input type="hidden" name="student_fee_id" value="{{ $studentFee->id }}">

                    <div class="modal-header">
                        <h5 class="modal-title">Pay: {{ $studentFee->feeGroup->name ?? 'Fee Group' }}</h5>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                    </div>

                    <div class="modal-body">
                        <p>Total due amount: <strong>{{ $currency }} {{ number_format($studentFee->due_amount, 2) }}</strong></p>

                        <div class="form-group">
                            <label for="amount_{{ $studentFee->id }}">Amount to Pay <span class="text-danger">*</span></label>
                            <input type="number" name="amount" id="amount_{{ $studentFee->id }}" class="form-control payment-amount"
                                   value="{{ $studentFee->due_amount }}"
                                   min="1" max="{{ $studentFee->due_amount }}" step="0.01" required
                                   data-charge-type="{{ $schoolGateway?->pivot->charge_type }}"
                                   data-charge-amount="{{ $schoolGateway?->pivot->charge_amount ?? 0 }}">
                            <small class="form-text text-muted">You can pay the full amount or a partial amount.</small>
                        </div>

                        <ul class="fi-breakdown">
                            <li><span>Fee Amount</span><span class="fee-amount"></span></li>
                            <li><span>Gateway Surcharge</span><span class="gateway-charge"></span></li>
                            <li><strong>Total Payable</strong><strong class="total-payable"></strong></li>
                        </ul>
                    </div>

                    <div class="modal-footer">
                        <button type="button" class="btn tpl-btn-ghost" data-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn tpl-btn-primary">Proceed to Payment</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@empty
    <div class="tpl-card no-hover">
        <div class="tpl-empty">
            <div class="tpl-empty-ico"><i class="fas fa-file-invoice-dollar"></i></div>
            <div class="tpl-empty-title">No fee invoices</div>
            <div class="tpl-empty-sub">There are no fee invoices assigned to {{ $student->first_name }} at this time.</div>
        </div>
    </div>
@endforelse
@stop

@section('js')
<script>
$(document).ready(function() {
    function calculateTotal(inputElement) {
        let amount = parseFloat($(inputElement).val()) || 0;
        let chargeType = $(inputElement).data('charge-type');
        let chargeAmount = parseFloat($(inputElement).data('charge-amount')) || 0;
        let currencySymbol = @json($student->school->currency_symbol);

        let gatewayCharge = 0;
        if (chargeAmount > 0) {
            if (chargeType === 'percentage') {
                gatewayCharge = (amount * chargeAmount) / 100;
            } else {
                gatewayCharge = chargeAmount;
            }
        }

        let total = amount + gatewayCharge;

        let modal = $(inputElement).closest('.modal-content');
        modal.find('.fee-amount').text(currencySymbol + ' ' + amount.toFixed(2));
        modal.find('.gateway-charge').text(currencySymbol + ' ' + gatewayCharge.toFixed(2));
        modal.find('.total-payable').text(currencySymbol + ' ' + total.toFixed(2));
    }

    // Calculate on page load for all modals
    $('.payment-amount').each(function() {
        calculateTotal(this);
    });

    // Recalculate whenever the amount is changed
    $('.payment-amount').on('input', function() {
        calculateTotal(this);
    });
});
</script>
@stop
