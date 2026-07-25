@extends('adminlte::page')

@section('title', 'Inventory Items')

@section('plugins.Datatables', true)

@section('content_header')@stop

@section('content')
@include('school.inventory.partials.header', ['activeTab' => 'items'])
@include('school.partials._alerts')

@php $currency = school_currency_symbol(Auth::user()->school ?? null); @endphp

{{-- Filters --}}
<div class="tpl-card no-hover tpl-form tpl-filter mb-3">
    <div class="tpl-card-body">
        <form method="GET" class="form-row align-items-end">
            <div class="col-md-3 col-6 form-group mb-2">
                <label>Category</label>
                <select name="category" class="form-control">
                    <option value="">All Categories</option>
                    @foreach($categories as $cat)
                        <option value="{{ $cat->id }}" {{ request('category') == $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2 col-6 form-group mb-2">
                <label>Type</label>
                <select name="type" class="form-control">
                    <option value="">All Types</option>
                    <option value="consumable" {{ request('type') == 'consumable' ? 'selected' : '' }}>Consumable</option>
                    <option value="saleable" {{ request('type') == 'saleable' ? 'selected' : '' }}>Saleable</option>
                </select>
            </div>
            <div class="col-md-3 col-6 form-group mb-2">
                <label>Stock Status</label>
                <select name="stock_status" class="form-control">
                    <option value="">All</option>
                    <option value="low" {{ request('stock_status') == 'low' ? 'selected' : '' }}>Low Stock</option>
                    <option value="out" {{ request('stock_status') == 'out' ? 'selected' : '' }}>Out of Stock</option>
                    <option value="expired" {{ request('stock_status') == 'expired' ? 'selected' : '' }}>Expired</option>
                </select>
            </div>
            <div class="col-md-4 col-6 form-group mb-2 d-flex" style="gap:8px;">
                <button type="submit" class="btn tpl-btn-primary"><i class="fas fa-filter mr-1"></i> Filter</button>
                @if(request()->hasAny(['category', 'type', 'stock_status']))
                    <a href="{{ route('school.inventory.items.index') }}" class="btn tpl-btn-ghost">Reset</a>
                @endif
            </div>
        </form>
    </div>
</div>

<table id="items-table" class="table tpl-table" style="width:100%">
    <thead>
        <tr>
            <th class="tpl-td-num">#</th>
            <th>Item</th>
            <th>SKU</th>
            <th>Category</th>
            <th>Type</th>
            <th>In Stock</th>
            <th class="text-right">Unit Price</th>
            <th>Expiry</th>
            <th>Status</th>
            <th class="text-right" style="width: 110px;">Actions</th>
        </tr>
    </thead>
    <tbody>
        @foreach($items as $item)
        <tr>
            <td class="tpl-td-num">{{ $loop->iteration }}</td>
            <td>
                <div class="d-flex align-items-center">
                    @if($item->image_url)
                        <img src="{{ $item->image_url }}" alt="" class="inv-thumb mr-2">
                    @else
                        <span class="inv-thumb inv-thumb-empty mr-2"><i class="fas fa-box"></i></span>
                    @endif
                    <span class="inv-name">{{ $item->name }}</span>
                </div>
            </td>
            <td class="inv-sku">{{ $item->sku ?: '—' }}</td>
            <td>{{ $item->category->name ?? '—' }}</td>
            <td>
                <span class="tpl-chip {{ $item->item_type === 'saleable' ? 'is-green' : 'is-muted' }}">
                    {{ ucfirst($item->item_type) }}
                </span>
            </td>
            <td class="text-nowrap" data-order="{{ $item->stock_quantity }}">
                <span class="inv-qty">{{ $item->stock_quantity }}</span>
                <span class="text-muted">{{ $item->unit }}</span>
                @if($item->is_low_stock)
                    <span class="tpl-chip is-amber ml-1" title="At or below minimum ({{ $item->minimum_stock_level }})">Low</span>
                @endif
            </td>
            <td class="text-right text-nowrap" data-order="{{ $item->unit_price ?? 0 }}">
                {{ $item->unit_price !== null ? $currency . number_format($item->unit_price, 2) : '—' }}
            </td>
            {{-- data-order keeps the expiry column sorting chronologically, not by the formatted string. --}}
            <td class="text-nowrap" data-order="{{ $item->expiry_date ? $item->expiry_date->timestamp : 0 }}">
                @if($item->expiry_date)
                    <span class="tpl-chip {{ $item->is_expired ? 'is-red' : 'is-muted' }}">
                        {{ $item->expiry_date->format('d M, Y') }}
                    </span>
                @else
                    —
                @endif
            </td>
            <td>
                <span class="tpl-chip {{ $item->is_active ? 'is-green' : 'is-muted' }}">
                    {{ $item->is_active ? 'Active' : 'Inactive' }}
                </span>
            </td>
            <td class="text-right text-nowrap">
                <a href="{{ route('school.inventory.items.edit', $item) }}" class="tpl-icon-btn" title="Edit item">
                    <i class="fas fa-pen"></i>
                </a>
                <form action="{{ route('school.inventory.items.destroy', $item) }}" method="POST" class="d-inline m-0"
                      onsubmit="return confirm('Delete this item? Stock and issue history will also be removed.');">
                    @csrf @method('DELETE')
                    <button type="submit" class="tpl-icon-btn is-danger" title="Delete item">
                        <i class="fas fa-trash"></i>
                    </button>
                </form>
            </td>
        </tr>
        @endforeach
    </tbody>
</table>

@if($items->isEmpty())
    <div class="tpl-card no-hover mt-3">
        <div class="tpl-empty">
            <div class="tpl-empty-ico"><i class="fas fa-box"></i></div>
            <div class="tpl-empty-title">No items found</div>
            <div class="tpl-empty-sub mb-3">
                @if(request()->hasAny(['category', 'type', 'stock_status']))
                    Nothing matched the selected filters.
                @else
                    Add your first stock item to start tracking inventory.
                @endif
            </div>
            @if(request()->hasAny(['category', 'type', 'stock_status']))
                <a href="{{ route('school.inventory.items.index') }}" class="btn tpl-btn-ghost">Clear filters</a>
            @else
                <a href="{{ route('school.inventory.items.create') }}" class="btn tpl-btn-primary">
                    <i class="fas fa-plus mr-1"></i> Add Item
                </a>
            @endif
        </div>
    </div>
@endif
@stop

@section('css')
<style>
    .inv-thumb {
        width: 34px;
        height: 34px;
        object-fit: cover;
        border-radius: 4px;
        flex-shrink: 0;
    }
    .inv-thumb-empty {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        background: var(--tpl-bg-soft);
        color: var(--tpl-text-muted);
        border: 1px solid var(--tpl-border);
    }
    .inv-name { font-weight: 600; color: var(--tpl-text); }
    .inv-sku { font-size: 12px; color: var(--tpl-text-3); font-family: ui-monospace, SFMono-Regular, Menlo, monospace; }
    .inv-qty { font-weight: 600; color: var(--tpl-text); }
</style>
@stop

@section('js')
<script>
$(document).ready(function() {
    tplDataTable('#items-table', {
        tplTitle: '<i class="fas fa-boxes"></i> All Items',
        tplView: { key: 'school-inventory-items' },
        columnDefs: [
            { targets: 0, orderable: false, searchable: false, className: 'tpl-td-num' },
            { targets: -1, orderable: false, searchable: false }
        ],
        order: [[1, 'asc']],
        language: { searchPlaceholder: 'Search items…' }
    });
});
</script>
@stop
