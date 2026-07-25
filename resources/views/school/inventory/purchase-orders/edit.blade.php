@extends('adminlte::page')

@section('title', 'Edit Purchase Order')

@section('content_header')@stop

@section('content')
@include('school.inventory.partials.header', ['activeTab' => 'purchase-orders'])
@include('school.partials._alerts')

<div class="tpl-page-head mb-3 d-flex flex-wrap justify-content-between align-items-center">
    <div>
        <h4 class="mb-0">Edit Purchase Order</h4>
        <small class="text-muted">{{ $purchaseOrder->po_number }} &mdash; draft</small>
    </div>
    <a href="{{ route('school.inventory.purchase-orders.show', $purchaseOrder) }}" class="btn tpl-btn-ghost">
        <i class="fas fa-eye mr-1"></i> View PO
    </a>
</div>

<form action="{{ route('school.inventory.purchase-orders.update', $purchaseOrder) }}" method="POST">
    @csrf @method('PUT')
    @include('school.inventory.purchase-orders._form', ['order' => $purchaseOrder])
</form>
@stop

@section('js')
<script>
const PO_ITEMS = @json($items);
@php
    // Built here, not inline in @json(...): Blade's directive-argument parser cannot
    // follow a multi-line array literal and truncates it mid-way, emitting PHP that
    // does not parse. The page 500s and view:cache reports success regardless.
    $existingLines = old('items', $purchaseOrder->items->map(fn ($i) => [
        'inventory_item_id' => $i->inventory_item_id,
        'item_name'         => $i->item_name,
        'quantity_ordered'  => $i->quantity_ordered,
        'unit_cost'         => $i->unit_cost,
        'tax_rate'          => $i->tax_rate,
    ]));
@endphp
const EXISTING_LINES = @json($existingLines);
</script>
@include('school.inventory.purchase-orders._form_js')
@stop
