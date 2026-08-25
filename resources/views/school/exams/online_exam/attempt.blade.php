{{--
    Admin view of one student's answer sheet.

    This screen used to be the PARENT result view, returned from an admin route.
    Giving the admin its own template means the student-facing screen can be
    rebuilt (P3) without changing what a teacher sees.
--}}
@extends('adminlte::page')

@section('title', 'Student Answer Sheet')

@section('content_header')
    <h3 class="mb-0">
        {{ $attempt->student->full_name ?? 'Student' }}
        <small class="text-muted">— {{ $attempt->exam->title }}</small>
    </h3>
@stop

@section('css')
<style>
    .oe-stat-grid { display: grid; grid-template-columns: repeat(5, 1fr); gap: 12px; margin-bottom: 18px; }
    .oe-stat { background: #fff; border: 1px solid #e3e6ea; border-radius: 6px; padding: 14px 16px; }
    .oe-stat .v { font-size: 1.6rem; font-weight: 700; line-height: 1.15; }
    .oe-stat .l { font-size: .78rem; color: #6c757d; text-transform: uppercase; letter-spacing: .03em; }
    .oe-band { display: flex; gap: 10px; flex-wrap: wrap; margin-bottom: 18px; }
    .oe-band .chip { background: #fff; border: 1px solid #e3e6ea; border-radius: 20px; padding: 5px 14px; font-size: .85rem; }
    .oe-q { border-left: 4px solid #adb5bd; }
    .oe-q.correct { border-left-color: #28a745; }
    .oe-q.incorrect { border-left-color: #dc3545; }
    .oe-q.partial { border-left-color: #ffc107; }
    .oe-q.pending_review { border-left-color: #17a2b8; }
    .oe-opt { padding: 4px 10px; border-radius: 4px; }
    .oe-opt.is-correct { background: #d4edda; }
    .oe-opt.is-wrong { background: #f8d7da; }
    @media (max-width: 900px) { .oe-stat-grid { grid-template-columns: repeat(2, 1fr); } }
</style>
@stop

@section('content')

<div class="oe-stat-grid">
    <div class="oe-stat">
        <div class="v">{{ $attempt->score }} <small class="text-muted">/ {{ $attempt->max_score ?? $attempt->exam->total_marks }}</small></div>
        <div class="l">Score</div>
    </div>
    <div class="oe-stat">
        <div class="v">{{ $rank > 0 ? $rank : '—' }} <small class="text-muted">/ {{ $totalRankedStudents }}</small></div>
        <div class="l">Rank</div>
    </div>
    <div class="oe-stat">
        <div class="v">{{ $accuracy }}%</div>
        <div class="l">Accuracy</div>
    </div>
    <div class="oe-stat">
        <div class="v">{{ $attemptedCount }} <small class="text-muted">/ {{ $totalQuestions }}</small></div>
        <div class="l">Attempted</div>
    </div>
    <div class="oe-stat">
        <div class="v">{{ $timeTaken ? $timeTaken->format('%I:%S') : '—' }}</div>
        <div class="l">Time taken</div>
    </div>
</div>

@if(!empty($bandBreakdown))
    {{-- Per-difficulty split: the line that separates "weak overall" from
         "fine until it gets hard". --}}
    <div class="oe-band">
        @foreach($bandBreakdown as $band)
            <span class="chip">
                <strong>{{ $band['label'] }}</strong>
                {{ $band['correct'] }} / {{ $band['total'] }}
            </span>
        @endforeach
    </div>
@endif

@if($attempt->awaitsReview())
    <div class="alert alert-info">
        <i class="fas fa-clock"></i>
        Some answers on this paper need manual grading. The score shown is provisional.
    </div>
@endif

<div class="card">
    <div class="card-header"><h3 class="card-title">Answer Sheet</h3></div>
    <div class="card-body">
        @foreach($questionAnalysis as $index => $item)
            @php $question = $item['question']; @endphp
            <div class="card mb-3 oe-q {{ $item['status'] }}">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start">
                        <p class="mb-2"><strong>Q{{ $index + 1 }}.</strong> {!! $question->question !!}</p>
                        <span class="badge badge-light ml-2 flex-shrink-0">
                            {{ $item['marks_awarded'] }} / {{ $item['marks'] }}
                        </span>
                    </div>

                    {{-- Same per-type review the student sees — the teacher
                         always gets solutions (hideSolutions = false). --}}
                    @include('parent.online_exam._answer_review', ['review' => $item['review'], 'hideSolutions' => false])
                </div>
            </div>
        @endforeach
    </div>
</div>

<a href="{{ route('school.online-exam.manage-exams.results', $attempt->online_exam_id) }}" class="btn btn-secondary">
    <i class="fas fa-arrow-left"></i> Back to results
</a>

@stop
