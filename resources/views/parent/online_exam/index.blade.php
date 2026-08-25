@extends('adminlte::page')

@section('title', 'Online Exams')

@section('content_header')
<div class="d-flex flex-wrap justify-content-between align-items-center tpl-page-head">
    <h1 class="m-0">Online Exams</h1>
</div>
@stop

@section('content')

@if($resumeExam && $openAttempt)
    {{-- An unfinished sitting outranks everything else on the page. --}}
    <div class="oe-resume">
        <div class="oe-resume-body">
            <div class="oe-resume-label">Continue where you left off</div>
            <div class="oe-resume-title">{{ $resumeExam->title }}</div>
            <div class="oe-resume-meta">
                @if($resumeExam->isPractice())
                    <i class="fas fa-infinity"></i> Untimed practice
                @else
                    <i class="far fa-clock"></i> {{ $resumeExam->duration_minutes }} min paper
                @endif
            </div>
        </div>
        <a href="{{ route('parent.online-exam.show', $resumeExam) }}" class="btn tpl-btn-primary">
            <i class="fas fa-play mr-1"></i> Resume
        </a>
    </div>
@endif

<div class="oe-modes">
    <div class="oe-mode is-exam">
        <div class="oe-mode-ico"><i class="fas fa-graduation-cap"></i></div>
        <div class="oe-mode-name">Exams</div>
        <div class="oe-mode-blurb">Graded · timed</div>
        <div class="oe-mode-count">{{ $modeCounts['exam'] ?? 0 }} to take</div>
    </div>
    <div class="oe-mode is-quiz">
        <div class="oe-mode-ico"><i class="fas fa-bolt"></i></div>
        <div class="oe-mode-name">Quizzes</div>
        <div class="oe-mode-blurb">Short check</div>
        <div class="oe-mode-count">{{ $modeCounts['quiz'] ?? 0 }} to take</div>
    </div>
    <div class="oe-mode is-practice">
        <div class="oe-mode-ico"><i class="fas fa-bullseye"></i></div>
        <div class="oe-mode-name">Practice</div>
        <div class="oe-mode-blurb">Unlimited tries</div>
        <div class="oe-mode-count">{{ $modeCounts['practice'] ?? 0 }} sets open</div>
    </div>
    <a href="{{ route('parent.online-exam.mastery') }}" class="oe-mode is-progress">
        <div class="oe-mode-ico"><i class="fas fa-chart-line"></i></div>
        <div class="oe-mode-name">My progress</div>
        <div class="oe-mode-blurb">Results · mastery</div>
        <div class="oe-mode-count">
            {{ $overallMastery !== null ? $overallMastery . '% overall' : 'No practice yet' }}
        </div>
    </a>
</div>

{{-- The explainer. Three kinds of paper behave differently, and nothing else
     on this page says how. --}}
<details class="oe-guide">
    <summary>
        <i class="fas fa-lightbulb mr-1"></i> What's the difference between these?
        <span class="oe-guide-sub">Exams, quizzes and practice</span>
    </summary>
    <div class="oe-guide-body">
        <div class="oe-guide-block is-exam">
            <div class="oe-guide-title">Exam</div>
            <p>The real thing. Your marks and rank count.</p>
            <span class="tpl-chip is-blue">Timed</span>
            <span class="tpl-chip is-blue">One attempt</span>
            <span class="tpl-chip is-blue">Answers at the end</span>
        </div>
        <div class="oe-guide-block is-quiz">
            <div class="oe-guide-title">Quiz</div>
            <p>A quick check on one topic, usually a handful of questions.</p>
            <span class="tpl-chip is-amber">Short</span>
            <span class="tpl-chip is-amber">Timed</span>
            <span class="tpl-chip is-amber">Low stakes</span>
        </div>
        <div class="oe-guide-block is-practice">
            <div class="oe-guide-title">Practice set</div>
            <p>For learning, not for marks. Every answer is checked as you go, with the solution.</p>
            <span class="tpl-chip is-indigo">No timer</span>
            <span class="tpl-chip is-indigo">No deadline</span>
            <span class="tpl-chip is-indigo">Unlimited tries</span>
        </div>
        <p class="oe-guide-foot">
            Practice questions get harder when you get two right in a row and ease off when you slip,
            so practice keeps meeting you where you are. My progress shows which topics still need work.
        </p>
    </div>
