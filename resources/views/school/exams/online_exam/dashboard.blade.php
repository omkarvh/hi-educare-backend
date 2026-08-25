@extends('adminlte::page')

@section('title', 'Online Exams')

@section('content_header')
<div class="d-flex flex-wrap justify-content-between align-items-center tpl-page-head">
    <h1 class="m-0">Online examinations</h1>
    <div class="tpl-head-actions">
        <a href="{{ route('school.online-exam.guide') }}" class="btn tpl-btn-ghost oed-guide-btn">
            <i class="fas fa-question-circle mr-1"></i> How it works
        </a>
        <a href="{{ route('school.online-exam.question-bank.index') }}" class="btn tpl-btn-ghost">
            <i class="fas fa-database mr-1"></i> Question bank
        </a>
        {{-- Straight into Quick Setup, which scaffolds a draft and hands off to
             the 5-step builder. The old single-form create screen could not
             express sections, settings, schedules or the delivery modes. --}}
        <a href="{{ route('school.online-exam.manage-exams.index', ['new' => 1]) }}" class="btn tpl-btn-primary">
            <i class="fas fa-plus mr-1"></i> New paper
        </a>
    </div>
</div>
@stop

@section('content')

{{-- ── headline numbers ──────────────────────────────────────────────────── --}}
<div class="oed-stats">
    <a href="{{ route('school.online-exam.manage-exams.index') }}" class="oed-stat is-blue">
        <div class="oed-stat-ico"><i class="fas fa-file-alt"></i></div>
        <div class="oed-stat-label">Live papers</div>
        <div class="oed-stat-value">{{ $papers['published'] }}</div>
        <div class="oed-stat-foot">
            {{ $papers['draft'] }} draft{{ $papers['draft'] == 1 ? '' : 's' }}
            @if($papers['closing_soon'] > 0) · {{ $papers['closing_soon'] }} closing this week @endif
        </div>
    </a>

    <div class="oed-stat is-green {{ $live['students'] > 0 ? 'is-pulsing' : '' }}">
        <div class="oed-stat-ico"><i class="fas fa-play-circle"></i></div>
        <div class="oed-stat-label">Sitting right now</div>
        <div class="oed-stat-value">{{ $live['students'] }}</div>
        <div class="oed-stat-foot">
            @if($live['students'] > 0)
                across {{ $live['papers'] }} paper{{ $live['papers'] == 1 ? '' : 's' }}
            @else
                nobody is mid-paper
            @endif
        </div>
    </div>

    <div class="oed-stat is-amber">
        <div class="oed-stat-ico"><i class="fas fa-pen"></i></div>
        <div class="oed-stat-label">Awaiting your marking</div>
        <div class="oed-stat-value">{{ $review['answers'] }}</div>
        <div class="oed-stat-foot">
            @if($review['answers'] > 0)
                written answers, {{ $review['papers'] }} paper{{ $review['papers'] == 1 ? '' : 's' }}
            @else
                nothing waiting
            @endif
        </div>
    </div>

    <a href="{{ route('school.online-exam.question-bank.index') }}" class="oed-stat is-purple">
        <div class="oed-stat-ico"><i class="fas fa-database"></i></div>
        <div class="oed-stat-label">Question bank</div>
        <div class="oed-stat-value">{{ number_format($bank['total']) }}</div>
        <div class="oed-stat-foot">
            {{ count($bank['by_type']) }} type{{ count($bank['by_type']) == 1 ? '' : 's' }} ·
            {{ $bank['topics'] }} topic{{ $bank['topics'] == 1 ? '' : 's' }}
        </div>
    </a>
</div>

