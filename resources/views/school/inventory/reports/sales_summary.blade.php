@extends('adminlte::page')
@section('title', 'Sales Summary')
@section('content_header')@stop

@section('content')
@include('school.inventory.partials.header', ['activeTab' => 'reports'])

<div class="card card-outline card-warning">
    <div class="card-header"><h3 class="card-title">Sales Summary &mdash; Filters</h3></div>
    <div class="card-body">
        <form method="GET" class="form-row align-items-end">
            <input type="hidden" name="filter" value="1">
            <div class="form-group col-md-3"><label>From</label><input type="date" name="start_date" class="form-control" value="{{ request('start_date') }}"></div>
            <div class="form-group col-md-3"><label>To</label><input type="date" name="end_date" class="form-control" value="{{ request('end_date') }}"></div>
            <div class="form-group col-md-3"><button class="btn btn-warning btn-block"><i class="fas fa-search mr-1"></i> Generate</button></div>
        </form>
    </div>
</div>

@isset($data)
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h3 class="card-title">{{ $data['count'] }} completed sale(s) &mdash; Net ₹{{ number_format($data['total'], 2) }}</h3>
        @include('school.inventory.reports.partials._export_buttons', ['pdf' => 'school.inventory.reports.sales-summary.pdf', 'excel' => 'school.inventory.reports.sales-summary.excel'])
    </div>
    <div class="card-body">
        <div class="row">
            <div class="col-md-4">
                <h6 class="font-weight-bold">By Day</h6>
                <table class="table table-sm table-bordered">
                    <thead class="thead-light"><tr><th>Date</th><th class="text-right">Sales</th><th class="text-right">Net</th></tr></thead>
                    <tbody>
                        @forelse($data['byDay'] as $day => $v)<tr><td>{{ \Illuminate\Support\Carbon::parse($day)->format('d M Y') }}</td><td class="text-right">{{ $v['count'] }}</td><td class="text-right">₹{{ number_format($v['net'], 2) }}</td></tr>@empty<tr><td colspan="3" class="text-center text-muted">No data.</td></tr>@endforelse
                    </tbody>
                </table>
            </div>
            <div class="col-md-4">
                <h6 class="font-weight-bold">By Payment Mode</h6>
                <table class="table table-sm table-bordered">
                    <thead class="thead-light"><tr><th>Mode</th><th class="text-right">Sales</th><th class="text-right">Net</th></tr></thead>
                    <tbody>
                        @forelse($data['byPayment'] as $mode => $v)<tr><td>{{ ucfirst($mode) }}</td><td class="text-right">{{ $v['count'] }}</td><td class="text-right">₹{{ number_format($v['net'], 2) }}</td></tr>@empty<tr><td colspan="3" class="text-center text-muted">No data.</td></tr>@endforelse
                    </tbody>
                </table>
            </div>
            <div class="col-md-4">
                <h6 class="font-weight-bold">Top Items</h6>
                <table class="table table-sm table-bordered">
                    <thead class="thead-light"><tr><th>Item</th><th class="text-right">Qty</th><th class="text-right">Total</th></tr></thead>
                    <tbody>
                        @forelse($data['byItem']->take(15) as $i)<tr><td>{{ $i->item_name }}</td><td class="text-right">{{ $i->qty }}</td><td class="text-right">₹{{ number_format($i->total, 2) }}</td></tr>@empty<tr><td colspan="3" class="text-center text-muted">No data.</td></tr>@endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endisset
@stop
