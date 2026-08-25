@extends('adminlte::page')
@section('title', 'Exam Results')
@section('content_header')
<div class="d-flex justify-content-between align-items-center flex-wrap">
    <h3 class="mb-0">Exam Results: {{ $exam->title }}</h3>
    <div class="d-flex align-items-center" style="gap:8px;">
    <a href="{{ route('school.online-exam.manage-exams.analytics', $exam) }}" class="btn btn-sm btn-info">
        <i class="fas fa-chart-bar mr-1"></i> Analytics
    </a>
    @if(($pendingReviewCount ?? 0) > 0)
        <a href="{{ route('school.online-exam.manage-exams.review', $exam) }}" class="btn btn-sm btn-warning">
            <i class="fas fa-pen mr-1"></i> Grade {{ $pendingReviewCount }} pending answer(s)
        </a>
    @endif
    <form action="{{ route('school.online-exam.manage-exams.regrade', $exam) }}" method="POST" class="m-0"
          onsubmit="return confirm('Re-score every attempt from its stored answers and refresh calibration?')">
        @csrf
        <button type="submit" class="btn btn-sm btn-outline-secondary">
            <i class="fas fa-sync-alt mr-1"></i> Re-grade &amp; recalibrate
        </button>
    </form>
    @if($exam->examSettings()->showResultMode() === 'manual')
        @php $released = $exam->examSettings()->resultsManuallyReleased(); @endphp
        <form action="{{ route('school.online-exam.manage-exams.publish-results', $exam) }}" method="POST" class="m-0">
            @csrf
            <input type="hidden" name="release" value="{{ $released ? '0' : '1' }}">
            <button type="submit" class="btn btn-sm {{ $released ? 'btn-outline-danger' : 'btn-success' }}">
                <i class="fas {{ $released ? 'fa-eye-slash' : 'fa-bullhorn' }} mr-1"></i>
                {{ $released ? 'Hold results' : 'Publish results' }}
            </button>
        </form>
    @endif
    </div>
</div>
@stop

@section('css')
<style>
    .er-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 15px; margin-bottom: 20px; }
    .er-card { border-radius: 6px; padding: 15px 20px; color: #fff; position: relative; overflow: hidden; min-height: 80px; }
    .er-card .er-val { font-size: 1.8rem; font-weight: 700; line-height: 1.2; }
    .er-card .er-lbl { font-size: 0.85rem; opacity: 0.9; margin-top: 2px; }
    .er-card .er-ico { position: absolute; right: 15px; top: 50%; transform: translateY(-50%); font-size: 2.5rem; opacity: 0.2; }
    .er-card.c1 { background: #17a2b8; }
    .er-card.c2 { background: #28a745; }
    .er-card.c3 { background: #ffc107; color: #1f2d3d; }
    .er-card.c4 { background: #dc3545; }
    @media (max-width: 768px) { .er-grid { grid-template-columns: repeat(2, 1fr); } }
</style>
@stop

@section('content')
@include('school.partials._alerts')

{{-- Calibration digest (§3.4e): the questions whose attempt data contradicts
     their difficulty tag. `suspect` (a probable wrong key) sorts to the top. --}}
@if(!empty($calibrationDigest))
    <div class="card card-outline card-warning">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h3 class="card-title mb-0">
                <i class="fas fa-flask mr-1"></i>
                Calibration — {{ count($calibrationDigest) }} question(s) behaved unlike their tag
            </h3>
            <span class="text-muted small">
                @foreach(($calibrationSummary ?? []) as $state => $count)
                    {{ ucwords(str_replace('_', ' ', $state)) }}: {{ $count }}@unless($loop->last) · @endunless
                @endforeach
            </span>
        </div>
        <div class="card-body p-0">
            <table class="table table-sm mb-0">
                <thead>
                    <tr>
                        <th>Question</th>
                        <th style="width:120px;">Tagged</th>
                        <th style="width:130px;">Evidence</th>
                        <th style="width:130px;">Suggests</th>
                        <th style="width:110px;" class="text-right">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($calibrationDigest as $row)
                        <tr>
                            <td>
                                {{ $row['question'] }}
                                @if($row['state'] === 'suspect')
                                    <span class="badge badge-danger ml-1" title="Strong students missed this more than weak ones — likely a wrong answer key">Suspect key</span>
                                @endif
                            </td>
                            <td>{{ $row['tagged'] }}</td>
                            <td class="small text-muted">
                                @if($row['p_value'] !== null){{ round($row['p_value'] * 100) }}% correct @endif
                                @if($row['discrimination'] !== null)<br>D&nbsp;{{ number_format($row['discrimination'], 2) }}@endif
                            </td>
                            <td>
                                @if($row['suggested'] && $row['suggested_key'] !== $row['tagged_key'])
                                    <strong>{{ $row['suggested'] }}</strong>
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                            </td>
                            <td class="text-right">
                                @if($row['suggested_key'] && $row['suggested_key'] !== $row['tagged_key'])
                                    <form action="{{ route('school.online-exam.manage-exams.calibration.accept', [$exam, $row['id']]) }}"
                                          method="POST" class="m-0" onsubmit="return confirm('Re-tag this question to {{ $row['suggested'] }}?')">
                                        @csrf
                                        <button type="submit" class="btn btn-xs btn-outline-primary">Accept</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="card-footer text-muted small">
            Advisory only — accepting re-tags the question's difficulty (recorded in the audit trail). Suspect
            questions usually mean a wrong answer key: check the key, then Re-grade.
        </div>
    </div>
@endif

<div class="er-grid">
    <div class="er-card c1"><div class="er-val">{{ $attempts->count() }}</div><div class="er-lbl">Total Attempts</div><i class="fas fa-users er-ico"></i></div>
    <div class="er-card c2"><div class="er-val">{{ round($attempts->avg('score'), 2) }}</div><div class="er-lbl">Average Score</div><i class="fas fa-chart-line er-ico"></i></div>
    <div class="er-card c3"><div class="er-val">{{ $attempts->max('score') }}</div><div class="er-lbl">Highest Score</div><i class="fas fa-arrow-up er-ico"></i></div>
    <div class="er-card c4"><div class="er-val">{{ $attempts->min('score') }}</div><div class="er-lbl">Lowest Score</div><i class="fas fa-arrow-down er-ico"></i></div>
</div>

<div class="card">
    <div class="card-header"><h3 class="card-title">Student Performance</h3></div>
    <div class="card-body">
        <table class="table table-bordered" id="results-table">
            <thead>
                <tr>
                    <th>Admission No</th>
                    <th>Student Name</th>
                    <th>Score Obtained</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                @foreach($attempts as $attempt)
                    <tr>
                        <td>{{ $attempt->student->admission_no }}</td>
                        <td>{{ $attempt->student->full_name }}</td>
                        <td>{{ $attempt->score }} / {{ $exam->total_marks }}</td>
                        <td>
                            @if($attempt->score >= $exam->passing_marks)
                                <span class="badge badge-success">Pass</span>
                            @else
                                <span class="badge badge-danger">Fail</span>
                            @endif
                        </td>
                        <td>
                            <a href="{{ route('school.online-exam.manage-exams.student-result', $attempt) }}" class="btn btn-xs btn-info">View Answers</a>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@stop

@push('js')<script>$(document).ready(function() {$('#results-table').DataTable();});</script>@endpush