@extends('adminlte::page')

@section('title', 'OSM — Reports')

@section('content_header')@stop

@php
    $sheetBadge = [
        'pending'=>'secondary','assigned'=>'info','evaluating'=>'warning',
        'evaluated'=>'success','moderation'=>'primary','finalized'=>'success','rejected'=>'danger',
    ];
@endphp

@section('content')
@include('school.osm.partials.header', ['activeTab' => 'reports'])

<div class="card shadow-sm mb-3">
    <div class="card-body">
        <form method="GET" class="form-row align-items-end">
            <div class="col-md-6 mb-2">
                <label class="small text-muted mb-1">Evaluation Session</label>
                <select name="session_id" class="form-control" onchange="this.form.submit()">
                    <option value="">-- Select a session --</option>
                    @foreach($sessions as $s)
                        <option value="{{ $s->id }}" @selected((string)request('session_id')===(string)$s->id)>{{ $s->title }} ({{ $s->subject->name ?? '—' }})</option>
                    @endforeach
                </select>
            </div>
            @if($session)
            <div class="col-md-3 mb-2">
                <a href="{{ route('school.osm.reports.pdf', ['session_id' => $session->id]) }}" class="btn btn-outline-danger btn-block"><i class="fas fa-file-pdf mr-1"></i> Download PDF</a>
            </div>
            <div class="col-md-3 mb-2">
                <a href="{{ route('school.osm.reports.evaluator', $session) }}" class="btn btn-outline-secondary btn-block"><i class="fas fa-chart-line mr-1"></i> Evaluator Report</a>
            </div>
            @endif
        </form>
    </div>
</div>

@if($session)
    <div class="row mb-3">
        <div class="col-6 col-md-3"><div class="card shadow-sm"><div class="card-body py-3"><div class="text-muted small">Progress</div><div class="h4 font-weight-bold mb-0">{{ $summary['progress_pct'] }}%</div><small class="text-muted">{{ $summary['evaluated'] }}/{{ $summary['total'] }} evaluated</small></div></div></div>
        <div class="col-6 col-md-3"><div class="card shadow-sm"><div class="card-body py-3"><div class="text-muted small">Average Score</div><div class="h4 font-weight-bold mb-0">{{ $summary['avg_score'] ?? '—' }}</div><small class="text-muted">of {{ rtrim(rtrim(number_format($summary['max_marks'],2),'0'),'.') }}</small></div></div></div>
        <div class="col-6 col-md-3"><div class="card shadow-sm"><div class="card-body py-3"><div class="text-muted small">Highest / Lowest</div><div class="h4 font-weight-bold mb-0">{{ $summary['highest'] ?? '—' }} / {{ $summary['lowest'] ?? '—' }}</div></div></div></div>
        <div class="col-6 col-md-3"><div class="card shadow-sm"><div class="card-body py-3"><div class="text-muted small">Pending / Rejected</div><div class="h4 font-weight-bold mb-0">{{ $summary['pending'] }} / {{ $summary['rejected'] }}</div></div></div></div>
    </div>

    <div class="card shadow-sm">
        <div class="card-body table-responsive">
            <table class="table table-hover">
                <thead class="text-muted" style="font-size:0.74rem;text-transform:uppercase;">
                    <tr>
                        @if($session->anonymous_mode)<th>Code</th>@else<th>Student</th><th>Roll</th>@endif
                        <th>Evaluator</th><th class="text-center">Score</th><th>Status</th><th class="text-right">View</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($rows as $r)
                        <tr>
                            @if($session->anonymous_mode)
                                <td><span class="badge badge-dark" style="font-family:monospace;">{{ $r['code'] }}</span></td>
                            @else
                                <td style="font-weight:600;">{{ $r['student'] }}</td><td>{{ $r['roll'] }}</td>
                            @endif
                            <td style="font-size:0.82rem;">{{ $r['evaluator'] }}</td>
                            <td class="text-center font-weight-bold">{{ $r['score'] !== null ? rtrim(rtrim(number_format($r['score'],2),'0'),'.') : '—' }}</td>
                            <td><span class="badge badge-{{ $sheetBadge[$r['status']] ?? 'secondary' }}">{{ ucfirst($r['status']) }}</span></td>
                            <td class="text-right"><a href="{{ route('school.osm.reports.student', $r['sheet_id']) }}" class="btn btn-xs btn-outline-secondary"><i class="fas fa-eye"></i></a></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted py-4">No answer sheets in this session.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@else
    <div class="card shadow-sm"><div class="card-body text-center text-muted py-5"><i class="fas fa-chart-bar fa-2x d-block mb-2" style="opacity:.25;"></i>Select a session to view its report.</div></div>
@endif
@stop
