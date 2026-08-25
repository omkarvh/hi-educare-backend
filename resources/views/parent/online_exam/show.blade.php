@extends('adminlte::page', ['layout' => 'blank'])

@section('title', $exam->title)

@push('css')
<link href="{{ asset('local-cdn-cache/katex/katex.min.css') }}" rel="stylesheet">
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

    /* answer widgets (P3 multi-type player) */
    .oe-choice { display:flex; align-items:flex-start; gap:10px; padding:12px 14px; margin-bottom:10px;
        border:1px solid #dfe3e8; border-radius:8px; cursor:pointer; transition:.12s; }
    .oe-choice:hover { border-color:#3498db; background:#f4f9fe; }
    .oe-choice input { margin-top:3px; transform:scale(1.2); }
    .oe-choice:has(input:checked) { border-color:#3498db; background:#eaf4fd; }
    .oe-match-grid { display:flex; flex-direction:column; gap:10px; }
    .oe-match-row { display:flex; align-items:center; gap:12px; }
    .oe-match-left { flex:1; padding:10px 12px; background:#f4f6f8; border-radius:8px; }
    .oe-match-row select { flex:1; max-width:260px; }
    .oe-order-item { display:flex; align-items:center; justify-content:space-between; gap:10px;
        padding:10px 12px; margin-bottom:8px; border:1px solid #dfe3e8; border-radius:8px; background:#fff; }
    .oe-order-btns { white-space:nowrap; }
    .oe-blanks-text { font-size:1.1rem; line-height:2.2; }
    .oe-blank { display:inline-block; width:120px; border:none; border-bottom:2px solid #3498db;
        background:#f4f9fe; padding:2px 6px; margin:0 4px; }
    .oe-blank:focus { outline:none; background:#eaf4fd; }
    .oe-attachment audio, .oe-attachment video { margin-top:6px; }
    .oe-passage { background:#fbfaf5; border:1px solid #ece7d5; border-left:4px solid #c9a94a;
        border-radius:8px; padding:14px 18px; margin-bottom:18px; max-height:320px; overflow-y:auto; line-height:1.7; }
    .oe-passage-label { font-size:.72rem; text-transform:uppercase; letter-spacing:.05em; color:#a08a3e;
        font-weight:700; margin-bottom:8px; }
    .oe-feedback { margin-top:16px; padding:12px 16px; border-radius:8px; border:1px solid; }
    .oe-feedback.correct { background:#eafaf1; border-color:#a3e4c1; color:#1e7e46; }
    .oe-feedback.incorrect { background:#fdecea; border-color:#f5b7b1; color:#a93226; }
    .oe-feedback.pending { background:#fef9e7; border-color:#f7dc6f; color:#7d6608; }
    .oe-feedback .oe-fb-sol { margin-top:8px; padding-top:8px; border-top:1px solid rgba(0,0,0,.08); color:#333; font-size:.92rem; }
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
            <small id="save-state" class="mr-3" style="min-width: 130px; text-align: right;"></small>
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
                            {{-- Questions arrive as arrays built by each type's
                                 studentPayload(), the only serializer allowed to
                                 touch a question mid-attempt — so no answer key
                                 can reach this template. Each type's answer widget
                                 is rendered by _answer_input. --}}
                            @foreach($questions as $index => $question)
                                @php $qid = $question['id']; @endphp
                                <div class="question-panel" id="question-{{ $index }}" data-question-id="{{ $qid }}">
                                    <div class="d-flex justify-content-between">
                                        <h5 class="font-weight-bold">Question {{ $index + 1 }}</h5>
                                        @if(!empty($question['section_name']))<span class="badge badge-light">{{ $question['section_name'] }}</span>@endif
                                    </div>
                                    <p class="text-muted">Marks: {{ $question['marks'] }}</p>
                                    <hr>
                                    @if(!empty($question['passage_html']))
                                        <div class="oe-passage">
                                            <div class="oe-passage-label"><i class="fas fa-book-open mr-1"></i> Read the passage</div>
                                            {!! $question['passage_html'] !!}
                                        </div>
                                    @endif
                                    <div class="lead" style="font-size: 1.1rem;">{!! $question['question'] !!}</div>
                                    @if(!empty($question['attachments']))
                                        <div class="oe-attachments mt-3">
                                            @include('parent.online_exam._attachments', ['attachments' => $question['attachments']])
                                        </div>
                                    @endif
                                    <div class="options mt-4">
                                        @include('parent.online_exam._answer_input', ['question' => $question, 'qid' => $qid])
                                    </div>
                                    {{-- Practice-mode instant feedback lands here, populated per answer. --}}
                                    <div class="oe-feedback" data-qid="{{ $qid }}" style="display:none;"></div>
                                </div>
                            @endforeach
                        </div>
                        <div class="card-footer d-flex justify-content-between bg-light">
                            <div>
                                <button type="button" class="btn btn-warning" id="mark-review-btn"><i class="fas fa-flag"></i> Mark for Review &amp; Next</button>
                                <button type="button" class="btn btn-secondary" id="clear-response-btn"><i class="fas fa-times"></i> Clear Response</button>
                            </div>
                            <button type="button" class="btn btn-primary px-4" id="save-next-btn">Save &amp; Next <i class="fas fa-chevron-right"></i></button>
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
<script src="{{ asset('local-cdn-cache/katex/katex.min.js') }}"></script>
<script src="{{ asset('local-cdn-cache/katex/contrib/auto-render.min.js') }}"></script>
<script>
window.OE_SAVED = @json($savedAnswers ?? []);
window.OE_PRACTICE = @json($exam->isPractice());
document.addEventListener('DOMContentLoaded', function () {
    // Equations must render for the STUDENT, not just the author — otherwise a
    // maths paper ships as raw TeX.
    if (window.renderMathInElement) {
        window.renderMathInElement(document.getElementById('exam-body'), {
            delimiters: [
                { left: '$$', right: '$$', display: true },
                { left: '\\[', right: '\\]', display: true },
                { left: '$',  right: '$',  display: false },
                { left: '\\(', right: '\\)', display: false }
            ],
            throwOnError: false
        });
    }

    const examBody = document.getElementById('exam-body');
    const examForm = document.getElementById('exam-form');
    const panels = Array.from(document.querySelectorAll('.question-panel'));
    const paletteButtons = Array.from(document.querySelectorAll('.palette-btn'));
    const total = panels.length;
    let currentIndex = 0;
    const questionStatus = new Array(total).fill('not-visited');
    const localStorageKey = `exam_progress_{{ $attempt->id }}`;

    const saveNextBtn = document.getElementById('save-next-btn'),
          markReviewBtn = document.getElementById('mark-review-btn'),
          clearResponseBtn = document.getElementById('clear-response-btn'),
          submitExamBtn = document.getElementById('submit-exam-btn'),
          sidebarHandle = document.getElementById('sidebar-handle'),
          fullscreenBtn = document.getElementById('fullscreen-btn');

    // ── per-type answer handling ──────────────────────────────────────────
    // Each block produces / restores the exact raw shape the matching
    // QuestionType::normalizeResponse() accepts, so the widget the student uses
    // and the grader that scores it never disagree.
    function area(panel) { return panel.querySelector('.answer-area'); }

    function collectAnswer(panel) {
        const a = area(panel); if (!a) return null;
        switch (a.dataset.qtype) {
            case 'mcq_single': { const r = a.querySelector('input[type=radio]:checked'); return r ? { choice: r.value } : null; }
            case 'true_false': { const r = a.querySelector('input[type=radio]:checked'); return r ? { value: r.value } : null; }
            case 'mcq_multi': { const v = Array.from(a.querySelectorAll('input[type=checkbox]:checked')).map(c => c.value); return v.length ? { choices: v } : null; }
            case 'match_following': { const p = {}; a.querySelectorAll('select.oe-match').forEach(s => { if (s.value) p[s.dataset.left] = s.value; }); return Object.keys(p).length ? { pairs: p } : null; }
            case 'ordering': { const o = Array.from(a.querySelectorAll('.oe-order-item')).map(li => li.dataset.itemId); return o.length ? { order: o } : null; }
            case 'fill_blanks': { const b = {}; a.querySelectorAll('.oe-blank').forEach(i => { if (i.value.trim() !== '') b[i.dataset.n] = i.value; }); return Object.keys(b).length ? { blanks: b } : null; }
            case 'short_answer': { const i = a.querySelector('.oe-text'); return i && i.value.trim() !== '' ? { text: i.value } : null; }
            case 'paragraph': { const t = a.querySelector('.oe-textarea'); return t && t.value.trim() !== '' ? { text: t.value } : null; }
            default: return null;
        }
    }

    function restoreAnswer(panel, response) {
        const a = area(panel); if (!a || !response) return;
        switch (a.dataset.qtype) {
            case 'mcq_single': { const r = a.querySelector(`input[type=radio][value="${response.choice}"]`); if (r) r.checked = true; break; }
            case 'true_false': { const v = (response.value === true || response.value === 'true') ? 'true' : ((response.value === false || response.value === 'false') ? 'false' : null); if (v) { const r = a.querySelector(`input[type=radio][value="${v}"]`); if (r) r.checked = true; } break; }
            case 'mcq_multi': { (response.choices || []).forEach(v => { const c = a.querySelector(`input[type=checkbox][value="${v}"]`); if (c) c.checked = true; }); break; }
            case 'match_following': { const p = response.pairs || {}; Object.keys(p).forEach(l => { const s = a.querySelector(`select.oe-match[data-left="${l}"]`); if (s) s.value = p[l]; }); break; }
            case 'ordering': { const ul = a.querySelector('.oe-order'); (response.order || []).forEach(id => { const li = ul && ul.querySelector(`.oe-order-item[data-item-id="${id}"]`); if (li) ul.appendChild(li); }); if ((response.order || []).length) a.dataset.touched = '1'; break; }
            case 'fill_blanks': { const b = response.blanks || {}; Object.keys(b).forEach(n => { const i = a.querySelector(`.oe-blank[data-n="${n}"]`); if (i) i.value = b[n]; }); break; }
            case 'short_answer': { const i = a.querySelector('.oe-text'); if (i) i.value = response.text || ''; break; }
            case 'paragraph': { const t = a.querySelector('.oe-textarea'); if (t) { t.value = response.text || ''; wordCount(t); } break; }
        }
    }

    function clearAnswer(panel) {
        const a = area(panel); if (!a) return;
        a.querySelectorAll('input[type=radio],input[type=checkbox]').forEach(i => i.checked = false);
        a.querySelectorAll('select.oe-match').forEach(s => s.value = '');
        a.querySelectorAll('.oe-blank,.oe-text,.oe-textarea').forEach(i => i.value = '');
    }

    function isAnswered(panel) {
        const ans = collectAnswer(panel);
        if (!ans) return false;
        const a = area(panel);
        // An ordering always has an order once rendered; only count it answered
        // once the student has actually moved something.
        if (a && a.dataset.qtype === 'ordering') return a.dataset.touched === '1';
        return true;
    }

    function wordCount(textarea) {
        const a = textarea.closest('.answer-area'); if (!a) return;
        const wc = a.querySelector('.oe-wordcount');
        if (wc) { const n = textarea.value.trim() ? textarea.value.trim().split(/\s+/).length : 0; wc.textContent = n + ' words'; }
    }

    // ── navigation & palette ──────────────────────────────────────────────
    function showQuestion(index) {
        if (index >= total || index < 0 || index === currentIndex) return;
        panels[currentIndex].classList.remove('active');
        paletteButtons[currentIndex]?.classList.remove('current');
        currentIndex = index;
        panels[currentIndex].classList.add('active');
        paletteButtons[currentIndex]?.classList.add('current');
        if (questionStatus[currentIndex] === 'not-visited') { updatePalette(currentIndex, 'not-answered'); saveProgress(); }
    }

    function updatePalette(index, status) {
        questionStatus[index] = status;
        const btn = paletteButtons[index];
        if (btn) { btn.className = 'btn palette-btn ' + status; if (index === currentIndex) btn.classList.add('current'); }
    }

    function stampStatus(isMarking) {
        const answered = isAnswered(panels[currentIndex]);
        updatePalette(currentIndex, isMarking ? 'marked' : (answered ? 'answered' : 'not-answered'));
    }

    function saveProgress() {
        // localStorage mirrors only the palette state — the SERVER holds the
        // answers (it survives a device change, which localStorage does not).
        localStorage.setItem(localStorageKey, JSON.stringify({ status: questionStatus }));
    }

    // ── server autosave ───────────────────────────────────────────────────
    const saveAnswerUrl = "{{ route('parent.online-exam.save-answer', $exam) }}";
    const csrfToken = "{{ csrf_token() }}";
    const pendingSaves = new Map();
    let saveIndicatorTimer = null;
    const syncTimers = new Map();

    function flagSaveState(text, ok) {
        const el = document.getElementById('save-state'); if (!el) return;
        el.textContent = text; el.style.color = ok ? '#2ecc71' : '#f39c12';
        clearTimeout(saveIndicatorTimer);
        if (ok) saveIndicatorTimer = setTimeout(() => { el.textContent = ''; }, 2000);
    }

    async function pushAnswer(questionId, value, marked) {
        try {
            const res = await fetch(saveAnswerUrl, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' },
                body: JSON.stringify({ question_bank_id: parseInt(questionId, 10), answer: value, is_marked_for_review: !!marked })
            });
            if (!res.ok) throw new Error('save failed');
            pendingSaves.delete(questionId);
            flagSaveState('Saved', true);
            // Practice mode grades as you go — show the verdict immediately.
            if (window.OE_PRACTICE && value !== null) {
                const data = await res.json().catch(() => ({}));
                if (data.feedback) renderFeedback(questionId, data.feedback);
            }
        } catch (e) {
            pendingSaves.set(questionId, { value, marked });
            flagSaveState('Offline — will retry', false);
        }
    }

    function renderFeedback(questionId, fb) {
        const box = document.querySelector(`.oe-feedback[data-qid="${questionId}"]`);
        if (!box) return;
        let cls, head;
        if (fb.needs_review) { cls = 'pending'; head = '<i class="fas fa-hourglass-half mr-1"></i> Submitted — this one is graded by your teacher.'; }
        else if (fb.is_correct) { cls = 'correct'; head = `<i class="fas fa-check-circle mr-1"></i> Correct! +${fb.marks_awarded}`; }
        else { cls = 'incorrect'; head = '<i class="fas fa-times-circle mr-1"></i> Not quite.'; }

        let html = '<div>' + head + '</div>';
        const sol = fb.review && fb.review.solution_html;
        if (sol) html += '<div class="oe-fb-sol"><strong>Solution:</strong> ' + sol + '</div>';

        box.className = 'oe-feedback ' + cls;
        box.innerHTML = html;
        box.style.display = 'block';
        if (window.renderMathInElement) { try { window.renderMathInElement(box, { delimiters: [{left:'$$',right:'$$',display:true},{left:'$',right:'$',display:false}], throwOnError:false }); } catch (e) {} }
    }

    function retryPendingSaves() {
        for (const [qid, p] of Array.from(pendingSaves.entries())) pushAnswer(qid, p.value, p.marked);
    }
    setInterval(retryPendingSaves, 10000);
    window.addEventListener('online', retryPendingSaves);

    function syncAnswer(panel, marked) {
        pushAnswer(panel.dataset.questionId, collectAnswer(panel), !!marked);
    }
    // Text typing is debounced so we don't fire a request per keystroke.
    function debouncedSync(panel) {
        const qid = panel.dataset.questionId;
        clearTimeout(syncTimers.get(qid));
        syncTimers.set(qid, setTimeout(() => syncAnswer(panel, questionStatus[panels.indexOf(panel)] === 'marked'), 600));
    }

    function loadProgress() {
        const saved = window.OE_SAVED || {};
        panels.forEach(panel => { const qid = panel.dataset.questionId; if (saved[qid]) restoreAnswer(panel, saved[qid]); });

        const progress = JSON.parse(localStorage.getItem(localStorageKey) || 'null');
        if (progress && Array.isArray(progress.status)) progress.status.forEach((s, i) => updatePalette(i, s));

        panels.forEach((panel, i) => { if (isAnswered(panel) && questionStatus[i] !== 'marked') updatePalette(i, 'answered'); });
    }

    // ── events ────────────────────────────────────────────────────────────
    function onChanged(panel) { stampStatus(false); saveProgress(); }

    examForm.addEventListener('change', e => {
        const panel = e.target.closest('.question-panel'); if (!panel) return;
        onChanged(panel);
        syncAnswer(panel, questionStatus[panels.indexOf(panel)] === 'marked');
    });
    examForm.addEventListener('input', e => {
        if (e.target.classList.contains('oe-textarea')) wordCount(e.target);
        if (e.target.matches('.oe-text, .oe-textarea, .oe-blank')) {
            const panel = e.target.closest('.question-panel'); if (!panel) return;
            stampStatus(false); saveProgress(); debouncedSync(panel);
        }
    });

    // Ordering up/down (delegated so it works for every question).
    examBody.addEventListener('click', e => {
        const up = e.target.closest('.oe-up'), down = e.target.closest('.oe-down');
        if (!up && !down) return;
        const li = e.target.closest('.oe-order-item'); const ul = li.parentElement;
        li.closest('.answer-area').dataset.touched = '1';
        if (up && li.previousElementSibling) ul.insertBefore(li, li.previousElementSibling);
        if (down && li.nextElementSibling) ul.insertBefore(li.nextElementSibling, li);
        const panel = li.closest('.question-panel');
        stampStatus(false); saveProgress(); syncAnswer(panel, false);
    });

    saveNextBtn.addEventListener('click', () => {
        stampStatus(false); saveProgress(); syncAnswer(panels[currentIndex], false);
        if (currentIndex < total - 1) showQuestion(currentIndex + 1); else alert('You have reached the last question.');
    });
    markReviewBtn.addEventListener('click', () => {
        stampStatus(true); saveProgress(); syncAnswer(panels[currentIndex], true);
        if (currentIndex < total - 1) showQuestion(currentIndex + 1); else alert('You have reached the last question.');
    });
    clearResponseBtn.addEventListener('click', () => {
        clearAnswer(panels[currentIndex]); updatePalette(currentIndex, 'not-answered'); saveProgress(); syncAnswer(panels[currentIndex], false);
    });
    document.getElementById('question-palette').addEventListener('click', e => {
        if (e.target.matches('.palette-btn')) { stampStatus(false); saveProgress(); showQuestion(parseInt(e.target.dataset.targetIndex)); }
    });
    sidebarHandle.addEventListener('click', () => examBody.classList.toggle('sidebar-collapsed'));
    fullscreenBtn.addEventListener('click', toggleFullscreen);

    function toggleFullscreen() {
        const icon = fullscreenBtn.querySelector('i');
        if (!document.fullscreenElement) document.documentElement.requestFullscreen().then(() => icon.className = 'fas fa-compress-arrows-alt fa-lg');
        else document.exitFullscreen().then(() => icon.className = 'fas fa-expand-arrows-alt fa-lg');
    }

    // ── submit ────────────────────────────────────────────────────────────
    // Posts the whole answer map as JSON (nested shapes like matching pairs and
    // fill-in blanks can't ride a plain form field), and the server re-saves
    // each one so a student whose autosave failed still submits everything.
    async function submitExam() {
        const answers = {};
        panels.forEach(p => { const a = collectAnswer(p); if (a !== null) answers[p.dataset.questionId] = a; });
        window.onbeforeunload = null;
        localStorage.removeItem(localStorageKey);
        try {
            const res = await fetch(examForm.action, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' },
                body: JSON.stringify({ answers })
            });
            const data = await res.json().catch(() => ({}));
            window.location = data.redirect || "{{ route('parent.online-exam.index') }}";
        } catch (e) {
            window.location = "{{ route('parent.online-exam.index') }}";
        }
    }

    submitExamBtn.addEventListener('click', () => {
        stampStatus(false); saveProgress();
        if (confirm('Are you sure you want to submit the exam?')) submitExam();
    });

    // ── timer (server-authoritative) ──────────────────────────────────────
    const timerDisplay = document.getElementById('timer');
    let timeLeft = parseInt("{{ $remainingSeconds }}", 10);
    const timer = setInterval(() => {
        if (timeLeft <= 0) {
            clearInterval(timer);
            timerDisplay.textContent = 'Time Up!';
            alert('Time is up! Your exam will be submitted automatically.');
            submitExam();
        } else {
            timeLeft--;
            const h = Math.floor(timeLeft / 3600), m = Math.floor((timeLeft % 3600) / 60), s = Math.floor(timeLeft % 60);
            timerDisplay.textContent = `Time Left: ${String(h).padStart(2, '0')}:${String(m).padStart(2, '0')}:${String(s).padStart(2, '0')}`;
        }
    }, 1000);

    window.onbeforeunload = e => (e.preventDefault(), e.returnValue = 'Are you sure you want to leave?');

    // ── init ──────────────────────────────────────────────────────────────
    loadProgress();
    panels[0].classList.add('active');
    paletteButtons[0]?.classList.add('current');
    if (questionStatus[0] === 'not-visited') { updatePalette(0, 'not-answered'); saveProgress(); }
});
</script>
@endpush
