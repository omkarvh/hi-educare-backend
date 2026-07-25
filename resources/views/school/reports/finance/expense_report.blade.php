@extends('adminlte::page')
@section('title', 'Expense Report')
@section('plugins.DateRangePicker', true)

@section('content_header')
<x-reports.quick-menu />
<h3>Expense Report</h3>
@stop

@section('content')
<div class="card card-primary card-outline">
    <div class="card-header">
        <h3 class="card-title">Filter Records</h3>
    </div>
    <div class="card-body">
        <form action="{{ route('school.reports.finance.expense-report') }}" method="GET">
            <input type="hidden" name="filter" value="1">
            <div class="row">
                <div class="col-md-3">
                    @php $defaultDateRange = now()->subDays(29)->format('m/d/Y') . ' - ' . now()->format('m/d/Y'); @endphp
                    <x-adminlte-date-range name="date_range" label="Select Date Range" value="{{ request('date_range', $defaultDateRange) }}" />
                </div>
                <div class="col-md-3">
                    <x-adminlte-select name="expense_head_id" label="Expense Head (Optional)">
                        <option value="">All Expense Heads</option>
                        @foreach($heads as $head)
                        <option value="{{ $head->id }}" {{ request('expense_head_id') == $head->id ? 'selected' : '' }}>{{ $head->name }}</option>
                        @endforeach
                    </x-adminlte-select>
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
                <div class="col-md-3 d-flex align-items-end">
                    <div class="form-group w-100">
                        <button type="submit" class="btn btn-primary btn-block">Generate</button>
                    </div>
                </div>
            </div>
        </form>
    </div>
</div>

@if(isset($reportData))
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h3 class="card-title">Expenses from {{ request('date_range') }}</h3>
        <form action="{{ route('school.reports.finance.export.expense-report') }}" method="POST">
            @csrf
            <input type="hidden" name="date_range" value="{{ request('date_range') }}">
            <input type="hidden" name="expense_head_id" value="{{ request('expense_head_id') }}">
            <input type="hidden" name="bank_account_id" value="{{ request('bank_account_id') }}">
            <button type="submit" class="btn btn-sm btn-default"><i class="fas fa-file-pdf"></i> Export to PDF</button>
        </form>
    </div>
    <div class="card-body">
        <table class="table table-bordered">
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Expense Head</th>
                    <th>Account</th>
                    <th>Details</th>
                    <th class="text-right">Amount</th>
                </tr>
            </thead>
            <tbody>
                @forelse($reportData['expenses'] as $item)
                <tr>
                    <td>{{ $item->date->format('d/m/Y') }}</td>
                    <td>{{ $item->expenseHead->name }}</td>
                    <td>{{ optional($item->schoolBankAccount ?? null)->display_name ?? 'N/A' }}</td>
                    <td>{{ $item->name }}</td>
                    <td class="text-right">{{ config('school.currency_symbol') }}{{ number_format($item->amount, 2) }}</td>
                </tr>
                @empty
                <tr>
                    <td colspan="5" class="text-center">No expenses found for the selected criteria.</td>
                </tr>
                @endforelse
            </tbody>
            <tfoot>
                <tr class="bg-light">
                    <th colspan="4" class="text-right">Total Expense:</th>
                    <th class="text-right">{{ config('school.currency_symbol') }}{{ number_format($reportData['total_expense'], 2) }}</th>
                </tr>
            </tfoot>
        </table>
    </div>
</div>
@endif
@stop