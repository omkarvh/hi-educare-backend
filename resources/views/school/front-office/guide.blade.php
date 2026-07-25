@extends('adminlte::page')

@section('title', 'Front Office — Module Guide')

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
@include('school.front-office.partials.header', ['activeTab' => 'guide'])

<div class="pt-2 pb-4">
    <div class="g-card">
        <div class="g-body">
            <h4 style="font-weight:800; color:var(--tpl-text);">How the Front Office module works</h4>
            <p class="mb-0 text-muted">This module is your <strong>reception desk, digitised</strong>. It covers four independent registers — <strong>admission enquiries</strong>, the <strong>visitor book</strong>, <strong>complaints</strong> and <strong>postal records</strong>. Enquiries are the one with a real lifecycle (from first contact to admitted or lost); the other three are day-to-day logs that give you a searchable, auditable history instead of a paper register.</p>
        </div>
    </div>

    {{-- The big picture --}}
    <div class="g-card">
        <div class="g-head"><i class="fas fa-project-diagram mr-2 text-indigo"></i> The big picture</div>
        <div class="g-body">
            <div class="g-flow">
                <div class="g-step"><div class="ic g-bg-indigo"><i class="fas fa-user-tie"></i></div><div class="t">Admission Enquiries</div><div class="d">leads &amp; follow-ups</div></div>
                <div class="g-arrow"><i class="fas fa-plus"></i></div>
                <div class="g-step"><div class="ic g-bg-sky"><i class="fas fa-book"></i></div><div class="t">Visitor Book</div><div class="d">who came in today</div></div>
                <div class="g-arrow"><i class="fas fa-plus"></i></div>
                <div class="g-step"><div class="ic g-bg-rose"><i class="fas fa-exclamation-circle"></i></div><div class="t">Complaints</div><div class="d">raise &amp; resolve</div></div>
                <div class="g-arrow"><i class="fas fa-plus"></i></div>
                <div class="g-step"><div class="ic g-bg-amber"><i class="fas fa-mail-bulk"></i></div><div class="t">Postal Records</div><div class="d">dispatch &amp; receive</div></div>
            </div>
            <p class="mb-0 mt-3 text-muted" style="font-size:0.85rem;">Each register has its own permission, so you can give the receptionist the visitor book without exposing admission leads.</p>
        </div>
    </div>

    {{-- Stage 1 --}}
    <div class="g-card">
        <div class="g-head"><span class="num">1</span> Admission Enquiries — the lead pipeline</div>
        <div class="g-body">
            <p>An enquiry is a prospective family. It arrives either from your reception desk or from the <strong>online admission form</strong> on your school website, and then moves through follow-ups until it is <strong>Admitted</strong> or <strong>Lost</strong>.</p>
            <div class="g-flow mb-3">
                <div class="g-step"><div class="ic g-bg-sky"><i class="fas fa-inbox"></i></div><div class="t">Enquiry arrives</div><div class="d">walk-in or online</div></div>
                <div class="g-arrow"><i class="fas fa-arrow-right"></i></div>
                <div class="g-step"><div class="ic g-bg-slate"><i class="fas fa-user-check"></i></div><div class="t">Assign staff</div><div class="d">who owns the lead</div></div>
                <div class="g-arrow"><i class="fas fa-arrow-right"></i></div>
                <div class="g-step"><div class="ic g-bg-amber"><i class="fas fa-phone"></i></div><div class="t">Follow up</div><div class="d">log each call</div></div>
                <div class="g-arrow"><i class="fas fa-arrow-right"></i></div>
                <div class="g-step"><div class="ic g-bg-emerald"><i class="fas fa-graduation-cap"></i></div><div class="t">Admitted</div><div class="d">or marked Lost</div></div>
            </div>

            <p class="mb-1" style="font-weight:600; color:var(--tpl-text);">Statuses</p>
            <ul>
                <li><span class="g-pill">Pending</span> new, nobody has spoken to them yet.</li>
                <li><span class="g-pill">Followed-up</span> set automatically the moment you log a follow-up.</li>
                <li><span class="g-pill">Admitted</span> the student joined — close the loop by admitting them under Student Information.</li>
                <li><span class="g-pill">Lost</span> the family went elsewhere. Keep it rather than deleting, so your source stats stay honest.</li>
            </ul>

            <p class="mb-1" style="font-weight:600; color:var(--tpl-text);">Follow-ups</p>
            <ul>
                <li>Open an enquiry and log a follow-up with a response — <strong>Interested, Undecided, Call Back, No Response</strong> or <strong>Not Interested</strong> — plus the next follow-up date.</li>
                <li>Follow-ups are append-only, so the full conversation history stays on the enquiry.</li>
                <li>The dashboard's <strong>Follow-ups Pending</strong> card counts enquiries whose next follow-up date has arrived or passed and which aren't yet Admitted, Lost or Closed. That card is your daily call list.</li>
            </ul>

            <div class="g-note mb-0">
                <strong><i class="fas fa-globe mr-1"></i> Online enquiries &amp; admission fee.</strong>
                Submissions from the public admission form land here with source <strong>Online</strong>. If you've enabled an admission fee, the family enters a transaction ID and uploads proof — the enquiry then carries a payment status you move from <strong>Pending</strong> to <strong>Verified</strong> (or <strong>Rejected</strong>) once you've checked the payment. Verification is manual and deliberate; nothing auto-approves.
            </div>
        </div>
    </div>

    {{-- Stage 2 --}}
    <div class="g-card">
        <div class="g-head"><span class="num">2</span> Visitor Book — who is in the building</div>
        <div class="g-body">
            <p>Record every visitor at check-in and check them out when they leave. This is a safeguarding record as much as an admin one: at any moment it answers "who is on campus right now?"</p>
            <div class="g-flow mb-3">
                <div class="g-step"><div class="ic g-bg-sky"><i class="fas fa-user-plus"></i></div><div class="t">New Visitor</div><div class="d">name, phone, purpose</div></div>
                <div class="g-arrow"><i class="fas fa-arrow-right"></i></div>
                <div class="g-step"><div class="ic g-bg-indigo"><i class="fas fa-sign-in-alt"></i></div><div class="t">Check in</div><div class="d">in-time stamped</div></div>
                <div class="g-arrow"><i class="fas fa-arrow-right"></i></div>
                <div class="g-step"><div class="ic g-bg-amber"><i class="fas fa-id-badge"></i></div><div class="t">Visitor Card</div><div class="d">print a pass</div></div>
                <div class="g-arrow"><i class="fas fa-arrow-right"></i></div>
                <div class="g-step"><div class="ic g-bg-emerald"><i class="fas fa-sign-out-alt"></i></div><div class="t">Check out</div><div class="d">out-time stamped</div></div>
            </div>
            <ul class="mb-0">
                <li>Link the visit to a <strong>student</strong> or a <strong>staff member being met</strong> so the visit is traceable from either side.</li>
                <li>Record the <strong>person to meet</strong> and an optional appointment time for expected visitors.</li>
                <li>An entry with no out-time is still on campus — check them out at the gate rather than editing the record later.</li>
            </ul>
        </div>
    </div>

    {{-- Stage 3 --}}
    <div class="g-card">
        <div class="g-head"><span class="num">3</span> Complaints — raise, assign, resolve</div>
        <div class="g-body">
            <p>Log any complaint from a parent, student or visitor, hand it to a staff member, and track it to closure with a written record of what was done.</p>
            <div class="g-flow mb-3">
                <div class="g-step"><div class="ic g-bg-rose"><i class="fas fa-exclamation-circle"></i></div><div class="t">Open</div><div class="d">logged, unassigned work</div></div>
                <div class="g-arrow"><i class="fas fa-arrow-right"></i></div>
                <div class="g-step"><div class="ic g-bg-amber"><i class="fas fa-spinner"></i></div><div class="t">In Progress</div><div class="d">someone is on it</div></div>
                <div class="g-arrow"><i class="fas fa-arrow-right"></i></div>
                <div class="g-step"><div class="ic g-bg-emerald"><i class="fas fa-check"></i></div><div class="t">Resolved</div><div class="d">action taken recorded</div></div>
                <div class="g-arrow"><i class="fas fa-arrow-right"></i></div>
                <div class="g-step"><div class="ic g-bg-slate"><i class="fas fa-archive"></i></div><div class="t">Closed</div><div class="d">signed off</div></div>
            </div>
            <ul class="mb-0">
                <li>Capture the <strong>complainant</strong>, contact number, complaint <strong>type</strong> and a full description.</li>
                <li><strong>Assign</strong> the complaint to a staff member so ownership is unambiguous.</li>
                <li>Always fill <strong>Action Taken</strong> before moving to Resolved — that field is the audit answer if the complaint resurfaces.</li>
            </ul>
        </div>
    </div>

    {{-- Stage 4 --}}
    <div class="g-card">
        <div class="g-head"><span class="num">4</span> Postal Records — the mail register</div>
        <div class="g-body">
            <p>A simple two-way register of physical mail and couriers, so nothing goes missing between the gate and the office.</p>
            <div class="g-flow mb-3">
                <div class="g-step"><div class="ic g-bg-sky"><i class="fas fa-inbox"></i></div><div class="t">Receive</div><div class="d">mail arriving at school</div></div>
                <div class="g-arrow"><i class="fas fa-arrows-alt-h"></i></div>
                <div class="g-step"><div class="ic g-bg-amber"><i class="fas fa-paper-plane"></i></div><div class="t">Dispatch</div><div class="d">mail sent out</div></div>
                <div class="g-arrow"><i class="fas fa-arrow-right"></i></div>
                <div class="g-step"><div class="ic g-bg-indigo"><i class="fas fa-hashtag"></i></div><div class="t">Reference No.</div><div class="d">courier / AWB tracking</div></div>
                <div class="g-arrow"><i class="fas fa-arrow-right"></i></div>
                <div class="g-step"><div class="ic g-bg-emerald"><i class="fas fa-search"></i></div><div class="t">Searchable</div><div class="d">find it months later</div></div>
            </div>
            <ul class="mb-0">
                <li>Each record is either <strong>Receive</strong> or <strong>Dispatch</strong>, with from/to names, address, date and notes.</li>
                <li>Enter the courier's <strong>reference number</strong> — it's what makes an item findable when someone asks weeks later.</li>
            </ul>
        </div>
    </div>

    {{-- Sessions note --}}
    <div class="g-card">
        <div class="g-head"><i class="fas fa-calendar-alt mr-2 text-indigo"></i> Academic sessions &amp; this module</div>
        <div class="g-body">
            <p class="mb-0">The dashboard's stats and recent-enquiries table follow the <strong>session selected in the top bar</strong>, matched on the enquiry date. So switching to a previous year shows that year's enquiry numbers — useful for comparing admission seasons year over year.</p>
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
                        <tr><td><strong>Dashboard</strong></td><td>Total enquiries, follow-ups pending, walk-in vs online split, and the recent-enquiries list.</td></tr>
                        <tr><td><strong>Admission Enquiries</strong></td><td>Add and track leads, log follow-ups, verify online admission payments, mark Admitted or Lost.</td></tr>
                        <tr><td><strong>Visitor Book</strong></td><td>Check visitors in and out, print visitor cards, see who is on campus.</td></tr>
                        <tr><td><strong>Complaints</strong></td><td>Log complaints, assign them, record action taken, close them out.</td></tr>
                        <tr><td><strong>Postal Records</strong></td><td>Register incoming and outgoing mail with reference numbers.</td></tr>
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
                        <tr><td>frontoffice.dashboard.view</td><td>Dashboard &amp; guide</td></tr>
                        <tr><td>frontoffice.enquiry.manage</td><td>Admission enquiries &amp; follow-ups</td></tr>
                        <tr><td>frontoffice.visitor.manage</td><td>Visitor book, check-in/out, visitor cards</td></tr>
                        <tr><td>frontoffice.complaint.manage</td><td>Complaints</td></tr>
                        <tr><td>frontoffice.postal.manage</td><td>Postal records</td></tr>
                    </tbody>
                </table>
                <div class="g-body" style="padding-top:0;">
                    <p class="text-muted mb-0" style="font-size:0.82rem;">Assign these per role under <strong>Settings → Roles &amp; Permissions</strong>. A receptionist typically gets visitor, complaint and postal rights without enquiry access.</p>
                </div>
            </div>
        </div>
    </div>
</div>
@stop
