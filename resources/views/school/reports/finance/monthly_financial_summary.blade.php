@extends('adminlte::page')
@section('title', 'Monthly Financial Summary')

@section('content_header')
<x-reports.quick-menu />
<h3>Monthly Financial Summary</h3>
@stop

@section('content')
<div class="card card-primary card-outline">
    <div class="card-header">
        <h3 class="card-title">Filter Records</h3>
    </div>
    <div class="card-body">
        <form action="{{ route('school.reports.finance.monthly-financial-summary') }}" method="GET">
            <input type="hidden" name="filter" value="1">
            <div class="row">
                <div class="col-md-4">
                    <x-adminlte-select name="academic_session_id" label="Select Academic Session">
                        @foreach($sessions as $session)
                        <option value="{{ $session->id }}" {{ request('academic_session_id', $current_session?->id) == $session->id ? 'selected' : '' }}>
                            {{ $session->name }}
                        </option>
                        @endforeach
                    </x-adminlte-select>
                </div>
                <div class="col-md-2 d-flex align-items-end">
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
        <h3 class="card-title">Financial Summary for Session: {{ $reportData['session_name'] }}</h3>
        <div class="d-flex" style="gap: 10px;">
            <form action="{{ route('school.reports.finance.export-excel.monthly-financial-summary') }}" method="POST">
                @csrf
                <input type="hidden" name="academic_session_id" value="{{ request('academic_session_id') }}">
                <button type="submit" class="btn btn-sm btn-success"><i class="fas fa-file-excel"></i> Export Excel</button>
            </form>
            <form action="{{ route('school.reports.finance.export.monthly-financial-summary') }}" method="POST">
                @csrf
                <input type="hidden" name="academic_session_id" value="{{ request('academic_session_id') }}">
                <button type="submit" class="btn btn-sm btn-default"><i class="fas fa-file-pdf"></i> Export to PDF</button>
            </form>
        </div>
    </div>
    <div class="card-body table-responsive p-0">
        <table class="table table-bordered table-striped table-hover mb-0">
            <thead class="thead-dark">
                <tr>
                    <th>Month</th>
                    <th class="text-right">Fee Collection</th>
                    <th class="text-right">Other Income</th>
                    <th class="text-right">Total Credit</th>
                    <th class="text-right">Expenses</th>
                    <th class="text-right">Net Balance</th>
                </tr>
            </thead>
            <tbody>
                @forelse($reportData['months'] as $row)
                <tr>
                    <td><strong>{{ $row->month_name }}</strong></td>
                    <td class="text-right">{{ config('school.currency_symbol') }}{{ number_format($row->fee_collection, 2) }}</td>
                    <td class="text-right">{{ config('school.currency_symbol') }}{{ number_format($row->other_income, 2) }}</td>
                    <td class="text-right text-success"><strong>{{ config('school.currency_symbol') }}{{ number_format($row->total_credit, 2) }}</strong></td>
                    <td class="text-right text-danger">{{ config('school.currency_symbol') }}{{ number_format($row->expenses, 2) }}</td>
                    <td class="text-right {{ $row->net_balance >= 0 ? 'text-success' : 'text-danger' }}">
                        <strong>{{ config('school.currency_symbol') }}{{ number_format($row->net_balance, 2) }}</strong>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="6" class="text-center">No data found for the selected session.</td>
                </tr>
                @endforelse
            </tbody>
            <tfoot>
                <tr class="bg-light font-weight-bold">
                    <th class="text-right">Grand Totals:</th>
                    <th class="text-right">{{ config('school.currency_symbol') }}{{ number_format($reportData['totals']->fee_collection, 2) }}</th>
                    <th class="text-right">{{ config('school.currency_symbol') }}{{ number_format($reportData['totals']->other_income, 2) }}</th>
                    <th class="text-right text-success">{{ config('school.currency_symbol') }}{{ number_format($reportData['totals']->total_credit, 2) }}</th>
                    <th class="text-right text-danger">{{ config('school.currency_symbol') }}{{ number_format($reportData['totals']->expenses, 2) }}</th>
                    <th class="text-right {{ $reportData['totals']->net_balance >= 0 ? 'text-success' : 'text-danger' }}">{{ config('school.currency_symbol') }}{{ number_format($reportData['totals']->net_balance, 2) }}</th>
                </tr>
            </tfoot>
        </table>
    </div>
    <div class="card-footer">
        <div class="row">
            <div class="col-md-4">
                <div class="info-box bg-warning">
                    <span class="info-box-icon"><i class="fas fa-exclamation-triangle"></i></span>
                    <div class="info-box-content">
                        <span class="info-box-text">Total Outstanding Fee Dues</span>
                        <span class="info-box-number">{{ config('school.currency_symbol') }}{{ number_format($reportData['total_fee_dues'], 2) }}</span>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="info-box bg-success">
                    <span class="info-box-icon"><i class="fas fa-arrow-down"></i></span>
                    <div class="info-box-content">
                        <span class="info-box-text">Total Credits (Year)</span>
                        <span class="info-box-number">{{ config('school.currency_symbol') }}{{ number_format($reportData['totals']->total_credit, 2) }}</span>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="info-box bg-danger">
                    <span class="info-box-icon"><i class="fas fa-arrow-up"></i></span>
                    <div class="info-box-content">
                        <span class="info-box-text">Total Expenses (Year)</span>
                        <span class="info-box-number">{{ config('school.currency_symbol') }}{{ number_format($reportData['totals']->expenses, 2) }}</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endif
@stop