@extends('adminlte::page')

@section('title', 'OSM — Evaluator Report')

@section('content_header')@stop

@section('content')
@include('school.osm.partials.header', ['activeTab' => 'reports'])

<div class="card shadow-sm mb-3">
    <div class="card-body">
        <h4 class="font-weight-bold mb-1">Evaluator Performance</h4>
        <div class="text-muted" style="font-size:0.85rem;">{{ $session->title }} · {{ $session->subject->name ?? '—' }}</div>
    </div>
</div>

<div class="card shadow-sm">
    <div class="card-body table-responsive">
        <table class="table table-hover">
            <thead class="text-muted" style="font-size:0.74rem;text-transform:uppercase;">
                <tr><th>Evaluator</th><th class="text-center">Assigned</th><th class="text-center">Completed</th><th class="text-center">Avg Time (min)</th><th class="text-center">Avg Score</th></tr>
            </thead>
            <tbody>
                @forelse($stats as $row)
                    <tr>
                        <td style="font-weight:600;">{{ $row['name'] }}</td>
                        <td class="text-center">{{ $row['assigned'] }}</td>
                        <td class="text-center">{{ $row['completed'] }}</td>
                        <td class="text-center">{{ $row['avg_minutes'] ?? '—' }}</td>
                        <td class="text-center">{{ $row['avg_score'] ?? '—' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center text-muted py-4">No evaluators assigned to this session yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<a href="{{ route('school.osm.reports.index', ['session_id' => $session->id]) }}" class="btn btn-sm btn-outline-secondary mt-2"><i class="fas fa-arrow-left mr-1"></i> Back to report</a>
@stop
