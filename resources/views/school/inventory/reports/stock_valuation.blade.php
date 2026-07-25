@extends('adminlte::page')
@section('title', 'Stock Valuation Report')
@section('content_header')@stop

@section('content')
@include('school.inventory.partials.header', ['activeTab' => 'reports'])

<div class="card card-outline card-warning">
    <div class="card-header"><h3 class="card-title">Stock Valuation &mdash; Filters</h3></div>
    <div class="card-body">
        <form method="GET" class="form-row align-items-end">
            <input type="hidden" name="filter" value="1">
            <div class="form-group col-md-3">
                <label>Category</label>
                <select name="category_id" class="form-control">
                    <option value="">All Categories</option>
                    @foreach($categories as $c)
                        <option value="{{ $c->id }}" @selected(request('category_id') == $c->id)>{{ $c->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="form-group col-md-3">
                <label>Item Type</label>
                <select name="item_type" class="form-control">
                    <option value="">All Types</option>
                    <option value="consumable" @selected(request('item_type') == 'consumable')>Consumable</option>
                    <option value="saleable" @selected(request('item_type') == 'saleable')>Saleable</option>
                </select>
            </div>
            <div class="form-group col-md-3">
                <div class="custom-control custom-checkbox mt-4">
                    <input type="checkbox" class="custom-control-input" id="active_only" name="active_only" value="1" @checked(request('active_only'))>
                    <label class="custom-control-label" for="active_only">Active items only</label>
                </div>
            </div>
            <div class="form-group col-md-3">
                <button class="btn btn-warning btn-block"><i class="fas fa-search mr-1"></i> Generate</button>
            </div>
        </form>
    </div>
</div>

@isset($data)
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h3 class="card-title">Valuation &mdash; Total Stock Value: <strong>₹{{ number_format($data['totalValue'], 2) }}</strong></h3>
        @include('school.inventory.reports.partials._export_buttons', ['pdf' => 'school.inventory.reports.stock-valuation.pdf', 'excel' => 'school.inventory.reports.stock-valuation.excel'])
    </div>
    <div class="card-body table-responsive p-0">
        <table class="table table-sm table-hover mb-0">
            <thead class="thead-light">
                <tr><th>Item</th><th>SKU</th><th>Unit</th><th class="text-right">Qty</th><th class="text-right">Unit Price</th><th class="text-right">Stock Value</th></tr>
            </thead>
            <tbody>
                @forelse($data['groups'] as $g)
                    <tr class="bg-light"><td colspan="6"><strong>{{ $g['category'] }}</strong></td></tr>
                    @foreach($g['items'] as $i)
                        <tr>
                            <td>{{ $i->name }}</td>
                            <td>{{ $i->sku ?? '—' }}</td>
                            <td>{{ $i->unit }}</td>
                            <td class="text-right">{{ $i->stock_quantity }}</td>
                            <td class="text-right">₹{{ number_format($i->unit_price, 2) }}</td>
                            <td class="text-right">₹{{ number_format($i->stock_value, 2) }}</td>
                        </tr>
                    @endforeach
                    <tr class="text-muted"><td colspan="3" class="text-right">Sub-total ({{ $g['category'] }})</td><td class="text-right">{{ $g['qty'] }}</td><td></td><td class="text-right">₹{{ number_format($g['value'], 2) }}</td></tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted py-4">No items match the selected filters.</td></tr>
                @endforelse
            </tbody>
            @if($data['groups']->isNotEmpty())
            <tfoot class="font-weight-bold">
                <tr><td colspan="3" class="text-right">Grand Total</td><td class="text-right">{{ $data['totalQty'] }}</td><td></td><td class="text-right">₹{{ number_format($data['totalValue'], 2) }}</td></tr>
            </tfoot>
            @endif
        </table>
    </div>
</div>
@endisset
@stop