</details>

<table class="table" id="exams-table" style="width:100%">
    <thead>
        <tr>
            <th class="tpl-td-num">#</th>
            <th>Exam Title</th>
            <th>@term('subject')</th>
            <th>Start Window</th>
            <th>Duration</th>
            <th>Status</th>
            <th>Actions</th>
        </tr>
    </thead>
    <tbody>
        @foreach($exams as $exam)
            @php
                $attempt = $attempts[$exam->id] ?? null;
                // isFinished() covers an attempt parked for a teacher's review —
                // testing status == 'completed' alone read those as never sat.
                $isCompleted = $attempt && $attempt->isFinished();
                $isOpenSitting = $attempt && in_array($attempt->status, ['in-progress', 'paused'], true);
                $awaitsReview = $attempt && $attempt->awaitsReview();
                $windowState = $exam->windowState();
                $isPractice = $exam->isPractice();
                // Practice ignores the window server-side, so it is open for as
                // long as it exists.
                $isActive = $windowState === 'active' || $isPractice;
                $canRetakeThis = ($canRetake[$exam->id] ?? false) && $isActive;

                // An unfinished sitting is its own state: it used to show as
                // "Not Taken" with a Take Exam button, which is neither true
                // nor what the button does.
                $status = $isOpenSitting
                    ? 'In progress'
                    : ($awaitsReview
                        ? 'Awaiting review'
                        : ($isPractice
                            ? 'Practice'
                            : ($isCompleted ? 'Taken' : ($isActive ? 'Not Taken' : $windowState))));

                $chipClass = [
                    'In progress' => 'is-blue',
                    'Awaiting review' => 'is-amber',
                    'Practice' => 'is-indigo',
                    'Taken' => 'is-green',
                    'Not Taken' => 'is-red',
                    'active' => 'is-indigo',
                    'upcoming' => 'is-amber',
                ][$status] ?? 'is-muted';

                $kindLabel = $isPractice ? 'Practice Set' : ($exam->type === 'quiz' ? 'Quiz' : 'Exam');
                $kindClass = $isPractice ? 'is-practice' : ($exam->type === 'quiz' ? 'is-quiz' : 'is-exam');

                // Soft row tint: green once taken, red while still pending.
                $rowClass = $isCompleted ? 'oe-row-taken' : ($isActive ? 'oe-row-pending' : '');
            @endphp
            <tr class="{{ $rowClass }}">
                <td class="tpl-td-num">{{ $loop->iteration }}</td>
                <td class="oe-title">
                    {{ $exam->title }}
                    <span class="oe-kind {{ $kindClass }}">{{ $kindLabel }}</span>
                </td>
                <td><span class="tpl-chip is-muted">{{ $exam->subject->name }}</span></td>
                <td class="oe-when">
                    @if($isPractice)
                        <span class="oe-when-date"><i class="fas fa-infinity"></i> No deadline</span>
                        <span class="oe-when-time">Practise any time</span>
                    @else
                        <span class="oe-when-date"><i class="far fa-calendar-alt"></i> {{ $exam->start_time->format('d M, Y') }}</span>
                        <span class="oe-when-time"><i class="far fa-clock"></i> {{ $exam->start_time->format('h:i A') }}</span>
                    @endif
                </td>
                <td class="text-nowrap">
                    @if($isPractice)
                        <span class="text-muted">Untimed</span>
                    @else
                        <strong>{{ $exam->duration_minutes }}</strong> Mins
                    @endif
                </td>
                <td>
                    <span class="tpl-chip {{ $chipClass }}">{{ ucfirst($status) }}</span>
                    @if(($used[$exam->id] ?? 0) > 0)
                        <div class="text-muted small mt-1">Attempt {{ $used[$exam->id] }}</div>
                    @endif
                </td>
                <td>
                    @if($isOpenSitting)
                        {{-- Resuming is not "taking" — the sitting is already open. --}}
                        <a href="{{ route('parent.online-exam.show', $exam) }}" class="btn tpl-btn-primary"><i class="fas fa-play mr-1"></i> Resume</a>
                    @elseif($isCompleted && $canRetakeThis)
                        {{-- The retake leads: on a practice set, sitting it again IS the feature. --}}
                        <a href="{{ route('parent.online-exam.show', $exam) }}" class="btn tpl-btn-primary"><i class="fas fa-redo mr-1"></i> {{ $isPractice ? 'Practise Again' : 'Try Again' }}</a>
                        <a href="{{ route('parent.online-exam.result', $attempt) }}" class="btn tpl-btn-ghost"><i class="fas fa-poll-h mr-1"></i> Last Result</a>
                    @elseif($isCompleted)
                        <a href="{{ route('parent.online-exam.result', $attempt) }}" class="btn tpl-btn-ghost"><i class="fas fa-poll-h mr-1"></i> View Result</a>
                    @elseif($isActive)
                        <a href="{{ route('parent.online-exam.show', $exam) }}" class="btn tpl-btn-primary"><i class="fas fa-play mr-1"></i> {{ $isPractice ? 'Practise' : 'Take Exam' }}</a>
                    @else
                        <span class="text-muted">—</span>
                    @endif
                </td>
            </tr>
        @endforeach
    </tbody>
