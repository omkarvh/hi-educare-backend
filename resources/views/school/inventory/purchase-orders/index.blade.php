@extends('adminlte::page')

@section('title', 'Purchase Orders')

@section('plugins.Datatables', true)

@section('content_header')@stop

@section('content')
@include('school.inventory.partials.header', ['activeTab' => 'purchase-orders'])
@include('school.partials._alerts')

@php
    $cur = school_currency_symbol(Auth::user()->school ?? null);
    // Chip tone per PO status.
    $tones = [
        'draft'              => 'is-muted',
        'sent'               => 'is-blue',
        'partially_received' => 'is-amber',
        'received'           => 'is-green',
        'cancelled'          => 'is-red',
    ];
@endphp

<div class="d-flex justify-content-end mb-3">
    <a href="{{ route('school.inventory.purchase-orders.create') }}" class="btn tpl-btn-primary">
        <i class="fas fa-plus mr-1"></i> New PO
    </a>
</div>

<table id="po-table" class="table tpl-table" style="width:100%">
    <thead>
        <tr>
            <th class="tpl-td-num">#</th>
            <th>PO #</th>
            <th>Supplier</th>
            <th>Order Date</th>
            <th class="text-center">Items</th>
            <th class="text-right">Total</th>
            <th>Status</th>
            <th class="text-right" style="width:80px;">View</th>
        </tr>
    </thead>
    <tbody>
        @foreach($orders as $po)
        <tr>
            <td class="tpl-td-num">{{ $loop->iteration }}</td>
            <td class="po-number">{{ $po->po_number }}</td>
            <td>{{ $po->supplier->name ?? '—' }}</td>
            <td class="text-nowrap" data-order="{{ optional($po->order_date)->timestamp ?? 0 }}">
                {{ optional($po->order_date)->format('d M, Y') ?? '—' }}
            </td>
            <td class="text-center">{{ $po->items_count }}</td>
            <td class="text-right text-nowrap po-total" data-order="{{ (float) $po->total_amount }}">
                {{ $cur }}{{ number_format((float) $po->total_amount, 2) }}
            </td>
            <td>
                <span class="tpl-chip {{ $tones[$po->status] ?? 'is-muted' }}">
                    {{ ucfirst(str_replace('_', ' ', $po->status)) }}
                </span>
            </td>
            <td class="text-right text-nowrap">
                <a href="{{ route('school.inventory.purchase-orders.show', $po) }}" class="tpl-icon-btn" title="View purchase order">
                    <i class="fas fa-eye"></i>
                </a>
            </td>
        </tr>
        @endforeach
    </tbody>
</table>

@if($orders->isEmpty())
    <div class="tpl-card no-hover mt-3">
        <div class="tpl-empty">
            <div class="tpl-empty-ico"><i class="fas fa-file-invoice"></i></div>
            <div class="tpl-empty-title">No purchase orders</div>
            <div class="tpl-empty-sub mb-3">Raise a PO to order stock from a supplier and track what arrives.</div>
            <a href="{{ route('school.inventory.purchase-orders.create') }}" class="btn tpl-btn-primary">
                <i class="fas fa-plus mr-1"></i> New PO
            </a>
        </div>
    </div>
@endif
@stop

@section('css')
<style>
    .po-number { font-weight: 600; color: var(--tpl-text); font-family: ui-monospace, SFMono-Regular, Menlo, monospace; font-size: 12.5px; }
    .po-total { font-weight: 600; color: var(--tpl-text); }
</style>
@stop

@section('js')
<script>
$(function () {
    tplDataTable('#po-table', {
        tplTitle: '<i class="fas fa-file-invoice"></i> All Purchase Orders',
        tplView: { key: 'school-inventory-purchase-orders' },
        columnDefs: [
            { targets: 0, orderable: false, searchable: false, className: 'tpl-td-num' },
            { targets: -1, orderable: false, searchable: false }
        ],
        order: [[3, 'desc']],
        language: { searchPlaceholder: 'Search purchase orders…' }
    });
});
</script>
@stop
