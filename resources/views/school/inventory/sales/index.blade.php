@extends('adminlte::page')

@section('title', 'Sales History')

@section('plugins.Datatables', true)

@section('content_header')@stop

@section('content')
@include('school.inventory.partials.header', ['activeTab' => 'sales'])
@include('school.partials._alerts')

@php $cur = school_currency_symbol(Auth::user()->school ?? null); @endphp

<table id="sales-table" class="table tpl-table" style="width:100%">
    <thead>
        <tr>
            <th class="tpl-td-num">#</th>
            <th>Invoice #</th>
            <th>Date</th>
            <th>Buyer</th>
            <th>Billing</th>
            <th class="text-right">Net</th>
            <th>Payment</th>
            <th>Status</th>
            <th class="text-right" style="width:110px;">Actions</th>
        </tr>
    </thead>
    <tbody>
        @foreach($sales as $sale)
        <tr>
            <td class="tpl-td-num">{{ $loop->iteration }}</td>
            <td class="sale-inv">{{ $sale->invoice_number }}</td>
            <td class="text-nowrap" data-order="{{ $sale->created_at->timestamp }}">
                {{ $sale->created_at->format('d M, Y') }}
                <div class="sale-sub">{{ $sale->created_at->format('h:i A') }}</div>
            </td>
            <td>{{ $sale->buyer_label }}</td>
            <td>
                @if($sale->isVendorOnBehalf())
                    <span class="tpl-chip is-amber">Vendor: {{ $sale->vendor->name ?? '—' }}</span>
                @else
                    <span class="tpl-chip is-muted">School</span>
                @endif
            </td>
            <td class="text-right text-nowrap sale-net" data-order="{{ (float) $sale->net_amount }}">
                {{ $cur }}{{ number_format((float) $sale->net_amount, 2) }}
            </td>
            <td class="text-nowrap">{{ strtoupper($sale->payment_mode) }}</td>
            <td>
                @php
                    $statusTone = $sale->status === 'completed' ? 'is-green'
                        : ($sale->status === 'refunded' ? 'is-red' : 'is-amber');
                @endphp
                <span class="tpl-chip {{ $statusTone }}">{{ ucfirst(str_replace('_', ' ', $sale->status)) }}</span>
            </td>
            <td class="text-right text-nowrap">
                <a href="{{ route('school.inventory.sales.show', $sale) }}" class="tpl-icon-btn" title="View sale">
                    <i class="fas fa-eye"></i>
                </a>
                <a href="{{ route('school.inventory.sales.invoice', $sale) }}" target="_blank" class="tpl-icon-btn" title="Print invoice">
                    <i class="fas fa-print"></i>
                </a>
            </td>
        </tr>
        @endforeach
    </tbody>
</table>

@if($sales->isEmpty())
    <div class="tpl-card no-hover mt-3">
        <div class="tpl-empty">
            <div class="tpl-empty-ico"><i class="fas fa-receipt"></i></div>
            <div class="tpl-empty-title">No sales yet</div>
            <div class="tpl-empty-sub mb-3">Completed sales and their invoices will be listed here.</div>
            <a href="{{ route('school.inventory.sales.create') }}" class="btn tpl-btn-primary">
                <i class="fas fa-cash-register mr-1"></i> Open Point of Sale
            </a>
        </div>
    </div>
@endif
@stop

@section('css')
<style>
    .sale-inv { font-weight: 600; color: var(--tpl-text); font-family: ui-monospace, SFMono-Regular, Menlo, monospace; font-size: 12.5px; }
    .sale-sub { font-size: 11.5px; color: var(--tpl-text-3); }
    .sale-net { font-weight: 600; color: var(--tpl-text); }
</style>
@stop

@section('js')
<script>
$(function () {
    tplDataTable('#sales-table', {
        tplTitle: '<i class="fas fa-receipt"></i> All Sales',
        tplView: { key: 'school-inventory-sales' },
        columnDefs: [
            { targets: 0, orderable: false, searchable: false, className: 'tpl-td-num' },
            { targets: -1, orderable: false, searchable: false }
        ],
        order: [[2, 'desc']],
        language: { searchPlaceholder: 'Search sales…' }
    });
});
</script>
@stop
