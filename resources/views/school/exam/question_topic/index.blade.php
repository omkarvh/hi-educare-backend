{{--
    Chapters, Topics & Sub-topics.

    Three levels, matching the model: a chapter (parent_id null) holds topics,
    a topic holds sub-topics. The tree is the page — there is no separate create
    screen, because adding a topic is a one-field action and bouncing to another
    page for it is what made the importer the only realistic way to build this
    list.

    The question count per row is the honest signal of whether a topic is real
    or a typo an import left behind; it is also what decides whether a topic can
    be deleted. A parent's count includes everything beneath it.
--}}
@extends('adminlte::page')

@section('title', 'Chapters & Topics')

@section('content_header')
<div class="tpl-page-head d-flex justify-content-between align-items-center flex-wrap">
    <div>
        <h3 class="mb-0">Chapters &amp; Topics</h3>
        <small class="text-muted">What the adaptive practice ladder and the topic heatmap are built on</small>
    </div>
    <a href="{{ route('school.online-exam.question-bank.index') }}" class="btn tpl-btn-ghost">
        <i class="fas fa-arrow-left mr-1"></i> Question Bank
    </a>
</div>
@stop

@section('css')
<style>
    :root { --qt-guide: #d5d9e0; }

    .qt-chapter { border-left: 3px solid var(--tpl-primary, #4f46e5); }
    .qt-topic-row > td { background-color: #fbfbfd; }
    .qt-sub-row > td   { background-color: #f5f6f9; }
    /* The row tints are set on the cells, so the theme's tr:hover (which paints
       the row) would be hidden behind them. Re-assert it at cell level. */
    .tpl-table tbody tr.qt-topic-row:hover > td,
    .tpl-table tbody tr.qt-sub-row:hover > td { background-color: var(--tpl-primary-soft); }

    /* ── The tree column ──────────────────────────────────────────────────
       The indent MUST out-specify `.tpl-table tbody td`, whose `padding`
       shorthand (12px 16px) otherwise resets padding-left and renders all
       three levels flush — which is what made this page read as a flat list.
       Hence `.tpl-table tbody td.qt-name`, not a bare `.qt-name`. */
    .tpl-table tbody td.qt-name { position: relative; }
    .tpl-table tbody td.qt-name--topic { padding-left: 48px; }
    .tpl-table tbody td.qt-name--sub   { padding-left: 80px; }

    /* Vertical guides, drawn as background gradients so a sub-topic can carry
       two of them (its chapter's and its topic's) from one cell.
       --g1/--g2 are their heights: 100% mid-group, 50% on the last row of a
       group so the line stops at the elbow instead of pointing at a sibling
       that isn't there, and 0 when the branch above has already ended. */
    .qt-name--topic, .qt-name--sub { --g1: 100%; --g2: 100%; }
    .tpl-table tbody td.qt-name--topic {
        background-image: linear-gradient(var(--qt-guide) 0 0);
        background-size: 1px var(--g1);
        background-position: 26px 0;
        background-repeat: no-repeat;
    }
    .tpl-table tbody td.qt-name--sub {
        background-image: linear-gradient(var(--qt-guide) 0 0),
                          linear-gradient(var(--qt-guide) 0 0);
        background-size: 1px var(--g1), 1px var(--g2);
        background-position: 26px 0, 58px 0;
        background-repeat: no-repeat;
    }
    .qt-name--topic.qt-tail { --g1: 50%; }   /* last topic in its chapter */
    .qt-name--sub.qt-tail   { --g2: 50%; }   /* last sub-topic in its topic */
    .qt-name--sub.qt-open   { --g1: 0; }     /* its topic was the chapter's last */

    /* The elbow joining a row to the guide it hangs off. */
    .qt-name--topic::before,
    .qt-name--sub::before {
        content: ''; position: absolute; top: 50%;
        width: 14px; height: 1px; background: var(--qt-guide);
    }
    .qt-name--topic::before { left: 26px; }
    .qt-name--sub::before   { left: 58px; }

    /* Weight and colour step down with depth, so the level is legible even
       where a row is read on its own. */
    .qt-name--chapter { font-weight: 600; color: #1f2937; }
    .qt-name--topic   { color: #374151; }
    .qt-name--sub     { color: #6b7280; font-size: 12.5px; }

    .qt-meta { font-size: 11.5px; color: var(--tpl-text-muted, #9aa1ac); font-weight: 400; }
    .qt-count { font-variant-numeric: tabular-nums; }
    .qt-count--zero { color: #c3c8d0; }
    /* Three buttons on the topic row wrapped onto a second line and doubled the
       row height; the column is sized for the widest set and never wraps. */
    .qt-actions { white-space: nowrap; }
    .qt-inline-form { display: flex; gap: 6px; align-items: center; }
</style>
@stop

@section('content')
@include('school.partials._alerts')

{{-- Why this page exists, stated once. A school that has never tagged a
     question sees an empty mastery report and no explanation. --}}
<div class="alert alert-info d-flex align-items-start" style="gap:10px;">
    <i class="fas fa-info-circle mt-1"></i>
    <div class="small mb-0">
        Tagging a question with a topic is what lets the module track
        <strong>strengths and weaknesses per student</strong>. An untagged question is still
        marked and still counts, but it never moves the practice ladder and never appears in the
        mastery report or the topic heatmap — so <em>“practise my weak topics”</em> has nothing to
        offer on a bank with no topics.
    </div>
</div>

<div class="d-flex flex-wrap justify-content-between align-items-center mb-3" style="gap:8px;">
    <form method="GET" class="qt-inline-form">
        <label class="mb-0 mr-1 text-muted small">Subject</label>
        <select name="subject_id" class="form-control form-control-sm" onchange="this.form.submit()">
            <option value="">All subjects</option>
            @foreach($subjects as $subject)
                <option value="{{ $subject->id }}" @selected($subjectId === $subject->id)>{{ $subject->name }}</option>
            @endforeach
        </select>
    </form>

    <button type="button" class="btn tpl-btn-primary" data-toggle="modal" data-target="#qtNewChapter">
        <i class="fas fa-plus mr-1"></i> New chapter
    </button>
</div>

<div class="tpl-card no-hover">
    <div class="tpl-card-body p-0">
        @if($chapters->isEmpty())
            <div class="p-4 text-center text-muted">
                <i class="fas fa-sitemap fa-2x mb-2"></i>
                <div>
                    @if($subjectId)
                        No chapters for this subject yet.
                    @else
                        No chapters yet. Add one above, or bulk-upload questions with a
                        <code>topic</code> column and they will be created for you.
                    @endif
                </div>
            </div>
        @else
            <table class="table tpl-table mb-0">
                <thead>
                    <tr>
                        <th>Chapter / Topic / Sub-topic</th>
                        <th style="width:140px;">Subject</th>
                        <th class="text-center" style="width:110px;">Questions</th>
                        <th class="text-right" style="width:270px;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($chapters as $chapter)
                        @php
                            // Every count shown is the row's own questions plus
                            // everything beneath it — that total is also what
                            // the delete guard tests, so the number on screen
                            // has to be the number that blocks the delete.
                            $subTotals = [];

                            foreach ($chapter->children as $t) {
                                $subTotals[$t->id] = (int) ($counts[$t->id] ?? 0)
                                    + $t->children->sum(fn ($s) => (int) ($counts[$s->id] ?? 0));
                            }

                            $chapterTotal = (int) ($counts[$chapter->id] ?? 0) + array_sum($subTotals);
                            $subCount = $chapter->children->sum(fn ($t) => $t->children->count());
                        @endphp
                        <tr class="qt-chapter">
                            <td class="qt-name qt-name--chapter">
                                {{ $chapter->name }}
                                <span class="qt-meta ml-1">
                                    {{ $chapter->children->count() }} {{ Str::plural('topic', $chapter->children->count()) }}@if($subCount),
                                        {{ $subCount }} {{ Str::plural('sub-topic', $subCount) }}@endif
                                </span>
                            </td>
                            <td class="text-muted small">{{ $chapter->subject->name ?? '—' }}</td>
                            <td class="text-center qt-count {{ $chapterTotal ? '' : 'qt-count--zero' }}">{{ $chapterTotal }}</td>
                            <td class="text-right qt-actions">
                                <button type="button" class="btn btn-sm tpl-btn-ghost"
                                        data-toggle="modal" data-target="#qtAddTopic"
                                        data-parent="{{ $chapter->id }}" data-chapter="{{ $chapter->name }}"
                                        data-kind="topic">
                                    <i class="fas fa-plus"></i> Topic
                                </button>
                                <button type="button" class="btn btn-sm tpl-btn-ghost"
                                        data-toggle="modal" data-target="#qtRename"
                                        data-id="{{ $chapter->id }}" data-name="{{ $chapter->name }}">
                                    <i class="fas fa-pen"></i>
                                </button>
                                @include('school.exam.question_topic._delete', [
                                    'topic'  => $chapter,
                                    'tagged' => $chapterTotal,
                                    'level'  => 1,
                                ])
                            </td>
                        </tr>

                        @foreach($chapter->children as $topic)
                            {{-- `qt-tail` on the chapter's last topic stops its
                                 guide line at the elbow, so the branch visibly
                                 ends instead of pointing at the next chapter. --}}
                            @php $topicIsLast = $loop->last; @endphp
                            <tr class="qt-topic-row">
                                <td class="qt-name qt-name--topic {{ $topicIsLast ? 'qt-tail' : '' }}">
                                    {{ $topic->name }}
                                    @if($topic->children->count())
                                        <span class="qt-meta ml-1">
                                            {{ $topic->children->count() }}
                                            {{ Str::plural('sub-topic', $topic->children->count()) }}
                                        </span>
                                    @endif
                                </td>
                                <td class="text-muted small">{{ $chapter->subject->name ?? '—' }}</td>
                                <td class="text-center qt-count {{ $subTotals[$topic->id] ? '' : 'qt-count--zero' }}">{{ $subTotals[$topic->id] }}</td>
                                <td class="text-right qt-actions">
                                    <button type="button" class="btn btn-sm tpl-btn-ghost"
                                            data-toggle="modal" data-target="#qtAddTopic"
                                            data-parent="{{ $topic->id }}"
                                            data-chapter="{{ $chapter->name }} › {{ $topic->name }}"
                                            data-kind="sub-topic">
                                        <i class="fas fa-plus"></i> Sub-topic
                                    </button>
                                    <button type="button" class="btn btn-sm tpl-btn-ghost"
                                            data-toggle="modal" data-target="#qtRename"
                                            data-id="{{ $topic->id }}" data-name="{{ $topic->name }}">
                                        <i class="fas fa-pen"></i>
                                    </button>
                                    @include('school.exam.question_topic._delete', [
                                        'topic'  => $topic,
                                        'tagged' => $subTotals[$topic->id],
                                        'level'  => 2,
                                    ])
                                </td>
                            </tr>

                            @foreach($topic->children as $sub)
                                @php $subCountOwn = (int) ($counts[$sub->id] ?? 0); @endphp
                                {{-- Two guides run past a sub-topic: its own
                                     topic's, and the chapter's. `qt-open` drops
                                     the chapter's when this branch was already
                                     the chapter's last topic; `qt-tail` closes
                                     its own on the final sub-topic. --}}
                                <tr class="qt-sub-row">
                                    <td class="qt-name qt-name--sub {{ $topicIsLast ? 'qt-open' : '' }} {{ $loop->last ? 'qt-tail' : '' }}">
                                        {{ $sub->name }}
                                    </td>
                                    <td class="text-muted small">{{ $chapter->subject->name ?? '—' }}</td>
                                    <td class="text-center qt-count {{ $subCountOwn ? '' : 'qt-count--zero' }}">{{ $subCountOwn }}</td>
                                    <td class="text-right qt-actions">
                                        <button type="button" class="btn btn-sm tpl-btn-ghost"
                                                data-toggle="modal" data-target="#qtRename"
                                                data-id="{{ $sub->id }}" data-name="{{ $sub->name }}">
                                            <i class="fas fa-pen"></i>
                                        </button>
                                        @include('school.exam.question_topic._delete', [
                                            'topic'  => $sub,
                                            'tagged' => $subCountOwn,
                                            'level'  => 3,
                                        ])
                                    </td>
                                </tr>
                            @endforeach
                        @endforeach
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>
</div>

{{-- ── New chapter ─────────────────────────────────────────────────────── --}}
<div class="modal fade" id="qtNewChapter" tabindex="-1">
    <div class="modal-dialog">
        <form method="POST" action="{{ route('school.online-exam.question-topics.store') }}" class="modal-content">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title">New chapter</h5>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <label>Subject <span class="text-danger">*</span></label>
                    <select name="subject_id" class="form-control" required>
                        <option value="">-- Select --</option>
                        @foreach($subjects as $subject)
                            <option value="{{ $subject->id }}" @selected($subjectId === $subject->id)>{{ $subject->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group mb-0">
                    <label>Chapter name <span class="text-danger">*</span></label>
                    <input type="text" name="name" class="form-control" maxlength="150" required
                           placeholder="e.g. Algebra">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn tpl-btn-ghost" data-dismiss="modal">Cancel</button>
                <button type="submit" class="btn tpl-btn-primary">Add chapter</button>
            </div>
        </form>
    </div>
</div>

{{-- ── Add a topic to a chapter, or a sub-topic to a topic ─────────────── --}}
<div class="modal fade" id="qtAddTopic" tabindex="-1">
    <div class="modal-dialog">
        <form method="POST" action="{{ route('school.online-exam.question-topics.store') }}" class="modal-content">
            @csrf
            {{-- The subject is inherited from the parent server-side; this only
                 satisfies the required rule. --}}
            <input type="hidden" name="subject_id" value="{{ $subjects->first()->id ?? '' }}">
            <input type="hidden" name="parent_id" id="qtAddTopicParent">
            <div class="modal-header">
                <h5 class="modal-title">
                    New <span id="qtAddTopicKind">topic</span> in <span id="qtAddTopicChapter"></span>
                </h5>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <div class="modal-body">
                <div class="form-group mb-0">
                    <label><span id="qtAddTopicKindLabel">Topic</span> name <span class="text-danger">*</span></label>
                    <input type="text" name="name" id="qtAddTopicName" class="form-control" maxlength="150" required
                           placeholder="e.g. Quadratic Equations">
                    <small class="form-text text-muted">
                        Sub-topics sharpen practice — the ladder steps per sub-topic — but the
                        mastery report groups them back under their topic, so tagging finely
                        never thins the report out.
                    </small>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn tpl-btn-ghost" data-dismiss="modal">Cancel</button>
                <button type="submit" class="btn tpl-btn-primary">Add</button>
            </div>
        </form>
    </div>
</div>

{{-- ── Rename ──────────────────────────────────────────────────────────── --}}
<div class="modal fade" id="qtRename" tabindex="-1">
    <div class="modal-dialog">
        <form method="POST" id="qtRenameForm" class="modal-content">
            @csrf
            @method('PUT')
            <div class="modal-header">
                <h5 class="modal-title">Rename</h5>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <div class="modal-body">
                <div class="form-group mb-0">
                    <label>Name <span class="text-danger">*</span></label>
                    <input type="text" name="name" id="qtRenameName" class="form-control" maxlength="150" required>
                    <small class="form-text text-muted">
                        Renaming keeps every question tagged to it — the practice history is per
                        question, not per name.
                    </small>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn tpl-btn-ghost" data-dismiss="modal">Cancel</button>
                <button type="submit" class="btn tpl-btn-primary">Save</button>
            </div>
        </form>
    </div>
</div>
@stop

@section('js')
<script>
    // Modals reused across rows: the trigger tells them which row they are for.
    // One dialog for both levels — the trigger says which, so a chapter's
    // "+ Topic" and a topic's "+ Sub-topic" do not need separate modals.
    $('#qtAddTopic').on('show.bs.modal', function (event) {
        var trigger = $(event.relatedTarget);
        var kind = trigger.data('kind') === 'sub-topic' ? 'sub-topic' : 'topic';

        $('#qtAddTopicParent').val(trigger.data('parent'));
        $('#qtAddTopicChapter').text(trigger.data('chapter'));
        $('#qtAddTopicKind').text(kind);
        $('#qtAddTopicKindLabel').text(kind === 'sub-topic' ? 'Sub-topic' : 'Topic');
        $('#qtAddTopicName')
            .val('')
            .attr('placeholder', kind === 'sub-topic' ? 'e.g. Factorising' : 'e.g. Quadratic Equations');
    });

    $('#qtRename').on('show.bs.modal', function (event) {
        var trigger = $(event.relatedTarget);
        $('#qtRenameName').val(trigger.data('name'));
        $('#qtRenameForm').attr(
            'action',
            '{{ url('school/online-exam/question-topics') }}/' + trigger.data('id')
        );
    });
</script>
@stop
