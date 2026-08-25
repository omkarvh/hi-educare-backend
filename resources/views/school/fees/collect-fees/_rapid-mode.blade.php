{{-- ============================================================================ --}}
{{-- RAPID MODE — Tally/ERP-Style Keyboard-Driven Fee Collection                --}}
{{-- This partial is @included in index.blade.php. It provides:                 --}}
{{--   1. CSS overlay theme (status bar, active highlights)                     --}}
{{--   2. Inline payment form (replaces the modal)                             --}}
{{--   3. JS keyboard engine (shortcuts, focus chain, auto-submit)             --}}
{{-- ============================================================================ --}}

{{-- ========================== CSS ========================== --}}
<style>
/* --- Rapid Mode Status Bar (fixed bottom) --- */
#rapid-status-bar {
    display: none; /* hidden until rapid mode is ON */
    position: fixed;
    bottom: 0;
    left: 0;
    right: 0;
    z-index: 1060;
    background: linear-gradient(135deg, #1a1a2e 0%, #16213e 50%, #0f3460 100%);
    color: #e0e0e0;
    padding: 8px 20px;
    font-family: 'Consolas', 'Courier New', monospace;
    font-size: 13px;
    border-top: 2px solid #e94560;
    box-shadow: 0 -4px 20px rgba(0,0,0,0.4);
}
#rapid-status-bar .shortcut-group {
    display: inline-flex;
    align-items: center;
    margin-right: 18px;
}
#rapid-status-bar kbd {
    background: linear-gradient(180deg, #3a3a5c, #2a2a4c);
    color: #fff;
    border: 1px solid #555;
    border-radius: 4px;
    padding: 2px 8px;
    font-size: 12px;
    font-weight: 700;
    margin-right: 4px;
    box-shadow: 0 2px 4px rgba(0,0,0,0.3), inset 0 1px 0 rgba(255,255,255,0.1);
    text-shadow: 0 1px 2px rgba(0,0,0,0.5);
}
#rapid-status-bar .shortcut-label {
    color: #b0b0d0;
    font-size: 11px;
    letter-spacing: 0.5px;
}
#rapid-status-bar .rapid-title {
    color: #e94560;
    font-weight: 700;
    font-size: 13px;
    margin-right: 20px;
    text-transform: uppercase;
    letter-spacing: 1.5px;
}
#rapid-status-bar .status-right {
    float: right;
    color: #4ecca3;
    font-weight: 600;
}

/* --- Rapid Mode Toggle Button --- */
.rapid-toggle-btn {
    position: relative;
    overflow: hidden;
    transition: all 0.3s ease;
}
.rapid-toggle-btn.active {
    background: linear-gradient(135deg, #e94560, #c62828) !important;
    border-color: #e94560 !important;
    color: #fff !important;
    box-shadow: 0 0 15px rgba(233,69,96,0.4);
}
.rapid-toggle-btn.active::after {
    content: '';
    position: absolute;
    top: -2px;
    right: -2px;
    width: 8px;
    height: 8px;
    background: #4ecca3;
    border-radius: 50%;
    animation: pulse-dot 1.5s infinite;
}
@keyframes pulse-dot {
    0%, 100% { opacity: 1; transform: scale(1); }
    50% { opacity: 0.5; transform: scale(1.5); }
}

/* --- Rapid Mode: Active Field Glow --- */
body.rapid-mode-on .rapid-payment-input:focus {
    border-color: #e94560 !important;
    box-shadow: 0 0 0 3px rgba(233,69,96,0.25), 0 0 12px rgba(233,69,96,0.15) !important;
    background-color: #fffdf0 !important;
}

/* --- Rapid Mode: Inline Payment Panel --- */
#rapid-inline-payment {
    display: none;
    background: linear-gradient(180deg, #f8f9fc, #eef1f6);
    border: 2px solid #4e73df;
    border-radius: 8px;
    padding: 20px;
    margin-top: 15px;
    margin-bottom: 15px;
    box-shadow: 0 4px 15px rgba(78,115,223,0.15);
    animation: slide-down 0.3s ease-out;
}
@keyframes slide-down {
    from { opacity: 0; transform: translateY(-10px); }
    to { opacity: 1; transform: translateY(0); }
}
#rapid-inline-payment .rapid-section-title {
    font-size: 14px;
    font-weight: 700;
    color: #1a1a2e;
    text-transform: uppercase;
    letter-spacing: 1px;
    margin-bottom: 12px;
    padding-bottom: 6px;
    border-bottom: 2px solid #4e73df;
}
#rapid-inline-payment .rapid-total-bar {
    background: linear-gradient(135deg, #1a1a2e, #16213e);
    color: #fff;
    padding: 12px 20px;
    border-radius: 6px;
    font-size: 18px;
    font-weight: 700;
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-top: 12px;
}
#rapid-inline-payment .rapid-total-bar .total-amount {
    color: #4ecca3;
    font-size: 22px;
}

