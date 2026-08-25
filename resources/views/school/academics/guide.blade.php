@extends('adminlte::page')

@section('title', 'Academics — Module Guide')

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
@include('school.academics.partials.header', ['activeTab' => 'guide'])

<div class="pt-2 pb-4">
    <div class="g-card">
        <div class="g-body">
            <h4 style="font-weight:800; color:var(--tpl-text);">How the Academics module works</h4>
            <p class="mb-0 text-muted">This module is the <strong>backbone of the whole system</strong> — {{ terms('class', lower: true) }}, {{ terms('section', lower: true) }} and {{ terms('subject', lower: true) }} defined here are used by admissions, attendance, exams, fees and the parent app. It follows <strong>four stages</strong>, and everything lives inside an <strong>academic session</strong> (your school year), so last year's structure stays intact when you move on.</p>
        </div>
    </div>

    {{-- The big picture --}}
    <div class="g-card">
        <div class="g-head"><i class="fas fa-project-diagram mr-2 text-indigo"></i> The big picture</div>
        <div class="g-body">
            <div class="g-flow">
                <div class="g-step"><div class="ic g-bg-indigo"><i class="fas fa-calendar-alt"></i></div><div class="t">Session</div><div class="d">the school year</div></div>
                <div class="g-arrow"><i class="fas fa-arrow-right"></i></div>
                <div class="g-step"><div class="ic g-bg-sky"><i class="fas fa-sitemap"></i></div><div class="t">Structure</div><div class="d">{{ terms('class', lower: true) }}, {{ terms('section', lower: true) }}, {{ terms('subject', lower: true) }}</div></div>
                <div class="g-arrow"><i class="fas fa-arrow-right"></i></div>
                <div class="g-step"><div class="ic g-bg-emerald"><i class="fas fa-link"></i></div><div class="t">Assignments</div><div class="d">who teaches what</div></div>
                <div class="g-arrow"><i class="fas fa-arrow-right"></i></div>
                <div class="g-step"><div class="ic g-bg-amber"><i class="fas fa-table"></i></div><div class="t">Timetable</div><div class="d">when it happens</div></div>
                <div class="g-arrow"><i class="fas fa-arrow-right"></i></div>
                <div class="g-step"><div class="ic g-bg-rose"><i class="fas fa-angle-double-up"></i></div><div class="t">Promote</div><div class="d">roll into next year</div></div>
            </div>
        </div>
    </div>

    {{-- Stage 1 --}}
    <div class="g-card">
        <div class="g-head"><span class="num">1</span> Sessions — the container for everything</div>
        <div class="g-body">
            <p>An <strong>academic session</strong> (e.g. 2026-2027) is the school year. Enrolments, timetables, exams and results are all recorded against a session, which is why you can look back at previous years without disturbing the current one.</p>
            <ul>
                <li>Exactly one session is the <strong>current session</strong>. It drives every screen's default data and what parents see in the app.</li>
                <li>The <strong>session picker</strong> in the top bar lets you view an earlier year read-only; it never changes which session is current.</li>
                <li><strong>Year-end rollover</strong> creates next year's session and carries structure forward, so you don't rebuild {{ terms('class', lower: true) }} and {{ terms('subject', lower: true) }} from scratch.</li>
            </ul>
            <div class="g-note mb-0">
                <strong><i class="fas fa-exclamation-triangle mr-1"></i> Set the session first.</strong>
                Create the year, then build structure inside it. Changing the current session mid-year affects attendance, fees and exam screens across the system.
            </div>
        </div>
    </div>

    {{-- Stage 2 --}}
    <div class="g-card">
        <div class="g-head"><span class="num">2</span> Structure — {{ terms('class') }}, {{ terms('section') }} &amp; {{ terms('subject') }}</div>
        <div class="g-body">
            <p>Build the shape of your school from the top down. Each layer depends on the one before it, so follow this order.</p>
            <div class="g-flow mb-3">
                <div class="g-step"><div class="ic g-bg-sky"><i class="fas fa-chalkboard"></i></div><div class="t">@terms('class')</div><div class="d">Nursery … Class XII</div></div>
                <div class="g-arrow"><i class="fas fa-arrow-right"></i></div>
                <div class="g-step"><div class="ic g-bg-indigo"><i class="fas fa-users"></i></div><div class="t">@terms('section')</div><div class="d">A, B, C within a @term('class')</div></div>
                <div class="g-arrow"><i class="fas fa-arrow-right"></i></div>
                <div class="g-step"><div class="ic g-bg-emerald"><i class="fas fa-book"></i></div><div class="t">@terms('subject')</div><div class="d">theory / practical</div></div>
            </div>
            <ul class="mb-0">
                <li>A <strong>@term('section')</strong> is the actual teaching group — students are admitted into a {{ term('class', lower: true) }} <em>and</em> {{ term('section', lower: true) }}, and attendance, timetable and exams all work at {{ term('section', lower: true) }} level.</li>
                <li><strong>@terms('subject')</strong> are defined once for the school and reused everywhere; mark each as <span class="g-pill">Theory</span> or <span class="g-pill">Practical</span> as needed.</li>
                <li>Use <strong>bulk upload</strong> on the {{ terms('subject', lower: true) }} screen to import a long {{ term('subject', lower: true) }} list, and export to review what exists.</li>
                <li>A {{ term('class', lower: true) }} or {{ term('section', lower: true) }} that already has students or timetable entries is protected from deletion — rename it instead.</li>
            </ul>
        </div>
    </div>

    {{-- Stage 3 --}}
    <div class="g-card">
        <div class="g-head"><span class="num">3</span> Assignments — connecting people to the structure</div>
        <div class="g-body">
            <p>Structure alone teaches nobody. These three screens decide <strong>which {{ terms('subject', lower: true) }} a {{ term('section', lower: true) }} studies</strong>, <strong>who teaches them</strong> and <strong>who owns the {{ term('section', lower: true) }}</strong>.</p>
            <div class="g-flow mb-3">
                <div class="g-step"><div class="ic g-bg-sky"><i class="fas fa-link"></i></div><div class="t">Assign @terms('subject')</div><div class="d">{{ terms('subject') }} + teacher per {{ term('section', lower: true) }}</div></div>
                <div class="g-arrow"><i class="fas fa-arrow-right"></i></div>
                <div class="g-step"><div class="ic g-bg-amber"><i class="fas fa-list-ol"></i></div><div class="t">Assign Electives</div><div class="d">optional {{ terms('subject', lower: true) }} per student</div></div>
                <div class="g-arrow"><i class="fas fa-arrow-right"></i></div>
                <div class="g-step"><div class="ic g-bg-emerald"><i class="fas fa-chalkboard-teacher"></i></div><div class="t">Assign Teacher</div><div class="d">{{ term('class') }} in-charge</div></div>
            </div>
            <ul class="mb-0">
                <li><strong>Assign @terms('subject')</strong> is the prerequisite for the timetable, exam mark distribution and the teacher's own app — a {{ term('subject', lower: true) }} that isn't assigned can't be timetabled or marked.</li>
                <li><strong>Electives</strong> are chosen per student rather than for the whole {{ term('section', lower: true) }}, for streams and optional {{ terms('subject', lower: true) }}.</li>
                <li>The <strong>{{ term('class') }} in-charge</strong> is the teacher accountable for that {{ term('section', lower: true) }} — they appear to parents and get {{ term('section', lower: true) }}-level rights in the staff app.</li>
            </ul>
        </div>
    </div>

    {{-- Stage 4 --}}
    <div class="g-card">
        <div class="g-head"><span class="num">4</span> Timetable &amp; day-to-day running</div>
        <div class="g-body">
            <p>Define the <strong>shape of the school day</strong> once, then fill each {{ term('section', lower: true) }}'s grid. The result feeds the teacher view, the parent app and daily substitutions.</p>
            <div class="g-flow mb-3">
                <div class="g-step"><div class="ic g-bg-slate"><i class="fas fa-clock"></i></div><div class="t">Manage Periods</div><div class="d">time slots &amp; breaks</div></div>
                <div class="g-arrow"><i class="fas fa-arrow-right"></i></div>
                <div class="g-step"><div class="ic g-bg-sky"><i class="fas fa-table"></i></div><div class="t">Timetable</div><div class="d">per {{ term('section', lower: true) }} grid</div></div>
                <div class="g-arrow"><i class="fas fa-arrow-right"></i></div>
                <div class="g-step"><div class="ic g-bg-indigo"><i class="fas fa-user-clock"></i></div><div class="t">Teacher View</div><div class="d">workload per teacher</div></div>
                <div class="g-arrow"><i class="fas fa-arrow-right"></i></div>
                <div class="g-step"><div class="ic g-bg-amber"><i class="fas fa-people-arrows"></i></div><div class="t">Substitutions</div><div class="d">cover an absent teacher</div></div>
            </div>
            <ul class="mb-0">
                <li><strong>Periods</strong> are the school-wide time slots (including breaks). Set them before building any timetable — changing them later shifts every grid.</li>
                <li>The <strong>timetable</strong> warns you about clashes, so a teacher can't be booked in two places in the same period.</li>
                <li><strong>Teacher View</strong> shows each teacher's week — the quickest way to spot overload or gaps.</li>
                <li><strong>Substitutions</strong> are day-specific covers; the original timetable stays untouched.</li>
            </ul>
        </div>
    </div>

    {{-- Promotion --}}
    <div class="g-card">
        <div class="g-head"><i class="fas fa-angle-double-up mr-2 text-indigo"></i> Closing the year — Promote Students</div>
        <div class="g-body">
            <p>At year end, <strong>Promote Students</strong> moves a {{ term('section', lower: true) }} into the next {{ term('class', lower: true) }} in the new session. You choose per student whether they are promoted or retained.</p>
            <div class="g-flow mb-3">
                <div class="g-step"><div class="ic g-bg-sky"><i class="fas fa-filter"></i></div><div class="t">Pick source</div><div class="d">{{ term('class') }} + {{ term('section') }}</div></div>
                <div class="g-arrow"><i class="fas fa-arrow-right"></i></div>
                <div class="g-step"><div class="ic g-bg-indigo"><i class="fas fa-arrow-right"></i></div><div class="t">Pick target</div><div class="d">next session &amp; {{ term('class', lower: true) }}</div></div>
                <div class="g-arrow"><i class="fas fa-arrow-right"></i></div>
                <div class="g-step"><div class="ic g-bg-amber"><i class="fas fa-user-check"></i></div><div class="t">Promote / Retain</div><div class="d">per student</div></div>
                <div class="g-arrow"><i class="fas fa-arrow-right"></i></div>
                <div class="g-step"><div class="ic g-bg-emerald"><i class="fas fa-save"></i></div><div class="t">Commit</div><div class="d">new enrolment rows</div></div>
            </div>
            <div class="g-note mb-0">
                <strong><i class="fas fa-history mr-1"></i> Nothing is overwritten.</strong>
                Promotion adds a new enrolment record in the target session and keeps the old one as history — so past attendance, fees and results stay linked to the year they belong to.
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
                        <tr><td><strong>Dashboard</strong></td><td>Counts, timetable completion, students awaiting promotion, today's periods and teacher workload.</td></tr>
                        <tr><td><strong>Sessions</strong></td><td>Create school years, set the current one, run the year-end rollover.</td></tr>
                        <tr><td><strong>{{ terms('class') }}</strong></td><td>Create and rename {{ terms('class', lower: true) }}.</td></tr>
                        <tr><td><strong>{{ terms('section') }}</strong></td><td>Create {{ terms('section', lower: true) }} and attach them to {{ terms('class', lower: true) }}.</td></tr>
                        <tr><td><strong>{{ terms('subject') }}</strong></td><td>Define {{ terms('subject', lower: true) }} (theory/practical), bulk upload and export.</td></tr>
                        <tr><td><strong>Assign {{ terms('subject') }}</strong></td><td>Map {{ terms('subject', lower: true) }} and teachers to each {{ term('class', lower: true) }}-{{ term('section', lower: true) }}.</td></tr>
                        <tr><td><strong>Assign Electives</strong></td><td>Choose optional {{ terms('subject', lower: true) }} per student.</td></tr>
                        <tr><td><strong>Assign Teacher</strong></td><td>Set the {{ term('class', lower: true) }} in-charge for each {{ term('section', lower: true) }}.</td></tr>
                        <tr><td><strong>Manage Periods</strong></td><td>Define the school day's time slots and breaks.</td></tr>
                        <tr><td><strong>Timetable</strong></td><td>Build the weekly grid per {{ term('section', lower: true) }}, with clash detection.</td></tr>
                        <tr><td><strong>Teacher View</strong></td><td>See any teacher's full week and workload.</td></tr>
                        <tr><td><strong>Substitutions</strong></td><td>Assign cover teachers for a specific day.</td></tr>
                        <tr><td><strong>Promote</strong></td><td>Move students into the next {{ term('class', lower: true) }} / session.</td></tr>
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
                        <tr><td>academics.dashboard.view</td><td>Dashboard &amp; guide</td></tr>
                        <tr><td>academics.session.manage</td><td>Sessions &amp; year-end rollover</td></tr>
                        <tr><td>academics.class.manage</td><td>{{ terms('class') }}</td></tr>
                        <tr><td>academics.section.manage</td><td>{{ terms('section') }}</td></tr>
                        <tr><td>academics.subject.manage</td><td>{{ terms('subject') }} incl. bulk upload</td></tr>
                        <tr><td>academics.assign_subject.manage</td><td>Assign {{ terms('subject', lower: true) }} &amp; electives</td></tr>
                        <tr><td>academics.assign_teacher.manage</td><td>{{ term('class') }} in-charge assignment</td></tr>
                        <tr><td>academics.timetable.view</td><td>View timetables, teacher schedules &amp; printouts (read-only)</td></tr>
                        <tr><td>academics.timetable.manage</td><td>Edit the class timetable grid (builder)</td></tr>
                        <tr><td>academics.timetable.setup</td><td>Period sets/shifts, periods, load rules, substitutions</td></tr>
                        <tr><td>academics.promote.manage</td><td>Promote students</td></tr>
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
