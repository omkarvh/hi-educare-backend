@extends('adminlte::page')

@section('title', 'Supplier Payments')

@section('plugins.Datatables', true)

@section('content_header')@stop

@section('content')
@include('school.inventory.partials.header', ['activeTab' => 'supplier-payments'])
@include('school.partials._alerts')

@php $cur = school_currency_symbol(Auth::user()->school ?? null); @endphp

<div class="row">
    {{-- ── Record payment ── --}}
    <div class="col-lg-4 mb-3">
        <div class="tpl-card no-hover tpl-form">
            <div class="tpl-card-head">
                <h5 class="tpl-card-title"><i class="fas fa-money-check-alt"></i> Record Payment</h5>
            </div>
            <form action="{{ route('school.inventory.supplier-payments.store') }}" method="POST">
                @csrf
                <div class="tpl-card-body">
                    <div class="form-group">
                        <label for="pay-supplier">Supplier <span class="text-danger">*</span></label>
                        <select name="inventory_supplier_id" id="pay-supplier"
                                class="form-control @error('inventory_supplier_id') is-invalid @enderror" required>
                            <option value="">-- Select Supplier --</option>
                            @foreach($suppliers as $s)
                                <option value="{{ $s->id }}" {{ old('inventory_supplier_id') == $s->id ? 'selected' : '' }}>{{ $s->name }}</option>
                            @endforeach
                        </select>
                        @error('inventory_supplier_id')<span class="invalid-feedback">{{ $message }}</span>@enderror
                    </div>

                    <div class="form-group">
                        <label for="pay-po">Against PO <span class="text-muted">(optional)</span></label>
                        <select name="inventory_purchase_order_id" id="pay-po" class="form-control">
                            <option value="">-- General / No PO --</option>
                            @foreach($purchaseOrders as $po)
                                <option value="{{ $po->id }}" data-supplier="{{ $po->inventory_supplier_id }}"
                                        {{ old('inventory_purchase_order_id') == $po->id ? 'selected' : '' }}>
                                    {{ $po->po_number }} ({{ $cur }}{{ number_format((float) $po->total_amount, 2) }})
                                </option>
                            @endforeach
                        </select>
                        <small class="form-text text-muted">Choosing a supplier narrows this list to their orders.</small>
                    </div>

                    <div class="row">
                        <div class="col-7 form-group">
                            <label for="amount">Amount <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <div class="input-group-prepend"><span class="input-group-text">{{ $cur }}</span></div>
                                <input type="number" step="0.01" min="0.01" name="amount" id="amount"
                                       class="form-control @error('amount') is-invalid @enderror" value="{{ old('amount') }}" required>
                                @error('amount')<span class="invalid-feedback">{{ $message }}</span>@enderror
                            </div>
                        </div>
                        <div class="col-5 form-group">
                            <label for="payment_date">Date <span class="text-danger">*</span></label>
                            <input type="date" name="payment_date" id="payment_date"
                                   class="form-control @error('payment_date') is-invalid @enderror"
                                   value="{{ old('payment_date', date('Y-m-d')) }}" required>
                            @error('payment_date')<span class="invalid-feedback">{{ $message }}</span>@enderror
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="payment_mode">Mode <span class="text-danger">*</span></label>
                        <select name="payment_mode" id="payment_mode" class="form-control" required>
                            @foreach($modes as $m)
                                <option value="{{ $m }}" {{ old('payment_mode', 'bank_transfer') == $m ? 'selected' : '' }}>
                                    {{ ucwords(str_replace('_', ' ', $m)) }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="reference_number">Reference</label>
                        <input type="text" name="reference_number" id="reference_number" class="form-control"
                               value="{{ old('reference_number') }}" placeholder="Cheque / UTR / txn no.">
                    </div>

                    <div class="form-group mb-0">
                        <label for="notes">Notes</label>
                        <textarea name="notes" id="notes" rows="2" class="form-control">{{ old('notes') }}</textarea>
                    </div>
                </div>
                <div class="tpl-card-foot">
                    <button type="submit" class="btn tpl-btn-primary"><i class="fas fa-check mr-1"></i> Record Payment</button>
                </div>
            </form>
        </div>
    </div>

    {{-- ── History ── --}}
    <div class="col-lg-8 mb-3">
        <table id="pay-table" class="table tpl-table" style="width:100%">
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Supplier</th>
                    <th>PO</th>
                    <th class="text-right">Amount</th>
                    <th>Mode</th>
                    <th>Reference</th>
                    <th>By</th>
                    <th class="text-right"></th>
                </tr>
            </thead>
            <tbody>
                @foreach($payments as $p)
                <tr>
                    <td class="text-nowrap" data-order="{{ optional($p->payment_date)->timestamp ?? 0 }}">
                        {{ optional($p->payment_date)->format('d M, Y') ?? '—' }}
                    </td>
                    <td class="pay-supplier">{{ $p->supplier->name ?? '—' }}</td>
                    <td class="pay-po">{{ $p->purchaseOrder->po_number ?? '—' }}</td>
                    <td class="text-right text-nowrap pay-amount" data-order="{{ (float) $p->amount }}">
                        {{ $cur }}{{ number_format((float) $p->amount, 2) }}
                    </td>
                    <td class="text-nowrap">
                        <span class="tpl-chip is-muted">{{ ucwords(str_replace('_', ' ', $p->payment_mode)) }}</span>
                    </td>
                    <td class="pay-ref">{{ $p->reference_number ?: '—' }}</td>
                    <td>{{ $p->createdBy->name ?? '—' }}</td>
                    <td class="text-right text-nowrap">
                        <form action="{{ route('school.inventory.supplier-payments.destroy', $p) }}" method="POST" class="d-inline m-0"
                              onsubmit="return confirm('Delete this payment record?');">
                            @csrf @method('DELETE')
                            <button type="submit" class="tpl-icon-btn is-danger" title="Delete payment">
                                <i class="fas fa-trash"></i>
                            </button>
                        </form>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>

        @if($payments->isEmpty())
            <div class="tpl-card no-hover mt-3">
                <div class="tpl-empty">
                    <div class="tpl-empty-ico"><i class="fas fa-money-check-alt"></i></div>
                    <div class="tpl-empty-title">No payments recorded</div>
                    <div class="tpl-empty-sub">Payments made to suppliers will be listed here.</div>
                </div>
            </div>
        @endif
    </div>
</div>
@stop

@section('css')
<style>
    .pay-supplier { font-weight: 600; color: var(--tpl-text); }
    .pay-amount { font-weight: 600; color: var(--tpl-text); }
    .pay-po, .pay-ref { font-family: ui-monospace, SFMono-Regular, Menlo, monospace; font-size: 12px; color: var(--tpl-text-3); }
</style>
@stop

@section('js')
<script>
$(function () {
    tplDataTable('#pay-table', {
        tplTitle: '<i class="fas fa-history"></i> Payment History',
        tplView: { key: 'school-inventory-supplier-payments' },
        columnDefs: [
            { targets: -1, orderable: false, searchable: false }
        ],
        order: [[0, 'desc']],
        language: { searchPlaceholder: 'Search payments…' }
    });

    // Filter PO options to the chosen supplier for convenience.
    const $po = $('#pay-po');
    const allPoOptions = $po.find('option').clone();
    $('#pay-supplier').on('change', function () {
        const sid = this.value;
        $po.empty();
        allPoOptions.each(function () {
            const opt = $(this);
            if (!opt.val() || !sid || opt.data('supplier') == sid) $po.append(opt.clone());
        });
    });

    // Apply the filter on load as well, so a form repopulated after a validation
    // error doesn't list POs belonging to other suppliers.
    if ($('#pay-supplier').val()) $('#pay-supplier').trigger('change');
});
</script>
@stop
