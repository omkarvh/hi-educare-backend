@extends('adminlte::page')

@section('title', 'PO ' . $purchaseOrder->po_number)

@section('content_header')@stop

@section('content')
@include('school.inventory.partials.header', ['activeTab' => 'purchase-orders'])
@include('school.partials._alerts')

@php
    $cur = school_currency_symbol(Auth::user()->school ?? null);
    $po = $purchaseOrder;
    $tones = [
        'draft'              => 'is-muted',
        'sent'               => 'is-blue',
        'partially_received' => 'is-amber',
        'received'           => 'is-green',
        'cancelled'          => 'is-red',
    ];
    $taxName = auth()->user()->school->inventory_tax_name ?? 'GST';
    $paid = $po->totalPaid();
    $balance = (float) $po->total_amount - $paid;
@endphp

<div class="tpl-card no-hover mb-3">
    <div class="tpl-card-head">
        <h5 class="tpl-card-title">
            <i class="fas fa-file-invoice"></i>
            <span class="po-number">{{ $po->po_number }}</span>
            <span class="tpl-chip {{ $tones[$po->status] ?? 'is-muted' }}">{{ ucfirst(str_replace('_', ' ', $po->status)) }}</span>
        </h5>
        <div class="d-flex flex-wrap" style="gap:8px;">
            <a href="{{ route('school.inventory.purchase-orders.index') }}" class="btn tpl-btn-ghost btn-sm">
                <i class="fas fa-arrow-left mr-1"></i> Back
            </a>
            @if($po->status === 'draft')
                <a href="{{ route('school.inventory.purchase-orders.edit', $po) }}" class="btn tpl-btn-ghost btn-sm">
                    <i class="fas fa-pen mr-1"></i> Edit
                </a>
                @can('inventory.purchase.approve')
                <form action="{{ route('school.inventory.purchase-orders.approve', $po) }}" method="POST" class="d-inline m-0"
                      onsubmit="return confirm('Approve this PO? It can then receive goods.');">
                    @csrf @method('PUT')
                    <button type="submit" class="btn tpl-btn-primary btn-sm"><i class="fas fa-check mr-1"></i> Approve</button>
                </form>
                @endcan
            @endif
            @if($po->isReceivable())
                <a href="{{ route('school.inventory.grns.create', $po) }}" class="btn tpl-btn-primary btn-sm">
                    <i class="fas fa-dolly mr-1"></i> Receive Goods
                </a>
            @endif
            @if(!in_array($po->status, ['received', 'cancelled']) && !$po->items->where('quantity_received', '>', 0)->count())
                <form action="{{ route('school.inventory.purchase-orders.cancel', $po) }}" method="POST" class="d-inline m-0"
                      onsubmit="return confirm('Cancel this purchase order?');">
                    @csrf @method('PUT')
                    <button type="submit" class="btn tpl-btn-ghost btn-sm text-danger"><i class="fas fa-ban mr-1"></i> Cancel</button>
                </form>
            @endif
        </div>
    </div>

    <div class="tpl-card-body">
        <div class="row mb-3">
            <div class="col-md-6">
                <dl class="po-meta">
                    <dt>Supplier</dt><dd>{{ $po->supplier->name ?? '—' }}</dd>
                    <dt>Order Date</dt><dd>{{ optional($po->order_date)->format('d M, Y') ?? '—' }}</dd>
                    <dt>Expected</dt><dd>{{ optional($po->expected_delivery_date)->format('d M, Y') ?? '—' }}</dd>
                </dl>
            </div>
            <div class="col-md-6">
                <dl class="po-meta">
                    <dt>Created by</dt><dd>{{ $po->createdBy->name ?? '—' }}</dd>
                    <dt>Approved by</dt>
                    <dd>
                        {{ $po->approvedBy->name ?? '—' }}
                        @if($po->approved_at)<span class="text-muted">· {{ $po->approved_at->format('d M, Y') }}</span>@endif
                    </dd>
                </dl>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table tpl-table po-lines mb-0">
                <thead>
                    <tr>
                        <th>Item</th>
                        <th class="text-right">Ordered</th>
                        <th class="text-right">Received</th>
                        <th class="text-right">Unit Cost</th>
                        <th class="text-right">{{ $taxName }} %</th>
                        <th class="text-right">Line Total</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($po->items as $line)
                    <tr>
                        <td class="po-item">{{ $line->item_name }}</td>
                        <td class="text-right">{{ $line->quantity_ordered }}</td>
                        <td class="text-right text-nowrap">
                            {{ $line->quantity_received }}
                            @if($line->quantity_received >= $line->quantity_ordered)
                                <i class="fas fa-check text-success ml-1" title="Fully received"></i>
                            @elseif($line->quantity_received > 0)
                                <span class="tpl-chip is-amber ml-1">partial</span>
                            @endif
                        </td>
                        <td class="text-right text-nowrap">{{ $cur }}{{ number_format((float) $line->unit_cost, 2) }}</td>
                        <td class="text-right text-nowrap">{{ rtrim(rtrim(number_format((float) $line->tax_rate, 2), '0'), '.') }}%</td>
                        <td class="text-right text-nowrap po-line-total">{{ $cur }}{{ number_format((float) $line->line_total, 2) }}</td>
                    </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="5" class="text-right">Subtotal</td>
                        <td class="text-right text-nowrap">{{ $cur }}{{ number_format((float) $po->sub_total, 2) }}</td>
                    </tr>
                    <tr>
                        <td colspan="5" class="text-right">Tax</td>
                        <td class="text-right text-nowrap">{{ $cur }}{{ number_format((float) $po->tax_amount, 2) }}</td>
                    </tr>
                    <tr class="po-grand">
                        <td colspan="5" class="text-right">Total</td>
                        <td class="text-right text-nowrap">{{ $cur }}{{ number_format((float) $po->total_amount, 2) }}</td>
                    </tr>
                </tfoot>
            </table>
        </div>

        @if($po->terms || $po->notes)
            <div class="po-notes mt-3">
                @if($po->terms)<div><strong>Terms:</strong> {{ $po->terms }}</div>@endif
                @if($po->notes)<div><strong>Notes:</strong> {{ $po->notes }}</div>@endif
            </div>
        @endif
    </div>