<div class="row">
    {{-- ── needs attention ──────────────────────────────────────────────── --}}
    <div class="col-lg-7">
        <div class="tpl-card no-hover oed-panel">
            <div class="tpl-card-head"><h5 class="tpl-card-title"><i class="fas fa-bell"></i> Needs attention</h5></div>

            @php $hasWork = $review['answers'] > 0 || $bank['suspect'] > 0 || $papers['draft'] > 0 || $turnout->isNotEmpty(); @endphp

            @if(!$hasWork)
                <div class="tpl-empty p-4">
                    <div class="tpl-empty-ico"><i class="fas fa-check"></i></div>
                    <div class="tpl-empty-title">Nothing waiting on you</div>
                    <div class="tpl-empty-sub">Marking is done, no paper is stuck in draft, and turnout looks healthy.</div>
                </div>
            @endif

            @if($review['answers'] > 0)
                <div class="oed-row">
                    <i class="fas fa-pen oed-row-ico is-warn"></i>
                    <div class="oed-row-body">
                        <div class="oed-row-title">{{ $review['answers'] }} written answer{{ $review['answers'] == 1 ? '' : 's' }} waiting to be marked</div>
                        <div class="oed-row-sub">Across {{ $review['papers'] }} paper{{ $review['papers'] == 1 ? '' : 's' }} — those students still see "pending review"</div>
                    </div>
                    <a href="{{ route('school.online-exam.manage-exams.index') }}" class="btn tpl-btn-ghost btn-sm">Open</a>
                </div>
            @endif

            @if($bank['suspect'] > 0)
                <div class="oed-row">
                    <i class="fas fa-exclamation-triangle oed-row-ico is-danger"></i>
                    <div class="oed-row-body">
                        <div class="oed-row-title">{{ $bank['suspect'] }} question{{ $bank['suspect'] == 1 ? '' : 's' }} behaved nothing like the tag</div>
                        <div class="oed-row-sub">Stronger students got them wrong more often than weaker ones — usually a wrong answer key</div>
                    </div>
                    <a href="{{ route('school.online-exam.question-bank.index', ['calibration' => 'suspect']) }}" class="btn tpl-btn-ghost btn-sm">Review</a>
                </div>
            @endif

            @if($papers['draft'] > 0)
                <div class="oed-row">
                    <i class="fas fa-file-signature oed-row-ico"></i>
                    <div class="oed-row-body">
                        <div class="oed-row-title">{{ $papers['draft'] }} paper{{ $papers['draft'] == 1 ? '' : 's' }} still in draft</div>
                        <div class="oed-row-sub">No student can see a paper until it is published</div>
                    </div>
                    <a href="{{ route('school.online-exam.manage-exams.index') }}" class="btn tpl-btn-ghost btn-sm">Finish</a>
                </div>
            @endif

            @foreach($turnout as $row)
                <div class="oed-row">
                    <i class="fas fa-user-clock oed-row-ico"></i>
                    <div class="oed-row-body">
                        <div class="oed-row-title">{{ $row['missing'] }} of {{ $row['eligible'] }} students have not sat {{ $row['exam']->title }}</div>
                        <div class="oed-row-sub">
                            @if($row['closes_at'])
                                Closes {{ $row['closes_at']->diffForHumans() }}
                            @else
                                No closing date set
                            @endif
                        </div>
                    </div>
                    <a href="{{ route('school.online-exam.manage-exams.results', $row['exam']) }}" class="btn tpl-btn-ghost btn-sm">Who</a>
                </div>
            @endforeach
        </div>

        {{-- What the module can do. Half of this is invisible until someone goes
             looking for it, which is exactly why a school never uses it. --}}
        <div class="oed-caps">
            <div class="oed-caps-head">
                <i class="fas fa-magic"></i> Everything this module can do
                <a href="{{ route('school.online-exam.guide') }}" class="oed-caps-link">See how it works</a>
            </div>
            <div class="oed-caps-grid">
                <span class="oed-cap c1"><i class="fas fa-shapes"></i> 9 question types</span>
                <span class="oed-cap c2"><i class="fas fa-layer-group"></i> Sectioned papers</span>
                <span class="oed-cap c3"><i class="fas fa-sliders-h"></i> Difficulty blueprints</span>
                <span class="oed-cap c4"><i class="fas fa-random"></i> Randomised variants</span>
                <span class="oed-cap c5"><i class="fas fa-calendar-check"></i> Multi-class schedules</span>
                <span class="oed-cap c1"><i class="fas fa-bolt"></i> Instant practice feedback</span>
                <span class="oed-cap c2"><i class="fas fa-chart-line"></i> Adaptive difficulty ladder</span>
                <span class="oed-cap c3"><i class="fas fa-pen-fancy"></i> Manual grading queue</span>
                <span class="oed-cap c4"><i class="fas fa-chart-bar"></i> Item analysis</span>
                <span class="oed-cap c5"><i class="fas fa-balance-scale"></i> Answer-key calibration</span>
                <span class="oed-cap c1"><i class="fas fa-sync-alt"></i> One-click re-grade</span>
                <span class="oed-cap c2"><i class="fas fa-file-csv"></i> CSV exports</span>
            </div>
        </div>
    </div>

    {{-- ── question bank composition ────────────────────────────────────── --}}
    <div class="col-lg-5">
        <div class="tpl-card no-hover oed-panel">
            <div class="tpl-card-head"><h5 class="tpl-card-title"><i class="fas fa-layer-group"></i> What the bank holds</h5></div>

            <div class="p-3">
                @if($bank['total'] === 0)
                    <div class="tpl-empty">
                        <div class="tpl-empty-ico"><i class="fas fa-database"></i></div>
                        <div class="tpl-empty-title">The bank is empty</div>
                        <div class="tpl-empty-sub">Add questions, or import them from a spreadsheet.</div>
                    </div>
                @else
                    @php
                        $bands = $bank['by_band'];
                        $bandTotal = max(1, array_sum($bands));
                        $bandColors = ['#97C459', '#EF9F27', '#E24B4A', '#7F77DD', '#378ADD'];
                    @endphp

                    <div class="oed-sub">By difficulty band</div>
                    <div class="oed-bar">
                        @foreach($bands as $key => $count)
                            <span style="width: {{ round($count / $bandTotal * 100, 1) }}%; background: {{ $bandColors[$loop->index % count($bandColors)] }};"></span>
                        @endforeach
                    </div>
                    <div class="oed-legend">
                        @foreach($bands as $key => $count)
                            <span>
                                <i style="background: {{ $bandColors[$loop->index % count($bandColors)] }}"></i>
                                {{ $difficulty->label($key) }} {{ round($count / $bandTotal * 100) }}%
                            </span>
                        @endforeach
                    </div>

                    <div class="oed-sub mt-3">By question type</div>
                    <div class="oed-types">
                        @foreach($bank['by_type'] as $type => $count)
                            <div><span>{{ ucwords(str_replace('_', ' ', $type)) }}</span><b>{{ number_format($count) }}</b></div>
                        @endforeach
                    </div>

                    <a href="{{ route('school.online-exam.question-bank.bulk-upload.create') }}" class="oed-link">
                        <i class="fas fa-file-import mr-1"></i> Import questions
                    </a>
                @endif
            </div>
        </div>
    </div>
