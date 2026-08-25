@extends('adminlte::page')

@section('title', 'Manage Online Exams')

@section('content_header')
<div class="d-flex flex-wrap align-items-center justify-content-between tpl-page-head">
    <div>
        <h3 class="mb-0">Manage Online Exams <small class="text-muted">{{ $showAll ? '— all sessions' : '— this session' }}</small></h3>
    </div>
    <div class="tpl-head-actions">
        <a href="{{ route('school.online-exam.dashboard') }}" class="btn tpl-btn-ghost"><i class="fas fa-tachometer-alt mr-1"></i> Dashboard</a>
        @if($showAll)
            <a href="{{ route('school.online-exam.manage-exams.index') }}" class="btn tpl-btn-ghost"><i class="fas fa-filter mr-1"></i> This session only</a>
        @else
            <a href="{{ route('school.online-exam.manage-exams.index', ['session' => 'all']) }}" class="btn tpl-btn-ghost"><i class="fas fa-layer-group mr-1"></i> View all sessions</a>
        @endif
        {{-- One way to start a paper. There used to be two — "Quick Setup" and
             "Create New Exam" — and the second was the pre-P2 form that could
             not express sections, settings, schedules or the delivery modes, so
             whichever a teacher picked decided how capable their paper was. --}}
        <button type="button" class="btn tpl-btn-primary" data-oeq-open><i class="fas fa-plus mr-1"></i> New paper</button>
    </div>
</div>
@stop

@section('content')
@include('school.partials._alerts')

@php
    // Everything the current view is filtered by, so paging and sorting links
    // keep the filter instead of silently dropping it.
    $carry = array_filter([
        'session' => $showAll ? 'all' : null,
        'q'       => $filters['q'] !== '' ? $filters['q'] : null,
        'class'   => $filters['class'],
        'section' => $filters['section'],
        'subject' => $filters['subject'],
        'type'    => $filters['type'],
        'state'   => $filters['state'],
        'window'  => $filters['window'],
    ]);
    $activeFilters = count(array_diff_key($carry, ['session' => true]));
@endphp

{{-- ── filters ───────────────────────────────────────────────────────────── --}}
<form method="GET" class="oex-filters tpl-card no-hover">
    @if($showAll)<input type="hidden" name="session" value="all">@endif

    <div class="oex-filter-row">
        <div class="oex-search">
            <i class="fas fa-search"></i>
            <input type="text" name="q" value="{{ $filters['q'] }}" placeholder="Search by paper title…" autocomplete="off">
        </div>

        <select name="class" class="form-control" onchange="this.form.querySelector('[name=section]').value=''; this.form.submit();">
            <option value="">All @term('class')es</option>
            @foreach($classes as $class)
                <option value="{{ $class->id }}" @selected((string) $filters['class'] === (string) $class->id)>{{ $class->name }}</option>
            @endforeach
        </select>

        {{-- Sections only make sense once a class is chosen, so the select stays
             disabled until then rather than listing every section in the school. --}}
        <select name="section" class="form-control" @disabled($sections->isEmpty()) onchange="this.form.submit()">
            <option value="">@if($sections->isEmpty())Pick a @term('class') first@else All @term('section')s @endif</option>
            @foreach($sections as $section)
                <option value="{{ $section->id }}" @selected((string) $filters['section'] === (string) $section->id)>{{ $section->name }}</option>
            @endforeach
        </select>

        <select name="subject" class="form-control" onchange="this.form.submit()">
            <option value="">All @term('subject')s</option>
            @foreach($subjects as $subject)
                <option value="{{ $subject->id }}" @selected((string) $filters['subject'] === (string) $subject->id)>{{ $subject->name }}{{ $subject->subject_code ? ' ('.$subject->subject_code.')' : '' }}</option>
            @endforeach
        </select>

        <button type="submit" class="btn tpl-btn-primary"><i class="fas fa-search mr-1"></i> Search</button>

        @if($activeFilters > 0)
            <a href="{{ route('school.online-exam.manage-exams.index', $showAll ? ['session' => 'all'] : []) }}" class="btn tpl-btn-ghost">
                <i class="fas fa-times mr-1"></i> Clear
            </a>
        @endif
    </div>

    {{-- Kind and state as chips rather than more dropdowns: they are the two
         cuts a teacher actually makes, and one click beats a select. --}}
    <div class="oex-chip-row">
        <span class="oex-chip-label">Kind</span>
        @foreach(['' => 'All', 'exam' => 'Exams', 'quiz' => 'Quizzes', 'practice' => 'Practice'] as $value => $label)
            <a href="{{ request()->fullUrlWithQuery(['type' => $value ?: null, 'page' => null]) }}"
               class="oex-chip {{ (string) $filters['type'] === (string) $value ? 'is-on' : '' }}">{{ $label }}</a>
        @endforeach

        <span class="oex-chip-sep"></span>

        <span class="oex-chip-label">State</span>
        @foreach(['' => 'Any', 'published' => 'Published', 'draft' => 'Draft'] as $value => $label)
            <a href="{{ request()->fullUrlWithQuery(['state' => $value ?: null, 'page' => null]) }}"
               class="oex-chip {{ (string) $filters['state'] === (string) $value ? 'is-on' : '' }}">{{ $label }}</a>
        @endforeach

        <span class="oex-chip-sep"></span>

        <span class="oex-chip-label">Window</span>
        @foreach(['' => 'Any', 'upcoming' => 'Upcoming', 'active' => 'Open now', 'completed' => 'Closed'] as $value => $label)
            <a href="{{ request()->fullUrlWithQuery(['window' => $value ?: null, 'page' => null]) }}"
               class="oex-chip {{ (string) $filters['window'] === (string) $value ? 'is-on' : '' }}">{{ $label }}</a>
        @endforeach
    </div>
