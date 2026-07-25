@extends('adminlte::page')
@section('title', 'Dead Stock Report')
@section('content_header')@stop

@section('content')
@include('school.inventory.partials.header', ['activeTab' => 'reports'])

<div class="card card-outline card-warning">
    <div class="card-header"><h3 class="card-title">Dead Stock / Non-moving &mdash; Filters</h3></div>
    <div class="card-body">
        <form method="GET" class="form-row align-items-end">
            <input type="hidden" name="filter" value="1">
            <div class="form-group col-md-3">
                <label>No movement in last (days)</label>
                <input type="number" name="days" min="1" class="form-control" value="{{ request('days', 90) }}">
            </div>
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

@isset($data)
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h3 class="card-title">{{ $data['items']->count() }} non-moving item(s) in {{ $data['days'] }} days</h3>
        @include('school.inventory.reports.partials._export_buttons', ['pdf' => 'school.inventory.reports.dead-stock.pdf', 'excel' => 'school.inventory.reports.dead-stock.excel'])
    </div>
    <div class="card-body table-responsive p-0">
        <table class="table table-sm table-hover mb-0">
            <thead class="thead-light">
                <tr><th>Item</th><th>Category</th><th>Unit</th><th class="text-right">Stock</th><th class="text-right">Stock Value</th></tr>
            </thead>
            <tbody>
                @forelse($data['items'] as $i)
                    <tr>
                        <td>{{ $i->name }}</td>
                        <td>{{ $i->category->name ?? 'N/A' }}</td>
                        <td>{{ $i->unit }}</td>
                        <td class="text-right">{{ $i->stock_quantity }}</td>
                        <td class="text-right">₹{{ number_format($i->stock_value, 2) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center text-muted py-4">No dead stock found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endisset
@stop