</div>

{{-- ── recent papers ─────────────────────────────────────────────────────── --}}
<div class="tpl-card no-hover oed-panel">
    <div class="tpl-card-head d-flex align-items-center">
        <h5 class="tpl-card-title mb-0"><i class="fas fa-history"></i> Recent papers</h5>
        <span class="ml-auto"></span>
        <a href="{{ route('school.online-exam.manage-exams.index') }}" class="oed-link">All papers</a>
    </div>

    @if($recent->isEmpty())
        <div class="tpl-empty p-4">
            <div class="tpl-empty-ico"><i class="fas fa-laptop-code"></i></div>
            <div class="tpl-empty-title">No papers yet</div>
            <div class="tpl-empty-sub">Build an exam, a quiz or a practice set to get started.</div>
        </div>
    @else
        <div class="table-responsive">
            <table class="table tpl-table mb-0">
                <thead>
                    <tr>
                        <th>Paper</th>
                        <th>Kind</th>
                        <th>Sat</th>
                        <th>Average</th>
                        <th>{{ $recent->first()['hard_band'] ? $difficulty->label($recent->first()['hard_band']) . ' band' : 'Hard band' }}</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($recent as $row)
                        @php
                            $exam = $row['exam'];
                            $isPractice = $exam->isPractice();
                            $kind = $isPractice ? 'Practice' : ($exam->type === 'quiz' ? 'Quiz' : 'Exam');
                            $kindClass = $isPractice ? 'is-practice' : ($exam->type === 'quiz' ? 'is-quiz' : 'is-exam');
                        @endphp
                        <tr>
                            <td>
                                <div class="oed-paper">{{ $exam->title }}</div>
                                <div class="oed-paper-sub">{{ $exam->subject->name ?? '—' }}</div>
                            </td>
                            <td><span class="oed-kind {{ $kindClass }}">{{ $kind }}</span></td>
                            <td>{{ $row['students'] }} student{{ $row['students'] == 1 ? '' : 's' }}</td>
                            <td>
                                @if($isPractice)
                                    <span class="text-muted">not counted</span>
                                @elseif($row['avg_percentage'] !== null)
                                    <span class="oed-avg">{{ $row['avg_percentage'] }}%</span>
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                            </td>
                            <td>
                                @if($row['hard_accuracy'] !== null)
                                    <span class="{{ $row['hard_accuracy'] < 40 ? 'oed-weak' : '' }}">{{ $row['hard_accuracy'] }}%</span>
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                            </td>
                            <td class="text-right text-nowrap">
                                <a href="{{ route('school.online-exam.manage-exams.results', $exam) }}" class="btn tpl-btn-ghost btn-sm">Results</a>
                                <a href="{{ route('school.online-exam.manage-exams.analytics', $exam) }}" class="btn tpl-btn-ghost btn-sm">Analytics</a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>

