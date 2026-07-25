@extends('adminlte::page')

@section('title', 'Syllabus Completion Report')

@section('content_header')@stop

@php
    $barColor = fn($pct) => $pct >= 80 ? 'bg-success' : ($pct >= 60 ? 'bg-warning' : 'bg-danger');
@endphp

@section('content')
@include('school.lesson-plans.partials.header', ['activeTab' => 'reports'])

<div class="card shadow-sm mb-3">
    <div class="card-body">
        <form method="GET" class="form-row align-items-end">
            <div class="col-md-3 mb-2">
                <label class="small text-muted mb-1">@term('class')</label>
                <select name="class_id" id="lp-report-class" class="form-control form-control-sm"
                        onchange="document.getElementById('lp-report-subject').value=''; this.form.submit();">
                    <option value="">All classes</option>
                    @foreach($classes as $c)<option value="{{ $c->id }}" @selected((string)request('class_id')===(string)$c->id)>{{ $c->name }}</option>@endforeach
                </select>
            </div>
            <div class="col-md-3 mb-2">
                <label class="small text-muted mb-1">@term('subject')</label>
                <select name="subject_id" id="lp-report-subject" class="form-control form-control-sm" @disabled(!request('class_id'))>
                    <option value="">{{ request('class_id') ? 'All subjects' : 'Select a class first' }}</option>
                    @foreach($subjects as $s)<option value="{{ $s->id }}" @selected((string)request('subject_id')===(string)$s->id)>{{ $s->name }}</option>@endforeach
                </select>
            </div>
            @unless($isTeacher)
            <div class="col-md-3 mb-2">
                <label class="small text-muted mb-1">Teacher</label>
                <select name="staff_id" class="form-control form-control-sm">
                    <option value="">All teachers</option>
                    @foreach($teachers as $t)<option value="{{ $t->id }}" @selected((string)request('staff_id')===(string)$t->id)>{{ $t->user->name ?? ('Staff #'.$t->id) }}</option>@endforeach
                </select>
            </div>
            @endunless
            <div class="col-md-3 mb-2">
                <button class="btn btn-sm btn-dark"><i class="fas fa-filter mr-1"></i> Apply</button>
                <a href="{{ route('school.lesson-plans.reports.pdf', request()->query()) }}" class="btn btn-sm btn-outline-danger"><i class="fas fa-file-pdf mr-1"></i> PDF</a>
            </div>
        </form>
    </div>
</div>

@if($overall['total'] === 0)
    <div class="card shadow-sm"><div class="card-body text-center text-muted py-5"><i class="fas fa-chart-line fa-2x d-block mb-2" style="opacity:.25;"></i>No completed-week coverage data for these filters yet.</div></div>
@else
<div class="row">
    <div class="col-lg-4 mb-3">
        <div class="card shadow-sm h-100">
            <div class="card-body text-center">
                <h6 class="text-uppercase text-muted" style="font-size:0.72rem;letter-spacing:.5px;">Overall syllabus completion</h6>
                <div style="font-size:3rem;font-weight:700;color:#0f172a;line-height:1;">{{ $overall['pct'] }}%</div>
                <div class="progress my-2" style="height:10px;"><div class="progress-bar {{ $barColor($overall['pct']) }}" style="width:{{ $overall['pct'] }}%;"></div></div>
                <div class="d-flex justify-content-center flex-wrap" style="gap:4px 10px;font-size:0.78rem;">
                    <span class="text-success">● {{ $overall['covered'] }} covered</span>
                    <span class="text-warning">● {{ $overall['partial'] }} partial</span>
                    <span class="text-danger">● {{ $overall['not'] }} not covered</span>
                    <span class="text-muted">● {{ $overall['pending'] }} pending</span>
                </div>
                <div class="text-muted mt-1" style="font-size:0.72rem;">{{ $overall['total'] }} planned topics (weeks ended)</div>
            </div>
        </div>
    </div>
    <div class="col-lg-8 mb-3">
        @if($chronic->isNotEmpty())
            <div class="card shadow-sm border-danger h-100">
                <div class="card-header bg-danger text-white py-2"><strong><i class="fas fa-exclamation-triangle mr-1"></i> Chronic non-coverage (below {{ $threshold }}%)</strong></div>
                <div class="card-body py-2">
                    @foreach($chronic as $name => $s)
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <span>{{ $name }}</span>
                            <span><span class="badge badge-danger">{{ $s['pct'] }}%</span> <span class="text-muted small">{{ $s['not'] }} not covered / {{ $s['total'] }}</span></span>
                        </div>
                    @endforeach
                </div>
            </div>
        @else
            <div class="card shadow-sm h-100"><div class="card-body d-flex align-items-center justify-content-center text-muted"><i class="fas fa-check-circle text-success mr-2"></i> No chronic non-coverage flagged.</div></div>
        @endif
    </div>
</div>

<div class="row">
    @foreach(['By class' => $byClass, 'By subject' => $bySubject, 'By teacher' => $byTeacher] as $label => $group)
        @if(!($isTeacher && $label === 'By teacher'))
        <div class="col-lg-4 mb-3">
            <div class="card shadow-sm h-100">
                <div class="card-header bg-white py-2"><strong>{{ $label }}</strong></div>
                <div class="card-body p-0">
                    <table class="table table-sm mb-0">
                        <tbody>
                            @forelse($group as $name => $s)
                                <tr>
                                    <td style="font-size:0.82rem;">{{ $name }}<div class="progress mt-1" style="height:6px;"><div class="progress-bar {{ $barColor($s['pct']) }}" style="width:{{ $s['pct'] }}%;"></div></div></td>
                                    <td class="text-right" style="width:60px;"><strong>{{ $s['pct'] }}%</strong><div class="text-muted" style="font-size:0.68rem;">{{ $s['total'] }} top.</div></td>
                                </tr>
                            @empty
                                <tr><td class="text-muted small text-center py-2">No data</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        @endif
    @endforeach
</div>

<div class="card shadow-sm">
    <div class="card-header bg-white py-2"><strong>Per-plan completion</strong> <span class="text-muted small">(lowest first)</span></div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-sm table-hover mb-0">
                <thead class="text-muted" style="font-size:0.72rem;text-transform:uppercase;">
                    <tr><th>Plan</th><th>@term('class')</th><th>@term('subject')</th>@unless($isTeacher)<th>Teacher</th>@endunless<th>Week</th><th class="text-center">Topics</th><th style="width:120px;">Completion</th></tr>
                </thead>
                <tbody>
                    @foreach($planRows as $r)
                        <tr>
                            <td style="font-size:0.82rem;">{{ $r['title'] }}</td>
                            <td style="font-size:0.8rem;">{{ $r['class'] }}</td>
                            <td style="font-size:0.8rem;">{{ $r['subject'] }}</td>
                            @unless($isTeacher)<td style="font-size:0.8rem;">{{ $r['teacher'] }}</td>@endunless
                            <td style="font-size:0.8rem;">{{ $r['week'] }}</td>
                            <td class="text-center">{{ $r['stats']['total'] }}</td>
                            <td><div class="progress" style="height:14px;"><div class="progress-bar {{ $barColor($r['stats']['pct']) }}" style="width:{{ $r['stats']['pct'] }}%;">{{ $r['stats']['pct'] }}%</div></div></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endif
@stop
