@extends('adminlte::page')

@section('title', 'How online exams work')

@section('content_header')
<div class="d-flex flex-wrap justify-content-between align-items-center tpl-page-head">
    <h1 class="m-0">How online examinations work</h1>
    <div class="tpl-head-actions">
        <a href="{{ route('school.online-exam.dashboard') }}" class="btn tpl-btn-ghost">
            <i class="fas fa-arrow-left mr-1"></i> Back to dashboard
        </a>
    </div>
</div>
@stop

@section('content')

<p class="oeg-lede">
    A paper travels the same road every time: questions go into the bank, a paper is built from them,
    it is scheduled at a class, students sit it, it grades itself, and what it learns goes back into
    the bank. Each step below links to the screen that does it.
</p>

{{-- ── the journey ───────────────────────────────────────────────────────── --}}
<div class="oeg-flow">
    <div class="oeg-step s1">
        <div class="oeg-step-n">1</div>
        <div class="oeg-step-ico"><i class="fas fa-database"></i></div>
        <div class="oeg-step-title">Fill the question bank</div>
        <p>Write questions once and reuse them for years. Tag each with a subject, topic and
            difficulty band — those tags are what everything later is built on.</p>
        <a href="{{ route('school.online-exam.question-bank.index') }}">Open the bank</a>
    </div>

    <div class="oeg-step s2">
        <div class="oeg-step-n">2</div>
        <div class="oeg-step-ico"><i class="fas fa-layer-group"></i></div>
        <div class="oeg-step-title">Build the paper</div>
        <p>Add sections, pick questions by hand or let the blueprint pull a balanced mix by
            difficulty. Marks can follow the band automatically.</p>
        <a href="{{ route('school.online-exam.manage-exams.index', ['new' => 1]) }}">Build a paper</a>
    </div>

    <div class="oeg-step s3">
        <div class="oeg-step-n">3</div>
        <div class="oeg-step-ico"><i class="fas fa-calendar-check"></i></div>
        <div class="oeg-step-title">Schedule and publish</div>
        <p>Aim it at one class or several, each with its own window, duration and attempt limit.
            Nothing reaches a student until you publish — drafts stay invisible.</p>
        <a href="{{ route('school.online-exam.manage-exams.index') }}">See all papers</a>
    </div>

    <div class="oeg-step s4">
        <div class="oeg-step-n">4</div>
        <div class="oeg-step-ico"><i class="fas fa-user-graduate"></i></div>
        <div class="oeg-step-title">Students sit it</div>
        <p>In the parent app or the browser. Every answer saves as it is given, the clock runs on the
            server, and a lost connection does not lose the paper.</p>
        <span class="oeg-step-note">Nothing to do here</span>
    </div>

    <div class="oeg-step s5">
        <div class="oeg-step-n">5</div>
        <div class="oeg-step-ico"><i class="fas fa-pen-fancy"></i></div>
        <div class="oeg-step-title">It grades itself</div>
        <p>Eight of the nine types grade the moment the paper is submitted. Written answers queue up
            for you, with the rubric beside them.</p>
        <a href="{{ route('school.online-exam.manage-exams.index') }}">Marking queue</a>
    </div>

    <div class="oeg-step s6">
        <div class="oeg-step-n">6</div>
        <div class="oeg-step-ico"><i class="fas fa-chart-bar"></i></div>
        <div class="oeg-step-title">Read the result</div>
        <p>Scores, rank and a band-by-band breakdown for each student; item analysis and a topic
            heatmap for you. Export any of it.</p>
        <a href="{{ route('school.online-exam.dashboard') }}">Recent papers</a>
    </div>
</div>

<div class="oeg-loop">
    <i class="fas fa-undo"></i>
    <div>
        <strong>And it feeds back.</strong>
        Once enough students have sat a question, the module compares how it actually behaved against
        the difficulty you tagged it with. A question everyone gets right is really an easy one; a
        question the strongest students get wrong more often than the weakest usually has a wrong
        answer key. Those verdicts land back on the bank as suggestions — advisory only, never applied
        behind your back.
    </div>
</div>

