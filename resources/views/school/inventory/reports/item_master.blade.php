@extends('adminlte::page')
@section('title', 'Item Master / Catalog')
@section('content_header')@stop

@section('content')
@include('school.inventory.partials.header', ['activeTab' => 'reports'])

<div class="card card-outline card-warning">
    <div class="card-header"><h3 class="card-title">Item Master &mdash; Filters</h3></div>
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
                <label>Status</label>
                <select name="status" class="form-control">
                    <option value="">All</option>
                    <option value="active" @selected(request('status') == 'active')>Active</option>
                    <option value="inactive" @selected(request('status') == 'inactive')>Inactive</option>
                </select>
            </div>
            <div class="form-group col-md-3">
                <button class="btn btn-warning btn-block"><i class="fas fa-search mr-1"></i> Generate</button>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h3 class="card-title">{{ $items->count() }} item(s)</h3>
        @include('school.inventory.reports.partials._export_buttons', ['pdf' => 'school.inventory.reports.item-master.pdf', 'excel' => 'school.inventory.reports.item-master.excel'])
    </div>
    <div class="card-body table-responsive p-0">
        <table class="table table-sm table-hover mb-0">
            <thead class="thead-light">
                <tr><th>Item</th><th>SKU</th><th>Category</th><th>Type</th><th>Unit</th><th class="text-right">Unit Price</th><th class="text-right">Selling</th><th class="text-right">Stock</th><th>Location</th><th>Active</th></tr>
            </thead>
            <tbody>
                @forelse($items as $i)
                    <tr>
                        <td>{{ $i->name }}</td>
                        <td>{{ $i->sku ?? '—' }}</td>
                        <td>{{ $i->category->name ?? 'N/A' }}</td>
                        <td>{{ ucfirst($i->item_type) }}</td>
                        <td>{{ $i->unit }}</td>
                        <td class="text-right">₹{{ number_format($i->unit_price, 2) }}</td>
                        <td class="text-right">{{ $i->selling_price !== null ? '₹' . number_format($i->selling_price, 2) : '—' }}</td>
                        <td class="text-right">{{ $i->stock_quantity }}</td>
                        <td>{{ $i->location ?? '—' }}</td>
                        <td>@if($i->is_active)<span class="badge badge-success">Yes</span>@else<span class="badge badge-secondary">No</span>@endif</td>
                    </tr>
                @empty
                    <tr><td colspan="10" class="text-center text-muted py-4">No items match.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@stop
