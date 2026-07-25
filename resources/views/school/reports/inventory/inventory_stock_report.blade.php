@extends('adminlte::page')
@section('title', 'Inventory Stock Report')

@section('content_header')
 <x-reports.quick-menu />
    <h3>Inventory: Stock Report</h3>
@stop

@section('content')

<div class="card card-primary card-outline">
    <div class="card-header"><h3 class="card-title">Filter Records</h3></div>
    <div class="card-body">
        <form action="{{ route('school.reports.inventory.inventory-stock-report') }}" method="GET">
            <input type="hidden" name="filter" value="1">
            <div class="row">
                <div class="col-md-4">
                    <x-adminlte-select name="category_id" label="Category">
                        <option value="">All Categories</option>
                        @foreach($categories as $category)
                            <option value="{{ $category->id }}" {{ request('category_id') == $category->id ? 'selected' : '' }}>{{ $category->name }}</option>
                        @endforeach
                    </x-adminlte-select>
                </div>
                <div class="col-md-2 d-flex align-items-end">
                    <button type="submit" class="btn btn-primary btn-block">Generate</button>
                </div>
            </div>
        </form>
    </div>
</div>

@if(isset($reportData))
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h3 class="card-title">Stock List</h3>
        <form action="{{ route('school.reports.inventory.export.inventory-stock-report') }}" method="POST">
            @csrf
            <input type="hidden" name="category_id" value="{{ request('category_id') }}">
            <button type="submit" class="btn btn-sm btn-default"><i class="fas fa-file-pdf"></i> Export to PDF</button>
        </form>
    </div>
    <div class="card-body">
        <table class="table table-bordered">
            <thead>
                <tr>
                    <th>Item Name</th>
                    <th>Category</th>
                    <th class="text-center">Stock Quantity</th>
                </tr>
            </thead>
            <tbody>
                @forelse($reportData['items'] as $item)
                <tr>
                    <td>{{ $item->name }}</td>
                    <td>{{ $item->category->name ?? 'N/A' }}</td>
                    <td class="text-center">
                        <span class="badge badge-{{ $item->stock_quantity < 10 ? 'danger' : 'success' }}">
                            {{ $item->stock_quantity }}
                        </span>
                    </td>
                </tr>
                @empty
                <tr><td colspan="3" class="text-center">No inventory items found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endif
@stop