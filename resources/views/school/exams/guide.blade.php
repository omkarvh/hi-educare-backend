@extends('adminlte::page')

@section('title', 'Offline Examinations — Module Guide')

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
@include('school.exams.partials.header', ['activeTab' => 'guide'])

<div class="pt-2 pb-4">
    <div class="g-card">
        <div class="g-body">
            <h4 style="font-weight:800; color:#0f172a;">How the Offline Examinations module works</h4>
            <p class="mb-0 text-muted">This module manages the <strong>entire offline exam lifecycle</strong> at your school — from setting up exams, exam types and grading scales, through scheduling papers, <strong>releasing admit cards</strong>, and entering marks with a <strong>teacher-submit → admin-lock</strong> integrity workflow, to freezing an <strong>immutable result snapshot</strong>, <strong>controlling exactly when and to whom</strong> admit cards and results become visible (availability windows, fee-defaulter locks, scheduled release and per-student holds), viewing <strong>class analytics</strong>, and publishing to a <strong>school-branded public result portal</strong>. It runs in <strong>six stages</strong>.</p>
        </div>
    </div>

    {{-- The big picture --}}
    <div class="g-card">
        <div class="g-head"><i class="fas fa-project-diagram mr-2 text-teal"></i> The big picture</div>
        <div class="g-body">
            <div class="g-flow">
                <div class="g-step"><div class="ic g-bg-teal"><i class="fas fa-cogs"></i></div><div class="t">1. Setup</div><div class="d">Exams, types, grades</div></div>
                <div class="g-arrow"><i class="fas fa-arrow-right"></i></div>
                <div class="g-step"><div class="ic g-bg-sky"><i class="fas fa-calendar-alt"></i></div><div class="t">2. Schedule</div><div class="d">Papers &amp; distribution</div></div>
                <div class="g-arrow"><i class="fas fa-arrow-right"></i></div>
                <div class="g-step"><div class="ic g-bg-amber"><i class="fas fa-id-card"></i></div><div class="t">3. Admit Cards</div><div class="d">Release &amp; lock</div></div>
                <div class="g-arrow"><i class="fas fa-arrow-right"></i></div>
                <div class="g-step"><div class="ic g-bg-emerald"><i class="fas fa-lock"></i></div><div class="t">4. Marks</div><div class="d">Enter, submit &amp; lock</div></div>
                <div class="g-arrow"><i class="fas fa-arrow-right"></i></div>
                <div class="g-step"><div class="ic g-bg-indigo"><i class="fas fa-share-square"></i></div><div class="t">5. Results</div><div class="d">Publish &amp; release</div></div>
                <div class="g-arrow"><i class="fas fa-arrow-right"></i></div>
                <div class="g-step"><div class="ic g-bg-rose"><i class="fas fa-chart-pie"></i></div><div class="t">6. Analytics</div><div class="d">&amp; public portal</div></div>
            </div>
        </div>
    </div>

    {{-- Stage 1 --}}
    <div class="g-card">
        <div class="g-head"><span class="num">1</span> Exam Setup</div>
        <div class="g-body">
            <p>Define the building blocks of your assessment structure. Exams are the assessment events (Term 1, Half-Yearly, etc.), Exam Types are the components within each (Unit Test, Theory, Practical), and Grades map score ranges to letter grades.</p>
            <div class="g-flow mb-3">
                <div class="g-step"><div class="ic g-bg-teal"><i class="fas fa-list-alt"></i></div><div class="t">Manage Exams</div><div class="d">Term 1, Half-Yearly…</div></div>
                <div class="g-arrow"><i class="fas fa-arrow-right"></i></div>
                <div class="g-step"><div class="ic g-bg-sky"><i class="fas fa-tags"></i></div><div class="t">Exam Types</div><div class="d">Theory, Practical, UT</div></div>
                <div class="g-arrow"><i class="fas fa-arrow-right"></i></div>
                <div class="g-step"><div class="ic g-bg-amber"><i class="fas fa-award"></i></div><div class="t">Grades</div><div class="d">A+, A, B… ranges</div></div>
                <div class="g-arrow"><i class="fas fa-arrow-right"></i></div>
                <div class="g-step"><div class="ic g-bg-indigo"><i class="fas fa-palette"></i></div><div class="t">Cocurricular</div><div class="d">Non-academic areas</div></div>
            </div>
            <ul class="mb-0">
                <li><strong>Exams</strong> are tied to an academic session and have a start and end date.</li>
                <li><strong>Exam Types</strong> are reusable components combined within an exam (e.g. a Term may contain a Unit Test and a Theory paper).</li>
                <li><strong>Grades</strong> define the score-to-grade mapping that appears on report cards.</li>
            </ul>
        </div>
    </div>

    {{-- Stage 2 --}}
    <div class="g-card">
        <div class="g-head"><span class="num">2</span> Schedule &amp; Mark Distribution</div>
        <div class="g-body">
            <p>Set the date, time and room for each paper, and define the mark distribution — which class-subject combinations are examined, with their maximum and passing marks.</p>
            <div class="g-flow mb-3">
                <div class="g-step"><div class="ic g-bg-sky"><i class="fas fa-calendar-alt"></i></div><div class="t">Schedule Papers</div><div class="d">date, time, room</div></div>
                <div class="g-arrow"><i class="fas fa-arrow-right"></i></div>
                <div class="g-step"><div class="ic g-bg-emerald"><i class="fas fa-sliders-h"></i></div><div class="t">Mark Distribution</div><div class="d">max &amp; passing marks</div></div>
            </div>
            <ul class="mb-0">
                <li><strong>Mark distributions</strong> define, per exam, which subject is assessed in which class and the maximum/passing marks — this is what the Dashboard's "Marks Entry" progress measures, and what every result calculation rolls up from.</li>
                <li>Distributions cannot be changed once marks exist for them — protecting data integrity.</li>
            </ul>
        </div>
    </div>

    {{-- Stage 3 --}}
    <div class="g-card">
        <div class="g-head"><span class="num">3</span> Admit Cards — Release &amp; Lock</div>
        <div class="g-body">
            <p>Admit cards are <strong>controlled</strong>, not just printed. Per exam you decide whether students/parents can download them, during which window, and whether fee defaulters or specific students are blocked.</p>
            <div class="g-flow mb-3">
                <div class="g-step"><div class="ic g-bg-slate"><i class="fas fa-cog"></i></div><div class="t">Card Settings</div><div class="d">window, instructions, signatories</div></div>
                <div class="g-arrow"><i class="fas fa-arrow-right"></i></div>
                <div class="g-step"><div class="ic g-bg-emerald"><i class="fas fa-unlock-alt"></i></div><div class="t">Release</div><div class="d">visible to parents</div></div>
                <div class="g-arrow"><i class="fas fa-arrow-right"></i></div>
                <div class="g-step"><div class="ic g-bg-rose"><i class="fas fa-ban"></i></div><div class="t">Fee Lock / Holds</div><div class="d">block defaulters / individuals</div></div>
                <div class="g-arrow"><i class="fas fa-arrow-right"></i></div>
                <div class="g-step"><div class="ic g-bg-amber"><i class="fas fa-print"></i></div><div class="t">Download / Print</div><div class="d">parent app or bulk</div></div>
            </div>
            <ul class="mb-0">
                <li><strong>Release toggle &amp; window:</strong> parents only see the admit card when you release it, and only between the available-from / until dates.</li>
                <li><strong>Fee-defaulter lock</strong> (per exam): <em>off</em>, <em>soft</em> (office can override) or <em>hard</em> (no override) — students owing more than the threshold are blocked.</li>
                <li><strong>Per-student holds:</strong> place a hold on an individual student from the Admit Cards screen.</li>
                <li>Configure instructions, exam centre, reporting time, photo/signature and signatory names — they print on the card. Open <strong>Manage Exams → Card Settings</strong>.</li>
            </ul>
        </div>
    </div>

    {{-- Stage 4 --}}
    <div class="g-card">
        <div class="g-head"><span class="num">4</span> Enter, Submit &amp; Lock Marks</div>
        <div class="g-body">
            <p>Record marks per class-subject, then move them through a <strong>review &amp; finalisation</strong> workflow so results can't silently change after they're out.</p>
            <div class="g-flow mb-3">
                <div class="g-step"><div class="ic g-bg-emerald"><i class="fas fa-edit"></i></div><div class="t">Enter Marks</div><div class="d">grid entry / import</div></div>
                <div class="g-arrow"><i class="fas fa-arrow-right"></i></div>
                <div class="g-step"><div class="ic g-bg-amber"><i class="fas fa-paper-plane"></i></div><div class="t">Submit (teacher)</div><div class="d">read-only for teacher</div></div>
                <div class="g-arrow"><i class="fas fa-arrow-right"></i></div>
                <div class="g-step"><div class="ic g-bg-rose"><i class="fas fa-lock"></i></div><div class="t">Finalise &amp; Lock (admin)</div><div class="d">read-only for all</div></div>
                <div class="g-arrow"><i class="fas fa-arrow-right"></i></div>
                <div class="g-step"><div class="ic g-bg-slate"><i class="fas fa-unlock"></i></div><div class="t">Unlock to correct</div><div class="d">audited reopen</div></div>
            </div>
            <ul class="mb-0">
                <li><strong>Teachers</strong> can only enter marks for subjects they actually teach in that class, and submit for review when done.</li>
                <li><strong>Admins</strong> finalise &amp; lock per exam-class-subject; locked marks are read-only until explicitly unlocked.</li>
                <li><strong>Cocurricular Grades</strong> and <strong>Teacher Remarks</strong> are captured here too and flow onto report cards.</li>
            </ul>
        </div>
    </div>

    {{-- Stage 5 --}}
    <div class="g-card">
        <div class="g-head"><span class="num">5</span> Report Cards, Result Release &amp; Withhold</div>
        <div class="g-body">
            <p>Generate or upload marksheets, then control exactly <strong>when and to whom</strong> results appear. Publishing <strong>freezes an immutable result snapshot</strong> (totals, %, grade, division, rank and pass/compartment/fail) — the result of record.</p>
            <div class="g-flow mb-3">
                <div class="g-step"><div class="ic g-bg-indigo"><i class="fas fa-tools"></i></div><div class="t">Report Card Setups</div><div class="d">design &amp; weightage</div></div>
                <div class="g-arrow"><i class="fas fa-arrow-right"></i></div>
                <div class="g-step"><div class="ic g-bg-sky"><i class="fas fa-print"></i></div><div class="t">Generate / Upload</div><div class="d">marksheet or PDF</div></div>
                <div class="g-arrow"><i class="fas fa-arrow-right"></i></div>
                <div class="g-step"><div class="ic g-bg-emerald"><i class="fas fa-share-square"></i></div><div class="t">Publish</div><div class="d">freezes snapshot</div></div>
                <div class="g-arrow"><i class="fas fa-arrow-right"></i></div>
                <div class="g-step"><div class="ic g-bg-rose"><i class="fas fa-shield-alt"></i></div><div class="t">Result Settings</div><div class="d">withhold / schedule / lock</div></div>
            </div>
            <ul class="mb-0">
                <li><strong>Result Settings</strong> (per exam) is an overlay: withhold all results, <strong>schedule a future release</strong>, apply a fee-defaulter lock, or place a <strong>per-student result hold</strong> — all on top of the report card / uploaded marksheet publish.</li>
                <li>A setup can combine several exams with weightages (e.g. Term 1 + Term 2); results show only when the channel is published <em>and</em> not restricted here.</li>
                <li>Correcting marks after lock produces a formal <strong>Revised Result</strong> (a new version) rather than silently overwriting.</li>
            </ul>
            <div class="g-note mt-3">
                <strong><i class="fas fa-info-circle mr-1"></i> Tip:</strong>
                Use <strong>Recompute</strong> on Result Settings after entering or correcting marks to refresh the frozen snapshot that powers report cards, analytics and the public portal.
            </div>
        </div>
    </div>

    {{-- Stage 6 --}}
    <div class="g-card">
        <div class="g-head"><span class="num">6</span> Result Analytics &amp; Public Portal</div>
        <div class="g-body">
            <p>Turn the frozen snapshots into insight and, optionally, a school-branded public results page.</p>
            <div class="g-flow mb-3">
                <div class="g-step"><div class="ic g-bg-rose"><i class="fas fa-chart-pie"></i></div><div class="t">Result Analytics</div><div class="d">pass %, toppers, subjects</div></div>
                <div class="g-arrow"><i class="fas fa-arrow-right"></i></div>
                <div class="g-step"><div class="ic g-bg-indigo"><i class="fas fa-file-pdf"></i></div><div class="t">Merit List PDF</div><div class="d">rank sheet export</div></div>
                <div class="g-arrow"><i class="fas fa-arrow-right"></i></div>
                <div class="g-step"><div class="ic g-bg-emerald"><i class="fas fa-globe"></i></div><div class="t">Public Portal</div><div class="d">opt-in per exam</div></div>
            </div>
            <ul class="mb-0">
                <li><strong>Result Analytics:</strong> class-wise pass rate, division distribution, subject averages, highest/average, a merit list and a downloadable rank sheet.</li>
                <li><strong>Public Result Portal:</strong> enable per exam in Result Settings. Students look up their result on your school's public page by <strong>Admission No + Date of Birth</strong> — rate-limited and privacy-safe. You choose whether to show a public toppers list.</li>
            </ul>
            <div class="g-note mt-3">
                <strong><i class="fas fa-info-circle mr-1"></i> Note:</strong>
                The public portal is <strong>off by default</strong> and scoped to your school only. Holds, withheld and fee-locked results never appear publicly.
            </div>
        </div>
    </div>

    {{-- Public portal URLs & API --}}
    @php
        $guideSlug = optional(auth()->user()->school)->slug;
        $slugUrl = $guideSlug ? route('public.results.slug', $guideSlug) : url('/s/{school-slug}/results');
        $summaryUrl = $slugUrl . '/{exam-id}/summary';
    @endphp
    <div class="g-card">
        <div class="g-head"><i class="fas fa-link mr-2 text-teal"></i> Public Portal — URLs &amp; API</div>
        <div class="g-body">
            <p>The public result portal is <strong>school-scoped</strong> and <strong>off by default</strong>. Enable it per exam in <strong>Result Settings → "Enable public lookup"</strong>, then share the URL below. Students look up their own result with <strong>Admission No + Date of Birth</strong>.</p>

            <table class="g-table mb-3">
                <thead><tr><th>What</th><th>URL</th></tr></thead>
                <tbody>
                    <tr>
                        <td><strong>Results page</strong><br><small class="text-muted">slug form — embed / share</small></td>
                        <td>
                            <code style="background:#f1f5f9;padding:2px 7px;border-radius:5px;font-size:0.82rem;">{{ $slugUrl }}</code>
                            @if($guideSlug)<a href="{{ $slugUrl }}" target="_blank" class="ml-2"><i class="fas fa-external-link-alt"></i> open</a>@endif
                        </td>
                    </tr>
                    <tr>
                        <td><strong>Results page</strong><br><small class="text-muted">on your custom domain</small></td>
                        <td><code style="background:#f1f5f9;padding:2px 7px;border-radius:5px;font-size:0.82rem;">https://your-school-domain/results</code></td>
                    </tr>
                    <tr>
                        <td><strong>Statistics page</strong><br><small class="text-muted">pass %, toppers (if enabled)</small></td>
                        <td><code style="background:#f1f5f9;padding:2px 7px;border-radius:5px;font-size:0.82rem;">{{ $summaryUrl }}</code></td>
                    </tr>
                </tbody>
            </table>

            <div class="g-head" style="border:0;padding:0 0 8px;font-size:0.95rem;"><i class="fas fa-code mr-2 text-teal"></i> Internal staff API <small class="text-muted" style="font-weight:400;">(token auth — staff app)</small></div>
            <table class="g-table mb-3">
                <thead><tr><th>Endpoint</th><th>Returns</th></tr></thead>
                <tbody>
                    <tr>
                        <td><code style="background:#f1f5f9;padding:2px 7px;border-radius:5px;font-size:0.8rem;">GET /api/v1/staff/exam-results/class</code><br><small class="text-muted">?exam_id=&amp;class_id=&amp;section_id=&amp;rank_by=total|weighted</small></td>
                        <td>@term('class') summary, division spread, {{ term('subject', lower: true) }} averages, merit list &amp; per-student rows.</td>
                    </tr>
                    <tr>
                        <td><code style="background:#f1f5f9;padding:2px 7px;border-radius:5px;font-size:0.8rem;">GET /api/v1/staff/exam-results/student</code><br><small class="text-muted">?exam_id=&amp;student_id=</small></td>
                        <td>One student's full result snapshot (subjects, totals, grade, rank).</td>
                    </tr>
                </tbody>
            </table>

            <div class="g-head" style="border:0;padding:0 0 8px;font-size:0.95rem;"><i class="fas fa-mobile-alt mr-2 text-teal"></i> Public lookup (no login)</div>
            <table class="g-table">
                <thead><tr><th>Endpoint</th><th>Body / behaviour</th></tr></thead>
                <tbody>
                    <tr>
                        <td><code style="background:#f1f5f9;padding:2px 7px;border-radius:5px;font-size:0.8rem;">POST /s/{slug}/results/lookup</code><br><small class="text-muted">(or /results/lookup on custom domain)</small></td>
                        <td><code style="font-size:0.8rem;">exam_id, admission_no, dob</code> → result page. Two-factor, rate-limited, and returns a uniform "not found" for any failure (no enumeration).</td>
                    </tr>
                </tbody>
            </table>

            <div class="g-note mt-3">
                <strong><i class="fas fa-shield-alt mr-1"></i> Privacy:</strong>
                Every query is scoped to your school only. Withheld, on-hold and fee-locked results — and any exam not opted in — never appear on the public portal. A public toppers list shows only when you enable it for that exam.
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
                        <tr><td><strong>Dashboard</strong></td><td>Exam counts, marks-entry progress, schedule trend, pass/fail and attendance charts.</td></tr>
                        <tr><td><strong>Manage Exams</strong></td><td>Create exams; per row: print admit cards, <em>Card Settings</em>, <em>Result Settings</em>.</td></tr>
                        <tr><td><strong>Card Settings</strong></td><td>Admit card release, availability window, fee lock, instructions &amp; signatories (per exam).</td></tr>
                        <tr><td><strong>Exam Types / Manage Grades</strong></td><td>Assessment components (Theory, Practical…) and score-to-grade ranges.</td></tr>
                        <tr><td><strong>Schedule &amp; Marks Setup</strong></td><td>Set paper dates/times and mark distributions.</td></tr>
                        <tr><td><strong>Enter Marks</strong></td><td>Record marks &amp; attendance; <em>Submit</em>, <em>Finalise &amp; Lock</em>, <em>Unlock</em>.</td></tr>
                        <tr><td><strong>Cocurricular Grades / Teacher Remarks</strong></td><td>Non-academic grading and per-student remarks for report cards.</td></tr>
                        <tr><td><strong>Report Card Setups</strong></td><td>Design report card layouts; publishing freezes the result snapshot.</td></tr>
                        <tr><td><strong>Generate / Upload Marksheet</strong></td><td>Produce marksheets singly or in bulk, or upload external PDFs.</td></tr>
                        <tr><td><strong>Result Settings</strong></td><td>Withhold / schedule release, fee lock, per-student holds, public-portal toggles, recompute.</td></tr>
                        <tr><td><strong>Result Analytics</strong></td><td>@term('class') pass %, division spread, {{ term('subject', lower: true) }} averages, merit list &amp; rank-sheet PDF.</td></tr>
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
                        <tr><td>exam.dashboard.view</td><td>Dashboard &amp; guide</td></tr>
                        <tr><td>exam.setup.manage</td><td>Exams, types, grades, cocurricular, admit cards</td></tr>
                        <tr><td>exam.schedule.manage</td><td>Schedule &amp; mark distribution setup</td></tr>
                        <tr><td>exam.marks.entry</td><td>Enter marks, cocurricular grades, remarks, submit</td></tr>
                        <tr><td>exam.marks.lock</td><td>Finalise / lock &amp; unlock marks</td></tr>
                        <tr><td>exam.admit_card.manage</td><td>Admit card settings &amp; per-student holds</td></tr>
                        <tr><td>exam.admit_card.override</td><td>Issue admit cards despite a soft fee lock</td></tr>
                        <tr><td>exam.marksheet.generate</td><td>Report card setups, generate marksheets, analytics</td></tr>
                        <tr><td>exam.result.publish</td><td>Result settings: release, withhold, holds, recompute</td></tr>
                        <tr><td>exam.result.public</td><td>Enable the public result portal</td></tr>
                        <tr><td>exam.marksheet.upload</td><td>Upload &amp; manage external marksheets</td></tr>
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
