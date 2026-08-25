@extends('adminlte::page')

@section('title', 'Feedback · ' . $action->title)

@section('content_header')
<div class="d-flex flex-wrap align-items-center justify-content-between tpl-page-head">
    <div>
        <a href="{{ route('school.feedback.index') }}" class="text-muted" style="font-size:12px;"><i class="fas fa-arrow-left"></i> Triage board</a>
        <h3 class="mb-0">{{ $action->title }}
            <span class="tpl-chip {{ $action->status->tplChip() }} align-middle">{{ $action->status->label() }}</span>
            <span class="tpl-chip {{ $action->priority->tplChip() }} align-middle">{{ $action->priority->label() }}</span>
        </h3>
        <small class="text-muted">
            Flagged {{ $action->created_at->diffForHumans() }}@if($action->creator) by {{ $action->creator->name }} @endif
            @if($action->resolved_at) · resolved {{ $action->resolved_at->diffForHumans() }} @endif
        </small>
    </div>
</div>
@stop

@section('content')
    @include('school.survey.partials.flash')

    <div class="row">
        {{-- The feedback being acted on --}}
        <div class="col-lg-7">
            <div class="tpl-card no-hover">
                <div class="tpl-card-head"><h5 class="tpl-card-title"><i class="fas fa-comment-dots"></i> The feedback</h5></div>
                <div class="tpl-card-body">
                    @if($action->survey)
                        <p class="mb-2"><span class="text-muted" style="font-size:12px;">From survey:</span>
                            <a href="{{ route('school.survey.show', $action->survey) }}">{{ $action->survey->title }}</a></p>
                    @endif

                    @if($action->response && $questions->isNotEmpty())
                        <p class="text-muted mb-2" style="font-size:12px;">
                            <i class="far fa-user-circle"></i>
                            {{ optional($action->survey)->is_anonymous ? 'Anonymous respondent' : (optional($action->response->respondent)->name ?? 'Respondent') }}
                            · {{ optional($action->response->submitted_at)->format('d M Y, H:i') }}
                        </p>
                        <dl class="row mb-0 sv-answers">
                            @foreach($questions as $q)
                                @if(!$q->type->isAnswerable()) @continue @endif
                                <dt class="col-sm-5">{{ $q->prompt }}</dt>
                                <dd class="col-sm-7">{{ $action->response->displayAnswer($q) ?? '—' }}</dd>
                            @endforeach
                        </dl>
                    @else
                        <div class="tpl-banner mb-0"><i class="fas fa-info-circle"></i> Standalone action — not linked to a single response (a theme or manual note).</div>
                    @endif
                </div>
            </div>
        </div>

        {{-- Manage the action --}}
        <div class="col-lg-5">
            <div class="tpl-card no-hover">
                <div class="tpl-card-head"><h5 class="tpl-card-title"><i class="fas fa-tasks"></i> Manage</h5></div>
                <div class="tpl-card-body">
                    <form action="{{ route('school.feedback.update', $action) }}" method="POST" class="tpl-form">
                        @csrf @method('PUT')
                        <div class="form-group">
                            <label class="mb-1">Title</label>
                            <input type="text" name="title" class="form-control" value="{{ old('title', $action->title) }}" required maxlength="255">
                        </div>
                        <div class="form-row">
                            <div class="col form-group">
                                <label class="mb-1">Status</label>
                                <select name="status" class="form-control custom-select">
                                    @foreach($statuses as $value => $label)<option value="{{ $value }}" @selected(old('status', $action->status->value) === $value)>{{ $label }}</option>@endforeach
                                </select>
                            </div>
                            <div class="col form-group">
                                <label class="mb-1">Priority</label>
                                <select name="priority" class="form-control custom-select">
                                    @foreach($priorities as $value => $label)<option value="{{ $value }}" @selected(old('priority', $action->priority->value) === $value)>{{ $label }}</option>@endforeach
                                </select>
                            </div>
                        </div>
                        <div class="form-group">
                            <label class="mb-1">Assign to</label>
                            <select name="assigned_to" class="form-control custom-select">
                                <option value="">— Unassigned —</option>
                                @foreach($assignees as $u)<option value="{{ $u->id }}" @selected((string) old('assigned_to', $action->assigned_to) === (string) $u->id)>{{ $u->name }}</option>@endforeach
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="mb-1">Tags <span class="text-muted">(comma-separated)</span></label>
                            <input type="text" name="tags" class="form-control" value="{{ old('tags', is_array($action->tags) ? implode(', ', $action->tags) : '') }}" placeholder="canteen, transport…">
                        </div>
                        <div class="form-group">
                            <label class="mb-1">Internal notes</label>
                            <textarea name="internal_notes" class="form-control" rows="4" maxlength="5000" placeholder="What was done, or what's the plan…">{{ old('internal_notes', $action->internal_notes) }}</textarea>
                        </div>
                        <button type="submit" class="btn tpl-btn-primary btn-block"><i class="fas fa-save mr-1"></i> Save</button>
                    </form>

                    <form action="{{ route('school.feedback.destroy', $action) }}" method="POST" class="mt-2" onsubmit="return confirm('Remove this feedback action?');">
                        @csrf @method('DELETE')
                        <button class="btn tpl-btn-ghost btn-block sv-danger"><i class="fas fa-trash mr-1"></i> Remove</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
@stop

@section('css')
<style>
    /* Layout only — colors from the global tpl theme. */
    .sv-answers dt { font-weight: 500; color: var(--tpl-text-3); font-size: 13px; padding-top: 4px; }
    .sv-answers dd { color: var(--tpl-text); margin-bottom: 6px; }
    .sv-danger { color: var(--tpl-red); border-color: var(--tpl-border); }
    .sv-danger:hover { background: var(--tpl-red-soft); border-color: var(--tpl-red); color: var(--tpl-red); }
</style>
@stop
