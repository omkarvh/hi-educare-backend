@extends('adminlte::page')

@section('title', 'Finance & Fees — Module Guide')

@section('content_header')@stop

@section('css')
<style>
    .g-card { font-family:'Inter',sans-serif; background:#fcfbf9; border:1px solid #eae7e1; border-radius:12px; box-shadow:0 2px 5px rgba(0,0,0,0.04); margin-bottom:22px; }
    .g-head { padding:16px 20px; border-bottom:1px solid #e2e8f0; font-weight:700; color:#0f172a; font-size:1.05rem; }
    .g-head .num { display:inline-flex; width:26px; height:26px; border-radius:50%; background:#0f172a; color:#fff; align-items:center; justify-content:center; font-size:0.8rem; margin-right:8px; }
    .g-body { padding:20px; color:#334155; font-size:0.92rem; }
    .g-flow { display:flex; flex-wrap:wrap; align-items:stretch; gap:0; }
    .g-step { flex:1; min-width:130px; background:#fff; border:1px solid #e2e8f0; border-radius:10px; padding:14px; text-align:center; }
    .g-step .ic { width:42px; height:42px; border-radius:9px; margin:0 auto 8px; display:flex; align-items:center; justify-content:center; font-size:1.1rem; }
    .g-step .t { font-weight:700; color:#0f172a; font-size:0.85rem; }
    .g-step .d { font-size:0.74rem; color:#64748b; margin-top:3px; }
    .g-arrow { display:flex; align-items:center; color:#cbd5e1; font-size:1.2rem; padding:0 6px; }
    .g-bg-sky{background:#e0f2fe;color:#0284c7;} .g-bg-teal{background:#ccfbf1;color:#0d9488;}
    .g-bg-emerald{background:#d1fae5;color:#059669;} .g-bg-indigo{background:var(--tpl-primary-soft);color:var(--tpl-primary);}
    .g-bg-rose{background:#ffe4e6;color:#e11d48;} .g-bg-slate{background:#f1f5f9;color:#64748b;}
    .g-bg-amber{background:#fef3c7;color:#d97706;}
    .text-teal{color:#0d9488;}
    .g-table { width:100%; font-size:0.88rem; }
    .g-table th { background:#0f172a; color:#fff; font-size:0.72rem; text-transform:uppercase; padding:9px 14px; letter-spacing:0.5px; }
    .g-table td { padding:9px 14px; border-bottom:1px solid #f1f5f9; vertical-align:top; }
    .g-note { background:#f0fdfa; border:1px solid #99f6e4; color:#115e59; border-radius:8px; padding:10px 14px; font-size:0.85rem; }
    @media (max-width: 768px){ .g-arrow{ transform:rotate(90deg); width:100%; padding:4px 0; } .g-step{ width:100%; } }
</style>
@stop

@section('content')
@include('school.fees.partials.header', ['activeTab' => 'guide'])

<div class="pt-2 pb-4">
    <div class="g-card">
        <div class="g-body">
            <h4 style="font-weight:800; color:#0f172a;">How the Finance & Fees module works</h4>
            <p class="mb-0 text-muted">This module manages the <strong>entire fee lifecycle</strong> at your school — from defining fee types and groups, through assigning fees to students, collecting payments, generating challans and due slips, to tracking transactions and carrying forward balances. It follows <strong>four stages</strong>. Every payment is recorded with a receipt number and deposited into a tracked bank account.</p>
        </div>
    </div>

    {{-- The big picture --}}
    <div class="g-card">
        <div class="g-head"><i class="fas fa-project-diagram mr-2 text-teal"></i> The big picture</div>
        <div class="g-body">
            <div class="g-flow">
                <div class="g-step"><div class="ic g-bg-teal"><i class="fas fa-cogs"></i></div><div class="t">Setup</div><div class="d">Fee types, groups, bank accounts</div></div>
                <div class="g-arrow"><i class="fas fa-arrow-right"></i></div>
                <div class="g-step"><div class="ic g-bg-sky"><i class="fas fa-user-tag"></i></div><div class="t">Assign &amp; Demand</div><div class="d">Assign fees, challans, due slips</div></div>
                <div class="g-arrow"><i class="fas fa-arrow-right"></i></div>
                <div class="g-step"><div class="ic g-bg-emerald"><i class="fas fa-hand-holding-usd"></i></div><div class="t">Collect</div><div class="d">Payments, online, rapid mode</div></div>
                <div class="g-arrow"><i class="fas fa-arrow-right"></i></div>
                <div class="g-step"><div class="ic g-bg-indigo"><i class="fas fa-chart-bar"></i></div><div class="t">Track &amp; Report</div><div class="d">Transactions, receipts, carry forward</div></div>
            </div>
        </div>
    </div>

    {{-- Stage 1 --}}
    <div class="g-card">
        <div class="g-head"><span class="num">1</span> Fee Setup</div>
        <div class="g-body">
            <p>Define the building blocks of your fee structure. Fee Types are individual charges (Tuition, Transport, etc.), Fee Groups bundle types together for assignment, and Bank Accounts track where collections are deposited.</p>
            <div class="g-flow mb-3">
                <div class="g-step"><div class="ic g-bg-teal"><i class="fas fa-tags"></i></div><div class="t">Fee Types</div><div class="d">individual charge items</div></div>
                <div class="g-arrow"><i class="fas fa-arrow-right"></i></div>
                <div class="g-step"><div class="ic g-bg-sky"><i class="fas fa-layer-group"></i></div><div class="t">Fee Groups</div><div class="d">bundle types with amounts</div></div>
                <div class="g-arrow"><i class="fas fa-arrow-right"></i></div>
                <div class="g-step"><div class="ic g-bg-amber"><i class="fas fa-percent"></i></div><div class="t">Discounts</div><div class="d">define discount rules</div></div>
                <div class="g-arrow"><i class="fas fa-arrow-right"></i></div>
                <div class="g-step"><div class="ic g-bg-indigo"><i class="fas fa-university"></i></div><div class="t">Bank Accounts</div><div class="d">track deposits</div></div>
            </div>
            <ul class="mb-0">
                <li><strong>Fee Types</strong> are reusable across multiple Fee Groups (e.g., "Tuition" can appear in both "Monthly Fee" and "Annual Fee" groups).</li>
                <li><strong>Fee Groups</strong> define the actual amounts, due dates, and fine rules per fee type. You can clone a group to quickly create similar structures.</li>
                <li><strong>Discounts</strong> can be percentage-based or fixed amount, and applied during collection or in advance via "Apply Discount".</li>
            </ul>
        </div>
    </div>

    {{-- Stage 2 --}}
    <div class="g-card">
        <div class="g-head"><span class="num">2</span> Assign &amp; Demand</div>
        <div class="g-body">
            <p>Assign fee groups to students by class/section, individually, or in bulk. Generate challans and due slips to notify parents of upcoming payments.</p>
            <div class="g-flow mb-3">
                <div class="g-step"><div class="ic g-bg-sky"><i class="fas fa-user-tag"></i></div><div class="t">Assign Fees</div><div class="d">by class, section, or student</div></div>
                <div class="g-arrow"><i class="fas fa-arrow-right"></i></div>
                <div class="g-step"><div class="ic g-bg-emerald"><i class="fas fa-file-alt"></i></div><div class="t">Fee Challans</div><div class="d">generate payment demands</div></div>
                <div class="g-arrow"><i class="fas fa-arrow-right"></i></div>
                <div class="g-step"><div class="ic g-bg-amber"><i class="fas fa-file-invoice"></i></div><div class="t">Due Slips</div><div class="d">send reminders</div></div>
                <div class="g-arrow"><i class="fas fa-arrow-right"></i></div>
                <div class="g-step"><div class="ic g-bg-rose"><i class="fas fa-search-dollar"></i></div><div class="t">Search Due Fees</div><div class="d">find defaulters</div></div>
            </div>
            <ul class="mb-0">
                <li><strong>Assign Fees</strong> creates individual fee items for each student. You can assign to an entire class/section or select specific students.</li>
                <li><strong>Fee Challans</strong> are formal payment demands that can be printed or sent to parents via SMS/WhatsApp.</li>
                <li><strong>Due Slips</strong> can be generated in bulk and sent to remind parents of outstanding fees.</li>
            </ul>
        </div>
    </div>

    {{-- Stage 3 --}}
    <div class="g-card">
        <div class="g-head"><span class="num">3</span> Fee Collection</div>
        <div class="g-body">
            <p>Collect fees via multiple modes — Cash, Card/POS, Cheque, Bank Transfer, QR/UPI, or Online Payments. Each payment generates a unique receipt.</p>
            <div class="g-flow mb-3">
                <div class="g-step"><div class="ic g-bg-emerald"><i class="fas fa-hand-holding-usd"></i></div><div class="t">Collect Fees</div><div class="d">standard ledger mode</div></div>
                <div class="g-arrow"><i class="fas fa-arrow-right"></i></div>
                <div class="g-step"><div class="ic g-bg-sky"><i class="fas fa-bolt"></i></div><div class="t">Rapid Mode</div><div class="d">tally-style quick entry</div></div>
                <div class="g-arrow"><i class="fas fa-arrow-right"></i></div>
                <div class="g-step"><div class="ic g-bg-indigo"><i class="fas fa-globe"></i></div><div class="t">Online Payments</div><div class="d">approve parent payments</div></div>
                <div class="g-arrow"><i class="fas fa-arrow-right"></i></div>
                <div class="g-step"><div class="ic g-bg-teal"><i class="fas fa-receipt"></i></div><div class="t">Receipts</div><div class="d">auto-generated</div></div>
            </div>
            <ul class="mb-0">
                <li><strong>Ledger Mode:</strong> select a student, see their complete fee history, check off items to pay, and record the payment with fine/discount adjustments.</li>
                <li><strong>Rapid Mode:</strong> designed for peak collection days — search by name/admission no, collect instantly without navigating away.</li>
                <li><strong>Online Payments:</strong> parents pay via the mobile app; accountants approve or reject pending payments from the dashboard.</li>
                <li>Every payment is tied to a <strong>Bank Account</strong> for complete financial tracking.</li>
            </ul>
        </div>
    </div>

    {{-- Stage 4 --}}
    <div class="g-card">
        <div class="g-head"><span class="num">4</span> Tracking &amp; Carry Forward</div>
        <div class="g-body">
            <p>Monitor all financial transactions, generate reports, and carry forward unpaid balances to the next academic session.</p>
            <div class="g-flow">
                <div class="g-step"><div class="ic g-bg-indigo"><i class="fas fa-exchange-alt"></i></div><div class="t">All Transactions</div><div class="d">complete audit trail</div></div>
                <div class="g-arrow"><i class="fas fa-arrow-right"></i></div>
                <div class="g-step"><div class="ic g-bg-sky"><i class="fas fa-university"></i></div><div class="t">Bank Ledger</div><div class="d">account-wise tracking</div></div>
                <div class="g-arrow"><i class="fas fa-arrow-right"></i></div>
                <div class="g-step"><div class="ic g-bg-amber"><i class="fas fa-forward"></i></div><div class="t">Carry Forward</div><div class="d">move dues to new session</div></div>
                <div class="g-arrow"><i class="fas fa-arrow-right"></i></div>
                <div class="g-step"><div class="ic g-bg-rose"><i class="fas fa-undo"></i></div><div class="t">Revert Payments</div><div class="d">correct mistakes</div></div>
            </div>
            <div class="g-note mt-3">
                <strong><i class="fas fa-info-circle mr-1"></i> Tip:</strong>
                Fees Carry Forward transfers unpaid balances to a new fee group in the next academic session. The original records are preserved for audit purposes. Reverted payments restore the student's due amount and remove the deposit record.
            </div>
        </div>
    </div>

    {{-- Tab reference + permissions --}}
    <div class="row">
        <div class="col-lg-7">
            <div class="g-card">
                <div class="g-head"><i class="fas fa-compass mr-2 text-teal"></i> Tabs at a glance</div>
                <table class="g-table">
                    <thead><tr><th>Tab</th><th>What you do there</th></tr></thead>
                    <tbody>
                        <tr><td><strong>Dashboard</strong></td><td>Total assigned/collected/due, collection trends, charts, operations summary.</td></tr>
                        <tr><td><strong>Collect Fees</strong></td><td>Select a student, view their fee ledger, collect payments with fine/discount.</td></tr>
                        <tr><td><strong>Search Due Fees</strong></td><td>Find students with outstanding dues by class/section.</td></tr>
                        <tr><td><strong>All Transactions</strong></td><td>Complete list of all fee deposits with filters.</td></tr>
                        <tr><td><strong>Online Transactions</strong></td><td>Approve/reject payments made by parents via the app.</td></tr>
                        <tr><td><strong>Fee Challans</strong></td><td>Create and manage formal payment demand notices.</td></tr>
                        <tr><td><strong>Assign Fees</strong></td><td>Assign fee groups to classes, sections, or individual students.</td></tr>
                        <tr><td><strong>Fees Carry Forward</strong></td><td>Move unpaid balances from one session to another.</td></tr>
                        <tr><td><strong>Fee Groups</strong></td><td>Create bundles of fee types with amounts and due dates.</td></tr>
                        <tr><td><strong>Fees Discount</strong></td><td>Define discount rules (percentage or fixed).</td></tr>
                        <tr><td><strong>Fee Types</strong></td><td>Manage individual charge items (Tuition, Transport, etc.).</td></tr>
                        <tr><td><strong>Generate Due Slip</strong></td><td>Create and send due slip reminders to parents.</td></tr>
                        <tr><td><strong>Due Slip History</strong></td><td>View previously generated and sent due slips.</td></tr>
                    </tbody>
                </table>
            </div>
        </div>
        <div class="col-lg-5">
            <div class="g-card">
                <div class="g-head"><i class="fas fa-user-shield mr-2 text-teal"></i> Permissions</div>
                <table class="g-table">
                    <thead><tr><th>Permission</th><th>Grants</th></tr></thead>
                    <tbody>
                        <tr><td>fees.dashboard.view</td><td>Dashboard &amp; guide</td></tr>
                        <tr><td>fees.collection.manage</td><td>Collect fees, transactions, challans, due slips, online payments, carry forward</td></tr>
                        <tr><td>fees.setup.manage</td><td>Fee types, groups, discounts, bank accounts</td></tr>
                        <tr><td>fees.assign.manage</td><td>Assign fees to students</td></tr>
                        <tr><td>fees.due.view</td><td>Search due fees</td></tr>
                    </tbody>
                </table>
                <div class="g-body" style="padding-top:0;">
                    <p class="text-muted mb-0" style="font-size:0.82rem;">Assign these per role under <strong>Settings → Roles &amp; Permissions</strong>.</p>
                </div>
            </div>
        </div>
    </div>
</div>
@stop
