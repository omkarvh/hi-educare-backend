@extends('adminlte::page')

@section('title', 'Goods Receipts')

@section('plugins.Datatables', true)

@section('content_header')@stop

@section('content')
@include('school.inventory.partials.header', ['activeTab' => 'grns'])
@include('school.partials._alerts')

<table id="grn-table" class="table tpl-table" style="width:100%">
    <thead>
        <tr>
            <th class="tpl-td-num">#</th>
            <th>GRN #</th>
            <th>PO #</th>
            <th>Supplier</th>
            <th>Received Date</th>
            <th class="text-center">Lines</th>
            <th>By</th>
            <th class="text-right" style="width:80px;">View</th>
        </tr>
    </thead>
    <tbody>
        @foreach($grns as $grn)
        <tr>
            <td class="tpl-td-num">{{ $loop->iteration }}</td>
            <td class="grn-number">{{ $grn->grn_number }}</td>
            <td class="grn-po">{{ $grn->purchaseOrder->po_number ?? '—' }}</td>
            <td>{{ $grn->purchaseOrder->supplier->name ?? '—' }}</td>
            <td class="text-nowrap" data-order="{{ optional($grn->received_date)->timestamp ?? 0 }}">
                {{ optional($grn->received_date)->format('d M, Y') ?? '—' }}
            </td>
            <td class="text-center">{{ $grn->items_count }}</td>
            <td>{{ $grn->receivedBy->name ?? '—' }}</td>
            <td class="text-right text-nowrap">
                <a href="{{ route('school.inventory.grns.show', $grn) }}" class="tpl-icon-btn" title="View goods receipt">
                    <i class="fas fa-eye"></i>
                </a>
            </td>
        </tr>
        @endforeach
    </tbody>
</table>

@if($grns->isEmpty())
    <div class="tpl-card no-hover mt-3">
        <div class="tpl-empty">
            <div class="tpl-empty-ico"><i class="fas fa-dolly"></i></div>
            <div class="tpl-empty-title">No goods receipts</div>
            <div class="tpl-empty-sub mb-3">Receipts are created when stock arrives against an approved purchase order.</div>
            <a href="{{ route('school.inventory.purchase-orders.index') }}" class="btn tpl-btn-ghost">
                <i class="fas fa-file-invoice mr-1"></i> Go to Purchase Orders
            </a>
        </div>
    </div>
@endif
@stop

@section('css')
<style>
    .grn-number { font-weight: 600; color: var(--tpl-text); font-family: ui-monospace, SFMono-Regular, Menlo, monospace; font-size: 12.5px; }
    .grn-po { font-family: ui-monospace, SFMono-Regular, Menlo, monospace; font-size: 12px; color: var(--tpl-text-3); }
</style>
@stop

@section('js')
<script>
$(function () {
    tplDataTable('#grn-table', {
        tplTitle: '<i class="fas fa-dolly"></i> Goods Received Notes',
        tplView: { key: 'school-inventory-grns' },
        columnDefs: [
            { targets: 0, orderable: false, searchable: false, className: 'tpl-td-num' },
            { targets: -1, orderable: false, searchable: false }
        ],
        order: [[4, 'desc']],
        language: { searchPlaceholder: 'Search receipts…' }
    });
});
</script>
@stop
