@extends('adminlte::page')

@section('title', 'Student 360 — ' . $student->full_name)

@section('content_header')
    <div class="d-flex justify-content-between align-items-center">
        <h1 class="m-0 text-dark">
            <i class="fas fa-user-circle text-success mr-2"></i> Student 360 View
        </h1>
        <ol class="breadcrumb mt-2 mt-md-0">
            <li class="breadcrumb-item"><a href="{{ route('school.apps.index') }}">Apps Center</a></li>
            <li class="breadcrumb-item"><a href="{{ route('school.apps.s360.index') }}">Student 360</a></li>
            <li class="breadcrumb-item active">{{ $student->full_name }}</li>
        </ol>
    </div>
@stop

@section('content')

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show">
            <i class="fas fa-check-circle mr-1"></i> {{ session('success') }}
            <button type="button" class="close" data-dismiss="alert">&times;</button>
        </div>
    @endif

    <div class="s360-wrap">

    {{-- ─────────────── Identity header ─────────────── --}}
    <div class="card s360-header border-0 mb-4">
        <div class="card-body">
            <div class="d-flex align-items-start">
                <img src="{{ $student->photo_url }}" alt="" class="s360-avatar">

                <div class="flex-grow-1 ml-3">
                    <div class="d-flex justify-content-between align-items-start flex-wrap">
                        <div>
                            <div class="s360-name">
                                {{ $student->full_name }}
                                @include('apps.student360.partials.status-badge', ['status' => $student->status])
                            </div>
                            <div class="s360-name-sub">
                                @if($lastEnrollment)
                                    {{ optional($lastEnrollment->schoolClass)->name ?? '—' }}@if(optional($lastEnrollment->section)->name) ({{ $lastEnrollment->section->name }})@endif
                                    · {{ optional($lastEnrollment->academicSession)->name ?? '—' }}
                                @else
                                    No active enrollment
                                @endif
                            </div>
                        </div>
                        <div class="s360-actions">
                            <a href="{{ route('school.apps.s360.pdf', $student) }}{{ $selectedSessionId ? '?session_id='.$selectedSessionId : '' }}"
                               class="btn btn-outline-success btn-sm">
                                <i class="fas fa-file-pdf mr-1"></i> PDF
                            </a>
                            <a href="{{ route('school.apps.s360.index') }}" class="btn btn-outline-secondary btn-sm">
                                <i class="fas fa-search mr-1"></i> Find another
                            </a>
                        </div>
                    </div>

                    <div class="s360-meta">
                        <div><span class="lbl">Admission No</span><span class="val">{{ $student->admission_no ?: '—' }}</span></div>
                        <div><span class="lbl">Admitted</span><span class="val">{{ optional($student->admission_date)->format('d M Y') ?? '—' }}</span></div>
                        <div><span class="lbl">Date of Birth</span><span class="val">{{ optional($student->date_of_birth)->format('d M Y') ?? '—' }}</span></div>
                        <div><span class="lbl">Gender</span><span class="val">{{ $student->gender ? ucfirst($student->gender) : '—' }}</span></div>
                        <div><span class="lbl">Guardian</span><span class="val">{{ $student->parent_name ?: '—' }}</span></div>
                        <div><span class="lbl">Contact</span><span class="val">{{ $student->father_phone ?: ($student->guardian_phone ?: '—') }}</span></div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- ─────────────── Lifetime fee summary (stat cards) ─────────────── --}}
    <div class="row s360-stats">
        @php
            $cards = [
                ['Total Assigned', $fees['summary']['assigned'], 'fas fa-file-invoice', 'secondary'],
                ['Total Paid', $fees['summary']['paid'], 'fas fa-check-circle', 'success'],
                ['Balance Due', $fees['summary']['due'], 'fas fa-exclamation-circle', $fees['summary']['due'] > 0 ? 'danger' : 'success'],
                ['Wallet Balance', $wallet['balance'], 'fas fa-wallet', 'primary'],
            ];
        @endphp
        @foreach($cards as [$label, $value, $icon, $tone])
            <div class="col-md-3 col-6 mb-4">
                <div class="s360-stat s360-stat-{{ $tone }}">
                    <i class="{{ $icon }} s360-stat-icon"></i>
                    <div class="s360-stat-label">{{ $label }}</div>
                    <div class="s360-stat-val">{{ $currency }}{{ number_format($value, 2) }}</div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="row">
        {{-- ─────────────── Lifetime fee ledger (P1) ─────────────── --}}
        <div class="col-lg-8">
            @include('apps.student360.partials.panel-fees')
        </div>

        {{-- ─────────────── Enrollment timeline (the spine) ─────────────── --}}
        <div class="col-lg-4">
            <div class="card shadow-sm border-0 mb-4">
                <div class="card-header bg-white">
                    <strong><i class="fas fa-stream mr-1 text-success"></i> Enrollment Timeline</strong>
                </div>
                <div class="card-body p-0">
                    @if($timeline->isEmpty())
                        <div class="text-center text-muted py-5">
                            <i class="fas fa-inbox fa-2x mb-2"></i>
                            <p class="mb-0">No enrollment rows in any session.</p>
                        </div>
                    @else
                        <table class="table table-sm mb-0">
                            <thead class="thead-light">
                                <tr>
                                    <th>Session</th>
                                    <th>Class</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($timeline as $row)
                                    <tr>
                                        <td>
                                            {{ optional($row->academicSession)->name ?? '—' }}
                                            @if(optional($row->academicSession)->is_current)
                                                <span class="badge badge-primary ml-1">Now</span>
                                            @endif
                                            @if(optional($row->academicSession)->start_date && optional($row->academicSession)->end_date)
                                                <div class="text-muted" style="font-size:11px;">
                                                    {{ $row->academicSession->start_date->format('d M Y') }} – {{ $row->academicSession->end_date->format('d M Y') }}
                                                </div>
                                            @endif
                                        </td>
                                        <td>
                                            {{ optional($row->schoolClass)->name ?? '—' }}
                                            @if(optional($row->section)->name)<span class="text-muted">({{ $row->section->name }})</span>@endif
                                        </td>
                                        <td><span class="badge badge-light text-uppercase">{{ $row->status ?: '—' }}</span></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    @endif
                </div>
            </div>
        </div>
    </div>

    {{-- ─────────────── Other lifetime panels (P1) ─────────────── --}}
    <div class="row">
        <div class="col-lg-4">@include('apps.student360.partials.panel-wallet')</div>
        <div class="col-lg-4">@include('apps.student360.partials.panel-documents')</div>
        <div class="col-lg-4">@include('apps.student360.partials.panel-notes')</div>
    </div>

    {{-- ─────────────── Staff observations (P3 — app-owned, the write surface) ─────────────── --}}
    <div class="row">
        <div class="col-lg-8">@include('apps.student360.partials.panel-observations')</div>
    </div>

    {{-- ─────────────── Per-session academic record (P2) ─────────────── --}}
    <div id="academic" class="card shadow-sm border-0 mb-4">
        <div class="card-header bg-white">
            <div class="d-flex flex-wrap justify-content-between align-items-center">
                <strong><i class="fas fa-graduation-cap mr-1 text-success"></i> Academic Record</strong>
                <span class="text-muted small">
                    <i class="fas fa-info-circle mr-1"></i> The year switcher governs only Marks &amp; Attendance — lifetime panels above are unaffected.
                </span>
            </div>
        </div>
        <div class="card-body">
            @if($timeline->isEmpty())
                <p class="text-muted text-center mb-0 py-3">No sessions to show academic data for.</p>
            @else
                {{-- Year switcher --}}
                <div class="btn-group btn-group-sm flex-wrap mb-3" role="group" aria-label="Session switcher">
                    @foreach($timeline as $row)
                        @php $sid = (int) $row->academic_session_id; @endphp
                        <a href="{{ route('school.apps.s360.show', $student) }}?session_id={{ $sid }}#academic"
                           class="btn {{ $sid === $selectedSessionId ? 'btn-success' : 'btn-outline-secondary' }} mb-1">
                            {{ optional($row->academicSession)->name ?? ('Session #'.$sid) }}
                            @if(optional($row->academicSession)->is_current)
                                <span class="badge badge-light ml-1">Now</span>
                            @endif
                        </a>
                    @endforeach
                </div>

                @if($selectedSession)
                    <p class="text-muted small mb-3">
                        Showing <strong>{{ $selectedSession->name }}</strong>
                        @if($selectedSession->start_date && $selectedSession->end_date)
                            ({{ $selectedSession->start_date->format('d M Y') }} – {{ $selectedSession->end_date->format('d M Y') }})
                        @endif
                    </p>
                @endif

                <div class="row">
                    <div class="col-lg-7">@include('apps.student360.partials.panel-marks')</div>
                    <div class="col-lg-5">@include('apps.student360.partials.panel-attendance')</div>
                </div>
            @endif
        </div>
    </div>

    {{-- ─────────────── Lifecycle coverage (P4) ─────────────── --}}
    <h5 class="s360-section"><i class="fas fa-stream mr-2"></i>Lifecycle</h5>
    <div class="row">
        <div class="col-lg-3 col-md-6">@include('apps.student360.partials.panel-logistics')</div>
        <div class="col-lg-3 col-md-6">@include('apps.student360.partials.panel-health')</div>
        <div class="col-lg-3 col-md-6">@include('apps.student360.partials.panel-personal')</div>
        <div class="col-lg-3 col-md-6">@include('apps.student360.partials.panel-academics-extended')</div>
    </div>
    <div class="row">
        <div class="col-12">@include('apps.student360.partials.panel-engagement')</div>
    </div>

    </div>{{-- /.s360-wrap --}}

