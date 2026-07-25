@extends('adminlte::page')

@section('title', 'Lesson Planner — Dashboard')

@section('content_header')@stop

@php
    $cards = [
        ['label' => 'Total plans',     'value' => $totalPlans,     'icon' => 'fa-clipboard-list', 'color' => '#0284c7'],
        ['label' => 'Drafts',          'value' => $draftPlans,     'icon' => 'fa-pencil-alt',     'color' => '#64748b'],
        ['label' => 'Pending review',  'value' => $pendingPlans,   'icon' => 'fa-hourglass-half', 'color' => '#d97706'],
        ['label' => 'Approved',        'value' => $approvedPlans,  'icon' => 'fa-check-circle',   'color' => '#16a34a'],
        ['label' => 'Needs revision',  'value' => $rejectedPlans,  'icon' => 'fa-undo',           'color' => '#dc2626'],
        ['label' => 'This week',       'value' => $thisWeekPlans,  'icon' => 'fa-calendar-week',  'color' => '#7c3aed'],
    ];
@endphp

@section('content')
@include('school.lesson-plans.partials.header', ['activeTab' => 'dashboard'])

@if(session('success'))
    <div class="alert alert-success alert-dismissible"><button type="button" class="close" data-dismiss="alert">×</button>{{ session('success') }}</div>
@endif
@if(session('error'))
    <div class="alert alert-danger alert-dismissible"><button type="button" class="close" data-dismiss="alert">×</button>{{ session('error') }}</div>
@endif

<div class="row">
    @foreach($cards as $c)
        <div class="col-md-4 col-xl-2 col-6 mb-3">
            <div class="card shadow-sm h-100 border-0">
                <div class="card-body py-3">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <div class="text-muted" style="font-size:0.72rem;text-transform:uppercase;letter-spacing:.4px;">{{ $c['label'] }}</div>
                            <div style="font-size:1.6rem;font-weight:700;color:#0f172a;">{{ $c['value'] }}</div>
                        </div>
                        <i class="fas {{ $c['icon'] }} fa-lg" style="color:{{ $c['color'] }};opacity:.85;"></i>
                    </div>
                </div>
            </div>
        </div>
    @endforeach
</div>

<div class="row">
    <div class="col-lg-8 mb-3">
        <div class="card shadow-sm h-100">
            <div class="card-header bg-white"><strong>Recent lesson plans</strong></div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0 align-middle">
                        <thead class="text-muted" style="font-size:0.72rem;text-transform:uppercase;letter-spacing:.4px;">
                            <tr>
                                <th>Plan</th>
                                @unless($isTeacher)<th>Teacher</th>@endunless
                                <th>Week</th>
                                <th class="text-center">Topics</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($recentList as $p)
                                <tr>
                                    <td>
                                        <a href="{{ route('school.lesson-plans.plans.show', $p) }}" style="font-weight:600;color:#0f172a;">{{ $p->title }}</a>
                                        <div class="text-muted" style="font-size:0.74rem;">{{ $p->schoolClass->name ?? '—' }}@if($p->section) / {{ $p->section->name }}@endif · {{ $p->subject->name ?? '' }}</div>
                                    </td>
                                    @unless($isTeacher)<td style="font-size:0.82rem;">{{ $p->staff->user->name ?? '—' }}</td>@endunless
                                    <td style="font-size:0.82rem;">{{ $p->week_start_date?->format('d M') }} – {{ $p->week_end_date?->format('d M') }}</td>
                                    <td class="text-center">{{ $p->topics_count ?? 0 }}</td>
                                    <td>@include('school.lesson-plans.plans._status', ['status' => $p->status])</td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="text-center text-muted py-4"><i class="fas fa-clipboard-list fa-2x d-block mb-2" style="opacity:.25;"></i>No lesson plans yet. <a href="{{ route('school.lesson-plans.plans.create') }}">Create your first one</a>.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-4 mb-3">
        <div class="card shadow-sm mb-3">
            <div class="card-header bg-white"><strong>{{ $isTeacher ? 'Awaiting my review (HOD)' : 'Awaiting final approval' }}</strong></div>
            <div class="card-body text-center py-4">
                <div style="font-size:2.4rem;font-weight:700;color:#d97706;">{{ $isTeacher ? $awaitingMyReview : $awaitingApproval }}</div>
                <div class="text-muted small">plan(s) pending action</div>
            </div>
        </div>
        <div class="card shadow-sm">
            <div class="card-header bg-white"><strong>Syllabus coverage</strong></div>
            <div class="card-body text-center py-4">
                @if($coveragePct === null)
                    <div class="text-muted small py-2"><i class="fas fa-seedling fa-lg d-block mb-2" style="opacity:.4;"></i>Coverage appears here once weeks end and topics are marked covered.</div>
                @else
                    <div style="font-size:2.4rem;font-weight:700;color:#16a34a;">{{ $coveragePct }}%</div>
                    <div class="text-muted small">topics covered vs. planned (reconciled)</div>
                    @if($notCoveredCount > 0)
                        <div class="mt-2"><span class="badge badge-danger"><i class="fas fa-exclamation-triangle mr-1"></i>{{ $notCoveredCount }} topic(s) not covered</span></div>
                    @endif
                @endif
                @can('lesson_plan.report.view')
                    <a href="{{ route('school.lesson-plans.reports.index') }}" class="btn btn-sm btn-outline-secondary mt-3"><i class="fas fa-chart-line mr-1"></i> Full report</a>
                @endcan
            </div>
        </div>
    </div>
</div>
@stop
