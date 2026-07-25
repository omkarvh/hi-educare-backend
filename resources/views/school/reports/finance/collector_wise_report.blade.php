@extends('adminlte::page')
@section('title', 'Collector Wise Audit Report')
@section('plugins.DateRangePicker', true)
@section('content_header')
<x-reports.quick-menu />
<h3>Collector Wise Audit Report</h3>
@stop
@section('content')
<div class="card card-primary card-outline">
    <div class="card-header">
        <h3 class="card-title"><i class="fas fa-user-shield mr-2"></i>Filter by Collector & Date</h3>
    </div>
    <div class="card-body">
        <form id="filter-form" action="{{ route('school.reports.finance.collector-wise-report') }}" method="GET">
            <input type="hidden" name="filter" value="1">
            <div class="row">
                <div class="col-md-4">
                    @php $config = ["showDropdowns" => true, "autoApply" => true, "locale" => ["format" => "MM/DD/YYYY"]]; @endphp
                    <x-adminlte-date-range name="date_range" label="Select Date Range" :config="$config" value="{{ request('date_range', now()->subDays(7)->format('m/d/Y') . ' - ' . now()->format('m/d/Y')) }}" />
                </div>
                <div class="col-md-3">
                    <div class="form-group">
                        <label for="collector_user_id">Collector (User)</label>
                        <select name="collector_user_id" id="collector_user_id" class="form-control">
                            <option value="">-- All Users --</option>
                            @foreach($schoolUsers as $user)
                            <option value="{{ $user->id }}" {{ request('collector_user_id') == $user->id ? 'selected' : '' }}>
                                {{ $user->name }}
                            </option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="col-md-3 align-self-end">
                    <div class="form-group">
                        <button type="submit" class="btn btn-primary border-0 shadow-sm w-100">
                            <i class="fas fa-search"></i> Generate Report
                        </button>
                    </div>
                </div>
            </div>
        </form>
    </div>
</div>

@if(isset($reportData))
{{-- ============================================================ --}}
{{-- COLLECTOR SUMMARY CARDS                                       --}}
{{-- ============================================================ --}}
<div class="row">
    @foreach($reportData['collector_summary'] as $collector)
    <div class="col-lg-4 col-md-6">
        <div class="card card-outline card-primary">
            <div class="card-body p-3">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <h5 class="mb-0">
                        <i class="fas fa-user-circle text-primary mr-1"></i>
                        {{ $collector->user_name }}
                    </h5>
                    <span class="badge badge-pill badge-primary" style="font-size: 0.85em;">
                        {{ $collector->total_receipts }} receipts
                    </span>
                </div>
                <hr class="my-2">
                <div class="row text-center">
                    <div class="col-4">
                        <small class="text-muted d-block">Total</small>
                        <strong class="text-dark">{{ config('school.currency_symbol') }}{{ number_format($collector->total_amount, 2) }}</strong>
                    </div>
                    <div class="col-4">
                        <small class="text-muted d-block">Cash</small>
                        <strong class="text-success">{{ config('school.currency_symbol') }}{{ number_format($collector->cash_amount, 2) }}</strong>
                    </div>
                    <div class="col-4">
                        <small class="text-muted d-block">Non-Cash</small>
                        <strong class="text-info">{{ config('school.currency_symbol') }}{{ number_format($collector->non_cash_amount, 2) }}</strong>
                    </div>
                </div>
            </div>
        </div>
    </div>
    @endforeach
</div>

{{-- ============================================================ --}}
{{-- OVERALL SUMMARY BAR                                           --}}
{{-- ============================================================ --}}
<div class="callout callout-info">
    <div class="row">
        <div class="col-md-4">
            <strong>Total Receipts:</strong> {{ $reportData['total_receipts'] }}
        </div>
        <div class="col-md-4">
            <strong>Total Collection:</strong>
            {{ config('school.currency_symbol') }}{{ number_format($reportData['total_collection'], 2) }}
        </div>
        <div class="col-md-4">
            <strong>Unique Collectors:</strong> {{ $reportData['collector_summary']->count() }}
        </div>
    </div>
</div>

{{-- ============================================================ --}}
{{-- DETAILED COLLECTION TABLE                                     --}}
{{-- ============================================================ --}}
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h3 class="card-title">{{ $reportTitle }}</h3>
        <div class="d-flex" style="gap: 10px;">
            <form action="{{ route('school.reports.finance.export-excel.collector-wise-report') }}" method="POST">
                @csrf
                <input type="hidden" name="date_range" value="{{ request('date_range') }}">
                <input type="hidden" name="collector_user_id" value="{{ request('collector_user_id') }}">
                <button type="submit" class="btn btn-sm btn-success">
                    <i class="fas fa-file-excel"></i> Export Excel
                </button>
            </form>
        </div>
    </div>
    <div class="card-body">
        @if($reportData['collections']->isNotEmpty())
        <table class="table table-bordered table-striped table-sm">
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Receipt #</th>
                    <th>Student</th>
                    <th>@term('class')</th>
                    <th>Fee Group</th>
                    <th>Mode</th>
                    <th>Account</th>
                    <th>Collected By</th>
                    <th>Time</th>
                    <th class="text-right">Amount</th>
                </tr>
            </thead>
            <tbody>
                @foreach($reportData['collections'] as $deposit)
                <tr>
                    <td>{{ $deposit->payment_date->format('d M, Y') }}</td>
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
                        <span class="text-muted">System / Online</span>
                        @endif
                    </td>
                    <td>{{ $deposit->created_at?->format('h:i A') ?? '-' }}</td>
                    <td class="text-right">{{ config('school.currency_symbol') }}{{ number_format($deposit->amount, 2) }}</td>
                </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr class="bg-light">
                    <th colspan="9" class="text-right">Total Collection:</th>
                    <th class="text-right">{{ config('school.currency_symbol') }}{{ number_format($reportData['total_collection'], 2) }}</th>
                </tr>
            </tfoot>
        </table>
        @else
        <div class="alert alert-warning">No fee collections found for the selected criteria.</div>
        @endif
    </div>
</div>
@endif
@stop
