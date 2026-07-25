@extends('adminlte::page')

@section('title', 'OSM Dashboard')

@section('content_header')@stop

@section('css')
<style>
    .osm-card { font-family:'Inter',sans-serif; background:#fcfbff; border-radius:12px; border:1px solid #ece9f5; box-shadow:0 2px 5px rgba(0,0,0,0.04); margin-bottom:20px; }
    .osm-stat-card { display:flex; align-items:center; padding:18px 20px; transition:transform .2s ease, box-shadow .2s ease; }
    .osm-stat-card:hover { transform:translateY(-4px); box-shadow:0 8px 15px rgba(0,0,0,0.05); }
    .osm-stat-icon { width:48px; height:48px; border-radius:8px; display:flex; align-items:center; justify-content:center; font-size:1.4rem; margin-right:15px; flex-shrink:0; }
    .osm-bg-violet{background:#ede9fe;color:#7c3aed;} .osm-bg-sky{background:#e0f2fe;color:#0284c7;}
    .osm-bg-emerald{background:#d1fae5;color:#059669;} .osm-bg-amber{background:#fef3c7;color:#d97706;}
    .osm-bg-rose{background:#ffe4e6;color:#e11d48;} .osm-bg-slate{background:#f1f5f9;color:#64748b;}
    .osm-stat-value { font-size:1.7rem; font-weight:800; color:#0f172a; line-height:1.1; margin-top:5px; }
    .osm-stat-label { font-size:0.72rem; color:#64748b; font-weight:600; text-transform:uppercase; letter-spacing:0.5px; }
    .osm-stat-sub { font-size:0.74rem; margin-top:4px; }
    .osm-section-title { font-size:1.02rem; font-weight:700; color:#0f172a; padding:16px 20px; border-bottom:1px solid #e2e8f0; display:flex; justify-content:space-between; align-items:center; }
    .osm-row { display:flex; align-items:center; justify-content:space-between; padding:13px 20px; border-bottom:1px solid #f1f5f9; }
    .osm-row:last-child { border-bottom:none; }
    .osm-empty { text-align:center; padding:30px 15px; color:#94a3b8; }
    .osm-empty i { font-size:2.2rem; opacity:0.25; display:block; margin-bottom:8px; }
    .osm-badge { font-size:0.66rem; font-weight:700; text-transform:uppercase; letter-spacing:.4px; padding:3px 8px; border-radius:6px; white-space:nowrap; }
    .osm-table { width:100%; font-size:0.85rem; }
    .osm-table thead th { font-size:0.68rem; text-transform:uppercase; letter-spacing:.4px; color:#94a3b8; font-weight:700; padding:10px 14px; border-bottom:1px solid #e2e8f0; }
    .osm-table tbody td { padding:11px 14px; border-bottom:1px solid #f1f5f9; vertical-align:middle; }
    .osm-table tbody tr:hover { background:#faf8ff; }
    .osm-mini { height:6px; border-radius:4px; background:#eef2f7; overflow:hidden; min-width:80px; }
    .osm-mini > span { display:block; height:100%; background:#7c3aed; }
    .osm-lead { display:flex; align-items:center; justify-content:space-between; padding:10px 20px; border-bottom:1px solid #f1f5f9; font-size:0.85rem; }
    .osm-rank { width:22px; height:22px; border-radius:50%; background:#ede9fe; color:#7c3aed; font-weight:700; font-size:0.72rem; display:inline-flex; align-items:center; justify-content:center; margin-right:8px; }
    .osm-chart-wrap { padding:16px 20px; }
</style>
@stop

@php
    $statusColors = [
        'draft'=>'osm-bg-slate','uploading'=>'osm-bg-sky','ready'=>'osm-bg-sky',
        'evaluating'=>'osm-bg-amber','moderation'=>'osm-bg-violet','completed'=>'osm-bg-emerald','archived'=>'osm-bg-slate',
    ];
    $sheetStatusMeta = [
        'pending'=>['#64748b','Pending'], 'assigned'=>['#0284c7','Assigned'], 'evaluating'=>['#d97706','Evaluating'],
        'evaluated'=>['#059669','Evaluated'], 'moderation'=>['#7c3aed','Moderation'], 'finalized'=>['#16a34a','Finalized'],
        'rejected'=>['#e11d48','Rejected'],
    ];
@endphp

@section('content')
@include('school.osm.partials.header', ['activeTab' => 'dashboard'])

@if(session('success'))
    <div class="alert alert-success alert-dismissible"><button type="button" class="close" data-dismiss="alert">×</button>{{ session('success') }}</div>
@endif

<div class="pb-4">
    {{-- ============ STAT CARDS ============ --}}
    <div class="row mb-1">
        <div class="col-6 col-lg-3">
            <div class="osm-card osm-stat-card h-100">
                <div class="osm-stat-icon osm-bg-violet"><i class="fas fa-layer-group"></i></div>
                <div>
                    <div class="osm-stat-label">Sessions This Year</div>
                    <div class="osm-stat-value">{{ number_format($sessionCount) }}</div>
                    <div class="osm-stat-sub text-muted">{{ number_format($totalSessions) }} total · {{ number_format($activeSessions) }} active</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="osm-card osm-stat-card h-100" style="border-right:4px solid #7c3aed;">
                <div class="osm-stat-icon osm-bg-amber"><i class="fas fa-hourglass-half"></i></div>
                <div>
                    <div class="osm-stat-label">Papers Pending</div>
                    <div class="osm-stat-value">{{ number_format($pendingSheets) }}</div>
                    <div class="osm-stat-sub text-muted">of {{ number_format($totalSheets) }} total @if($rejectedSheets)· <span class="text-danger">{{ number_format($rejectedSheets) }} rejected</span>@endif</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="osm-card osm-stat-card h-100">
                <div class="osm-stat-icon osm-bg-emerald"><i class="fas fa-check-double"></i></div>
                <div>
                    <div class="osm-stat-label">Evaluated Today</div>
                    <div class="osm-stat-value">{{ number_format($evaluatedToday) }}</div>
                    <div class="osm-stat-sub text-success">{{ number_format($completedSessions) }} sessions done</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="osm-card osm-stat-card h-100">
                <div class="osm-stat-icon osm-bg-sky"><i class="fas fa-stopwatch"></i></div>
                <div>
                    <div class="osm-stat-label">Avg Evaluation Time</div>
                    <div class="osm-stat-value">{{ $avgEvalMinutes !== null ? $avgEvalMinutes : '—' }}<span style="font-size:0.9rem;font-weight:600;"> {{ $avgEvalMinutes !== null ? 'min' : '' }}</span></div>
                    <div class="osm-stat-sub text-muted">per paper @if($avgScorePct !== null)· avg score <strong>{{ $avgScorePct }}%</strong>@endif</div>
                </div>
            </div>
        </div>
    </div>

    {{-- Overall progress --}}
    <div class="osm-card p-3 mb-3">
        <div class="d-flex justify-content-between mb-1" style="font-size:0.85rem;font-weight:600;color:#475569;">
            <span><i class="fas fa-tasks mr-1 text-muted"></i> Overall evaluation progress</span>
            <span>{{ $progressPct }}%</span>
        </div>
        <div class="progress" style="height:10px;border-radius:6px;">
            <div class="progress-bar" role="progressbar" style="width: {{ $progressPct }}%;background:#7c3aed;"></div>
        </div>
    </div>

    {{-- ============ CHARTS ROW ============ --}}
    <div class="row">
        <div class="col-lg-8">
            <div class="osm-card">
                <div class="osm-section-title">Evaluation activity <small class="text-muted" style="font-weight:500;">last 7 days</small></div>
                <div class="osm-chart-wrap"><canvas id="osmTrendChart" height="90"></canvas></div>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="osm-card h-100">
                <div class="osm-section-title">Papers by status</div>
                @if($sheetStatusBreakdown->sum() > 0)
                    <div class="osm-chart-wrap"><canvas id="osmStatusChart" height="160"></canvas></div>
                    <div class="px-3 pb-3">
                        @foreach($sheetStatusMeta as $key => [$color, $label])
                            @if(($sheetStatusBreakdown[$key] ?? 0) > 0)
                                <span class="mr-2" style="font-size:0.74rem;"><i class="fas fa-circle" style="color:{{ $color }};font-size:0.6rem;"></i> {{ $label }} ({{ $sheetStatusBreakdown[$key] }})</span>
                            @endif
                        @endforeach
                    </div>
                @else
                    <div class="osm-empty"><i class="fas fa-file-alt"></i>No answer sheets yet.</div>
                @endif
            </div>
        </div>
    </div>

    {{-- ============ EVALUATORS + ATTENTION ============ --}}
    <div class="row">
        <div class="col-lg-6">
            <div class="osm-card">
                <div class="osm-section-title">Top evaluators</div>
                @forelse($topEvaluators as $i => $ev)
                    <div class="osm-lead">
                        <div><span class="osm-rank">{{ $i + 1 }}</span> <strong>{{ $ev['name'] }}</strong></div>
                        <div class="text-muted" style="font-size:0.8rem;">
                            <span class="text-dark font-weight-bold">{{ $ev['count'] }}</span> papers
                            @if($ev['avgMin'] !== null)· {{ $ev['avgMin'] }} min/paper @endif
                        </div>
                    </div>
                @empty
                    <div class="osm-empty"><i class="fas fa-user-check"></i>No evaluations completed yet.</div>
                @endforelse
            </div>
        </div>
        <div class="col-lg-6">
            <div class="osm-card">
                <div class="osm-section-title">Needs attention</div>
                @forelse($attention as $a)
                    <div class="osm-row">
                        <div>
                            <div style="font-weight:600;color:#0f172a;">
                                @can('osm.session.manage')<a href="{{ route('school.osm.sessions.show', $a['session']) }}" style="color:#0f172a;">{{ $a['session']->title }}</a>@else{{ $a['session']->title }}@endcan
                            </div>
                            <div class="text-muted" style="font-size:0.76rem;">
                                {{ $a['session']->subject->name ?? '—' }} · {{ $a['session']->schoolClass->name ?? '—' }}
                                @if($a['deadline']) · due {{ $a['deadline']->format('M j') }}@endif
                            </div>
                        </div>
                        <div class="text-right">
                            <span class="osm-badge osm-bg-amber">{{ $a['pending'] }} pending</span>
                            @if($a['overdue'])<div><span class="osm-badge osm-bg-rose mt-1">Overdue</span></div>@endif
                        </div>
                    </div>
                @empty
                    <div class="osm-empty"><i class="fas fa-mug-hot"></i>Nothing pending — all caught up.</div>
                @endforelse
            </div>
        </div>
    </div>

    {{-- ============ SESSIONS TABLE (filter + paginate) ============ --}}
    <div class="osm-card">
        <div class="osm-section-title">
            <span>All sessions</span>
            <form method="GET" class="form-inline" style="gap:6px;">
                <input type="text" name="q" value="{{ request('q') }}" class="form-control form-control-sm" placeholder="Search title…" style="max-width:160px;">
                <select name="status" class="form-control form-control-sm">
                    <option value="">All statuses</option>
                    @foreach(['draft','uploading','ready','evaluating','moderation','completed','archived'] as $st)
                        <option value="{{ $st }}" @selected(request('status')===$st)>{{ ucfirst($st) }}</option>
                    @endforeach
                </select>
                <select name="class_id" class="form-control form-control-sm">
                    <option value="">All classes</option>
                    @foreach($classes as $c)
                        <option value="{{ $c->id }}" @selected((string)request('class_id')===(string)$c->id)>{{ $c->name }}</option>
                    @endforeach
                </select>
                <button class="btn btn-sm btn-outline-secondary"><i class="fas fa-filter"></i></button>
                @if(request()->hasAny(['q','status','class_id']))
                    <a href="{{ route('school.osm.dashboard') }}" class="btn btn-sm btn-link text-muted">Reset</a>
                @endif
            </form>
        </div>
        <div class="table-responsive">
            <table class="osm-table">
                <thead>
                    <tr><th>Session</th><th>@term('class') · @term('subject')</th><th class="text-center">Sheets</th><th style="min-width:160px;">Progress</th><th>Status</th><th></th></tr>
                </thead>
                <tbody>
                    @forelse($recentSessions as $s)
                        @php $pct = $s->answer_sheets_count > 0 ? (int) round($s->evaluated_sheets_count / $s->answer_sheets_count * 100) : 0; @endphp
                        <tr>
                            <td>
                                <div style="font-weight:600;color:#0f172a;">
                                    @can('osm.session.manage')<a href="{{ route('school.osm.sessions.show', $s) }}" style="color:#0f172a;">{{ $s->title }}</a>@else{{ $s->title }}@endcan
                                </div>
                                <div class="text-muted" style="font-size:0.74rem;">{{ $s->created_at?->format('M j, Y') }}</div>
                            </td>
                            <td class="text-muted">
                                {{ $s->schoolClass->name ?? '—' }}@if($s->section) / {{ $s->section->name }}@endif
                                <div style="font-size:0.74rem;">{{ $s->subject->name ?? '—' }}</div>
                            </td>
                            <td class="text-center font-weight-bold">{{ $s->answer_sheets_count }}</td>
                            <td>
                                <div class="d-flex align-items-center" style="gap:8px;">
                                    <div class="osm-mini flex-grow-1"><span style="width:{{ $pct }}%;"></span></div>
                                    <small class="text-muted" style="white-space:nowrap;">{{ $s->evaluated_sheets_count }}/{{ $s->answer_sheets_count }}</small>
                                </div>
                            </td>
                            <td><span class="osm-badge {{ $statusColors[$s->status] ?? 'osm-bg-slate' }}">{{ str_replace('_',' ',$s->status) }}</span></td>
                            <td class="text-right">
                                @can('osm.session.manage')
                                    <a href="{{ route('school.osm.sessions.show', $s) }}" class="btn btn-xs btn-outline-secondary" title="Open"><i class="fas fa-arrow-right"></i></a>
                                @endcan
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6"><div class="osm-empty"><i class="fas fa-pen-nib"></i>No evaluation sessions found.
                            @can('osm.session.manage')<a href="{{ route('school.osm.sessions.create') }}">Create one</a>.@endcan</div></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($recentSessions->hasPages())
            <div class="px-3 py-2">{{ $recentSessions->links() }}</div>
        @endif
    </div>
</div>
@stop

@section('js')
<script src="{{ asset('local-cdn-cache/cdn-jsdelivr-net-chart.umd.min.js') }}"></script>
<script>
$(function () {
    if (typeof Chart === 'undefined') return;

    // ---- 7-day evaluation trend ----
    var trend = @json($trend->values());
    var tctx = document.getElementById('osmTrendChart');
    if (tctx) {
        new Chart(tctx, {
            type: 'bar',
            data: {
                labels: trend.map(function (d) { return d.label; }),
                datasets: [{
                    label: 'Papers evaluated',
                    data: trend.map(function (d) { return d.count; }),
                    backgroundColor: '#c4b5fd',
                    hoverBackgroundColor: '#7c3aed',
                    borderRadius: 6,
                    maxBarThickness: 46
                }]
            },
            options: {
                responsive: true, maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: { callbacks: { title: function (i) { return trend[i[0].dataIndex].date; } } }
                },
                scales: { y: { beginAtZero: true, ticks: { precision: 0 }, grid: { color: '#f1f5f9' } }, x: { grid: { display: false } } }
            }
        });
    }

    // ---- Papers by status doughnut ----
    var statusData = @json($sheetStatusBreakdown);
    var meta = @json($sheetStatusMeta);
    var sctx = document.getElementById('osmStatusChart');
    if (sctx) {
        var labels = [], values = [], colors = [];
        Object.keys(meta).forEach(function (k) {
            if (statusData[k]) { labels.push(meta[k][1]); values.push(statusData[k]); colors.push(meta[k][0]); }
        });
        new Chart(sctx, {
            type: 'doughnut',
            data: { labels: labels, datasets: [{ data: values, backgroundColor: colors, borderWidth: 2, borderColor: '#fff' }] },
            options: { responsive: true, maintainAspectRatio: false, cutout: '62%', plugins: { legend: { display: false } } }
        });
    }
});
</script>
@stop
