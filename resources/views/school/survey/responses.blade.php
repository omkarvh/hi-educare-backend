@extends('adminlte::page')

@section('title', 'Responses · ' . $survey->title)

@section('content_header')
<div class="d-flex flex-wrap align-items-center justify-content-between tpl-page-head">
    <div>
        <a href="{{ route('school.survey.show', $survey) }}" class="text-muted" style="font-size:12px;"><i class="fas fa-arrow-left"></i> Back to survey</a>
        <h3 class="mb-0">{{ $survey->title }} — Responses</h3>
        <small class="text-muted">{{ $responses->total() }} individual {{ Str::plural('response', $responses->total()) }}</small>
    </div>
    <div class="tpl-head-actions">
        @if(auth()->user()->can('survey.report.view'))
            <a href="{{ route('school.survey.report', $survey) }}" class="btn tpl-btn-ghost"><i class="fas fa-chart-bar mr-1"></i> Aggregate report</a>
        @endif
        @if(auth()->user()->can('feedback.triage'))
            <a href="{{ route('school.feedback.index') }}" class="btn tpl-btn-ghost"><i class="fas fa-clipboard-list mr-1"></i> Triage board</a>
        @endif
    </div>
</div>
@stop

@section('content')
    @include('school.survey.partials.flash')

    @forelse($responses as $response)
        <div class="tpl-card no-hover">
            <div class="tpl-card-head">
                <h5 class="tpl-card-title">
                    <i class="far fa-user-circle"></i>
                    {{ $survey->is_anonymous ? 'Anonymous' : ($response->respondent->name ?? 'Unknown') }}
                    <span class="text-muted ml-2" style="font-size:12px;font-weight:400;">{{ optional($response->submitted_at)->diffForHumans() }}</span>
                </h5>
                @if($response->feedbackActions->isNotEmpty())
                    <a href="{{ route('school.feedback.show', $response->feedbackActions->first()) }}" class="tpl-chip is-amber"><i class="fas fa-flag"></i> Flagged</a>
                @endif
            </div>
            <div class="tpl-card-body">
                <dl class="row mb-0 sv-answers">
                    @foreach($survey->questions as $q)
                        @if(!$q->type->isAnswerable()) @continue @endif
                        <dt class="col-sm-4">{{ $q->prompt }}</dt>
                        <dd class="col-sm-8">{{ $response->displayAnswer($q) ?? '—' }}</dd>
                    @endforeach
                </dl>

                @if(auth()->user()->can('feedback.triage') && $response->feedbackActions->isEmpty())
                    <form action="{{ route('school.feedback.store') }}" method="POST" class="tpl-form sv-flag mt-2">
                        @csrf
                        <input type="hidden" name="survey_id" value="{{ $survey->id }}">
                        <input type="hidden" name="response_id" value="{{ $response->id }}">
                        <i class="fas fa-flag sv-flag-ico"></i>
                        <input type="text" name="title" class="form-control" placeholder="Flag this response — short summary…" required
                               value="Follow-up: {{ \Illuminate\Support\Str::limit($survey->title, 40) }}">
                        <select name="priority" class="form-control custom-select">
                            <option value="normal">Normal</option>
                            <option value="high">High</option>
                            <option value="urgent">Urgent</option>
                            <option value="low">Low</option>
                        </select>
                        <button class="btn tpl-btn-ghost text-nowrap"><i class="fas fa-flag mr-1"></i> Flag</button>
                    </form>
                @endif
            </div>
        </div>
    @empty
        <div class="tpl-card no-hover"><div class="tpl-card-body">
            <div class="tpl-empty"><div class="tpl-empty-ico"><i class="fas fa-inbox"></i></div><div class="tpl-empty-title">No responses yet</div></div>
        </div></div>
    @endforelse

    @if($responses->hasPages())
        <div class="tpl-card no-hover"><div class="tpl-card-body">{{ $responses->links() }}</div></div>
    @endif
@stop

@section('css')
<style>
    /* Layout only — colors from the global tpl theme. */
    .sv-answers dt { font-weight: 500; color: var(--tpl-text-3); font-size: 13px; padding-top: 4px; }
    .sv-answers dd { color: var(--tpl-text); margin-bottom: 6px; }
    .sv-flag { display: flex; align-items: center; gap: 8px; background: var(--tpl-bg-soft); border: 1px solid var(--tpl-border); border-radius: 8px; padding: 8px 10px; flex-wrap: wrap; }
    .sv-flag .form-control { max-width: 320px; }
    .sv-flag-ico { color: var(--tpl-amber); }
</style>
@stop
