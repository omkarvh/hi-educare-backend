@extends('adminlte::page')

@section('title', 'Inventory — Module Guide')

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
    .g-bg-sky{background:#e0f2fe;color:#0284c7;} .g-bg-amber{background:#fef3c7;color:#d97706;}
    .g-bg-emerald{background:#d1fae5;color:#059669;} .g-bg-indigo{background:var(--tpl-primary-soft);color:var(--tpl-primary);}
    .g-bg-rose{background:#ffe4e6;color:#e11d48;} .g-bg-slate{background:#f1f5f9;color:#64748b;}
    .g-table { width:100%; font-size:0.88rem; }
    .g-table th { background:#0f172a; color:#fff; font-size:0.72rem; text-transform:uppercase; padding:9px 14px; letter-spacing:0.5px; }
    .g-table td { padding:9px 14px; border-bottom:1px solid #f1f5f9; vertical-align:top; }
    .g-pill { display:inline-block; padding:2px 9px; border-radius:20px; font-size:0.72rem; font-weight:600; background:var(--tpl-primary-soft); color:var(--tpl-primary); }
    .g-note { background:#fffbeb; border:1px solid #fde68a; color:#92400e; border-radius:8px; padding:10px 14px; font-size:0.85rem; }
    @media (max-width: 768px){ .g-arrow{ transform:rotate(90deg); width:100%; padding:4px 0; } .g-step{ width:100%; } }
</style>
@stop

@section('content')
@include('school.inventory.partials.header', ['activeTab' => 'guide'])

<div class="pt-2 pb-4">
    <div class="g-card">
        <div class="g-body">
            <h4 style="font-weight:800; color:#0f172a;">How the Inventory &amp; Stock module works</h4>
            <p class="mb-0 text-muted">This module covers the full lifecycle of physical goods in your school — from buying them, to storing and tracking them, to issuing or selling them. There are <strong>three core flows</strong>. Every record is private to your school.</p>
        </div>
    </div>

    {{-- The big picture --}}
    <div class="g-card">
        <div class="g-head"><i class="fas fa-project-diagram mr-2 text-indigo"></i> The big picture</div>
        <div class="g-body">
            <div class="g-flow">
                <div class="g-step"><div class="ic g-bg-indigo"><i class="fas fa-file-invoice"></i></div><div class="t">Procurement</div><div class="d">Order from suppliers &amp; receive goods</div></div>
                <div class="g-arrow"><i class="fas fa-arrow-right"></i></div>
                <div class="g-step"><div class="ic g-bg-sky"><i class="fas fa-boxes"></i></div><div class="t">Items &amp; Stock</div><div class="d">Catalogue, quantities, expiry, alerts</div></div>
                <div class="g-arrow"><i class="fas fa-arrow-right"></i></div>
                <div class="g-step"><div class="ic g-bg-amber"><i class="fas fa-share-square"></i></div><div class="t">Issue</div><div class="d">Give items to staff / students / depts</div></div>
                <div class="g-arrow"><i class="fas fa-arrow-right"></i></div>
                <div class="g-step"><div class="ic g-bg-emerald"><i class="fas fa-cash-register"></i></div><div class="t">Sell (POS)</div><div class="d">Sell uniforms, books, etc.</div></div>
            </div>
        </div>
    </div>

    {{-- Flow 1 --}}
    <div class="g-card">
        <div class="g-head"><span class="num">1</span> Items &amp; Stock control</div>
        <div class="g-body">
            <p>Start by creating <strong>Categories</strong> and <strong>Items</strong>. Each item tracks a unit (pcs, kg, box…), purchase &amp; selling price, a minimum-stock level, optional expiry date, barcode and photo.</p>
            <div class="g-flow mb-3">
                <div class="g-step"><div class="ic g-bg-slate"><i class="fas fa-tags"></i></div><div class="t">Add Category</div></div>
                <div class="g-arrow"><i class="fas fa-arrow-right"></i></div>
                <div class="g-step"><div class="ic g-bg-sky"><i class="fas fa-box"></i></div><div class="t">Add Item</div><div class="d">set min level &amp; expiry</div></div>
                <div class="g-arrow"><i class="fas fa-arrow-right"></i></div>
                <div class="g-step"><div class="ic g-bg-emerald"><i class="fas fa-plus-square"></i></div><div class="t">Add Stock</div><div class="d">stock-in from supplier</div></div>
                <div class="g-arrow"><i class="fas fa-arrow-right"></i></div>
                <div class="g-step"><div class="ic g-bg-amber"><i class="fas fa-sliders-h"></i></div><div class="t">Adjustments</div><div class="d">damage / loss / correction</div></div>
            </div>
            <ul class="mb-0">
                <li><strong>Low-stock alerts:</strong> when an item's quantity drops to or below its minimum level, it shows on the dashboard.</li>
                <li><strong>Expiry tracking:</strong> items expiring within {{ (int) config('inventory.expiry_window_days', 30) }} days (and already-expired ones) are flagged on the dashboard.</li>
                <li><strong>Adjustments</strong> are the audited way to correct stock for damage, expiry write-offs, loss, or opening balances — never edit the quantity by hand.</li>
            </ul>
        </div>
    </div>

    {{-- Flow 2 --}}
    <div class="g-card">
        <div class="g-head"><span class="num">2</span> Issue &amp; Return</div>
        <div class="g-body">
            <p>Issue consumables or assets to a <strong>staff member, a student, or a department</strong>. Issuing reduces stock; marking an item <em>returned</em> adds it back.</p>
            <div class="g-flow">
                <div class="g-step"><div class="ic g-bg-sky"><i class="fas fa-box"></i></div><div class="t">Pick item</div></div>
                <div class="g-arrow"><i class="fas fa-arrow-right"></i></div>
                <div class="g-step"><div class="ic g-bg-amber"><i class="fas fa-user"></i></div><div class="t">Choose recipient</div><div class="d">staff / student / dept</div></div>
                <div class="g-arrow"><i class="fas fa-arrow-right"></i></div>
                <div class="g-step"><div class="ic g-bg-rose"><i class="fas fa-share-square"></i></div><div class="t">Issue</div><div class="d">stock −</div></div>
                <div class="g-arrow"><i class="fas fa-arrow-right"></i></div>
                <div class="g-step"><div class="ic g-bg-emerald"><i class="fas fa-undo"></i></div><div class="t">Return</div><div class="d">stock +</div></div>
            </div>
        </div>
    </div>

    {{-- Flow 3 --}}
    <div class="g-card">
        <div class="g-head"><span class="num">3</span> Point of Sale (selling goods)</div>
        <div class="g-body">
            <p>Sell saleable items (uniforms, books, merchandise). Search or scan items into a cart, set per-line discount and tax ({{ auth()->user()->school->inventory_tax_name ?? 'GST' }}%), pick the buyer and payment mode, and generate an invoice. Selling reduces stock.</p>
            <div class="g-flow mb-3">
                <div class="g-step"><div class="ic g-bg-sky"><i class="fas fa-search"></i></div><div class="t">Search / scan</div><div class="d">build the cart</div></div>
                <div class="g-arrow"><i class="fas fa-arrow-right"></i></div>
                <div class="g-step"><div class="ic g-bg-indigo"><i class="fas fa-user-tag"></i></div><div class="t">Buyer &amp; billing</div><div class="d">student/staff/walk-in</div></div>
                <div class="g-arrow"><i class="fas fa-arrow-right"></i></div>
                <div class="g-step"><div class="ic g-bg-emerald"><i class="fas fa-receipt"></i></div><div class="t">Invoice</div><div class="d">stock − , print</div></div>
            </div>
            <div class="g-note">
                <strong><i class="fas fa-handshake mr-1"></i> Vendor-on-behalf billing (CBSE):</strong>
                Choose billing mode <span class="g-pill">On behalf of Vendor</span> to print the invoice under the <strong>vendor's</strong> name &amp; {{ auth()->user()->school->inventory_tax_id_name ?? 'GSTIN' }} — the school collects on their behalf. The <strong>Vendor Collections</strong> tab totals what's owed to each vendor.
            </div>
        </div>
    </div>

    {{-- Flow 4 --}}
    <div class="g-card">
        <div class="g-head"><span class="num">4</span> Procurement (Purchase Orders)</div>
        <div class="g-body">
            <p>Formally order stock from suppliers. A PO must be <strong>approved</strong> before goods can be received. Receiving (a GRN) increases stock and refreshes the item's purchase cost. Payments to the supplier are tracked against the PO.</p>
            <div class="g-flow">
                <div class="g-step"><div class="ic g-bg-slate"><i class="fas fa-file-alt"></i></div><div class="t">Draft PO</div><div class="d">lines + {{ auth()->user()->school->inventory_tax_name ?? 'GST' }}</div></div>
                <div class="g-arrow"><i class="fas fa-arrow-right"></i></div>
                <div class="g-step"><div class="ic g-bg-amber"><i class="fas fa-check"></i></div><div class="t">Approve</div><div class="d">needs approver</div></div>
                <div class="g-arrow"><i class="fas fa-arrow-right"></i></div>
                <div class="g-step"><div class="ic g-bg-emerald"><i class="fas fa-dolly"></i></div><div class="t">Receive (GRN)</div><div class="d">stock + , cost ↑</div></div>
                <div class="g-arrow"><i class="fas fa-arrow-right"></i></div>
                <div class="g-step"><div class="ic g-bg-indigo"><i class="fas fa-money-check-alt"></i></div><div class="t">Pay supplier</div><div class="d">track balance</div></div>
            </div>
            <p class="mt-3 mb-0 text-muted" style="font-size:0.85rem;">PO status moves automatically: <span class="g-pill">draft</span> → <span class="g-pill">sent</span> → <span class="g-pill">partially&nbsp;received</span> → <span class="g-pill">received</span> as goods arrive.</p>
        </div>
    </div>

    {{-- Tab reference + permissions --}}
    <div class="row">
        <div class="col-lg-7">
            <div class="g-card">
                <div class="g-head"><i class="fas fa-compass mr-2 text-indigo"></i> Tabs at a glance</div>
                <table class="g-table">
                    <thead><tr><th>Tab</th><th>What you do there</th></tr></thead>
                    <tbody>
                        <tr><td><strong>Dashboard</strong></td><td>Stats, alerts, recent activity, operations summary.</td></tr>
                        <tr><td><strong>Items / Categories</strong></td><td>Maintain the catalogue, prices, min-levels, expiry, images.</td></tr>
                        <tr><td><strong>Add Stock</strong></td><td>Record stock received from a supplier (stock-in log).</td></tr>
                        <tr><td><strong>Adjustments</strong></td><td>Audited stock corrections (damage, loss, expiry, opening balance).</td></tr>
                        <tr><td><strong>Issue / Return</strong></td><td>Give items to staff/students/departments and take them back.</td></tr>
                        <tr><td><strong>Point of Sale / Sales</strong></td><td>Sell items, view sales history, print invoices, refund.</td></tr>
                        <tr><td><strong>Vendor Collections</strong></td><td>Amounts collected on behalf of each vendor.</td></tr>
                        <tr><td><strong>Purchase Orders / Goods Receipts</strong></td><td>Order from suppliers, approve, receive goods.</td></tr>
                        <tr><td><strong>Supplier Payments</strong></td><td>Record payments and track PO balances.</td></tr>
                        <tr><td><strong>Suppliers</strong></td><td>Vendor directory with {{ auth()->user()->school->inventory_tax_id_name ?? 'GSTIN' }}/PAN and contact details.</td></tr>
                    </tbody>
                </table>
            </div>
        </div>
        <div class="col-lg-5">
            <div class="g-card">
                <div class="g-head"><i class="fas fa-user-shield mr-2 text-indigo"></i> Permissions</div>
                <table class="g-table">
                    <thead><tr><th>Permission</th><th>Grants</th></tr></thead>
                    <tbody>
                        <tr><td>inventory.dashboard.view</td><td>Dashboard &amp; guide</td></tr>
                        <tr><td>inventory.items.manage</td><td>Items &amp; categories</td></tr>
                        <tr><td>inventory.stock.manage</td><td>Add stock &amp; adjustments</td></tr>
                        <tr><td>inventory.issues.manage</td><td>Issue / return</td></tr>
                        <tr><td>inventory.sales.manage</td><td>POS, sales, vendor collections</td></tr>
                        <tr><td>inventory.suppliers.manage</td><td>Suppliers</td></tr>
                        <tr><td>inventory.purchase.manage</td><td>POs, receipts, payments</td></tr>
                        <tr><td>inventory.purchase.approve</td><td>Approve purchase orders</td></tr>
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
