@extends('adminlte::page')
@section('title', 'Challan: ' . $challan->challan_number)

@section('content_header')
<div class="d-flex justify-content-between align-items-center">
    <h3><i class="fas fa-file-invoice-dollar mr-2"></i>Challan Details</h3>
    <div>
        <a href="{{ route('school.fee-challans.print', $challan->id) }}" class="btn btn-secondary" target="_blank"><i class="fas fa-print mr-1"></i>Print Challan</a>
        <a href="{{ route('school.fee-challans.index') }}" class="btn btn-default"><i class="fas fa-arrow-left mr-1"></i>Back</a>
    </div>
</div>
@stop

@section('content')
@php $badge = $challan->getStatusBadge(); @endphp

<div class="row">
    {{-- Left: Challan Info --}}
    <div class="col-md-8">
        <div class="card card-outline card-{{ $badge['class'] }}">
            <div class="card-header">
                <h3 class="card-title">
                    <span class="badge badge-{{ $badge['class'] }} mr-2">{{ $badge['label'] }}</span>
                    {{ $challan->challan_number }}
                </h3>
                <span class="float-right">
                    @php
                        $typeLabel = match($challan->challan_type) {
                            'fee_payment' => 'Fee Payment',
                            'wallet_topup' => 'Wallet Top-up',
                            'miscellaneous' => 'Miscellaneous',
                            default => ucfirst($challan->challan_type),
                        };
                    @endphp
                    <span class="badge badge-info">{{ $typeLabel }}</span>
                </span>
            </div>
            <div class="card-body">
                {{-- Student Info --}}
                <div class="row mb-3">
                    <div class="col-md-6">
                        <table class="table table-sm table-borderless">
                            <tr><td class="text-muted">Student:</td><td class="font-weight-bold">{{ $challan->student->full_name }}</td></tr>
                            <tr><td class="text-muted">Admission No:</td><td>{{ $challan->student->admission_no }}</td></tr>
                            <tr><td class="text-muted">@term('class'):</td><td>{{ ($challan->student->currentSession?->schoolClass?->name ?? 'N/A') . ' (' . ($challan->student->currentSession?->section?->name ?? 'N/A') . ')' }}</td></tr>
                            <tr><td class="text-muted">Father/Guardian:</td><td>{{ $challan->student->father_name ?? $challan->student->guardian_name ?? 'N/A' }}</td></tr>
                        </table>
                    </div>
                    <div class="col-md-6">
                        <table class="table table-sm table-borderless">
                            <tr><td class="text-muted">Created:</td><td>{{ $challan->created_at->format('d M Y, h:i A') }}</td></tr>
                            <tr><td class="text-muted">Created By:</td><td>{{ $challan->creator->name ?? 'N/A' }}</td></tr>
                            <tr><td class="text-muted">Due Date:</td><td class="{{ $challan->isOverdue() ? 'text-danger font-weight-bold' : '' }}">{{ $challan->due_date->format('d M, Y') }}{{ $challan->isOverdue() ? ' (OVERDUE)' : '' }}</td></tr>
                            @if($challan->notes)
                            <tr><td class="text-muted">Notes:</td><td>{{ $challan->notes }}</td></tr>
                            @endif
                        </table>
                    </div>
                </div>

                {{-- Items Table --}}
                <table class="table table-bordered table-sm">
                    <thead class="bg-light">
                        <tr>
                            <th>Description</th>
                            <th class="text-right" width="150">Amount</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($challan->items as $item)
                        <tr>
                            <td>{{ $item->description }}</td>
                            <td class="text-right">{{ config('school.currency_symbol') }}{{ number_format((float) $item->amount, 2) }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr class="bg-light font-weight-bold">
                            <td class="text-right">Total Amount:</td>
                            <td class="text-right text-primary">{{ config('school.currency_symbol') }}{{ number_format((float) $challan->total_amount, 2) }}</td>
                        </tr>
                    </tfoot>
                </table>

                {{-- Payment Info (if paid) --}}
                @if($challan->status === 'paid')
                <div class="card card-outline card-success mt-3 mb-0">
                    <div class="card-header bg-success py-2">
                        <h6 class="mb-0 text-white"><i class="fas fa-check-circle mr-1"></i>Payment Recorded</h6>
                    </div>
                    <div class="card-body py-3">
                        <div class="row">
                            <div class="col-md-3"><small class="text-muted">Amount Paid</small><br><strong class="text-success">{{ config('school.currency_symbol') }}{{ number_format((float) $challan->paid_amount, 2) }}</strong></div>
                            <div class="col-md-3"><small class="text-muted">Date</small><br><strong>{{ $challan->payment_date?->format('d M, Y') }}</strong></div>
                            <div class="col-md-3"><small class="text-muted">Mode</small><br><strong>{{ $challan->payment_mode }}</strong></div>
                            <div class="col-md-3"><small class="text-muted">Recorded By</small><br><strong>{{ $challan->payer->name ?? 'N/A' }}</strong></div>
                        </div>
                        @if($challan->fee_deposit_id)
                        <div class="mt-2">
                            <a href="{{ route('school.fees.receipt', $challan->fee_deposit_id) }}" class="btn btn-sm btn-outline-success">
                                <i class="fas fa-receipt mr-1"></i>View Fee Receipt
                            </a>
                        </div>
                        @endif
                    </div>
                </div>
                @endif
            </div>
        </div>
    </div>

    {{-- Right: Payment Form (only for pending challans) --}}
    <div class="col-md-4" id="pay">
        @if($challan->status === 'pending')
        <div class="card card-outline card-success">
            <div class="card-header bg-success">
                <h3 class="card-title text-white"><i class="fas fa-money-bill-wave mr-1"></i>Record Payment</h3>
            </div>
            <div class="card-body">
                <form method="POST" action="{{ route('school.fee-challans.pay', $challan->id) }}">
                    @csrf
                    <div class="form-group">
                        <label>Payment Date <span class="text-danger">*</span></label>
                        <input type="date" name="payment_date" class="form-control" value="{{ now()->format('Y-m-d') }}" required>
                    </div>
                    <div class="form-group">
                        <label>Payment Mode <span class="text-danger">*</span></label>
                        <select name="payment_mode" class="form-control" required>
                            <option value="Cash">Cash</option>
                            <option value="Bank Transfer">Bank Transfer</option>
                            <option value="Cheque">Cheque</option>
                            <option value="UPI">UPI</option>
                            <option value="Card">Card</option>
                            <option value="Online">Online</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Transaction ID</label>
                        <input type="text" name="transaction_id" class="form-control" placeholder="Optional...">
                    </div>
                    <div class="form-group">
                        <label>Deposit To Account <span class="text-danger">*</span></label>
                        <select name="target_bank_account_id" class="form-control" required>
                            <option value="">-- Select Account --</option>
                            @foreach($bankAccounts as $account)
                            <option value="{{ $account->id }}">{{ $account->display_name }}</option>
                            @endforeach
                        </select>
                        <small class="text-muted">Payment will appear in this account's ledger</small>
                    </div>
                    <div class="bg-light p-3 rounded text-center mb-3">
                        <small class="text-muted">Amount to Collect</small>
                        <h3 class="text-success mb-0">{{ config('school.currency_symbol') }}{{ number_format((float) $challan->total_amount, 2) }}</h3>
                    </div>
                    <button type="submit" class="btn btn-success btn-block btn-lg" onclick="return confirm('Confirm payment of {{ config("school.currency_symbol") }}{{ number_format((float) $challan->total_amount, 2) }}?')">
                        <i class="fas fa-check-circle mr-1"></i>Confirm Payment
                    </button>
                </form>
            </div>
        </div>
        @elseif($challan->status === 'cancelled')
        <div class="card bg-light">
            <div class="card-body text-center text-muted py-4">
                <i class="fas fa-times-circle fa-3x mb-2"></i>
                <p>This challan has been cancelled.</p>
            </div>
        </div>
        @endif
    </div>
</div>
@stop
