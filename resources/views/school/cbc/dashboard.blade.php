@extends('adminlte::page')
@section('title', 'Competency-Based Curriculum Dashboard')

@push('css')
<style>
    /* ── Hero Banner ─────────────────────────────────────────────── */
    .cbc-hero {
        background: linear-gradient(135deg, #e8f0fe 0%, #d4e4f7 50%, #c5d8f0 100%);
        border-radius: 12px;
        padding: 32px 36px;
        color: #2c3e50;
        position: relative;
        overflow: hidden;
        margin-bottom: 24px;
        border: 1px solid #cdd9e8;
    }
    .cbc-hero::before {
        content: '';
        position: absolute;
        top: -40px;
        right: -40px;
        width: 200px;
        height: 200px;
        background: rgba(74,144,217,0.08);
        border-radius: 50%;
    }
    .cbc-hero::after {
        content: '';
        position: absolute;
        bottom: -60px;
        left: 30%;
        width: 300px;
        height: 300px;
        background: rgba(74,144,217,0.05);
        border-radius: 50%;
    }
    .cbc-hero h1 {
        font-size: 1.85rem;
        font-weight: 700;
        margin-bottom: 8px;
        color: #1a3a5c;
    }
    .cbc-hero p.lead {
        font-size: 1rem;
        color: #3d5a80;
        max-width: 720px;
        margin-bottom: 0;
    }

    /* ── Terminology Badges ──────────────────────────────────────── */
    .terminology-strip {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
        margin-top: 16px;
    }
    .term-badge {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 5px 14px;
        border-radius: 20px;
        font-size: 0.78rem;
        font-weight: 600;
        letter-spacing: 0.3px;
        background: rgba(255,255,255,0.65);
        backdrop-filter: blur(4px);
        border: 1px solid rgba(74,144,217,0.2);
        color: #2c3e50;
        cursor: pointer;
        transition: all 0.25s ease;
    }
    .term-badge:hover {
        background: rgba(255,255,255,0.95);
        border-color: #4a90d9;
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(74,144,217,0.2);
        color: #1a3a5c;
    }
    .term-badge:active {
        transform: translateY(0);
    }
    .term-badge .flag-icon {
        font-size: 1rem;
    }

    /* ── Workflow Cards ───────────────────────────────────────────── */
    .workflow-card {
        background: #fff;
        border-radius: 10px;
        border: 1px solid #e9ecef;
        padding: 24px 20px;
        text-align: center;
        transition: all 0.3s ease;
        height: 100%;
        position: relative;
    }
    .workflow-card:hover {
        transform: translateY(-4px);
        box-shadow: 0 8px 25px rgba(0,0,0,0.08);
        border-color: transparent;
    }
    .workflow-card .step-number {
        position: absolute;
        top: 12px;
        left: 14px;
        font-size: 0.7rem;
        font-weight: 700;
        color: #adb5bd;
        text-transform: uppercase;
        letter-spacing: 1px;
    }
    .workflow-card .icon-circle {
        width: 56px;
        height: 56px;
        border-radius: 50%;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 1.4rem;
        margin-bottom: 14px;
    }
    .workflow-card h5 {
        font-size: 0.95rem;
        font-weight: 700;
        color: #2c3e50;
        margin-bottom: 8px;
    }
    .workflow-card p {
        font-size: 0.82rem;
        color: #6c757d;
        margin-bottom: 14px;
        line-height: 1.5;
    }
    .workflow-card .btn {
        font-size: 0.8rem;
        padding: 6px 18px;
        border-radius: 20px;
        font-weight: 600;
    }

    .icon-blue { background: #e3f2fd; color: #1565c0; }
    .icon-teal { background: #e0f2f1; color: #00897b; }
    .icon-green { background: #e8f5e9; color: #2e7d32; }
    .icon-amber { background: #fff8e1; color: #f57f17; }
    .icon-purple { background: #f3e5f5; color: #7b1fa2; }
    .icon-indigo { background: #e8eaf6; color: #283593; }

    /* ── Connector Arrow ─────────────────────────────────────────── */
    .workflow-row .col-connector {
        display: flex;
        align-items: center;
        justify-content: center;
        flex: 0 0 30px;
        max-width: 30px;
        padding: 0;
    }
    .connector-arrow {
        color: #ced4da;
        font-size: 1.2rem;
    }

    /* ── About Section ───────────────────────────────────────────── */
    .about-section {
        background: #f8f9fb;
        border-radius: 10px;
        padding: 28px;
        border: 1px solid #e9ecef;
    }
    .about-section h4 {
        font-weight: 700;
        color: #2c3e50;
        margin-bottom: 6px;
    }
    .about-section .subtitle {
        font-size: 0.88rem;
        color: #6c757d;
        margin-bottom: 20px;
    }

    /* ── Country Terminology Table ────────────────────────────────── */
    .terminology-table {
        width: 100%;
        border-collapse: separate;
        border-spacing: 0;
        border-radius: 8px;
        overflow: hidden;
        font-size: 0.85rem;
    }
    .terminology-table thead th {
        background: #34495e;
        color: #fff;
        padding: 10px 14px;
        font-weight: 600;
        font-size: 0.8rem;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        border: none;
    }
    .terminology-table tbody td {
        padding: 10px 14px;
        border-bottom: 1px solid #eee;
        vertical-align: middle;
    }
    .terminology-table tbody tr:last-child td {
        border-bottom: none;
    }
    .terminology-table tbody tr:hover {
        background-color: #f1f8ff;
    }

    /* ── Feature Grid ────────────────────────────────────────────── */
    .feature-item {
        display: flex;
        align-items: flex-start;
        gap: 12px;
        padding: 14px 16px;
        border-radius: 8px;
        background: #fff;
        border: 1px solid #eee;
        transition: all 0.2s;
        height: 100%;
    }
    .feature-item:hover {
        border-color: #4a90d9;
        background: #f8fbff;
    }
    .feature-item .feat-icon {
        width: 38px;
        height: 38px;
        border-radius: 8px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 0.95rem;
        flex-shrink: 0;
    }
    .feature-item h6 {
        font-weight: 700;
        font-size: 0.84rem;
        color: #2c3e50;
        margin-bottom: 2px;
    }
    .feature-item p {
        font-size: 0.78rem;
        color: #6c757d;
        margin-bottom: 0;
        line-height: 1.45;
    }

    /* ── Seed Section ────────────────────────────────────────────── */
    .seed-card {
        background: #fff;
        border: 1px solid #e9ecef;
        border-radius: 10px;
        padding: 20px;
        text-align: center;
        transition: all 0.2s;
        height: 100%;
    }
    .seed-card:hover {
        border-color: #4a90d9;
        box-shadow: 0 4px 15px rgba(0,0,0,0.06);
    }
    .seed-card .flag-large {
        font-size: 2rem;
        margin-bottom: 8px;
    }
    .seed-card h6 {
        font-weight: 700;
        font-size: 0.9rem;
        margin-bottom: 4px;
    }
    .seed-card p {
        font-size: 0.78rem;
        color: #6c757d;
        margin-bottom: 12px;
    }
    .seed-card .btn {
        border-radius: 20px;
        font-size: 0.8rem;
        font-weight: 600;
        padding: 6px 18px;
    }

    /* ── Stats Row ───────────────────────────────────────────────── */
    .stat-mini {
        text-align: center;
        padding: 16px 10px;
    }
    .stat-mini .stat-val {
        font-size: 1.6rem;
        font-weight: 800;
        color: #2c3e50;
        line-height: 1;
    }
    .stat-mini .stat-label {
        font-size: 0.75rem;
        color: #6c757d;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        margin-top: 4px;
    }

    /* ── Country Detail Modal ────────────────────────────────────── */
    .country-modal .modal-header {
        border-bottom: none;
        padding: 24px 28px 0;
    }
    .country-modal .modal-body {
        padding: 16px 28px 28px;
    }
    .country-modal .country-flag {
        font-size: 2.5rem;
        line-height: 1;
    }
    .country-modal .country-title {
        font-size: 1.3rem;
        font-weight: 700;
        color: #1a3a5c;
    }
    .country-modal .country-subtitle {
        font-size: 0.85rem;
        color: #6c757d;
    }
    .country-modal .detail-section {
        padding: 14px 16px;
        border-radius: 8px;
        background: #f8f9fb;
        border: 1px solid #eee;
        margin-bottom: 12px;
    }
    .country-modal .detail-section h6 {
        font-weight: 700;
        font-size: 0.82rem;
        color: #34495e;
        margin-bottom: 8px;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }
    .country-modal .detail-section p,
    .country-modal .detail-section li {
        font-size: 0.84rem;
        color: #495057;
        line-height: 1.6;
        margin-bottom: 4px;
    }
    .country-modal .detail-section ul {
        padding-left: 18px;
        margin-bottom: 0;
    }
    .country-modal .gov-link {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 6px 14px;
        border-radius: 6px;
        font-size: 0.8rem;
        font-weight: 600;
        background: #e3f2fd;
        color: #1565c0;
        text-decoration: none;
        transition: all 0.2s;
    }
    .country-modal .gov-link:hover {
        background: #bbdefb;
        text-decoration: none;
        color: #0d47a1;
    }
    .country-modal .competency-tag {
        display: inline-block;
        padding: 3px 10px;
        border-radius: 12px;
        font-size: 0.75rem;
        font-weight: 600;
        background: #e8f5e9;
        color: #2e7d32;
        margin: 2px;
    }

    /* ── Responsive ──────────────────────────────────────────────── */
    @media (max-width: 768px) {
        .cbc-hero { padding: 24px 20px; }
        .cbc-hero h1 { font-size: 1.4rem; }
        .workflow-row .col-connector { display: none; }
    }
</style>
@endpush

@section('content_header')
    <h1><i class="fas fa-cubes"></i> Competency-Based Curriculum (CBC)</h1>
@stop

@section('content')

{{-- ══════════════════════════════════════════════════════════════════
     HERO BANNER
     ══════════════════════════════════════════════════════════════════ --}}
<div class="cbc-hero">
    <h1><i class="fas fa-award mr-2"></i>Competency-Based Assessment System</h1>
    <p class="lead">
        Move beyond rote memorization. Assess what students <strong>can do</strong>, not just what they know.
        This module supports competency-based education frameworks used across the world — whether your country
        calls it CBC, CBT, CBE, or OBE.
    </p>
    <div class="terminology-strip">
        <span class="term-badge" data-toggle="modal" data-target="#countryModal" data-country="kenya" title="Click for details"><span class="flag-icon">🇰🇪</span> Kenya — CBC</span>
        <span class="term-badge" data-toggle="modal" data-target="#countryModal" data-country="nigeria" title="Click for details"><span class="flag-icon">🇳🇬</span> Nigeria — CBT</span>
        <span class="term-badge" data-toggle="modal" data-target="#countryModal" data-country="india" title="Click for details"><span class="flag-icon">🇮🇳</span> India — CBE / NEP 2020</span>
        <span class="term-badge" data-toggle="modal" data-target="#countryModal" data-country="ghana" title="Click for details"><span class="flag-icon">🇬🇭</span> Ghana — SBA</span>
        <span class="term-badge" data-toggle="modal" data-target="#countryModal" data-country="southafrica" title="Click for details"><span class="flag-icon">🇿🇦</span> South Africa — OBE / CAPS</span>
        <span class="term-badge" data-toggle="modal" data-target="#countryModal" data-country="rwanda" title="Click for details"><span class="flag-icon">🇷🇼</span> Rwanda — CBC</span>
        <span class="term-badge" data-toggle="modal" data-target="#countryModal" data-country="tanzania" title="Click for details"><span class="flag-icon">🇹🇿</span> Tanzania — CBC</span>
        <span class="term-badge" data-toggle="modal" data-target="#countryModal" data-country="philippines" title="Click for details"><span class="flag-icon">🇵🇭</span> Philippines — K-12</span>
    </div>
</div>

{{-- ══════════════════════════════════════════════════════════════════
     QUICK STATS (dynamic counts)
     ══════════════════════════════════════════════════════════════════ --}}
{{-- Stats from controller: $strandCount, $competencyCount, $assessmentCount --}}
<div class="card card-body mb-4 border-0 shadow-sm" style="border-radius: 10px;">
    <div class="row">
        <div class="col-4 col-md-4 stat-mini">
            <div class="stat-val text-primary">{{ $strandCount }}</div>
            <div class="stat-label">Strands Defined</div>
        </div>
        <div class="col-4 col-md-4 stat-mini">
            <div class="stat-val text-success">{{ $competencyCount }}</div>
            <div class="stat-label">Competencies</div>
        </div>
        <div class="col-4 col-md-4 stat-mini">
            <div class="stat-val text-warning">{{ $assessmentCount }}</div>
            <div class="stat-label">Assessments</div>
        </div>
    </div>
</div>

{{-- ══════════════════════════════════════════════════════════════════
     WORKFLOW STEPS
     ══════════════════════════════════════════════════════════════════ --}}
<div class="card card-primary card-outline mb-4" style="border-radius: 10px;">
    <div class="card-header">
        <h3 class="card-title"><i class="fas fa-project-diagram mr-1"></i> Setup Workflow — Follow These Steps</h3>
    </div>
    <div class="card-body">
        <div class="row workflow-row align-items-stretch">
            {{-- Step 1 --}}
            <div class="col-lg col-md-6 mb-3 mb-lg-0">
                <div class="workflow-card">
                    <span class="step-number">Step 1</span>
                    <div class="icon-circle icon-blue"><i class="fas fa-stream"></i></div>
                    <h5>Strands & Outcomes</h5>
                    <p>Define broad learning areas <strong>(Strands)</strong> and specific topics <strong>(Sub-strands)</strong> for each subject. These map to curriculum standards.</p>
                    <a href="{{ route('school.cbc.strands.index') }}" class="btn btn-primary"><i class="fas fa-cog mr-1"></i>Setup Strands</a>
                </div>
            </div>
            {{-- Arrow --}}
            <div class="col-connector d-none d-lg-flex"><i class="fas fa-chevron-right connector-arrow"></i></div>
            {{-- Step 2 --}}
            <div class="col-lg col-md-6 mb-3 mb-lg-0">
                <div class="workflow-card">
                    <span class="step-number">Step 2</span>
                    <div class="icon-circle icon-teal"><i class="fas fa-star"></i></div>
                    <h5>Core Competencies</h5>
                    <p>Establish cross-cutting skills like <strong>Critical Thinking</strong>, <strong>Communication</strong>, and <strong>Digital Literacy</strong> that every student must develop.</p>
                    <a href="{{ route('school.cbc.competencies.index') }}" class="btn btn-outline-info"><i class="fas fa-cog mr-1"></i>Setup Competencies</a>
                </div>
            </div>
            {{-- Arrow --}}
            <div class="col-connector d-none d-lg-flex"><i class="fas fa-chevron-right connector-arrow"></i></div>
            {{-- Step 3 --}}
            <div class="col-lg col-md-6 mb-3 mb-lg-0">
                <div class="workflow-card">
                    <span class="step-number">Step 3</span>
                    <div class="icon-circle icon-green"><i class="fas fa-tasks"></i></div>
                    <h5>Assessments</h5>
                    <p>Create strand-linked assessments and grade students on a <strong>rubric scale (1-4)</strong>. Supports formative, summative, and project-based assessments.</p>
                    <a href="{{ route('school.cbc.assessments.index') }}" class="btn btn-outline-success"><i class="fas fa-clipboard-check mr-1"></i>Manage Assessments</a>
                </div>
            </div>
            {{-- Arrow --}}
            <div class="col-connector d-none d-lg-flex"><i class="fas fa-chevron-right connector-arrow"></i></div>
            {{-- Step 4 --}}
            <div class="col-lg col-md-6 mb-3 mb-lg-0">
                <div class="workflow-card">
                    <span class="step-number">Step 4</span>
                    <div class="icon-circle icon-amber"><i class="fas fa-file-pdf"></i></div>
                    <h5>CBC Reports</h5>
                    <p>Generate detailed <strong>competency report cards</strong> and progress portfolios that parents can understand — replacing simple letter grades.</p>
                    <a href="{{ route('school.cbc.cbcreports.index') }}" class="btn btn-outline-warning"><i class="fas fa-chart-bar mr-1"></i>View Reports</a>
                </div>
            </div>
        </div>

        {{-- Advanced: Pathways --}}
        <div class="row mt-3">
            <div class="col-lg-6 offset-lg-3">
                <div class="workflow-card" style="border: 2px dashed #e0e0e0; background: #fafbfc;">
                    <span class="step-number">Advanced</span>
                    <div class="icon-circle icon-purple"><i class="fas fa-route"></i></div>
                    <h5>Senior Pathways & @term('subject') Tracks</h5>
                    <p>For senior/secondary levels: define <strong>Pathways</strong> (e.g., STEM, Arts & Sports) with specialized <strong>Tracks</strong> containing compulsory and elective subjects.</p>
                    <a href="{{ route('school.cbc.pathways.index') }}" class="btn btn-outline-secondary"><i class="fas fa-sitemap mr-1"></i>Manage Pathways</a>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- ══════════════════════════════════════════════════════════════════
     ABOUT & TERMINOLOGY  —  side-by-side
     ══════════════════════════════════════════════════════════════════ --}}
<div class="row mb-4">
    {{-- What is CBC --}}
    <div class="col-lg-6 mb-3 mb-lg-0">
        <div class="about-section h-100">
            <h4><i class="fas fa-lightbulb text-warning mr-1"></i> What is Competency-Based Education?</h4>
            <p class="subtitle">Understanding the shift from traditional grading</p>

            <div class="mb-3">
                <p class="mb-2" style="font-size: 0.88rem; color: #495057; line-height: 1.7;">
                    <strong>Traditional education</strong> asks: <em>"Did the student pass the exam?"</em><br>
                    <strong>Competency-based education</strong> asks: <em>"Can the student actually do it?"</em>
                </p>
                <p style="font-size: 0.85rem; color: #495057; line-height: 1.7;">
                    Instead of ranking students by marks, CBC assesses <strong>what a learner can demonstrate</strong> —
                    practical skills, critical thinking, creativity, and real-world application. Students progress when
                    they show mastery, not when a calendar says so.
                </p>
            </div>

            <div class="alert alert-light border mb-0" style="font-size: 0.83rem;">
                <strong><i class="fas fa-graduation-cap text-primary mr-1"></i> Key Principles:</strong>
                <ul class="mb-0 mt-1 pl-3">
                    <li><strong>Strands</strong> = Major learning areas within a subject (like topics/units)</li>
                    <li><strong>Sub-strands</strong> = Specific objectives within each strand</li>
                    <li><strong>Rubrics</strong> = Grading scale (1–4) measuring mastery level</li>
                    <li><strong>Competencies</strong> = Cross-cutting life skills assessed across all subjects</li>
                    <li><strong>Formative Assessment</strong> = Ongoing evaluation, not just final exams</li>
                </ul>
            </div>
        </div>
    </div>

    {{-- Country Terminology --}}
    <div class="col-lg-6">
        <div class="about-section h-100">
            <h4><i class="fas fa-globe-africa text-info mr-1"></i> Known By Different Names Worldwide</h4>
            <p class="subtitle">Same philosophy, different terminology across countries</p>

            <table class="terminology-table">
                <thead>
                    <tr>
                        <th style="width: 30px;"></th>
                        <th>Country</th>
                        <th>Term Used</th>
                        <th>Full Name</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>🇰🇪</td>
                        <td><strong>Kenya</strong></td>
                        <td><span class="badge badge-primary">CBC</span></td>
                        <td>Competency-Based Curriculum</td>
                    </tr>
                    <tr>
                        <td>🇳🇬</td>
                        <td><strong>Nigeria</strong></td>
                        <td><span class="badge badge-success">CBT / CBE</span></td>
                        <td>Competency-Based Training / Education</td>
                    </tr>
                    <tr>
                        <td>🇮🇳</td>
                        <td><strong>India</strong></td>
                        <td><span class="badge badge-warning text-dark">CBE / NEP</span></td>
                        <td>Competency-Based Education (NEP 2020)</td>
                    </tr>
                    <tr>
                        <td>🇬🇭</td>
                        <td><strong>Ghana</strong></td>
                        <td><span class="badge badge-info">SBA</span></td>
                        <td>Standards-Based Assessment</td>
                    </tr>
                    <tr>
                        <td>🇿🇦</td>
                        <td><strong>South Africa</strong></td>
                        <td><span class="badge badge-secondary">OBE / CAPS</span></td>
                        <td>Outcomes-Based Education / CAPS</td>
                    </tr>
                    <tr>
                        <td>🇷🇼</td>
                        <td><strong>Rwanda</strong></td>
                        <td><span class="badge badge-primary">CBC</span></td>
                        <td>Competency-Based Curriculum</td>
                    </tr>
                    <tr>
                        <td>🇹🇿</td>
                        <td><strong>Tanzania</strong></td>
                        <td><span class="badge badge-dark">CBC</span></td>
                        <td>Competency-Based Curriculum</td>
                    </tr>
                    <tr>
                        <td>🇵🇭</td>
                        <td><strong>Philippines</strong></td>
                        <td><span class="badge badge-info">K-12 CBC</span></td>
                        <td>K-12 Competency-Based Curriculum</td>
                    </tr>
                </tbody>
            </table>

            <p class="text-muted mt-2 mb-0" style="font-size: 0.78rem;">
                <i class="fas fa-info-circle mr-1"></i>
                This module adapts to your country's framework. Seed sample data below to get started with pre-configured competencies.
            </p>
        </div>
    </div>
</div>

{{-- ══════════════════════════════════════════════════════════════════
     FEATURES GRID
     ══════════════════════════════════════════════════════════════════ --}}
<div class="card mb-4 border-0 shadow-sm" style="border-radius: 10px;">
    <div class="card-header bg-white" style="border-radius: 10px 10px 0 0;">
        <h3 class="card-title font-weight-bold"><i class="fas fa-rocket text-danger mr-2"></i>Module Capabilities</h3>
    </div>
    <div class="card-body">
        <div class="row">
            <div class="col-lg-4 col-md-6 mb-3">
                <div class="feature-item">
                    <div class="feat-icon icon-blue"><i class="fas fa-sitemap"></i></div>
                    <div>
                        <h6>Multi-Level Strand Hierarchy</h6>
                        <p>Organize curriculum into Strands → Sub-strands → Learning Outcomes with unlimited nesting depth.</p>
                    </div>
                </div>
            </div>
            <div class="col-lg-4 col-md-6 mb-3">
                <div class="feature-item">
                    <div class="feat-icon icon-green"><i class="fas fa-clipboard-check"></i></div>
                    <div>
                        <h6>Rubric-Based Grading (1-4)</h6>
                        <p>Replace percentage marks with mastery levels: Exceeding (4), Meeting (3), Approaching (2), Below (1).</p>
                    </div>
                </div>
            </div>
            <div class="col-lg-4 col-md-6 mb-3">
                <div class="feature-item">
                    <div class="feat-icon icon-amber"><i class="fas fa-chart-radar"></i></div>
                    <div>
                        <h6>Cross-Cutting Competencies</h6>
                        <p>Track life skills (Communication, Critical Thinking, Digital Literacy) across all subjects globally.</p>
                    </div>
                </div>
            </div>
            <div class="col-lg-4 col-md-6 mb-3">
                <div class="feature-item">
                    <div class="feat-icon icon-purple"><i class="fas fa-route"></i></div>
                    <div>
                        <h6>Senior Pathways & Tracks</h6>
                        <p>Define STEM, Arts, Business pathways with compulsory and elective subjects for senior school levels.</p>
                    </div>
                </div>
            </div>
            <div class="col-lg-4 col-md-6 mb-3">
                <div class="feature-item">
                    <div class="feat-icon icon-teal"><i class="fas fa-file-pdf"></i></div>
                    <div>
                        <h6>Competency Report Cards</h6>
                        <p>Generate parent-friendly reports showing competency levels, progress trends, and teacher remarks per strand.</p>
                    </div>
                </div>
            </div>
            <div class="col-lg-4 col-md-6 mb-3">
                <div class="feature-item">
                    <div class="feat-icon icon-indigo"><i class="fas fa-seedling"></i></div>
                    <div>
                        <h6>Country-Specific Presets</h6>
                        <p>One-click seed data for Kenya (CBC), Nigeria (CBT), and Generic frameworks — customize for any country.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- ══════════════════════════════════════════════════════════════════
     SEED DATA — Country Options
     ══════════════════════════════════════════════════════════════════ --}}
<div class="card mb-4 border-0 shadow-sm" style="border-radius: 10px;">
    <div class="card-header bg-white" style="border-radius: 10px 10px 0 0;">
        <h3 class="card-title font-weight-bold"><i class="fas fa-magic text-info mr-2"></i>Quick Start — Seed Sample Data</h3>
    </div>
    <div class="card-body">
        <p class="text-muted mb-3" style="font-size: 0.88rem;">
            New to competency-based education? Seed your system with pre-configured competencies aligned to your country's framework. 
            You can always modify or delete them later.
        </p>
        <div class="row">
            {{-- Kenya --}}
            <div class="col-lg-4 col-md-6 mb-3">
                <div class="seed-card">
                    <div class="flag-large">🇰🇪</div>
                    <h6>Kenya — CBC Framework</h6>
                    <p>7 core competencies from Kenya's KICD curriculum: Communication, Critical Thinking, Citizenship, Digital Literacy, and more.</p>
                    <form method="POST" action="{{ route('school.cbc.competencies.seed-defaults') }}" class="d-inline">
                        @csrf
                        <input type="hidden" name="country" value="kenya">
                        <button type="submit" class="btn btn-primary btn-sm"><i class="fas fa-seedling mr-1"></i>Seed Kenya CBC</button>
                    </form>
                </div>
            </div>
            {{-- Nigeria --}}
            <div class="col-lg-4 col-md-6 mb-3">
                <div class="seed-card">
                    <div class="flag-large">🇳🇬</div>
                    <h6>Nigeria — CBT Framework</h6>
                    <p>7 competencies from Nigeria's NERDC standards: Leadership, Entrepreneurship, ICT, Civic Values, and more.</p>
                    <form method="POST" action="{{ route('school.cbc.competencies.seed-defaults') }}" class="d-inline">
                        @csrf
                        <input type="hidden" name="country" value="nigeria">
                        <button type="submit" class="btn btn-success btn-sm"><i class="fas fa-seedling mr-1"></i>Seed Nigeria CBT</button>
                    </form>
                </div>
            </div>
            {{-- Generic --}}
            <div class="col-lg-4 col-md-6 mb-3">
                <div class="seed-card">
                    <div class="flag-large">🌐</div>
                    <h6>Universal / Generic</h6>
                    <p>7 globally recognized competencies adaptable to any country: Communication, Critical Thinking, Creativity, Digital Literacy.</p>
                    <form method="POST" action="{{ route('school.cbc.competencies.seed-defaults') }}" class="d-inline">
                        @csrf
                        <input type="hidden" name="country" value="generic">
                        <button type="submit" class="btn btn-info btn-sm"><i class="fas fa-seedling mr-1"></i>Seed Generic</button>
                    </form>
                </div>
            </div>
        </div>

        {{-- Full Demo Data --}}
        <div class="row mt-3">
            <div class="col-12">
                <div class="seed-card" style="border: 2px dashed #4a90d9; background: #f0f7ff;">
                    <div class="d-flex align-items-center justify-content-center mb-2">
                        <span style="font-size: 2rem;">🚀</span>
                    </div>
                    <h6>Seed Full Demo Data — Everything</h6>
                    <p>
                        Seeds <strong>all CBC data</strong> at once: 7 Competencies + Strands with rubrics (Math, English, Science) +
                        Assessments with student grades + Competency scores + Senior Pathways & Tracks.
                        <strong>Perfect for demo or testing.</strong>
                    </p>
                    <form method="POST" action="{{ route('school.cbc.seed-demo') }}" class="d-inline"
                          onsubmit="return confirm('This will seed comprehensive CBC demo data. Continue?')">
                        @csrf
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-database mr-1"></i>Seed Complete Demo Data
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- ══════════════════════════════════════════════════════════════════
     TRADITIONAL vs CBC COMPARISON
     ══════════════════════════════════════════════════════════════════ --}}
<div class="card mb-4 border-0 shadow-sm" style="border-radius: 10px;">
    <div class="card-header bg-white" style="border-radius: 10px 10px 0 0;">
        <h3 class="card-title font-weight-bold"><i class="fas fa-exchange-alt text-success mr-2"></i>Traditional Exams vs Competency-Based — What Changes?</h3>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0" style="font-size: 0.88rem;">
                <thead class="bg-light">
                    <tr>
                        <th style="width: 30%;">Aspect</th>
                        <th class="text-danger"><i class="fas fa-times-circle mr-1"></i>Traditional System</th>
                        <th class="text-success"><i class="fas fa-check-circle mr-1"></i>Competency-Based (CBC)</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td><strong>Assessment Focus</strong></td>
                        <td>How many marks scored</td>
                        <td>What the student can demonstrate</td>
                    </tr>
                    <tr>
                        <td><strong>Grading</strong></td>
                        <td>Percentage / Letter grades (A, B, C)</td>
                        <td>Rubric levels (Exceeding, Meeting, Approaching, Below)</td>
                    </tr>
                    <tr>
                        <td><strong>Curriculum Structure</strong></td>
                        <td>@terms('subject') → Chapters → Exams</td>
                        <td>@terms('subject') → Strands → Sub-strands → Outcomes</td>
                    </tr>
                    <tr>
                        <td><strong>Life Skills</strong></td>
                        <td>Not formally assessed</td>
                        <td>Tracked as Core Competencies across all subjects</td>
                    </tr>
                    <tr>
                        <td><strong>Report Card</strong></td>
                        <td>Marks and rank</td>
                        <td>Competency levels, progress narrative, and rubric scores</td>
                    </tr>
                    <tr>
                        <td><strong>Student Progression</strong></td>
                        <td>Pass/Fail based on total marks</td>
                        <td>Based on demonstrated mastery of competencies</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

{{-- ══════════════════════════════════════════════════════════════════
     COUNTRY DETAIL MODAL
     ══════════════════════════════════════════════════════════════════ --}}
<div class="modal fade country-modal" id="countryModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
        <div class="modal-content" style="border-radius: 12px; border: none; overflow: hidden;">
            <div class="modal-header d-flex align-items-center">
                <div class="d-flex align-items-center gap-3">
                    <span class="country-flag" id="modalFlag"></span>
                    <div class="ml-2">
                        <div class="country-title" id="modalTitle"></div>
                        <div class="country-subtitle" id="modalSubtitle"></div>
                    </div>
                </div>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body" id="modalBody">
                {{-- Content injected by JavaScript --}}
            </div>
        </div>
    </div>
</div>

@stop

@push('js')
<script>
$(function() {
    const countryData = {
        kenya: {
            flag: '🇰🇪',
            title: 'Kenya — Competency-Based Curriculum (CBC)',
            subtitle: 'Implemented by Kenya Institute of Curriculum Development (KICD)',
            body: `
                <div class="detail-section">
                    <h6><i class="fas fa-info-circle text-primary mr-1"></i> Overview</h6>
                    <p>Kenya transitioned from the 8-4-4 system to the <strong>2-6-3-3-3 Competency-Based Curriculum (CBC)</strong> starting in 2017. The CBC emphasizes skills and competencies over rote memorization, aiming to nurture every learner's potential through a diversified curriculum.</p>
                </div>
                <div class="detail-section">
                    <h6><i class="fas fa-university text-info mr-1"></i> Governing Body & Official Guidelines</h6>
                    <p><strong>Kenya Institute of Curriculum Development (KICD)</strong> under the Ministry of Education is responsible for curriculum design, assessment frameworks, and teacher training.</p>
                    <a href="https://kicd.ac.ke" target="_blank" rel="noopener" class="gov-link mr-2"><i class="fas fa-external-link-alt"></i> KICD Official Website</a>
                    <a href="https://www.education.go.ke" target="_blank" rel="noopener" class="gov-link"><i class="fas fa-external-link-alt"></i> Ministry of Education</a>
                </div>
                <div class="detail-section">
                    <h6><i class="fas fa-layer-group text-success mr-1"></i> Education Structure (2-6-3-3-3)</h6>
                    <ul>
                        <li><strong>Pre-Primary (2 years):</strong> PP1 & PP2 — Play-based learning</li>
                        <li><strong>Lower Primary (3 years):</strong> Grade 1–3 — Foundation skills</li>
                        <li><strong>Upper Primary (3 years):</strong> Grade 4–6 — Broad-based learning</li>
                        <li><strong>Junior Secondary (3 years):</strong> Grade 7–9 — Exploration & pathway selection</li>
                        <li><strong>Senior Secondary (3 years):</strong> Grade 10–12 — Specialized pathways (STEM, Arts, Social Sciences)</li>
                    </ul>
                </div>
                <div class="detail-section">
                    <h6><i class="fas fa-star text-warning mr-1"></i> 7 Core Competencies</h6>
                    <div>
                        <span class="competency-tag">Communication & Collaboration</span>
                        <span class="competency-tag">Critical Thinking & Problem Solving</span>
                        <span class="competency-tag">Creativity & Imagination</span>
                        <span class="competency-tag">Citizenship</span>
                        <span class="competency-tag">Digital Literacy</span>
                        <span class="competency-tag">Learning to Learn</span>
                        <span class="competency-tag">Self-Efficacy</span>
                    </div>
                </div>
                <div class="detail-section">
                    <h6><i class="fas fa-clipboard-check text-danger mr-1"></i> Assessment Approach</h6>
                    <p>Uses <strong>formative assessment</strong> (ongoing classroom observation, projects, portfolios) alongside summative assessments. Students are graded on a <strong>4-level rubric</strong>: Exceeding Expectations, Meeting Expectations, Approaching Expectations, and Below Expectations.</p>
                </div>
            `
        },
        nigeria: {
            flag: '🇳🇬',
            title: 'Nigeria — Competency-Based Training (CBT)',
            subtitle: 'Implemented by Nigerian Educational Research & Development Council (NERDC)',
            body: `
                <div class="detail-section">
                    <h6><i class="fas fa-info-circle text-primary mr-1"></i> Overview</h6>
                    <p>Nigeria uses a <strong>Competency-Based Training (CBT)</strong> approach across its 9-3-4 education system. The National Policy on Education emphasizes functional education — students should acquire <strong>demonstrable skills</strong> for employment, entrepreneurship, and national development.</p>
                </div>
                <div class="detail-section">
                    <h6><i class="fas fa-university text-info mr-1"></i> Governing Body & Official Guidelines</h6>
                    <p><strong>Nigerian Educational Research and Development Council (NERDC)</strong> develops curricula, while <strong>UBEC (Universal Basic Education Commission)</strong> oversees basic education implementation. <strong>NBTE</strong> handles vocational/technical CBT.</p>
                    <a href="https://nerdc.gov.ng" target="_blank" rel="noopener" class="gov-link mr-2"><i class="fas fa-external-link-alt"></i> NERDC Official</a>
                    <a href="https://ubec.gov.ng" target="_blank" rel="noopener" class="gov-link"><i class="fas fa-external-link-alt"></i> UBEC Official</a>
                </div>
                <div class="detail-section">
                    <h6><i class="fas fa-layer-group text-success mr-1"></i> Education Structure (9-3-4)</h6>
                    <ul>
                        <li><strong>Basic Education (9 years):</strong> Primary 1–6 + Junior Secondary 1–3</li>
                        <li><strong>Senior Secondary (3 years):</strong> SS1–SS3 — Science, Arts, Commercial tracks</li>
                        <li><strong>Tertiary (4+ years):</strong> Universities, Polytechnics, Colleges of Education</li>
                    </ul>
                </div>
                <div class="detail-section">
                    <h6><i class="fas fa-star text-warning mr-1"></i> 7 Core Competencies (NERDC)</h6>
                    <div>
                        <span class="competency-tag">Critical Thinking & Problem Solving</span>
                        <span class="competency-tag">Communication</span>
                        <span class="competency-tag">Collaboration & Leadership</span>
                        <span class="competency-tag">Digital Literacy & ICT</span>
                        <span class="competency-tag">Entrepreneurship & Financial Literacy</span>
                        <span class="competency-tag">Civic Values & National Consciousness</span>
                        <span class="competency-tag">Creativity & Innovation</span>
                    </div>
                </div>
                <div class="detail-section">
                    <h6><i class="fas fa-clipboard-check text-danger mr-1"></i> Assessment Approach</h6>
                    <p>Uses <strong>Continuous Assessment (CA)</strong> accounting for 40% of grades, combined with terminal exams (60%). CBT is increasingly used for standardized tests like <strong>JAMB UTME</strong> (computer-based testing for university admission) and WAEC.</p>
                </div>
            `
        },
        india: {
            flag: '🇮🇳',
            title: 'India — Competency-Based Education (CBE)',
            subtitle: 'Under National Education Policy (NEP) 2020 — NCERT & CBSE',
            body: `
                <div class="detail-section">
                    <h6><i class="fas fa-info-circle text-primary mr-1"></i> Overview</h6>
                    <p>India's <strong>National Education Policy (NEP) 2020</strong> introduced a major shift to <strong>Competency-Based Education (CBE)</strong>, moving away from rote memorization toward <strong>conceptual understanding, critical thinking, and experiential learning</strong>. CBSE released the Competency-Based Education framework for all affiliated schools.</p>
                </div>
                <div class="detail-section">
                    <h6><i class="fas fa-university text-info mr-1"></i> Governing Body & Official Guidelines</h6>
                    <p><strong>NCERT (National Council of Educational Research & Training)</strong> designs the curriculum framework. <strong>CBSE, ICSE, and State Boards</strong> implement it. NEP 2020 mandates competency-based assessment at all levels.</p>
                    <a href="https://www.education.gov.in/nep" target="_blank" rel="noopener" class="gov-link mr-2"><i class="fas fa-external-link-alt"></i> NEP 2020 Policy</a>
                    <a href="https://ncert.nic.in" target="_blank" rel="noopener" class="gov-link mr-2"><i class="fas fa-external-link-alt"></i> NCERT</a>
                    <a href="https://www.cbse.gov.in" target="_blank" rel="noopener" class="gov-link"><i class="fas fa-external-link-alt"></i> CBSE</a>
                </div>
                <div class="detail-section">
                    <h6><i class="fas fa-layer-group text-success mr-1"></i> Education Structure (5+3+3+4)</h6>
                    <ul>
                        <li><strong>Foundational (5 years):</strong> Ages 3–8 — Play-based, activity-based learning</li>
                        <li><strong>Preparatory (3 years):</strong> Ages 8–11 — Introduction of subjects</li>
                        <li><strong>Middle (3 years):</strong> Ages 11–14 — Critical thinking, experiential learning</li>
                        <li><strong>Secondary (4 years):</strong> Ages 14–18 — Multi-disciplinary, flexible subject choice</li>
                    </ul>
                </div>
                <div class="detail-section">
                    <h6><i class="fas fa-star text-warning mr-1"></i> Key CBE Competencies (NEP 2020)</h6>
                    <div>
                        <span class="competency-tag">Critical Thinking</span>
                        <span class="competency-tag">Creativity</span>
                        <span class="competency-tag">Collaboration</span>
                        <span class="competency-tag">Communication</span>
                        <span class="competency-tag">Digital & Tech Literacy</span>
                        <span class="competency-tag">Ethical Reasoning</span>
                        <span class="competency-tag">Scientific Temper</span>
                        <span class="competency-tag">Multilingualism</span>
                    </div>
                </div>
                <div class="detail-section">
                    <h6><i class="fas fa-clipboard-check text-danger mr-1"></i> Assessment Approach</h6>
                    <p>NEP 2020 mandates a shift to <strong>holistic, competency-based assessment</strong> replacing board-exam-centric evaluation. Introduces the <strong>National Assessment Centre (PARAKH)</strong> for setting standards. Board exams will test core competencies and application, not memorization.</p>
                </div>
            `
        },
        ghana: {
            flag: '🇬🇭',
            title: 'Ghana — Standards-Based Assessment (SBA)',
            subtitle: 'Implemented by National Council for Curriculum & Assessment (NaCCA)',
            body: `
                <div class="detail-section">
                    <h6><i class="fas fa-info-circle text-primary mr-1"></i> Overview</h6>
                    <p>Ghana introduced the <strong>Standards-Based Curriculum (SBC)</strong> in 2019, replacing the old objective-based curriculum. It emphasizes <strong>learning standards and competencies</strong>, with the goal of making learners creative, honest, and productive citizens. The Standards-Based Assessment (SBA) system is integral to this framework.</p>
                </div>
                <div class="detail-section">
                    <h6><i class="fas fa-university text-info mr-1"></i> Governing Body & Official Guidelines</h6>
                    <p><strong>National Council for Curriculum and Assessment (NaCCA)</strong> under Ghana Education Service is the main body for curriculum development and standards-based assessment.</p>
                    <a href="https://nacca.gov.gh" target="_blank" rel="noopener" class="gov-link mr-2"><i class="fas fa-external-link-alt"></i> NaCCA Official</a>
                    <a href="https://www.moe.gov.gh" target="_blank" rel="noopener" class="gov-link"><i class="fas fa-external-link-alt"></i> Ministry of Education</a>
                </div>
                <div class="detail-section">
                    <h6><i class="fas fa-star text-warning mr-1"></i> Core Competencies (NaCCA)</h6>
                    <div>
                        <span class="competency-tag">Critical Thinking & Problem Solving</span>
                        <span class="competency-tag">Creativity & Innovation</span>
                        <span class="competency-tag">Communication & Collaboration</span>
                        <span class="competency-tag">Cultural Identity & Global Citizenship</span>
                        <span class="competency-tag">Personal Development & Leadership</span>
                        <span class="competency-tag">Digital Literacy</span>
                    </div>
                </div>
                <div class="detail-section">
                    <h6><i class="fas fa-clipboard-check text-danger mr-1"></i> Assessment Approach</h6>
                    <p>SBA uses a <strong>4-point proficiency scale</strong> at the basic level and continuous project-based assessments. Teachers observe and record evidence of competency across all learning strands.</p>
                </div>
            `
        },
        southafrica: {
            flag: '🇿🇦',
            title: 'South Africa — Outcomes-Based Education / CAPS',
            subtitle: 'Implemented by Department of Basic Education (DBE)',
            body: `
                <div class="detail-section">
                    <h6><i class="fas fa-info-circle text-primary mr-1"></i> Overview</h6>
                    <p>South Africa initially adopted <strong>Outcomes-Based Education (OBE)</strong> post-apartheid in 1997, later refined into the <strong>Curriculum and Assessment Policy Statement (CAPS)</strong> in 2012. CAPS retains the outcomes/competency focus but provides more structured content guidance for teachers.</p>
                </div>
                <div class="detail-section">
                    <h6><i class="fas fa-university text-info mr-1"></i> Governing Body & Official Guidelines</h6>
                    <p><strong>Department of Basic Education (DBE)</strong> manages the national curriculum, with <strong>Umalusi</strong> serving as the quality assurance body for general and further education.</p>
                    <a href="https://www.education.gov.za" target="_blank" rel="noopener" class="gov-link mr-2"><i class="fas fa-external-link-alt"></i> DBE Official</a>
                    <a href="https://www.umalusi.org.za" target="_blank" rel="noopener" class="gov-link"><i class="fas fa-external-link-alt"></i> Umalusi</a>
                </div>
                <div class="detail-section">
                    <h6><i class="fas fa-star text-warning mr-1"></i> CAPS Assessment Competencies</h6>
                    <div>
                        <span class="competency-tag">Identifying & Solving Problems</span>
                        <span class="competency-tag">Critical & Creative Thinking</span>
                        <span class="competency-tag">Teamwork</span>
                        <span class="competency-tag">Organizing & Managing</span>
                        <span class="competency-tag">Collecting & Analyzing Information</span>
                        <span class="competency-tag">Communication</span>
                        <span class="competency-tag">Using Science & Technology</span>
                    </div>
                </div>
                <div class="detail-section">
                    <h6><i class="fas fa-clipboard-check text-danger mr-1"></i> Assessment Approach</h6>
                    <p>Uses a <strong>7-level achievement scale</strong> (1 = Not Achieved to 7 = Outstanding). Combines <strong>School-Based Assessment (SBA)</strong> tasks with formal examinations. SBA typically counts for 25–50% of the final mark depending on the grade and subject.</p>
                </div>
            `
        },
        rwanda: {
            flag: '🇷🇼',
            title: 'Rwanda — Competency-Based Curriculum (CBC)',
            subtitle: 'Implemented by Rwanda Education Board (REB)',
            body: `
                <div class="detail-section">
                    <h6><i class="fas fa-info-circle text-primary mr-1"></i> Overview</h6>
                    <p>Rwanda launched its <strong>Competency-Based Curriculum</strong> in 2015 across all levels of education (pre-primary through secondary). The CBC replaced the knowledge-based curriculum to develop learners who can <strong>apply knowledge to real-life situations</strong> and contribute to Vision 2050.</p>
                </div>
                <div class="detail-section">
                    <h6><i class="fas fa-university text-info mr-1"></i> Governing Body & Official Guidelines</h6>
                    <p><strong>Rwanda Education Board (REB)</strong> under the Ministry of Education develops curricula, learning materials, and teacher training for the CBC system.</p>
                    <a href="https://www.reb.rw" target="_blank" rel="noopener" class="gov-link mr-2"><i class="fas fa-external-link-alt"></i> REB Official</a>
                    <a href="https://www.mineduc.gov.rw" target="_blank" rel="noopener" class="gov-link"><i class="fas fa-external-link-alt"></i> Ministry of Education</a>
                </div>
                <div class="detail-section">
                    <h6><i class="fas fa-star text-warning mr-1"></i> Core Competencies</h6>
                    <div>
                        <span class="competency-tag">Critical Thinking</span>
                        <span class="competency-tag">Creativity & Innovation</span>
                        <span class="competency-tag">Research & Problem Solving</span>
                        <span class="competency-tag">Communication</span>
                        <span class="competency-tag">Cooperation & Life Skills</span>
                        <span class="competency-tag">Lifelong Learning</span>
                    </div>
                </div>
                <div class="detail-section">
                    <h6><i class="fas fa-clipboard-check text-danger mr-1"></i> Assessment Approach</h6>
                    <p>Continuous assessment with <strong>formative (60%) and summative (40%)</strong> components. Uses rubric-based evaluation that measures competency application rather than recall. National exams at Primary 6 (P6) and Senior 3 (S3) transitions.</p>
                </div>
            `
        },
        tanzania: {
            flag: '🇹🇿',
            title: 'Tanzania — Competency-Based Curriculum (CBC)',
            subtitle: 'Implemented by Tanzania Institute of Education (TIE)',
            body: `
                <div class="detail-section">
                    <h6><i class="fas fa-info-circle text-primary mr-1"></i> Overview</h6>
                    <p>Tanzania adopted the <strong>Competency-Based Curriculum</strong> starting in 2005 for secondary schools and progressively for primary schools. The curriculum aims to produce learners with <strong>practical competencies</strong> for Tanzania's developing economy and Vision 2025.</p>
                </div>
                <div class="detail-section">
                    <h6><i class="fas fa-university text-info mr-1"></i> Governing Body & Official Guidelines</h6>
                    <p><strong>Tanzania Institute of Education (TIE)</strong> under the Ministry of Education, Science, and Technology is responsible for curriculum development, review, and assessment guidelines.</p>
                    <a href="https://www.tie.go.tz" target="_blank" rel="noopener" class="gov-link mr-2"><i class="fas fa-external-link-alt"></i> TIE Official</a>
                </div>
                <div class="detail-section">
                    <h6><i class="fas fa-star text-warning mr-1"></i> Key Competencies</h6>
                    <div>
                        <span class="competency-tag">Critical Thinking</span>
                        <span class="competency-tag">Creativity</span>
                        <span class="competency-tag">Communication</span>
                        <span class="competency-tag">Numeracy</span>
                        <span class="competency-tag">Technology & ICT</span>
                        <span class="competency-tag">Personal & Social Skills</span>
                    </div>
                </div>
                <div class="detail-section">
                    <h6><i class="fas fa-clipboard-check text-danger mr-1"></i> Assessment Approach</h6>
                    <p>Combines <strong>continuous assessment</strong> with terminal national examinations (PSLE for primary, CSEE for secondary). Continuous assessment focuses on competency demonstration through practical tasks and projects.</p>
                </div>
            `
        },
        philippines: {
            flag: '🇵🇭',
            title: 'Philippines — K to 12 Competency-Based Curriculum',
            subtitle: 'Implemented by Department of Education (DepEd)',
            body: `
                <div class="detail-section">
                    <h6><i class="fas fa-info-circle text-primary mr-1"></i> Overview</h6>
                    <p>The Philippines implemented the <strong>K to 12 Program</strong> in 2013, adding 2 years of senior high school. The curriculum is competency-based, with clearly defined <strong>learning competencies per grade level</strong> that students must master before advancement.</p>
                </div>
                <div class="detail-section">
                    <h6><i class="fas fa-university text-info mr-1"></i> Governing Body & Official Guidelines</h6>
                    <p><strong>Department of Education (DepEd)</strong> manages the K to 12 curriculum. <strong>CHED</strong> handles higher education, and <strong>TESDA</strong> manages technical-vocational competency standards.</p>
                    <a href="https://www.deped.gov.ph" target="_blank" rel="noopener" class="gov-link mr-2"><i class="fas fa-external-link-alt"></i> DepEd Official</a>
                </div>
                <div class="detail-section">
                    <h6><i class="fas fa-layer-group text-success mr-1"></i> K to 12 Structure</h6>
                    <ul>
                        <li><strong>Kindergarten (1 year):</strong> Play-based foundation</li>
                        <li><strong>Elementary (6 years):</strong> Grades 1–6 — Core academic & values</li>
                        <li><strong>Junior High (4 years):</strong> Grades 7–10 — Spiral progression</li>
                        <li><strong>Senior High (2 years):</strong> Grades 11–12 — Academic, TVL, Sports, Arts tracks</li>
                    </ul>
                </div>
                <div class="detail-section">
                    <h6><i class="fas fa-star text-warning mr-1"></i> Key Competencies (21st Century Skills)</h6>
                    <div>
                        <span class="competency-tag">Information & Media Literacy</span>
                        <span class="competency-tag">Learning & Innovation</span>
                        <span class="competency-tag">Communication</span>
                        <span class="competency-tag">Life & Career Skills</span>
                        <span class="competency-tag">Critical Thinking</span>
                    </div>
                </div>
                <div class="detail-section">
                    <h6><i class="fas fa-clipboard-check text-danger mr-1"></i> Assessment Approach</h6>
                    <p>Uses <strong>standards-based and competency-based assessment</strong> with three components: Written Work (25–40%), Performance Tasks (45–60%), and Quarterly Assessment (20%). Grading is on a transmuted 100-point scale with 60% as passing.</p>
                </div>
            `
        }
    };

    $('#countryModal').on('show.bs.modal', function(event) {
        const country = $(event.relatedTarget).data('country');
        const data = countryData[country];
        if (data) {
            $('#modalFlag').text(data.flag);
            $('#modalTitle').text(data.title);
            $('#modalSubtitle').text(data.subtitle);
            $('#modalBody').html(data.body);
        }
    });
});
</script>
@endpush