/* --- Rapid Mode: Row Highlight for current item --- */
#rapid-inline-payment tr.rapid-active-row {
    background-color: #e8f4fd !important;
    outline: 2px solid #4e73df;
    outline-offset: -2px;
}

/* --- Body padding when status bar is visible --- */
body.rapid-mode-on {
    padding-bottom: 50px;
}
body.rapid-mode-on .main-footer {
    margin-bottom: 45px;
}

/* --- Rapid Mode: Compact Input Style --- */
#rapid-inline-payment .form-control-sm {
    font-size: 14px;
    font-weight: 600;
    text-align: right;
    padding: 4px 8px;
}
</style>

{{-- ========================== STATUS BAR HTML ========================== --}}
<div id="rapid-status-bar">
    <span class="rapid-title">⚡ RAPID MODE</span>
    <span class="shortcut-group"><kbd>F2</kbd><span class="shortcut-label">Search</span></span>
    <span class="shortcut-group"><kbd>F4</kbd><span class="shortcut-label">Collect All</span></span>
    <span class="shortcut-group"><kbd>F5</kbd><span class="shortcut-label">Save</span></span>
    <span class="shortcut-group"><kbd>F6</kbd><span class="shortcut-label">Save+Print</span></span>
    <span class="shortcut-group"><kbd>F7</kbd><span class="shortcut-label">Discount</span></span>
    <span class="shortcut-group"><kbd>F8</kbd><span class="shortcut-label">Toggle Mode</span></span>
    <span class="shortcut-group"><kbd>Esc</kbd><span class="shortcut-label">Back</span></span>
    <span class="shortcut-group"><kbd>Tab</kbd><span class="shortcut-label">Next Field</span></span>
    <span class="status-right" id="rapid-status-text">Ready</span>
</div>

{{-- ========================== INLINE PAYMENT PANEL ========================== --}}
{{-- This is injected into the student ledger area and shown when Rapid Mode collects. --}}
<div id="rapid-inline-payment">
    <form action="{{ route('school.collect-fees.store') }}" method="POST" id="rapid-payment-form">
        @csrf
        <input type="hidden" name="student_id" value="{{ $student->id ?? '' }}">
        <input type="hidden" name="action" value="save" id="rapid-action-field">
        <div class="rapid-section-title"><i class="fas fa-bolt"></i> Quick Payment Entry</div>

        <div class="row mb-3">
            <div class="col-md-3">
                <label class="small font-weight-bold mb-1">Payment Date</label>
                <input type="date" name="payment_date" class="form-control form-control-sm rapid-payment-input" value="{{ date('Y-m-d') }}" id="rapid-payment-date" required>
            </div>
            <div class="col-md-3">
                <label class="small font-weight-bold mb-1">Payment Mode</label>
                <select name="payment_mode" class="form-control form-control-sm rapid-payment-input" id="rapid-payment-mode" required>
                    <option value="Cash">Cash</option>
                    <option value="Card / POS">Card / POS</option>
                    <option value="QR / UPI">QR / UPI</option>
                    <option value="Cheque">Cheque</option>
                    <option value="Bank Transfer">Bank Transfer</option>
                    <option value="Other">Other</option>
                </select>
            </div>
            <div class="col-md-3">
                <label class="small font-weight-bold mb-1">Deposit To</label>
                <select name="target_bank_account_id" class="form-control form-control-sm rapid-payment-input" id="rapid-bank-account" required>
                    @foreach($bankAccounts ?? [] as $account)
                    <option value="{{ $account->id }}" {{ $account->account_type == 'cash' ? 'selected' : '' }}>
                        {{ $account->display_name }} ({{ ucfirst($account->account_type) }})
                    </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="small font-weight-bold mb-1">Use Wallet</label>
                <div class="custom-control custom-checkbox mt-1">
                    <input type="checkbox" class="custom-control-input" id="rapid-use-wallet" name="use_wallet" value="1">
                    <label class="custom-control-label" for="rapid-use-wallet">
                        Wallet ({{ config('school.currency_symbol') }}{{ number_format($student->wallet_balance ?? 0, 2) }})
                    </label>
                </div>
            </div>
        </div>

        <div class="row mb-3">
            <div class="col-md-3">
                <label class="small font-weight-bold mb-1">School Receipt No.</label>
                <input type="text" name="school_receipt_no" class="form-control form-control-sm rapid-payment-input" placeholder="Optional">
            </div>
            <div class="col-md-9">
                <label class="small font-weight-bold mb-1">Special Note</label>
                <input type="text" name="special_note" class="form-control form-control-sm rapid-payment-input" placeholder="Any remarks... (Optional)">
            </div>
        </div>

        <table class="table table-sm table-bordered mb-0">
            <thead class="thead-dark">
                <tr>
                    <th style="width:5%">#</th>
                    <th style="width:30%">Fee Type</th>
                    <th class="text-right" style="width:15%">Due</th>
                    <th class="text-right" style="width:18%">Paying</th>
                    <th class="text-right" style="width:14%">Discount</th>
                    <th class="text-right" style="width:14%">Fine</th>
                </tr>
            </thead>
            <tbody id="rapid-items-body">
                {{-- Populated by JS --}}
            </tbody>
        </table>

        <div class="rapid-total-bar">
            <div>
                <span style="color:#b0b0d0; font-size:13px; margin-right:15px;">TOTAL PAYABLE</span>
                <span class="total-amount" id="rapid-total-display">{{ config('school.currency_symbol') }}0.00</span>
            </div>
            <div>
                <button type="button" class="btn btn-outline-light btn-sm mr-2" onclick="RapidMode.cancel()">
                    <kbd class="bg-transparent border-light p-0 mr-1" style="font-size:10px">Esc</kbd> Cancel
                </button>
                <button type="button" class="btn btn-info btn-sm mr-2" onclick="RapidMode.save()">
                    <kbd class="bg-transparent border-light p-0 mr-1" style="font-size:10px">F5</kbd> Save
                </button>
                <button type="button" class="btn btn-success btn-sm" onclick="RapidMode.savePrint()">
                    <kbd class="bg-transparent border-light p-0 mr-1" style="font-size:10px">F6</kbd> Save & Print
                </button>
            </div>
        </div>
    </form>
