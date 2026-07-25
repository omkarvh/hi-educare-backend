@extends('adminlte::page')

@section('title', $grn->grn_number)

@section('content_header')@stop

@section('content')
@include('school.inventory.partials.header', ['activeTab' => 'grns'])
@include('school.partials._alerts')

@php
    $totalReceived = $grn->items->sum('quantity_received');
    $totalRejected = $grn->items->sum('quantity_rejected');
@endphp

<div class="tpl-card no-hover">
    <div class="tpl-card-head">
        <h5 class="tpl-card-title">
            <i class="fas fa-dolly"></i>
            <span class="grn-number">{{ $grn->grn_number }}</span>
            @if($totalRejected > 0)
                <span class="tpl-chip is-amber">{{ $totalRejected }} rejected</span>
            @endif
        </h5>
        <div class="d-flex flex-wrap" style="gap:8px;">
            <a href="{{ route('school.inventory.grns.index') }}" class="btn tpl-btn-ghost btn-sm">
                <i class="fas fa-arrow-left mr-1"></i> Back
            </a>
            <a href="{{ route('school.inventory.purchase-orders.show', $grn->inventory_purchase_order_id) }}" class="btn tpl-btn-ghost btn-sm">
                <i class="fas fa-file-invoice mr-1"></i> View PO {{ $grn->purchaseOrder->po_number ?? '' }}
            </a>
        </div>
    </div>

    <div class="tpl-card-body">
        <div class="row mb-3">
            <div class="col-md-6">
                <dl class="grn-meta">
                    <dt>Supplier</dt><dd>{{ $grn->purchaseOrder->supplier->name ?? '—' }}</dd>
                    <dt>Received Date</dt><dd>{{ optional($grn->received_date)->format('d M, Y') ?? '—' }}</dd>
                </dl>
            </div>
            <div class="col-md-6">
                <dl class="grn-meta">
                    <dt>Received by</dt><dd>{{ $grn->receivedBy->name ?? '—' }}</dd>
                    <dt>Purchase Order</dt><dd class="grn-po">{{ $grn->purchaseOrder->po_number ?? '—' }}</dd>
                </dl>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table tpl-table mb-0">
                <thead>
                    <tr>
                        <th>Item</th>
                        <th class="text-right">Received</th>
                        <th class="text-right">Rejected</th>
                        <th>Rejection Reason</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($grn->items as $line)
                    <tr>
                        <td class="grn-item">{{ $line->item_name }}</td>
                        <td class="text-right grn-qty">{{ $line->quantity_received }}</td>
                        <td class="text-right">
                            @if($line->quantity_rejected > 0)
                                <span class="tpl-chip is-red">{{ $line->quantity_rejected }}</span>
                            @else
                                <span class="text-muted">0</span>
                            @endif
                        </td>
                        <td>{{ $line->rejection_reason ?: '—' }}</td>
                    </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr>
                        <th class="text-right">Total</th>
                        <th class="text-right">{{ $totalReceived }}</th>
                        <th class="text-right">{{ $totalRejected }}</th>
                        <th></th>
                    </tr>
                </tfoot>
            </table>
        </div>

        @if($grn->remarks)
            <div class="grn-notes mt-3"><strong>Remarks:</strong> {{ $grn->remarks }}</div>
        @endif
    </div>
</div>
@stop

@section('css')
<style>
    .grn-number { font-family: ui-monospace, SFMono-Regular, Menlo, monospace; font-size: 12.5px; font-weight: 600; color: var(--tpl-text); }
    .grn-po { font-family: ui-monospace, SFMono-Regular, Menlo, monospace; font-size: 12.5px; }
    .grn-item { font-weight: 600; color: var(--tpl-text); }
    .grn-qty { font-weight: 600; color: var(--tpl-text); }

    /* Header meta as label/value pairs rather than bolded paragraphs. */
    .grn-meta { display: grid; grid-template-columns: 130px 1fr; gap: 6px 12px; margin: 0; font-size: 13px; }
    .grn-meta dt { font-weight: 600; color: var(--tpl-text-3); }
    .grn-meta dd { margin: 0; color: var(--tpl-text); }

    table tfoot th {
        background: var(--tpl-bg-soft);
        border-top: 2px solid var(--tpl-border);
        font-size: 13px;
        padding: 10px 16px;
        color: var(--tpl-text);
    }

    .grn-notes { font-size: 13px; color: var(--tpl-text-3); }
    .grn-notes strong { color: var(--tpl-text-2); }
</style>
@stop
