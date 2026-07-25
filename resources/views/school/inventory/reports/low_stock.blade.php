@extends('adminlte::page')
@section('title', 'Low Stock / Reorder Report')
@section('content_header')@stop

@section('content')
@include('school.inventory.partials.header', ['activeTab' => 'reports'])

<div class="card card-outline card-warning">
    <div class="card-header"><h3 class="card-title">Low Stock / Reorder &mdash; Filters</h3></div>
    <div class="card-body">
        <form method="GET" class="form-row align-items-end">
            <input type="hidden" name="filter" value="1">
            <div class="form-group col-md-4">
                <label>Category</label>
                <select name="category_id" class="form-control">
                    <option value="">All Categories</option>
                    @foreach($categories as $c)
                        <option value="{{ $c->id }}" @selected(request('category_id') == $c->id)>{{ $c->name }}</option>
                    @endforeach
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
        <h3 class="card-title">{{ $items->count() }} item(s) need reordering</h3>
        @include('school.inventory.reports.partials._export_buttons', ['pdf' => 'school.inventory.reports.low-stock.pdf', 'excel' => 'school.inventory.reports.low-stock.excel'])
    </div>
    <div class="card-body table-responsive p-0">
        <table class="table table-sm table-hover mb-0">
            <thead class="thead-light">
                <tr><th>Item</th><th>Category</th><th>Unit</th><th class="text-right">In Stock</th><th class="text-right">Min Level</th><th class="text-right">Shortfall</th></tr>
            </thead>
            <tbody>
                @forelse($items as $i)
                    <tr>
                        <td>{{ $i->name }}</td>
                        <td>{{ $i->category->name ?? 'N/A' }}</td>
                        <td>{{ $i->unit }}</td>
                        <td class="text-right"><span class="badge badge-danger">{{ $i->stock_quantity }}</span></td>
                        <td class="text-right">{{ $i->minimum_stock_level }}</td>
                        <td class="text-right text-danger font-weight-bold">{{ max(0, $i->minimum_stock_level - $i->stock_quantity) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted py-4">No low-stock items. 🎉</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@stop
