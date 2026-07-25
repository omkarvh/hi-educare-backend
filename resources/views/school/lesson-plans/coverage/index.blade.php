@extends('adminlte::page')

@section('title', 'Lesson Plan Coverage')

@section('content_header')@stop

@section('content')
@include('school.lesson-plans.partials.header', ['activeTab' => 'coverage'])

@if(session('success'))
    <div class="alert alert-success alert-dismissible"><button type="button" class="close" data-dismiss="alert">×</button>{{ session('success') }}</div>
@endif
@if(session('error'))
    <div class="alert alert-danger alert-dismissible"><button type="button" class="close" data-dismiss="alert">×</button>{{ session('error') }}</div>
@endif

<div class="card shadow-sm">
    <div class="card-header bg-white d-flex justify-content-between align-items-center">
        <strong>Plans to reconcile <span class="text-muted small">(period started)</span></strong>
        <div class="btn-group btn-group-sm">
            <a href="{{ route('school.lesson-plans.coverage.index') }}" class="btn btn-outline-secondary {{ request('show') ? '' : 'active' }}">All</a>
            <a href="{{ route('school.lesson-plans.coverage.index', ['show' => 'pending']) }}" class="btn btn-outline-secondary {{ request('show') === 'pending' ? 'active' : '' }}">Needs marking</a>
        </div>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0 align-middle">
                <thead class="text-muted" style="font-size:0.74rem;text-transform:uppercase;letter-spacing:.4px;">
                    <tr>
                        <th>Plan</th>
                        <th>@term('class') / @term('subject')</th>
                        <th>Week</th>
                        <th style="width:180px;">Coverage</th>
                        <th class="text-right">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($plans as $p)
                        @php
                            $total = $p->topics_count ?: 0;
                            $done = $p->covered_count ?: 0;
                            $pct = $total > 0 ? (int) round($done / $total * 100) : 0;
                            $allDone = $p->pending_count === 0 && $total > 0;
                        @endphp
                        <tr>
                            <td>
                                <a href="{{ route('school.lesson-plans.coverage.show', $p) }}" style="font-weight:600;color:#0f172a;">{{ $p->title }}</a>
                                @if($allDone)<span class="badge badge-success ml-1"><i class="fas fa-check"></i></span>@endif
                            </td>
                            <td style="font-size:0.82rem;">{{ $p->schoolClass->name ?? '—' }}@if($p->section)/{{ $p->section->name }}@endif<div class="text-muted" style="font-size:0.74rem;">{{ $p->subject->name ?? '' }}</div></td>
                            <td style="font-size:0.82rem;">{{ $p->week_start_date?->format('d M') }} – {{ $p->week_end_date?->format('d M') }}</td>
                            <td>
                                <div class="progress" style="height:16px;">
                                    <div class="progress-bar {{ $pct >= 80 ? 'bg-success' : ($pct >= 50 ? 'bg-warning' : 'bg-danger') }}" style="width:{{ $pct }}%;">{{ $pct }}%</div>
                                </div>
                                <div class="text-muted" style="font-size:0.72rem;">{{ $done }}/{{ $total }} covered · {{ $p->pending_count }} pending</div>
                            </td>
                            <td class="text-right"><a href="{{ route('school.lesson-plans.coverage.show', $p) }}" class="btn btn-sm {{ $allDone ? 'btn-outline-secondary' : 'btn-primary' }}"><i class="fas fa-clipboard-check mr-1"></i> {{ $allDone ? 'Review' : 'Mark coverage' }}</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-muted py-4"><i class="fas fa-clipboard-check fa-2x d-block mb-2" style="opacity:.25;"></i>No completed-week plans to reconcile yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    @if($plans->hasPages())<div class="card-footer bg-white">{{ $plans->links() }}</div>@endif
</div>
@stop