</form>

{{-- ── results ───────────────────────────────────────────────────────────── --}}
<div class="tpl-card no-hover">
    <div class="tpl-card-head d-flex align-items-center flex-wrap">
        <h5 class="tpl-card-title mb-0"><i class="fas fa-laptop-code"></i> {{ number_format($exams->total()) }} paper{{ $exams->total() == 1 ? '' : 's' }}</h5>
        <span class="ml-auto oex-sort">
            Sort
            @php
                $sorts = ['start_time' => 'Start time', 'title' => 'Title', 'created_at' => 'Created', 'duration_minutes' => 'Duration'];
            @endphp
            @foreach($sorts as $key => $label)
                <a href="{{ request()->fullUrlWithQuery(['sort' => $key, 'dir' => ($sort === $key && $dir === 'desc') ? 'asc' : 'desc', 'page' => null]) }}"
                   class="oex-sort-link {{ $sort === $key ? 'is-on' : '' }}">
                    {{ $label }}
                    @if($sort === $key)<i class="fas fa-arrow-{{ $dir === 'asc' ? 'up' : 'down' }}"></i>@endif
                </a>
            @endforeach
        </span>
    </div>

    <div class="table-responsive">
        <table class="table tpl-table mb-0">
            <thead>
                <tr>
                    <th class="tpl-td-num">#</th>
                    <th>Title</th>
                    <th>Kind</th>
                    <th>@term('class') & @term('section')</th>
                    <th>@term('subject')</th>
                    <th>Start Time</th>
                    <th>Duration</th>
                    <th class="text-center">Status</th>
                    <th class="text-right">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($exams as $exam)
                    @php
                        // windowState() is where the clock-derived status lives now.
                        // The old `status` accessor shadowed a dead DB column and
                        // that column has been dropped.
                        $status = $exam->windowState();
                        $chipClass = [
                            'upcoming' => 'is-amber',
                            'active' => 'is-blue',
                            'completed' => 'is-green',
                        ][$status] ?? 'is-muted';

                        $isPractice = $exam->isPractice();
                        $kindLabel = $isPractice ? 'Practice' : ($exam->type === 'quiz' ? 'Quiz' : 'Exam');
                        $kindClass = $isPractice ? 'is-practice' : ($exam->type === 'quiz' ? 'is-quiz' : 'is-exam');
                    @endphp
                    <tr>
                        <td class="tpl-td-num">{{ $exams->firstItem() + $loop->index }}</td>
                        <td class="acc-name">{{ $exam->title }}</td>
                        <td><span class="oex-kind {{ $kindClass }}">{{ $kindLabel }}</span></td>
                        <td class="text-nowrap">{{ $exam->section->schoolClass->name ?? '—' }} ({{ $exam->section->name ?? '—' }})</td>
                        <td>{{ $exam->subject->name ?? '—' }}</td>
                        <td class="text-nowrap">{{ $exam->start_time->format('d M, Y h:i A') }}</td>
                        <td class="text-nowrap">
                            @if($isPractice)
                                <span class="text-muted">Untimed</span>
                            @else
                                {{ $exam->duration_minutes }} mins
                            @endif
                        </td>
                        <td class="text-center text-nowrap">
                            @if($isPractice)
                                <span class="tpl-chip is-indigo">Always open</span>
                            @else
                                <span class="tpl-chip {{ $chipClass }}">{{ ucfirst($status) }}</span>
                            @endif
                            @unless($exam->isPublished())
                                <span class="tpl-chip is-muted ml-1" title="Students cannot see this paper yet">Draft</span>
                            @endunless
                        </td>
                        <td class="text-right text-nowrap">
                            <a href="{{ route('school.online-exam.builder.edit', $exam) }}" class="tpl-icon-btn" title="Open builder">
                                <i class="fas fa-sliders-h"></i>
                            </a>
                            <a href="{{ route('school.online-exam.manage-exams.results', $exam) }}" class="tpl-icon-btn" title="View results">
                                <i class="fas fa-poll"></i>
                            </a>
                            <a href="{{ route('school.online-exam.manage-exams.analytics', $exam) }}" class="tpl-icon-btn" title="Analytics">
                                <i class="fas fa-chart-bar"></i>
                            </a>
                            <form action="{{ route('school.online-exam.manage-exams.destroy', $exam) }}" method="POST" class="d-inline m-0" onsubmit="return confirm('Are you sure you want to delete this exam? This action cannot be undone.')">
                                @csrf @method('DELETE')
                                <button type="submit" class="tpl-icon-btn is-danger" title="Delete exam">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9">
                            <div class="tpl-empty">
                                <div class="tpl-empty-ico"><i class="fas fa-laptop-code"></i></div>
                                @if($activeFilters > 0 || $filters['q'] !== '')
                                    <div class="tpl-empty-title">No papers match these filters</div>
                                    <div class="tpl-empty-sub">Try clearing one of them, or search a different title.</div>
                                @else
                                    <div class="tpl-empty-title">No online exams yet</div>
                                    <div class="tpl-empty-sub">Create one to get started.</div>
                                @endif
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($exams->hasPages())
        <div class="oex-pager">
            <span>Showing {{ number_format($exams->firstItem()) }}–{{ number_format($exams->lastItem()) }} of {{ number_format($exams->total()) }}</span>
            {{ $exams->onEachSide(1)->links() }}
        </div>
    @endif
