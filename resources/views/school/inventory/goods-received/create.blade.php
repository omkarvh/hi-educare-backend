@extends('adminlte::page')

@section('title', 'Receive Goods — ' . $purchaseOrder->po_number)

@section('content_header')@stop

@section('content')
@include('school.inventory.partials.header', ['activeTab' => 'purchase-orders'])
@include('school.partials._alerts')

@php $po = $purchaseOrder; @endphp

<form action="{{ route('school.inventory.grns.store', $po) }}" method="POST">
    @csrf
    <div class="tpl-card no-hover tpl-form">
        <div class="tpl-card-head">
            <h5 class="tpl-card-title">
                <i class="fas fa-dolly"></i>
                Receive Goods against <span class="grn-po">{{ $po->po_number }}</span>
            </h5>
            <span class="tpl-chip is-muted">{{ $po->supplier->name ?? '—' }}</span>
        </div>

        <div class="tpl-card-body">
            <div class="row">
                <div class="col-md-4 form-group">
                    <label for="received_date">Received Date <span class="text-danger">*</span></label>
                    <input type="date" name="received_date" id="received_date"
                           class="form-control @error('received_date') is-invalid @enderror"
                           value="{{ old('received_date', date('Y-m-d')) }}" required>
                    @error('received_date')<span class="invalid-feedback">{{ $message }}</span>@enderror
                </div>
                <div class="col-md-8 form-group">
                    <label for="remarks">Remarks</label>
                    <input type="text" name="remarks" id="remarks" class="form-control"
                           value="{{ old('remarks') }}" placeholder="Delivery note number, condition on arrival, etc.">
                </div>
            </div>

            <div class="tpl-banner mb-0">
                <i class="fas fa-info-circle"></i>
                Enter the quantity received now for each line &mdash; it cannot exceed the outstanding quantity.
                Stock levels and the item&rsquo;s purchase cost update when you confirm.
            </div>
        </div>

        <div class="table-responsive">
            <table class="table tpl-table grn-lines mb-0">
                <thead>
                    <tr>
                        <th style="min-width:180px;">Item</th>
                        <th class="text-right">Ordered</th>
                        <th class="text-right">Already Recd.</th>
                        <th class="text-right">Outstanding</th>
                        <th width="120">Receive Now</th>
                        <th width="110">Rejected</th>
                        <th style="min-width:160px;">Rejection Reason</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($po->items as $i => $line)
                        @php $outstanding = $line->outstandingQuantity(); @endphp
                        <tr class="{{ $outstanding <= 0 ? 'is-complete' : '' }}">
                            <td>
                                <span class="grn-item">{{ $line->item_name }}</span>
                                @if($outstanding <= 0)
                                    <span class="tpl-chip is-green ml-1">complete</span>
                                @endif
                                <input type="hidden" name="lines[{{ $i }}][po_item_id]" value="{{ $line->id }}">
                            </td>
                            <td class="text-right">{{ $line->quantity_ordered }}</td>
                            <td class="text-right">{{ $line->quantity_received }}</td>
                            <td class="text-right grn-outstanding">{{ $outstanding }}</td>
                            <td>
                                {{-- Disabled when nothing is outstanding; the controller treats
                                     a missing quantity_received as 0. --}}
                                <input type="number" min="0" max="{{ $outstanding }}"
                                       name="lines[{{ $i }}][quantity_received]"
                                       class="form-control form-control-sm @error('lines.'.$i.'.quantity_received') is-invalid @enderror"
                                       value="{{ old('lines.'.$i.'.quantity_received', $outstanding) }}"
                                       {{ $outstanding <= 0 ? 'disabled' : '' }}>
                            </td>
                            <td>
                                <input type="number" min="0" name="lines[{{ $i }}][quantity_rejected]"
                                       class="form-control form-control-sm @error('lines.'.$i.'.quantity_rejected') is-invalid @enderror"
                                       value="{{ old('lines.'.$i.'.quantity_rejected', 0) }}">
                            </td>
                            <td>
                                <input type="text" name="lines[{{ $i }}][rejection_reason]"
                                       class="form-control form-control-sm"
                                       value="{{ old('lines.'.$i.'.rejection_reason') }}" placeholder="If rejected…">
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="tpl-card-foot">
            <a href="{{ route('school.inventory.purchase-orders.show', $po) }}" class="btn tpl-btn-ghost">Cancel</a>
            <button type="submit" class="btn tpl-btn-primary"><i class="fas fa-check mr-1"></i> Confirm Receipt</button>
        </div>
    </div>
</form>
@stop

@section('css')
<style>
    .grn-po { font-family: ui-monospace, SFMono-Regular, Menlo, monospace; font-size: 12.5px; }
    .grn-item { font-weight: 600; color: var(--tpl-text); }
    .grn-outstanding { font-weight: 700; color: var(--tpl-text); }

    /* Line rows are input-dense, so tighten the standard tpl-table padding. */
    .grn-lines tbody td { padding: 8px 10px; }
    .grn-lines thead th { padding: 9px 10px; }
    .grn-lines tbody tr:hover { background: transparent; }
    .grn-lines .form-control { font-size: 13px; }

    /* Fully-received lines stay visible but recede. */
    .grn-lines tbody tr.is-complete { background: var(--tpl-bg-soft); }
    .grn-lines tbody tr.is-complete .grn-item,
    .grn-lines tbody tr.is-complete .grn-outstanding { color: var(--tpl-text-3); }
</style>
@stop
