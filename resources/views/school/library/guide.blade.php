@extends('adminlte::page')

@section('title', 'Library — Module Guide')

@section('content_header')@stop

@section('css')
<style>
    .g-card { font-family:'Inter',sans-serif; background:#fff; border:1px solid var(--tpl-border); border-radius:12px; box-shadow:0 2px 5px rgba(0,0,0,0.04); margin-bottom:22px; }
    .g-head { padding:16px 20px; border-bottom:1px solid #e2e8f0; font-weight:700; color:var(--tpl-text); font-size:1.05rem; }
    .g-head .num { display:inline-flex; width:26px; height:26px; border-radius:50%; background:var(--tpl-primary); color:#fff; align-items:center; justify-content:center; font-size:0.8rem; margin-right:8px; }
    .g-body { padding:20px; color:#334155; font-size:0.92rem; }
    .g-flow { display:flex; flex-wrap:wrap; align-items:stretch; gap:0; }
    .g-step { flex:1; min-width:130px; background:#fff; border:1px solid #e2e8f0; border-radius:10px; padding:14px; text-align:center; }
    .g-step .ic { width:42px; height:42px; border-radius:9px; margin:0 auto 8px; display:flex; align-items:center; justify-content:center; font-size:1.1rem; }
    .g-step .t { font-weight:700; color:var(--tpl-text); font-size:0.85rem; }
    .g-step .d { font-size:0.74rem; color:#64748b; margin-top:3px; }
    .g-arrow { display:flex; align-items:center; color:#cbd5e1; font-size:1.2rem; padding:0 6px; }
    .g-bg-sky{background:#e0f2fe;color:#0284c7;} .g-bg-amber{background:#fef3c7;color:#d97706;}
    .g-bg-emerald{background:#d1fae5;color:#059669;} .g-bg-indigo{background:var(--tpl-primary-soft);color:var(--tpl-primary);}
    .g-bg-rose{background:#ffe4e6;color:#e11d48;} .g-bg-slate{background:#f1f5f9;color:#64748b;}
    .text-indigo{color:var(--tpl-primary);}
    .g-table { width:100%; font-size:0.88rem; }
    .g-table th { background:var(--tpl-primary); color:#fff; font-size:0.72rem; text-transform:uppercase; padding:9px 14px; letter-spacing:0.5px; }
    .g-table td { padding:9px 14px; border-bottom:1px solid #f1f5f9; vertical-align:top; }
    .g-pill { display:inline-block; padding:2px 9px; border-radius:20px; font-size:0.72rem; font-weight:600; background:var(--tpl-primary-soft); color:var(--tpl-primary); }
    .g-note { background:#fffbeb; border:1px solid #fde68a; color:#92400e; border-radius:8px; padding:10px 14px; font-size:0.85rem; }
    @media (max-width: 768px){ .g-arrow{ transform:rotate(90deg); width:100%; padding:4px 0; } .g-step{ width:100%; } }
</style>
@stop

@section('content')
@include('school.library.partials.header', ['activeTab' => 'guide'])

<div class="pt-2 pb-4">
    <div class="g-card">
        <div class="g-body">
            <h4 style="font-weight:800; color:var(--tpl-text);">How the Library module works</h4>
            <p class="mb-0 text-muted">This module runs your library as a <strong>catalogue plus a circulation desk</strong>. You build the catalogue once (categories, then books), then issue and return copies to members — <strong>both students and staff</strong> — with automatic availability tracking and overdue fines. Parents and students can also request books from their app, which lands in your Book Requests queue.</p>
        </div>
    </div>

    {{-- The big picture --}}
    <div class="g-card">
        <div class="g-head"><i class="fas fa-project-diagram mr-2 text-indigo"></i> The big picture</div>
        <div class="g-body">
            <div class="g-flow">
                <div class="g-step"><div class="ic g-bg-slate"><i class="fas fa-tags"></i></div><div class="t">Categories</div><div class="d">shelf structure</div></div>
                <div class="g-arrow"><i class="fas fa-arrow-right"></i></div>
                <div class="g-step"><div class="ic g-bg-indigo"><i class="fas fa-book"></i></div><div class="t">Catalogue</div><div class="d">books &amp; copies</div></div>
                <div class="g-arrow"><i class="fas fa-arrow-right"></i></div>
                <div class="g-step"><div class="ic g-bg-sky"><i class="fas fa-exchange-alt"></i></div><div class="t">Circulate</div><div class="d">issue &amp; return</div></div>
                <div class="g-arrow"><i class="fas fa-arrow-right"></i></div>
                <div class="g-step"><div class="ic g-bg-rose"><i class="fas fa-clock"></i></div><div class="t">Overdue &amp; Fines</div><div class="d">chase late returns</div></div>
            </div>
        </div>
    </div>

    {{-- Stage 1 --}}
    <div class="g-card">
        <div class="g-head"><span class="num">1</span> Build the catalogue</div>
        <div class="g-body">
            <p>Create <strong>categories</strong> first (Fiction, Reference, Science…), because every book belongs to one. Then add books — one at a time, in bulk, or by pulling details automatically from an ISBN.</p>
            <div class="g-flow mb-3">
                <div class="g-step"><div class="ic g-bg-slate"><i class="fas fa-tags"></i></div><div class="t">Categories</div><div class="d">define once</div></div>
                <div class="g-arrow"><i class="fas fa-arrow-right"></i></div>
                <div class="g-step"><div class="ic g-bg-sky"><i class="fas fa-barcode"></i></div><div class="t">Fetch by ISBN</div><div class="d">auto-fill details</div></div>
                <div class="g-arrow"><i class="fas fa-arrow-right"></i></div>
                <div class="g-step"><div class="ic g-bg-indigo"><i class="fas fa-plus"></i></div><div class="t">Add / Bulk Upload</div><div class="d">single or spreadsheet</div></div>
                <div class="g-arrow"><i class="fas fa-arrow-right"></i></div>
                <div class="g-step"><div class="ic g-bg-emerald"><i class="fas fa-print"></i></div><div class="t">Print Barcodes</div><div class="d">stick on spines</div></div>
            </div>

            <p class="mb-1" style="font-weight:600; color:var(--tpl-text);">What a book record holds</p>
            <ul>
                <li><strong>Bibliographic:</strong> title, author, publisher, ISBN, edition, language, publication year, page count, cover image.</li>
                <li><strong>Physical:</strong> <span class="g-pill">quantity</span> total copies you own and <span class="g-pill">available</span> copies on the shelf right now — the available figure moves by itself as you issue and return.</li>
                <li><strong>Findability:</strong> rack number, category, {{ term('class', lower: true) }} and {{ term('subject', lower: true) }} tagging, and a barcode.</li>
                <li><strong>Book type:</strong> physical, e-book, or both. E-books carry a link instead of copies, and are excluded from barcode printing.</li>
            </ul>

            <ul class="mb-0">
                <li><strong>Fetch by ISBN</strong> pulls title, author, cover and more from Google Books so you're not typing a catalogue by hand.</li>
                <li><strong>Bulk upload</strong> has a downloadable template — the fastest way to load an existing collection. <strong>Export Inventory</strong> gives you the whole catalogue back out.</li>
                <li><strong>Print Barcodes</strong> generates labels for physical titles, which is what makes the rapid scan desk work.</li>
            </ul>
        </div>
    </div>

    {{-- Stage 2 --}}
    <div class="g-card">
        <div class="g-head"><span class="num">2</span> Circulation — issue &amp; return</div>
        <div class="g-body">
            <p>The <strong>Issue/Return</strong> screen is your desk. Pick a member, pick a book, set a due date. Members can be <strong>students or staff</strong> — search finds both.</p>
            <div class="g-flow mb-3">
                <div class="g-step"><div class="ic g-bg-sky"><i class="fas fa-user"></i></div><div class="t">Find member</div><div class="d">student or staff</div></div>
                <div class="g-arrow"><i class="fas fa-arrow-right"></i></div>
                <div class="g-step"><div class="ic g-bg-indigo"><i class="fas fa-book-open"></i></div><div class="t">Find book</div><div class="d">must have a free copy</div></div>
                <div class="g-arrow"><i class="fas fa-arrow-right"></i></div>
                <div class="g-step"><div class="ic g-bg-amber"><i class="fas fa-calendar-day"></i></div><div class="t">Set due date</div><div class="d">issue recorded</div></div>
                <div class="g-arrow"><i class="fas fa-arrow-right"></i></div>
                <div class="g-step"><div class="ic g-bg-emerald"><i class="fas fa-undo"></i></div><div class="t">Return</div><div class="d">copy back, fine if late</div></div>
            </div>
            <ul class="mb-0">
                <li>Issuing decrements <strong>available copies</strong>; returning puts one back. You can't issue a title with nothing left on the shelf.</li>
                <li>The same member can't hold two active issues of the same title at once.</li>
                <li>The student's family is <strong>notified when a book is issued</strong>, with the due date — fewer surprises, fewer overdues.</li>
                <li>Due date must be on or after the issue date.</li>
            </ul>
        </div>
    </div>

    {{-- Rapid scan --}}
    <div class="g-card">
        <div class="g-head"><i class="fas fa-bolt mr-2 text-indigo"></i> Rapid Scan — the fast desk mode</div>
        <div class="g-body">
            <p>For busy periods, <strong>Rapid Scan</strong> lets you work with a barcode scanner and no mouse. The order matters:</p>
            <div class="g-flow mb-3">
                <div class="g-step"><div class="ic g-bg-sky"><i class="fas fa-id-card"></i></div><div class="t">1. Scan member ID</div><div class="d">student or staff card</div></div>
                <div class="g-arrow"><i class="fas fa-arrow-right"></i></div>
                <div class="g-step"><div class="ic g-bg-indigo"><i class="fas fa-list"></i></div><div class="t">Their books load</div><div class="d">overdue ones flagged</div></div>
                <div class="g-arrow"><i class="fas fa-arrow-right"></i></div>
                <div class="g-step"><div class="ic g-bg-emerald"><i class="fas fa-barcode"></i></div><div class="t">2. Scan book</div><div class="d">issue or return</div></div>
            </div>
            <div class="g-note mb-0">
                <strong><i class="fas fa-info-circle mr-1"></i> Member first, always.</strong>
                Scanning a book before a member ID gets rejected with "please scan a member ID first" — the desk needs to know <em>who</em> before it can act on <em>what</em>. Keep printed barcodes on both ID cards and book spines for this to flow.
            </div>
        </div>
    </div>

    {{-- Overdue & fines --}}
    <div class="g-card">
        <div class="g-head"><span class="num">3</span> Overdue returns &amp; fines</div>
        <div class="g-body">
            <p>Anything past its due date is <strong>overdue</strong>. The dashboard's Overdue Alerts panel lists them worst-first with a <strong>Notify Student</strong> action, so chasing is a one-click job.</p>
            <ul class="mb-0">
                <li>The fine is calculated <strong>at the moment of return</strong>: days late × the school's fine-per-day rate, stored on the issue record.</li>
                <li>The return confirmation tells you the days late and the fine amount to collect.</li>
                <li>An issue that has already been returned can't be returned twice.</li>
            </ul>
            <div class="g-note mt-3 mb-0">
                <strong><i class="fas fa-exclamation-triangle mr-1"></i> Fine rate must be configured.</strong>
                The per-day rate lives in the school's library settings. If it hasn't been set, overdue returns are recorded correctly but the fine computes as <strong>zero</strong> — so set it before you rely on fines.
            </div>
        </div>
    </div>

    {{-- Book requests --}}
    <div class="g-card">
        <div class="g-head"><span class="num">4</span> Book Requests — reservations from the app</div>
        <div class="g-body">
            <p>Students and parents can request a book from the parent app. Requests queue up here for you to action.</p>
            <div class="g-flow mb-3">
                <div class="g-step"><div class="ic g-bg-amber"><i class="fas fa-hourglass-half"></i></div><div class="t">Pending</div><div class="d">waiting on you</div></div>
                <div class="g-arrow"><i class="fas fa-arrow-right"></i></div>
                <div class="g-step"><div class="ic g-bg-sky"><i class="fas fa-check"></i></div><div class="t">Approved</div><div class="d">go issue the book</div></div>
                <div class="g-arrow"><i class="fas fa-arrow-right"></i></div>
                <div class="g-step"><div class="ic g-bg-emerald"><i class="fas fa-book-reader"></i></div><div class="t">Fulfilled</div><div class="d">book handed over</div></div>
                <div class="g-arrow"><i class="fas fa-plus"></i></div>
                <div class="g-step"><div class="ic g-bg-rose"><i class="fas fa-times"></i></div><div class="t">Rejected</div><div class="d">not available</div></div>
            </div>
            <ul class="mb-0">
                <li>Filter the queue by status; the pills show how many sit in each state.</li>
                <li><strong>Approving</strong> a request takes you straight to Issue/Return with the member in hand — approval is a decision, the issue is still a separate physical hand-over.</li>
            </ul>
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
                        <tr><td><strong>Overview</strong></td><td>Total books, issued, overdue and new acquisitions, the searchable catalogue, and overdue alerts with Notify Student.</td></tr>
                        <tr><td><strong>Issue/Return Book</strong></td><td>The circulation desk — issue to a member, record returns, calculate fines. Includes Rapid Scan.</td></tr>
                        <tr><td><strong>Categories</strong></td><td>Create and manage the categories every book is filed under.</td></tr>
                        <tr><td><strong>Manage Books</strong></td><td>Add / edit / delete titles, ISBN fetch, bulk upload, export inventory, print barcodes.</td></tr>
                        <tr><td><strong>Book Requests</strong></td><td>Approve, reject or fulfil requests raised from the parent app.</td></tr>
                    </tbody>
                </table>
            </div>
        </div>
        <div class="col-lg-5">
            <div class="g-card">
                <div class="g-head"><i class="fas fa-user-shield mr-2 text-indigo"></i> Access &amp; related screens</div>
                <table class="g-table">
                    <thead><tr><th>Item</th><th>Notes</th></tr></thead>
                    <tbody>
                        <tr><td>library.manage</td><td>Single permission covering the whole module — catalogue, circulation and requests.</td></tr>
                        <tr><td>Library module</td><td>Must be enabled for your school; otherwise the menu is hidden entirely.</td></tr>
                        <tr><td>Book Issue Report</td><td>Under <strong>Reports</strong> — full circulation history with export.</td></tr>
                        <tr><td>Parent app</td><td>Families browse the catalogue, see borrowed books and due dates, and raise requests.</td></tr>
                    </tbody>
                </table>
                <div class="g-body" style="padding-top:0;">
                    <p class="text-muted mb-0" style="font-size:0.82rem;">Grant <strong>library.manage</strong> to your librarian under <strong>Settings → Roles &amp; Permissions</strong>. There is no separate read-only library role.</p>
                </div>
            </div>
        </div>
    </div>
</div>
@stop