</table>
@stop

@push('css')
<style>
    /* Soft row tint. Set on the ROW (cells have no background of their own),
       so the .tpl-table hover — which is more specific — still shows through. */
    tr.oe-row-taken { background-color: var(--tpl-green-soft); }
    tr.oe-row-pending { background-color: var(--tpl-red-soft); }

    /* ── resume banner ─────────────────────────────────────────────────── */
    .oe-resume {
        display: flex; align-items: center; gap: 16px; flex-wrap: wrap;
        background: var(--tpl-primary-soft, #f3f0ff);
        border-radius: 14px; padding: 16px 18px; margin-bottom: 16px;
    }
    .oe-resume-body { flex: 1 1 240px; }
    .oe-resume-label { font-size: 12px; font-weight: 600; color: var(--tpl-primary); }
    .oe-resume-title { font-size: 18px; font-weight: 700; color: var(--tpl-text); margin: 2px 0 6px; }
    .oe-resume-meta { font-size: 12px; color: var(--tpl-text-2); }
    .oe-resume-meta i { margin-right: 4px; color: var(--tpl-text-muted); }

    /* ── mode tiles ────────────────────────────────────────────────────── */
    .oe-modes {
        display: grid; grid-template-columns: repeat(auto-fit, minmax(190px, 1fr));
        gap: 12px; margin-bottom: 16px;
    }
    .oe-mode {
        border-radius: 14px; padding: 16px; text-align: center;
        text-decoration: none; display: block;
    }
    a.oe-mode:hover { text-decoration: none; filter: brightness(0.97); }
    .oe-mode-ico {
        width: 46px; height: 46px; margin: 0 auto 10px; border-radius: 13px;
        background: #fff; display: flex; align-items: center; justify-content: center;
        font-size: 20px;
    }
    .oe-mode-name { font-size: 15px; font-weight: 700; }
    .oe-mode-blurb { font-size: 12px; color: var(--tpl-text-2); margin-top: 1px; }
    .oe-mode-count {
        display: inline-block; margin-top: 9px; padding: 3px 12px; border-radius: 20px;
        font-size: 12px; font-weight: 700; background: #fff;
    }
    /* These four hexes are a TAXONOMY (exam/quiz/practice/progress), not the
       school's accent — they must stay stable when --tpl-primary is re-themed,
       and they match the same four colours used in the parent app. */
    .oe-mode.is-exam     { background: #e6f1fb; } .oe-mode.is-exam .oe-mode-ico,
    .oe-mode.is-exam .oe-mode-name, .oe-mode.is-exam .oe-mode-count { color: #185fa5; }
    .oe-mode.is-quiz     { background: #faeeda; } .oe-mode.is-quiz .oe-mode-ico,
    .oe-mode.is-quiz .oe-mode-name, .oe-mode.is-quiz .oe-mode-count { color: #854f0b; }
    .oe-mode.is-practice { background: #eeedfe; } .oe-mode.is-practice .oe-mode-ico,
    .oe-mode.is-practice .oe-mode-name, .oe-mode.is-practice .oe-mode-count { color: #534ab7; }
    .oe-mode.is-progress { background: #e1f5ee; } .oe-mode.is-progress .oe-mode-ico,
    .oe-mode.is-progress .oe-mode-name, .oe-mode.is-progress .oe-mode-count { color: #0f6e56; }

    /* ── explainer ─────────────────────────────────────────────────────── */
    .oe-guide {
        background: var(--tpl-surface, #fff); border: 1px solid var(--tpl-border, #e8e6f0);
        border-radius: 14px; margin-bottom: 16px;
    }
    .oe-guide > summary {
        cursor: pointer; padding: 13px 16px; font-weight: 600; color: var(--tpl-text);
        list-style: none;
    }
    .oe-guide > summary::-webkit-details-marker { display: none; }
    .oe-guide > summary i { color: var(--tpl-primary); }
    .oe-guide-sub { font-weight: 400; font-size: 12px; color: var(--tpl-text-3); margin-left: 6px; }
    .oe-guide-body {
        padding: 0 16px 14px;
        display: grid; grid-template-columns: repeat(auto-fit, minmax(230px, 1fr)); gap: 16px;
    }
    .oe-guide-block { padding-left: 12px; }
    .oe-guide-block.is-exam     { border-left: 3px solid #378add; }
    .oe-guide-block.is-quiz     { border-left: 3px solid #ef9f27; }
    .oe-guide-block.is-practice { border-left: 3px solid #7f77dd; }
    .oe-guide-title { font-weight: 700; font-size: 14px; color: var(--tpl-text); }
    .oe-guide-body p { font-size: 13px; color: var(--tpl-text-2); margin: 3px 0 7px; }
    .oe-guide-foot { grid-column: 1 / -1; margin: 0 !important; font-size: 12px !important; }

    /* ── kind badge in the title cell ──────────────────────────────────── */
    .oe-kind {
        display: inline-block; margin-left: 8px; padding: 1px 8px; border-radius: 6px;
        font-size: 10px; font-weight: 700; letter-spacing: .4px; text-transform: uppercase;
        vertical-align: middle;
    }
    .oe-kind.is-exam     { background: #e6f1fb; color: #185fa5; }
    .oe-kind.is-quiz     { background: #faeeda; color: #854f0b; }
    .oe-kind.is-practice { background: #eeedfe; color: #534ab7; }

    .oe-title { font-weight: 600; color: var(--tpl-text); }
    .oe-when { white-space: nowrap; color: var(--tpl-text-2); }
    .oe-when i { color: var(--tpl-text-muted); margin-right: 4px; }
    .oe-when-date { display: block; }
    .oe-when-time { display: block; font-size: 12px; color: var(--tpl-text-3); }
</style>
@endpush

@push('js')
<script>
    $(function () {
        tplDataTable('#exams-table', {
            order: [],
            // A student has no use for CSV/Excel/PDF/print of their own exam
            // list — the export toolbar is an admin affordance that only added
            // noise here. Column visibility stays.
            buttons: [
                { extend: 'colvis', text: '<i class="fas fa-columns mr-1"></i> Columns', titleAttr: 'Show / hide columns' }
            ],
            columnDefs: [
                { targets: 0, className: 'tpl-td-num', orderable: false, searchable: false }
            ],
            language: {
                searchPlaceholder: 'Search exams…',
                emptyTable: '<div class="tpl-empty">' +
                    '<div class="tpl-empty-ico"><i class="fas fa-laptop-code"></i></div>' +
                    '<div class="tpl-empty-title">No exams scheduled</div>' +
                    '<div class="tpl-empty-sub">Online exams will appear here once your school schedules them.</div>' +
                    '</div>'
            },
            tplTitle: '<i class="fas fa-laptop-code"></i> Upcoming &amp; Recent Exams',
            tplView: { key: 'parent-online-exams' }
        });
    });
</script>
@endpush