{{-- ── three modes ───────────────────────────────────────────────────────── --}}
<div class="tpl-card no-hover oeg-card">
    <div class="tpl-card-head"><h5 class="tpl-card-title"><i class="fas fa-shapes"></i> Three ways to deliver the same questions</h5></div>
    <div class="oeg-modes">
        <div class="oeg-mode is-exam">
            <div class="oeg-mode-name">Exam</div>
            <p>The real thing. Marks and rank count.</p>
            <span>Timed</span><span>One attempt</span><span>Answers at the end</span>
        </div>
        <div class="oeg-mode is-quiz">
            <div class="oeg-mode-name">Quiz</div>
            <p>A quick check on one topic, a handful of questions.</p>
            <span>Short</span><span>Timed</span><span>Low stakes</span>
        </div>
        <div class="oeg-mode is-practice">
            <div class="oeg-mode-name">Practice set</div>
            <p>For learning, not marks. Each answer is checked as it is given, with the solution.</p>
            <span>No timer</span><span>No deadline</span><span>Unlimited tries</span>
        </div>
    </div>
    <div class="oeg-note">
        A practice set also drives the <strong>adaptive ladder</strong>: two right in a row and the next
        questions get harder, two wrong and they ease off — per student, per topic. That is what the
        mastery report reads.
    </div>
</div>

{{-- ── question types ────────────────────────────────────────────────────── --}}
<div class="tpl-card no-hover oeg-card">
    <div class="tpl-card-head"><h5 class="tpl-card-title"><i class="fas fa-tasks"></i> {{ count($types) }} question types</h5></div>
    <div class="oeg-types">
        @foreach($types as $key => $type)
            <div class="oeg-type">
                <i class="fas {{ [
                    'mcq_single' => 'fa-dot-circle',
                    'mcq_multi' => 'fa-check-square',
                    'true_false' => 'fa-toggle-on',
                    'match_following' => 'fa-exchange-alt',
                    'ordering' => 'fa-sort-numeric-down',
                    'fill_blanks' => 'fa-i-cursor',
                    'short_answer' => 'fa-pen',
                    'paragraph' => 'fa-align-left',
                    'comprehension' => 'fa-book-open',
                ][$key] ?? 'fa-question-circle' }}"></i>
                <span>{{ $type->label() }}</span>
            </div>
        @endforeach
    </div>
    <div class="oeg-note">
        Any question can also carry an image, audio, video or an equation — those are attachments, not
        separate types, so a listening question is just a question with audio on it.
    </div>
</div>

{{-- ── while they sit ────────────────────────────────────────────────────── --}}
<div class="tpl-card no-hover oeg-card">
    <div class="tpl-card-head"><h5 class="tpl-card-title"><i class="fas fa-hourglass-half"></i> While a student is sitting</h5></div>
    <div class="oeg-grid4">
        <div class="oeg-mini">
            <i class="fas fa-save"></i>
            <div class="oeg-mini-title">Every answer autosaves</div>
            <p>Answers are stored as they are given, not at the end. A dead battery costs the time left, not the paper.</p>
        </div>
        <div class="oeg-mini">
            <i class="fas fa-server"></i>
            <div class="oeg-mini-title">The clock is the server's</div>
            <p>Closing the app does not pause anything, and changing the device time does nothing.</p>
        </div>
        <div class="oeg-mini">
            <i class="fas fa-redo"></i>
            <div class="oeg-mini-title">They can come back</div>
            <p>Reopening resumes the same sitting, the same questions, in the same order.</p>
        </div>
        <div class="oeg-mini">
            <i class="fas fa-flag-checkered"></i>
            <div class="oeg-mini-title">Time up submits it</div>
            <p>When the clock runs out the paper is closed and graded from what was saved. Nobody is left stuck.</p>
        </div>
    </div>
</div>

