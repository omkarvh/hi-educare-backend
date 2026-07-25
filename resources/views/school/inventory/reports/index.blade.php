@extends('adminlte::page')

@section('title', 'Inventory Reports')

@section('content_header')@stop

@section('css')
<style>
    .rpt-section-title {
        font-family: 'Inter', sans-serif; font-weight: 700; color: #0f172a;
        font-size: 1.05rem; margin: 22px 0 12px; display: flex; align-items: center;
    }
    .rpt-section-title i { color: #f59e0b; margin-right: 8px; }
    .rpt-card {
        display: block; height: 100%; background: #fff; border: 1px solid #eae7e1;
        border-radius: 10px; padding: 16px 18px; text-decoration: none;
        transition: transform .15s ease, box-shadow .15s ease, border-color .15s ease;
        font-family: 'Inter', sans-serif;
    }
    .rpt-card:hover { transform: translateY(-3px); box-shadow: 0 8px 18px rgba(0,0,0,.06); border-color: #d6d2c4; text-decoration: none; }
    .rpt-card .rpt-icon {
        width: 40px; height: 40px; border-radius: 8px; display: inline-flex;
        align-items: center; justify-content: center; font-size: 1rem; margin-bottom: 10px;
        background: #fff7ed; color: #d97706;
    }
    .rpt-card h6 { font-weight: 600; color: #0f172a; margin: 0 0 4px; font-size: .95rem; }
    .rpt-card p { color: #64748b; font-size: .8rem; margin: 0; line-height: 1.35; }
    .rpt-col { margin-bottom: 18px; }
</style>
@stop

@section('content')
@include('school.inventory.partials.header', ['activeTab' => 'reports'])

@php
    $sections = [
        ['Stock & Items', 'fas fa-boxes', [
            ['stock-valuation', 'fas fa-coins', 'Stock Valuation', 'On-hand value by category with totals.'],
            ['low-stock', 'fas fa-exclamation-triangle', 'Low Stock / Reorder', 'Items at or below their minimum level.'],
            ['expiry', 'fas fa-calendar-times', 'Expiry Report', 'Expired and soon-to-expire items.'],
            ['item-master', 'fas fa-list', 'Item Master / Catalog', 'Full item directory with prices & SKUs.'],
            ['stock-ledger', 'fas fa-book', 'Stock Ledger', 'Per-item movement with running balance.'],
            ['dead-stock', 'fas fa-hourglass-half', 'Dead Stock', 'Items with no movement in a period.'],
        ]],
        ['Transactions', 'fas fa-exchange-alt', [
            ['stock-additions', 'fas fa-arrow-down', 'Stock Additions', 'Goods added to stock with cost.'],
            ['issues', 'fas fa-share-square', 'Issue & Return Register', 'Items issued to staff/students/depts.'],
            ['adjustments', 'fas fa-sliders-h', 'Stock Adjustments', 'Damaged / lost / corrections by reason.'],
            ['consumption', 'fas fa-fire', 'Consumption Report', 'Outward usage by category & recipient.'],
        ]],
        ['Sales / POS', 'fas fa-cash-register', [
            ['sales-register', 'fas fa-receipt', 'Sales Register', 'Every sale with totals & payment mode.'],
            ['sales-summary', 'fas fa-chart-pie', 'Sales Summary', 'Totals by day, item & payment mode.'],
            ['tax', 'fas fa-percent', 'Tax (GST) Report', 'Tax collected per invoice & period.'],
            ['refunds', 'fas fa-undo', 'Refunds Report', 'Refunded sales over a period.'],
            ['vendor-collections', 'fas fa-handshake', 'Vendor Collections', 'Amounts collected on vendors\' behalf.'],
        ]],
        ['Procurement', 'fas fa-truck-loading', [
            ['purchase-orders', 'fas fa-file-invoice', 'Purchase Orders', 'POs by status & supplier, ordered vs received.'],
            ['grns', 'fas fa-dolly', 'Goods Received (GRN)', 'Receipts logged against purchase orders.'],
            ['outstanding', 'fas fa-balance-scale', 'Supplier Outstanding', 'Payables: PO total vs paid, balance due.'],
            ['payments', 'fas fa-money-check-alt', 'Supplier Payments', 'Payments made to suppliers.'],
            ['supplier-ledger', 'fas fa-book-open', 'Supplier Ledger', 'Per-supplier billed vs paid with balance.'],
        ]],
    ];
@endphp

@foreach($sections as [$title, $icon, $cards])
    <div class="rpt-section-title"><i class="{{ $icon }}"></i> {{ $title }}</div>
    <div class="row">
        @foreach($cards as [$route, $cardIcon, $name, $desc])
            <div class="col-md-4 col-lg-3 rpt-col">
                <a href="{{ route('school.inventory.reports.' . $route) }}" class="rpt-card">
                    <span class="rpt-icon"><i class="{{ $cardIcon }}"></i></span>
                    <h6>{{ $name }}</h6>
                    <p>{{ $desc }}</p>
                </a>
            </div>
        @endforeach
    </div>
@endforeach
@stop
