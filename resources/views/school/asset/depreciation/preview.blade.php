@extends('adminlte::page')

@section('title', 'Depreciation Preview')

@section('content_header')@stop

@section('content')
@include('school.asset.partials.header', ['activeTab' => 'depreciation'])

@php $cur = school_currency_symbol(); @endphp

<div class="card card-outline card-teal">
    <div class="card-header">
        <h3 class="card-title"><i class="fas fa-search mr-1"></i> Preview — depreciation up to {{ $asOf->format('d M Y') }}</h3>
    </div>
    <div class="card-body">
        @if(count($pending))
            <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap">
                <p class="mb-0 text-muted">
                    {{ count($pending) }} asset(s) will be posted, totalling
                    <strong class="text-danger">{{ $cur }}{{ number_format($grandTotal, 2) }}</strong> of depreciation.
                </p>
                <form action="{{ route('school.assets.depreciation.run') }}" method="POST">
                    @csrf
                    <input type="hidden" name="as_of" value="{{ $asOf->toDateString() }}">
                    <a href="{{ route('school.assets.depreciation.index') }}" class="btn btn-secondary mr-1">Cancel</a>
                    <button class="btn btn-ast-primary"><i class="fas fa-check mr-1"></i> Confirm &amp; Post</button>
                </form>
            </div>
            <div class="table-responsive">
                <table class="table table-sm table-bordered">
                    <thead>
                        <tr><th>Asset</th><th>Method</th><th class="text-center">Periods</th>
                            <th class="text-right">Depreciation</th><th class="text-right">New Book Value</th><th>Through</th></tr>
                    </thead>
                    <tbody>
                        @foreach($pending as $row)
                            <tr>
                                <td>{{ $row['asset']->name }} <code class="small">{{ $row['asset']->asset_tag }}</code></td>
                                <td>{{ config('asset.depreciation_methods.' . $row['asset']->depreciation_method) }}</td>
                                <td class="text-center">{{ $row['periods'] }}</td>
                                <td class="text-right text-danger">{{ $cur }}{{ number_format($row['total'], 2) }}</td>
                                <td class="text-right">{{ $cur }}{{ number_format($row['closing'], 2) }}</td>
                                <td>{{ $row['through']->format('M Y') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <p class="text-muted mb-0"><i class="fas fa-check-circle text-success mr-1"></i> Everything is already depreciated up to {{ $asOf->format('d M Y') }}. Nothing to post.</p>
            <a href="{{ route('school.assets.depreciation.index') }}" class="btn btn-secondary mt-3">Back</a>
        @endif

        @if(count($skipped))
            <hr>
            <h6 class="text-muted"><i class="fas fa-exclamation-triangle text-warning mr-1"></i> Skipped — incomplete configuration ({{ count($skipped) }})</h6>
            <ul class="small text-muted mb-0">
                @foreach($skipped as $a)
                    <li><a href="{{ route('school.assets.assets.edit', $a) }}">{{ $a->name }}</a> ({{ $a->asset_tag }})</li>
                @endforeach
            </ul>
        @endif
    </div>
</div>
@stop
