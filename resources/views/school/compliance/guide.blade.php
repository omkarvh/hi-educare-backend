@extends('adminlte::page')

@section('title', 'Why Compliance & Governance')

@section('content')
    @include('school.compliance._styles')
    @include('school.partials._alerts')

    @push('css')
    <style>
        .cmp-hero { background: var(--tpl-grad); color:#fff; border-radius: var(--tpl-radius); padding: 1.75rem 1.9rem; }
        .cmp-hero h2 { font-weight: 800; letter-spacing:-.02em; }
        .cmp-hero .btn-light { font-weight:600; }
        .cmp-pain { display:flex; gap:.75rem; align-items:flex-start; }
        .cmp-pain .tpl-ico { flex:0 0 40px; width:40px; height:40px; }
        .cmp-vs th, .cmp-vs td { vertical-align: middle; }
        .cmp-vs .col-excel { background: var(--tpl-red-soft); }
        .cmp-vs .col-mod   { background: var(--tpl-green-soft); }
        .cmp-yes { color: var(--tpl-green); font-weight:700; }
        .cmp-no  { color: var(--tpl-red); font-weight:700; }
        /* step flow */
        .cmp-flow { display:flex; flex-wrap:wrap; gap:.6rem; counter-reset: step; }
        .cmp-step { flex:1 1 150px; background:#fff; border:1px solid var(--tpl-border); border-radius: var(--tpl-radius); padding: .9rem; position:relative; }
        .cmp-step-n { width:28px;height:28px;border-radius:50%;background:var(--tpl-primary);color:#fff;display:flex;align-items:center;justify-content:center;font-weight:700;font-size:13px;margin-bottom:.5rem; }
        .cmp-step h6 { font-weight:700; margin-bottom:.15rem; font-size:.92rem; }
        .cmp-step p { font-size:12px; color:var(--tpl-text-3); margin:0; }
        .cmp-scn { border-radius: var(--tpl-radius); padding: 1.1rem 1.2rem; height:100%; }
        .cmp-scn.bad  { background: var(--tpl-red-soft);   border:1px solid #fecaca; }
        .cmp-scn.good { background: var(--tpl-green-soft); border:1px solid #a7f3d0; }
        .cmp-scn ul { padding-left:1.1rem; margin:0; }
        .cmp-scn li { margin-bottom:.35rem; font-size:13.5px; }
    </style>
    @endpush

    <div class="d-flex flex-wrap align-items-center justify-content-between tpl-page-head">
        <div>
            <h3 class="mb-0"><i class="fas fa-shield-alt mr-2" style="color:var(--tpl-primary)"></i>Why Compliance &amp; Governance?</h3>
            <small class="text-muted">What this module does, and why it beats keeping compliance in spreadsheets.</small>
        </div>
        <div class="tpl-head-actions">
            <a href="{{ route('school.compliance.dashboard') }}" class="btn tpl-btn-ghost"><i class="fas fa-arrow-left mr-1"></i> Back</a>
        </div>
    </div>

    {{-- HERO --}}
    <div class="cmp-hero mb-4">
        <div class="row align-items-center">
            <div class="col-md-8">
                <h2 class="mb-2">Turn scattered records into an inspection-ready school.</h2>
                <p class="mb-0" style="opacity:.92;max-width:60ch;">
                    UDISE+, CBSE affiliation, APAAR, fire &amp; building safety, staff service books — the data that
                    decides whether your school passes an inspection or a government submission. This module keeps it
                    complete, correct, and always ready — not buried in a folder of spreadsheets.
                </p>
            </div>
            <div class="col-md-4 text-md-right mt-3 mt-md-0">
                @if($hasPacks)
                    <a href="{{ route('school.compliance.dashboard') }}" class="btn btn-light btn-lg"><i class="fas fa-tachometer-alt mr-1"></i> Open Dashboard</a>
                @else
                    <a href="{{ route('school.compliance.packs.index') }}" class="btn btn-light btn-lg"><i class="fas fa-box-open mr-1"></i> Install a Pack</a>
                @endif
            </div>
        </div>
    </div>

    {{-- THE PROBLEM --}}
    <div class="tpl-card no-hover mb-4">
        <div class="tpl-card-head"><h5 class="tpl-card-title"><i class="fas fa-exclamation-triangle"></i> The problem every school faces</h5></div>
        <div class="tpl-card-body">
            <div class="row">
                @foreach([
                    ['fa-file-signature','UDISE+ every year','Hundreds of student & teacher fields, validated, in the government\'s format — or the submission bounces.'],
                    ['fa-fire-extinguisher','Documents that expire','Fire NOC, building safety, affiliation, sanitation. Miss one renewal and an inspection can shut you down.'],
                    ['fa-id-card','New mandates like APAAR','Fields the ERP never had — added ad-hoc, then lost across spreadsheets.'],
                    ['fa-user-shield','Inspections & audits','A committee asks "show me" — and records are in five people\'s laptops.'],
                ] as [$ic,$t,$d])
                    <div class="col-md-6 mb-3">
                        <div class="cmp-pain">
                            <span class="tpl-ico is-amber"><i class="fas {{ $ic }}"></i></span>
                            <div><strong>{{ $t }}</strong><div class="tpl-card-meta">{{ $d }}</div></div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    {{-- EXCEL VS MODULE --}}
    <div class="tpl-card no-hover mb-4">
        <div class="tpl-card-head"><h5 class="tpl-card-title"><i class="fas fa-balance-scale"></i> "Why not just use Excel?"</h5></div>
        <div class="table-responsive">
            <table class="table tpl-table cmp-vs mb-0">
                <thead>
                    <tr>
                        <th style="width:34%">What you actually need</th>
                        <th class="col-excel text-center" style="width:33%"><i class="fas fa-file-excel mr-1"></i>Export Hub + Excel</th>
                        <th class="col-mod text-center" style="width:33%"><i class="fas fa-shield-alt mr-1"></i>Compliance Module</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach([
                        ['Add missing fields (APAAR, CWSN, TET)','Typed into Excel — lives outside the ERP; TC, reports & apps never see it','Captured once, at source, reused everywhere'],
                        ['Catch bad data across 500 students','Eyeball each row manually','Aadhaar checksum, duplicate PEN, DOB/age & IFSC flagged in one click'],
                        ['Know when a document expires','Excel won\'t warn you','Expiry tracking + reminders + calendar'],
                        ['"Are we UDISE-ready?"','No idea until you finish','Live readiness score + exactly what\'s missing'],
                        ['Store the actual Fire NOC / affiliation PDF','A spreadsheet can\'t','Private document vault with verification'],
                        ['Government format changes next year','Rebuild your template','Packs update — you don\'t'],
                        ['Who filled / verified what','Untracked','Audit trail + verified-by'],
                        ['Do it again next cycle','Start over, manually','Continuous — it stays current'],
                    ] as [$need,$excel,$mod])
                        <tr>
                            <td><strong>{{ $need }}</strong></td>
                            <td class="col-excel"><span class="cmp-no"><i class="fas fa-times mr-1"></i></span>{{ $excel }}</td>
                            <td class="col-mod"><span class="cmp-yes"><i class="fas fa-check mr-1"></i></span>{{ $mod }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="tpl-card-body">
            <div class="tpl-banner mb-0"><i class="fas fa-lightbulb mr-1"></i>
                <strong>In one line:</strong> Excel is a photograph taken once; this module is a live system that
                <strong>validates, reminds, scores, and stores</strong> — so nothing silently rots between inspections.
            </div>
        </div>
    </div>

    {{-- WHAT IT DOES (pillars) --}}
    <div class="tpl-card no-hover mb-4">
        <div class="tpl-card-head"><h5 class="tpl-card-title"><i class="fas fa-layer-group"></i> What this module gives you</h5></div>
        <div class="tpl-card-body">
            <div class="tpl-grid-cards">
                @foreach([
                    ['fa-box-open','is-blue','Compliance Packs','One-click India–CBSE / State, Kenya–CBC or Generic. Installs the right fields, documents, checks & reports — nothing hard-coded.'],
                    ['fa-school','is-green','School Profile','UDISE / SARAS / OASIS / SQAAF institutional data in one structured place.'],
                    ['fa-folder-open','is-amber','Document Vault','Statutory PDFs with issue/expiry dates, verification and renewal reminders.'],
                    ['fa-user-check','is-violet','Data Records','Capture APAAR, CWSN, TET & more per student/staff, with a completeness bar.'],
                    ['fa-check-double','is-blue','Data Validator','Deterministic checks (Aadhaar Verhoeff, duplicate PEN, DOB/age, IFSC) before you file.'],
                    ['fa-file-export','is-green','Government Reports','Validated UDISE+ exports — blocked if errors, so you never submit bad data.'],
                    ['fa-clipboard-list','is-amber','Inspections','Affiliation-renewal & annual-inspection checklists with progress tracking.'],
                    ['fa-tachometer-alt','is-violet','Readiness Score','"You\'re X% UDISE ready" + a risk view management can read at a glance.'],
                ] as [$ic,$tone,$t,$d])
                    <div class="tpl-card no-hover"><div class="tpl-card-body">
                        <div class="d-flex align-items-center mb-2"><span class="tpl-ico {{ $tone }} mr-2"><i class="fas {{ $ic }}"></i></span><strong>{{ $t }}</strong></div>
                        <div class="tpl-card-meta">{{ $d }}</div>
                    </div></div>
                @endforeach
            </div>
        </div>
    </div>

    {{-- HOW IT WORKS --}}
    <div class="tpl-card no-hover mb-4">
        <div class="tpl-card-head"><h5 class="tpl-card-title"><i class="fas fa-project-diagram"></i> How it works — 6 steps</h5></div>
        <div class="tpl-card-body">
            <div class="cmp-flow">
                @foreach([
                    ['Install a pack','Pick your country/board. Fields & rules light up.'],
                    ['Fill the profile','UDISE code, board, infrastructure, affiliation.'],
                    ['Capture data','APAAR, CWSN, TET on students & staff.'],
                    ['Upload documents','Fire NOC, affiliation, PAN — with expiry dates.'],
                    ['Validate','One click flags every error to fix.'],
                    ['Score & export','See readiness, download the government report.'],
                ] as $i => [$t,$d])
                    <div class="cmp-step">
                        <div class="cmp-step-n">{{ $i + 1 }}</div>
                        <h6>{{ $t }}</h6>
                        <p>{{ $d }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    {{-- WORKED EXAMPLE --}}
    <div class="tpl-card no-hover mb-4">
        <div class="tpl-card-head"><h5 class="tpl-card-title"><i class="fas fa-flask"></i> Example: filing UDISE+ for 500 students</h5></div>
        <div class="tpl-card-body">
            <div class="row">
                <div class="col-md-6 mb-3">
                    <div class="cmp-scn bad">
                        <div class="mb-2"><span class="tpl-chip is-red"><i class="fas fa-file-excel mr-1"></i>The Excel way</span></div>
                        <ul>
                            <li>Export students, open in Excel, hand-type APAAR/CWSN for every child.</li>
                            <li>Scan 500 rows by eye for wrong Aadhaar, duplicate PEN, impossible ages — miss some.</li>
                            <li>Reformat columns to the UDISE layout by hand.</li>
                            <li>Submission bounces on errors → repeat.</li>
                            <li>Fire NOC quietly expired last month — nobody noticed.</li>
                            <li>Next year: <strong>start over.</strong></li>
                        </ul>
                    </div>
                </div>
                <div class="col-md-6 mb-3">
                    <div class="cmp-scn good">
                        <div class="mb-2"><span class="tpl-chip is-green"><i class="fas fa-shield-alt mr-1"></i>The module way</span></div>
                        <ul>
                            <li>Data was captured at admission — completeness bar shows the gaps.</li>
                            <li>Click <strong>Run validation</strong> → every bad row listed with a fix link.</li>
                            <li>Fix the flagged handful; readiness climbs to green.</li>
                            <li>Click <strong>Download UDISE+ Student</strong> → validated, correctly shaped.</li>
                            <li>Fire NOC expiry reminded you 30 days ago; it's renewed.</li>
                            <li>Next year: <strong>it's already current.</strong></li>
                        </ul>
                    </div>
                </div>
            </div>
            <p class="tpl-card-meta mb-0"><i class="fas fa-info-circle mr-1"></i>The saving isn't a few columns — it's the hours per cycle and the inspection you don't fail.</p>
        </div>
    </div>

    {{-- HONEST NOTE + CTA --}}
    <div class="tpl-card no-hover mb-4">
        <div class="tpl-card-body">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <strong>When is Excel actually fine?</strong>
                    <div class="tpl-card-meta">A very small school with one diligent admin and no expiring licences can cope with spreadsheets. The value of this module grows with your student count, staff turnover, and how much an inspection failure would cost you — which is why it's an optional, plan-gated add-on, not forced on every school.</div>
                </div>
                <div class="col-md-4 text-md-right mt-3 mt-md-0">
                    @if($hasPacks)
                        <a href="{{ route('school.compliance.validator.index') }}" class="btn tpl-btn-primary"><i class="fas fa-check-double mr-1"></i> Run a validation</a>
                    @else
                        <a href="{{ route('school.compliance.packs.index') }}" class="btn tpl-btn-primary"><i class="fas fa-box-open mr-1"></i> Install a pack ({{ $availableCount }} available)</a>
                    @endif
                </div>
            </div>
        </div>
    </div>
@stop
