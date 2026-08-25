@extends('adminlte::page')

@section('title', 'Lead Dashboard')

@section('content')
    @include('school.lead.partials.header', ['activeTab' => 'dashboard'])
    @include('school.partials._alerts')

    <style>
        .lead-stat { background:#fff; border:1px solid #e5e7eb; border-radius:10px; padding:16px 18px; height:100%; }
        .lead-stat .v { font-size:1.7rem; font-weight:700; color:#0f172a; line-height:1.1; }
        .lead-stat .l { color:#64748b; font-size:.8rem; margin-top:2px; }
        .lead-stat .i { width:38px;height:38px;border-radius:9px;display:inline-flex;align-items:center;justify-content:center;font-size:1rem; }
        .funnel-row { display:flex; align-items:center; gap:12px; margin-bottom:10px; }
        .funnel-label { flex:0 0 160px; font-size:.83rem; color:#334155; font-weight:500; display:flex; align-items:center; gap:8px; }
        .funnel-dot { width:10px;height:10px;border-radius:50%; flex:0 0 10px; }
        .funnel-bar-wrap { flex:1 1 auto; background:#f1f5f9; border-radius:6px; height:26px; overflow:hidden; }
        .funnel-bar { height:100%; border-radius:6px; display:flex; align-items:center; padding:0 10px; color:#fff; font-size:.78rem; font-weight:600; min-width:34px; transition:width .4s; }
    </style>

    {{-- Stat cards --}}
    <div class="row">
        <div class="col-6 col-md-4 col-xl-2 mb-3"><div class="lead-stat"><span class="i" style="background:#eef2ff;color:#4f46e5"><i class="fas fa-users"></i></span><div class="v mt-2">{{ number_format($total) }}</div><div class="l">Total leads</div></div></div>
        <div class="col-6 col-md-4 col-xl-2 mb-3"><div class="lead-stat"><span class="i" style="background:#dcfce7;color:#16a34a"><i class="fas fa-user-graduate"></i></span><div class="v mt-2">{{ number_format($converted) }}</div><div class="l">Converted</div></div></div>
        <div class="col-6 col-md-4 col-xl-2 mb-3"><div class="lead-stat"><span class="i" style="background:#e0f2fe;color:#0ea5e9"><i class="fas fa-percentage"></i></span><div class="v mt-2">{{ $conversionRate }}%</div><div class="l">Conversion rate</div></div></div>
        <div class="col-6 col-md-4 col-xl-2 mb-3"><div class="lead-stat"><span class="i" style="background:#fef3c7;color:#d97706"><i class="fas fa-bell"></i></span><div class="v mt-2">{{ number_format($openTasks) }}</div><div class="l">Open tasks @if($overdueTasks > 0)<span class="text-danger">· {{ $overdueTasks }} overdue</span>@endif</div></div></div>
        <div class="col-6 col-md-4 col-xl-2 mb-3"><div class="lead-stat"><span class="i" style="background:#f3e8ff;color:#8b5cf6"><i class="fas fa-calendar-plus"></i></span><div class="v mt-2">{{ number_format($newThisMonth) }}</div><div class="l">New this month</div></div></div>
        <div class="col-6 col-md-4 col-xl-2 mb-3"><div class="lead-stat"><span class="i" style="background:#dcfce7;color:#16a34a"><i class="fas fa-check-double"></i></span><div class="v mt-2">{{ number_format($convertedThisMonth) }}</div><div class="l">Enrolled this month</div></div></div>
    </div>

    <div class="row">
        {{-- Funnel --}}
        <div class="col-lg-8 mb-3">
            <div class="card tpl-card h-100">
                <div class="card-body">
                    <h6 style="font-weight:700" class="mb-3"><i class="fas fa-filter mr-1" style="color:#4f46e5"></i> Admission funnel</h6>
                    @foreach($stages as $stage)
                        @php($c = $stageCounts[$stage->id] ?? 0)
                        <div class="funnel-row">
                            <div class="funnel-label"><span class="funnel-dot" style="background:{{ $stage->color ?? '#64748b' }}"></span>{{ $stage->name }}</div>
                            <div class="funnel-bar-wrap">
                                <div class="funnel-bar" style="width: {{ max(4, round(($c / $maxStageCount) * 100)) }}%; background: {{ $stage->color ?? '#64748b' }}">{{ $c }}</div>
                            </div>
                        </div>
                    @endforeach
                    @if($total === 0)
                        <p class="text-muted text-center py-3 mb-0" style="font-size:.85rem">No leads yet. They'll appear here as enquiries come in.</p>
                    @endif
                </div>
            </div>
        </div>

        {{-- Source breakdown --}}
        <div class="col-lg-4 mb-3">
            <div class="card tpl-card h-100">
                <div class="card-body">
                    <h6 style="font-weight:700" class="mb-3"><i class="fas fa-bullseye mr-1" style="color:#4f46e5"></i> Lead sources</h6>
                    @forelse($sources as $s)
                        <div class="d-flex justify-content-between align-items-center py-1 border-bottom" style="font-size:.85rem">
                            <span>{{ $s['name'] }}</span>
                            <span class="lead-badge" style="background:#eef2ff;color:#4f46e5;font-weight:600;padding:1px 9px;border-radius:20px">{{ $s['count'] }}</span>
                        </div>
                    @empty
                        <p class="text-muted" style="font-size:.83rem">No attributed sources yet.</p>
                    @endforelse
                    @if($unattributed > 0)
                        <div class="d-flex justify-content-between align-items-center py-1" style="font-size:.85rem">
                            <span class="text-muted">Unattributed</span>
                            <span class="lead-badge" style="background:#f1f5f9;color:#64748b;font-weight:600;padding:1px 9px;border-radius:20px">{{ $unattributed }}</span>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    {{-- The whole journey at a glance, with live counts per phase. --}}
    <div class="row">
        <div class="col-12 mb-3">
            @include('school.lead.partials.flow-diagram')
        </div>
    </div>
@stop
