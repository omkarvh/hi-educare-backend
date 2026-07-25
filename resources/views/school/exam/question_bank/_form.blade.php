@csrf
<div class="tpl-card-body">
    <div class="row">
        <div class="col-md-6 form-group">
            <label>@term('class') <span class="text-danger">*</span></label>
            <select name="school_class_id" id="class_id" class="form-control" required>
                <option value="">-- Select @term('class') --</option>
                @foreach($classes as $class)
                <option value="{{ $class->id }}" {{ (isset($question) && $question->school_class_id == $class->id) ? 'selected' : '' }}>
                    {{ $class->name }}
                </option>
                @endforeach
            </select>
        </div>
        <div class="col-md-6 form-group">
            <label>@term('subject') <span class="text-danger">*</span></label>
            <select name="subject_id" id="subject_id" class="form-control" required>
                <option value="">-- Select @term('subject') --</option>
                @if(isset($question))
                @foreach($subjects as $subject)
                <option value="{{ $subject->id }}" {{ $question->subject_id == $subject->id ? 'selected' : '' }}>{{ $subject->name }}</option>
                @endforeach
                @endif
            </select>
        </div>
    </div>

    <div class="form-group">
        <label>Question <span class="text-danger">*</span></label>
        {{-- Changed to use an ID for Summernote --}}
        <textarea name="question" id="question_editor" class="form-control" required>{{ old('question', $question->question ?? '') }}</textarea>
    </div>

    <hr>
    <h5>Options &amp; Correct Answer</h5>
    <p class="text-muted">Enter the text for each option and select the radio button corresponding to the correct answer.</p>
    @php
    $options = isset($question) ? $question->options : ['A' => '', 'B' => '', 'C' => '', 'D' => ''];
    @endphp
    @foreach($options as $key => $value)
    <div class="input-group mb-3">
        <div class="input-group-prepend">
            <span class="input-group-text">Option {{ $key }}</span>
            <div class="input-group-text">
                <input type="radio" name="correct_answer" value="{{ $key }}" {{ (isset($question) && $question->correct_answer == $key) ? 'checked' : '' }} required>
            </div>
        </div>
        <input type="text" name="options[{{ $key }}]" class="form-control" value="{{ $value }}" required>
    </div>
    @endforeach

    <div class="form-group mb-0">
        <label>Marks <span class="text-danger">*</span></label>
        <input type="number" name="marks" class="form-control" value="{{ old('marks', $question->marks ?? 1) }}" min="1" required>
    </div>
</div>
<div class="tpl-card-foot">
    <a href="{{ route('school.online-exam.question-bank.index') }}" class="btn tpl-btn-ghost">Cancel</a>
    <button type="submit" class="btn tpl-btn-primary"><i class="fas fa-save mr-1"></i> {{ $buttonText ?? 'Save Question' }}</button>
</div>
