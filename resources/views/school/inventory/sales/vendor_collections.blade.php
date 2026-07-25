@extends('adminlte::page')

@section('title', 'Vendor Collections')

@section('plugins.Datatables', true)

@section('content_header')@stop

@section('content')
@include('school.inventory.partials.header', ['activeTab' => 'vendor-collections'])
@include('school.partials._alerts')

@php
    $cur = school_currency_symbol(Auth::user()->school ?? null);
    $taxIdName = auth()->user()->school->inventory_tax_id_name ?? 'GSTIN';
    $grandTotal = $collections->sum(fn ($c) => (float) $c->total);
@endphp

<div class="tpl-banner mb-3">
    <i class="fas fa-handshake"></i>
    These are completed sales billed under <strong>vendor-on-behalf</strong> mode. The amounts below are
    payable to each vendor &mdash; the school acts as a collection agent.
</div>

<table id="vc-table" class="table tpl-table" style="width:100%">
    <thead>
        <tr>
            <th class="tpl-td-num">#</th>
            <th>Vendor</th>
            <th>{{ $taxIdName }}</th>
            <th class="text-right">Sales</th>
            <th class="text-right">Total Collected</th>
            <th>Last Sale</th>
        </tr>
    </thead>
    <tbody>
        @foreach($collections as $c)
        <tr>
            <td class="tpl-td-num">{{ $loop->iteration }}</td>
            <td class="vc-vendor">{{ $c->vendor->name ?? 'Unknown Vendor' }}</td>
            {{-- vendor may be null (deleted), so stay null-safe here. --}}
            <td class="vc-taxid">{{ $c->vendor?->gstin ?: '—' }}</td>
            <td class="text-right">{{ $c->sale_count }}</td>
            <td class="text-right text-nowrap vc-total" data-order="{{ (float) $c->total }}">
                {{ $cur }}{{ number_format((float) $c->total, 2) }}
            </td>
            {{-- data-order keeps this column sorting chronologically. --}}
            <td class="text-nowrap" data-order="{{ optional($c->last_sale)->timestamp ?? 0 }}">
                {{ optional($c->last_sale)->format('d M, Y') ?? '—' }}
            </td>
        </tr>
        @endforeach
    </tbody>
    @if($collections->isNotEmpty())
        <tfoot>
            <tr>
                <th colspan="4" class="text-right">Total payable to vendors</th>
                <th class="text-right text-nowrap vc-total">{{ $cur }}{{ number_format($grandTotal, 2) }}</th>
                <th></th>
            </tr>
        </tfoot>
    @endif
</table>

@if($collections->isEmpty())
    <div class="tpl-card no-hover mt-3">
        <div class="tpl-empty">
            <div class="tpl-empty-ico"><i class="fas fa-handshake"></i></div>
            <div class="tpl-empty-title">No vendor collections</div>
            <div class="tpl-empty-sub">Sales billed on behalf of a vendor will be summarised here.</div>
        </div>
    </div>
@endif
@stop

@section('css')
<style>
    .vc-vendor { font-weight: 600; color: var(--tpl-text); }
    .vc-taxid { font-family: ui-monospace, SFMono-Regular, Menlo, monospace; font-size: 12.5px; color: var(--tpl-text-3); }
    .vc-total { font-weight: 700; color: var(--tpl-text); }

    #vc-table tfoot th {
        background: var(--tpl-bg-soft);
        border-top: 2px solid var(--tpl-border);
        font-size: 13px;
        padding: 11px 16px;
    }
</style>
@stop

@section('js')
<script>
$(function () {
    tplDataTable('#vc-table', {
        tplTitle: '<i class="fas fa-handshake"></i> Amounts Collected on Behalf of Vendors',
        tplView: { key: 'school-inventory-vendor-collections' },
        columnDefs: [
            { targets: 0, orderable: false, searchable: false, className: 'tpl-td-num' }
        ],
        order: [[4, 'desc']],
        language: { searchPlaceholder: 'Search vendors…' }
    });
});
</script>
@stop
