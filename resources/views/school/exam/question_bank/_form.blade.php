{{--
    Question authoring form.

    Only the COMMON fields live here. The answer-definition half is rendered by
    public/js/online-exam-question-editor.js from the SELECTED TYPE'S OWN
    schema(), so adding a tenth question type needs a PHP class and a registry
    line — not a change to this template.
--}}
@csrf
@php
    $question = $question ?? null;
    $selectedType = old('question_type', $question->question_type ?? 'mcq_single');
@endphp

<div class="tpl-card-body">

    @if ($errors->has('payload'))
        {{-- The type class rejected the definition. Its message is specific
             ("Blank {{2}} has no accepted answer"), so show it verbatim. --}}
        <div class="alert alert-danger">
            <i class="fas fa-exclamation-triangle mr-1"></i> {{ $errors->first('payload') }}
        </div>
    @endif

    <div class="row">
        <div class="col-md-4 form-group">
            <label>Question Type <span class="text-danger">*</span></label>
            <select name="question_type" id="question_type" class="form-control">
                @foreach($typeOptions as $key => $label)
                    <option value="{{ $key }}" @selected($selectedType === $key)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-4 form-group">
            <label>@term('class') <span class="text-danger">*</span></label>
            <select name="school_class_id" id="class_id" class="form-control" required>
                <option value="">-- Select @term('class') --</option>
                @foreach($classes as $class)
                    <option value="{{ $class->id }}" @selected((int) old('school_class_id', $question->school_class_id ?? 0) === $class->id)>
                        {{ $class->name }}
                    </option>
                @endforeach
            </select>
        </div>
        <div class="col-md-4 form-group">
            <label>@term('subject') <span class="text-danger">*</span></label>
            <select name="subject_id" id="subject_id" class="form-control" required>
                <option value="">-- Select @term('subject') --</option>
                @foreach($subjects as $subject)
                    <option value="{{ $subject->id }}" @selected((int) old('subject_id', $question->subject_id ?? 0) === $subject->id)>
                        {{ $subject->name }}{{ $subject->subject_code ? ' ('.$subject->subject_code.')' : '' }}
                    </option>
                @endforeach
            </select>
        </div>
    </div>

    <div class="form-group">
        <label>Question <span class="text-danger">*</span></label>
        <textarea name="question" id="question_editor" class="form-control" required>{{ old('question', $question->question ?? '') }}</textarea>
        <small class="form-text text-muted">
            Maths renders with KaTeX — wrap inline formulas in <code>$…$</code> and display formulas in <code>$$…$$</code>.
            Tables come from the editor's own table button.
        </small>
    </div>

    {{-- Live equation preview, so an author sees what a student will see
         BEFORE the paper goes out. KaTeX is served from local-cdn-cache like
         every other vendored asset — no CDN call, works offline. --}}
    <div id="katex-preview" class="border rounded p-3 mb-3 bg-light" style="display:none;">
        <small class="text-muted d-block mb-2 text-uppercase" style="letter-spacing:.04em;font-size:.7rem;">Rendered preview</small>
        <div id="katex-preview-body"></div>
    </div>

    <div id="grading-note" class="alert py-2 small"></div>

    <hr>
    <h5 class="mb-3">Answer Definition</h5>

    {{-- Rendered from the type's schema() by the editor script. --}}
    <div id="type-editor"></div>

    <hr>

    <div class="row">
        <div class="col-md-3 form-group">
            <label>Marks <span class="text-danger">*</span></label>
            <input type="number" step="0.25" min="0" name="marks" class="form-control"
                   value="{{ old('marks', $question->marks ?? 1) }}" required>
        </div>
        <div class="col-md-3 form-group">
            <label>Negative Marks</label>
            <input type="number" step="0.25" min="0" name="negative_marks" class="form-control"
                   value="{{ old('negative_marks', $question->negative_marks ?? 0) }}">
            <small class="form-text text-muted">Only applied when the paper enables negative marking.</small>
        </div>
        <div class="col-md-3 form-group">
            <label>Difficulty</label>
            <select name="difficulty" class="form-control">
                @foreach($bandOptions as $key => $label)
                    <option value="{{ $key }}" @selected(old('difficulty', $question->difficulty ?? 'medium') === $key)>{{ $label }}</option>
                @endforeach
            </select>
            <small class="form-text text-muted">Drives paper blueprints, auto-marks and adaptive practice.</small>
        </div>
        <div class="col-md-3 form-group">
            <label class="d-flex justify-content-between align-items-center">
                <span>Topic</span>
                {{-- Inline add: needing a topic that does not exist yet must not
                     cost the author a half-filled form. --}}
                <a href="#" id="qtQuickAddToggle" class="small">+ New</a>
            </label>
            <select name="question_topic_id" id="questionTopicSelect" class="form-control">
                <option value="">-- None --</option>
                @foreach($topics as $topic)
                    <option value="{{ $topic->id }}" @selected((int) old('question_topic_id', $question->question_topic_id ?? 0) === $topic->id)>
                        {{ $topic->fullName() }}
                    </option>
                @endforeach
            </select>

            <div id="qtQuickAdd" class="mt-2" style="display:none;">
                <div class="input-group input-group-sm">
                    <input type="text" id="qtQuickAddName" class="form-control"
                           maxlength="150" placeholder="New topic name">
                    <div class="input-group-append">
                        <button type="button" class="btn btn-secondary" id="qtQuickAddSave">Add</button>
                    </div>
                </div>
                <small class="form-text text-muted" id="qtQuickAddHint">
                    Filed under the subject selected above.
                </small>
            </div>

            <small class="form-text text-muted">
                Tagged questions drive the practice ladder and the mastery report.
                <a href="{{ route('school.online-exam.question-topics.index') }}" target="_blank">Manage topics</a>
            </small>
        </div>
    </div>

    <div class="row">
        <div class="col-md-6 form-group">
            <label>Solution / Explanation</label>
            <textarea name="solution_html" class="form-control" rows="2">{{ old('solution_html', $question->solution_html ?? '') }}</textarea>
            <small class="form-text text-muted">Shown after submission unless the paper hides solutions.</small>
        </div>
        <div class="col-md-6 form-group">
            <label>Hint</label>
            <textarea name="hint_html" class="form-control" rows="2">{{ old('hint_html', $question->hint_html ?? '') }}</textarea>
        </div>
    </div>

    <div class="row">
        <div class="col-md-6 form-group">
            <label>Tags</label>
            <input type="text" name="tags" class="form-control"
                   value="{{ old('tags', isset($question) && is_array($question->tags) ? implode(', ', $question->tags) : '') }}"
                   placeholder="mensuration, board-2024">
            <small class="form-text text-muted">Comma-separated.</small>
        </div>
        <div class="col-md-6 form-group">
            <label>Attachments</label>
            <input type="file" name="attachments[]" class="form-control-file" multiple
                   accept="image/*,audio/*,video/*,application/pdf">
            <small class="form-text text-muted">
                Image, audio, video or PDF. <strong>Any</strong> question type can carry them — which is why
                there is no separate "audio question" type: a listening comprehension is an ordinary
                MCQ with a clip attached.
            </small>
        </div>
    </div>

    @if(isset($question) && $question->attachments->isNotEmpty())
        <div class="form-group">
            <label class="d-block">Current Attachments</label>
            <div class="d-flex flex-wrap" style="gap:10px;">
                @foreach($question->attachments as $attachment)
                    <div class="border rounded p-2" style="min-width:190px;">
                        <div class="small text-muted text-uppercase">{{ $attachment->kind }}</div>
                        <div class="text-truncate" style="max-width:180px;" title="{{ $attachment->original_name }}">
                            {{ $attachment->original_name }}
                        </div>
                        <label class="small mb-0 mt-1 d-flex align-items-center">
                            <input type="checkbox" name="remove_attachments[]" value="{{ $attachment->id }}" class="mr-1">
                            Remove
                        </label>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    {{-- The state lives on the save buttons below rather than in a checkbox
         here: "draft or published" is a decision you make AS you save, and a
         checkbox above the fold got set once and then forgotten. --}}
    <input type="hidden" name="is_active" id="questionIsActive"
           value="{{ old('is_active', ($question->is_active ?? true) ? 1 : 0) }}">
</div>

<div class="tpl-card-foot">
    <a href="{{ route('school.online-exam.question-bank.index') }}" class="btn tpl-btn-ghost">Cancel</a>
    {{-- NOT type="submit". Pressing Enter in any field implicitly submits via
         the form's FIRST submit button, which would silently unpublish a live
         question. As a plain button it can never be the implicit default, so
         Enter keeps whatever state the question already has. --}}
    <button type="button" class="btn tpl-btn-ghost" data-save-state="0">
        <i class="fas fa-pen-nib mr-1"></i> Save as draft
    </button>
    <button type="submit" class="btn tpl-btn-primary" data-save-state="1">
        <i class="fas fa-save mr-1"></i> {{ $buttonText ?? 'Save & publish' }}
    </button>
</div>

@php
    // Built here rather than inline in @json(): Blade's directive-argument
    // parser miscounts the brackets of a multi-line ternary-with-array literal
    // and emits a PHP parse error ("unclosed '['").
    $oeExisting = isset($question) ? [
        'question_type' => $question->question_type,
        'content'       => $question->content,
        'answer_key'    => $question->answer_key,
    ] : null;
@endphp
@push('js')
<script>
    window.OE_TYPE_SCHEMAS = @json($typeSchemas);
    window.OE_EXISTING = @json($oeExisting);
</script>
<script src="{{ asset('js/online-exam-question-editor.js') }}"></script>
@endpush
