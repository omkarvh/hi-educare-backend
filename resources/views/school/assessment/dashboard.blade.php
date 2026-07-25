@extends('adminlte::page')

@section('title', 'Assessment')

@section('content_header')@stop

@section('content')
@include('school.assessment.partials.header', ['activeTab' => 'dashboard'])
@include('school.assessment.partials.flash')

<div class="pb-4">
    {{-- ============ STAT CARDS ============ --}}
    <div class="row mb-1">
        <div class="col-6 col-lg-3">
            <div class="pa-card pa-stat-card h-100">
                <div class="pa-stat-icon pa-bg-blue"><i class="fas fa-list-ol"></i></div>
                <div>
                    <div class="pa-stat-label">Assessments</div>
                    <div class="pa-stat-value">{{ $stats['assessments'] }}</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="pa-card pa-stat-card h-100">
                <div class="pa-stat-icon pa-bg-violet"><i class="fas fa-layer-group"></i></div>
                <div>
                    <div class="pa-stat-label">Sittings</div>
                    <div class="pa-stat-value">{{ $stats['sittings'] }}</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="pa-card pa-stat-card h-100">
                <div class="pa-stat-icon pa-bg-emerald"><i class="fas fa-check-circle"></i></div>
                <div>
                    <div class="pa-stat-label">Published</div>
                    <div class="pa-stat-value">{{ $stats['published'] }}</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="pa-card pa-stat-card h-100">
                <div class="pa-stat-icon pa-bg-amber"><i class="fas fa-percentage"></i></div>
                <div>
                    <div class="pa-stat-label">Average score</div>
                    <div class="pa-stat-value">{{ $stats['avg_pct'] !== null ? $stats['avg_pct'] . '%' : '—' }}</div>
                </div>
            </div>
        </div>
    </div>

    {{-- ============ RECENT ASSESSMENTS ============ --}}
    <div class="pa-card">
        <div class="pa-section-title">
            <span><i class="fas fa-history mr-2 text-muted"></i>Recent assessments</span>
            <a href="{{ route('school.assessment.assessments.index') }}" class="btn btn-sm btn-outline-secondary">View all</a>
        </div>
        @if($recent->isEmpty())
            <div class="pa-empty">
                <i class="fas fa-clipboard-check"></i>
                No assessments yet.
                @can('create', \App\Models\Assessment::class)
                    <div class="mt-2"><a href="{{ route('school.assessment.assessments.create') }}" class="btn btn-sm btn-pa-primary"><i class="fas fa-plus mr-1"></i> Create your first</a></div>
                @endcan
            </div>
        @else
            <div class="table-responsive">
                <table class="pa-table">
                    <thead>
                        <tr>
                            <th>Title</th><th>Type</th><th>@term('subject')</th><th>@term('class') / @term('section')</th>
                            <th class="text-center">Sittings</th><th class="text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($recent as $a)
                            <tr>
                                <td><strong>{{ $a->title }}</strong></td>
                                <td><span class="pa-badge pa-bg-slate">{{ $a->type->label() }}</span></td>
                                <td>{{ optional($a->subject)->name ?? '—' }}</td>
                                <td>{{ optional($a->schoolClass)->name ?? '—' }}@if($a->section) <span class="text-muted">/ {{ $a->section->name }}</span>@endif</td>
                                <td class="text-center">{{ $a->occurrences_count }}</td>
                                <td class="text-right">
                                    <a href="{{ route('school.assessment.assessments.show', $a) }}" class="btn btn-xs btn-outline-primary"><i class="fas fa-eye"></i></a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>
@stop
