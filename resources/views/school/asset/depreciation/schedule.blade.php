@extends('adminlte::page')

@section('title', 'Depreciation · ' . $asset->name)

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

<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap">
    <h4 class="mb-0">
        <i class="fas fa-chart-line mr-1"></i> {{ $asset->name }}
        <code class="ml-1">{{ $asset->asset_tag }}</code>
    </h4>
    <a href="{{ route('school.assets.assets.show', $asset) }}" class="btn btn-sm btn-outline-secondary">Back to Asset</a>
</div>

<div class="row">
    <div class="col-md-4">
        <div class="card card-outline card-teal">
            <div class="card-header"><h3 class="card-title">Parameters</h3></div>
            <div class="card-body">
                <table class="table table-sm mb-0">
                    <tr><th>Method</th><td class="text-right">{{ config('asset.depreciation_methods.' . $asset->depreciation_method) }}</td></tr>
                    <tr><th>Purchase Cost</th><td class="text-right">{{ $cur }}{{ number_format($asset->purchase_cost, 2) }}</td></tr>
                    <tr><th>Salvage Value</th><td class="text-right">{{ $cur }}{{ number_format($asset->salvage_value, 2) }}</td></tr>
                    <tr><th>Useful Life</th><td class="text-right">{{ $asset->useful_life_months ? $asset->useful_life_months . ' mo' : '—' }}</td></tr>
                    <tr><th>Rate</th><td class="text-right">{{ $asset->depreciation_rate ? rtrim(rtrim(number_format($asset->depreciation_rate, 4), '0'), '.') . '%' : '—' }}</td></tr>
                    <tr><th>Start</th><td class="text-right">{{ optional($asset->depreciation_start_date)->format('d M Y') ?? '—' }}</td></tr>
                    <tr class="font-weight-bold"><th>Book Value</th><td class="text-right">{{ $cur }}{{ number_format($asset->book_value, 2) }}</td></tr>
                </table>
            </div>
        </div>
        @if($isDepreciable)
        <form action="{{ route('school.assets.depreciation.run') }}" method="POST">
            @csrf
            <input type="hidden" name="asset_id" value="{{ $asset->id }}">
            <button class="btn btn-ast-primary btn-block"><i class="fas fa-play mr-1"></i> Post depreciation up to today</button>
        </form>
        @else
            <div class="alert alert-warning small">This asset is not eligible for depreciation (check method, start date, life/rate and cost).</div>
        @endif
    </div>

    <div class="col-md-8">
        {{-- Posted entries --}}
        <div class="card">
            <div class="card-header"><h3 class="card-title">Posted Entries ({{ $posted->count() }})</h3></div>
            <div class="card-body table-responsive p-0" style="max-height:300px;">
                <table class="table table-sm mb-0">
                    <thead><tr><th>Period</th><th class="text-right">Opening</th><th class="text-right">Depreciation</th><th class="text-right">Closing</th></tr></thead>
                    <tbody>
                        @forelse($posted as $e)
                            <tr>
                                <td>{{ $e->period_end->format('M Y') }}</td>
                                <td class="text-right">{{ $cur }}{{ number_format($e->opening_book_value, 2) }}</td>
                                <td class="text-right text-danger">{{ $cur }}{{ number_format($e->depreciation_amount, 2) }}</td>
                                <td class="text-right">{{ $cur }}{{ number_format($e->closing_book_value, 2) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-center text-muted py-3">No entries posted yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Projection --}}
        <div class="card">
            <div class="card-header"><h3 class="card-title">Projected Schedule ({{ count($forecast) }} remaining)</h3></div>
            <div class="card-body table-responsive p-0" style="max-height:300px;">
                <table class="table table-sm mb-0">
                    <thead><tr><th>Period</th><th class="text-right">Opening</th><th class="text-right">Depreciation</th><th class="text-right">Closing</th></tr></thead>
                    <tbody>
                        @forelse($forecast as $r)
                            <tr class="text-muted">
                                <td>{{ $r['period_end']->format('M Y') }}</td>
                                <td class="text-right">{{ $cur }}{{ number_format($r['opening'], 2) }}</td>
                                <td class="text-right">{{ $cur }}{{ number_format($r['depreciation'], 2) }}</td>
                                <td class="text-right">{{ $cur }}{{ number_format($r['closing'], 2) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-center text-muted py-3">Fully depreciated or not applicable.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@stop
