@extends('adminlte::page')
@section('title', 'Datesheets')

@section('content_header')
<div class="tpl-page-head d-flex justify-content-between align-items-center flex-wrap" style="gap:8px;">
    <div>
        <h3 class="mb-0">Datesheets</h3>
        <small class="text-muted">Publish exam schedules to the notice board and the parent app</small>
    </div>
    @if($showAll)
        <a href="{{ route('school.datesheets.index') }}" class="btn btn-sm tpl-btn-ghost"><i class="fas fa-filter mr-1"></i> This session only</a>
    @else
        <a href="{{ route('school.datesheets.index', ['session' => 'all']) }}" class="btn btn-sm tpl-btn-ghost"><i class="fas fa-layer-group mr-1"></i> View all sessions</a>
    @endif
</div>
@stop

@section('content')
@include('school.partials._alerts')

@if($exams->isEmpty())
    <div class="tpl-card no-hover">
        <div class="tpl-card-body tpl-empty">
            <div class="tpl-empty-ico"><i class="fas fa-calendar-alt"></i></div>
            <div class="tpl-empty-title">No exams yet</div>
            <div class="tpl-empty-sub">Create an exam and set its dates, then publish the datesheet here.</div>
            <a href="{{ route('school.exams.create') }}" class="btn tpl-btn-primary mt-3"><i class="fas fa-plus mr-1"></i> Add an exam</a>
        </div>
    </div>
@else
    <div class="tpl-card no-hover">
        <div class="tpl-card-body p-0">
            <div class="table-responsive">
                <table class="table tpl-table mb-0">
                    <thead>
                        <tr>
                            <th>Exam</th>
                            <th>Session</th>
                            <th>Dates</th>
                            <th>Datesheet</th>
                            <th class="text-right">&nbsp;</th>
                        </tr>
                    </thead>
                    <tbody>
                    @foreach($exams as $exam)
                        @php $pubs = $exam->datesheetPublications; @endphp
                        <tr>
                            <td>
                                <strong>{{ $exam->name }}</strong>
                                <div class="text-muted small">
                                    {{ $exam->appliesToAllClasses()
                                        ? 'All ' . terms('class', lower: true)
                                        : $exam->classes->pluck('name')->implode(', ') }}
                                </div>
                            </td>
                            <td>{{ $exam->academicSession->name ?? '—' }}</td>
                            <td class="text-nowrap">
                                {{ optional($exam->start_date)->format('d M, Y') }}
                                <span class="text-muted">to</span>
                                {{ optional($exam->end_date)->format('d M, Y') }}
                            </td>
                            <td>
                                @if($pubs->isEmpty())
                                    <span class="badge badge-secondary">Not published</span>
                                @else
                                    @foreach($pubs as $pub)
                                        <span class="badge badge-success mr-1" title="Published {{ $pub->published_at?->format('d M, Y h:i A') }}">
                                            {{ $pub->label() }}@if($pub->revision > 1) · R{{ $pub->revision }} @endif
                                        </span>
                                    @endforeach
                                @endif
                            </td>
                            <td class="text-right text-nowrap">
                                <a href="{{ route('school.datesheets.show', $exam) }}" class="btn btn-sm tpl-btn-primary">
                                    <i class="fas fa-calendar-alt mr-1"></i> Manage
                                </a>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endif
@stop
