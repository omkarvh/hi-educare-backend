@extends('adminlte::page')

@section('title', 'Human Resource — Module Guide')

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
@include('school.human-resource.partials.header', ['activeTab' => 'guide'])

<div class="pt-2 pb-4">
    <div class="g-card">
        <div class="g-body">
            <h4 style="font-weight:800; color:var(--tpl-text);">How the Human Resource module works</h4>
            <p class="mb-0 text-muted">This module covers an employee's <strong>entire lifecycle</strong> at your school — from setup and hiring, through day-to-day attendance and leave, to payroll, and finally growth (appraisals &amp; promotions). It follows <strong>four stages</strong>. Every record is private to your school, and every change to a staff record is captured in an audit trail.</p>
        </div>
    </div>

    {{-- The big picture --}}
    <div class="g-card">
        <div class="g-head"><i class="fas fa-project-diagram mr-2 text-indigo"></i> The big picture</div>
        <div class="g-body">
            <div class="g-flow">
                <div class="g-step"><div class="ic g-bg-indigo"><i class="fas fa-sitemap"></i></div><div class="t">Setup &amp; Hire</div><div class="d">Departments, roles, add staff</div></div>
                <div class="g-arrow"><i class="fas fa-arrow-right"></i></div>
                <div class="g-step"><div class="ic g-bg-sky"><i class="fas fa-clipboard-check"></i></div><div class="t">Attendance &amp; Leave</div><div class="d">Daily tracking, time off</div></div>
                <div class="g-arrow"><i class="fas fa-arrow-right"></i></div>
                <div class="g-step"><div class="ic g-bg-emerald"><i class="fas fa-file-invoice-dollar"></i></div><div class="t">Payroll</div><div class="d">Salary, payslips, loans</div></div>
                <div class="g-arrow"><i class="fas fa-arrow-right"></i></div>
                <div class="g-step"><div class="ic g-bg-amber"><i class="fas fa-arrow-trend-up"></i></div><div class="t">Growth</div><div class="d">Appraisals &amp; promotions</div></div>
            </div>
        </div>
    </div>

    {{-- Stage 1 --}}
    <div class="g-card">
        <div class="g-head"><span class="num">1</span> Setup &amp; Onboarding</div>
        <div class="g-body">
            <p>First define your structure, then add people. <strong>Departments</strong> and <strong>Designations</strong> are reusable lists used across staff records and promotions.</p>
            <div class="g-flow mb-3">
                <div class="g-step"><div class="ic g-bg-slate"><i class="fas fa-sitemap"></i></div><div class="t">Departments</div></div>
                <div class="g-arrow"><i class="fas fa-arrow-right"></i></div>
                <div class="g-step"><div class="ic g-bg-slate"><i class="fas fa-id-badge"></i></div><div class="t">Designations</div></div>
                <div class="g-arrow"><i class="fas fa-arrow-right"></i></div>
                <div class="g-step"><div class="ic g-bg-sky"><i class="fas fa-user-plus"></i></div><div class="t">Add Staff</div><div class="d">full record + login</div></div>
                <div class="g-arrow"><i class="fas fa-arrow-right"></i></div>
                <div class="g-step"><div class="ic g-bg-indigo"><i class="fas fa-id-card"></i></div><div class="t">ID Cards / Credentials</div></div>
            </div>
            <ul class="mb-0">
                <li><strong>Complete record:</strong> a staff member's tabbed editor captures employment (type, reporting manager, confirmation), personal &amp; emergency details, statutory IDs (PAN/Aadhaar/PF/ESI/UAN) and bank details.</li>
                <li><strong>Login &amp; credentials:</strong> adding staff creates their user account; use <strong>Send Credentials</strong> (email / SMS / WhatsApp) from the profile.</li>
                <li><strong>Bulk import</strong> is available from the Staff Directory for onboarding many people at once.</li>
                <li><strong>Audit Trail:</strong> every edit to a staff record is logged (who, what, when) on the profile's Audit Trail tab.</li>
            </ul>
        </div>
    </div>

    {{-- Stage 2 --}}
    <div class="g-card">
        <div class="g-head"><span class="num">2</span> Attendance &amp; Leave</div>
        <div class="g-body">
            <p>Track who's in, and manage time off. Attendance feeds payroll (loss-of-pay days); approved leave is excluded from deductions.</p>
            <div class="g-flow mb-3">
                <div class="g-step"><div class="ic g-bg-sky"><i class="fas fa-clipboard-check"></i></div><div class="t">Mark Attendance</div><div class="d">daily / monthly / biometric</div></div>
                <div class="g-arrow"><i class="fas fa-arrow-right"></i></div>
                <div class="g-step"><div class="ic g-bg-slate"><i class="fas fa-list-ul"></i></div><div class="t">Leave Types</div><div class="d">define allowances</div></div>
                <div class="g-arrow"><i class="fas fa-arrow-right"></i></div>
                <div class="g-step"><div class="ic g-bg-amber"><i class="fas fa-plane-departure"></i></div><div class="t">Apply Leave</div><div class="d">staff request</div></div>
                <div class="g-arrow"><i class="fas fa-arrow-right"></i></div>
                <div class="g-step"><div class="ic g-bg-emerald"><i class="fas fa-check-double"></i></div><div class="t">Approve Leave</div><div class="d">admin / HOD decision</div></div>
            </div>
            <ul class="mb-0">
                <li><strong>Weekly-offs &amp; holidays</strong> are configured under <strong>Settings</strong> and define working days for payroll.</li>
                <li>Attendance supports Daily, Monthly summary, per-member and hourly views.</li>
            </ul>
        </div>
    </div>

    {{-- Stage 3 --}}
    <div class="g-card">
        <div class="g-head"><span class="num">3</span> Payroll, Salary &amp; Loans</div>
        <div class="g-body">
            <p>Build a salary structure once, then run payroll each month. Loan EMIs and statutory deductions (PF/ESI/PT/TDS) are applied automatically.</p>
            <div class="g-flow mb-3">
                <div class="g-step"><div class="ic g-bg-slate"><i class="fas fa-layer-group"></i></div><div class="t">Salary Templates</div><div class="d">reusable packages</div></div>
                <div class="g-arrow"><i class="fas fa-arrow-right"></i></div>
                <div class="g-step"><div class="ic g-bg-sky"><i class="fas fa-wallet"></i></div><div class="t">Set Salary</div><div class="d">per staff structure</div></div>
                <div class="g-arrow"><i class="fas fa-arrow-right"></i></div>
                <div class="g-step"><div class="ic g-bg-emerald"><i class="fas fa-file-invoice-dollar"></i></div><div class="t">Generate Payroll</div><div class="d">monthly run</div></div>
                <div class="g-arrow"><i class="fas fa-arrow-right"></i></div>
                <div class="g-step"><div class="ic g-bg-indigo"><i class="fas fa-money-check-alt"></i></div><div class="t">Payslips</div><div class="d">view / pay / print</div></div>
            </div>
            <ul class="mb-0">
                <li><strong>Loans &amp; Advances:</strong> approved loans deduct a monthly EMI from payroll until the balance clears.</li>
                <li>Payroll uses attendance + weekly-offs to compute working days, then applies earnings, deductions and net pay.</li>
                <li>Once a payslip is <strong>paid</strong>, the staff record is protected from deletion.</li>
            </ul>
        </div>
    </div>

    {{-- Stage 4 --}}
    <div class="g-card">
        <div class="g-head"><span class="num">4</span> Growth — Appraisals &amp; Promotions</div>
        <div class="g-body">
            <p><strong>Appraisals</strong> measure performance against a weighted rubric; <strong>Promotions</strong> record changes in role, department or salary over time.</p>

            <p class="mb-1" style="font-weight:600; color:var(--tpl-text);">Appraisal flow</p>
            <div class="g-flow mb-3">
                <div class="g-step"><div class="ic g-bg-slate"><i class="fas fa-list-check"></i></div><div class="t">Criteria</div><div class="d">rubric + weights</div></div>
                <div class="g-arrow"><i class="fas fa-arrow-right"></i></div>
                <div class="g-step"><div class="ic g-bg-indigo"><i class="fas fa-calendar-check"></i></div><div class="t">Cycle</div><div class="d">review window</div></div>
                <div class="g-arrow"><i class="fas fa-arrow-right"></i></div>
                <div class="g-step"><div class="ic g-bg-sky"><i class="fas fa-bolt"></i></div><div class="t">Generate</div><div class="d">pick staff</div></div>
                <div class="g-arrow"><i class="fas fa-arrow-right"></i></div>
                <div class="g-step"><div class="ic g-bg-amber"><i class="fas fa-pen"></i></div><div class="t">Score &amp; Submit</div><div class="d">→ grade</div></div>
                <div class="g-arrow"><i class="fas fa-arrow-right"></i></div>
                <div class="g-step"><div class="ic g-bg-emerald"><i class="fas fa-check"></i></div><div class="t">Acknowledge</div><div class="d">employee</div></div>
            </div>

            <p class="mb-1" style="font-weight:600; color:var(--tpl-text);">Promotion flow</p>
            <div class="g-flow">
                <div class="g-step"><div class="ic g-bg-sky"><i class="fas fa-user"></i></div><div class="t">Open profile</div></div>
                <div class="g-arrow"><i class="fas fa-arrow-right"></i></div>
                <div class="g-step"><div class="ic g-bg-amber"><i class="fas fa-arrow-trend-up"></i></div><div class="t">Promote / Change Role</div><div class="d">new role/dept/salary</div></div>
                <div class="g-arrow"><i class="fas fa-arrow-right"></i></div>
                <div class="g-step"><div class="ic g-bg-emerald"><i class="fas fa-save"></i></div><div class="t">Record updates</div><div class="d">live record + salary</div></div>
                <div class="g-arrow"><i class="fas fa-arrow-right"></i></div>
                <div class="g-step"><div class="ic g-bg-indigo"><i class="fas fa-stream"></i></div><div class="t">Career timeline</div><div class="d">history preserved</div></div>
            </div>
            <div class="g-note mt-3">
                <strong><i class="fas fa-star-half-alt mr-1"></i> Scoring &amp; grades:</strong>
                each criterion is scored out of its max; the overall is a <strong>weighted percentage</strong> that maps to a grade band (A+ / A / B / C / D / E). A promotion updates the staff member's live designation, department and salary <em>and</em> keeps an append-only history entry — nothing is lost.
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
                        <tr><td><strong>Dashboard</strong></td><td>Headcount, pending leaves, on-leave today, loans, upcoming birthdays/anniversaries, recent activity.</td></tr>
                        <tr><td><strong>Staff Directory</strong></td><td>Add, edit (tabbed full record), view profiles, bulk import, send credentials.</td></tr>
                        <tr><td><strong>Attendance</strong></td><td>Mark and review staff attendance (daily / summary / member / hourly).</td></tr>
                        <tr><td><strong>Approve / Apply Leave</strong></td><td>Staff request leave; admins/HODs approve or reject.</td></tr>
                        <tr><td><strong>Leave Types</strong></td><td>Define leave categories and allowances.</td></tr>
                        <tr><td><strong>Set Salary / Salary Templates</strong></td><td>Per-staff salary structure and reusable packages.</td></tr>
                        <tr><td><strong>Payroll</strong></td><td>Generate monthly payroll, view &amp; pay payslips.</td></tr>
                        <tr><td><strong>Loans</strong></td><td>Staff loans &amp; advances with automatic EMI deduction.</td></tr>
                        <tr><td><strong>Appraisals / Cycles / Criteria</strong></td><td>Run performance reviews against a weighted rubric.</td></tr>
                        <tr><td><strong>Departments / Designations / ID Cards / Settings</strong></td><td>Structure lists, ID generation, weekly-offs &amp; payroll config.</td></tr>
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
                        <tr><td>hr.dashboard.view</td><td>Dashboard &amp; guide</td></tr>
                        <tr><td>hr.staff.view</td><td>View staff profiles</td></tr>
                        <tr><td>hr.staff.manage</td><td>Add/edit staff, ID cards, departments &amp; designations</td></tr>
                        <tr><td>hr.staff_attendance.manage</td><td>Mark attendance</td></tr>
                        <tr><td>hr.leave.apply</td><td>Apply for leave</td></tr>
                        <tr><td>hr.leave.approve</td><td>Approve leave &amp; manage leave types</td></tr>
                        <tr><td>hr.payroll.manage</td><td>Salary, templates, payroll, settings</td></tr>
                        <tr><td>hr.promotion.manage</td><td>Record promotions / employment changes</td></tr>
                        <tr><td>hr.appraisal.manage</td><td>Cycles, criteria, generate appraisals</td></tr>
                        <tr><td>hr.appraisal.review</td><td>Score &amp; submit appraisals</td></tr>
                        <tr><td>hr.appraisal.view</td><td>View own appraisal &amp; acknowledge</td></tr>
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
