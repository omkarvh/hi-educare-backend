@extends('adminlte::page')

@section('title', 'Hostel — Module Guide')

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
@include('school.hostel.partials.header', ['activeTab' => 'guide'])

<div class="pt-2 pb-4">
    <div class="g-card">
        <div class="g-body">
            <h4 style="font-weight:800; color:var(--tpl-text);">How the Hostel module works</h4>
            <p class="mb-0 text-muted">This module manages <strong>accommodation inventory and who sleeps where</strong>. The structure is a simple three-level hierarchy — <strong>hostel → room → bed</strong> — and one action on top of it: <strong>allocating a student</strong> to a room. Occupancy figures on the dashboard are derived live from those allocations, so they're always current without any manual upkeep.</p>
        </div>
    </div>

    {{-- The big picture --}}
    <div class="g-card">
        <div class="g-head"><i class="fas fa-project-diagram mr-2 text-indigo"></i> The big picture</div>
        <div class="g-body">
            <div class="g-flow">
                <div class="g-step"><div class="ic g-bg-indigo"><i class="fas fa-building"></i></div><div class="t">Hostels</div><div class="d">the buildings</div></div>
                <div class="g-arrow"><i class="fas fa-arrow-right"></i></div>
                <div class="g-step"><div class="ic g-bg-slate"><i class="fas fa-tags"></i></div><div class="t">Room Types</div><div class="d">AC, Non-AC, Dorm</div></div>
                <div class="g-arrow"><i class="fas fa-arrow-right"></i></div>
                <div class="g-step"><div class="ic g-bg-sky"><i class="fas fa-door-open"></i></div><div class="t">Rooms</div><div class="d">number + capacity</div></div>
                <div class="g-arrow"><i class="fas fa-arrow-right"></i></div>
                <div class="g-step"><div class="ic g-bg-emerald"><i class="fas fa-bed"></i></div><div class="t">Allocate</div><div class="d">student → room</div></div>
            </div>
            <p class="mb-0 mt-3 text-muted" style="font-size:0.85rem;">Set these up in order — a room needs a hostel and a room type before it can exist, and a student needs a room before they can be allocated.</p>
        </div>
    </div>

    {{-- Stage 1 --}}
    <div class="g-card">
        <div class="g-head"><span class="num">1</span> Hostels — the buildings</div>
        <div class="g-body">
            <p>Each hostel is a building or block with a name, address and note. The important field is <strong>type</strong>:</p>
            <ul class="mb-0">
                <li><span class="g-pill">For Boys</span> <span class="g-pill">For Girls</span> <span class="g-pill">Combined</span></li>
                <li>Type is descriptive — it documents intent for your staff, and drives how the hostel reads on reports and the parent app. It does not by itself block an allocation, so <strong>check the hostel before allocating</strong>.</li>
                <li>Most schools have two or three hostels; the dashboard shows occupancy per hostel as a percentage bar.</li>
            </ul>
        </div>
    </div>

    {{-- Stage 2 --}}
    <div class="g-card">
        <div class="g-head"><span class="num">2</span> Room Types &amp; Rooms</div>
        <div class="g-body">
            <p>A <strong>room type</strong> is a reusable category — AC, Non-AC, Dormitory, Deluxe — carrying a name, a description and a <strong>fare</strong>. A <strong>room</strong> then belongs to one hostel and one room type.</p>
            <div class="g-flow mb-3">
                <div class="g-step"><div class="ic g-bg-slate"><i class="fas fa-tags"></i></div><div class="t">Define type</div><div class="d">name + fare</div></div>
                <div class="g-arrow"><i class="fas fa-arrow-right"></i></div>
                <div class="g-step"><div class="ic g-bg-sky"><i class="fas fa-door-closed"></i></div><div class="t">Add room</div><div class="d">pick hostel &amp; type</div></div>
                <div class="g-arrow"><i class="fas fa-arrow-right"></i></div>
                <div class="g-step"><div class="ic g-bg-indigo"><i class="fas fa-hashtag"></i></div><div class="t">Room number</div><div class="d">how staff identify it</div></div>
                <div class="g-arrow"><i class="fas fa-arrow-right"></i></div>
                <div class="g-step"><div class="ic g-bg-emerald"><i class="fas fa-bed"></i></div><div class="t">Capacity</div><div class="d">beds in that room</div></div>
            </div>
            <ul class="mb-0">
                <li><strong>Capacity is the bed count</strong>, and it's the number every occupancy figure is measured against. Getting it right matters more than any other field in this module.</li>
                <li>Room types are shared across hostels, so define them once.</li>
            </ul>
            <div class="g-note mt-3 mb-0">
                <strong><i class="fas fa-rupee-sign mr-1"></i> The room-type fare is a reference figure.</strong>
                Unlike transport, allocating a student to a room does <strong>not</strong> raise a hostel fee automatically. The fare is there to document the rate — bill hostel charges through <strong>Finance &amp; Fees</strong> as a normal fee type.
            </div>
        </div>
    </div>

    {{-- Stage 3 --}}
    <div class="g-card">
        <div class="g-head"><span class="num">3</span> Student Allocation</div>
        <div class="g-body">
            <p>Allocation is the one operational action here: pick a student, pick a room, and the bed is taken from that moment.</p>
            <div class="g-flow mb-3">
                <div class="g-step"><div class="ic g-bg-sky"><i class="fas fa-user"></i></div><div class="t">Pick student</div><div class="d">unallocated only</div></div>
                <div class="g-arrow"><i class="fas fa-arrow-right"></i></div>
                <div class="g-step"><div class="ic g-bg-indigo"><i class="fas fa-door-open"></i></div><div class="t">Pick room</div><div class="d">must have a free bed</div></div>
                <div class="g-arrow"><i class="fas fa-arrow-right"></i></div>
                <div class="g-step"><div class="ic g-bg-emerald"><i class="fas fa-bed"></i></div><div class="t">Allocated</div><div class="d">date stamped</div></div>
                <div class="g-arrow"><i class="fas fa-arrow-right"></i></div>
                <div class="g-step"><div class="ic g-bg-amber"><i class="fas fa-sign-out-alt"></i></div><div class="t">De-allocate</div><div class="d">bed freed</div></div>
            </div>
            <ul class="mb-0">
                <li>A student can hold <strong>only one hostel allocation at a time</strong>. The student picker only offers unallocated students, so moving someone to a different room means <strong>de-allocating first</strong>.</li>
                <li>A <strong>full room is refused</strong> — if allocations already equal capacity you'll get "This room is already full."</li>
                <li>The allocation date is stamped automatically and shown in Recent Allocations on the dashboard.</li>
                <li><strong>De-allocating removes the record</strong> and frees the bed immediately. It is not a checkout history — if you need to know who stayed where last term, take the occupancy report before de-allocating.</li>
            </ul>
        </div>
    </div>

    {{-- Reading the dashboard --}}
    <div class="g-card">
        <div class="g-head"><i class="fas fa-chart-pie mr-2 text-indigo"></i> Reading the dashboard</div>
        <div class="g-body">
            <p>Everything on the dashboard is computed from rooms and their live allocations — nothing is entered by hand.</p>
            <table class="g-table mb-3">
                <thead><tr><th>Figure</th><th>How it's derived</th></tr></thead>
                <tbody>
                    <tr><td><strong>Total Hostels / Rooms</strong></td><td>Straight counts of what you've set up.</td></tr>
                    <tr><td><strong>Occupied Beds</strong></td><td>Number of active allocations.</td></tr>
                    <tr><td><strong>Available Beds</strong></td><td>Total capacity across all rooms, minus occupied.</td></tr>
                    <tr><td><strong>Occupancy by Hostel</strong></td><td>Occupied ÷ capacity for that building, as a percentage bar.</td></tr>
                </tbody>
            </table>
            <p class="mb-1" style="font-weight:600; color:var(--tpl-text);">Room status badges</p>
            <ul class="mb-0">
                <li><span class="g-pill">Vacant</span> nobody allocated yet.</li>
                <li><span class="g-pill">Partially Available</span> some beds taken, some free.</li>
                <li><span class="g-pill">Fully Occupied</span> at capacity — it will refuse further allocations.</li>
            </ul>
            <div class="g-note mt-3 mb-0">
                <strong><i class="fas fa-lightbulb mr-1"></i> Low occupancy percentage?</strong>
                Check your room <strong>capacity</strong> values first. A room entered as 50 beds when it really holds 4 will make a full hostel look almost empty — capacity is the denominator in every one of these numbers.
            </div>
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
                        <tr><td><strong>Dashboard</strong></td><td>Hostel/room counts, occupied vs available beds, room status list, occupancy per hostel, recent allocations.</td></tr>
                        <tr><td><strong>Student Allocation</strong></td><td>Allocate a student to a room, view current occupants, de-allocate.</td></tr>
                        <tr><td><strong>Manage Rooms</strong></td><td>Add rooms with a hostel, room type, room number and bed capacity.</td></tr>
                        <tr><td><strong>Room Types</strong></td><td>Define reusable categories (AC, Non-AC, Dorm) with a fare and description.</td></tr>
                        <tr><td><strong>Manage Hostels</strong></td><td>Create buildings with type (boys / girls / combined), address and notes.</td></tr>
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
                        <tr><td>hostel.manage</td><td>Single permission covering the whole module — hostels, rooms, types and allocations.</td></tr>
                        <tr><td>Hostel module</td><td>Must be enabled for your school, or the menu is hidden entirely.</td></tr>
                        <tr><td>Hostel Occupancy Report</td><td>Under <strong>Reports</strong> — detailed occupancy with export.</td></tr>
                        <tr><td>Finance &amp; Fees</td><td>Where hostel charges are actually billed and collected.</td></tr>
                        <tr><td>Parent app</td><td>Families can see their child's allocated hostel and room.</td></tr>
                    </tbody>
                </table>
                <div class="g-body" style="padding-top:0;">
                    <p class="text-muted mb-0" style="font-size:0.82rem;">Grant <strong>hostel.manage</strong> to your hostel warden under <strong>Settings → Roles &amp; Permissions</strong>. There is no separate read-only hostel role.</p>
                </div>
            </div>
        </div>
    </div>
</div>
@stop
