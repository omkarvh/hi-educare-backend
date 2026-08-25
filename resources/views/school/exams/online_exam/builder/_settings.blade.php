{{--
    Step 2 — Settings.

    One form over the JSON `settings` bag. Every field here is read back through
    the ExamSettings DTO, never `$exam->settings['x']` directly, so the defaults
    shown match the defaults the engine actually applies.
--}}
@php $s = $exam->examSettings(); @endphp

<form action="{{ route('school.online-exam.builder.settings', $exam) }}" method="POST">
    @csrf @method('PUT')

    {{-- ── Marking ─────────────────────────────────────────────────────── --}}
    <div class="tpl-card no-hover tpl-form mb-3">
        <div class="tpl-card-head">
            <h5 class="tpl-card-title"><i class="fas fa-calculator"></i> Marking</h5>
        </div>
        <div class="tpl-card-body">
            <div class="row">
                <div class="col-md-4 form-group">
                    <label>How each question is worth</label>
                    <select name="marks_mode" class="form-control" id="oe-marks-mode">
                        <option value="manual" @selected(!$s->marksAuto())>Manual — use the marks on each question</option>
                        <option value="auto" @selected($s->marksAuto())>Auto — derive from difficulty weight</option>
                    </select>
                    <small class="form-text text-muted">
                        Auto multiplies a base value by each question's difficulty weight, so harder
                        questions are worth more without editing every one.
                    </small>
                </div>
                <div class="col-md-2 form-group" id="oe-base-marks-wrap">
                    <label>Base marks</label>
                    <input type="number" step="0.25" min="0" name="base_marks" class="form-control"
                           value="{{ $s->baseMarks() }}">
                    <small class="form-text text-muted">× the band weight.</small>
                </div>
                <div class="col-md-6 form-group">
                    <label class="d-block">Negative marking</label>
                    <div class="custom-control custom-switch mt-1">
                        <input type="checkbox" class="custom-control-input" id="oe-neg" name="negative_marking"
                               value="1" @checked($s->negativeMarking())>
                        <label class="custom-control-label" for="oe-neg">Deduct marks for a wrong answer</label>
                    </div>
                    <div class="mt-2" id="oe-neg-ratio-wrap">
                        <label class="small mb-1">Penalty ratio (of the question's marks)</label>
                        <input type="number" step="0.05" min="0" max="1" name="negative_ratio" class="form-control form-control-sm"
                               style="max-width:140px" value="{{ $s->negativeRatio() }}">
                        <small class="form-text text-muted">e.g. 0.25 deducts a quarter of the marks.</small>
                    </div>
                </div>
            </div>
            <div class="custom-control custom-switch">
                <input type="checkbox" class="custom-control-input" id="oe-partial" name="partial_credit"
                       value="1" @checked($s->partialCredit())>
                <label class="custom-control-label" for="oe-partial">
                    Award partial credit on multi-answer questions
                    <small class="text-muted d-block">Ticking 2 of 3 correct boxes scores 2/3, not 0 and not full marks.</small>
                </label>
            </div>
        </div>
    </div>

    {{-- ── Delivery ────────────────────────────────────────────────────── --}}
    <div class="tpl-card no-hover tpl-form mb-3">
        <div class="tpl-card-head">
            <h5 class="tpl-card-title"><i class="fas fa-random"></i> Delivery &amp; navigation</h5>
        </div>
        <div class="tpl-card-body">
            <div class="row">
                <div class="col-md-6">
                    <div class="custom-control custom-switch mb-2">
                        <input type="checkbox" class="custom-control-input" id="oe-shuffle-q" name="shuffle_questions"
                               value="1" @checked($s->shuffleQuestions())>
                        <label class="custom-control-label" for="oe-shuffle-q">Shuffle question order per student</label>
                    </div>
                    <div class="custom-control custom-switch mb-2">
                        <input type="checkbox" class="custom-control-input" id="oe-shuffle-o" name="shuffle_options"
                               value="1" @checked($s->shuffleOptions())>
                        <label class="custom-control-label" for="oe-shuffle-o">Shuffle answer options</label>
                    </div>
                    <div class="custom-control custom-switch mb-2">
                        <input type="checkbox" class="custom-control-input" id="oe-listview" name="question_list_view"
                               value="1" @checked($s->questionListView())>
                        <label class="custom-control-label" for="oe-listview">Show the question palette (jump between questions)</label>
                    </div>
                    <div class="custom-control custom-switch">
                        <input type="checkbox" class="custom-control-input" id="oe-nofinish" name="disable_finish_button"
                               value="1" @checked($s->disableFinishButton())>
                        <label class="custom-control-label" for="oe-nofinish">Hide the "Finish" button until the timer ends</label>
                    </div>
                </div>
                <div class="col-md-6 form-group">
                    <label>Moving between sections</label>
                    <select name="section_navigation" class="form-control">
                        <option value="free" @selected(!$s->sectionNavigationLocked())>Free — students can revisit any section</option>
                        <option value="locked" @selected($s->sectionNavigationLocked())>Locked — a section can't be reopened once left</option>
                    </select>
                    <div class="custom-control custom-switch mt-3">
                        <input type="checkbox" class="custom-control-input" id="oe-cutoff" name="section_cutoff_enabled"
                               value="1" @checked($s->sectionCutoffEnabled())>
                        <label class="custom-control-label" for="oe-cutoff">
                            Enforce per-section cut-offs
                            <small class="text-muted d-block">A section below its cut-off fails the whole paper (set the % on each section).</small>
                        </label>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- ── Attempts ────────────────────────────────────────────────────── --}}
    <div class="tpl-card no-hover tpl-form mb-3">
        <div class="tpl-card-head">
            <h5 class="tpl-card-title"><i class="fas fa-redo"></i> Attempts</h5>
        </div>
        <div class="tpl-card-body">
            <div class="row align-items-end">
                <div class="col-md-6 form-group mb-0">
                    <div class="custom-control custom-switch">
                        <input type="checkbox" class="custom-control-input" id="oe-restrict" name="restrict_attempts"
                               value="1" @checked($s->restrictAttempts())>
                        <label class="custom-control-label" for="oe-restrict">Limit how many times a student can sit this paper</label>
                    </div>
                </div>
                <div class="col-md-3 form-group mb-0" id="oe-maxatt-wrap">
                    <label class="small mb-1">Max attempts</label>
                    <input type="number" min="1" name="max_attempts" class="form-control"
                           value="{{ $s->get('max_attempts', 1) }}">
                </div>
            </div>
            <small class="form-text text-muted mt-2 mb-0">
                Practice sets ignore this and always allow unlimited attempts.
            </small>
        </div>
    </div>

    {{-- ── Results ─────────────────────────────────────────────────────── --}}
    <div class="tpl-card no-hover tpl-form mb-3">
        <div class="tpl-card-head">
            <h5 class="tpl-card-title"><i class="fas fa-poll"></i> Results &amp; feedback</h5>
        </div>
        <div class="tpl-card-body">
            <div class="row">
                <div class="col-md-6 form-group">
                    <label>When students see their score</label>
                    <select name="show_result_mode" class="form-control" id="oe-result-mode">
                        <option value="immediate" @selected($s->showResultMode() === 'immediate')>Immediately on submit</option>
                        <option value="after_close" @selected($s->showResultMode() === 'after_close')>After the schedule closes</option>
                        <option value="scheduled" @selected($s->showResultMode() === 'scheduled')>On a scheduled date &amp; time</option>
                        <option value="manual" @selected($s->showResultMode() === 'manual')>Only when I release results</option>
                    </select>
                    <div class="mt-2" id="oe-result-release-at-wrap"
                         style="{{ $s->showResultMode() === 'scheduled' ? '' : 'display:none;' }}">
                        <label class="small mb-1">Release results on</label>
                        <input type="datetime-local" name="result_release_at" class="form-control"
                               value="{{ optional($s->resultReleaseAt())->format('Y-m-d\TH:i') }}">
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="custom-control custom-switch mb-2">
                        <input type="checkbox" class="custom-control-input" id="oe-review" name="allow_review"
                               value="1" @checked($s->allowReview())>
                        <label class="custom-control-label" for="oe-review">Let students review their answers afterwards</label>
                    </div>
                    <div class="custom-control custom-switch mb-2">
                        <input type="checkbox" class="custom-control-input" id="oe-hidesol" name="hide_solutions"
                               value="1" @checked($s->hideSolutions())>
                        <label class="custom-control-label" for="oe-hidesol">Hide worked solutions on the review screen</label>
                    </div>
                    <div class="custom-control custom-switch mb-2">
                        <input type="checkbox" class="custom-control-input" id="oe-leader" name="show_leaderboard"
                               value="1" @checked($s->showLeaderboard())>
                        <label class="custom-control-label" for="oe-leader">Show a class leaderboard</label>
                    </div>
                    <div class="custom-control custom-switch">
                        <input type="checkbox" class="custom-control-input" id="oe-showdiff" name="show_difficulty"
                               value="1" @checked($s->showDifficultyToStudent())>
                        <label class="custom-control-label" for="oe-showdiff">
                            Show each question's difficulty to the student
                            <small class="text-muted d-block">Off for exams — a "Hard" label changes whether a student even attempts it.</small>
                        </label>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <button type="submit" class="btn tpl-btn-primary"><i class="fas fa-save mr-1"></i> Save Settings</button>
