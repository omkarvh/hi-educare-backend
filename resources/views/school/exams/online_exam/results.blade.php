@extends('adminlte::page')
@section('title', 'Exam Results')
@section('content_header')
    <h3>Exam Results: {{ $exam->title }}</h3>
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