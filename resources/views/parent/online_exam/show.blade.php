@extends('adminlte::page', ['layout' => 'blank'])

@section('title', $exam->title)

@push('css')
<style>
    :root { --header-height: 60px; }
    html, body { height: 100%; overflow: hidden; background-color: #f0f2f5; }
    .exam-wrapper { display: flex; flex-direction: column; height: 100vh; }
    .exam-header {
        height: var(--header-height); background-color: #2c3e50; color: #ecf0f1;
        padding: 0 1rem; flex-shrink: 0; z-index: 10;
    }
    .exam-header .btn-tool { color: #ecf0f1; }
    .exam-content { flex-grow: 1; overflow: hidden; padding: 1.5rem; display: flex; }
    .exam-body { width: 100%; display: flex; transition: gap 0.3s ease-in-out; gap: 1.5rem; }
    .question-col { flex-grow: 1; transition: width 0.3s ease-in-out; min-width: 0; }
    .palette-col {
        width: 25%; max-width: 320px; flex-shrink: 0;
        transition: width 0.3s ease-in-out, opacity 0.3s ease-in-out;
        min-width: 0;
    }
    .sidebar-handle {
        width: 20px; background: #d1d5db; border-radius: 5px; cursor: ew-resize;
        display: flex; align-items: center; justify-content: center;
        color: #4b5563; flex-shrink: 0;
    }
    .sidebar-handle:hover { background: #9ca3af; color: white; }
    .exam-body.sidebar-collapsed { gap: 0; }
    .exam-body.sidebar-collapsed .palette-col { width: 0; opacity: 0; }
    .exam-body.sidebar-collapsed .sidebar-handle { background: #3498db; color: white; }

    .exam-card { height: 100%; display: flex; flex-direction: column; border: none; }
    .exam-card .card-body { flex-grow: 1; overflow-y: auto; }
    .question-panel { display: none; }
    .question-panel.active { display: block; }
    .question-palette {
        display: grid; grid-template-columns: repeat(auto-fill, minmax(38px, 1fr)); gap: 8px;
    }
    .palette-btn {
        width: 38px; height: 38px; display: flex; align-items: center;
        justify-content: center; font-weight: bold; border-radius: 4px !important;
        border: 1px solid rgba(0,0,0,0.2);
    }
    .palette-btn.not-visited { background-color: #f8f9fa; color: #343a40; }
    .palette-btn.not-answered { background-color: #e74c3c; color: white; border-color: #e74c3c;}
    .palette-btn.answered { background-color: #2ecc71; color: white; border-color: #2ecc71;}
    .palette-btn.marked { background-color: #f39c12; color: white; border-color: #f39c12;}
    .palette-btn.current { box-shadow: 0 0 0 2px white, 0 0 0 4px #3498db; }
    .legend-item { display: flex; align-items: center; margin-bottom: 5px; font-size: 0.85rem; }
    .legend-color { width: 18px; height: 18px; margin-right: 8px; border-radius: 3px; }
</style>
@endpush

@section('body')
<div class="exam-wrapper">
    <header class="exam-header d-flex justify-content-between align-items-center shadow-sm">
        <div class="d-flex align-items-center">
            <h4 class="mb-0 ml-3 font-weight-bold d-none d-md-block">{{ $exam->title }} ({{ $exam->subject->name }})</h4>
            <h4 class="mb-0 ml-3 font-weight-bold d-block d-md-none">Exam</h4>
        </div>
        <div class="d-flex align-items-center">
            <h4 class="mb-0 font-weight-bold text-white" id="timer">Loading...</h4>
            <button class="btn btn-tool ml-3" id="fullscreen-btn" title="Toggle Fullscreen"><i class="fas fa-expand-arrows-alt fa-lg"></i></button>
        </div>
    </header>

    <main class="exam-content">
        <div class="exam-body" id="exam-body">
            <form id="exam-form" action="{{ route('parent.online-exam.store', $exam) }}" method="POST" class="d-flex w-100 h-100">
                @csrf
                <div class="question-col h-100">
                    <div class="card shadow-sm exam-card">
                        <div class="card-body p-4">
                            @foreach($questions as $index => $question)
                                <div class="question-panel" id="question-{{ $index }}" data-question-id="{{$question->id}}">
                                    <h5 class="font-weight-bold">Question {{ $index + 1 }}</h5>
                                    <p class="text-muted">Marks: {{ $question->marks }}</p>
                                    <hr>
                                    <div class="lead" style="font-size: 1.1rem;">{!! $question->question !!}</div>
                                    <div class="options mt-4">
                                        @foreach($question->options as $key => $option)
                                        <div class="form-check mb-3">
                                            <input class="form-check-input" type="radio" name="answers[{{ $question->id }}]" id="q{{$question->id}}_opt{{$key}}" value="{{ $key }}" style="transform: scale(1.2);">
                                            <label class="form-check-label ml-2" for="q{{$question->id}}_opt{{$key}}">{{ $option }}</label>
                                        </div>
                                        @endforeach
                                    </div>
                                </div>
                            @endforeach
                        </div>
                        <div class="card-footer d-flex justify-content-between bg-light">
                            <div>
                                <button type="button" class="btn btn-warning" id="mark-review-btn"><i class="fas fa-flag"></i> Mark for Review & Next</button>
                                <button type="button" class="btn btn-secondary" id="clear-response-btn"><i class="fas fa-times"></i> Clear Response</button>
                            </div>
                            <button type="button" class="btn btn-primary px-4" id="save-next-btn">Save & Next <i class="fas fa-chevron-right"></i></button>
                        </div>
                    </div>
                </div>

                <div class="sidebar-handle" id="sidebar-handle" title="Toggle Palette"><i class="fas fa-ellipsis-v"></i></div>

                <div class="palette-col h-100">
                    <div class="card shadow-sm exam-card">
                        <div class="card-header"><h3 class="card-title font-weight-bold">Question Palette</h3></div>
                        <div class="card-body">
                            <div class="question-palette" id="question-palette">
                                @foreach($questions as $index => $question)
                                    <button type="button" class="btn palette-btn not-visited" data-target-index="{{ $index }}">{{ $index + 1 }}</button>
                                @endforeach
                            </div>
                            <hr>
                            <div class="legend">
                                <div class="legend-item"><div class="legend-color" style="background: #2ecc71;"></div> Answered</div>
                                <div class="legend-item"><div class="legend-color" style="background: #e74c3c;"></div> Not Answered</div>
                                <div class="legend-item"><div class="legend-color" style="background: #f39c12;"></div> Marked for Review</div>
                                <div class="legend-item"><div class="legend-color" style="background: #f8f9fa; border: 1px solid #ccc"></div> Not Visited</div>
                            </div>
                        </div>
                         <div class="card-footer bg-light">
                            <button type="button" class="btn btn-success btn-block btn-lg" id="submit-exam-btn">Submit Exam</button>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </main>
</div>
@stop

@push('js')
<script>
document.addEventListener('DOMContentLoaded', function() {
    // --- ELEMENTS & STATE ---
    const examBody = document.getElementById('exam-body');
    const examForm = document.getElementById('exam-form');
    const questions = Array.from(document.querySelectorAll('.question-panel'));
    const paletteButtons = Array.from(document.querySelectorAll('.palette-btn'));
    const totalQuestions = questions.length;
    let currentQuestionIndex = 0;
    const questionStatus = new Array(totalQuestions).fill('not-visited');
    const localStorageKey = `exam_progress_{{ $attempt->id }}`;

    const saveNextBtn = document.getElementById('save-next-btn'),
          markReviewBtn = document.getElementById('mark-review-btn'),
          clearResponseBtn = document.getElementById('clear-response-btn'),
          submitExamBtn = document.getElementById('submit-exam-btn'),
          sidebarHandle = document.getElementById('sidebar-handle'),
          fullscreenBtn = document.getElementById('fullscreen-btn');

    // --- CORE FUNCTIONS ---
    function showQuestion(index) {
        if (index >= totalQuestions || index < 0 || index === currentQuestionIndex) return;
        questions[currentQuestionIndex].classList.remove('active');
        paletteButtons[currentQuestionIndex]?.classList.remove('current');
        currentQuestionIndex = index;
        questions[currentQuestionIndex].classList.add('active');
        paletteButtons[currentQuestionIndex]?.classList.add('current');
        if (questionStatus[currentQuestionIndex] === 'not-visited') {
            updatePalette(currentQuestionIndex, 'not-answered');
            saveProgress();
        }
    }

    function updatePalette(index, status) {
        questionStatus[index] = status;
        const btn = paletteButtons[index];
        if(btn) {
            btn.className = 'btn palette-btn ' + status;
            if(index === currentQuestionIndex) btn.classList.add('current');
        }
    }
    
    function processCurrentQuestionStatus(isMarkingForReview = false) {
        const selectedOption = questions[currentQuestionIndex].querySelector('input[type="radio"]:checked');
        let newStatus = isMarkingForReview ? 'marked' : (selectedOption ? 'answered' : 'not-answered');
        updatePalette(currentQuestionIndex, newStatus);
    }

    function saveProgress() {
        const answers = {};
        questions.forEach(q => {
            const radio = q.querySelector('input[type="radio"]:checked');
            if (radio) answers[q.dataset.questionId] = radio.value;
        });
        const progress = { answers, status: questionStatus };
        localStorage.setItem(localStorageKey, JSON.stringify(progress));
    }

    function loadProgress() {
        const progress = JSON.parse(localStorage.getItem(localStorageKey));
        if (!progress) return;
        Object.keys(progress.answers).forEach(questionId => {
            const value = progress.answers[questionId];
            const radio = document.querySelector(`input[name="answers[${questionId}]"][value="${value}"]`);
            if (radio) radio.checked = true;
        });
        progress.status.forEach((status, index) => updatePalette(index, status));
    }

    function toggleFullscreen() {
        const icon = fullscreenBtn.querySelector('i');
        if (!document.fullscreenElement) {
            document.documentElement.requestFullscreen().then(() => icon.className = 'fas fa-compress-arrows-alt fa-lg');
        } else {
            document.exitFullscreen().then(() => icon.className = 'fas fa-expand-arrows-alt fa-lg');
        }
    }

    // --- EVENT LISTENERS ---
    saveNextBtn.addEventListener('click', () => {
        processCurrentQuestionStatus(false);
        saveProgress();
        if (currentQuestionIndex < totalQuestions - 1) showQuestion(currentQuestionIndex + 1);
        else alert('You have reached the last question.');
    });

    markReviewBtn.addEventListener('click', () => {
        processCurrentQuestionStatus(true);
        saveProgress();
        if (currentQuestionIndex < totalQuestions - 1) showQuestion(currentQuestionIndex + 1);
        else alert('You have reached the last question.');
    });

    clearResponseBtn.addEventListener('click', () => {
        questions[currentQuestionIndex].querySelectorAll('input[type="radio"]').forEach(r => r.checked = false);
        updatePalette(currentQuestionIndex, 'not-answered');
        saveProgress();
    });

    document.getElementById('question-palette').addEventListener('click', e => {
        if (e.target.matches('.palette-btn')) {
            processCurrentQuestionStatus();
            saveProgress();
            showQuestion(parseInt(e.target.dataset.targetIndex));
        }
    });

    submitExamBtn.addEventListener('click', () => {
        processCurrentQuestionStatus();
        saveProgress();
        if (confirm(`Are you sure you want to submit the exam?`)) {
            window.onbeforeunload = null;
            localStorage.removeItem(localStorageKey);
            examForm.submit();
        }
    });
    
    sidebarHandle.addEventListener('click', () => examBody.classList.toggle('sidebar-collapsed'));
    fullscreenBtn.addEventListener('click', toggleFullscreen);
    examForm.addEventListener('change', saveProgress);

    // --- TIMER ---
    const timerDisplay = document.getElementById('timer');
    let timeLeft = parseInt("{{ $remainingSeconds }}", 10);
    const timer = setInterval(() => {
        if (timeLeft <= 0) {
            clearInterval(timer);
            timerDisplay.textContent = 'Time Up!';
            alert('Time is up! Your exam will be submitted automatically.');
            window.onbeforeunload = null;
            localStorage.removeItem(localStorageKey);
            examForm.submit();
        } else {
            timeLeft--;
            const h = Math.floor(timeLeft / 3600);
            const m = Math.floor((timeLeft % 3600) / 60);
            const s = Math.floor(timeLeft % 60);
            const timeString = `${String(h).padStart(2,'0')}:${String(m).padStart(2,'0')}:${String(s).padStart(2,'0')}`;
            timerDisplay.textContent = `Time Left: ${timeString}`;
        }
    }, 1000);

    // --- PAGE LEAVE WARNING ---
    window.onbeforeunload = e => (e.preventDefault(), e.returnValue = 'Are you sure you want to leave?');
    
    // --- INITIALIZE ---
    loadProgress();
    questions[0].classList.add('active');
    paletteButtons[0]?.classList.add('current');
    if(questionStatus[0] === 'not-visited') {
        updatePalette(0, 'not-answered');
        saveProgress();
    }
});
</script>
@endpush