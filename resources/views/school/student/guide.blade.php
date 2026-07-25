@extends('adminlte::page')

@section('title', 'Student Information — Module Guide')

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
@include('school.student.partials.header', ['activeTab' => 'guide'])

<div class="pt-2 pb-4">
    <div class="g-card">
        <div class="g-body">
            <h4 style="font-weight:800; color:#0f172a;">How the Student Information module works</h4>
            <p class="mb-0 text-muted">This module covers a student's <strong>entire lifecycle</strong> at your school — from admission and enrollment, through daily attendance and behavior tracking, to categories, houses, and health records. It follows <strong>four stages</strong>. Every record is private to your school, and every change to a student record is captured in an audit trail.</p>
        </div>
    </div>

    {{-- The big picture --}}
    <div class="g-card">
        <div class="g-head"><i class="fas fa-project-diagram mr-2 text-teal"></i> The big picture</div>
        <div class="g-body">
            <div class="g-flow">
                <div class="g-step"><div class="ic g-bg-teal"><i class="fas fa-user-plus"></i></div><div class="t">Admit &amp; Enroll</div><div class="d">Student admission, class assignment</div></div>
                <div class="g-arrow"><i class="fas fa-arrow-right"></i></div>
                <div class="g-step"><div class="ic g-bg-sky"><i class="fas fa-clipboard-check"></i></div><div class="t">Track Attendance</div><div class="d">Daily presence tracking</div></div>
                <div class="g-arrow"><i class="fas fa-arrow-right"></i></div>
                <div class="g-step"><div class="ic g-bg-amber"><i class="fas fa-user-shield"></i></div><div class="t">Behavior &amp; Health</div><div class="d">Records &amp; well-being</div></div>
                <div class="g-arrow"><i class="fas fa-arrow-right"></i></div>
                <div class="g-step"><div class="ic g-bg-indigo"><i class="fas fa-tags"></i></div><div class="t">Organize</div><div class="d">Categories, houses, bulk ops</div></div>
            </div>
        </div>
    </div>

    {{-- Stage 1 --}}
    <div class="g-card">
        <div class="g-head"><span class="num">1</span> Admission &amp; Enrollment</div>
        <div class="g-body">
            <p>Add students one-by-one or via bulk upload. Each student is assigned to a class and section for the current academic session.</p>
            <div class="g-flow mb-3">
                <div class="g-step"><div class="ic g-bg-teal"><i class="fas fa-user-plus"></i></div><div class="t">Add Student</div><div class="d">full admission form</div></div>
                <div class="g-arrow"><i class="fas fa-arrow-right"></i></div>
                <div class="g-step"><div class="ic g-bg-sky"><i class="fas fa-chalkboard-teacher"></i></div><div class="t">Assign @term('class')</div><div class="d">{{ term('class', lower: true) }} &amp; {{ term('section', lower: true) }}</div></div>
                <div class="g-arrow"><i class="fas fa-arrow-right"></i></div>
                <div class="g-step"><div class="ic g-bg-slate"><i class="fas fa-key"></i></div><div class="t">Login Credentials</div><div class="d">send via email/SMS</div></div>
                <div class="g-arrow"><i class="fas fa-arrow-right"></i></div>
                <div class="g-step"><div class="ic g-bg-indigo"><i class="fas fa-upload"></i></div><div class="t">Bulk Upload</div><div class="d">CSV import</div></div>
            </div>
            <ul class="mb-0">
                <li><strong>Complete record:</strong> the student's tabbed editor captures personal details, parent/guardian info, previous school, bank details, documents, and health records.</li>
                <li><strong>Login &amp; credentials:</strong> adding a student creates their user account; use <strong>Send Credentials</strong> (email / SMS / WhatsApp) from the profile.</li>
                <li><strong>Bulk import</strong> is available from the Student List for onboarding many students at once.</li>
                <li><strong>Audit Trail:</strong> every edit to a student record is logged (who, what, when) on the profile's Audit Trail tab.</li>
            </ul>
        </div>
    </div>

    {{-- Stage 2 --}}
    <div class="g-card">
        <div class="g-head"><span class="num">2</span> Attendance Tracking</div>
        <div class="g-body">
            <p>Track daily student attendance by class/section. Attendance data feeds into reports and can be exported for analysis.</p>
            <div class="g-flow mb-3">
                <div class="g-step"><div class="ic g-bg-sky"><i class="fas fa-chalkboard-teacher"></i></div><div class="t">Select @term('class')</div><div class="d">pick {{ term('class', lower: true) }} &amp; {{ term('section', lower: true) }}</div></div>
                <div class="g-arrow"><i class="fas fa-arrow-right"></i></div>
                <div class="g-step"><div class="ic g-bg-emerald"><i class="fas fa-clipboard-check"></i></div><div class="t">Mark Attendance</div><div class="d">present / absent / late</div></div>
                <div class="g-arrow"><i class="fas fa-arrow-right"></i></div>
                <div class="g-step"><div class="ic g-bg-amber"><i class="fas fa-chart-bar"></i></div><div class="t">View Reports</div><div class="d">daily / monthly</div></div>
                <div class="g-arrow"><i class="fas fa-arrow-right"></i></div>
                <div class="g-step"><div class="ic g-bg-indigo"><i class="fas fa-file-export"></i></div><div class="t">Export</div><div class="d">bulk download</div></div>
            </div>
            <ul class="mb-0">
                <li><strong>Biometric integration</strong> is supported for automated check-in/check-out.</li>
                <li>Attendance supports manual marking and bulk upload via CSV.</li>
            </ul>
        </div>
    </div>

    {{-- Stage 3 --}}
    <div class="g-card">
        <div class="g-head"><span class="num">3</span> Behavior &amp; Health Records</div>
        <div class="g-body">
            <p>Record <strong>positive</strong> and <strong>negative</strong> behavior incidents. Track student health profiles, checkups, and vaccinations.</p>
            <div class="g-flow mb-3">
                <div class="g-step"><div class="ic g-bg-emerald"><i class="fas fa-thumbs-up"></i></div><div class="t">Positive Record</div><div class="d">awards &amp; recognition</div></div>
                <div class="g-arrow"><i class="fas fa-arrow-right"></i></div>
                <div class="g-step"><div class="ic g-bg-rose"><i class="fas fa-exclamation-triangle"></i></div><div class="t">Negative Record</div><div class="d">incidents &amp; actions</div></div>
                <div class="g-arrow"><i class="fas fa-arrow-right"></i></div>
                <div class="g-step"><div class="ic g-bg-sky"><i class="fas fa-heartbeat"></i></div><div class="t">Health Profile</div><div class="d">allergies, conditions</div></div>
                <div class="g-arrow"><i class="fas fa-arrow-right"></i></div>
                <div class="g-step"><div class="ic g-bg-teal"><i class="fas fa-syringe"></i></div><div class="t">Vaccinations</div><div class="d">track immunizations</div></div>
            </div>
            <ul class="mb-0">
                <li>Behavior records include the staff member who recorded the incident and the action taken.</li>
                <li>Health records track checkups with BMI, vision, dental, and vaccination history.</li>
            </ul>
        </div>
    </div>

    {{-- Stage 4 --}}
    <div class="g-card">
        <div class="g-head"><span class="num">4</span> Organization — Categories, Houses &amp; Bulk Ops</div>
        <div class="g-body">
            <p><strong>Student Categories</strong> classify students (e.g., General, OBC, SC/ST) for reporting. <strong>Student Houses</strong> group students for competitions and activities.</p>
            <div class="g-flow">
                <div class="g-step"><div class="ic g-bg-indigo"><i class="fas fa-tags"></i></div><div class="t">Categories</div><div class="d">classification groups</div></div>
                <div class="g-arrow"><i class="fas fa-arrow-right"></i></div>
                <div class="g-step"><div class="ic g-bg-amber"><i class="fas fa-home"></i></div><div class="t">Houses</div><div class="d">activity groups</div></div>
                <div class="g-arrow"><i class="fas fa-arrow-right"></i></div>
                <div class="g-step"><div class="ic g-bg-sky"><i class="fas fa-camera"></i></div><div class="t">Bulk Photos</div><div class="d">ZIP upload</div></div>
                <div class="g-arrow"><i class="fas fa-arrow-right"></i></div>
                <div class="g-step"><div class="ic g-bg-rose"><i class="fas fa-user-slash"></i></div><div class="t">Disable Students</div><div class="d">mark inactive</div></div>
            </div>
            <div class="g-note mt-3">
                <strong><i class="fas fa-info-circle mr-1"></i> Tip:</strong>
                Disabling a student preserves all their historical records (attendance, fees, behavior) but removes them from active lists. They can be re-enabled at any time from the Disabled Students page.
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
                        <tr><td><strong>Dashboard</strong></td><td>Total students, attendance snapshot, new admissions, behavior summary, charts, birthdays.</td></tr>
                        <tr><td><strong>Student Admission</strong></td><td>Add a new student with full admission form.</td></tr>
                        <tr><td><strong>Student List</strong></td><td>View, search, edit, delete students. Bulk edit &amp; bulk delete.</td></tr>
                        <tr><td><strong>Student Attendance</strong></td><td>Mark daily attendance by class/section.</td></tr>
                        <tr><td><strong>Behavior Records</strong></td><td>Log positive/negative behavior incidents.</td></tr>
                        <tr><td><strong>Student Houses</strong></td><td>Manage house groups for activities &amp; competitions.</td></tr>
                        <tr><td><strong>Student Categories</strong></td><td>Manage classification categories (General, OBC, etc.).</td></tr>
                        <tr><td><strong>Disabled Students</strong></td><td>View &amp; manage disabled (inactive) students.</td></tr>
                        <tr><td><strong>Bulk Upload / Photos</strong></td><td>Import students via CSV, upload photos via ZIP.</td></tr>
                        <tr><td><strong>Health Records</strong></td><td>Student health profiles, checkups, and vaccinations.</td></tr>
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
                        <tr><td>student.dashboard.view</td><td>Dashboard &amp; guide</td></tr>
                        <tr><td>student.manage</td><td>Add/edit/delete students, houses, bulk ops</td></tr>
                        <tr><td>student.attendance.manage</td><td>Mark &amp; view attendance</td></tr>
                        <tr><td>student.behavior.manage</td><td>Behavior records</td></tr>
                        <tr><td>student.category.manage</td><td>Student categories</td></tr>
                        <tr><td>student.disable.manage</td><td>Disable / re-enable students</td></tr>
                        <tr><td>student.profile.delete</td><td>Permanently delete student</td></tr>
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