</div>

<div class="row">
    {{-- Goods receipts --}}
    <div class="col-lg-7 mb-3">
        <div class="tpl-card no-hover h-100">
            <div class="tpl-card-head">
                <h5 class="tpl-card-title"><i class="fas fa-dolly"></i> Goods Receipts</h5>
                <span class="tpl-chip is-muted">{{ $po->grns->count() }}</span>
            </div>
            <div class="table-responsive">
                <table class="table tpl-table mb-0">
                    <thead>
                        <tr>
                            <th>GRN #</th>
                            <th>Date</th>
                            <th>By</th>
                            <th class="text-right"></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($po->grns as $grn)
                        <tr>
                            <td class="po-number">{{ $grn->grn_number }}</td>
                            <td class="text-nowrap">{{ optional($grn->received_date)->format('d M, Y') ?? '—' }}</td>
                            <td>{{ $grn->receivedBy->name ?? '—' }}</td>
                            <td class="text-right">
                                <a href="{{ route('school.inventory.grns.show', $grn) }}" class="tpl-icon-btn" title="View receipt">
                                    <i class="fas fa-eye"></i>
                                </a>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="4" class="p-0">
                                <div class="tpl-empty">
                                    <div class="tpl-empty-ico"><i class="fas fa-dolly"></i></div>
                                    <div class="tpl-empty-title">No goods received yet</div>
                                    <div class="tpl-empty-sub">Receipts recorded against this PO will appear here.</div>
                                </div>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- Payment summary --}}
    <div class="col-lg-5 mb-3">
        <div class="tpl-card no-hover h-100">
            <div class="tpl-card-head">
                <h5 class="tpl-card-title"><i class="fas fa-money-check-alt"></i> Payments</h5>
            </div>
            <div class="tpl-card-body">
                <div class="po-total-row"><span>PO Total</span><strong>{{ $cur }}{{ number_format((float) $po->total_amount, 2) }}</strong></div>
                <div class="po-total-row"><span>Paid</span><strong class="text-success">{{ $cur }}{{ number_format($paid, 2) }}</strong></div>
                <div class="po-total-row is-balance">
                    <span>Balance</span>
                    <strong class="{{ $balance > 0 ? 'text-danger' : 'text-success' }}">{{ $cur }}{{ number_format($balance, 2) }}</strong>
                </div>
                <a href="{{ route('school.inventory.supplier-payments.index') }}" class="btn tpl-btn-ghost btn-block mt-3">
                    <i class="fas fa-money-bill-wave mr-1"></i> Record / View Payments
                </a>
            </div>
        </div>
    </div>
</div>
@stop

@section('css')
<style>
    .po-number { font-family: ui-monospace, SFMono-Regular, Menlo, monospace; font-size: 12.5px; font-weight: 600; color: var(--tpl-text); }
    .po-item { font-weight: 600; color: var(--tpl-text); }
    .po-line-total { font-weight: 600; color: var(--tpl-text); }

    /* Header meta as label/value pairs rather than bolded paragraphs. */
    .po-meta { display: grid; grid-template-columns: 130px 1fr; gap: 6px 12px; margin: 0; font-size: 13px; }
    .po-meta dt { font-weight: 600; color: var(--tpl-text-3); }
    .po-meta dd { margin: 0; color: var(--tpl-text); }

    .po-lines tfoot td {
        background: var(--tpl-bg-soft);
        border-top: 1px solid var(--tpl-border);
        font-size: 13px;
        padding: 9px 16px;
        color: var(--tpl-text-2);
    }
    .po-lines tfoot tr.po-grand td {
        border-top: 2px solid var(--tpl-border);
        font-weight: 700;
        font-size: 14px;
        color: var(--tpl-text);
    }

    .po-total-row {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 8px 0;
        font-size: 13px;
        color: var(--tpl-text-2);
        border-bottom: 1px solid var(--tpl-divider);
    }
    .po-total-row.is-balance {
        border-bottom: 0;
        border-top: 2px solid var(--tpl-border);
        margin-top: 4px;
        padding-top: 12px;
        font-size: 15px;
    }
    .po-total-row.is-balance strong { font-size: 1.15rem; }

    .po-notes { font-size: 13px; color: var(--tpl-text-3); }
    .po-notes strong { color: var(--tpl-text-2); }
</style>
@stop
