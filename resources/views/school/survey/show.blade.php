@extends('adminlte::page')

@section('title', $survey->title)

@section('content_header')
<div class="d-flex flex-wrap align-items-center justify-content-between tpl-page-head">
    <div>
        <a href="{{ route('school.survey.index') }}" class="text-muted" style="font-size:12px;"><i class="fas fa-arrow-left"></i> All surveys</a>
        <h3 class="mb-0">{{ $survey->title }} <span class="tpl-chip {{ $survey->status->tplChip() }} align-middle">{{ $survey->status->label() }}</span></h3>
        <small class="text-muted">
            {{ $survey->kind->label() }}@if($survey->is_anonymous) · Anonymous @endif
            @if(!empty($survey->recurrence['freq']))
                · <i class="fas fa-redo"></i> {{ \App\Services\Survey\SurveyCycle::label($survey->recurrence['freq']) }}
                @if(!empty($survey->recurrence['next_run_at'])) (next cycle {{ \Illuminate\Support\Carbon::parse($survey->recurrence['next_run_at'])->format('d M Y') }}) @endif
            @endif
        </small>
    </div>
    <div class="tpl-head-actions">
        @can('view', $survey)
            @if(auth()->user()->can('survey.report.view'))
                <a href="{{ route('school.survey.report', $survey) }}" class="btn tpl-btn-ghost"><i class="fas fa-chart-bar mr-1"></i> Report</a>
                <a href="{{ route('school.survey.responses', $survey) }}" class="btn tpl-btn-ghost"><i class="fas fa-comments mr-1"></i> Responses</a>
            @endif
        @endcan
        @can('update', $survey)
            <a href="{{ route('school.survey.edit', $survey) }}" class="btn tpl-btn-ghost"><i class="fas fa-pen mr-1"></i> Edit</a>
        @endcan
        @can('publish', $survey)
            @if($survey->status->value === 'draft')
                <form action="{{ route('school.survey.publish', $survey) }}" method="POST" class="d-inline" onsubmit="return confirm('Publish and notify recipients?');">
                    @csrf<button class="btn tpl-btn-primary"><i class="fas fa-paper-plane mr-1"></i> Publish</button>
                </form>
            @elseif($survey->status->value === 'published')
                <form action="{{ route('school.survey.close', $survey) }}" method="POST" class="d-inline" onsubmit="return confirm('Close this survey? Responses will stop.');">
                    @csrf<button class="btn tpl-btn-ghost"><i class="fas fa-lock mr-1"></i> Close</button>
                </form>
            @endif
        @endcan
    </div>
</div>
@stop

@section('content')
    @include('school.survey.partials.flash')

    @if($survey->hasPublicChannel() && $survey->public_token)
        <div class="tpl-card no-hover mb-3">
            <div class="tpl-card-body">
                <label class="text-muted mb-1 d-block" style="font-size:12px;"><i class="fas fa-link mr-1"></i> Public link — share with external audiences (no login required)</label>
                <div class="d-flex" style="gap:8px;flex-wrap:wrap;">
                    <input type="text" id="publicLink" class="form-control" readonly value="{{ $survey->publicUrl() }}" style="max-width:520px;">
                    <button class="btn tpl-btn-ghost" type="button" onclick="navigator.clipboard.writeText(document.getElementById('publicLink').value);this.innerHTML='<i class=\'fas fa-check mr-1\'></i>Copied'">
                        <i class="fas fa-copy mr-1"></i> Copy
                    </button>
                    <a href="{{ $survey->publicUrl() }}" target="_blank" class="btn tpl-btn-ghost"><i class="fas fa-external-link-alt mr-1"></i> Open</a>
                </div>
                @if($survey->status->value === 'draft')<small class="text-muted">The link goes live once you publish.</small>@endif
            </div>
        </div>
    @endif

    <div class="sv-stats mb-3">
        <div class="sv-stat"><div class="sv-stat-ico tpl-ico is-blue"><i class="fas fa-paper-plane"></i></div><div><div class="sv-stat-num">{{ $survey->invitations_count }}</div><div class="sv-stat-lbl">Invited</div></div></div>
        <div class="sv-stat"><div class="sv-stat-ico tpl-ico is-green"><i class="fas fa-check"></i></div><div><div class="sv-stat-num">{{ $survey->responses_count }}</div><div class="sv-stat-lbl">Responses</div></div></div>
        <div class="sv-stat"><div class="sv-stat-ico tpl-ico"><i class="fas fa-percentage"></i></div><div><div class="sv-stat-num">{{ $survey->invitations_count ? round($survey->responses_count / max($survey->invitations_count, 1) * 100) : 0 }}%</div><div class="sv-stat-lbl">Response rate</div></div></div>
    </div>

    @if($survey->description)
        <div class="tpl-banner mb-3"><i class="fas fa-info-circle"></i> {{ $survey->description }}</div>
    @endif

    <div class="tpl-card no-hover">
        <div class="tpl-card-head">
            <h5 class="tpl-card-title"><i class="fas fa-list-ol"></i> Questions</h5>
            <span class="text-muted" style="font-size:12px;">{{ $survey->questions->count() }} {{ Str::plural('question', $survey->questions->count()) }}</span>
        </div>
        <div class="tpl-card-body">
            <ol class="sv-qlist mb-0">
                @foreach($survey->questions as $q)
                    <li class="mb-2">
                        <span class="sv-qtext">{{ $q->prompt }}</span>
                        <span class="tpl-chip is-muted ml-1">{{ $q->type->label() }}</span>
                        @if($q->is_required)<span class="tpl-chip is-red">Required</span>@endif
                        @if($q->type->needsOptions())
                            <div class="text-muted" style="font-size:12px;">{{ collect($q->choices())->pluck('label')->join(', ') }}</div>
                        @elseif($q->type->value === 'rating')
                            <div class="text-muted" style="font-size:12px;">Scale {{ $q->scaleMin() }}–{{ $q->scaleMax() }}</div>
                        @endif
                    </li>
                @endforeach
            </ol>
        </div>
    </div>
@stop

@section('css')
<style>
    /* Layout only — colors from the global tpl theme. */
    .sv-stats { display: grid; grid-template-columns: repeat(3, minmax(min(100%, 220px), 1fr)); gap: 14px; }
    .sv-stat { display: flex; align-items: center; gap: 12px; background: #fff; border: 1px solid var(--tpl-border); border-radius: var(--tpl-radius); padding: 14px 16px; }
    .sv-stat-num { font-size: 22px; font-weight: 700; color: var(--tpl-text); line-height: 1; }
    .sv-stat-lbl { font-size: 12px; color: var(--tpl-text-3); margin-top: 3px; }
    .sv-qlist { padding-left: 18px; }
    .sv-qtext { font-weight: 600; color: var(--tpl-text); }
</style>
@stop
