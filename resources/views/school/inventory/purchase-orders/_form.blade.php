@php
    $cur = school_currency_symbol(Auth::user()->school ?? null);
    $order = $order ?? null;
    $taxName = auth()->user()->school->inventory_tax_name ?? 'GST';
@endphp

<div class="row">
    <div class="col-lg-8">
        {{-- ── Order details ── --}}
        <div class="tpl-card no-hover tpl-form mb-3">
            <div class="tpl-card-head">
                <h5 class="tpl-card-title"><i class="fas fa-file-invoice"></i> Order Details</h5>
            </div>
            <div class="tpl-card-body">
                <div class="row">
                    <div class="col-md-6 form-group mb-0">
                        <label for="inventory_supplier_id">Supplier <span class="text-danger">*</span></label>
                        <select name="inventory_supplier_id" id="inventory_supplier_id"
                                class="form-control @error('inventory_supplier_id') is-invalid @enderror" required>
                            <option value="">-- Select Supplier --</option>
                            @foreach($suppliers as $s)
                                <option value="{{ $s->id }}" {{ old('inventory_supplier_id', $order->inventory_supplier_id ?? '') == $s->id ? 'selected' : '' }}>{{ $s->name }}</option>
                            @endforeach
                        </select>
                        @error('inventory_supplier_id')<span class="invalid-feedback">{{ $message }}</span>@enderror
                    </div>
                    <div class="col-md-3 form-group mb-0">
                        <label for="order_date">Order Date <span class="text-danger">*</span></label>
                        <input type="date" name="order_date" id="order_date"
                               class="form-control @error('order_date') is-invalid @enderror"
                               value="{{ old('order_date', optional($order->order_date ?? null)->format('Y-m-d') ?? date('Y-m-d')) }}" required>
                        @error('order_date')<span class="invalid-feedback">{{ $message }}</span>@enderror
                    </div>
                    <div class="col-md-3 form-group mb-0">
                        <label for="expected_delivery_date">Expected Delivery</label>
                        <input type="date" name="expected_delivery_date" id="expected_delivery_date"
                               class="form-control @error('expected_delivery_date') is-invalid @enderror"
                               value="{{ old('expected_delivery_date', optional($order->expected_delivery_date ?? null)->format('Y-m-d')) }}">
                        @error('expected_delivery_date')<span class="invalid-feedback">{{ $message }}</span>@enderror
                    </div>
                </div>
            </div>
        </div>

        {{-- ── Line items ── --}}
        <div class="tpl-card no-hover tpl-form">
            <div class="tpl-card-head">
                <h5 class="tpl-card-title"><i class="fas fa-list"></i> Line Items</h5>
            </div>
            <div class="tpl-card-body pb-0">
                <div class="form-group mb-2">
                    <label for="po-item-picker">Add Item</label>
                    <select id="po-item-picker" class="form-control">
                        <option value="">-- Select an item to add --</option>
                        @foreach($items as $i)
                            <option value="{{ $i->id }}">{{ $i->name }} {{ $i->sku ? '('.$i->sku.')' : '' }}</option>
                        @endforeach
                    </select>
                    <small class="form-text text-muted">Picking an item appends a line below; edit quantity and cost there.</small>
                </div>
                @error('items')<div class="text-danger small mb-2">{{ $message }}</div>@enderror
            </div>
            <div class="table-responsive">
                <table class="table tpl-table po-lines mb-0" id="po-table">
                    <thead>
                        <tr>
                            <th style="min-width:180px;">Item</th>
                            <th width="100">Qty</th>
                            <th width="120">Unit Cost</th>
                            <th width="90">{{ $taxName }} %</th>
                            <th width="130" class="text-right">Line Total</th>
                            <th width="44"></th>
                        </tr>
                    </thead>
                    <tbody id="po-body">
                        <tr id="po-empty">
                            <td colspan="6" class="p-0">
                                <div class="tpl-empty">
                                    <div class="tpl-empty-ico"><i class="fas fa-list"></i></div>
                                    <div class="tpl-empty-title">No items added</div>
                                    <div class="tpl-empty-sub">Use the picker above to add what you are ordering.</div>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- ── Summary ── --}}
    <div class="col-lg-4">
        <div class="tpl-card no-hover tpl-form">
            <div class="tpl-card-head">
                <h5 class="tpl-card-title"><i class="fas fa-calculator"></i> Summary</h5>
            </div>
            <div class="tpl-card-body">
                <div class="po-total-row"><span>Subtotal</span><strong id="po-subtotal">{{ $cur }}0.00</strong></div>
                <div class="po-total-row"><span>Tax ({{ $taxName }})</span><strong id="po-tax">{{ $cur }}0.00</strong></div>
                <div class="po-total-row is-grand"><span>Total</span><strong id="po-total">{{ $cur }}0.00</strong></div>

                <div class="form-group mt-3">
                    <label for="terms">Terms</label>
                    <textarea name="terms" id="terms" rows="2" class="form-control">{{ old('terms', $order->terms ?? '') }}</textarea>
                </div>
                <div class="form-group mb-0">
                    <label for="notes">Notes</label>
                    <textarea name="notes" id="notes" rows="2" class="form-control">{{ old('notes', $order->notes ?? '') }}</textarea>
                </div>
            </div>
            <div class="tpl-card-foot flex-column" style="gap:8px;">
                <button type="submit" class="btn tpl-btn-primary btn-block">
                    <i class="fas fa-save mr-1"></i> {{ $order ? 'Update Draft' : 'Create Purchase Order' }}
                </button>
                <a href="{{ route('school.inventory.purchase-orders.index') }}" class="btn tpl-btn-ghost btn-block m-0">Cancel</a>
            </div>
        </div>
    </div>
</div>

@section('css')
<style>
    /* Line rows are input-dense, so tighten the standard tpl-table padding. */
    .po-lines tbody td { padding: 8px 10px; }
    .po-lines thead th { padding: 9px 10px; }
    .po-lines tbody tr:hover { background: transparent; }
    .po-lines .form-control { font-size: 13px; }
    .po-item-name { font-weight: 600; color: var(--tpl-text); }
    .po-item-sub { font-size: 11px; color: var(--tpl-text-3); }
    .po-line-total { font-weight: 600; color: var(--tpl-text); }

    .po-total-row {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 8px 0;
        font-size: 13px;
        color: var(--tpl-text-2);
        border-bottom: 1px solid var(--tpl-divider);
    }
    .po-total-row strong { color: var(--tpl-text); }
    .po-total-row.is-grand {
        border-bottom: 0;
        border-top: 2px solid var(--tpl-border);
        margin-top: 4px;
        padding-top: 12px;
        font-size: 15px;
    }
    .po-total-row.is-grand strong { font-size: 1.25rem; color: var(--tpl-primary); }
</style>
@append
