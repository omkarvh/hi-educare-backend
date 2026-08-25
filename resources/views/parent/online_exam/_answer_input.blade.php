{{--
    The answer widget for one question, chosen by its type.

    Before P3 the player rendered ONLY radio buttons, so a paper using any of the
    other eight question types showed the question text with no way to answer it.
    Each block below renders the input for one type; the collect/restore JS in
    show.blade.php reads and writes them into the exact raw shape that type's
    normalizeResponse() expects.

    Expects: $question (the studentPayload array) and $qid.
--}}
@php $type = $question['question_type'] ?? 'mcq_single'; @endphp

<div class="answer-area" data-qid="{{ $qid }}" data-qtype="{{ $type }}">
    @switch($type)

        @case('mcq_single')
        @case('true_false')
            @foreach($question['choices'] ?? [] as $choice)
                <label class="oe-choice">
                    <input type="radio" name="q{{ $qid }}" value="{{ $choice['id'] }}">
                    <span>{!! $choice['html'] !!}</span>
                </label>
            @endforeach
            @break

        @case('mcq_multi')
            <p class="text-muted small mb-2"><i class="fas fa-info-circle"></i>
                Select {{ $question['select_count'] ?? 'all that apply' }}.
            </p>
            @foreach($question['choices'] ?? [] as $choice)
                <label class="oe-choice">
                    <input type="checkbox" name="q{{ $qid }}[]" value="{{ $choice['id'] }}">
                    <span>{!! $choice['html'] !!}</span>
                </label>
            @endforeach
            @break

        @case('match_following')
            <div class="oe-match-grid">
                @foreach($question['left'] ?? [] as $left)
                    <div class="oe-match-row">
                        <div class="oe-match-left">{!! $left['html'] !!}</div>
                        <select class="form-control oe-match" data-left="{{ $left['id'] }}">
                            <option value="">— choose —</option>
                            @foreach($question['right'] ?? [] as $right)
                                <option value="{{ $right['id'] }}">{!! strip_tags($right['html']) !!}</option>
                            @endforeach
                        </select>
                    </div>
                @endforeach
            </div>
            @break

        @case('ordering')
            <p class="text-muted small mb-2"><i class="fas fa-arrows-alt-v"></i> Put these in the correct order.</p>
            <ul class="oe-order list-unstyled mb-0">
                @foreach($question['items'] ?? [] as $item)
                    <li class="oe-order-item" data-item-id="{{ $item['id'] }}">
                        <span class="oe-order-handle">{!! $item['html'] !!}</span>
                        <span class="oe-order-btns">
                            <button type="button" class="btn btn-sm btn-light oe-up" title="Move up"><i class="fas fa-chevron-up"></i></button>
                            <button type="button" class="btn btn-sm btn-light oe-down" title="Move down"><i class="fas fa-chevron-down"></i></button>
                        </span>
                    </li>
                @endforeach
            </ul>
            @break

        @case('fill_blanks')
            @php
                $tpl = (string) ($question['template'] ?? '');
                $rendered = preg_replace_callback(
                    '/\{\{\s*(\d+)\s*\}\}|\[\[\s*(\d+)\s*\]\]/',
                    function ($m) {
                        $n = ($m[1] ?? '') !== '' ? $m[1] : ($m[2] ?? '');
                        return '<input type="text" class="oe-blank" data-n="' . e($n) . '" autocomplete="off">';
                    },
                    e($tpl)
                );
            @endphp
            <div class="oe-blanks-text">{!! $rendered !!}</div>
            @break

        @case('short_answer')
            <input type="text" class="form-control oe-text"
                   maxlength="{{ $question['max_length'] ?? 200 }}"
                   placeholder="{{ $question['placeholder'] ?? 'Your answer' }}">
            @break

        @case('paragraph')
            <textarea class="form-control oe-textarea" rows="8"
                      placeholder="Write your answer here…"></textarea>
            <small class="text-muted oe-wordcount">0 words</small>
            @if(($question['min_words'] ?? 0) > 0)
                <small class="text-muted"> · at least {{ $question['min_words'] }} words</small>
            @endif
            @break

        @case('comprehension')
            <div class="alert alert-info mb-0">This is a reading passage. Answer the questions that follow it.</div>
            @break

        @default
            <div class="alert alert-warning mb-0">This question type can't be answered here yet.</div>
    @endswitch
</div>
