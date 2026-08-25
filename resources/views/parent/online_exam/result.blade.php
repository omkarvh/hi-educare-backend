@extends('adminlte::page')

@section('title', 'Exam Result')

@section('content_header')
    <h1>Exam Result: {{ $attempt->exam->title }}</h1>
@stop

@push('css')
<style>
    .summary-card .metric {
        border-bottom: 1px solid #eee;
        padding-bottom: 1rem;
        margin-bottom: 1rem;
    }
    .summary-card .metric:last-child {
        border-bottom: none;
        margin-bottom: 0;
    }
    .question-palette-results {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(40px, 1fr));
        gap: 10px;
        margin-bottom: 1.5rem;
    }
    .palette-btn-result {
        width: 40px; height: 40px; display: flex; align-items: center;
        justify-content: center; font-weight: bold; color: white;
        border-radius: 4px !important;
    }
    .palette-btn-result.correct { background-color: #28a745; }
    .palette-btn-result.incorrect { background-color: #dc3545; }
    .palette-btn-result.unanswered { background-color: #6c757d; }

    .answer-review-card.correct { border-left: 5px solid #28a745; }
    .answer-review-card.incorrect { border-left: 5px solid #dc3545; }

    .answer-review-card .form-check-label.correct-answer {
        font-weight: bold;
        color: #28a745;
    }
    .answer-review-card .form-check-label.wrong-answer {
        font-weight: bold;
        color: #dc3545;
        text-decoration: line-through;
    }
</style>
@endpush

@section('content')
<div class="row">
    <div class="col-lg-4">
        <div class="card summary-card shadow-sm">
            <div class="card-header"><h3 class="card-title font-weight-bold">Performance Summary</h3></div>
            <div class="card-body">
                <div class="text-center mb-4">
                    <canvas id="resultChart" style="max-height: 220px;"></canvas>
                </div>
                
                <div class="metric d-flex justify-content-between align-items-center">
                    <span class="font-weight-bold">Final Score</span>
                    <span class="h4 mb-0"><span class="text-primary">{{ $attempt->score }}</span> / {{ $attempt->exam->total_marks }}</span>
                </div>
                
                {{-- NEW RANK SECTION --}}
                <div class="metric d-flex justify-content-between align-items-center">
                    <span class="font-weight-bold"><i class="fas fa-trophy text-warning mr-1"></i> @term('class') Rank</span>
                    @if ($rank > 0)
                        <span class="h4 mb-0 font-weight-bold">
                            {{ $rank }} <small class="text-muted">/ {{ $totalRankedStudents }}</small>
                        </span>
                    @else
                        <span class="badge badge-secondary">Not Available</span>
                    @endif
                </div>

                <div class="metric d-flex justify-content-between align-items-center">
                    <span class="font-weight-bold">Status</span>
                    @if($attempt->score >= $attempt->exam->passing_marks)
                        <span class="badge badge-success px-3 py-2">Pass</span>
                    @else
                        <span class="badge badge-danger px-3 py-2">Fail</span>
                    @endif
                </div>

                <div class="metric d-flex justify-content-between align-items-center">
                    <span class="font-weight-bold">Accuracy</span>
                    <span class="font-weight-bold">{{ $accuracy }}%</span>
                </div>

                <div class="metric d-flex justify-content-between align-items-center">
                    <span class="font-weight-bold">Attempted</span>
                    <span>{{ $attemptedCount }} / {{ $totalQuestions }}</span>
                </div>

                @if($timeTaken)
                <div class="metric d-flex justify-content-between align-items-center">
                    <span class="font-weight-bold">Time Taken</span>
                    <span>{{ $timeTaken->format('%I min, %S sec') }}</span>
                </div>
                @endif
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card shadow-sm">
            <div class="card-header">
                <h3 class="card-title font-weight-bold">Answer Review</h3>
            </div>
            <div class="card-body">
                @if(!($allowReview ?? true))
                    <p class="text-muted mb-0"><i class="fas fa-lock mr-1"></i> Answer review is turned off for this exam.</p>
                @else
                <div class="question-palette-results">
                    @foreach($questionAnalysis as $index => $item)
                        <a href="#q-review-{{$index}}" class="palette-btn-result {{ $item['status'] }}" title="Go to Question {{ $index + 1 }}">{{ $index + 1 }}</a>
                    @endforeach
                </div>

                <div id="answer-details-container">
                    @foreach($questionAnalysis as $index => $item)
                        @php
                            $st = $item['status'];
                            $cardClass = in_array($st, ['correct', 'partial'], true) ? 'correct' : ($st === 'pending_review' ? '' : 'incorrect');
                        @endphp
                        <div class="card answer-review-card mb-3 {{ $cardClass }}" id="q-review-{{$index}}">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-start">
                                    <p class="mb-2"><strong>Q{{ $index + 1 }}: {!! $item['question']->question !!}</strong></p>
                                    <span class="text-nowrap ml-2">
                                        @if($st === 'pending_review')
                                            <span class="badge badge-warning">Pending review</span>
                                        @else
                                            <span class="badge badge-{{ in_array($st, ['correct', 'partial'], true) ? 'success' : 'danger' }}">{{ $item['marks_awarded'] }}/{{ $item['marks'] }}</span>
                                        @endif
                                    </span>
                                </div>
                                <hr class="mt-2 mb-3">
                                @include('parent.online_exam._answer_review', ['review' => $item['review'], 'hideSolutions' => $hideSolutions ?? false])
                            </div>
                        </div>
                    @endforeach
                </div>
                @endif
            </div>
        </div>
    </div>
</div>
@stop

@push('js')
<script src="{{ asset('local-cdn-cache/cdn-jsdelivr-net-chart.js') }}"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const ctx = document.getElementById('resultChart').getContext('2d');
    const chartData = @json($chartData);

    new Chart(ctx, {
        type: 'doughnut',
        data: {
            labels: ['Correct', 'Incorrect', 'Unanswered'],
            datasets: [{
                label: 'Question Analysis',
                data: [chartData.correct, chartData.incorrect, chartData.unanswered],
                backgroundColor: [
                    'rgba(40, 167, 69, 0.8)',
                    'rgba(220, 53, 69, 0.8)',
                    'rgba(108, 117, 125, 0.8)'
                ],
                borderColor: [
                    'rgba(40, 167, 69, 1)',
                    'rgba(220, 53, 69, 1)',
                    'rgba(108, 117, 125, 1)'
                ],
                borderWidth: 1
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { position: 'top' } }
        }
    });
});
</script>
@endpush