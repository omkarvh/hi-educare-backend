@extends('adminlte::page')
@section('title', 'Income Vs. Expense Report')
@section('plugins.DateRangePicker', true)

@section('content_header')
 <x-reports.quick-menu />
    <h3>Income Vs. Expense Report</h3>
@stop

@section('content')
<div class="card card-primary card-outline">
    <div class="card-header"><h3 class="card-title">Filter Records</h3></div>
    <div class="card-body">
        <form action="{{ route('school.reports.finance.income-vs-expense') }}" method="GET">
            <input type="hidden" name="filter" value="1">
            <div class="row">
                <div class="col-md-4">
                    @php $defaultDateRange = now()->subDays(29)->format('m/d/Y') . ' - ' . now()->format('m/d/Y'); @endphp
                    <x-adminlte-date-range name="date_range" label="Select Date Range" value="{{ request('date_range', $defaultDateRange) }}"/>
                </div>
                <div class="col-md-4">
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
                <div class="col-md-2 d-flex align-items-end">
                    <button type="submit" class="btn btn-primary btn-block">Generate</button>
                </div>
            </div>
        </form>
    </div>
</div>

@if(isset($reportData))
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h3 class="card-title">Summary for {{ request('date_range') }}</h3>
        <form action="{{ route('school.reports.finance.export.income-vs-expense') }}" method="POST">
            @csrf
            <input type="hidden" name="date_range" value="{{ request('date_range') }}">
            <input type="hidden" name="bank_account_id" value="{{ request('bank_account_id') }}">
            <button type="submit" class="btn btn-sm btn-default"><i class="fas fa-file-pdf"></i> Export to PDF</button>
        </form>
    </div>
    <div class="card-body">
        <table class="table table-bordered">
            <tbody>
                <tr>
                    <th>Total Income</th>
                    <td class="text-success font-weight-bold">{{ config('school.currency_symbol') }}{{ number_format($reportData['total_income'], 2) }}</td>
                </tr>
                <tr>
                    <th>Total Expense</th>
                    <td class="text-danger font-weight-bold">{{ config('school.currency_symbol') }}{{ number_format($reportData['total_expense'], 2) }}</td>
                </tr>
                <tr>
                    @php
                        $isProfit = $reportData['profit_or_loss'] >= 0;
                        $textColor = $isProfit ? 'text-success' : 'text-danger';
                        $label = $isProfit ? 'Profit' : 'Loss';
                    @endphp
                    <th class="{{ $textColor }}">{{ $label }}</th>
                    <td class="{{ $textColor }} font-weight-bold">{{ config('school.currency_symbol') }}{{ number_format(abs($reportData['profit_or_loss']), 2) }}</td>
                </tr>
            </tbody>
        </table>
    </div>
</div>
@endif
@stop