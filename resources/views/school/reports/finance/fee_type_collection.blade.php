@extends('adminlte::page')
@section('title', 'Fee Type Wise Collection Report')

@section('plugins.DateRangePicker', true)

@section('content_header')
 <x-reports.quick-menu />
    <h3>Fee Type Wise Collection Report</h3>
@stop

@section('content')
<div class="card card-primary card-outline">
    <div class="card-header"><h3 class="card-title">Filter Records</h3></div>

    <div class="card-body">
        <form action="{{ route('school.reports.finance.fee-type-collection') }}" method="GET">
            <input type="hidden" name="filter" value="1">
            <div class="row">
                <div class="col-md-4">
                    @php $defaultDateRange = now()->subDays(29)->format('m/d/Y') . ' - ' . now()->format('m/d/Y'); @endphp
                    @php $config = ["showDropdowns" => true, "autoApply" => true, "locale" => ["format" => "MM/DD/YYYY"]]; @endphp
                    <x-adminlte-date-range name="date_range" label="Select Date Range" :config="$config" value="{{ request('date_range', $defaultDateRange) }}"/>
                </div>
                <div class="col-md-2 d-flex align-items-end">
                    <div class="form-group w-100">
                        <button type="submit" class="btn btn-primary btn-block">Generate Report</button>
                    </div>
                </div>
            </div>
        </form>
    </div>
</div>

@if(isset($reportData))
<div class="card">
    <div class="card-header">
        <h3 class="card-title">Collection Summary from {{ request('date_range') }}</h3>
        <div class="card-tools">
            <form action="{{ route('school.reports.finance.export.fee-type-collection') }}" method="POST" class="m-0">
                @csrf
                <input type="hidden" name="date_range" value="{{ request('date_range') }}">
                <button type="submit" class="btn btn-sm btn-default"><i class="fas fa-file-pdf text-danger"></i> Export to PDF</button>
            </form>
        </div>
    </div>
    <div class="card-body">
        @if($reportData['collections']->isNotEmpty())
            <table class="table table-bordered table-striped">
                <thead>
                    <tr>
                        <th>Fee Type</th>
                        <th class="text-right">Total Amount Collected</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($reportData['collections'] as $item)
                    <tr>
                        <td>{{ $item->feeType->name ?? 'N/A' }}</td>
                        <td class="text-right">{{ config('school.currency_symbol') }}{{ number_format($item->total_amount, 2) }}</td>
                    </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr class="bg-light">
                        <th class="text-right">Grand Total:</th>
                        <th class="text-right">{{ config('school.currency_symbol') }}{{ number_format($reportData['total_collection'], 2) }}</th>
                    </tr>
                </tfoot>
            </table>
        @else
            <div class="alert alert-warning">No fee collections found for the selected date range.</div>
        @endif
    </div>
</div>
@endif
@stop