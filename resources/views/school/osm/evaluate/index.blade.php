@extends('adminlte::page')

@section('title', 'OSM — Evaluate')

@section('content_header')@stop

@section('content')
@include('school.osm.partials.header', ['activeTab' => 'evaluate'])

@if(session('success'))
    <div class="alert alert-success alert-dismissible"><button type="button" class="close" data-dismiss="alert">×</button>{{ session('success') }}</div>
@endif

<div class="row">
    @forelse($bundles as $b)
        @php $pct = $b['assigned'] > 0 ? (int) round($b['completed'] / $b['assigned'] * 100) : 0; @endphp
        <div class="col-md-4 mb-3">
            <div class="card shadow-sm h-100">
                <div class="card-body">
                    <h5 class="font-weight-bold mb-1">{{ $b['session']->title }}</h5>
                    <div class="text-muted mb-3" style="font-size:0.82rem;">
                        {{ $b['session']->subject->name ?? '—' }} ·
                        {{ $b['session']->schoolClass->name ?? '—' }}@if($b['session']->section) / {{ $b['session']->section->name }}@endif
                    </div>
                    <div class="d-flex justify-content-between mb-1" style="font-size:0.8rem;font-weight:600;color:#475569;">
                        <span>{{ $b['completed'] }}/{{ $b['assigned'] }} done</span><span>{{ $pct }}%</span>
                    </div>
                    <div class="progress mb-3" style="height:8px;border-radius:5px;">
                        <div class="progress-bar" style="width:{{ $pct }}%;background:#7c3aed;"></div>
                    </div>
                    @if($b['pending'] > 0)
                        <a href="{{ route('school.osm.evaluate.start', $b['session']->answerSheets()->whereIn('status',['pending','assigned','evaluating'])->orderBy('id')->first() ) }}"
                           class="btn btn-osm-primary btn-block"><i class="fas fa-pen-nib mr-1"></i> Evaluate ({{ $b['pending'] }} pending)</a>
                    @else
                        <button class="btn btn-success btn-block" disabled><i class="fas fa-check mr-1"></i> Bundle complete</button>
                    @endif
                </div>
            </div>
        </div>
    @empty
        <div class="col-12">
            <div class="card shadow-sm"><div class="card-body text-center text-muted py-5">
                <i class="fas fa-pen-nib fa-2x d-block mb-2" style="opacity:.25;"></i>
                No papers assigned to you yet. An admin assigns evaluators from each session.
            </div></div>
        </div>
    @endforelse
</div>
@stop
