@extends('adminlte::page')

@section('title', 'OSM — Analytics')

@section('content_header')@stop

@section('css')
<style>
    .osm-an-card { background:#fff; border:1px solid #e2e8f0; border-radius:10px; padding:18px; margin-bottom:18px; }
    .osm-an-title { font-weight:700; color:#0f172a; margin-bottom:14px; }
    .osm-hbar-row { display:flex; align-items:center; margin-bottom:10px; font-size:0.85rem; }
    .osm-hbar-label { width:120px; color:#475569; flex-shrink:0; }
    .osm-hbar-track { flex:1; background:#f1f5f9; border-radius:5px; height:18px; overflow:hidden; }
    .osm-hbar-fill { height:100%; background:#7c3aed; border-radius:5px; }
    .osm-hbar-val { width:60px; text-align:right; color:#0f172a; font-weight:600; }
    .osm-diff-easy { background:#16a34a!important; } .osm-diff-mid { background:#d97706!important; } .osm-diff-hard { background:#e11d48!important; }
</style>
@stop

@section('content')
@include('school.osm.partials.header', ['activeTab' => 'reports'])

<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h4 class="font-weight-bold mb-0">Analytics — {{ $session->title }}</h4>
        <div class="text-muted" style="font-size:0.85rem;">{{ $session->subject->name ?? '—' }} · {{ $session->schoolClass->name ?? '—' }}@if($session->section) / {{ $session->section->name }}@endif</div>
    </div>
    <div>
        <a href="{{ route('school.osm.reports.evaluator', $session) }}" class="btn btn-sm btn-outline-secondary"><i class="fas fa-user-clock mr-1"></i> Evaluators</a>
        <a href="{{ route('school.osm.reports.index', ['session_id' => $session->id]) }}" class="btn btn-sm btn-outline-secondary"><i class="fas fa-table mr-1"></i> Report</a>
    </div>
</div>

<div class="row">
    <div class="col-6 col-md-3"><div class="osm-an-card text-center"><div class="text-muted small">Scored Papers</div><div class="h3 font-weight-bold mb-0">{{ $summary['scored'] }}</div></div></div>
    <div class="col-6 col-md-3"><div class="osm-an-card text-center"><div class="text-muted small">Average</div><div class="h3 font-weight-bold mb-0">{{ $summary['avg'] ?? '—' }}<small class="text-muted" style="font-size:0.9rem;"> ({{ $summary['avg_pct'] ?? '—' }}%)</small></div></div></div>
    <div class="col-6 col-md-3"><div class="osm-an-card text-center"><div class="text-muted small">Highest</div><div class="h3 font-weight-bold mb-0 text-success">{{ $summary['highest'] ?? '—' }}</div></div></div>
    <div class="col-6 col-md-3"><div class="osm-an-card text-center"><div class="text-muted small">Lowest</div><div class="h3 font-weight-bold mb-0 text-danger">{{ $summary['lowest'] ?? '—' }}</div></div></div>
</div>

<div class="row">
    <div class="col-lg-5">
        <div class="osm-an-card">
            <div class="osm-an-title"><i class="fas fa-chart-bar mr-1 text-muted"></i> Score Distribution</div>
            @foreach($buckets as $label => $count)
                <div class="osm-hbar-row">
                    <span class="osm-hbar-label">{{ $label }}</span>
                    <span class="osm-hbar-track"><span class="osm-hbar-fill" style="width: {{ (int) round($count / $maxBucket * 100) }}%"></span></span>
                    <span class="osm-hbar-val">{{ $count }}</span>
                </div>
            @endforeach
            @if($summary['scored'] === 0)<p class="text-muted small mb-0">No scored papers yet.</p>@endif
        </div>
    </div>
    <div class="col-lg-7">
        <div class="osm-an-card">
            <div class="osm-an-title"><i class="fas fa-tasks mr-1 text-muted"></i> Question Difficulty <small class="text-muted">(avg % of max — lower = harder)</small></div>
            @forelse($questionStats as $q)
                @php $cls = $q['pct'] === null ? '' : ($q['pct'] >= 66 ? 'osm-diff-easy' : ($q['pct'] >= 40 ? 'osm-diff-mid' : 'osm-diff-hard')); @endphp
                <div class="osm-hbar-row">
                    <span class="osm-hbar-label" title="{{ $q['label'] }}">Q{{ $q['number'] }}</span>
                    <span class="osm-hbar-track"><span class="osm-hbar-fill {{ $cls }}" style="width: {{ $q['pct'] ?? 0 }}%"></span></span>
                    <span class="osm-hbar-val">{{ $q['avg'] !== null ? $q['avg'] : '—' }}/{{ rtrim(rtrim(number_format($q['max'],2),'0'),'.') }}</span>
                </div>
            @empty
                <p class="text-muted small mb-0">No questions configured.</p>
            @endforelse
        </div>
    </div>
</div>
@stop