{{-- ── straight answers ──────────────────────────────────────────────────── --}}
<div class="tpl-card no-hover oeg-card">
    <div class="tpl-card-head"><h5 class="tpl-card-title"><i class="fas fa-question-circle"></i> Straight answers</h5></div>
    <div class="oeg-faq">
        <details>
            <summary>Can a student sit a paper twice?</summary>
            <p>Only if you allow it. An exam defaults to one attempt; a schedule can raise or lower that
                for a particular class. A practice set is unlimited by default — repeating it is the point.</p>
        </details>
        <details>
            <summary>What happens if the internet drops mid-paper?</summary>
            <p>Everything answered so far is already saved on the server. When they reconnect, reopening
                the paper resumes the same sitting with the clock where it should be.</p>
        </details>
        <details>
            <summary>Do practice scores count towards anything?</summary>
            <p>No. Practice results are never ranked and never reported as marks. They only move that
                student's own difficulty ladder and topic mastery.</p>
        </details>
        <details>
            <summary>I set the wrong answer key. Is the paper ruined?</summary>
            <p>No. Fix the key, then press re-grade on the paper: every attempt is re-scored from the
                answers students actually gave, and the corrected results replace the old ones.</p>
        </details>
        <details>
            <summary>Why is a result showing "pending review"?</summary>
            <p>The paper contains a short-answer or paragraph question, which a human has to mark. Until
                you clear the marking queue, that student's total is incomplete.</p>
        </details>
        <details>
            <summary>Can two classes sit the same paper at different times?</summary>
            <p>Yes. Add a schedule per class, each with its own window, duration and attempt limit. The
                paper itself stays single.</p>
        </details>
        <details>
            <summary>Will every student get identical questions?</summary>
            <p>Only if you want them to. A paper can pull a random balanced selection per student from a
                larger pool, and shuffle the order — each sitting keeps its own seed so a refresh never
                reshuffles a paper underneath someone.</p>
        </details>
    </div>
</div>

@stop

