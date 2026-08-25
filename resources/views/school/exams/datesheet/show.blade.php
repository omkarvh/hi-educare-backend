@extends('adminlte::page')
@section('title', 'Datesheet — ' . $exam->name)

@section('content_header')
<div class="tpl-page-head d-flex justify-content-between align-items-center flex-wrap" style="gap:8px;">
    <div>
        <h3 class="mb-0">Datesheet — {{ $exam->name }}</h3>
        <small class="text-muted">
            {{ optional($exam->start_date)->format('d M, Y') }} to {{ optional($exam->end_date)->format('d M, Y') }}
            · {{ $exam->appliesToAllClasses() ? 'All ' . terms('class', lower: true) : $exam->classes->count() . ' ' . terms('class', lower: true) }} in scope
        </small>
    </div>
    <div class="d-flex align-items-center flex-wrap" style="gap:8px;">
        <a href="{{ route('school.exam-schedule.index', ['exam_id' => $exam->id]) }}" class="btn btn-sm tpl-btn-ghost">
            <i class="fas fa-pen mr-1"></i> Edit dates
        </a>
        <a href="{{ route('school.datesheets.index') }}" class="btn btn-sm tpl-btn-ghost">
            <i class="fas fa-arrow-left mr-1"></i> All datesheets
        </a>
    </div>
</div>
@stop

@section('content')
@include('school.partials._alerts')

@if($grids->isEmpty())
    <div class="tpl-card no-hover">
        <div class="tpl-card-body tpl-empty">
            <div class="tpl-empty-ico"><i class="fas fa-calendar-times"></i></div>
            <div class="tpl-empty-title">Nothing scheduled yet</div>
            <div class="tpl-empty-sub">
                A datesheet is built from the exam schedule. Set the dates in
                <strong>Schedule &amp; Marks Setup</strong> first, then come back here to publish.
            </div>
            <a href="{{ route('school.exam-schedule.index', ['exam_id' => $exam->id]) }}" class="btn tpl-btn-primary mt-3">
                <i class="fas fa-calendar-plus mr-1"></i> Set exam dates
            </a>
        </div>
    </div>
