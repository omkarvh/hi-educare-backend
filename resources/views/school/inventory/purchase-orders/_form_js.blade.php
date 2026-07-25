<script>
// PO_ITEMS and EXISTING_LINES are defined by the including page before this partial.
const CUR = @json(school_currency_symbol(Auth::user()->school ?? null));
let poIndex = 0;

function poFmt(n) { return CUR + (Math.round(n * 100) / 100).toFixed(2); }

function poEmptyToggle() {
    document.getElementById('po-empty').style.display =
        document.querySelectorAll('#po-body tr.po-row').length ? 'none' : '';
}

function poRecalc() {
    let sub = 0, tax = 0;
    document.querySelectorAll('#po-body tr.po-row').forEach(tr => {
        const qty = parseFloat(tr.querySelector('.po-qty').value) || 0;
        const cost = parseFloat(tr.querySelector('.po-cost').value) || 0;
        const rate = parseFloat(tr.querySelector('.po-tax').value) || 0;
        const lineSub = qty * cost;
        const lineTax = lineSub * rate / 100;
        tr.querySelector('.po-line-total').textContent = poFmt(lineSub + lineTax);
        sub += lineSub; tax += lineTax;
    });
    document.getElementById('po-subtotal').textContent = poFmt(sub);
    document.getElementById('po-tax').textContent = poFmt(tax);
    document.getElementById('po-total').textContent = poFmt(sub + tax);
}

function poAddRow(item, qty, cost, rate) {
    const idx = poIndex++;
    const tr = document.createElement('tr');
    tr.className = 'po-row';
    // This markup must stay in step with the line-items <thead> in _form.blade.php.
    tr.innerHTML = `
        <td>
            <div class="po-item-name">${item.name}</div>
            <div class="po-item-sub">${item.sku ?? ''} ${item.unit ? '· ' + item.unit : ''}</div>
            <input type="hidden" name="items[${idx}][inventory_item_id]" value="${item.id}"></td>
        <td><input type="number" min="1" class="form-control form-control-sm po-qty" name="items[${idx}][quantity_ordered]" value="${qty || 1}"></td>
        <td><input type="number" step="0.01" min="0" class="form-control form-control-sm po-cost" name="items[${idx}][unit_cost]" value="${(cost ?? 0).toFixed ? cost.toFixed(2) : cost}"></td>
        <td><input type="number" step="0.01" min="0" max="100" class="form-control form-control-sm po-tax" name="items[${idx}][tax_rate]" value="${rate || 0}"></td>
        <td class="text-right align-middle po-line-total">${poFmt(0)}</td>
        <td class="align-middle text-right"><button type="button" class="tpl-icon-btn is-danger po-remove" title="Remove line"><i class="fas fa-times"></i></button></td>`;
    document.getElementById('po-body').appendChild(tr);
    tr.querySelectorAll('.po-qty, .po-cost, .po-tax').forEach(el => el.addEventListener('input', poRecalc));
    tr.querySelector('.po-remove').addEventListener('click', () => { tr.remove(); poEmptyToggle(); poRecalc(); });
    poEmptyToggle();
    poRecalc();
}

$(function () {
    $('#po-item-picker').on('change', function () {
        const id = parseInt(this.value);
        const item = PO_ITEMS.find(i => i.id === id);
        if (item) poAddRow(item, 1, parseFloat(item.unit_price ?? 0) || 0, 0);
        this.value = '';
    });

    // Rebuild existing rows (edit / validation error).
    (EXISTING_LINES || []).forEach(l => {
        const item = PO_ITEMS.find(i => i.id == l.inventory_item_id) || { id: l.inventory_item_id, name: l.item_name || ('Item #' + l.inventory_item_id), sku: '', unit: '' };
        poAddRow(item, parseInt(l.quantity_ordered) || 1, parseFloat(l.unit_cost) || 0, parseFloat(l.tax_rate) || 0);
    });

    $('form').on('submit', function (e) {
        if (!document.querySelectorAll('#po-body tr.po-row').length) {
            e.preventDefault(); alert('Add at least one line item.');
        }
    });
});
</script>
