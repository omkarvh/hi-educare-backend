@extends('adminlte::page')

@section('title', 'OSM — Moderation')

@section('content_header')@stop

@php
    $sheetBadge = [
        'evaluated'=>'warning','moderation'=>'primary','finalized'=>'success','rejected'=>'danger',
    ];
@endphp

@section('content')
@include('school.osm.partials.header', ['activeTab' => 'moderation'])

@if(session('success'))
    <div class="alert alert-success alert-dismissible"><button type="button" class="close" data-dismiss="alert">×</button>{{ session('success') }}</div>
@endif

<div class="card shadow-sm mb-3">
    <div class="card-body">
        <form method="GET" class="form-row align-items-end">
            <div class="col-md-8 mb-2">
                <label class="small text-muted mb-1">Session (moderation enabled)</label>
                <select name="session_id" class="form-control" onchange="this.form.submit()">
                    <option value="">-- Select a session --</option>
                    @foreach($sessions as $s)
                        <option value="{{ $s->id }}" @selected((string)request('session_id')===(string)$s->id)>
                            {{ $s->title }} ({{ $s->subject->name ?? '—' }}) — {{ $s->pending_moderation_count }} pending
                        </option>
                    @endforeach
                </select>
            </div>
        </form>
        @if($sessions->isEmpty())
            <p class="text-muted mb-0 mt-2"><i class="fas fa-info-circle mr-1"></i> No sessions have moderation enabled. Turn on <strong>Moderation</strong> in a session's settings to route evaluated papers here.</p>
        @endif
    </div>
</div>

@if($session)
    <div class="card shadow-sm">
        <div class="card-body table-responsive">
            <table class="table table-hover">
                <thead class="text-muted" style="font-size:0.74rem;text-transform:uppercase;">
                    <tr>
                        @if($session->anonymous_mode)<th>Code</th>@else<th>Student</th>@endif
                        <th>Evaluator</th><th class="text-center">Score</th><th>Status</th><th class="text-right">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($sheets as $sheet)
                        <tr>
                            @if($session->anonymous_mode)
                                <td><span class="badge badge-dark" style="font-family:monospace;">{{ $sheet->code }}</span></td>
                            @else
                                <td style="font-weight:600;">{{ $sheet->student?->full_name ?? '—' }}</td>
                            @endif
                            <td style="font-size:0.82rem;">{{ $sheet->assignedEvaluator?->user?->name ?? '—' }}</td>
                            <td class="text-center font-weight-bold">{{ $sheet->total_score !== null ? rtrim(rtrim(number_format($sheet->total_score,2),'0'),'.') : '—' }}</td>
                            <td><span class="badge badge-{{ $sheetBadge[$sheet->status] ?? 'secondary' }}">{{ ucfirst($sheet->status) }}</span></td>
                            <td class="text-right">
                                @if(in_array($sheet->status, ['evaluated','moderation','finalized']))
                                    <a href="{{ route('school.osm.moderation.review', $sheet) }}" class="btn btn-xs btn-outline-primary">
                                        <i class="fas fa-balance-scale mr-1"></i> {{ $sheet->status === 'finalized' ? 'Re-review' : 'Review' }}
                                    </a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-muted py-4">No evaluated papers in this session yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@else
    <div class="card shadow-sm"><div class="card-body text-center text-muted py-5"><i class="fas fa-balance-scale fa-2x d-block mb-2" style="opacity:.25;"></i>Select a session to moderate its evaluated papers.</div></div>
@endif
@stop
