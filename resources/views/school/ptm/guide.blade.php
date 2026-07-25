@extends('adminlte::page')

@section('title', 'Parent–Teacher Meetings — Module Guide')

@section('content_header')@stop

@section('css')
<style>
    .g-card { font-family:'Inter',sans-serif; background:#fcfbf9; border:1px solid #eae7e1; border-radius:12px; box-shadow:0 2px 5px rgba(0,0,0,0.04); margin-bottom:22px; }
    .g-head { padding:16px 20px; border-bottom:1px solid #e2e8f0; font-weight:700; color:#0f172a; font-size:1.05rem; }
    .g-head .num { display:inline-flex; width:26px; height:26px; border-radius:50%; background:#0f172a; color:#fff; align-items:center; justify-content:center; font-size:0.8rem; margin-right:8px; }
    .g-body { padding:20px; color:#334155; font-size:0.92rem; }
    .g-flow { display:flex; flex-wrap:wrap; align-items:stretch; gap:0; }
    .g-step { flex:1; min-width:130px; background:#fff; border:1px solid #e2e8f0; border-radius:10px; padding:14px; text-align:center; margin:4px; }
    .g-step .ic { width:42px; height:42px; border-radius:9px; margin:0 auto 8px; display:flex; align-items:center; justify-content:center; font-size:1.1rem; }
    .g-step .t { font-weight:700; color:#0f172a; font-size:0.85rem; }
    .g-step .d { font-size:0.74rem; color:#64748b; margin-top:3px; }
    .g-bg-sky{background:#e0f2fe;color:#0284c7;} .g-bg-teal{background:#ccfbf1;color:#0d9488;}
    .g-bg-emerald{background:#d1fae5;color:#059669;} .g-bg-indigo{background:var(--tpl-primary-soft);color:var(--tpl-primary);}
    .g-bg-rose{background:#ffe4e6;color:#e11d48;} .g-bg-amber{background:#fef3c7;color:#d97706;}
    .g-table { width:100%; font-size:0.88rem; }
    .g-table th { background:#0f172a; color:#fff; font-size:0.72rem; text-transform:uppercase; padding:9px 14px; letter-spacing:0.5px; }
    .g-table td { padding:9px 14px; border-bottom:1px solid #f1f5f9; vertical-align:top; }
    .g-note { background:#f0fdfa; border:1px solid #99f6e4; color:#115e59; border-radius:8px; padding:10px 14px; font-size:0.85rem; }
</style>
@stop

@section('content')
@include('school.ptm.partials.header', ['activeTab' => 'guide'])

<div class="g-card">
    <div class="g-head"><span class="num">1</span> How the PTM workflow runs</div>
    <div class="g-body">
        <div class="g-flow">
            <div class="g-step"><div class="ic g-bg-sky"><i class="fas fa-handshake"></i></div><div class="t">Schedule</div><div class="d">Admin sets date, time, mode & scope (class/section/whole school).</div></div>
            <div class="g-step"><div class="ic g-bg-indigo"><i class="fas fa-users"></i></div><div class="t">Build Roster</div><div class="d">System pulls enrolled students & snapshots guardian phones.</div></div>
            <div class="g-step"><div class="ic g-bg-amber"><i class="fas fa-bullhorn"></i></div><div class="t">Invite</div><div class="d">WhatsApp/SMS invitations sent (wallet-billed) — next phase.</div></div>
            <div class="g-step"><div class="ic g-bg-emerald"><i class="fas fa-user-check"></i></div><div class="t">Attendance</div><div class="d">Teachers mark which guardians attended on the day.</div></div>
            <div class="g-step"><div class="ic g-bg-teal"><i class="fas fa-comment-dots"></i></div><div class="t">Remarks</div><div class="d">Per-student performance, attendance & behaviour notes.</div></div>
            <div class="g-step"><div class="ic g-bg-rose"><i class="fas fa-clipboard-check"></i></div><div class="t">Follow-up</div><div class="d">Action plans, parent feedback & reports.</div></div>
        </div>
    </div>
</div>

<div class="g-card">
    <div class="g-head"><span class="num">2</span> Roles &amp; what they can do</div>
    <div class="g-body p-0">
        <table class="g-table">
            <thead><tr><th>Capability</th><th>Admin</th><th>Teacher</th></tr></thead>
            <tbody>
                <tr><td>Schedule meetings &amp; send invitations</td><td>✓</td><td>—</td></tr>
                <tr><td>View dashboard &amp; guide</td><td>✓</td><td>✓</td></tr>
                <tr><td>Record parent attendance</td><td>✓</td><td>✓ (own classes)</td></tr>
                <tr><td>Write student remarks</td><td>✓</td><td>✓ (own classes)</td></tr>
                <tr><td>Manage follow-ups &amp; view reports</td><td>✓</td><td>✓ (own classes)</td></tr>
            </tbody>
        </table>
    </div>
</div>

<div class="g-card">
    <div class="g-head"><span class="num">3</span> Good to know</div>
    <div class="g-body">
        <ul class="mb-2">
            <li><strong>Scope is flexible:</strong> a single section, an entire class, or a whole-school PTM — pick when scheduling.</li>
            <li><strong>Roster is non-destructive:</strong> refreshing it only adds newly-enrolled students; existing attendance &amp; remarks are kept.</li>
            <li><strong>Appointment slots &amp; online/hybrid meetings</strong> are supported — add a meeting link or per-guardian slot times.</li>
        </ul>
        <div class="g-note"><i class="fas fa-coins mr-1"></i> Invitations are sent over your school's WhatsApp/SMS wallet. You'll see an estimated cost and confirm before any billable send (next phase).</div>
    </div>
</div>
@stop
