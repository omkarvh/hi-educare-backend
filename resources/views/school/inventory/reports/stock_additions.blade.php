@extends('adminlte::page')
@section('title', 'Stock Additions Report')
@section('content_header')@stop

@section('content')
@include('school.inventory.partials.header', ['activeTab' => 'reports'])

<div class="card card-outline card-warning">
    <div class="card-header"><h3 class="card-title">Stock Additions &mdash; Filters</h3></div>
    <div class="card-body">
        <form method="GET" class="form-row align-items-end">
            <input type="hidden" name="filter" value="1">
            <div class="form-group col-md-2"><label>From</label><input type="date" name="start_date" class="form-control" value="{{ request('start_date') }}"></div>
            <div class="form-group col-md-2"><label>To</label><input type="date" name="end_date" class="form-control" value="{{ request('end_date') }}"></div>
            <div class="form-group col-md-3">
                <label>Item</label>
                <select name="item_id" class="form-control">
                    <option value="">All Items</option>
                    @foreach($items as $i)<option value="{{ $i->id }}" @selected(request('item_id') == $i->id)>{{ $i->name }}</option>@endforeach
                </select>
            </div>
            <div class="form-group col-md-2">
                <label>Supplier</label>
                <select name="supplier_id" class="form-control">
                    <option value="">All</option>
                    @foreach($suppliers as $s)<option value="{{ $s->id }}" @selected(request('supplier_id') == $s->id)>{{ $s->name }}</option>@endforeach
                </select>
            </div>
            <div class="form-group col-md-3"><button class="btn btn-warning btn-block"><i class="fas fa-search mr-1"></i> Generate</button></div>
        </form>
    </div>
</div>

@isset($data)
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h3 class="card-title">{{ $data['rows']->count() }} addition(s) &mdash; Qty {{ $data['totalQty'] }}, Cost ₹{{ number_format($data['totalCost'], 2) }}</h3>
        @include('school.inventory.reports.partials._export_buttons', ['pdf' => 'school.inventory.reports.stock-additions.pdf', 'excel' => 'school.inventory.reports.stock-additions.excel'])
    </div>
    <div class="card-body table-responsive p-0">
        <table class="table table-sm table-hover mb-0">
            <thead class="thead-light"><tr><th>Date</th><th>Item</th><th>Category</th><th>Supplier</th><th class="text-right">Qty</th><th class="text-right">Cost</th></tr></thead>
            <tbody>
                @forelse($data['rows'] as $r)
                    <tr>
                        <td>{{ optional($r->date)->format('d M Y') }}</td>
                        <td>{{ $r->item->name ?? 'Deleted item' }}</td>
                        <td>{{ $r->item->category->name ?? 'N/A' }}</td>
                        <td>{{ $r->supplier->name ?? '—' }}</td>
                        <td class="text-right">{{ $r->quantity }}</td>
                        <td class="text-right">₹{{ number_format($r->cost, 2) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted py-4">No stock additions in this period.</td></tr>
                @endforelse
            </tbody>
            @if($data['rows']->isNotEmpty())
            <tfoot class="font-weight-bold"><tr><td colspan="4" class="text-right">Total</td><td class="text-right">{{ $data['totalQty'] }}</td><td class="text-right">₹{{ number_format($data['totalCost'], 2) }}</td></tr></tfoot>
            @endif
        </table>
    </div>
</div>
@endisset
@stop