<style>
    /* ── Student 360 — one consistent, professional, dense system ─────── */
    .s360-wrap { font-size: 13px; color: #344050; }
    .s360-wrap .card { margin-bottom: 1.25rem; border: 1px solid #e9edf2; border-radius: 10px; box-shadow: 0 1px 2px rgba(16,24,40,.04); }
    .s360-wrap .card-header { background: #fff; border-bottom: 1px solid #eef1f5; padding: .6rem .9rem; }
    .s360-wrap .card-header strong { font-size: 13px; font-weight: 700; }
    .s360-wrap .card-body { padding: .85rem .9rem; }

    /* ── Header ── */
    .s360-wrap .s360-header { background: linear-gradient(180deg,#fbfcfe 0%,#fff 60%); }
    .s360-wrap .s360-avatar { width: 76px; height: 76px; border-radius: 12px; object-fit: cover; border: 1px solid #e6eaf0; background: #f4f6f9; }
    .s360-wrap .s360-name { font-size: 1.4rem; font-weight: 700; color: #1f2d3d; line-height: 1.2; }
    .s360-wrap .s360-name .badge { font-size: 11px; vertical-align: middle; }
    .s360-wrap .s360-name-sub { font-size: 12.5px; color: #8a94a6; margin-top: 2px; }
    .s360-wrap .s360-actions .btn { margin-left: .35rem; }

    /* Header info grid — aligned label/value, no chip clutter */
    .s360-wrap .s360-meta {
        display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
        gap: .55rem 1.5rem; margin-top: .95rem; padding-top: .85rem; border-top: 1px solid #eef1f5;
    }
    .s360-wrap .s360-meta .lbl { display: block; font-size: 10px; text-transform: uppercase; letter-spacing: .5px; color: #9aa4b2; font-weight: 600; }
    .s360-wrap .s360-meta .val { display: block; font-size: 13px; color: #1f2d3d; font-weight: 600; margin-top: 1px; }

    /* ── Stat cards: full colorful (no side stripe) ── */
    .s360-wrap .s360-stat { position: relative; overflow: hidden; height: 100%; border: none; border-radius: 12px; padding: .95rem 1.05rem; color: #fff; box-shadow: 0 2px 6px rgba(16,24,40,.12); }
    .s360-wrap .s360-stat-icon { position: absolute; top: 50%; right: .9rem; transform: translateY(-50%); font-size: 2.3rem; opacity: .28; color: #fff; }
    .s360-wrap .s360-stat-label { font-size: 10.5px; text-transform: uppercase; letter-spacing: .6px; color: rgba(255,255,255,.9); font-weight: 700; }
    .s360-wrap .s360-stat-val { font-size: 1.5rem; font-weight: 800; line-height: 1.25; margin-top: 3px; color: #fff; }
    .s360-wrap .s360-stat-secondary { background: linear-gradient(135deg, #6b7a90, #515d75); }
    .s360-wrap .s360-stat-success   { background: linear-gradient(135deg, #2ecc71, #25a259); }
    .s360-wrap .s360-stat-danger    { background: linear-gradient(135deg, #ef5d5a, #d63a36); }
    .s360-wrap .s360-stat-primary   { background: linear-gradient(135deg, #4d8af0, #3667ce); }

    /* ── One body type scale (tame the .small explosion) ── */
    .s360-wrap .small, .s360-wrap .list-group-item { font-size: 12.5px; }
    .s360-wrap h6 { font-size: 11px; font-weight: 700; letter-spacing: .3px; text-transform: uppercase; color: #7987a1; }

    /* ── One table density ── */
    .s360-wrap table td, .s360-wrap table th { padding: .45rem .6rem; font-size: 12.5px; vertical-align: middle; }
    .s360-wrap table thead th { font-size: 10.5px; text-transform: uppercase; letter-spacing: .3px; color: #7987a1; background: #f7f9fc; }

    /* ── Consistent section dividers ── */
    .s360-wrap .s360-section { font-size: 15px; font-weight: 700; color: #344050; margin: .25rem 0 1rem; padding-bottom: .45rem; border-bottom: 2px solid #e9edf2; }

    .s360-wrap .badge { font-weight: 600; }
</style>
@stop
