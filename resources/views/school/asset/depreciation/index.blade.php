@extends('adminlte::page')

@section('title', 'Asset Depreciation')

@section('content_header')@stop

@section('content')
@include('school.asset.partials.header', ['activeTab' => 'depreciation'])

@if(session('success'))
    <div class="alert alert-success alert-dismissible"><button type="button" class="close" data-dismiss="alert">&times;</button>{{ session('success') }}</div>
@endif
@if(session('error'))
    <div class="alert alert-danger alert-dismissible"><button type="button" class="close" data-dismiss="alert">&times;</button>{{ session('error') }}</div>
@endif

@php $cur = school_currency_symbol(); @endphp

<div class="row">
    <div class="col-md-4 col-6">
        <div class="info-box"><span class="info-box-icon bg-indigo"><i class="fas fa-cubes"></i></span>
            <div class="info-box-content"><span class="info-box-text">Depreciable Assets</span>
                <span class="info-box-number">{{ number_format($depreciableCount) }}</span></div></div>
    </div>
    <div class="col-md-4 col-6">
        <div class="info-box"><span class="info-box-icon bg-warning"><i class="fas fa-arrow-down"></i></span>
            <div class="info-box-content"><span class="info-box-text">Accumulated Depreciation</span>
                <span class="info-box-number">{{ $cur }}{{ number_format($totalAccumulated, 0) }}</span></div></div>
    </div>
    <div class="col-md-4 col-12">
        <div class="info-box"><span class="info-box-icon bg-teal"><i class="fas fa-chart-line"></i></span>
            <div class="info-box-content"><span class="info-box-text">Net Book Value</span>
                <span class="info-box-number">{{ $cur }}{{ number_format($netBookValue, 0) }}</span></div></div>
    </div>
</div>

{{-- Run depreciation --}}
<div class="card card-outline card-teal">
    <div class="card-header"><h3 class="card-title"><i class="fas fa-play-circle mr-1"></i> Run Depreciation</h3></div>
    <div class="card-body">
        <form action="{{ route('school.assets.depreciation.preview') }}" method="POST" class="form-inline">
            @csrf
            <label class="mr-2">Post depreciation up to</label>
            <input type="date" name="as_of" class="form-control mr-2" value="{{ date('Y-m-d') }}" max="{{ date('Y-m-d') }}">
            <button class="btn btn-ast-primary"><i class="fas fa-search mr-1"></i> Preview</button>
            <small class="text-muted ml-3">Posts any missing monthly entries for every eligible asset. You'll confirm before anything is saved.</small>
        </form>
    </div>
</div>

{{-- Register --}}
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center flex-wrap">
        <h3 class="card-title mb-0">Depreciation Register</h3>
        <form method="GET" class="form-inline">
            <select name="financial_year" class="form-control form-control-sm mr-2" onchange="this.form.submit()">
                <option value="">All Financial Years</option>
                @foreach($financialYears as $fy)
                    <option value="{{ $fy }}" {{ request('financial_year') === $fy ? 'selected' : '' }}>{{ $fy }}</option>
                @endforeach
            </select>
        </form>
    </div>
    <div class="card-body table-responsive">
        <table class="table table-sm table-hover">
            <thead>
                <tr>
                    <th>Asset</th><th>Period</th><th>FY</th><th>Method</th>
                    <th class="text-right">Opening</th><th class="text-right">Depreciation</th>
                    <th class="text-right">Accumulated</th><th class="text-right">Closing</th>
                </tr>
            </thead>
            <tbody>
                @forelse($entries as $e)
                    <tr>
                        <td>
                            @if($e->asset)<a href="{{ route('school.assets.assets.depreciation', $e->asset) }}">{{ $e->asset->name }}</a>
                            <br><code class="small">{{ $e->asset->asset_tag }}</code>@else <span class="text-muted">—</span> @endif
                        </td>
                        <td>{{ $e->period_end->format('M Y') }}</td>
                        <td>{{ $e->financial_year }}</td>
                        <td>{{ config('asset.depreciation_methods.' . $e->method) }}</td>
                        <td class="text-right">{{ $cur }}{{ number_format($e->opening_book_value, 2) }}</td>
                        <td class="text-right text-danger">{{ $cur }}{{ number_format($e->depreciation_amount, 2) }}</td>
                        <td class="text-right">{{ $cur }}{{ number_format($e->accumulated_depreciation, 2) }}</td>
                        <td class="text-right font-weight-bold">{{ $cur }}{{ number_format($e->closing_book_value, 2) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="text-center text-muted py-4">No depreciation posted yet. Use “Run Depreciation” above.</td></tr>
                @endforelse
            </tbody>
        </table>
        <div class="mt-2">{{ $entries->links() }}</div>
    </div>
</div>
@stop
