@extends('adminlte::page')
@section('title', 'Consumption Report')
@section('content_header')@stop

@section('content')
@include('school.inventory.partials.header', ['activeTab' => 'reports'])

<div class="card card-outline card-warning">
    <div class="card-header"><h3 class="card-title">Consumption &mdash; Filters</h3></div>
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
        <h3 class="card-title">Total consumed (issued): <strong>{{ $data['total'] }}</strong> unit(s)</h3>
        @include('school.inventory.reports.partials._export_buttons', ['pdf' => 'school.inventory.reports.consumption.pdf', 'excel' => 'school.inventory.reports.consumption.excel'])
    </div>
    <div class="card-body">
        <div class="row">
            <div class="col-md-4">
                <h6 class="font-weight-bold">By Category</h6>
                <table class="table table-sm table-bordered">
                    <thead class="thead-light"><tr><th>Category</th><th class="text-right">Qty</th></tr></thead>
                    <tbody>
                        @forelse($data['byCategory'] as $name => $qty)<tr><td>{{ $name }}</td><td class="text-right">{{ $qty }}</td></tr>@empty<tr><td colspan="2" class="text-center text-muted">No data.</td></tr>@endforelse
                    </tbody>
                </table>
            </div>
            <div class="col-md-4">
                <h6 class="font-weight-bold">By Recipient Type</h6>
                <table class="table table-sm table-bordered">
                    <thead class="thead-light"><tr><th>Recipient</th><th class="text-right">Qty</th></tr></thead>
                    <tbody>
                        @forelse($data['byRecipient'] as $name => $qty)<tr><td>{{ $name }}</td><td class="text-right">{{ $qty }}</td></tr>@empty<tr><td colspan="2" class="text-center text-muted">No data.</td></tr>@endforelse
                    </tbody>
                </table>
            </div>
            <div class="col-md-4">
                <h6 class="font-weight-bold">Top Items</h6>
                <table class="table table-sm table-bordered">
                    <thead class="thead-light"><tr><th>Item</th><th class="text-right">Qty</th></tr></thead>
                    <tbody>
                        @forelse($data['byItem']->take(15) as $name => $qty)<tr><td>{{ $name }}</td><td class="text-right">{{ $qty }}</td></tr>@empty<tr><td colspan="2" class="text-center text-muted">No data.</td></tr>@endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endisset
@stop
