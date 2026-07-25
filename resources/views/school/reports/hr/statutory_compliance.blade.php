@extends('adminlte::page')
@section('title', 'Statutory Compliance Report')

@section('content_header')
    <x-reports.quick-menu />
    <h3>Statutory Compliance Report (Provident Fund / ESI / TDS)</h3>
@stop

@section('content')
<div class="card card-primary card-outline">
    <div class="card-header"><h3 class="card-title">Select Compliance Period</h3></div>
    <div class="card-body">
        <form action="{{ route('school.reports.hr.statutory-compliance') }}" method="GET">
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
                        <button type="submit" class="btn btn-primary btn-block"><i class="fas fa-sync-alt mr-1"></i> Generate</button>
                    </div>
                </div>
            </div>
        </form>
    </div>
</div>

@if(isset($reportData))
<div class="row">
    <div class="col-md-3">
        <div class="info-box bg-navy">
            <span class="info-box-icon"><i class="fas fa-piggy-bank"></i></span>
            <div class="info-box-content">
                <span class="info-box-text text-uppercase font-weight-bold" style="font-size: 0.8rem;">Total EPF Deducted</span>
                <span class="info-box-number" style="font-size: 1.3rem;">{{ config('school.currency_symbol') }}{{ number_format($reportData['total_pf'], 2) }}</span>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="info-box bg-purple">
            <span class="info-box-icon"><i class="fas fa-briefcase-medical"></i></span>
            <div class="info-box-content">
                <span class="info-box-text text-uppercase font-weight-bold" style="font-size: 0.8rem;">Total ESI Deducted</span>
                <span class="info-box-number" style="font-size: 1.3rem;">{{ config('school.currency_symbol') }}{{ number_format($reportData['total_esi'], 2) }}</span>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="info-box bg-teal">
            <span class="info-box-icon"><i class="fas fa-map-marked-alt"></i></span>
            <div class="info-box-content">
                <span class="info-box-text text-uppercase font-weight-bold" style="font-size: 0.8rem;">Total PT Deducted</span>
                <span class="info-box-number" style="font-size: 1.3rem;">{{ config('school.currency_symbol') }}{{ number_format($reportData['total_pt'], 2) }}</span>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="info-box bg-maroon">
            <span class="info-box-icon"><i class="fas fa-university"></i></span>
            <div class="info-box-content">
                <span class="info-box-text text-uppercase font-weight-bold" style="font-size: 0.8rem;">Total TDS Deducted</span>
                <span class="info-box-number" style="font-size: 1.3rem;">{{ config('school.currency_symbol') }}{{ number_format($reportData['total_tds'], 2) }}</span>
            </div>
        </div>
    </div>
</div>

<div class="card card-outline card-navy">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h3 class="card-title">Deductions Register for {{ request('month') }}, {{ request('year') }}</h3>
        <div class="ml-auto">
            <form action="{{ route('school.reports.hr.export.pf-ecr') }}" method="POST" class="d-inline mr-2">
                @csrf
                <input type="hidden" name="month" value="{{ request('month') }}">
                <input type="hidden" name="year" value="{{ request('year') }}">
                <button type="submit" class="btn btn-sm btn-outline-primary"><i class="fas fa-file-alt mr-1"></i> EPFO ECR Text File</button>
            </form>
            <form action="{{ route('school.reports.hr.export.esic-return') }}" method="POST" class="d-inline">
                @csrf
                <input type="hidden" name="month" value="{{ request('month') }}">
                <input type="hidden" name="year" value="{{ request('year') }}">
                <button type="submit" class="btn btn-sm btn-outline-success"><i class="fas fa-file-csv mr-1"></i> ESIC Return CSV</button>
            </form>
        </div>
    </div>
    <div class="card-body">
        <table class="table table-bordered table-striped table-hover">
            <thead>
                <tr>
                    <th>Staff Name</th>
                    <th>Gross Wages</th>
                    <th class="text-right">Provident Fund (PF)</th>
                    <th class="text-right">Employee State Insurance (ESI)</th>
                    <th class="text-right">Professional Tax (PT)</th>
                    <th class="text-right">Income Tax (TDS)</th>
                </tr>
            </thead>
            <tbody>
                @forelse($reportData['items'] as $item)
                <tr>
                    <td>
                        <strong>{{ $item->staff->user->name }}</strong><br>
                        <small class="text-muted">UAN: {{ $item->staff->uan_number ?? 'N/A' }} | ESI No: {{ $item->staff->esic_number ?? 'N/A' }}</small>
                    </td>
                    <td class="font-weight-bold">{{ config('school.currency_symbol') }}{{ number_format($item->gross_salary, 2) }}</td>
                    <td class="text-right font-weight-bold text-navy">{{ config('school.currency_symbol') }}{{ number_format($item->pf_deduction, 2) }}</td>
                    <td class="text-right font-weight-bold text-purple">{{ config('school.currency_symbol') }}{{ number_format($item->esi_deduction, 2) }}</td>
                    <td class="text-right font-weight-bold text-teal">{{ config('school.currency_symbol') }}{{ number_format($item->pt_deduction, 2) }}</td>
                    <td class="text-right font-weight-bold text-maroon">{{ config('school.currency_symbol') }}{{ number_format($item->tds_deduction, 2) }}</td>
                </tr>
                @empty
                <tr><td colspan="6" class="text-center text-muted">No paid payroll items found for the selected period.</td></tr>
                @endforelse
            </tbody>
            @if(!$reportData['items']->isEmpty())
            <tfoot>
                <tr class="bg-light font-weight-bold">
                    <td>Grand Totals:</td>
                    <td>-</td>
                    <td class="text-right text-navy font-weight-bold" style="font-size: 1.1rem;">{{ config('school.currency_symbol') }}{{ number_format($reportData['total_pf'], 2) }}</td>
                    <td class="text-right text-purple font-weight-bold" style="font-size: 1.1rem;">{{ config('school.currency_symbol') }}{{ number_format($reportData['total_esi'], 2) }}</td>
                    <td class="text-right text-teal font-weight-bold" style="font-size: 1.1rem;">{{ config('school.currency_symbol') }}{{ number_format($reportData['total_pt'], 2) }}</td>
                    <td class="text-right text-maroon font-weight-bold" style="font-size: 1.1rem;">{{ config('school.currency_symbol') }}{{ number_format($reportData['total_tds'], 2) }}</td>
                </tr>
            </tfoot>
            @endif
        </table>
    </div>
</div>
@endif
@stop
