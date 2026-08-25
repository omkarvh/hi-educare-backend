@extends('adminlte::page')

@section('title', 'Rapid Fee Collection (Tally Mode)')

@section('content_header')
    <div class="d-flex justify-content-between align-items-center">
        <h3 class="m-0 text-dark"><i class="fas fa-bolt text-warning"></i> Rapid Fee Collection <small class="text-muted" style="font-size: 0.6em;">ERP Edition</small></h3>
        <div>
            <a href="{{ route('school.collect-fees.index') }}" class="btn btn-sm btn-outline-secondary">
                <i class="fas fa-desktop"></i> Switch to Standard Mode
            </a>
        </div>
    </div>
@stop

@section('content')
<div id="rapid-app" class="rapid-light-theme">
    {{-- 1. COMPACT SEARCH BAR --}}
    <div class="rapid-search-strip mb-2" id="search_strip">
        <div class="input-group input-group-sm shadow-sm">
            <div class="input-group-prepend">
                <span class="input-group-text bg-primary text-white border-0 px-3" style="border-radius:6px 0 0 6px;"><i class="fas fa-search"></i></span>
            </div>
            <input type="text" id="admission_no_search" class="form-control bg-white" 
                   placeholder="Search Student Name or Admission Number...  (F2)" autocomplete="off" style="font-size: 0.95rem; height: 38px; border:1px solid #cbd5e1;">
            <div id="search_suggestions" class="dropdown-menu shadow-lg border-0 w-100 mt-1" style="max-height: 400px; overflow-y: auto; z-index: 2000;">
                {{-- Suggestions here --}}
            </div>
            <div class="input-group-append">
                <button class="btn bg-orange text-white px-4 font-weight-bold" id="search_btn" style="height: 38px; border-radius:0 6px 6px 0; font-size:0.85rem;">
                    GO <kbd class="ml-1 bg-dark shadow-sm" style="font-size:10px;">Enter</kbd>
                </button>
            </div>
        </div>
    </div>
    {{-- Loaded student mini-bar (shown after search, hides the full search strip) --}}
    <div class="rapid-loaded-strip mb-2" id="loaded_strip" style="display:none;">
        <div class="d-flex align-items-center justify-content-between">
            <div class="d-flex align-items-center">
                <span class="badge badge-success mr-2" style="font-size:11px;"><i class="fas fa-check-circle mr-1"></i>LOADED</span>
                <strong id="loaded_student_name" class="mr-2"></strong>
                <span class="text-muted small mr-2" id="loaded_student_id"></span>
                <span class="badge badge-primary" id="loaded_student_class" style="font-size:11px;"></span>
            </div>
            <div class="d-flex align-items-center">
                <span class="text-muted small mr-2" id="fees_scope_info" style="display:none;"></span>
                <div class="btn-group btn-group-sm mr-2" id="fees_scope_toggle">
                    <button type="button" class="btn btn-primary" data-scope="" title="Show every year's fee groups">
                        <i class="fas fa-history"></i> All years
                    </button>
                    <button type="button" class="btn btn-outline-secondary" data-scope="session" title="Only fee groups with dues in the session being viewed">
                        <i class="fas fa-filter"></i> This session
                    </button>
                </div>
                <button class="btn btn-sm btn-outline-primary" id="change_student_btn">
                    <i class="fas fa-exchange-alt mr-1"></i> Change Student <kbd style="font-size:9px;background:rgba(0,0,0,0.1);">F2</kbd>
                </button>
            </div>
        </div>
    </div>

    {{-- DASHBOARD / EMPTY STATE (Shown before search) --}}
    <div id="empty-state" class="py-5">
        <div class="row justify-content-center">
            <div class="col-md-8 text-center">
                <div class="mb-4">
                    <i class="fas fa-keyboard fa-5x text-muted opacity-50"></i>
                </div>
                <h2 class="text-secondary font-weight-bold">Ready for Rapid Collection</h2>
                <p class="text-muted lead mb-5">Start by searching a student's Admission Number or scanning their ID card.</p>
                
                <div class="row text-left">
                    <div class="col-md-4">
                        <div class="card h-100 border-0 shadow-sm border-left border-primary">
                            <div class="card-body">
                                <h6 class="font-weight-bold text-primary"><kbd>F2</kbd> Search</h6>
                                <small class="text-muted">Instantly focus the search bar from anywhere on the screen.</small>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card h-100 border-0 shadow-sm border-left border-success">
                            <div class="card-body">
                                <h6 class="font-weight-bold text-success"><kbd>F4</kbd> Magic Fill</h6>
                                <small class="text-muted">Calculates and fills all outstanding balances including fines.</small>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card h-100 border-0 shadow-sm border-left border-danger">
                            <div class="card-body">
                                <h6 class="font-weight-bold text-danger"><kbd>F5</kbd> Quick Save</h6>
                                <small class="text-muted">Commit transaction and clear screen for the next student.</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- 2. MAIN WORKSPACE (HIDDEN UNTIL STUDENT LOADED) --}}
    <div id="workspace" style="display: none;">
        <div class="row">
            {{-- LEFT: STUDENT MINI-PROFILE --}}
            <div class="col-md-3">
                <div class="card profile-card border-0 shadow-sm">
                    <div class="card-body text-center">
                        <img id="student_photo" src="" class="img-thumbnail rounded-circle mb-3 shadow-sm" 
                             style="width: 120px; height: 120px; object-fit: cover; display: none; margin: 0 auto;">
                        <div id="student_photo_placeholder" class="bg-light rounded-circle mx-auto mb-3 border" 
                             style="width: 120px; height: 120px; display: flex; align-items: center; justify-content: center;">
                            <i class="fas fa-user-graduate fa-4x text-muted"></i>
                        </div>
                        <h4 id="student_name" class="font-weight-bold mb-1 text-dark"></h4>
                        <p id="student_id_text" class="text-muted small mb-3"></p>
                        <div class="badge badge-primary mb-4" id="student_class" style="font-size: 0.9rem; padding: 5px 15px;"></div>
                        
                        <div class="financial-meter mt-3 border rounded p-2 bg-light">
                            <div class="d-flex justify-content-between small px-1">
                                <span class="text-muted">Balance Due</span>
                                <span class="text-danger font-weight-bold" id="total_due_summary"></span>
                            </div>
                            <div class="progress progress-sm mt-1" style="height: 6px;">
                                <div id="payment_progress" class="progress-bar bg-success" style="width: 0%"></div>
                            </div>
                            <div class="d-flex justify-content-between small px-1 mt-1">
                                <span class="text-muted small">Paid: <span id="total_paid_summary" class="text-dark"></span></span>
                                <span class="text-muted small">Wallet: <span class="text-primary font-weight-bold" id="wallet_balance"></span></span>
                            </div>
                        </div>
                    </div>
                </div>
                
                {{-- QUICK CONTROLS --}}
                <div class="card profile-card border-0 shadow-sm mt-3">
                    <div class="card-body p-3">
                        <h6 class="text-uppercase small font-weight-bold border-bottom pb-2 mb-3 text-secondary">Post Settlement</h6>
                        <div class="form-group mb-2">
                            <label class="small font-weight-bold">Payment Mode</label>
                            <select id="payment_mode" class="form-control form-control-sm border-secondary">
                                <option value="Cash">Cash</option>
                                <option value="Card / POS">Card / POS</option>
                                <option value="QR / UPI">QR / UPI</option>
                                <option value="Cheque">Cheque</option>
                                <option value="Bank Transfer">Bank Transfer</option>
                                <option value="Other">Other</option>
                            </select>
                        </div>
                        <div class="form-group mb-2" id="rapid_txn_id_group" style="display: none;">
                            <label class="small font-weight-bold">Ref / Txn ID <span class="text-danger">*</span></label>
                            <input type="text" id="rapid_transaction_id" class="form-control form-control-sm border-secondary" placeholder="Cheque / UPI / Transaction No.">
                        </div>
                        <div class="form-group mb-2">
                            <label class="small font-weight-bold">School Receipt No.</label>
                            <input type="text" id="rapid_school_receipt_no" class="form-control form-control-sm border-secondary" placeholder="Manual Receipt (Optional)">
                        </div>
                        <div class="form-group mb-2">
                            <label class="small font-weight-bold">Special Note</label>
                            <textarea id="rapid_special_note" class="form-control form-control-sm border-secondary" rows="1" placeholder="Any remarks... (Optional)"></textarea>
                        </div>
                        <div class="form-group mb-2">
                            <label class="small font-weight-bold">Target Account</label>
                            <select id="bank_account_id" class="form-control form-control-sm border-secondary">
                                @foreach($bankAccounts as $account)
                                    <option value="{{ $account->id }}" {{ $account->account_type == 'cash' ? 'selected' : '' }}>
                                        {{ $account->display_name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="custom-control custom-switch mt-3">
                            <input type="checkbox" class="custom-control-input" id="use_wallet" value="1">
                            <label class="custom-control-label small font-weight-bold" for="use_wallet">Deduct from Wallet</label>
                        </div>
                    </div>
                </div>
            </div>

            {{-- RIGHT: FEE LEDGER (THE INTERACTIVE PART) --}}
            <div class="col-md-9">
                <div class="card ledger-card border-0 shadow-sm">
                    <div class="card-header bg-white py-3">
                        <div class="d-flex justify-content-between align-items-center">
                            <h5 class="m-0 font-weight-bold text-dark">Fee Itemized Entry</h5>
                            <div class="d-flex align-items-center">
                                <button class="btn btn-sm btn-outline-danger mr-2" id="clear_all_btn" title="Reset all inputs to zero">
                                    <i class="fas fa-eraser"></i> Clear
                                </button>
                                <button class="btn btn-sm btn-success" id="collect_all_btn">
                                    <kbd class="bg-dark-50">F4</kbd> Auto-Fill All
                                </button>
                            </div>
                        </div>
                        {{-- Smart Distribute Bar --}}
                        <div class="mt-3 p-2 rounded d-flex align-items-center" style="background: var(--tpl-primary-soft); border: 1px dashed var(--tpl-primary-2);" id="distribute_bar" style="display:none;">
                            <i class="fas fa-hand-holding-usd text-indigo mr-2" style="font-size:1.2rem; color:var(--tpl-primary-2);"></i>
                            <label class="mb-0 mr-2 small font-weight-bold text-nowrap" style="color:var(--tpl-primary-deep);">Enter Amount & Distribute:</label>
                            <div class="input-group input-group-sm" style="max-width: 220px;">
                                <div class="input-group-prepend">
                                    <span class="input-group-text font-weight-bold" style="background:var(--tpl-primary-2);color:#fff;border:none;">{{ config('school.currency_symbol') }}</span>
                                </div>
                                <input type="number" id="distribute_amount" class="form-control font-weight-bold text-right" placeholder="0.00" step="0.01" min="0" style="border-color:var(--tpl-primary-2);">
                            </div>
                            <button class="btn btn-sm ml-2 font-weight-bold text-white" id="distribute_btn" style="background:var(--tpl-primary-2);">
                                <i class="fas fa-random"></i> Distribute
                            </button>
                            <small class="ml-3 text-muted" id="distribute_hint">Fills oldest dues first until the amount is exhausted.</small>
                        </div>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive" style="max-height: 500px; overflow-y: auto;">
                            <table class="table table-sm table-head-fixed mb-0" id="ledger_table">
                                <thead style="background: #f8f9fc;">
                                    <tr>
                                        <th style="width: 40px;" class="pl-3">#</th>
                                        <th>Fee Component</th>
                                        <th>Due Date</th>
                                        <th class="text-right">Total Payable</th>
                                        <th class="text-right" style="width: 140px;">Settling Now</th>
                                        <th class="text-right" style="width: 110px;">Disc (-)</th>
                                        <th class="text-right" style="width: 110px;">Fine (+)</th>
                                    </tr>
                                </thead>
                                <tbody id="ledger_body">
                                    {{-- Populated by JS --}}
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <div class="card-footer bg-light d-flex justify-content-between align-items-center p-3 border-top">
                        <div>
                            <span class="text-muted mr-2">Components Affected:</span>
                            <span id="selected_count" class="font-weight-bold text-dark">0</span>
                        </div>
                        <div class="text-right">
                            <h2 class="m-0 font-weight-bold text-primary" id="total_payable_display">0.00</h2>
                            <span class="small text-muted font-weight-bold text-uppercase">Net Settlement Amount</span>
                        </div>
                    </div>
                </div>

                {{-- Action Buttons Row --}}
                <div class="d-flex justify-content-end mt-3 mb-5" id="action_buttons" style="display:none !important;">
                    <button class="btn btn-outline-secondary btn-lg mr-2" onclick="RapidEngine.resetOrBack()">
                        <i class="fas fa-times-circle"></i> Cancel
                    </button>
                    <button class="btn btn-info btn-lg mr-2 shadow-sm" onclick="RapidEngine.submitPayment('save')">
                        <i class="fas fa-save"></i> Save Only <kbd class="ml-1" style="background:rgba(0,0,0,0.2);font-size:11px;">F5</kbd>
                    </button>
                    <button class="btn btn-primary btn-lg shadow-sm" onclick="RapidEngine.submitPayment('save_print')">
                        <i class="fas fa-print"></i> Save & Print <kbd class="ml-1" style="background:rgba(0,0,0,0.2);font-size:11px;">F6</kbd>
                    </button>
                </div>
            </div>
        </div>
    </div>

    {{-- 3. STATUS BAR (KEYBOARD HINTS + CLICKABLE ACTIONS) --}}
    <div id="rapid-shortcut-bar">
        <div class="shortcut-item shortcut-btn" onclick="RapidEngine.focusSearch()" title="Focus search bar"><kbd>F2</kbd> SEARCH</div>
        <div class="shortcut-item shortcut-btn" onclick="RapidEngine.collectAll()" title="Auto-fill all balances"><kbd>F4</kbd> AUTO-FILL</div>
        <div class="shortcut-item shortcut-btn shortcut-save" onclick="RapidEngine.submitPayment('save')" title="Save payment"><kbd>F5</kbd> <i class="fas fa-save mr-1"></i>SAVE</div>
        <div class="shortcut-item shortcut-btn shortcut-print" onclick="RapidEngine.submitPayment('save_print')" title="Save & print receipt"><kbd>F6</kbd> <i class="fas fa-print mr-1"></i>SAVE & PRINT</div>
        <div class="shortcut-item shortcut-btn" onclick="RapidEngine.focusDiscount()" title="Jump to discount field"><kbd>F7</kbd> DISCOUNT</div>
        <div class="shortcut-item shortcut-btn" onclick="RapidEngine.clearAllInputs()" title="Clear all filled amounts"><kbd>F8</kbd> <i class="fas fa-eraser mr-1"></i>CLEAR</div>
        <div class="shortcut-item"><kbd>Esc</kbd> CANCEL</div>
        <div class="shortcut-item"><kbd>↩</kbd> NEXT</div>
        <div class="status-msg ml-auto" id="app_status">SYSTEM READY</div>
    </div>
</div>

{{-- MODALS FOR ALERTS --}}
<div class="modal fade" id="rapid_feedback_modal" tabindex="-1">
    <div class="modal-dialog modal-sm modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-body text-center p-4" id="feedback_content"></div>
        </div>
    </div>
</div>

@stop

@section('css')
<style>
    #rapid-app { background: #f4f6f9; min-height: 90vh; padding: 10px 20px; }
    .btn-orange { background-color: #ff851b; color: #fff; }
    .btn-orange:hover { background-color: #e67700; color: #fff; }
    #admission_no_search:focus { box-shadow: 0 0 0 2px rgba(59,130,246,0.2); border-color: #3b82f6; }

    /* --- SEARCH STRIP --- */
    .rapid-search-strip { border-radius: 8px; background: #fff; padding: 6px 10px; border: 1px solid #e2e8f0; box-shadow: 0 1px 3px rgba(0,0,0,0.06); }
    .rapid-loaded-strip { border-radius: 8px; background: #f0fdf4; padding: 8px 14px; border: 1px solid #bbf7d0; }
    
    /* --- SHORTCUT BAR --- */
    #rapid-shortcut-bar {
        position: fixed;
        bottom: 0;
        left: 0;
        right: 0;
        background: #1e293b;
        color: #f8fafc;
        padding: 5px 25px;
        display: flex;
        align-items: center;
        z-index: 1050;
        border-top: 1px solid #334155;
        font-size: 10px;
        font-weight: 600;
        letter-spacing: 0.5px;
    }
    .shortcut-item { margin-right: 25px; display: flex; align-items: center; }
    .shortcut-item kbd { 
        background: #475569; border: 1px solid #64748b; border-radius: 4px; 
        padding: 1px 7px; margin-right: 8px; font-size: 10px; color: #fff;
        box-shadow: 0 1px 0 rgba(0,0,0,0.2);
    }
    .status-msg { color: #4ade80; text-transform: uppercase; font-weight: 800; border-left: 1px solid #475569; padding-left: 15px; }

    /* --- LEDGER TABLE --- */
    #ledger_table { border: 1px solid #94a3b8; }
    #ledger_table th { font-size: 11px; text-transform: uppercase; color: #1e293b; font-weight: 800; padding: 12px 8px; background: #e2e8f0; border-bottom: 2px solid #64748b; }
    #ledger_table td { vertical-align: middle; padding: 8px; border-bottom: 1px solid #cbd5e1; border-right: 1px solid #f1f5f9; }
    .ledger-input { 
        text-align: right; font-weight: 700; padding: 4px 10px; border-radius: 4px;
        border: 1.5px solid #64748b; background-color: #fff; transition: all 0.15s;
        width: 100%; font-size: 14px; color: #0f172a;
    }
    .ledger-input:focus { 
        background-color: #fff; border-color: #2563eb; 
        box-shadow: 0 0 0 3px rgba(37,99,235,0.15); outline: none;
    }
    .row-active { background-color: #eff6ff !important; box-shadow: inset 4px 0 0 #3b82f6; }
    
    tr.unpaid-row { background: white; }
    tr.partial-row { background: #fffcf0; }
    tr.paid-row { opacity: 0.5; background: #f8fafc; pointer-events: none; }

    /* --- GROUP HEADERS --- */
    .group-header { background: #f1f5f9; transition: background 0.15s; }
    .group-header:hover { background: #e2e8f0; }
    .group-header.group-paid { background: #f0fdf4; border-left: 3px solid #22c55e; }
    .group-header.group-paid:hover { background: #dcfce7; }
    .group-chevron { transition: transform 0.2s ease; }
    .group-expanded .group-chevron { transform: rotate(90deg); }

    /* --- PROFILE & MISC --- */
    .profile-card { border-radius: 12px; border: 1px solid #e2e8f0; }
    .financial-meter { background: #f1f5f9; border: 1px solid #e2e8f0; }
    
    kbd.bg-dark-50 { background: rgba(0,0,0,0.15); color: #2d3748; padding: 2px 5px; font-size: 12px; vertical-align: middle; }

    /* --- EMPTY STATE --- */
    #empty-state h2 { letter-spacing: -0.5px; }
    #empty-state .card { transition: transform 0.2s; cursor: default; }
    #empty-state .card:hover { transform: translateY(-3px); }

    .processing { cursor: wait; pointer-events: none; opacity: 0.6; }

    /* --- SHORTCUT BAR BUTTONS --- */
    .shortcut-btn { cursor: pointer; padding: 4px 10px; border-radius: 4px; transition: background 0.15s; user-select: none; }
    .shortcut-btn:hover { background: #334155; }
    .shortcut-btn.shortcut-save:hover { background: #166534; }
    .shortcut-btn.shortcut-print:hover { background: #1e40af; }
    .shortcut-btn:active { transform: scale(0.95); }

    /* --- ACTION BUTTONS ROW --- */
    #action_buttons .btn { border-radius: 8px; font-weight: 600; }
    #action_buttons kbd { border-radius: 3px; }
</style>
@stop

@section('js')
<script>
const RapidConfig = {
    symbol: @json(config('school.currency_symbol')),
    searchUrl: "{{ route('school.collect-fees.rapid.student-detail') }}",
    suggestUrl: "{{ route('school.collect-fees.rapid.student-suggestions') }}",
    saveUrl: "{{ route('school.collect-fees.store') }}",
};

const RapidEngine = {
    currentStudent: null,
    focusedRowIndex: -1,
    focusChain: [],
    suggestTimer: null,
    feesScope: '', // '' = all years (default), 'session' = effective session only

    init() {
        this.bindShortcuts();
        this.bindEvents();
        this.bindScopeToggle();
        setTimeout(() => document.getElementById('admission_no_search').focus(), 100);
    },

    bindScopeToggle() {
        document.querySelectorAll('#fees_scope_toggle button').forEach(btn => {
            btn.addEventListener('click', () => {
                if (this.feesScope === btn.dataset.scope) return;
                this.feesScope = btn.dataset.scope;
                document.querySelectorAll('#fees_scope_toggle button').forEach(b => {
                    const active = b.dataset.scope === this.feesScope;
                    b.classList.toggle('btn-primary', active);
                    b.classList.toggle('btn-outline-secondary', !active);
                });
                // Reload the current student under the new scope.
                if (this.currentStudent) {
                    document.getElementById('admission_no_search').value = this.currentStudent.student.admission_no;
                    this.searchStudent();
                }
            });
        });
    },

    bindShortcuts() {
        document.addEventListener('keydown', (e) => {
            // Global overrides
            if (e.key === 'F2') { e.preventDefault(); this.focusSearch(); }
            if (e.key === 'F4') { e.preventDefault(); this.collectAll(); }
            if (e.key === 'F5') { e.preventDefault(); this.submitPayment('save'); }
            if (e.key === 'F6') { e.preventDefault(); this.submitPayment('save_print'); }
            if (e.key === 'F7') { e.preventDefault(); this.focusDiscount(); }
            if (e.key === 'F8') { e.preventDefault(); this.clearAllInputs(); }
            if (e.key === 'Escape') { e.preventDefault(); this.resetOrBack(); }
            
            // Enter Key logic
            if (e.key === 'Enter') {
                if (document.activeElement.id === 'admission_no_search') {
                    const firstSuggest = document.querySelector('.suggest-item');
                    if (firstSuggest && document.getElementById('search_suggestions').style.display === 'block') {
                        firstSuggest.click();
                    } else {
                        this.searchStudent();
                    }
                } else if (document.activeElement.classList.contains('ledger-input')) {
                    e.preventDefault();
                    this.moveFocus(1);
                }
            }
        });
    },

    bindEvents() {
        document.getElementById('search_btn').onclick = () => this.searchStudent();
        document.getElementById('collect_all_btn').onclick = () => this.collectAll();
        document.getElementById('clear_all_btn').onclick = () => this.clearAllInputs();
        document.getElementById('distribute_btn').onclick = () => this.autoDistribute();
        document.getElementById('change_student_btn').onclick = () => this.changeStudent();

        // Payment mode toggle for reference/transaction ID field
        document.getElementById('payment_mode').onchange = () => this.toggleTransactionId();

        // Allow Enter in distribute input to trigger distribute
        document.getElementById('distribute_amount').addEventListener('keydown', (e) => {
            if (e.key === 'Enter') { e.preventDefault(); this.autoDistribute(); }
        });
        
        // Autocomplete search
        const searchInput = document.getElementById('admission_no_search');
        searchInput.oninput = () => {
            clearTimeout(this.suggestTimer);
            const val = searchInput.value.trim();
            if (val.length < 2) {
                this.hideSuggestions();
                return;
            }
            this.suggestTimer = setTimeout(() => this.fetchSuggestions(val), 300);
        };

        // Hide suggestions on click outside
        document.addEventListener('click', (e) => {
            if (!e.target.closest('#admission_no_search') && !e.target.closest('#search_suggestions')) {
                this.hideSuggestions();
            }
        });

        // Delegate input events for totals
        document.getElementById('ledger_body').oninput = (e) => {
            if (e.target.classList.contains('ledger-input')) {
                const tr = e.target.closest('tr');
                if (e.target.classList.contains('input-disc') || e.target.classList.contains('input-fine')) {
                    this.recalcRow(tr);
                }
                this.updateNetTotal();
            }
        };
    },

    async fetchSuggestions(query) {
        try {
            const resp = await fetch(`${RapidConfig.suggestUrl}?q=${encodeURIComponent(query)}`);
            const data = await resp.json();
            this.renderSuggestions(data);
        } catch (e) { console.error(e); }
    },

    renderSuggestions(data) {
        const list = document.getElementById('search_suggestions');
        list.innerHTML = '';
        if (data.length === 0) {
            this.hideSuggestions();
            return;
        }

        data.forEach(s => {
            const item = document.createElement('div');
            item.className = 'dropdown-item suggest-item border-bottom py-2';
            item.style.cursor = 'pointer';
            item.innerHTML = `
                <div class="d-flex justify-content-between">
                    <strong>${s.text}</strong>
                    <span class="badge badge-light">${s.admission_no}</span>
                </div>
                <div class="small text-muted">${s.subtext}</div>
            `;
            item.onclick = () => {
                document.getElementById('admission_no_search').value = s.admission_no;
                this.hideSuggestions();
                this.searchStudent();
            };
            list.appendChild(item);
        });
        list.style.display = 'block';
    },

    hideSuggestions() {
        document.getElementById('search_suggestions').style.display = 'none';
    },

    async searchStudent() {
        const val = document.getElementById('admission_no_search').value.trim();
        if (!val) return;

        this.setStatus('SEARCHING...', 'warning');
        try {
            const resp = await fetch(`${RapidConfig.searchUrl}?search=${encodeURIComponent(val)}&fees_scope=${this.feesScope}`);
            if (!resp.ok) {
                const err = await resp.json();
                throw new Error(err.error || 'Student not found');
            }
            const data = await resp.json();
            this.currentStudent = data;
            this.renderStudent(data);
            this.setStatus('STUDENT LOADED', 'success');
        } catch (err) {
            this.setStatus(err.message, 'danger');
        }
    },

    renderStudent(data) {
        // Hide Empty State, swap search bar to loaded strip
        document.getElementById('empty-state').style.display = 'none';
        document.getElementById('search_strip').style.display = 'none';
        document.getElementById('loaded_strip').style.display = 'block';
        document.getElementById('loaded_student_name').textContent = data.student.full_name;
        document.getElementById('loaded_student_id').textContent = data.student.admission_no;
        document.getElementById('loaded_student_class').textContent = data.student.class_section.toUpperCase();

        // Scope info: warn that visible totals are a filtered view
        const scopeInfo = document.getElementById('fees_scope_info');
        if (data.fees_scope && data.fees_scope.active) {
            const hidden = data.fees_scope.hidden_groups;
            scopeInfo.textContent = (hidden > 0 ? `${hidden} other-year group(s) hidden — ` : '')
                + `showing ${data.fees_scope.label || 'this session'} only`;
            scopeInfo.style.display = '';
        } else {
            scopeInfo.style.display = 'none';
        }

        // Profile
        document.getElementById('student_name').textContent = data.student.full_name;
        document.getElementById('student_id_text').textContent = `ADMISSION NO: ${data.student.admission_no}`;
        document.getElementById('student_class').textContent = data.student.class_section.toUpperCase();
        document.getElementById('wallet_balance').textContent = `${RapidConfig.symbol} ${data.student.wallet_balance.toFixed(2)}`;
        document.getElementById('total_due_summary').textContent = `${RapidConfig.symbol} ${data.financials.balance_due.toFixed(2)}`;
        document.getElementById('total_paid_summary').textContent = `${RapidConfig.symbol} ${data.financials.total_paid.toFixed(2)}`;
        
        const perc = (data.financials.total_paid / data.financials.total_assigned) * 100;
        document.getElementById('payment_progress').style.width = `${perc}%`;

        if (data.student.photo) {
            document.getElementById('student_photo').src = data.student.photo;
            document.getElementById('student_photo').style.display = 'block';
            document.getElementById('student_photo_placeholder').style.display = 'none';
        } else {
            document.getElementById('student_photo').style.display = 'none';
            document.getElementById('student_photo_placeholder').style.display = 'flex';
        }

        // Ledger
        const tbody = document.getElementById('ledger_body');
        tbody.innerHTML = '';
        let rowCount = 0;
        let groupIndex = 0;
        
        data.ledger.forEach(group => {
            const groupId = `grp_${groupIndex++}`;
            const allPaid = group.items.every(i => i.status === 'paid');
            const paidCount = group.items.filter(i => i.status === 'paid').length;
            const totalCount = group.items.length;

            // Group Header Row
            const gRow = document.createElement('tr');
            gRow.className = allPaid ? 'group-header group-paid' : 'group-header';
            gRow.dataset.groupId = groupId;
            gRow.style.cursor = 'pointer';
            gRow.onclick = () => this.toggleGroup(groupId);

            const chevron = allPaid ? 'fa-chevron-right' : 'fa-chevron-down';
            const icon = allPaid ? 'fa-folder text-success' : 'fa-folder-open text-primary';
            const badge = allPaid 
                ? `<span class="badge badge-success ml-2"><i class="fas fa-check-circle mr-1"></i>FULLY PAID (${totalCount})</span>` 
                : (paidCount > 0 ? `<span class="badge badge-warning ml-2">${paidCount}/${totalCount} paid</span>` : '');

            gRow.innerHTML = `<td colspan="7" class="small font-weight-bold text-uppercase py-2 pl-3">
                <i class="fas ${chevron} mr-2 group-chevron text-secondary" style="font-size:10px;transition:transform 0.2s;"></i>
                <i class="fas ${icon} mr-1"></i> ${group.group_name} ${badge}
                ${allPaid ? '<span class="float-right small text-muted font-italic" style="text-transform:none;">Click to expand</span>' : ''}
            </td>`;
            tbody.appendChild(gRow);

            group.items.forEach(item => {
                const isPaid = item.status === 'paid';
                const tr = document.createElement('tr');
                tr.className = isPaid ? 'paid-row' : (item.status === 'partial' ? 'partial-row' : 'unpaid-row');
                tr.dataset.baseDue = item.due_amount;
                tr.dataset.itemId = item.id;
                tr.dataset.group = groupId;
                tr.dataset.rawDate = item.due_date_raw;

                // Auto-collapse: fully-paid groups are hidden by default
                if (allPaid) {
                    tr.style.display = 'none';
                }
                
                tr.innerHTML = `
                    <td class="text-muted small pl-3">${++rowCount}</td>
                    <td class="font-weight-bold text-dark">${item.name}</td>
                    <td class="small text-muted">${item.due_date}</td>
                    <td class="text-right font-weight-bold text-dark">${item.total_balance.toFixed(2)}</td>
                    <td><input type="number" class="ledger-input input-pay" value="0.00" step="0.01" data-row="${rowCount}"></td>
                    <td><input type="number" class="ledger-input input-disc" value="0.00" step="0.01" data-row="${rowCount}"></td>
                    <td><input type="number" class="ledger-input input-fine" value="${item.calculated_fine.toFixed(2)}" step="0.01" data-row="${rowCount}"></td>
                `;
                tbody.appendChild(tr);
            });
        });

        document.getElementById('workspace').style.display = 'block';
        document.getElementById('action_buttons').style.display = 'flex';
        document.getElementById('action_buttons').style.cssText = 'display:flex !important';
        this.updateFocusChain();
        this.updateNetTotal();
    },

    collectAll() {
        if (!this.currentStudent) return;
        document.querySelectorAll('tr.unpaid-row, tr.partial-row').forEach(tr => {
            const baseDue = parseFloat(tr.dataset.baseDue);
            const fine = parseFloat(tr.querySelector('.input-fine').value) || 0;
            const disc = parseFloat(tr.querySelector('.input-disc').value) || 0;
            tr.querySelector('.input-pay').value = (baseDue + fine - disc).toFixed(2);
        });
        this.updateNetTotal();
        this.moveFocusToFirstInput();
        this.setStatus('ALL BALANCES LOADED', 'success');
    },

    /**
     * Smart Auto-Distribute: Takes a lump sum and distributes it across
     * unpaid/partial fee rows in chronological order (oldest due first).
     * Each row gets filled up to its max payable before moving to the next.
     */
    autoDistribute() {
        if (!this.currentStudent) return;

        const input = document.getElementById('distribute_amount');
        let remaining = parseFloat(input.value) || 0;

        if (remaining <= 0) {
            this.setStatus('ENTER A VALID AMOUNT TO DISTRIBUTE', 'danger');
            input.focus();
            return;
        }

        // First, clear all payment inputs
        document.querySelectorAll('tr.unpaid-row .input-pay, tr.partial-row .input-pay').forEach(inp => {
            inp.value = '0.00';
        });

        // Collect all eligible rows in DOM order
        const rows = Array.from(document.querySelectorAll('tr.unpaid-row, tr.partial-row'));
        
        // IMPORTANT: Sort rows chronologically (Oldest dues first) ignoring visual group order
        rows.sort((a, b) => {
            const dateA = parseInt(a.dataset.rawDate) || 0;
            const dateB = parseInt(b.dataset.rawDate) || 0;
            return dateA - dateB;
        });

        let distributed = 0;

        for (const tr of rows) {
            if (remaining <= 0) break;

            const baseDue = parseFloat(tr.dataset.baseDue) || 0;
            const fine = parseFloat(tr.querySelector('.input-fine').value) || 0;
            const disc = parseFloat(tr.querySelector('.input-disc').value) || 0;
            const maxPayable = Math.max(0, baseDue + fine - disc);

            if (maxPayable <= 0) continue;

            const allocate = Math.min(remaining, maxPayable);
            tr.querySelector('.input-pay').value = allocate.toFixed(2);
            remaining = parseFloat((remaining - allocate).toFixed(2)); // avoid float drift
            distributed++;
        }

        this.updateNetTotal();

        if (remaining > 0) {
            this.setStatus(`DISTRIBUTED — ${RapidConfig.symbol} ${remaining.toFixed(2)} EXCESS (total dues exhausted)`, 'warning');
        } else {
            this.setStatus(`DISTRIBUTED ACROSS ${distributed} COMPONENT(S)`, 'success');
        }
    },

    clearAllInputs() {
        if (!this.currentStudent) return;
        document.querySelectorAll('tr.unpaid-row, tr.partial-row').forEach(tr => {
            tr.querySelector('.input-pay').value = '0.00';
            tr.querySelector('.input-disc').value = '0.00';
        });
        document.getElementById('distribute_amount').value = '';
        this.updateNetTotal();
        this.setStatus('ALL INPUTS CLEARED', 'success');
    },

    recalcRow(tr) {
        const baseDue = parseFloat(tr.dataset.baseDue) || 0;
        const disc = parseFloat(tr.querySelector('.input-disc').value) || 0;
        const fine = parseFloat(tr.querySelector('.input-fine').value) || 0;
        const payInput = tr.querySelector('.input-pay');
        
        const newVal = Math.max(0, baseDue + fine - disc);
        payInput.value = newVal.toFixed(2);
    },

    updateNetTotal() {
        let total = 0;
        let count = 0;
        document.querySelectorAll('.input-pay').forEach(input => {
            const val = parseFloat(input.value) || 0;
            if (val > 0) {
                total += val;
                count++;
            }
        });
        document.getElementById('total_payable_display').textContent = `${RapidConfig.symbol} ${total.toFixed(2)}`;
        document.getElementById('selected_count').textContent = count;
    },

    async submitPayment(action) {
        if (!this.currentStudent) return;
        
        const payments = [];
        document.querySelectorAll('.input-pay').forEach(input => {
            const val = parseFloat(input.value) || 0;
            if (val > 0) {
                const tr = input.closest('tr');
                payments.push({
                    item_id: tr.dataset.itemId,
                    amount: val,
                    discount: tr.querySelector('.input-disc').value,
                    fine: tr.querySelector('.input-fine').value
                });
            }
        });

        if (payments.length === 0) {
            this.setStatus('NO PAYMENTS ENTERED', 'danger');
            return;
        }

        this.setStatus('PROCESSING...', 'warning');
        document.getElementById('workspace').classList.add('processing');

        const formData = new FormData();
        formData.append('_token', '{{ csrf_token() }}');
        formData.append('student_id', this.currentStudent.student.id);
        formData.append('payment_date', new Date().toISOString().split('T')[0]);
        formData.append('payment_mode', document.getElementById('payment_mode').value);
        formData.append('target_bank_account_id', document.getElementById('bank_account_id').value);
        formData.append('use_wallet', document.getElementById('use_wallet').checked ? 1 : 0);
        formData.append('action', action);

        const schoolReceiptNo = document.getElementById('rapid_school_receipt_no').value.trim();
        if (schoolReceiptNo) formData.append('school_receipt_no', schoolReceiptNo);
        
        const specialNote = document.getElementById('rapid_special_note').value.trim();
        if (specialNote) formData.append('special_note', specialNote);

        // Include transaction reference for non-cash payments
        const txnId = document.getElementById('rapid_transaction_id').value.trim();
        const payMode = document.getElementById('payment_mode').value;
        if (payMode !== 'Cash' && !txnId) {
            this.setStatus('REFERENCE / TXN ID REQUIRED', 'danger');
            document.getElementById('rapid_transaction_id').focus();
            document.getElementById('workspace').classList.remove('processing');
            return;
        }
        if (txnId) {
            formData.append('transaction_id', txnId);
        }

        payments.forEach((p, idx) => {
            formData.append(`fees[${idx}][item_id]`, p.item_id);
            formData.append(`fees[${idx}][amount]`, p.amount);
            formData.append(`fees[${idx}][discount]`, p.discount);
            formData.append(`fees[${idx}][fine]`, p.fine);
        });

        try {
            const resp = await fetch(RapidConfig.saveUrl, {
                method: 'POST',
                body: formData,
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            });

            if (resp.redirected) {
                window.location.href = resp.url;
                return;
            }

            const data = await resp.json();
            if (data.error) throw new Error(data.error);
            
            this.showFeedback('SUCCESS: PAYMENT RECORDED', 'success');
            setTimeout(() => location.reload(), 1500);
        } catch (err) {
            this.showFeedback(err.message, 'danger');
            document.getElementById('workspace').classList.remove('processing');
        }
    },

    // --- UTILITIES ---
    playAudio(type) {
        const audioCtx = new (window.AudioContext || window.webkitAudioContext)();
        const oscillator = audioCtx.createOscillator();
        const gainNode = audioCtx.createGain();
        
        oscillator.connect(gainNode);
        gainNode.connect(audioCtx.destination);
        
        if (type === 'success') {
            oscillator.type = 'sine';
            oscillator.frequency.setValueAtTime(880, audioCtx.currentTime); // A5
            oscillator.frequency.exponentialRampToValueAtTime(1320, audioCtx.currentTime + 0.1); // E6
            gainNode.gain.setValueAtTime(0.1, audioCtx.currentTime);
            gainNode.gain.exponentialRampToValueAtTime(0.01, audioCtx.currentTime + 0.2);
            oscillator.start();
            oscillator.stop(audioCtx.currentTime + 0.2);
        } else if (type === 'error') {
            oscillator.type = 'sawtooth';
            oscillator.frequency.setValueAtTime(220, audioCtx.currentTime); // A3
            oscillator.frequency.linearRampToValueAtTime(110, audioCtx.currentTime + 0.2); // A2
            gainNode.gain.setValueAtTime(0.1, audioCtx.currentTime);
            gainNode.gain.linearRampToValueAtTime(0.01, audioCtx.currentTime + 0.3);
            oscillator.start();
            oscillator.stop(audioCtx.currentTime + 0.3);
        }
    },

    setStatus(msg, type) {
        if (type === 'success' || type === 'danger') this.playAudio(type === 'success' ? 'success' : 'error');
        const el = document.getElementById('app_status');
        el.textContent = msg;
        el.classList.remove('text-success', 'text-danger', 'text-warning');
        el.classList.add(`text-${type}`);
    },

    showFeedback(msg, type) {
        const modal = $('#rapid_feedback_modal');
        const content = document.getElementById('feedback_content');
        content.innerHTML = `<h5 class="text-${type} font-weight-bold">${msg}</h5>`;
        modal.modal('show');
        setTimeout(() => modal.modal('hide'), 2000);
    },

    focusSearch() {
        // If loaded strip is showing, switch back to search strip
        if (document.getElementById('loaded_strip').style.display !== 'none') {
            this.changeStudent();
        } else {
            document.getElementById('admission_no_search').focus();
            document.getElementById('admission_no_search').select();
        }
    },

    changeStudent() {
        document.getElementById('loaded_strip').style.display = 'none';
        document.getElementById('search_strip').style.display = 'block';
        document.getElementById('admission_no_search').value = '';
        document.getElementById('admission_no_search').focus();
    },

    resetOrBack() {
        if (document.getElementById('workspace').style.display !== 'none') {
            location.reload();
        } else {
            window.location.href = "{{ route('school.collect-fees.index') }}";
        }
    },

    updateFocusChain() {
        this.focusChain = Array.from(document.querySelectorAll('.ledger-input'));
    },

    moveFocus(delta) {
        const active = document.activeElement;
        const idx = this.focusChain.indexOf(active);
        if (idx !== -1) {
            const nextIdx = idx + delta;
            if (this.focusChain[nextIdx]) {
                this.focusChain[nextIdx].focus();
                this.focusChain[nextIdx].select();
                this.highlightRow(this.focusChain[nextIdx]);
            }
        }
    },

    moveFocusToFirstInput() {
        if (this.focusChain.length > 0) {
            this.focusChain[0].focus();
            this.focusChain[0].select();
            this.highlightRow(this.focusChain[0]);
        }
    },

    highlightRow(input) {
        document.querySelectorAll('#ledger_body tr').forEach(tr => tr.classList.remove('row-active'));
        input.closest('tr').classList.add('row-active');
    },

    focusDiscount() {
        const active = document.activeElement;
        if (active && active.closest('tr')) {
            const discInput = active.closest('tr').querySelector('.input-disc');
            if (discInput) {
                discInput.focus();
                discInput.select();
            }
        }
    },

    toggleTransactionId() {
        const mode = document.getElementById('payment_mode').value;
        const group = document.getElementById('rapid_txn_id_group');
        const input = document.getElementById('rapid_transaction_id');
        if (mode !== 'Cash') {
            group.style.display = 'block';
        } else {
            group.style.display = 'none';
            input.value = '';
        }
    },

    toggleGroup(groupId) {
        const header = document.querySelector(`tr[data-group-id="${groupId}"]`);
        const children = document.querySelectorAll(`tr[data-group="${groupId}"]`);
        const isExpanded = header.classList.contains('group-expanded');

        if (isExpanded) {
            // Collapse
            header.classList.remove('group-expanded');
            const chevron = header.querySelector('.group-chevron');
            if (chevron) { chevron.classList.remove('fa-chevron-down'); chevron.classList.add('fa-chevron-right'); }
            children.forEach(tr => { tr.style.display = 'none'; });
            // Update hint text
            const hint = header.querySelector('.float-right');
            if (hint) hint.textContent = 'Click to expand';
        } else {
            // Expand
            header.classList.add('group-expanded');
            const chevron = header.querySelector('.group-chevron');
            if (chevron) { chevron.classList.remove('fa-chevron-right'); chevron.classList.add('fa-chevron-down'); }
            children.forEach(tr => { tr.style.display = ''; });
            const hint = header.querySelector('.float-right');
            if (hint) hint.textContent = 'Click to collapse';
        }
    }
};

$(document).ready(() => RapidEngine.init());
</script>
@stop

