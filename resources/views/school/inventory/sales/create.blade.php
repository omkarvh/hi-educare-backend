@extends('adminlte::page')

@section('title', 'Point of Sale')

@section('plugins.Select2', true)

@section('content_header')@stop

@section('content')
@include('school.inventory.partials.header', ['activeTab' => 'pos'])
@include('school.partials._alerts')

@php
    $cur = school_currency_symbol(Auth::user()->school ?? null);
    $taxName = auth()->user()->school->inventory_tax_name ?? 'GST';
@endphp

<form action="{{ route('school.inventory.sales.store') }}" method="POST" id="pos-form">
    @csrf
    <div class="row">
        {{-- LEFT: item picker + cart --}}
        <div class="col-lg-8 mb-3">
            <div class="tpl-card no-hover tpl-form mb-3">
                <div class="tpl-card-head">
                    <h5 class="tpl-card-title"><i class="fas fa-search"></i> Find Items</h5>
                </div>
                <div class="tpl-card-body">
                    <div class="form-row">
                        <div class="col-md-7 form-group mb-2 position-relative">
                            <input type="text" id="item-search" class="form-control" placeholder="Search by name or SKU…" autocomplete="off">
                            <div id="search-results" class="pos-results list-group" style="display:none;"></div>
                        </div>
                        <div class="col-md-5 form-group mb-2">
                            <div class="input-group">
                                <div class="input-group-prepend"><span class="input-group-text"><i class="fas fa-barcode"></i></span></div>
                                <input type="text" id="barcode-input" class="form-control" placeholder="Scan barcode (then Enter)" autocomplete="off">
                            </div>
                        </div>
                    </div>
                    <small class="form-text text-muted mb-0">Scanner input ends with Enter and adds the matching item to the cart.</small>
                </div>
            </div>

            <div class="tpl-card no-hover">
                <div class="tpl-card-head">
                    <h5 class="tpl-card-title"><i class="fas fa-shopping-cart"></i> Cart</h5>
                    <span class="tpl-chip is-muted" id="cart-count">0 items</span>
                </div>
                <div class="table-responsive">
                    <table class="table tpl-table pos-cart mb-0" id="cart-table">
                        <thead>
                            <tr>
                                <th style="min-width:180px;">Item</th>
                                <th width="90">Qty</th>
                                <th width="110">Price</th>
                                <th width="100">Disc.</th>
                                <th width="90">{{ $taxName }} %</th>
                                <th width="120" class="text-right">Total</th>
                                <th width="44"></th>
                            </tr>
                        </thead>
                        <tbody id="cart-body">
                            <tr id="empty-row">
                                <td colspan="7" class="p-0">
                                    <div class="tpl-empty">
                                        <div class="tpl-empty-ico"><i class="fas fa-shopping-cart"></i></div>
                                        <div class="tpl-empty-title">Cart is empty</div>
                                        <div class="tpl-empty-sub">Search by name or SKU above, or scan a barcode.</div>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        {{-- RIGHT: billing + payment + totals --}}
        <div class="col-lg-4 mb-3">
            <div class="tpl-card no-hover tpl-form mb-3">
                <div class="tpl-card-head">
                    <h5 class="tpl-card-title"><i class="fas fa-file-invoice"></i> Billing &amp; Payment</h5>
                </div>
                <div class="tpl-card-body">
                    <div class="form-group">
                        <label for="billing_mode">Billing Mode <span class="text-danger">*</span></label>
                        <select name="billing_mode" id="billing_mode" class="form-control" required>
                            <option value="school" {{ old('billing_mode', 'school') == 'school' ? 'selected' : '' }}>School (own bill)</option>
                            <option value="vendor_on_behalf" {{ old('billing_mode') == 'vendor_on_behalf' ? 'selected' : '' }}>On behalf of Vendor</option>
                        </select>
                    </div>
                    <div class="form-group" id="vendor-wrap" style="display:none;">
                        <label for="vendor_id">Vendor <span class="text-danger">*</span></label>
                        <select name="vendor_id" id="vendor_id" class="form-control">
                            <option value="">-- Select Vendor --</option>
                            @foreach($vendors as $v)
                                <option value="{{ $v->id }}" {{ old('vendor_id') == $v->id ? 'selected' : '' }}>{{ $v->name }}</option>
                            @endforeach
                        </select>
                        <small class="form-text text-muted">Invoice will be issued under this vendor's identity.</small>
                    </div>

                    <div class="pos-divider"></div>

                    <div class="form-group">
                        <label for="buyer_type">Buyer <span class="text-danger">*</span></label>
                        <select name="buyer_type" id="buyer_type" class="form-control">
                            <option value="walk_in" {{ old('buyer_type', 'walk_in') == 'walk_in' ? 'selected' : '' }}>Walk-in</option>
                            <option value="student" {{ old('buyer_type') == 'student' ? 'selected' : '' }}>Student</option>
                            <option value="staff" {{ old('buyer_type') == 'staff' ? 'selected' : '' }}>Staff</option>
                        </select>
                    </div>
                    <div class="form-group buyer-group" data-type="walk_in">
                        <input type="text" name="buyer_name" class="form-control" placeholder="Customer name (optional)" value="{{ old('buyer_name') }}">
                    </div>
                    <div class="form-group buyer-group" data-type="student" style="display:none;">
                        <select name="buyer_id" class="form-control buyer-select select2-student" data-type="student" disabled style="width: 100%;">
                            @if(isset($students) && $students->count() > 0)
                                @foreach($students as $s)
                                    <option value="{{ $s->id }}" selected>{{ trim($s->first_name.' '.($s->middle_name ? $s->middle_name.' ' : '').$s->last_name) }} {{ $s->admission_no ? '('.$s->admission_no.')' : '' }}</option>
                                @endforeach
                            @endif
                        </select>
                    </div>
                    <div class="form-group buyer-group" data-type="staff" style="display:none;">
                        <select name="buyer_id" class="form-control buyer-select" data-type="staff" disabled>
                            <option value="">-- Select Staff --</option>
                            @foreach($staff as $m)
                                <option value="{{ $m->id }}" {{ old('buyer_type') === 'staff' && old('buyer_id') == $m->id ? 'selected' : '' }}>
                                    {{ $m->user->name ?? 'Staff #'.$m->id }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="pos-divider"></div>

                    <div class="form-group">
                        <label for="payment_mode">Payment Mode <span class="text-danger">*</span></label>
                        <select name="payment_mode" id="payment_mode" class="form-control" required>
                            @foreach($paymentModes as $pm)
                                <option value="{{ $pm }}" {{ old('payment_mode', 'cash') == $pm ? 'selected' : '' }}>{{ strtoupper($pm) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="payment_reference">Payment Reference</label>
                        <input type="text" name="payment_reference" id="payment_reference" class="form-control"
                               placeholder="Txn / UPI ref (optional)" value="{{ old('payment_reference') }}">
                    </div>
                    <div class="form-group">
                        <label for="overall-discount">Extra Discount</label>
                        <div class="input-group">
                            <div class="input-group-prepend"><span class="input-group-text">{{ $cur }}</span></div>
                            <input type="number" step="0.01" min="0" name="discount_amount" id="overall-discount"
                                   class="form-control" value="{{ old('discount_amount', 0) }}">
                        </div>
                        <small class="form-text text-muted">Applied on top of any per-line discounts.</small>
                    </div>
                    <div class="form-group mb-0">
                        <label for="notes">Notes</label>
                        <textarea name="notes" id="notes" rows="2" class="form-control">{{ old('notes') }}</textarea>
                    </div>
                </div>
            </div>

            <div class="tpl-card no-hover pos-totals-card">
                <div class="tpl-card-body">
                    <div class="pos-total"><span>Subtotal</span><strong id="t-subtotal">{{ $cur }}0.00</strong></div>
                    <div class="pos-total"><span>Discount</span><strong class="text-danger" id="t-discount">&minus;{{ $cur }}0.00</strong></div>
                    <div class="pos-total"><span>Tax ({{ $taxName }})</span><strong id="t-tax">{{ $cur }}0.00</strong></div>
                    <div class="pos-total is-net"><span>Net Payable</span><strong id="t-net">{{ $cur }}0.00</strong></div>

                    <button type="submit" class="btn tpl-btn-primary btn-block mt-3" id="submit-btn">
                        <i class="fas fa-check mr-1"></i> Complete Sale
                    </button>
                </div>
            </div>
        </div>
    </div>
</form>
@stop

@section('css')
<style>
    /* Search dropdown floats over the cart below it. */
    .pos-results {
        position: absolute;
        top: 100%;
        left: 5px;
        right: 5px;
        z-index: 1000;
        max-height: 260px;
        overflow: auto;
        box-shadow: var(--tpl-card-shadow);
        border-radius: var(--tpl-radius-sm);
    }
    .pos-results .list-group-item { border-color: var(--tpl-border); font-size: 13px; }
    .pos-results .list-group-item:hover { background: var(--tpl-primary-soft); }

    /* Cart is input-dense, so tighten the standard tpl-table padding. */
    .pos-cart tbody td { padding: 8px 10px; }
    .pos-cart thead th { padding: 9px 10px; }
    .pos-cart tbody tr:hover { background: transparent; }
    .pos-cart .form-control { font-size: 13px; }
    .pos-item-name { font-weight: 600; color: var(--tpl-text); }
    .pos-item-sub { font-size: 11px; color: var(--tpl-text-3); }
    .pos-line-total { font-weight: 600; color: var(--tpl-text); }

    .pos-divider { border-top: 1px solid var(--tpl-divider); margin: 14px 0; }

    /* Totals block — the number that matters gets the emphasis. */
    .pos-total {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 7px 0;
        font-size: 13px;
        color: var(--tpl-text-2);
        border-bottom: 1px solid var(--tpl-divider);
    }
    .pos-total strong { color: var(--tpl-text); }
    .pos-total.is-net {
        border-bottom: 0;
        margin-top: 4px;
        padding-top: 12px;
        border-top: 2px solid var(--tpl-border);
        font-size: 15px;
    }
    .pos-total.is-net strong { font-size: 1.25rem; color: var(--tpl-green); }
</style>
@stop

@section('js')
<script>
const POS_ITEMS = @json($items);
const CUR = @json($cur);
let cartIndex = 0;
const cart = {}; // index -> {item, qty, price, discount, tax}

function fmt(n) { return CUR + (Math.round(n * 100) / 100).toFixed(2); }

function renderEmpty() {
    const count = Object.keys(cart).length;
    document.getElementById('empty-row').style.display = count ? 'none' : '';
    document.getElementById('cart-count').textContent = count + (count === 1 ? ' item' : ' items');
}

function lineTotal(row) {
    const sub = row.qty * row.price;
    const taxable = Math.max(0, sub - row.discount);
    return taxable + taxable * row.tax / 100;
}

function recalc() {
    let gross = 0, lineDisc = 0, tax = 0;
    Object.values(cart).forEach(r => {
        const sub = r.qty * r.price;
        const taxable = Math.max(0, sub - r.discount);
        gross += sub;
        lineDisc += r.discount;
        tax += taxable * r.tax / 100;
    });
    const overall = parseFloat(document.getElementById('overall-discount').value) || 0;
    const net = Math.max(0, gross - lineDisc + tax - overall);
    document.getElementById('t-subtotal').textContent = fmt(gross);
    document.getElementById('t-discount').textContent = '−' + fmt(lineDisc + overall);
    document.getElementById('t-tax').textContent = fmt(tax);
    document.getElementById('t-net').textContent = fmt(net);
}

function addToCart(item) {
    // Merge if already present.
    const existing = Object.values(cart).find(r => r.item.id === item.id);
    if (existing) {
        if (existing.qty < item.stock_quantity) {
            existing.qty++;
            document.querySelector(`#cart-row-${existing.idx} .qty-input`).value = existing.qty;
            updateRow(existing.idx);
        }
        return;
    }
    const idx = cartIndex++;
    const price = parseFloat(item.selling_price ?? item.unit_price ?? 0) || 0;
    cart[idx] = { idx, item, qty: 1, price, discount: 0, tax: 0 };

    // This markup must stay in step with the cart <thead> above.
    const tr = document.createElement('tr');
    tr.id = `cart-row-${idx}`;
    tr.innerHTML = `
        <td>
            <div class="pos-item-name">${item.name}</div>
            <div class="pos-item-sub">${item.sku ?? ''} · stock ${item.stock_quantity} ${item.unit}</div>
            <input type="hidden" name="items[${idx}][inventory_item_id]" value="${item.id}">
        </td>
        <td><input type="number" class="form-control form-control-sm qty-input" name="items[${idx}][quantity]" min="1" max="${item.stock_quantity}" value="1"></td>
        <td><input type="number" step="0.01" min="0" class="form-control form-control-sm price-input" name="items[${idx}][unit_price]" value="${price.toFixed(2)}"></td>
        <td><input type="number" step="0.01" min="0" class="form-control form-control-sm disc-input" name="items[${idx}][discount]" value="0"></td>
        <td><input type="number" step="0.01" min="0" max="100" class="form-control form-control-sm tax-input" name="items[${idx}][tax_rate]" value="0"></td>
        <td class="text-right align-middle pos-line-total line-total">${fmt(price)}</td>
        <td class="align-middle text-right"><button type="button" class="tpl-icon-btn is-danger remove-btn" title="Remove"><i class="fas fa-times"></i></button></td>`;
    document.getElementById('cart-body').appendChild(tr);

    tr.querySelector('.qty-input').addEventListener('input', () => updateRow(idx));
    tr.querySelector('.price-input').addEventListener('input', () => updateRow(idx));
    tr.querySelector('.disc-input').addEventListener('input', () => updateRow(idx));
    tr.querySelector('.tax-input').addEventListener('input', () => updateRow(idx));
    tr.querySelector('.remove-btn').addEventListener('click', () => {
        tr.remove(); delete cart[idx]; renderEmpty(); recalc();
    });

    renderEmpty();
    recalc();
}

function updateRow(idx) {
    const r = cart[idx];
    const tr = document.getElementById(`cart-row-${idx}`);
    let qty = parseInt(tr.querySelector('.qty-input').value) || 1;
    if (qty > r.item.stock_quantity) { qty = r.item.stock_quantity; tr.querySelector('.qty-input').value = qty; }
    r.qty = qty;
    r.price = parseFloat(tr.querySelector('.price-input').value) || 0;
    r.discount = parseFloat(tr.querySelector('.disc-input').value) || 0;
    r.tax = parseFloat(tr.querySelector('.tax-input').value) || 0;
    tr.querySelector('.line-total').textContent = fmt(lineTotal(r));
    recalc();
}

$(function () {
    const $search = $('#item-search');
    const $results = $('#search-results');

    $search.on('input', function () {
        const q = this.value.trim().toLowerCase();
        if (!q) { $results.hide().empty(); return; }
        const matches = POS_ITEMS.filter(i =>
            i.name.toLowerCase().includes(q) || (i.sku && i.sku.toLowerCase().includes(q))
        ).slice(0, 12);
        $results.empty();
        if (!matches.length) { $results.html('<span class="list-group-item text-muted">No matches</span>').show(); return; }
        matches.forEach(i => {
            const a = $(`<a href="#" class="list-group-item list-group-item-action py-2">
                <strong>${i.name}</strong> <small class="text-muted">${i.sku ?? ''}</small>
                <span class="float-right">${fmt(parseFloat(i.selling_price ?? i.unit_price ?? 0))} · ${i.stock_quantity} ${i.unit}</span></a>`);
            a.on('click', e => { e.preventDefault(); addToCart(i); $search.val(''); $results.hide().empty(); $search.focus(); });
            $results.append(a);
        });
        $results.show();
    });

    $(document).on('click', e => {
        if (!$(e.target).closest('#item-search, #search-results').length) $results.hide();
    });

    // Barcode (keyboard-wedge) — Enter triggers lookup.
    $('#barcode-input').on('keydown', function (e) {
        if (e.key !== 'Enter') return;
        e.preventDefault();
        const code = this.value.trim();
        this.value = '';
        if (!code) return;
        const item = POS_ITEMS.find(i => i.barcode && i.barcode === code)
            || POS_ITEMS.find(i => i.sku && i.sku === code);
        if (item) { addToCart(item); } else { alert('No item found for barcode/SKU: ' + code); }
    });

    $('#overall-discount').on('input', recalc);

    // Billing mode toggles vendor select.
    $('#billing_mode').on('change', function () {
        $('#vendor-wrap').toggle(this.value === 'vendor_on_behalf');
    }).trigger('change');

    // Buyer type toggles the relevant input (only active one submits).
    function syncBuyer() {
        const type = $('#buyer_type').val();
        $('.buyer-group').each(function () {
            const active = $(this).data('type') === type;
            $(this).toggle(active);
            $(this).find('.buyer-select').prop('disabled', !active);
        });
    }
    $('#buyer_type').on('change', syncBuyer); syncBuyer();

    // Initialize Select2 for student search
    $('.select2-student').select2({
        theme: 'bootstrap4',
        placeholder: '-- Select Student --',
        allowClear: true,
        ajax: {
            url: '{{ route('school.students.search.select2') }}',
            dataType: 'json',
            delay: 250,
            data: function (params) {
                return {
                    q: params.term
                };
            },
            processResults: function (data) {
                return {
                    results: data.results
                };
            },
            cache: true
        }
    });

    // Guard: don't submit an empty cart.
    $('#pos-form').on('submit', function (e) {
        if (!Object.keys(cart).length) { e.preventDefault(); alert('Add at least one item to the cart.'); }
    });
});
</script>
@stop