@push('css')
<style>
    .oeg-lede { font-size: 14px; color: var(--tpl-text-2); max-width: 78ch; margin-bottom: 18px; }

    /* ── the journey ─────────────────────────────────────────────────────── */
    .oeg-flow {
        display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
        gap: 14px; margin-bottom: 14px;
    }
    .oeg-step {
        position: relative; border-radius: 14px; padding: 16px; background: #fff;
        border: 1px solid var(--tpl-border);
    }
    .oeg-step-n {
        position: absolute; top: 12px; right: 14px; font-size: 26px; font-weight: 800;
        opacity: .22; line-height: 1;
    }
    .oeg-step-ico {
        width: 42px; height: 42px; border-radius: 12px; display: flex; align-items: center;
        justify-content: center; font-size: 18px; margin-bottom: 10px;
    }
    .oeg-step-title { font-size: 15px; font-weight: 700; color: var(--tpl-text); margin-bottom: 4px; }
    .oeg-step p { font-size: 12.5px; color: var(--tpl-text-2); margin-bottom: 8px; line-height: 1.55; }
    .oeg-step a { font-size: 12px; font-weight: 700; }
    .oeg-step-note { font-size: 12px; color: var(--tpl-text-3); font-style: italic; }

    /* One hue per stage, so the journey reads as a sequence rather than six
       identical cards. Module palette, independent of --tpl-primary. */
    .oeg-step.s1 { background: #e6f1fb; border-color: #b5d4f4; }
    .oeg-step.s1 .oeg-step-ico { background: #fff; color: #185fa5; } .oeg-step.s1 .oeg-step-n { color: #185fa5; }
    .oeg-step.s2 { background: #eeedfe; border-color: #cecbf6; }
    .oeg-step.s2 .oeg-step-ico { background: #fff; color: #534ab7; } .oeg-step.s2 .oeg-step-n { color: #534ab7; }
    .oeg-step.s3 { background: #faeeda; border-color: #fac775; }
    .oeg-step.s3 .oeg-step-ico { background: #fff; color: #854f0b; } .oeg-step.s3 .oeg-step-n { color: #854f0b; }
    .oeg-step.s4 { background: #e1f5ee; border-color: #9fe1cb; }
    .oeg-step.s4 .oeg-step-ico { background: #fff; color: #0f6e56; } .oeg-step.s4 .oeg-step-n { color: #0f6e56; }
    .oeg-step.s5 { background: #fbeaf0; border-color: #f4c0d1; }
    .oeg-step.s5 .oeg-step-ico { background: #fff; color: #993556; } .oeg-step.s5 .oeg-step-n { color: #993556; }
    .oeg-step.s6 { background: #faece7; border-color: #f5c4b3; }
    .oeg-step.s6 .oeg-step-ico { background: #fff; color: #993c1d; } .oeg-step.s6 .oeg-step-n { color: #993c1d; }

    .oeg-loop {
        display: flex; gap: 12px; align-items: flex-start; background: #f1efe8;
        border-radius: 12px; padding: 14px 16px; margin-bottom: 16px;
        font-size: 12.5px; color: var(--tpl-text-2); line-height: 1.6;
    }
    .oeg-loop i { font-size: 18px; color: #5f5e5a; margin-top: 2px; }

    /* ── cards ───────────────────────────────────────────────────────────── */
    .oeg-card { margin-bottom: 16px; }
    .oeg-card .tpl-card-title i {
        display: inline-flex; align-items: center; justify-content: center;
        width: 26px; height: 26px; border-radius: 8px; font-size: 13px;
        background: var(--tpl-primary-soft); color: var(--tpl-primary); margin-right: 6px;
    }
    .oeg-note {
        font-size: 12px; color: var(--tpl-text-2); padding: 12px 16px;
        border-top: 1px solid var(--tpl-divider, #eee); line-height: 1.6;
    }

    .oeg-modes { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 14px; padding: 16px; }
    .oeg-mode { padding-left: 12px; border-left: 3px solid; }
    .oeg-mode.is-exam { border-color: #378add; }
    .oeg-mode.is-quiz { border-color: #ef9f27; }
    .oeg-mode.is-practice { border-color: #7f77dd; }
    .oeg-mode-name { font-size: 14px; font-weight: 700; color: var(--tpl-text); }
    .oeg-mode p { font-size: 12.5px; color: var(--tpl-text-2); margin: 3px 0 8px; line-height: 1.55; }
    .oeg-mode span {
        display: inline-block; font-size: 11px; font-weight: 600; padding: 2px 9px;
        border-radius: 20px; margin: 0 4px 4px 0; background: #f1efe8; color: #5f5e5a;
    }
    .oeg-mode.is-exam span { background: #e6f1fb; color: #0c447c; }
    .oeg-mode.is-quiz span { background: #faeeda; color: #633806; }
    .oeg-mode.is-practice span { background: #eeedfe; color: #3c3489; }

    .oeg-types { display: grid; grid-template-columns: repeat(auto-fit, minmax(210px, 1fr)); gap: 8px; padding: 16px; }
    .oeg-type { display: flex; align-items: center; gap: 10px; font-size: 12.5px; color: var(--tpl-text); }
    .oeg-type i {
        width: 30px; height: 30px; border-radius: 9px; background: var(--tpl-primary-soft);
        color: var(--tpl-primary); display: flex; align-items: center; justify-content: center; font-size: 13px;
    }

    .oeg-grid4 { display: grid; grid-template-columns: repeat(auto-fit, minmax(210px, 1fr)); gap: 14px; padding: 16px; }
    .oeg-mini i { font-size: 17px; color: var(--tpl-primary); }
    .oeg-mini-title { font-size: 13px; font-weight: 700; color: var(--tpl-text); margin: 6px 0 3px; }
    .oeg-mini p { font-size: 12px; color: var(--tpl-text-2); line-height: 1.55; margin: 0; }

    .oeg-faq { padding: 4px 16px 12px; }
    .oeg-faq details { border-bottom: 1px solid var(--tpl-divider, #eee); padding: 10px 0; }
    .oeg-faq details:last-child { border-bottom: 0; }
    .oeg-faq summary { cursor: pointer; font-size: 13.5px; font-weight: 600; color: var(--tpl-text); list-style: none; }
    .oeg-faq summary::-webkit-details-marker { display: none; }
    .oeg-faq summary::before { content: '\f105'; font-family: 'Font Awesome 5 Free'; font-weight: 900; margin-right: 8px; color: var(--tpl-primary); }
    .oeg-faq details[open] summary::before { content: '\f107'; }
    .oeg-faq p { font-size: 12.5px; color: var(--tpl-text-2); line-height: 1.6; margin: 6px 0 0 20px; }
</style>
@endpush