{{-- ── adaptive practice ─────────────────────────────────────────────────── --}}
<div class="oed-practice">
    <div class="oed-practice-head">
        <i class="fas fa-bullseye"></i>
        <span class="oed-practice-title">Adaptive practice</span>
        @if($practice['students'] > 0)
            <span class="oed-practice-sub">
                {{ $practice['students'] }} student{{ $practice['students'] == 1 ? '' : 's' }} practising ·
                {{ number_format($practice['answers']) }} answers ·
                {{ $practice['accuracy'] }}% correct overall
            </span>
        @endif
    </div>

    @if($practice['students'] === 0)
        <div class="oed-practice-empty">
            No practice yet. Publish a practice set and the ladder starts adapting to each student —
            harder after two right, easier after two wrong.
        </div>
    @else
        <div class="oed-practice-grid">
            <div class="oed-practice-tile">
                <div class="oed-practice-label">Weakest topic, whole school</div>
                <div class="oed-practice-value">
                    @if($practice['weakest'])
                        {{ $practice['weakest']['topic'] }} — {{ $practice['weakest']['accuracy'] }}% correct
                    @else
                        Not enough practice yet
                    @endif
                </div>
            </div>
            <div class="oed-practice-tile">
                <div class="oed-practice-label">Students under 40%</div>
                <div class="oed-practice-value">{{ $practice['struggling'] }}</div>
            </div>
            <div class="oed-practice-tile">
                <div class="oed-practice-label">Answers graded instantly</div>
                <div class="oed-practice-value">{{ number_format($practice['answers']) }}</div>
            </div>
        </div>
    @endif
</div>

@stop

