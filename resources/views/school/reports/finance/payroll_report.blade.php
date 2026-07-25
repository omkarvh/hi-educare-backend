@extends('adminlte::page')
@section('title', 'Payroll Report')

@section('content_header')
 <x-reports.quick-menu />
    <h3>Payroll Report</h3>
@stop

@section('content')
@php
    $months = ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];
@endphp
<div class="card card-primary card-outline">
    <div class="card-header"><h3 class="card-title">Filter Records</h3></div>
    <div class="card-body">
        <form action="{{ route('school.reports.finance.payroll-report') }}" method="GET">
            <input type="hidden" name="filter" value="1">
            <div class="row">
                <div class="col-md-4">
                    <x-adminlte-select name="month" label="Select Month">
                        @foreach($months as $month)
                            <option value="{{ $month }}" {{ request('month', now()->format('F')) == $month ? 'selected' : '' }}>{{ $month }}</option>
                        @endforeach
                    </x-adminlte-select>
                </div>
                <div class="col-md-4">
                     <x-adminlte-input name="year" label="Year" placeholder="Enter Year" value="{{ request('year', now()->format('Y')) }}" />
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
        <h3 class="card-title">Payroll for {{ request('month') }}, {{ request('year') }}</h3>
        <form action="{{ route('school.reports.finance.export.payroll-report') }}" method="POST">
            @csrf
            <input type="hidden" name="month" value="{{ request('month') }}">
            <input type="hidden" name="year" value="{{ request('year') }}">
            <button type="submit" class="btn btn-sm btn-default"><i class="fas fa-file-pdf"></i> Export to PDF</button>
        </form>
    </div>
    <div class="card-body">
        <table class="table table-bordered table-striped">
            <thead>
                <tr>
                    <th>Staff ID</th>
                    <th>Staff Name</th>
                    <th>Designation</th>
                    <th class="text-right">Total Earnings</th>
                    <th class="text-right">Total Deductions</th>
                    <th class="text-right">Net Salary Paid</th>
                </tr>
            </thead>
            <tbody>
                @forelse($reportData['items'] as $item)
                <tr>
                    <td>{{ $item->staff->staff_id_card }}</td>
                    <td>{{ $item->staff->user->name }}</td>
                    <td>{{ $item->staff->designation }}</td>
                    <td class="text-right">{{ config('school.currency_symbol') }}{{ number_format($item->total_earnings, 2) }}</td>
                    <td class="text-right">{{ config('school.currency_symbol') }}{{ number_format($item->total_deductions, 2) }}</td>
                    <td class="text-right">{{ config('school.currency_symbol') }}{{ number_format($item->net_salary, 2) }}</td>
                </tr>
                @empty
                <tr><td colspan="6" class="text-center">No paid payroll records found for the selected period.</td></tr>
                @endforelse
            </tbody>
            <tfoot>
                <tr class="bg-light">
                    <th colspan="3" class="text-right">Grand Totals:</th>
                    <th class="text-right">{{ config('school.currency_symbol') }}{{ number_format($reportData['total_earnings'], 2) }}</th>
                    <th class="text-right">{{ config('school.currency_symbol') }}{{ number_format($reportData['total_deductions'], 2) }}</th>
                    <th class="text-right">{{ config('school.currency_symbol') }}{{ number_format($reportData['total_net_salary'], 2) }}</th>
                </tr>
            </tfoot>
        </table>
    </div>
</div>
@endif
@stop