</div>

{{-- ========================== JAVASCRIPT ENGINE ========================== --}}
<script>
const RapidMode = {
    isActive: false,
    focusableFields: [],
    currentFieldIndex: -1,

    // ===== TOGGLE =====
    toggle() {
        this.isActive = !this.isActive;
        const btn = document.getElementById('rapid-mode-toggle-btn');
        const bar = document.getElementById('rapid-status-bar');
        const body = document.body;

        if (this.isActive) {
            btn.classList.add('active');
            btn.innerHTML = '<i class="fas fa-bolt"></i> Rapid Mode ON';
            bar.style.display = 'block';
            body.classList.add('rapid-mode-on');
            this.setStatus('Rapid Mode Activated — Press F2 to search');
            // Auto-focus search field
            const searchField = document.querySelector('input[name="admission_no"]');
            if (searchField) {
                searchField.focus();
                searchField.select();
            }
            // Store preference
            localStorage.setItem('rapidModeOn', '1');
        } else {
            btn.classList.remove('active');
            btn.innerHTML = '<i class="fas fa-bolt"></i> Rapid Mode';
            bar.style.display = 'none';
            body.classList.remove('rapid-mode-on');
            this.hideInlinePayment();
            localStorage.setItem('rapidModeOn', '0');
        }
    },

    // ===== RESTORE STATE =====
    restore() {
        if (localStorage.getItem('rapidModeOn') === '1') {
            this.toggle(); // Will set isActive = true
        }
    },

    // ===== STATUS BAR =====
    setStatus(text) {
        const el = document.getElementById('rapid-status-text');
        if (el) el.textContent = text;
    },

    // ===== COLLECT ALL UNPAID =====
    collectAll() {
        if (!this.isActive) return;

        // Check all unpaid checkboxes
        const checkboxes = document.querySelectorAll('.fee-item-checkbox');
        if (checkboxes.length === 0) {
            this.setStatus('No unpaid items to collect');
            return;
        }

        checkboxes.forEach(cb => { cb.checked = true; });

        // Build inline payment items
        this.buildInlinePayment();
        this.setStatus('All items selected — Enter amounts, then F5 to save');
    },

    // ===== BUILD INLINE PAYMENT =====
    buildInlinePayment() {
        const panel = document.getElementById('rapid-inline-payment');
        const tbody = document.getElementById('rapid-items-body');
        tbody.innerHTML = '';
        this.focusableFields = [];
        let rowIndex = 0;

        document.querySelectorAll('.fee-item-checkbox:checked').forEach((cb) => {
            const itemId = cb.dataset.itemId;
            const dueAmount = parseFloat(cb.dataset.dueAmount) || 0;
            const fine = parseFloat(cb.dataset.fine) || 0;
            const feeName = cb.dataset.feeName;
            const totalDue = dueAmount + fine;

            const tr = document.createElement('tr');
            tr.dataset.baseDue = dueAmount.toFixed(2);
            tr.innerHTML = `
                <td class="text-center font-weight-bold">${rowIndex + 1}</td>
                <td>
                    ${feeName}
                    <input type="hidden" name="fees[${rowIndex}][item_id]" value="${itemId}">
                </td>
                <td class="text-right font-weight-bold">${totalDue.toFixed(2)}</td>
                <td>
                    <input type="number" name="fees[${rowIndex}][amount]"
                        class="form-control form-control-sm rapid-payment-input rapid-amount"
                        value="${dueAmount.toFixed(2)}" max="${totalDue.toFixed(2)}"
                        step="0.01" data-row="${rowIndex}" required>
                </td>
                <td>
                    <input type="number" name="fees[${rowIndex}][discount]"
                        class="form-control form-control-sm rapid-payment-input rapid-discount"
                        value="0.00" step="0.01" data-row="${rowIndex}">
                </td>
                <td>
                    <input type="number" name="fees[${rowIndex}][fine]"
                        class="form-control form-control-sm rapid-payment-input rapid-fine"
                        value="${fine.toFixed(2)}" step="0.01" data-row="${rowIndex}">
                </td>
            `;
            tbody.appendChild(tr);
            rowIndex++;
        });

        // Show the panel
        panel.style.display = 'block';
        panel.scrollIntoView({ behavior: 'smooth', block: 'center' });

        // Build focus chain: all input fields in order
        this.rebuildFocusChain();

        // Focus the first amount field
        if (this.focusableFields.length > 0) {
            setTimeout(() => {
                this.focusableFields[0].focus();
                this.focusableFields[0].select();
                this.currentFieldIndex = 0;
                this.highlightActiveRow(0);
            }, 100);
        }

        // Bind input events for live total
        this.bindInputEvents();
        this.updateTotal();
    },

    // ===== REBUILD FOCUS CHAIN =====
    rebuildFocusChain() {
        this.focusableFields = Array.from(
            document.querySelectorAll('#rapid-inline-payment input[type="number"], #rapid-inline-payment select, #rapid-inline-payment input[type="date"]')
        );
    },

    // ===== HIGHLIGHT ACTIVE ROW =====
    highlightActiveRow(rowIndex) {
        document.querySelectorAll('#rapid-items-body tr').forEach(tr => tr.classList.remove('rapid-active-row'));
        const rows = document.querySelectorAll('#rapid-items-body tr');
        if (rows[rowIndex]) {
            rows[rowIndex].classList.add('rapid-active-row');
        }
    },

    // ===== BIND INPUT EVENTS =====
    bindInputEvents() {
        // Live total calculation
        document.querySelectorAll('.rapid-amount').forEach(input => {
            input.addEventListener('input', () => this.updateTotal());
        });
        // Discount/fine auto-calc
        document.querySelectorAll('.rapid-discount, .rapid-fine').forEach(input => {
            input.addEventListener('input', (e) => {
                const row = e.target.closest('tr');
                const baseDue = parseFloat(row.dataset.baseDue) || 0;
                const discount = parseFloat(row.querySelector('.rapid-discount').value) || 0;
                const fine = parseFloat(row.querySelector('.rapid-fine').value) || 0;
                const amountField = row.querySelector('.rapid-amount');
                const newAmount = Math.max(0, baseDue + fine - discount);
                amountField.value = newAmount.toFixed(2);
                amountField.max = newAmount.toFixed(2);
                this.updateTotal();
            });
        });

        // Focus tracking
        this.focusableFields.forEach((field, idx) => {
            field.addEventListener('focus', () => {
                this.currentFieldIndex = idx;
                const rowAttr = field.dataset.row;
                if (rowAttr !== undefined) {
                    this.highlightActiveRow(parseInt(rowAttr));
                }
            });
        });
    },

    // ===== UPDATE TOTAL =====
    updateTotal() {
        let total = 0;
        document.querySelectorAll('.rapid-amount').forEach(input => {
            total += parseFloat(input.value) || 0;
        });
        const symbol = @json(config('school.currency_symbol'));
        document.getElementById('rapid-total-display').textContent = symbol + total.toFixed(2);
    },

    // ===== FOCUS NAVIGATION =====
    focusNext() {
        if (this.currentFieldIndex < this.focusableFields.length - 1) {
            this.currentFieldIndex++;
            this.focusableFields[this.currentFieldIndex].focus();
            this.focusableFields[this.currentFieldIndex].select();
        }
    },
    focusPrev() {
        if (this.currentFieldIndex > 0) {
            this.currentFieldIndex--;
            this.focusableFields[this.currentFieldIndex].focus();
            this.focusableFields[this.currentFieldIndex].select();
        }
    },

    // ===== SAVE =====
    save() {
        if (!this.isActive) return;
        const form = document.getElementById('rapid-payment-form');
        document.getElementById('rapid-action-field').value = 'save';
        this.setStatus('Saving payment...');
        form.submit();
    },

    // ===== SAVE & PRINT =====
    savePrint() {
        if (!this.isActive) return;
        const form = document.getElementById('rapid-payment-form');
        document.getElementById('rapid-action-field').value = 'save_print';
        this.setStatus('Saving & printing receipt...');
        form.submit();
    },

    // ===== CANCEL =====
    cancel() {
        this.hideInlinePayment();
        this.setStatus('Payment cancelled — Press F2 to search');
        // Re-focus search if available
        const searchField = document.querySelector('input[name="admission_no"]');
        if (searchField) {
            searchField.focus();
            searchField.select();
        }
    },

    // ===== HIDE INLINE PAYMENT =====
    hideInlinePayment() {
        const panel = document.getElementById('rapid-inline-payment');
        if (panel) panel.style.display = 'none';
        document.querySelectorAll('.fee-item-checkbox').forEach(cb => { cb.checked = false; });
    },

    // ===== SEARCH (F2) =====
    focusSearch() {
        if (!this.isActive) return;
        const searchField = document.querySelector('input[name="admission_no"]');
        if (searchField) {
            searchField.focus();
            searchField.select();
            this.setStatus('Type admission no and press Enter');
        } else {
            // We are on the student view — go back to search
            window.location.href = @json(route('school.collect-fees.index'));
        }
    },

    // ===== GO BACK =====
    goBack() {
        const panel = document.getElementById('rapid-inline-payment');
        if (panel && panel.style.display !== 'none') {
            this.cancel();
            return;
        }
        // If viewing a student, go back to list
        const backBtn = document.querySelector('a[href*="collect-fees"]');
        if (backBtn) backBtn.click();
    }
};