@push('css')
<style>
    .oed-stats {
        display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 12px; margin-bottom: 16px;
    }
    /* Tinted tiles, one hue each, so the four headline numbers read at a glance
       instead of as four identical white boxes. These hues are the module's own
       palette (paper / live / marking / bank) and are intentionally independent
       of --tpl-primary, which changes per school. */
    .oed-stat {
        border-radius: 14px; padding: 14px 16px; display: block; text-decoration: none;
        position: relative; overflow: hidden; border: 0;
    }
    a.oed-stat:hover { text-decoration: none; filter: brightness(0.98); }
    .oed-stat-ico {
        width: 40px; height: 40px; border-radius: 11px; background: rgba(255, 255, 255, .75);
        display: flex; align-items: center; justify-content: center; font-size: 17px;
        margin-bottom: 10px;
    }
    .oed-stat-label { font-size: 12px; font-weight: 600; }
    .oed-stat-value { font-size: 30px; font-weight: 800; line-height: 1.1; }
    .oed-stat-foot { font-size: 11px; opacity: .85; }

    .oed-stat.is-blue   { background: #e6f1fb; color: #185fa5; }
    .oed-stat.is-blue   .oed-stat-ico, .oed-stat.is-blue   .oed-stat-value { color: #0c447c; }
    .oed-stat.is-green  { background: #e1f5ee; color: #0f6e56; }
    .oed-stat.is-green  .oed-stat-ico, .oed-stat.is-green  .oed-stat-value { color: #085041; }
    .oed-stat.is-amber  { background: #faeeda; color: #854f0b; }
    .oed-stat.is-amber  .oed-stat-ico, .oed-stat.is-amber  .oed-stat-value { color: #633806; }
    .oed-stat.is-purple { background: #eeedfe; color: #534ab7; }
    .oed-stat.is-purple .oed-stat-ico, .oed-stat.is-purple .oed-stat-value { color: #3c3489; }

    /* Only when someone is actually mid-paper — a permanent pulse is wallpaper. */
    .oed-stat.is-pulsing .oed-stat-ico { animation: oed-pulse 2s ease-in-out infinite; }
    @keyframes oed-pulse {
        0%, 100% { box-shadow: 0 0 0 0 rgba(15, 110, 86, .35); }
        50%      { box-shadow: 0 0 0 7px rgba(15, 110, 86, 0); }
    }

    .oed-panel { margin-bottom: 16px; }
    /* A tinted glyph in the card head, so a page of white cards has landmarks. */
    .oed-panel .tpl-card-title i {
        display: inline-flex; align-items: center; justify-content: center;
        width: 26px; height: 26px; border-radius: 8px; font-size: 13px;
        background: var(--tpl-primary-soft); color: var(--tpl-primary); margin-right: 6px;
    }

    /* ── capability band ─────────────────────────────────────────────────── */
    .oed-caps {
        background: var(--tpl-surface, #fff); border: 1px solid var(--tpl-border);
        border-radius: 12px; padding: 14px 16px; margin-bottom: 16px;
    }
    .oed-caps-head { font-size: 13px; font-weight: 700; color: var(--tpl-text); margin-bottom: 10px; }
    .oed-caps-head i { color: #d85a30; margin-right: 6px; }
    .oed-caps-link { float: right; font-size: 12px; font-weight: 600; color: var(--tpl-primary); }
    /* The guide is the one header action a first-time admin needs, so it reads
       as an invitation rather than another grey button. */
    .oed-guide-btn { border-color: var(--tpl-primary-border) !important; color: var(--tpl-primary) !important; }
    .oed-caps-grid { display: flex; flex-wrap: wrap; gap: 7px; }
    .oed-cap {
        display: inline-flex; align-items: center; gap: 6px; font-size: 11.5px; font-weight: 600;
        padding: 5px 11px; border-radius: 20px; white-space: nowrap;
    }
    .oed-cap i { font-size: 11px; }
    /* Five rotating tints — decorative, so they carry no meaning and repeat. */
    .oed-cap.c1 { background: #e6f1fb; color: #185fa5; }
    .oed-cap.c2 { background: #e1f5ee; color: #0f6e56; }
    .oed-cap.c3 { background: #eeedfe; color: #534ab7; }
    .oed-cap.c4 { background: #faeeda; color: #854f0b; }
    .oed-cap.c5 { background: #fbeaf0; color: #993556; }

    .oed-row { display: flex; align-items: center; gap: 12px; padding: 12px 16px; border-top: 1px solid var(--tpl-divider, #eee); transition: background .15s; }
    .oed-row:first-of-type { border-top: 0; }
    .oed-row:hover { background: var(--tpl-surface-2, #fafafa); }
    .oed-row-ico {
        flex: 0 0 auto; width: 34px; height: 34px; border-radius: 10px; font-size: 14px;
        display: flex; align-items: center; justify-content: center;
        background: #eef1f5; color: #5f5e5a;
    }
    .oed-row-ico.is-warn { background: #faeeda; color: #854f0b; }
    .oed-row-ico.is-danger { background: #fcebeb; color: #a32d2d; }
    .oed-row-body { flex: 1; min-width: 0; }
    .oed-row-title { font-size: 14px; font-weight: 600; color: var(--tpl-text); }
    .oed-row-sub { font-size: 12px; color: var(--tpl-text-3); }

    .oed-sub { font-size: 11px; color: var(--tpl-text-2); margin-bottom: 6px; }
    .oed-bar { display: flex; height: 12px; border-radius: 6px; overflow: hidden; }
    .oed-bar > span { display: block; height: 100%; }
    .oed-legend { display: flex; flex-wrap: wrap; gap: 12px; margin-top: 6px; font-size: 11px; color: var(--tpl-text-2); }
    .oed-legend i { display: inline-block; width: 8px; height: 8px; border-radius: 2px; margin-right: 4px; }
    .oed-types { display: grid; grid-template-columns: 1fr 1fr; gap: 4px 16px; font-size: 12px; }
    .oed-types > div { display: flex; justify-content: space-between; }
    .oed-types b { color: var(--tpl-text-3); font-weight: 600; }
    .oed-link { display: inline-block; margin-top: 12px; font-size: 12px; font-weight: 600; color: var(--tpl-primary); }

    .oed-paper { font-weight: 600; color: var(--tpl-text); }
    .oed-paper-sub { font-size: 11px; color: var(--tpl-text-3); }
    /* A number below 40% on the hardest band is the point of the column — it
       should be impossible to skim past. */
    .oed-weak { color: #a32d2d; font-weight: 800; background: #fcebeb; padding: 1px 8px; border-radius: 6px; }
    .oed-avg { font-weight: 700; color: var(--tpl-text); }

    /* Kind badge — the same taxonomy colours the parent app and portal use.
       Not the school accent: these must survive a --tpl-primary re-theme. */
    .oed-kind { display: inline-block; padding: 1px 8px; border-radius: 6px; font-size: 10px;
        font-weight: 700; letter-spacing: .4px; text-transform: uppercase; }
    .oed-kind.is-exam     { background: #e6f1fb; color: #185fa5; }
    .oed-kind.is-quiz     { background: #faeeda; color: #854f0b; }
    .oed-kind.is-practice { background: #eeedfe; color: #534ab7; }

    .oed-practice { background: #eeedfe; border-radius: 12px; padding: 14px 16px; margin-bottom: 16px; }
    .oed-practice-head { display: flex; align-items: baseline; flex-wrap: wrap; gap: 8px; margin-bottom: 10px; }
    .oed-practice-head i { color: #534ab7; }
    .oed-practice-title { font-size: 15px; font-weight: 700; color: #26215c; }
    .oed-practice-sub { font-size: 12px; color: #534ab7; }
    .oed-practice-empty { font-size: 12px; color: #3c3489; }
    .oed-practice-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 10px; }
    .oed-practice-tile { background: #fff; border-radius: 10px; padding: 10px 12px; }
    .oed-practice-label { font-size: 11px; color: #534ab7; }
    .oed-practice-value { font-size: 14px; font-weight: 600; color: var(--tpl-text); }
</style>
@endpush