</div>

@include('school.exams.online_exam._quick_setup')
@stop

@section('css')
<style>
    .acc-name { font-weight: 600; color: var(--tpl-text); }

    .oex-filters { padding: 14px 16px; margin-bottom: 16px; }
    .oex-filter-row { display: flex; flex-wrap: wrap; gap: 8px; align-items: center; }
    .oex-filter-row select.form-control { width: auto; min-width: 150px; flex: 0 1 auto; }
    .oex-search { position: relative; flex: 1 1 240px; }
    .oex-search i { position: absolute; left: 12px; top: 50%; transform: translateY(-50%); color: var(--tpl-text-muted); font-size: 13px; }
    .oex-search input {
        width: 100%; height: 38px; padding: 0 12px 0 32px; font-size: 14px;
        border: 1px solid var(--tpl-border); border-radius: 8px; background: var(--tpl-surface, #fff);
    }
    .oex-search input:focus { outline: none; border-color: var(--tpl-primary); box-shadow: 0 0 0 3px var(--tpl-primary-focus); }

    .oex-chip-row { display: flex; flex-wrap: wrap; align-items: center; gap: 6px; margin-top: 12px; }
    .oex-chip-label { font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: .4px; color: var(--tpl-text-3); margin-right: 2px; }
    .oex-chip {
        font-size: 12px; font-weight: 600; padding: 4px 12px; border-radius: 20px;
        background: var(--tpl-divider, #f1efe8); color: var(--tpl-text-2); text-decoration: none;
    }
    .oex-chip:hover { text-decoration: none; color: var(--tpl-text); }
    .oex-chip.is-on { background: var(--tpl-primary); color: #fff; }
    .oex-chip-sep { width: 1px; height: 18px; background: var(--tpl-border); margin: 0 6px; }

    .oex-sort { font-size: 12px; color: var(--tpl-text-3); }
    .oex-sort-link { margin-left: 10px; color: var(--tpl-text-2); font-weight: 600; }
    .oex-sort-link.is-on { color: var(--tpl-primary); }
    .oex-sort-link i { font-size: 10px; }

    /* Same kind taxonomy as the dashboard, the portal and the app. */
    .oex-kind { display: inline-block; padding: 1px 8px; border-radius: 6px; font-size: 10px;
        font-weight: 700; letter-spacing: .4px; text-transform: uppercase; }
    .oex-kind.is-exam     { background: #e6f1fb; color: #185fa5; }
    .oex-kind.is-quiz     { background: #faeeda; color: #854f0b; }
    .oex-kind.is-practice { background: #eeedfe; color: #534ab7; }

    .oex-pager {
        display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 10px;
        padding: 12px 16px; border-top: 1px solid var(--tpl-divider, #eee);
        font-size: 12px; color: var(--tpl-text-3);
    }
    .oex-pager .pagination { margin: 0; }
</style>
@stop
