@extends('adminlte::page')
@section('title', 'Grade Answers')

@section('content_header')
<div class="d-flex justify-content-between align-items-center flex-wrap">
    <div>
        <h3 class="mb-0">Grading — {{ $attempt->student->full_name ?? 'Student' }}</h3>
        <small class="text-muted">{{ $attempt->exam->title }}</small>
    </div>
    <a href="{{ route('school.online-exam.manage-exams.review', $attempt->exam) }}" class="btn btn-sm btn-outline-secondary">
        <i class="fas fa-arrow-left mr-1"></i> Back to queue
    </a>
</div>
@stop

@section('content')
@include('school.partials._alerts')

@if($pending->isEmpty())
    <div class="alert alert-success">
        <i class="fas fa-check-circle mr-1"></i>
        Every answer on this attempt is graded. Its result is now final.
        <a href="{{ route('school.online-exam.manage-exams.student-result', $attempt) }}">View the answer sheet</a>.
    </div>
@else
    <p class="text-muted">{{ $pending->count() }} answer(s) need a mark. Awarding the last one finalizes the result and its pass/fail.</p>

    @foreach($pending as $item)
        @php $answer = $item['answer']; @endphp
        <div class="card">
            <div class="card-header">
                <h3 class="card-title mb-0">
                    <i class="fas fa-question-circle mr-1"></i>
                    {!! \Illuminate\Support\Str::limit(strip_tags($item['question']->question), 160) !!}
                </h3>
                <span class="float-right text-muted">Worth {{ $item['max'] }} marks</span>
            </div>
            <div class="card-body">
                <label class="text-muted small mb-1">Student's answer</label>
                <div class="border rounded p-3 mb-3 bg-light" style="white-space:pre-wrap;">{{ $item['response'] !== '' ? $item['response'] : '— left blank —' }}</div>

                @if($item['rubric'])
                    <label class="text-muted small mb-1">Marking guide (not shown to the student)</label>
                    <div class="border rounded p-3 mb-3">{!! $item['rubric'] !!}</div>
                @endif

                <form action="{{ route('school.online-exam.manage-exams.review-award', $answer) }}" method="POST">
                    @csrf
                    <div class="form-row align-items-end">
                        <div class="col-md-3 form-group mb-2">
                            <label>Marks (0–{{ $item['max'] }}) <span class="text-danger">*</span></label>
                            <input type="number" step="0.25" min="0" max="{{ $item['max'] }}" name="marks"
                                   class="form-control" value="{{ $answer->marks_awarded }}" required>
                        </div>
                        <div class="col-md-7 form-group mb-2">
                            <label>Comment to the student (optional)</label>
                            <input type="text" name="comment" class="form-control" maxlength="2000"
                                   value="{{ $answer->reviewer_comment }}">
                        </div>
                        <div class="col-md-2 form-group mb-2">
                            <button type="submit" class="btn btn-primary btn-block">
                                <i class="fas fa-check mr-1"></i> Award
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    @endforeach
@endif
@stop
