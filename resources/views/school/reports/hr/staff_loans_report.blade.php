@extends('adminlte::page')
@section('title', 'Employee Loans Report')

@section('content_header')
    <x-reports.quick-menu />
    <h3>Employee Loans Report</h3>
@stop

@section('content')
<div class="row">
    <div class="col-md-4">
        <div class="info-box bg-gradient-info">
            <span class="info-box-icon"><i class="fas fa-hand-holding-usd"></i></span>
            <div class="info-box-content">
                <span class="info-box-text text-uppercase font-weight-bold">Total Loaned Amount</span>
                <span class="info-box-number" style="font-size: 1.5rem;">{{ config('school.currency_symbol') }}{{ number_format($reportData['total_loaned'], 2) }}</span>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="info-box bg-gradient-danger">
            <span class="info-box-icon"><i class="fas fa-balance-scale"></i></span>
            <div class="info-box-content">
                <span class="info-box-text text-uppercase font-weight-bold">Total Outstanding Balance</span>
                <span class="info-box-number" style="font-size: 1.5rem;">{{ config('school.currency_symbol') }}{{ number_format($reportData['total_outstanding'], 2) }}</span>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="info-box bg-gradient-success">
            <span class="info-box-icon"><i class="fas fa-hand-holding-heart"></i></span>
            <div class="info-box-content">
                <span class="info-box-text text-uppercase font-weight-bold">Total Recovered Amount</span>
                <span class="info-box-number" style="font-size: 1.5rem;">{{ config('school.currency_symbol') }}{{ number_format(max(0, $reportData['total_loaned'] - $reportData['total_outstanding']), 2) }}</span>
            </div>
        </div>
    </div>
</div>

<div class="card card-primary card-outline">
    <div class="card-header"><h3 class="card-title">Filter Records</h3></div>
    <div class="card-body">
        <form action="{{ route('school.reports.hr.staff-loans-report') }}" method="GET">
            <div class="row">
                <div class="col-md-6">
                    <x-adminlte-select name="status" label="Loan Status">
                        <option value="">All Loans</option>
                        <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Active</option>
                        <option value="fully_paid" {{ request('status') === 'fully_paid' ? 'selected' : '' }}>Fully Paid</option>
                    </x-adminlte-select>
                </div>
                <div class="col-md-2 d-flex align-items-end">
                    <div class="form-group w-100">
                        <button type="submit" class="btn btn-primary btn-block"><i class="fas fa-filter mr-1"></i> Filter</button>
                    </div>
                </div>
            </div>
        </form>
    </div>
</div>

<div class="card card-outline card-navy">
    <div class="card-header">
        <h3 class="card-title">Loan Liability & Repayments Register</h3>
    </div>
    <div class="card-body">
        <table class="table table-bordered table-striped table-hover">
            <thead>
                <tr>
                    <th>Staff Name</th>
                    <th>Designation</th>
                    <th class="text-right">Principal</th>
                    <th class="text-right">EMI (Monthly)</th>
                    <th class="text-right">Remaining Balance</th>
                    <th class="text-center">Repayment Progress</th>
                    <th class="text-center">Status</th>
                    <th class="text-center">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($reportData['loans'] as $loan)
                @php
                    $paid = (float) $loan->loan_amount - (float) $loan->remaining_balance;
                    $percent = $loan->loan_amount > 0 ? round(($paid / (float) $loan->loan_amount) * 100) : 0;
                @endphp
                <tr>
                    <td class="align-middle">
                        <strong>{{ $loan->staff->user->name }}</strong><br>
                        <small class="text-muted">Staff ID: {{ $loan->staff->staff_id_card }}</small>
                    </td>
                    <td class="align-middle">{{ $loan->staff->designation }}</td>
                    <td class="align-middle text-right font-weight-bold">{{ config('school.currency_symbol') }}{{ number_format($loan->loan_amount, 2) }}</td>
                    <td class="align-middle text-right">{{ config('school.currency_symbol') }}{{ number_format($loan->monthly_emi, 2) }}</td>
                    <td class="align-middle text-right text-danger font-weight-bold">{{ config('school.currency_symbol') }}{{ number_format($loan->remaining_balance, 2) }}</td>
                    <td class="align-middle text-center">
                        <div class="progress progress-xs">
                            <div class="progress-bar bg-success" style="width: {{ $percent }}%"></div>
                        </div>
                        <small class="font-weight-bold text-success">{{ $percent }}% Paid</small>
                    </td>
                    <td class="align-middle text-center">
                        @if($loan->status === 'active')
                            <span class="badge badge-primary">Active</span>
                        @elseif($loan->status === 'fully_paid')
                            <span class="badge badge-success">Fully Paid</span>
                        @else
                            <span class="badge badge-secondary">{{ ucfirst($loan->status) }}</span>
                        @endif
                    </td>
                    <td class="align-middle text-center">
                        <button type="button" class="btn btn-xs btn-outline-info" data-toggle="modal" data-target="#repaymentsModal-{{ $loan->id }}">
                            <i class="fas fa-list-ul mr-1"></i> Ledger
                        </button>
                    </td>
                </tr>

                <!-- Repayments Modal -->
                <div class="modal fade" id="repaymentsModal-{{ $loan->id }}" tabindex="-1" role="dialog" aria-hidden="true">
                    <div class="modal-dialog modal-lg" role="document">
                        <div class="modal-content border border-info">
                            <div class="modal-header bg-gradient-info text-white">
                                <h5 class="modal-title font-weight-bold"><i class="fas fa-history mr-2"></i> Repayment Ledger: {{ $loan->staff->user->name }}</h5>
                                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                                    <span aria-hidden="true">&times;</span>
                                </button>
                            </div>
                            <div class="modal-body">
                                <div class="row mb-3">
                                    <div class="col-4"><strong>Principal:</strong> {{ config('school.currency_symbol') }}{{ number_format($loan->loan_amount, 2) }}</div>
                                    <div class="col-4"><strong>EMI:</strong> {{ config('school.currency_symbol') }}{{ number_format($loan->monthly_emi, 2) }}</div>
                                    <div class="col-4"><strong>Balance:</strong> <span class="text-danger font-weight-bold">{{ config('school.currency_symbol') }}{{ number_format($loan->remaining_balance, 2) }}</span></div>
                                </div>
                                <table class="table table-sm table-striped">
                                    <thead>
                                        <tr class="bg-light">
                                            <th>Paid Date</th>
                                            <th class="text-right">Amount Paid</th>
                                            <th>Payment Method</th>
                                            <th>Remarks</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse($loan->repayments as $repayment)
                                        <tr>
                                            <td>{{ $repayment->payment_date ? \Carbon\Carbon::parse($repayment->payment_date)->format('d/m/Y') : 'N/A' }}</td>
                                            <td class="text-right font-weight-bold text-success">{{ config('school.currency_symbol') }}{{ number_format($repayment->amount_paid, 2) }}</td>
                                            <td><span class="badge badge-secondary">{{ ucfirst(str_replace('_', ' ', $repayment->payment_method)) }}</span></td>
                                            <td>{{ $repayment->remarks }}</td>
                                        </tr>
                                        @empty
                                        <tr><td colspan="4" class="text-center text-muted">No repayments recorded yet.</td></tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                            </div>
                        </div>
                    </div>
                </div>
                @empty
                <tr><td colspan="8" class="text-center text-muted">No loan records found matching the criteria.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@stop
