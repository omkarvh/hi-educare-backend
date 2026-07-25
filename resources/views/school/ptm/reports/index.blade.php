@extends('adminlte::page')

@section('title', 'PTM — Reports')

@section('content_header')@stop

@php
    $attBadge = ['pending'=>'secondary','present'=>'success','absent'=>'danger','rescheduled'=>'warning'];
@endphp

@section('content')
@include('school.ptm.partials.header', ['activeTab' => 'reports'])

<div class="card shadow-sm mb-3">
    <div class="card-body">
        <form method="GET" class="form-row align-items-end">
            <div class="col-md-8 mb-2">
                <label class="small text-muted mb-1">Select a meeting</label>
                <select name="meeting_id" class="form-control" onchange="this.form.submit()">
                    <option value="">-- Choose a PTM --</option>
                    @foreach($meetings as $m)
                        <option value="{{ $m->id }}" @selected(request('meeting_id')==$m->id)>{{ $m->title }} ({{ $m->meeting_date?->format('d M Y') }})</option>
                    @endforeach
                </select>
            </div>
            @if($meeting)
                <div class="col-md-4 mb-2 text-right">
                    <a href="{{ route('school.ptm.reports.pdf', ['meeting_id' => $meeting->id]) }}" class="btn btn-outline-danger"><i class="fas fa-file-pdf mr-1"></i> Download PDF</a>
                </div>
            @endif
        </form>
    </div>
</div>

@if($meeting)
    <div class="row mb-2">
        @foreach([
            ['Invited',$summary['invited'],'info'],
            ['Attendance',$summary['attendance_pct'].'%','success'],
            ['Remark coverage',$summary['remark_pct'].'%','primary'],
            ['Feedback received',$summary['feedback_count'],'warning'],
            ['Open follow-ups',$summary['followups_open'],'danger'],
        ] as [$label,$value,$color])
            <div class="col-6 col-md mb-2">
                <div class="card text-center shadow-sm mb-0">
                    <div class="card-body py-3">
                        <div style="font-size:1.5rem;font-weight:800;color:#0f172a;">{{ $value }}</div>
                        <div class="text-muted" style="font-size:0.68rem;text-transform:uppercase;letter-spacing:.4px;">{{ $label }}</div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="card shadow-sm">
        <div class="card-header bg-white">
            <strong>{{ $meeting->title }}</strong>
            <span class="text-muted">· {{ $meeting->meeting_date?->format('d M Y') }} · {{ $meeting->scope === 'school' ? 'Whole school' : (($meeting->schoolClass->name ?? '—').($meeting->section ? ' / '.$meeting->section->name : '')) }}</span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-sm table-hover mb-0">
                    <thead class="text-muted" style="font-size:0.72rem;text-transform:uppercase;letter-spacing:.4px;">
                        <tr><th class="pl-3">Student</th><th>Adm/Roll</th><th>Attendance</th><th>Rating</th><th>Remark</th><th>Parent feedback</th><th style="max-width:200px;">Parent comment</th><th class="text-center">Follow-ups</th></tr>
                    </thead>
                    <tbody>
                        @forelse($rows as $r)
                            <tr>
                                <td class="pl-3" style="font-weight:600;color:#0f172a;">{{ $r['student'] }}</td>
                                <td style="font-size:0.8rem;">{{ $r['admission'] }} / {{ $r['roll'] }}</td>
                                <td><span class="badge badge-{{ $attBadge[$r['attendance']] ?? 'secondary' }}">{{ ucfirst($r['attendance']) }}</span></td>
                                <td>{{ $r['rating'] ? $r['rating'].'/5' : '—' }}</td>
                                <td style="font-size:0.82rem;max-width:260px;">{{ $r['remark'] ? \Illuminate\Support\Str::limit($r['remark'], 80) : '—' }}</td>
                                <td>{{ $r['feedback'] ? $r['feedback'].'/5' : '—' }}</td>
                                <td style="font-size:0.82rem;max-width:200px;">{{ $r['parent_comment'] ? \Illuminate\Support\Str::limit($r['parent_comment'], 100) : '—' }}</td>
                                <td class="text-center">{{ $r['followups'] }}@if($r['open_followups']) <span class="text-danger">({{ $r['open_followups'] }} open)</span>@endif</td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="text-center text-muted py-4">No students in scope for this meeting.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@else
    <div class="card shadow-sm"><div class="card-body text-center text-muted py-5">
        <i class="fas fa-chart-bar fa-3x mb-3" style="opacity:.2;"></i>
        <h5>Select a meeting to view its report</h5>
        <p class="mb-0">@term('class')-wise summary and student-wise breakdown, with PDF export.</p>
    </div></div>
@endif
@stop
