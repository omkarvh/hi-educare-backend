{{--
    Delete a chapter or topic.

    Two different dialogs on purpose. With nothing tagged, deleting is a plain
    confirm. With questions tagged, deleting is REFUSED and the dialog offers the
    move instead — nulling those tags would drop every one of those questions out
    of the mastery report and the topic heatmap silently, and the author would
    have no list of what lost its tag.

    Expects: $topic, $tagged (question count including descendants),
    $level (1 chapter, 2 topic, 3 sub-topic — passed in because the rows come
    from a nested eager load with no ancestors attached, so the row cannot work
    out its own depth without a query per row).
--}}
@php
    $modalId = 'qtDelete' . $topic->id;
    $level ??= ($topic->parent_id ? 2 : 1);
    $noun = [1 => 'chapter', 2 => 'topic', 3 => 'sub-topic'][$level] ?? 'topic';

    // Counted off the eager-loaded tree. A level-3 row is never asked for its
    // children — that relation is not loaded there, and asking would be a query
    // per row for an answer that is always zero.
    $childCount = $level < 3 ? $topic->children->count() : 0;
    $grandCount = $level === 1 ? $topic->children->sum(fn ($c) => $c->children->count()) : 0;
    $childNoun = $level === 1 ? 'topic' : 'sub-topic';
@endphp

<button type="button" class="btn btn-sm tpl-btn-ghost text-danger"
        data-toggle="modal" data-target="#{{ $modalId }}">
    <i class="fas fa-trash"></i>
</button>

<div class="modal fade" id="{{ $modalId }}" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    {{ $tagged > 0 ? 'Move questions first' : 'Delete' }} — {{ $topic->name }}
                </h5>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>

            @if($tagged > 0)
                <div class="modal-body text-left">
                    <p class="mb-2">
                        <strong>{{ $tagged }}</strong> {{ Str::plural('question', $tagged) }}
                        {{ $tagged === 1 ? 'is' : 'are' }} still tagged
                        {{ $level === 3 ? 'to this sub-topic' : 'under this ' . $noun }}.
                        Deleting it would leave {{ $tagged === 1 ? 'that question' : 'those questions' }}
                        out of every mastery report and heatmap with no record of what changed.
                    </p>
                    <p class="text-muted small">
                        Move {{ $tagged === 1 ? 'it' : 'them' }} to another topic, then delete this one.
                    </p>

                    <form method="POST"
                          action="{{ route('school.online-exam.question-topics.reassign', $topic) }}">
                        @csrf
                        <div class="form-group mb-0">
                            <label>Move to</label>
                            <select name="target_id" class="form-control" required>
                                <option value="">-- Select a topic --</option>
                                @foreach($allTopics as $option)
                                    {{-- Never offer this row or anything beneath
                                         it: moving a chapter's questions into
                                         its own sub-topic reports a move, frees
                                         nothing, and leaves the author retrying
                                         the same dead end. The server refuses it
                                         too — this only keeps it off the list. --}}
                                    @continue($option->id === $topic->id)
                                    @continue($option->parent_id === $topic->id)
                                    @continue($option->parent?->parent_id === $topic->id)
                                    <option value="{{ $option->id }}">{{ $option->fullName() }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="text-right mt-3">
                            <button type="button" class="btn tpl-btn-ghost" data-dismiss="modal">Cancel</button>
                            <button type="submit" class="btn tpl-btn-primary">
                                <i class="fas fa-exchange-alt mr-1"></i> Move questions
                            </button>
                        </div>
                    </form>
                </div>
            @else
                <div class="modal-body text-left">
                    <p class="mb-0">
                        No questions use this {{ $noun }}, so deleting it changes nothing else.
                        @if($childCount)
                            Its {{ $childCount }} {{ Str::plural($childNoun, $childCount) }}
                            @if($grandCount)
                                and {{ $grandCount }} {{ Str::plural('sub-topic', $grandCount) }}
                            @endif
                            will be deleted too.
                        @endif
                    </p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn tpl-btn-ghost" data-dismiss="modal">Cancel</button>
                    <form method="POST"
                          action="{{ route('school.online-exam.question-topics.destroy', $topic) }}"
                          class="d-inline">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-danger">Delete</button>
                    </form>
                </div>
            @endif
        </div>
    </div>
</div>