// ===== GLOBAL KEYBOARD HANDLER =====
document.addEventListener('keydown', function(e) {
    if (!RapidMode.isActive) {
        // Only F8 works when Rapid Mode is OFF (to toggle ON)
        if (e.key === 'F8') { e.preventDefault(); RapidMode.toggle(); }
        return;
    }

    // Don't intercept when inside a modal
    if (document.querySelector('.modal.show')) return;

    switch (e.key) {
        case 'F2':
            e.preventDefault();
            RapidMode.focusSearch();
            break;

        case 'F4':
            e.preventDefault();
            RapidMode.collectAll();
            break;

        case 'F5':
            e.preventDefault();
            RapidMode.save();
            break;

        case 'F6':
            e.preventDefault();
            RapidMode.savePrint();
            break;

        case 'F7':
            e.preventDefault();
            // Click the first Apply Discount button
            const discBtn = document.querySelector('.apply-discount-btn');
            if (discBtn) discBtn.click();
            break;

        case 'F8':
            e.preventDefault();
            RapidMode.toggle();
            break;

        case 'Escape':
            e.preventDefault();
            RapidMode.goBack();
            break;

        case 'Enter':
            // If in the admission search field, submit the form
            if (document.activeElement && document.activeElement.name === 'admission_no') {
                e.preventDefault();
                document.activeElement.closest('form').submit();
                return;
            }
            // If in number input within rapid panel, move to next field
            if (document.activeElement && document.activeElement.closest('#rapid-inline-payment')) {
                e.preventDefault();
                RapidMode.focusNext();
            }
            break;
    }
});

// ===== INIT ON DOM READY =====
$(document).ready(function() {
    RapidMode.restore();
});
</script>