</form>

@push('js')
<script>
(function () {
    // Reveal the dependent inputs only when their parent toggle is on, so the
    // form never shows a penalty ratio for an exam with no negative marking.
    function bind(toggleId, wrapId) {
        var t = document.getElementById(toggleId), w = document.getElementById(wrapId);
        if (!t || !w) return;
        function sync() { w.style.display = t.checked ? '' : 'none'; }
        t.addEventListener('change', sync); sync();
    }
    bind('oe-neg', 'oe-neg-ratio-wrap');
    bind('oe-restrict', 'oe-maxatt-wrap');

    var mode = document.getElementById('oe-marks-mode'), baseWrap = document.getElementById('oe-base-marks-wrap');
    function syncMode() { baseWrap.style.display = mode.value === 'auto' ? '' : 'none'; }
    if (mode && baseWrap) { mode.addEventListener('change', syncMode); syncMode(); }

    var resultMode = document.getElementById('oe-result-mode'),
        releaseWrap = document.getElementById('oe-result-release-at-wrap');
    function syncResultMode() { releaseWrap.style.display = resultMode.value === 'scheduled' ? '' : 'none'; }
    if (resultMode && releaseWrap) { resultMode.addEventListener('change', syncResultMode); syncResultMode(); }
})();
</script>
@endpush
