@extends('adminlte::page')
@section('title', 'Fee Collection Report')
@section('plugins.DateRangePicker', true)
@section('content_header')
<x-reports.quick-menu />
<h3>Fee Collection Report</h3>
@stop
@section('content')
<div class="card card-primary card-outline">
    <div class="card-header">
        <h3 class="card-title">Filter Records</h3>
    </div>
    <div class="card-body">
        <form id="filter-form" action="{{ route('school.reports.finance.daily-collection') }}" method="GET">
            <input type="hidden" name="filter" value="1">
            <div class="row">
                <div class="col-md-3">
                    <div class="form-group">
                        <label for="report_type">Report Type</label>
                        <select name="report_type" id="report_type" class="form-control">
                            <option value="daily" {{ $reportType == 'daily' ? 'selected' : '' }}>Daily Report</option>
                            <option value="date_range" {{ $reportType == 'date_range' ? 'selected' : '' }}>Date Range Report</option>
                            <option value="fee_group" {{ $reportType == 'fee_group' ? 'selected' : '' }}>Fee Group Wise Report</option>
                        </select>
                    </div>
                </div>
                <div class="col-md-3" id="date-filter">
                    @php $config = ["singleDatePicker" => true, "showDropdowns" => true, "autoApply" => true, "locale" => ["format" => "MM/DD/YYYY"]]; @endphp
                    <x-adminlte-date-range name="date" label="Select Date" :config="$config" value="{{ request('date', now()->format('m/d/Y')) }}" />
                </div>
                <div class="col-md-3" id="date-range-filter">
                    @php $config = ["showDropdowns" => true, "autoApply" => true, "locale" => ["format" => "MM/DD/YYYY"]]; @endphp
                    <x-adminlte-date-range name="date_range" label="Select Date Range" :config="$config" value="{{ request('date_range', now()->subDays(7)->format('m/d/Y') . ' - ' . now()->format('m/d/Y')) }}" />
                </div>
                <div class="col-md-3" id="fee-group-filter">
                    <div class="form-group">
                        <label for="fee_group_id">Fee Group</label>
                        <select name="fee_group_id" id="fee_group_id" class="form-control">
                            <option value="">Select Fee Group</option>
                            @foreach($feeGroups as $group)
                            <option value="{{ $group->id }}" {{ request('fee_group_id') == $group->id ? 'selected' : '' }}>{{ $group->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="form-group">
                        <label>Bank Account (Optional)</label>
                        <select name="bank_account_id" class="form-control">
                            <option value="">-- All Accounts --</option>
                            @foreach($bankAccounts as $acc)
                            <option value="{{ $acc->id }}" {{ request('bank_account_id') == $acc->id ? 'selected' : '' }}>
                                {{ $acc->display_name }} ({{ ucfirst($acc->account_type) }})
                            </option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="col-md-3 align-self-end">
                    <div class="form-group">
                        <button type="submit" class="btn btn-primary border-0 shadow-sm w-100"><i class="fas fa-layer-group"></i> Generate Report</button>
                    </div>
                </div>
            </div>
        </form>
    </div>
</div>

@if(isset($reportData))
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h3 class="card-title">{{ $reportTitle }}</h3>
        <div class="d-flex" style="gap: 10px;">
            <form action="{{ route('school.reports.finance.export.tally-daily-collection') }}" method="POST">
                @csrf
                <input type="hidden" name="report_type" value="{{ request('report_type') }}">
                <input type="hidden" name="date" value="{{ request('date') }}">
                <input type="hidden" name="date_range" value="{{ request('date_range') }}">
                <input type="hidden" name="fee_group_id" value="{{ request('fee_group_id') }}">
                <input type="hidden" name="bank_account_id" value="{{ request('bank_account_id') }}">
                <button type="submit" class="btn btn-sm btn-success bg-teal"><i class="fas fa-file-code"></i> Tally XML Export</button>
            </form>
            <form action="{{ route('school.reports.finance.export-excel.daily-collection') }}" method="POST">
                @csrf
                <input type="hidden" name="report_type" value="{{ request('report_type') }}">
                <input type="hidden" name="date" value="{{ request('date') }}">
                <input type="hidden" name="date_range" value="{{ request('date_range') }}">
                <input type="hidden" name="fee_group_id" value="{{ request('fee_group_id') }}">
                <input type="hidden" name="bank_account_id" value="{{ request('bank_account_id') }}">
                <button type="submit" class="btn btn-sm btn-success"><i class="fas fa-file-excel"></i> Export Excel</button>
            </form>
            <form action="{{ route('school.reports.finance.export.daily-collection') }}" method="POST" target="_blank">
                @csrf
                <input type="hidden" name="report_type" value="{{ request('report_type') }}">
                <input type="hidden" name="date" value="{{ request('date') }}">
                <input type="hidden" name="date_range" value="{{ request('date_range') }}">
                <input type="hidden" name="fee_group_id" value="{{ request('fee_group_id') }}">
                <input type="hidden" name="bank_account_id" value="{{ request('bank_account_id') }}">
                <button type="submit" class="btn btn-sm btn-default"><i class="fas fa-file-pdf"></i> Export to PDF</button>
            </form>
        </div>
    </div>
    <div class="card-body">
        @if($reportData['collections']->isNotEmpty())
        <table class="table table-bordered table-striped">
            <thead>
                <tr>
                    <th>Receipt #</th>
                    <th>Student Name</th>
                    <th>@term('class')</th>
                    <th>Fee Group</th>
                    <th>Mode</th>
                    <th>Account</th>
                    <th>Collected By</th>
                    <th class="text-right">Amount</th>
                </tr>
            </thead>
            <tbody>
                @foreach($reportData['collections'] as $deposit)
                <tr>
                    <td>{{ $deposit->receipt_no }}</td>
                    <td>{{ $deposit->studentFee->student->fullName ?? 'N/A' }}</td>
                    <td>
                        @php $currentSession = $deposit->studentFee?->student?->sessions?->first(); @endphp
                        @if($currentSession) {{ $currentSession->schoolClass->name ?? '' }} ({{ $currentSession->section->name ?? '' }}) @endif
                    </td>
                    <td>{{ $deposit->studentFee->feeGroup->name ?? 'N/A' }}</td>
                    <td>{{ $deposit->payment_mode }}</td>
                    <td>
                        @if($deposit->schoolBankAccount)
                        {{ $deposit->schoolBankAccount->account_name }}
                        @else
                        <span class="text-muted">-</span>
                        @endif
                    </td>
                    <td>
                        @if($deposit->collectedBy)
                        <span class="badge badge-info">{{ $deposit->collectedBy->name }}</span>
                        @else
                        <span class="text-muted">-</span>
                        @endif
                    </td>
                    <td class="text-right">{{ config('school.currency_symbol') }}{{ number_format($deposit->amount, 2) }}</td>
                </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr class="bg-light">
                    <th colspan="7" class="text-right">Total Collection:</th>
                    <th class="text-right">{{ config('school.currency_symbol') }}{{ number_format($reportData['total_collection'], 2) }}</th>
                </tr>
            </tfoot>
        </table>
        @else
        <div class="alert alert-warning">No fee collections found for the selected criteria.</div>
        @endif
    </div>
</div>

{{-- ============================================================ --}}
{{-- COLLECTOR-WISE COLLECTION SUMMARY                              --}}
{{-- ============================================================ --}}
@if($reportData['collections']->isNotEmpty())
@php
    $collectorGroups = $reportData['collections']->groupBy(function ($d) {
        return $d->collected_by_user_id ?? 0;
    });
@endphp
<div class="card card-outline card-primary">
    <div class="card-header">
        <h3 class="card-title"><i class="fas fa-user-shield mr-2"></i>Collector-wise Summary</h3>
    </div>
    <div class="card-body p-0">
        <table class="table table-bordered table-sm mb-0">
            <thead class="thead-dark">
                <tr>
                    <th>Collector</th>
                    <th class="text-center">Receipts</th>
                    <th class="text-right">Cash</th>
                    <th class="text-right">Card / POS</th>
                    <th class="text-right">Online / Bank</th>
                    <th class="text-right">Wallet</th>
                    <th class="text-right">Other</th>
                    <th class="text-right"><strong>Total</strong></th>
                </tr>
            </thead>
            <tbody>
                @foreach($collectorGroups as $userId => $deposits)
                @php
                    $collectorName = $deposits->first()->collectedBy?->name ?? 'System / Online';
                    $cashTotal = $deposits->where('payment_mode', 'Cash')->sum('amount');
                    $cardTotal = $deposits->filter(fn($d) => str_contains(strtolower($d->payment_mode ?? ''), 'card') || str_contains(strtolower($d->payment_mode ?? ''), 'pos'))->sum('amount');
                    $onlineTotal = $deposits->filter(fn($d) => str_contains(strtolower($d->payment_mode ?? ''), 'online') || str_contains(strtolower($d->payment_mode ?? ''), 'bank') || str_contains(strtolower($d->payment_mode ?? ''), 'neft') || str_contains(strtolower($d->payment_mode ?? ''), 'upi'))->sum('amount');
                    $walletTotal = $deposits->filter(fn($d) => str_contains(strtolower($d->payment_mode ?? ''), 'wallet'))->sum('amount');
                    $otherTotal = $deposits->sum('amount') - $cashTotal - $cardTotal - $onlineTotal - $walletTotal;
                    $grandTotal = $deposits->sum('amount');
                @endphp
                <tr>
                    <td>
                        <i class="fas fa-user-circle text-primary mr-1"></i>
                        <strong>{{ $collectorName }}</strong>
                    </td>
                    <td class="text-center">
                        <span class="badge badge-pill badge-primary">{{ $deposits->count() }}</span>
                    </td>
                    <td class="text-right">{{ $cashTotal > 0 ? config('school.currency_symbol') . number_format($cashTotal, 2) : '-' }}</td>
                    <td class="text-right">{{ $cardTotal > 0 ? config('school.currency_symbol') . number_format($cardTotal, 2) : '-' }}</td>
                    <td class="text-right">{{ $onlineTotal > 0 ? config('school.currency_symbol') . number_format($onlineTotal, 2) : '-' }}</td>
                    <td class="text-right">{{ $walletTotal > 0 ? config('school.currency_symbol') . number_format($walletTotal, 2) : '-' }}</td>
                    <td class="text-right">{{ $otherTotal > 0 ? config('school.currency_symbol') . number_format($otherTotal, 2) : '-' }}</td>
                    <td class="text-right"><strong>{{ config('school.currency_symbol') }}{{ number_format($grandTotal, 2) }}</strong></td>
                </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr class="bg-light">
                    <th>Grand Total</th>
                    <th class="text-center">{{ $reportData['collections']->count() }}</th>
                    @php
                        $allCash = $reportData['collections']->where('payment_mode', 'Cash')->sum('amount');
                        $allCard = $reportData['collections']->filter(fn($d) => str_contains(strtolower($d->payment_mode ?? ''), 'card') || str_contains(strtolower($d->payment_mode ?? ''), 'pos'))->sum('amount');
                        $allOnline = $reportData['collections']->filter(fn($d) => str_contains(strtolower($d->payment_mode ?? ''), 'online') || str_contains(strtolower($d->payment_mode ?? ''), 'bank') || str_contains(strtolower($d->payment_mode ?? ''), 'neft') || str_contains(strtolower($d->payment_mode ?? ''), 'upi'))->sum('amount');
                        $allWallet = $reportData['collections']->filter(fn($d) => str_contains(strtolower($d->payment_mode ?? ''), 'wallet'))->sum('amount');
                        $allOther = $reportData['total_collection'] - $allCash - $allCard - $allOnline - $allWallet;
                    @endphp
                    <th class="text-right">{{ $allCash > 0 ? config('school.currency_symbol') . number_format($allCash, 2) : '-' }}</th>
                    <th class="text-right">{{ $allCard > 0 ? config('school.currency_symbol') . number_format($allCard, 2) : '-' }}</th>
                    <th class="text-right">{{ $allOnline > 0 ? config('school.currency_symbol') . number_format($allOnline, 2) : '-' }}</th>
                    <th class="text-right">{{ $allWallet > 0 ? config('school.currency_symbol') . number_format($allWallet, 2) : '-' }}</th>
                    <th class="text-right">{{ $allOther > 0 ? config('school.currency_symbol') . number_format($allOther, 2) : '-' }}</th>
                    <th class="text-right"><strong>{{ config('school.currency_symbol') }}{{ number_format($reportData['total_collection'], 2) }}</strong></th>
                </tr>
            </tfoot>
        </table>
    </div>
</div>

{{-- ============================================================ --}}
{{-- ACCOUNT-WISE COLLECTION SUMMARY                                --}}
{{-- ============================================================ --}}
@php
    $accountGroups = $reportData['collections']->groupBy(function ($d) {
        return $d->school_bank_account_id ?? 0;
    });
@endphp
<div class="card card-outline card-success">
    <div class="card-header">
        <h3 class="card-title"><i class="fas fa-university mr-2"></i>Account-wise Summary</h3>
    </div>
    <div class="card-body p-0">
        <table class="table table-bordered table-sm mb-0">
            <thead class="thead-dark">
                <tr>
                    <th>Account</th>
                    <th class="text-center">Receipts</th>
                    <th class="text-right">Cash</th>
                    <th class="text-right">Card / POS</th>
                    <th class="text-right">Online / Bank</th>
                    <th class="text-right">Wallet</th>
                    <th class="text-right">Other</th>
                    <th class="text-right"><strong>Total</strong></th>
                </tr>
            </thead>
            <tbody>
                @foreach($accountGroups as $accountId => $deposits)
                @php
                    $accountName = $deposits->first()->schoolBankAccount?->account_name ?? 'No Account (Wallet/Direct)';
                    $accountType = $deposits->first()->schoolBankAccount?->account_type ?? '';
                    $cashTotal = $deposits->where('payment_mode', 'Cash')->sum('amount');
                    $cardTotal = $deposits->filter(fn($d) => str_contains(strtolower($d->payment_mode ?? ''), 'card') || str_contains(strtolower($d->payment_mode ?? ''), 'pos'))->sum('amount');
                    $onlineTotal = $deposits->filter(fn($d) => str_contains(strtolower($d->payment_mode ?? ''), 'online') || str_contains(strtolower($d->payment_mode ?? ''), 'bank') || str_contains(strtolower($d->payment_mode ?? ''), 'neft') || str_contains(strtolower($d->payment_mode ?? ''), 'upi'))->sum('amount');
                    $walletTotal = $deposits->filter(fn($d) => str_contains(strtolower($d->payment_mode ?? ''), 'wallet'))->sum('amount');
                    $otherTotal = $deposits->sum('amount') - $cashTotal - $cardTotal - $onlineTotal - $walletTotal;
                    $grandTotal = $deposits->sum('amount');
                @endphp
                <tr>
                    <td>
                        <i class="fas fa-university text-success mr-1"></i>
                        <strong>{{ $accountName }}</strong>
                        @if($accountType)
                        <small class="text-muted ml-1">({{ ucfirst($accountType) }})</small>
                        @endif
                    </td>
                    <td class="text-center">
                        <span class="badge badge-pill badge-success">{{ $deposits->count() }}</span>
                    </td>
                    <td class="text-right">{{ $cashTotal > 0 ? config('school.currency_symbol') . number_format($cashTotal, 2) : '-' }}</td>
                    <td class="text-right">{{ $cardTotal > 0 ? config('school.currency_symbol') . number_format($cardTotal, 2) : '-' }}</td>
                    <td class="text-right">{{ $onlineTotal > 0 ? config('school.currency_symbol') . number_format($onlineTotal, 2) : '-' }}</td>
                    <td class="text-right">{{ $walletTotal > 0 ? config('school.currency_symbol') . number_format($walletTotal, 2) : '-' }}</td>
                    <td class="text-right">{{ $otherTotal > 0 ? config('school.currency_symbol') . number_format($otherTotal, 2) : '-' }}</td>
                    <td class="text-right"><strong>{{ config('school.currency_symbol') }}{{ number_format($grandTotal, 2) }}</strong></td>
                </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr class="bg-light">
                    <th>Grand Total</th>
                    <th class="text-center">{{ $reportData['collections']->count() }}</th>
                    <th class="text-right">{{ $allCash > 0 ? config('school.currency_symbol') . number_format($allCash, 2) : '-' }}</th>
                    <th class="text-right">{{ $allCard > 0 ? config('school.currency_symbol') . number_format($allCard, 2) : '-' }}</th>
                    <th class="text-right">{{ $allOnline > 0 ? config('school.currency_symbol') . number_format($allOnline, 2) : '-' }}</th>
                    <th class="text-right">{{ $allWallet > 0 ? config('school.currency_symbol') . number_format($allWallet, 2) : '-' }}</th>
                    <th class="text-right">{{ $allOther > 0 ? config('school.currency_symbol') . number_format($allOther, 2) : '-' }}</th>
                    <th class="text-right"><strong>{{ config('school.currency_symbol') }}{{ number_format($reportData['total_collection'], 2) }}</strong></th>
                </tr>
            </tfoot>
        </table>
    </div>
</div>

{{-- ============================================================ --}}
{{-- PAYMENT MODE SUMMARY (Quick Overview)                          --}}
{{-- ============================================================ --}}
<div class="card card-outline card-warning">
    <div class="card-header">
        <h3 class="card-title"><i class="fas fa-credit-card mr-2"></i>Payment Mode Summary</h3>
    </div>
    <div class="card-body p-0">
        <table class="table table-bordered table-sm mb-0">
            <thead class="thead-dark">
                <tr>
                    <th>Payment Mode</th>
                    <th class="text-center">Receipts</th>
                    <th class="text-right">Amount</th>
                    <th class="text-right">% of Total</th>
                </tr>
            </thead>
            <tbody>
                @php
                    $modeGroups = $reportData['collections']->groupBy('payment_mode');
                @endphp
                @foreach($modeGroups as $mode => $deposits)
                @php
                    $modeTotal = $deposits->sum('amount');
                    $percentage = $reportData['total_collection'] > 0 ? ($modeTotal / $reportData['total_collection']) * 100 : 0;
                @endphp
                <tr>
                    <td>
                        <i class="fas fa-{{ strtolower($mode) === 'cash' ? 'money-bill-wave text-success' : (str_contains(strtolower($mode), 'card') || str_contains(strtolower($mode), 'pos') ? 'credit-card text-info' : (str_contains(strtolower($mode), 'wallet') ? 'wallet text-warning' : 'exchange-alt text-primary')) }} mr-1"></i>
                        {{ $mode ?? 'Unknown' }}
                    </td>
                    <td class="text-center">
                        <span class="badge badge-pill badge-secondary">{{ $deposits->count() }}</span>
                    </td>
                    <td class="text-right">{{ config('school.currency_symbol') }}{{ number_format($modeTotal, 2) }}</td>
                    <td class="text-right">
                        <div class="d-flex align-items-center justify-content-end">
                            <div class="progress mr-2" style="width: 80px; height: 8px;">
                                <div class="progress-bar bg-primary" style="width: {{ $percentage }}%"></div>
                            </div>
                            <span>{{ number_format($percentage, 1) }}%</span>
                        </div>
                    </td>
                </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr class="bg-light">
                    <th>Total</th>
                    <th class="text-center">{{ $reportData['collections']->count() }}</th>
                    <th class="text-right"><strong>{{ config('school.currency_symbol') }}{{ number_format($reportData['total_collection'], 2) }}</strong></th>
                    <th class="text-right">100%</th>
                </tr>
            </tfoot>
        </table>
    </div>
</div>
@endif

@endif
@stop

@section('js')
<script>
    $(document).ready(function() {
        function toggleFilters() {
            var reportType = $('#report_type').val();

            // Hide all optional filters first
            $('#date-filter').hide();
            $('#date-range-filter').hide();
            $('#fee-group-filter').hide();

            // Show filters based on selection
            if (reportType === 'daily') {
                $('#date-filter').show();
            } else if (reportType === 'date_range') {
                $('#date-range-filter').show();
            } else if (reportType === 'fee_group') {
                $('#date-range-filter').show();
                $('#fee-group-filter').show();
            }
        }

        // Run on page load
        toggleFilters();

        // Run when report type is changed
        $('#report_type').on('change', function() {
            toggleFilters();
        });
    });
</script>
@stop