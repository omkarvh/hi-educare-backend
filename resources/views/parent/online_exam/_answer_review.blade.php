{{--
    Read-only review of one answer, per type — student's answer vs the correct
    one. Before this the review screen only understood MCQ, so a match/ordering/
    blanks answer showed nothing after the exam.

    Expects: $review (the type's reviewPayload) and $hideSolutions.
--}}
@php $rt = $review['question_type'] ?? 'mcq_single'; @endphp

<div class="oe-review" data-qtype="{{ $rt }}">
    @switch($rt)

        @case('mcq_single')
            @foreach($review['choices'] ?? [] as $c)
                @php
                    $isCorrect = (string) $c['id'] === (string) ($review['correct_choice'] ?? '');
                    $isPicked  = (string) $c['id'] === (string) ($review['submitted_choice'] ?? '');
                @endphp
                <div class="oe-rev-opt {{ $isCorrect ? 'is-correct' : ($isPicked ? 'is-wrong' : '') }}">
                    <span>{!! $c['html'] !!}</span>
                    @if($isCorrect)<span class="badge badge-success">Correct answer</span>@endif
                    @if($isPicked && !$isCorrect)<span class="badge badge-danger">Your answer</span>@endif
                    @if($isPicked && $isCorrect)<span class="badge badge-success">Your answer</span>@endif
                </div>
            @endforeach
            @break

        @case('mcq_multi')
            @php $picked = collect($review['submitted_choices'] ?? [])->map(fn($v) => (string) $v); $correct = collect($review['correct_choices'] ?? [])->map(fn($v) => (string) $v); @endphp
            @foreach($review['choices'] ?? [] as $c)
                @php $id = (string) $c['id']; $isC = $correct->contains($id); $isP = $picked->contains($id); @endphp
                <div class="oe-rev-opt {{ $isC ? 'is-correct' : ($isP ? 'is-wrong' : '') }}">
                    <span>{!! $c['html'] !!}</span>
                    @if($isC)<span class="badge badge-success">Correct</span>@endif
                    @if($isP && !$isC)<span class="badge badge-danger">You picked</span>@endif
                    @if($isP && $isC)<span class="badge badge-success">You picked ✓</span>@endif
                </div>
            @endforeach
            @break

        @case('true_false')
            @php
                $sv = $review['submitted_value'] ?? null; $cv = $review['correct_value'] ?? null;
                $fmt = fn($v) => $v === null ? '—' : (($v === true || $v === 'true') ? 'True' : 'False');
            @endphp
            <p class="mb-1">Your answer: <strong class="{{ $sv === $cv ? 'text-success' : 'text-danger' }}">{{ $fmt($sv) }}</strong></p>
            <p class="mb-0">Correct answer: <strong class="text-success">{{ $fmt($cv) }}</strong></p>
            @break

        @case('match_following')
            @php $rightMap = collect($review['right'] ?? [])->keyBy('id'); $sub = $review['submitted_pairs'] ?? []; $cor = $review['correct_pairs'] ?? []; @endphp
            <table class="table table-sm oe-rev-table mb-0">
                <thead><tr><th>Item</th><th>Your match</th><th>Correct match</th></tr></thead>
                <tbody>
                    @foreach($review['left'] ?? [] as $l)
                        @php
                            $lid = (string) $l['id'];
                            $yours = $sub[$lid] ?? null; $right = $cor[$lid] ?? null;
                            $ok = $yours !== null && (string) $yours === (string) $right;
                        @endphp
                        <tr>
                            <td>{!! $l['html'] !!}</td>
                            <td class="{{ $ok ? 'text-success' : 'text-danger' }}">{!! $yours !== null ? strip_tags($rightMap[$yours]['html'] ?? $yours) : '—' !!}</td>
                            <td class="text-success">{!! $right !== null ? strip_tags($rightMap[$right]['html'] ?? $right) : '—' !!}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            @break

        @case('ordering')
            @php $itemMap = collect($review['items'] ?? [])->keyBy('id'); $so = $review['submitted_order'] ?? []; $co = $review['correct_order'] ?? []; @endphp
            <div class="row">
                <div class="col-6">
                    <div class="text-muted small mb-1">Your order</div>
                    <ol class="pl-3 mb-0">@foreach($so as $id)<li>{!! strip_tags($itemMap[$id]['html'] ?? $id) !!}</li>@endforeach</ol>
                </div>
                <div class="col-6">
                    <div class="text-muted small mb-1">Correct order</div>
                    <ol class="pl-3 mb-0">@foreach($co as $id)<li class="text-success">{!! strip_tags($itemMap[$id]['html'] ?? $id) !!}</li>@endforeach</ol>
                </div>
            </div>
            @break

        @case('fill_blanks')
            @php $sub = $review['submitted_blanks'] ?? []; $acc = $review['accepted_blanks'] ?? []; @endphp
            <table class="table table-sm oe-rev-table mb-0">
                <thead><tr><th>#</th><th>Your answer</th><th>Accepted</th></tr></thead>
                <tbody>
                    @foreach($acc as $n => $accepted)
                        @php
                            $yours = $sub[$n] ?? null;
                            $list = collect((array) $accepted)->map(fn($a) => strtolower(trim((string) $a)));
                            $ok = $yours !== null && $list->contains(strtolower(trim((string) $yours)));
                        @endphp
                        <tr>
                            <td>{{ $n }}</td>
                            <td class="{{ $ok ? 'text-success' : 'text-danger' }}">{{ $yours !== null && $yours !== '' ? $yours : '—' }}</td>
                            <td class="text-success">{{ implode(' / ', (array) $accepted) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            @break

        @case('short_answer')
            <p class="mb-1">Your answer: <strong>{{ $review['submitted_text'] ?: '—' }}</strong></p>
            @if(!empty($review['accepted_answers']))
                <p class="mb-0 text-muted">Accepted: {{ implode(' / ', (array) $review['accepted_answers']) }}</p>
            @endif
            @break

        @case('paragraph')
            <div class="text-muted small mb-1">Your answer</div>
            <div class="border rounded p-2 mb-2 bg-light" style="white-space:pre-wrap;">{{ $review['submitted_text'] ?: '—' }}</div>
            @if(!$hideSolutions && !empty($review['rubric_html']))
                <div class="text-muted small mb-1">Marking guide</div>
                <div class="border rounded p-2">{!! $review['rubric_html'] !!}</div>
            @endif
            @break

        @default
            <p class="text-muted mb-0">Review not available for this question type.</p>
    @endswitch

    @if(!$hideSolutions && !empty($review['solution_html']))
        <div class="oe-rev-solution mt-2">
            <div class="text-muted small mb-1"><i class="fas fa-lightbulb mr-1"></i> Solution</div>
            {!! $review['solution_html'] !!}
        </div>
    @endif
</div>
