@extends('adminlte::page')

@section('title', 'My Loans & Advances')

@section('content_header')@stop

@section('content')
    @include('school.human-resource.partials.header', ['activeTab' => 'loans'])
    @include('school.partials._alerts')

    <div class="d-flex flex-wrap justify-content-end align-items-center mb-3" style="gap: 8px;">
        <a href="{{ route('school.loans.create') }}" class="btn tpl-btn-primary">
            <i class="fas fa-plus mr-1"></i> Apply for Loan / Advance
        </a>
    </div>

    @php
        $activeLoan = $loans->where('status', 'active')->first();
        $mySymbol = school_currency_symbol(Auth::user()->staff->school ?? null);
    @endphp

    {{-- Summary Cards --}}
    <div class="row">
        <div class="col-md-4 col-sm-6 col-12 mb-3">
            <div class="tpl-card h-100">
                <div class="tpl-card-body d-flex align-items-center" style="gap: 12px;">
                    <span class="tpl-ico"><i class="fas fa-hand-holding-usd"></i></span>
                    <div>
                        <div class="text-muted small font-weight-bold">Active Loan Amount</div>
                        <div class="h4 mb-0 font-weight-bold" style="color: var(--tpl-text);">{{ $mySymbol }}{{ $activeLoan ? number_format($activeLoan->loan_amount, 2) : '0.00' }}</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-4 col-sm-6 col-12 mb-3">
            <div class="tpl-card h-100">
                <div class="tpl-card-body d-flex align-items-center" style="gap: 12px;">
                    <span class="tpl-ico is-amber"><i class="fas fa-hourglass-half"></i></span>
                    <div>
                        <div class="text-muted small font-weight-bold">Remaining Balance</div>
                        <div class="h4 mb-0 font-weight-bold" style="color: var(--tpl-text);">{{ $mySymbol }}{{ $activeLoan ? number_format($activeLoan->remaining_balance, 2) : '0.00' }}</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-4 col-sm-6 col-12 mb-3">
            <div class="tpl-card h-100">
                <div class="tpl-card-body d-flex align-items-center" style="gap: 12px;">
                    <span class="tpl-ico is-green"><i class="fas fa-coins"></i></span>
                    <div>
                        <div class="text-muted small font-weight-bold">Monthly EMI Deduction</div>
                        <div class="h4 mb-0 font-weight-bold" style="color: var(--tpl-text);">{{ $mySymbol }}{{ $activeLoan ? number_format($activeLoan->monthly_emi, 2) : '0.00' }}</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Loans List --}}
    <div class="tpl-card">
        <div class="tpl-card-head">
            <div class="tpl-card-title"><i class="fas fa-history"></i> Loan Application History</div>
        </div>
        <div class="tpl-card-body">
            @if($loans->isEmpty())
                <div class="tpl-empty">
                    <div class="tpl-empty-ico"><i class="fas fa-hand-holding-usd"></i></div>
                    <div class="tpl-empty-title">You have no loan history.</div>
                    <div class="tpl-empty-sub">Apply above for a short-term advance or salary loan.</div>
                </div>
            @else
            <div class="table-responsive">
                <table class="table tpl-table mb-0" style="width:100%">
                    <thead>
                        <tr>
                            <th>Application Date</th>
                            <th>Requested Amount</th>
                            <th>Duration</th>
                            <th>Monthly EMI</th>
                            <th>Remaining Balance</th>
                            <th>Status</th>
                            <th class="text-center">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($loans as $loan)
                            <tr>
                                <td class="font-weight-bold text-muted">{{ $loan->created_at->format('d M, Y') }}</td>
                                <td><strong>{{ $mySymbol }}{{ number_format($loan->loan_amount, 2) }}</strong></td>
                                <td>{{ $loan->repayment_term_months }} Months</td>
                                <td>{{ $mySymbol }}{{ number_format($loan->monthly_emi, 2) }}</td>
                                <td>
                                    <span class="text-danger font-weight-bold">
                                        {{ $mySymbol }}{{ number_format($loan->remaining_balance, 2) }}
                                    </span>
                                </td>
                                <td>
                                    @if($loan->status === 'pending')
                                        <span class="tpl-chip is-amber">Pending Approval</span>
                                    @elseif($loan->status === 'approved' || $loan->status === 'active')
                                        <span class="tpl-chip is-green">Active</span>
                                    @elseif($loan->status === 'rejected')
                                        <span class="tpl-chip is-red">Rejected</span>
                                    @elseif($loan->status === 'fully_paid')
                                        <span class="tpl-chip is-blue">Fully Repaid</span>
                                    @endif
                                </td>
                                <td class="text-center">
                                    <button class="btn btn-sm tpl-btn-ghost" data-toggle="collapse" data-target="#repay-schedule-{{ $loan->id }}">
                                        <i class="fas fa-calendar-alt mr-1"></i> View Schedule
                                    </button>
                                </td>
                            </tr>
                            {{-- Collapse Repayment Details --}}
                            <tr class="collapse" id="repay-schedule-{{ $loan->id }}" style="background: var(--tpl-bg-soft);">
                                <td colspan="7" class="p-4">
                                    <h5 class="font-weight-bold mb-3" style="color: var(--tpl-text);"><i class="fas fa-receipt mr-2" style="color: var(--tpl-primary);"></i> Repayment Ledger &amp; Schedule</h5>
                                    @if($loan->repayments->isEmpty())
                                        <p class="text-muted mb-0"><i class="fas fa-info-circle mr-2"></i> No repayments recorded yet. EMI deductions will automatically trigger upon monthly salary disbursement.</p>
                                    @else
                                        <div class="table-responsive">
                                            <table class="table table-sm tpl-table mb-0" style="background:#fff;">
                                                <thead>
                                                    <tr>
                                                        <th>Repayment Date</th>
                                                        <th>Amount Deducted</th>
                                                        <th>Method</th>
                                                        <th>Remarks</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    @foreach($loan->repayments as $repayment)
                                                        <tr>
                                                            <td>{{ $repayment->payment_date->format('d M, Y') }}</td>
                                                            <td class="font-weight-bold text-success">{{ $mySymbol }}{{ number_format($repayment->amount_paid, 2) }}</td>
                                                            <td>{{ ucfirst(str_replace('_', ' ', $repayment->payment_method)) }}</td>
                                                            <td>{{ $repayment->remarks }}</td>
                                                        </tr>
                                                    @endforeach
                                                </tbody>
                                            </table>
                                        </div>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @endif
        </div>
    </div>
@stop
