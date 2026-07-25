@extends('adminlte::page')
@section('title', 'Stock Adjustments Report')
@section('content_header')@stop

@section('content')
@include('school.inventory.partials.header', ['activeTab' => 'reports'])

<div class="card card-outline card-warning">
    <div class="card-header"><h3 class="card-title">Stock Adjustments &mdash; Filters</h3></div>
    <div class="card-body">
        <form method="GET" class="form-row align-items-end">
            <input type="hidden" name="filter" value="1">
            <div class="form-group col-md-2"><label>From</label><input type="date" name="start_date" class="form-control" value="{{ request('start_date') }}"></div>
            <div class="form-group col-md-2"><label>To</label><input type="date" name="end_date" class="form-control" value="{{ request('end_date') }}"></div>
            <div class="form-group col-md-3">
                <label>Reason</label>
                <select name="reason" class="form-control">
                    <option value="">All Reasons</option>
                    @foreach($reasons as $reason)<option value="{{ $reason }}" @selected(request('reason') == $reason)>{{ ucwords(str_replace('_', ' ', $reason)) }}</option>@endforeach
                </select>
            </div>
            <div class="form-group col-md-3">
                <label>Item</label>
                <select name="item_id" class="form-control">
                    <option value="">All Items</option>
                    @foreach($items as $i)<option value="{{ $i->id }}" @selected(request('item_id') == $i->id)>{{ $i->name }}</option>@endforeach
                </select>
            </div>
            <div class="form-group col-md-2"><button class="btn btn-warning btn-block"><i class="fas fa-search mr-1"></i> Generate</button></div>
        </form>
    </div>
</div>

@isset($data)
<div class="row">
    @foreach($data['byReason'] as $reason => $stat)
        <div class="col-md-2 col-6">
            <div class="small-box bg-light">
                <div class="inner">
                    <h4 class="{{ $stat['net'] < 0 ? 'text-danger' : 'text-success' }}">{{ $stat['net'] > 0 ? '+' : '' }}{{ $stat['net'] }}</h4>
                    <p class="mb-0">{{ ucwords(str_replace('_', ' ', $reason)) }} ({{ $stat['count'] }})</p>
                </div>
            </div>
        </div>
    @endforeach
</div>
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h3 class="card-title">{{ $data['rows']->count() }} adjustment(s)</h3>
        @include('school.inventory.reports.partials._export_buttons', ['pdf' => 'school.inventory.reports.adjustments.pdf', 'excel' => 'school.inventory.reports.adjustments.excel'])
    </div>
    <div class="card-body table-responsive p-0">
        <table class="table table-sm table-hover mb-0">
            <thead class="thead-light"><tr><th>Date</th><th>Item</th><th>Reason</th><th class="text-right">Qty Change</th><th>Notes</th><th>By</th></tr></thead>
            <tbody>
                @forelse($data['rows'] as $r)
                    <tr>
                        <td>{{ optional($r->created_at)->format('d M Y') }}</td>
                        <td>{{ $r->item->name ?? 'Deleted item' }}</td>
                        <td>{{ ucwords(str_replace('_', ' ', $r->reason)) }}</td>
                        <td class="text-right {{ $r->quantity_change < 0 ? 'text-danger' : 'text-success' }}">{{ $r->quantity_change > 0 ? '+' : '' }}{{ $r->quantity_change }}</td>
                        <td>{{ $r->notes ?? '—' }}</td>
                        <td>{{ $r->adjustedBy->name ?? '—' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted py-4">No adjustments in this period.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endisset
@stop
