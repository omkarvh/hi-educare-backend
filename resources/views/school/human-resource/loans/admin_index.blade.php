@extends('adminlte::page')

@section('title', 'Manage Staff Loans & Advances')

@section('content_header')@stop

@section('css')
<style>
    .loan-tabs { border-bottom: 1px solid var(--tpl-border); padding: 6px 16px 0; }
    .loan-tabs .nav-link {
        border: none;
        color: var(--tpl-text-3);
        font-weight: 600;
        padding: 10px 14px;
        border-bottom: 2px solid transparent;
        border-radius: 0;
        background: transparent;
    }
    .loan-tabs .nav-link:hover { color: var(--tpl-primary); }
    .loan-tabs .nav-link.active { color: var(--tpl-primary); border-bottom-color: var(--tpl-primary); background: transparent; }
    .loan-approve {
        background: var(--tpl-primary-soft);
        border: 1px solid var(--tpl-primary-border);
        color: var(--tpl-primary);
        font-weight: 600;
        border-radius: var(--tpl-radius-sm);
    }
    .loan-approve:hover { background: var(--tpl-primary); color: #fff; }
    .loan-reject {
        background: #fff;
        border: 1px solid #fecaca;
        color: #dc2626;
        font-weight: 600;
        border-radius: var(--tpl-radius-sm);
    }
    .loan-reject:hover { background: #fef2f2; color: #b91c1c; }
</style>
@stop

@section('content')
    @include('school.human-resource.partials.header', ['activeTab' => 'loans'])
    @include('school.partials._alerts')

    <div class="tpl-card">
        <ul class="nav loan-tabs" id="custom-tabs-three-tab" role="tablist">
            <li class="nav-item">
                <a class="nav-link active" id="pending-tab" data-toggle="pill" href="#pending-loans" role="tab" aria-controls="pending-loans" aria-selected="true">
                    <i class="fas fa-hourglass-half mr-1"></i> Pending Reviews
                    <span class="tpl-chip is-amber ml-1">{{ $loans->where('status', 'pending')->count() }}</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" id="active-tab" data-toggle="pill" href="#active-loans" role="tab" aria-controls="active-loans" aria-selected="false">
                    <i class="fas fa-check-circle mr-1"></i> Active Loans
                    <span class="tpl-chip is-green ml-1">{{ $loans->where('status', 'active')->count() }}</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" id="history-tab" data-toggle="pill" href="#history-loans" role="tab" aria-controls="history-loans" aria-selected="false">
                    <i class="fas fa-history mr-1"></i> All Records
                    <span class="tpl-chip is-muted ml-1">{{ $loans->count() }}</span>
                </a>
            </li>
        </ul>

        <div class="tpl-card-body">
            <div class="tab-content" id="custom-tabs-three-tabContent">

                {{-- 1. Pending Reviews Tab --}}
                <div class="tab-pane fade show active" id="pending-loans" role="tabpanel" aria-labelledby="pending-tab">
                    @if($loans->where('status', 'pending')->isEmpty())
                        <div class="tpl-empty">
                <div class="tpl-empty-ico"><i class="fas fa-check-double"></i></div>
                <div class="tpl-empty-title">Excellent! No pending loan reviews left.</div>
                        </div>
                    @else
                    <div class="table-responsive">
                        <table class="table tpl-table mb-0" style="width:100%">
                            <thead>
                                <tr>
                                    <th>Employee</th>
                                    <th>Basic Salary</th>
                                    <th>Loan Requested</th>
                                    <th>Term</th>
                                    <th>Est. EMI</th>
                                    <th>Application Reason</th>
                                    <th class="text-center">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($loans->where('status', 'pending') as $loan)
                                    <tr>
                                        <td class="font-weight-bold">
                                            {{ $loan->staff->user->name }}
                                            <small class="d-block text-muted">{{ $loan->staff->designation }} | ID: {{ $loan->staff->staff_id_card ?? 'N/A' }}</small>
                                        </td>
                                        <td>{{ school_currency_symbol($loan->staff->school ?? null) }}{{ number_format(optional($loan->staff->salary)->basic_salary ?? 0.00, 2) }}</td>
                                        <td class="font-weight-bold" style="color: var(--tpl-primary);">{{ school_currency_symbol($loan->staff->school ?? null) }}{{ number_format($loan->loan_amount, 2) }}</td>
                                        <td>{{ $loan->repayment_term_months }} Months</td>
                                        <td>
                                            @php
                                                $basic = optional($loan->staff->salary)->basic_salary ?? 1;
                                                $ratio = ($loan->monthly_emi / $basic) * 100;
                                            @endphp
                                            <strong>{{ school_currency_symbol($loan->staff->school ?? null) }}{{ number_format($loan->monthly_emi, 2) }}</strong>
                                            <span class="tpl-chip {{ $ratio > 50 ? 'is-red' : 'is-green' }} ml-1">{{ round($ratio) }}% of Basic</span>
                                        </td>
                                        <td class="text-muted" style="max-width: 250px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">{{ $loan->reason }}</td>
                                        <td class="text-center text-nowrap">
                                            <form action="{{ route('school.loans.approve', $loan->id) }}" method="POST" class="d-inline">
                                                @csrf
                                                <button type="submit" class="btn btn-sm loan-approve mr-1" onclick="return confirm('Confirm loan disbursement for this staff member?')">
                                                    <i class="fas fa-check mr-1"></i> Approve
                                                </button>
                                            </form>
                                            <form action="{{ route('school.loans.reject', $loan->id) }}" method="POST" class="d-inline">
                                                @csrf
                                                <button type="submit" class="btn btn-sm loan-reject" onclick="return confirm('Reject this loan application?')">
                                                    <i class="fas fa-times mr-1"></i> Reject
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    @endif
                </div>

                {{-- 2. Active Loans Tab --}}
                <div class="tab-pane fade" id="active-loans" role="tabpanel" aria-labelledby="active-tab">
                    @if($loans->where('status', 'active')->isEmpty())
                        <div class="tpl-empty">
                <div class="tpl-empty-ico"><i class="fas fa-piggy-bank"></i></div>
                <div class="tpl-empty-title">No active staff loans found currently.</div>
                        </div>
                    @else
                    <div class="table-responsive">
                        <table class="table tpl-table mb-0" style="width:100%">
                            <thead>
                                <tr>
                                    <th>Employee</th>
                                    <th>Loan Amount</th>
                                    <th>Repaid</th>
                                    <th>Remaining Balance</th>
                                    <th>Monthly EMI</th>
                                    <th>Disbursed Date</th>
                                    <th class="text-center">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($loans->where('status', 'active') as $loan)
                                    <tr>
                                        <td class="font-weight-bold">
                                            {{ $loan->staff->user->name }}
                                            <small class="d-block text-muted">{{ $loan->staff->designation }} | ID: {{ $loan->staff->staff_id_card ?? 'N/A' }}</small>
                                        </td>
                                        <td>{{ school_currency_symbol($loan->staff->school ?? null) }}{{ number_format($loan->loan_amount, 2) }}</td>
                                        <td class="text-success font-weight-bold">
                                            {{ school_currency_symbol($loan->staff->school ?? null) }}{{ number_format($loan->loan_amount - $loan->remaining_balance, 2) }}
                                        </td>
                                        <td class="text-danger font-weight-bold">{{ school_currency_symbol($loan->staff->school ?? null) }}{{ number_format($loan->remaining_balance, 2) }}</td>
                                        <td>{{ school_currency_symbol($loan->staff->school ?? null) }}{{ number_format($loan->monthly_emi, 2) }}</td>
                                        <td>{{ $loan->disbursed_at ? $loan->disbursed_at->format('d M, Y') : 'N/A' }}</td>
                                        <td class="text-center text-nowrap">
                                            <button class="btn btn-sm tpl-btn-ghost mr-1" data-toggle="collapse" data-target="#schedule-{{ $loan->id }}">
                                                <i class="fas fa-list-ol mr-1"></i> Ledger
                                            </button>
                                            <button class="btn btn-sm tpl-btn-ghost" data-toggle="modal" data-target="#foreclose-modal-{{ $loan->id }}">
                                                <i class="fas fa-hand-holding-usd mr-1"></i> Foreclose / Pay
                                            </button>
                                        </td>
                                    </tr>

                                    {{-- Ledger Collapse --}}
                                    <tr class="collapse" id="schedule-{{ $loan->id }}" style="background: var(--tpl-bg-soft);">
                                        <td colspan="7" class="p-4">
                                            <h5 class="font-weight-bold mb-3" style="color: var(--tpl-text);"><i class="fas fa-receipt mr-2" style="color: var(--tpl-primary);"></i> Repayment Ledger</h5>
                                            @if($loan->repayments->isEmpty())
                                                <p class="text-muted mb-0"><i class="fas fa-info-circle mr-2"></i> No payments recorded yet. EMI deductions will automatically trigger upon monthly salary disbursement.</p>
                                            @else
                                                <div class="table-responsive">
                                                    <table class="table table-sm tpl-table mb-0" style="background:#fff;">
                                                        <thead>
                                                            <tr>
                                                                <th>Repayment Date</th>
                                                                <th>Amount Paid</th>
                                                                <th>Method</th>
                                                                <th>Remarks</th>
                                                            </tr>
                                                        </thead>
                                                        <tbody>
                                                            @foreach($loan->repayments as $repayment)
                                                                <tr>
                                                                    <td>{{ $repayment->payment_date->format('d M, Y') }}</td>
                                                                    <td class="font-weight-bold text-success">{{ school_currency_symbol($loan->staff->school ?? null) }}{{ number_format($repayment->amount_paid, 2) }}</td>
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

                                    {{-- Foreclose / Manual Payment Modal --}}
                                    <div class="modal fade" id="foreclose-modal-{{ $loan->id }}" tabindex="-1" role="dialog" aria-hidden="true">
                                        <div class="modal-dialog modal-dialog-centered" role="document">
                                            <div class="modal-content">
                                                <div class="modal-header tpl-modal-head">
                                                    <h5 class="modal-title"><i class="fas fa-money-bill-wave mr-2"></i> Record Manual Repayment</h5>
                                                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                                        <span aria-hidden="true">&times;</span>
                                                    </button>
                                                </div>
                                                <form action="{{ route('school.loans.foreclose', $loan->id) }}" method="POST">
                                                    @csrf
                                                    <div class="modal-body tpl-form">
                                                        <div class="tpl-banner mb-3" style="font-size:0.85rem;">
                                                            Use this to capture out-of-band manual repayments (e.g. employee paid cash or bank transfer to early foreclosure).
                                                        </div>

                                                        <div class="form-group">
                                                            <label class="font-weight-bold">Outstanding Balance</label>
                                                            <p class="h4 font-weight-bold text-danger">{{ school_currency_symbol($loan->staff->school ?? null) }}{{ number_format($loan->remaining_balance, 2) }}</p>
                                                        </div>

                                                        <div class="form-group">
                                                            <label for="amount_paid" class="font-weight-bold">Amount Paid (<span class="currency-symbol">{{ school_currency_symbol($loan->staff->school ?? null) }}</span>)</label>
                                                            <input type="number" step="0.01" name="amount_paid" class="form-control" max="{{ $loan->remaining_balance }}" value="{{ $loan->remaining_balance }}" required>
                                                        </div>

                                                        <div class="form-group">
                                                            <label for="payment_method" class="font-weight-bold">Payment Method</label>
                                                            <select name="payment_method" class="form-control" required>
                                                                <option value="cash">Cash</option>
                                                                <option value="bank_transfer">Bank Transfer</option>
                                                            </select>
                                                        </div>

                                                        <div class="form-group">
                                                            <label for="remarks" class="font-weight-bold">Remarks</label>
                                                            <textarea name="remarks" rows="2" class="form-control" placeholder="Optional comments..."></textarea>
                                                        </div>
                                                    </div>
                                                    <div class="modal-footer">
                                                        <button type="button" class="btn tpl-btn-ghost" data-dismiss="modal">Close</button>
                                                        <button type="submit" class="btn tpl-btn-primary">Submit Repayment</button>
                                                    </div>
                                                </form>
                                            </div>
                                        </div>
                                    </div>

                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    @endif
                </div>

                {{-- 3. All Records Tab --}}
                <div class="tab-pane fade" id="history-loans" role="tabpanel" aria-labelledby="history-tab">
                    @if($loans->isEmpty())
                        <div class="tpl-empty">
                <div class="tpl-empty-ico"><i class="fas fa-history"></i></div>
                <div class="tpl-empty-title">No records found.</div>
                        </div>
                    @else
                    <div class="table-responsive">
                        <table class="table tpl-table mb-0" style="width:100%">
                            <thead>
                                <tr>
                                    <th>Date Applied</th>
                                    <th>Employee</th>
                                    <th>Loan Amount</th>
                                    <th>Remaining Balance</th>
                                    <th>EMI</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($loans as $loan)
                                    <tr>
                                        <td class="font-weight-bold text-muted">{{ $loan->created_at->format('d M, Y') }}</td>
                                        <td class="font-weight-bold">
                                            {{ $loan->staff->user->name }}
                                            <small class="d-block text-muted">{{ $loan->staff->designation }}</small>
                                        </td>
                                        <td>{{ school_currency_symbol($loan->staff->school ?? null) }}{{ number_format($loan->loan_amount, 2) }}</td>
                                        <td class="text-danger font-weight-bold">{{ school_currency_symbol($loan->staff->school ?? null) }}{{ number_format($loan->remaining_balance, 2) }}</td>
                                        <td>{{ school_currency_symbol($loan->staff->school ?? null) }}{{ number_format($loan->monthly_emi, 2) }}</td>
                                        <td>
                                            @if($loan->status === 'pending')
                                                <span class="tpl-chip is-amber">Pending Review</span>
                                            @elseif($loan->status === 'approved' || $loan->status === 'active')
                                                <span class="tpl-chip is-green">Active</span>
                                            @elseif($loan->status === 'rejected')
                                                <span class="tpl-chip is-red">Rejected</span>
                                            @elseif($loan->status === 'fully_paid')
                                                <span class="tpl-chip is-blue">Fully Paid</span>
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
        </div>
    </div>
@stop
