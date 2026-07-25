@extends('adminlte::page')

@section('title', 'Asset Management Guide')

@section('content_header')@stop

@push('css')
<style>
    .ag-step { display:flex; gap:14px; margin-bottom:22px; }
    .ag-num { flex:0 0 34px; height:34px; width:34px; border-radius:50%; background:var(--tpl-primary); color:#fff;
              display:flex; align-items:center; justify-content:center; font-weight:700; font-size:0.95rem; }
    .ag-step h5 { margin:4px 0 4px; font-weight:700; color:#0f172a; }
    .ag-step p { margin-bottom:6px; color:#475569; }
    .ag-step .ag-detail { font-size:0.9rem; }
    .ag-status-key { display:inline-block; padding:2px 8px; border-radius:10px; font-size:0.78rem; font-weight:600; margin:2px 4px 2px 0; }
    .ag-card-title i { width:22px; }
    .ag-mini { font-size:0.85rem; color:#64748b; }
    .ag-faq dt { font-weight:600; color:#0f172a; margin-top:10px; }
    .ag-faq dd { color:#475569; margin:2px 0 0; }
</style>
@endpush

@section('content')
@include('school.asset.partials.header', ['activeTab' => 'guide'])

<div class="row">
    <div class="col-lg-8">
        {{-- Workflow --}}
        <div class="card">
            <div class="card-header"><h3 class="card-title ag-card-title"><i class="fas fa-route"></i> The Asset Lifecycle — Step by Step</h3></div>
            <div class="card-body">
                <p class="text-muted">This module is the school's <strong>fixed asset register</strong> — every durable, capital item (furniture, IT equipment, lab apparatus, vehicles, AV gear, sports kit). It follows each asset from purchase, through daily use and upkeep, to retirement — keeping a complete, audited trail at every stage.</p>

                <div class="ag-step">
                    <div class="ag-num">1</div>
                    <div>
                        <h5>Categorise</h5>
                        <p class="ag-detail">Create <a href="{{ route('school.assets.categories.index') }}">categories</a> such as <em>IT Equipment</em>, <em>Furniture</em> or <em>Lab Apparatus</em>. Set the <strong>depreciation defaults</strong> (method, useful life, salvage %, rate) on a category once — every asset you add to it inherits those settings automatically, so you don't re-enter them per item.</p>
                    </div>
                </div>

                <div class="ag-step">
                    <div class="ag-num">2</div>
                    <div>
                        <h5>Register &amp; Tag</h5>
                        <p class="ag-detail"><a href="{{ route('school.assets.assets.create') }}">Register an asset</a> with its identity (name, brand, model, serial), purchase details (supplier, cost, invoice, funding source), warranty/insurance and depreciation settings. A unique <strong>asset tag</strong> is generated automatically (e.g. <code>AST-00001</code>) — leave the tag field blank to auto-generate, or type your own.</p>
                        <p class="ag-detail mb-0">From the register or an asset's page, open its <strong>QR + barcode label</strong> and print it (single label or a full A4 sheet). Stick it on the item so anyone can scan it for an instant lookup — and so it can be verified during an audit.</p>
                    </div>
                </div>

                <div class="ag-step">
                    <div class="ag-num">3</div>
                    <div>
                        <h5>Allocate &amp; Track Movement</h5>
                        <p class="ag-detail">Use <a href="{{ route('school.assets.assignments.index') }}">Allocations</a> to issue an in-store asset to a <strong>staff member, department or class/room</strong>. The asset becomes <span class="badge badge-primary">In Use</span>. Use <strong>Transfer</strong> to move it to a new holder in one step, and <strong>Return</strong> to bring it back to store (recording the condition on return).</p>
                        <p class="ag-detail mb-0">Every hand-over, return, transfer, repair and location change is written to the asset's <strong>lifecycle timeline</strong> — a permanent, append-only history visible on each asset's page.</p>
                    </div>
                </div>

                <div class="ag-step">
                    <div class="ag-num">4</div>
                    <div>
                        <h5>Depreciate</h5>
                        <p class="ag-detail">Open <a href="{{ route('school.assets.depreciation.index') }}">Depreciation</a> and click <strong>Preview</strong> to see exactly what will be posted, then <strong>Confirm</strong>. The engine supports <strong>Straight-Line</strong>, <strong>Declining-Balance</strong> and <strong>Written-Down-Value (WDV)</strong>, posts one entry per month, never drops below the salvage value, and pro-rates the first partial month. It runs <strong>automatically on the 1st of each month</strong> too, so book values stay current with no effort.</p>
                        <p class="ag-detail mb-0">Each asset has a <strong>depreciation schedule</strong> showing posted periods and the projected remaining schedule.</p>
                    </div>
                </div>

                <div class="ag-step">
                    <div class="ag-num">5</div>
                    <div>
                        <h5>Maintain &amp; Watch Warranties</h5>
                        <p class="ag-detail">Under <a href="{{ route('school.assets.maintenance.index') }}">Maintenance</a> you can set up <strong>preventive schedules</strong> (e.g. quarterly servicing) and log <strong>work orders</strong>. Sending an asset for repair marks it <span class="badge badge-warning">Under Maintenance</span> (it can't be allocated meanwhile); completing the work returns it to service and rolls the schedule forward to its next due date.</p>
                        <p class="ag-detail mb-0">The <strong>Dashboard</strong> surfaces what's <strong>due / overdue</strong> and which <strong>warranties expire soon</strong>, and a daily job keeps these reminders fresh.</p>
                    </div>
                </div>

                <div class="ag-step">
                    <div class="ag-num">6</div>
                    <div>
                        <h5>Dispose / Retire (with approval)</h5>
                        <p class="ag-detail">When an asset reaches end of life, raise a request in <a href="{{ route('school.assets.disposals.index') }}">Disposals</a> (sold, scrapped, donated, written-off, lost…). It stays <span class="badge badge-warning">Pending Approval</span> until an authorised approver signs off. On approval the system posts <strong>final depreciation</strong> up to the disposal date, records the <strong>book value and gain/loss</strong>, and locks the asset — it's never deleted, preserving the audit record.</p>
                    </div>
                </div>

                <div class="ag-step">
                    <div class="ag-num">7</div>
                    <div>
                        <h5>Audit (Physical Verification)</h5>
                        <p class="ag-detail">Run a stock-take from <a href="{{ route('school.assets.audits.index') }}">Audits</a>: choose a scope (all / a category / a location) and the system builds a checklist of every expected asset. <strong>Scan each QR tag</strong> to mark it present, or flag items as missing, misplaced or damaged. On <strong>Complete</strong>, findings are reconciled automatically — damaged items update their condition, and misplaced items have their location corrected (and logged).</p>
                    </div>
                </div>

                <div class="ag-step">
                    <div class="ag-num">8</div>
                    <div>
                        <h5>Report</h5>
                        <p class="ag-detail mb-0">The <a href="{{ route('school.assets.reports.index') }}">Reports</a> hub gives you the Asset Register, Depreciation Register, Custody/Allocation, Maintenance History, Warranty Expiry, Disposal Register and the full Movement Ledger — each viewable on screen and exportable to <strong>PDF</strong> or <strong>CSV (Excel)</strong>.</p>
                    </div>
                </div>
            </div>
        </div>

        {{-- Status reference --}}
        <div class="card">
            <div class="card-header"><h3 class="card-title ag-card-title"><i class="fas fa-traffic-light"></i> Asset Statuses</h3></div>
            <div class="card-body">
                <p class="ag-mini">An asset moves through these states automatically as you allocate, maintain and dispose of it:</p>
                <span class="ag-status-key badge-light">In Store</span> available, not allocated
                <span class="ag-status-key badge-primary">In Use</span> allocated to a holder
                <span class="ag-status-key badge-warning">Under Maintenance</span> out for repair/servicing
                <span class="ag-status-key badge-secondary">Retired</span> withdrawn from use
                <span class="ag-status-key badge-secondary">Disposed</span> sold/scrapped/etc. (locked)
                <span class="ag-status-key badge-danger">Lost</span> unaccounted for (locked)
                <p class="ag-mini mt-2 mb-0"><i class="fas fa-lock mr-1"></i> <strong>Locked</strong> assets (Disposed / Retired / Lost) are read-only and can't be allocated, maintained or deleted — they remain on record for the audit trail.</p>
            </div>
        </div>
    </div>

    {{-- Sidebar --}}
    <div class="col-lg-4">
        <div class="card card-outline card-info">
            <div class="card-header"><h3 class="card-title ag-card-title"><i class="fas fa-lightbulb"></i> Good to Know</h3></div>
            <div class="card-body">
                <ul class="pl-3 mb-0">
                    <li class="mb-2">Every change is <strong>audited</strong> — who changed what, and when.</li>
                    <li class="mb-2">Movement, depreciation and audit histories are <strong>append-only</strong> — they can't be silently edited.</li>
                    <li class="mb-2">Deleting an asset is a <strong>soft delete</strong> (recoverable); end-of-life is handled by <strong>disposal</strong>, never deletion.</li>
                    <li class="mb-2">Leave the asset tag blank to <strong>auto-generate</strong> one ({{ config('asset.tag_prefix') }}-00001).</li>
                    <li class="mb-2"><strong>Suppliers are shared</strong> with the Inventory module — no need to re-enter vendors.</li>
                    <li>Depreciation posts <strong>monthly</strong>; maintenance reminders refresh <strong>daily</strong>.</li>
                </ul>
            </div>
        </div>

        <div class="card card-outline card-secondary">
            <div class="card-header"><h3 class="card-title ag-card-title"><i class="fas fa-user-shield"></i> Who Can Do What</h3></div>
            <div class="card-body">
                <p class="ag-mini">Access is controlled per area. Typical roles:</p>
                <ul class="pl-3 mb-0 ag-mini">
                    <li class="mb-1"><strong>Manage assets</strong> — register, edit, tag, categorise.</li>
                    <li class="mb-1"><strong>Allocations</strong> — issue, return, transfer.</li>
                    <li class="mb-1"><strong>Maintenance</strong> — schedules &amp; work logs.</li>
                    <li class="mb-1"><strong>Depreciation</strong> — run/adjust (sensitive).</li>
                    <li class="mb-1"><strong>Disposal</strong> — request; a separate <strong>approve</strong> right finalises it (segregation of duties).</li>
                    <li class="mb-1"><strong>Audits</strong> — run physical verification.</li>
                    <li><strong>Reports</strong> — view &amp; export.</li>
                </ul>
            </div>
        </div>

        <div class="card card-outline card-indigo">
            <div class="card-header"><h3 class="card-title ag-card-title"><i class="fas fa-question-circle"></i> Quick FAQ</h3></div>
            <div class="card-body">
                <dl class="ag-faq mb-0">
                    <dt>Do I have to run depreciation manually?</dt>
                    <dd>No — it runs automatically each month. The manual run is there if you want to catch up or preview.</dd>
                    <dt>Can I dispose of an asset that's allocated?</dt>
                    <dd>Return it first. The system blocks disposing an asset that's still in someone's custody.</dd>
                    <dt>What if an asset has no depreciation?</dt>
                    <dd>Set its method to “No Depreciation”. It's still tracked, allocated and audited — just not depreciated.</dd>
                    <dt>How do audits find assets?</dt>
                    <dd>By scanning the printed QR tag, or by selecting the result manually on the checklist.</dd>
                </dl>
            </div>
        </div>
    </div>
</div>
@stop