@else

    @php
        $readyCount = $grids->filter(fn($g) => $g['readiness']['ready'])->count();
        $allReady   = $readyCount === $grids->count();
    @endphp

    {{-- Combined (notice board) sheet: one document covering every class. --}}
    <div class="tpl-card no-hover mb-3">
        <div class="tpl-card-head">
            <h5 class="tpl-card-title"><i class="fas fa-thumbtack"></i> Notice-board sheet</h5>
        </div>
        <div class="tpl-card-body">
            <p class="text-muted mb-3">
                One document covering all {{ $grids->count() }} {{ terms('class', lower: true) }} —
                the single sheet you pin up. Parents see it only if their own {{ term('class', lower: true) }}
                has no sheet of its own.
            </p>

            @if($combined)
                <p class="mb-3">
                    <span class="badge badge-success">Published</span>
                    {{ $combined->published_at?->format('d M, Y h:i A') }}
                    @if($combined->revision > 1) <span class="badge badge-warning">Revision {{ $combined->revision }}</span> @endif
                    @if($combined->notified_at) <span class="badge badge-info">Parents notified</span> @endif
                    @if($combined->publisher) <small class="text-muted">by {{ $combined->publisher->name }}</small> @endif
                </p>
            @endif

            <div class="d-flex flex-wrap align-items-center" style="gap:8px;">
                <a href="{{ route('school.datesheets.print', $exam) }}" target="_blank" class="btn btn-sm tpl-btn-ghost">
                    <i class="fas fa-print mr-1"></i> Print
                </a>
                <a href="{{ route('school.datesheets.print', [$exam, 'format' => 'pdf']) }}" target="_blank" class="btn btn-sm tpl-btn-ghost">
                    <i class="fas fa-file-pdf mr-1"></i> PDF
                </a>
                @if($combined?->pdfUrl())
                    <a href="{{ $combined->pdfUrl() }}" target="_blank" class="btn btn-sm tpl-btn-ghost">
                        <i class="fas fa-download mr-1"></i> Published PDF
                    </a>
                @endif

                <button type="button" class="btn btn-sm tpl-btn-primary" data-toggle="modal" data-target="#publish-all"
                    {{ $allReady ? '' : 'disabled title=Fix-the-incomplete-classes-first' }}>
                    <i class="fas fa-bullhorn mr-1"></i> {{ $combined ? 'Re-publish' : 'Publish' }} to all {{ terms('class', lower: true) }}
                </button>

                @if($combined)
                    <form action="{{ route('school.datesheets.withdraw', [$exam, $combined]) }}" method="POST" class="d-inline">
                        @csrf @method('DELETE')
                        <button type="submit" class="btn btn-sm btn-outline-danger"
                                onclick="return confirm('Withdraw this datesheet? Parents will no longer see it.')">
                            <i class="fas fa-undo mr-1"></i> Withdraw
                        </button>
                    </form>
                @endif
            </div>

            @unless($allReady)
                <p class="text-danger mb-0 mt-3">
                    <i class="fas fa-exclamation-triangle mr-1"></i>
                    {{ $grids->count() - $readyCount }} of {{ $grids->count() }} {{ terms('class', lower: true) }}
                    are incomplete, so the combined sheet would have gaps in it. Fix them below, or publish the
                    finished {{ terms('class', lower: true) }} individually.
                </p>
            @endunless
        </div>
    </div>

    {{-- One card per class: preview, readiness, and its own publish controls. --}}
    @foreach($grids as $grid)
        @php $r = $grid['readiness']; $pub = $grid['publication']; @endphp
        <div class="tpl-card no-hover mb-3">
            <div class="tpl-card-head d-flex justify-content-between align-items-center flex-wrap" style="gap:8px;">
                <h5 class="tpl-card-title">
                    <i class="fas fa-chalkboard"></i> {{ $grid['class']->name }}
                    <span class="text-muted" style="font-weight:400;">· {{ $r['total'] }} {{ \Illuminate\Support\Str::plural('paper', $r['total']) }}</span>
                </h5>
                <div>
                    @if($r['ready'])
                        <span class="badge badge-success">Ready</span>
                    @else
                        <span class="badge badge-danger">Incomplete</span>
                    @endif
                    @if($pub)
                        <span class="badge badge-primary">Published</span>
                        @if($pub->revision > 1) <span class="badge badge-warning">R{{ $pub->revision }}</span> @endif
                    @endif
                </div>
            </div>

            <div class="tpl-card-body">
                @if(!empty($r['blockers']))
                    <div class="alert alert-danger py-2 mb-3">
                        <strong><i class="fas fa-ban mr-1"></i> Blocking — cannot publish:</strong>
                        <ul class="mb-0 mt-1">
                            @foreach($r['blockers'] as $b) <li>{{ $b }}</li> @endforeach
                        </ul>
                    </div>
                @endif

                @if(!empty($r['unscheduled']))
                    <div class="alert alert-warning py-2 mb-3">
                        <strong><i class="fas fa-puzzle-piece mr-1"></i> No paper scheduled for:</strong>
                        {{ implode(', ', $r['unscheduled']) }}
                        <div class="small mt-1">
                            If these {{ terms('subject', lower: true) }} aren't being examined, that's fine — you'll be
                            asked to confirm when publishing. Otherwise add them in Schedule &amp; Marks Setup first.
                        </div>
                    </div>
                @endif

                @if(!empty($r['warnings']))
                    <div class="alert alert-warning py-2 mb-3">
                        <strong><i class="fas fa-exclamation-circle mr-1"></i> Worth checking (won't block publishing):</strong>
                        <ul class="mb-0 mt-1">
                            @foreach($r['warnings'] as $w) <li>{{ $w }}</li> @endforeach
                        </ul>
                    </div>
                @endif

                <div class="table-responsive">
                    <table class="table tpl-table table-sm mb-0">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Day</th>
                                <th>@term('subject')</th>
                                <th>Time</th>
                                <th>Room</th>
                            </tr>
                        </thead>
                        <tbody>
                        @foreach($grid['rows'] as $row)
                            <tr class="{{ $row->exam_date && $row->start_time ? '' : 'table-warning' }}">
                                <td>{{ $row->exam_date ? $row->exam_date->format('d M, Y') : '—' }}</td>
                                <td class="text-muted">{{ $row->exam_date ? $row->exam_date->format('D') : '—' }}</td>
                                <td>{{ $row->subject->name ?? '—' }}</td>
                                <td>
                                    @if($row->start_time)
                                        {{ \Carbon\Carbon::parse($row->start_time)->format('h:i A') }}
                                        @if($row->end_time) – {{ \Carbon\Carbon::parse($row->end_time)->format('h:i A') }} @endif
                                    @else
                                        <span class="text-muted">—</span>
                                    @endif
                                </td>
                                <td>{{ $row->room_number ?: '—' }}</td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="tpl-card-foot d-flex flex-wrap align-items-center" style="gap:8px;">
                <a href="{{ route('school.datesheets.print', [$exam, 'class_id' => $grid['class']->id]) }}" target="_blank" class="btn btn-sm tpl-btn-ghost">
                    <i class="fas fa-print mr-1"></i> Print
                </a>
                <a href="{{ route('school.datesheets.print', [$exam, 'class_id' => $grid['class']->id, 'format' => 'pdf']) }}" target="_blank" class="btn btn-sm tpl-btn-ghost">
                    <i class="fas fa-file-pdf mr-1"></i> PDF
                </a>

                <button type="button" class="btn btn-sm tpl-btn-primary" data-toggle="modal"
                        data-target="#publish-class-{{ $grid['class']->id }}" {{ $r['ready'] ? '' : 'disabled' }}>
                    <i class="fas fa-bullhorn mr-1"></i> {{ $pub ? 'Re-publish' : 'Publish' }}
                </button>

                @if($pub)
                    <span class="text-muted small">
                        Published {{ $pub->published_at?->format('d M, Y') }}
                        @if($pub->notified_at) · parents notified @endif
                    </span>
                    <form action="{{ route('school.datesheets.withdraw', [$exam, $pub]) }}" method="POST" class="d-inline ml-auto">
                        @csrf @method('DELETE')
                        <button type="submit" class="btn btn-sm btn-outline-danger"
                                onclick="return confirm('Withdraw this datesheet? Parents will no longer see it.')">
                            <i class="fas fa-undo mr-1"></i> Withdraw
                        </button>
                    </form>
                @endif
            </div>
        </div>

        @include('school.exams.datesheet._publish_modal', [
            'id'       => 'publish-class-' . $grid['class']->id,
            'exam'     => $exam,
            'classId'  => $grid['class']->id,
            'heading'  => 'Publish datesheet — ' . $grid['class']->name,
            'existing' => $pub,
            'gaps'     => $r['unscheduled'],
        ])
    @endforeach

    @include('school.exams.datesheet._publish_modal', [
        'id'       => 'publish-all',
        'exam'     => $exam,
        'classId'  => null,
        'heading'  => 'Publish datesheet — all ' . terms('class', lower: true),
        'existing' => $combined,
        'gaps'     => $grids->flatMap(fn ($g) => collect($g['readiness']['unscheduled'])
                        ->map(fn ($s) => $g['class']->name . ' — ' . $s))->all(),
    ])
@endif
@stop
