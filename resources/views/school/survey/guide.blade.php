@extends('adminlte::page')

@section('title', 'Surveys Guide')

@section('content_header')
<div class="d-flex flex-wrap align-items-center justify-content-between tpl-page-head">
    <div>
        <a href="{{ route('school.survey.dashboard') }}" class="text-muted" style="font-size:12px;"><i class="fas fa-arrow-left"></i> Dashboard</a>
        <h3 class="mb-0">How Surveys &amp; Feedback works</h3>
        <small class="text-muted">A quick tour of the module — from asking a question to acting on the answer.</small>
    </div>
    @can('create', \App\Models\Survey\Survey::class)
        <a href="{{ route('school.survey.templates') }}" class="btn tpl-btn-primary"><i class="fas fa-layer-group mr-1"></i> Start from a template</a>
    @endcan
</div>
@stop

@section('content')
    <div class="tpl-banner mb-3">
        <i class="fas fa-lightbulb"></i> One engine powers everything: a <strong>poll</strong> is a one-question survey, and a
        <strong>feedback form</strong> is a survey you can repeat each term. Build once, reuse everywhere.
    </div>

    {{-- The lifecycle --}}
    <div class="tpl-card no-hover">
        <div class="tpl-card-head"><h5 class="tpl-card-title"><i class="fas fa-route"></i> The lifecycle</h5></div>
        <div class="tpl-card-body">
            <div class="sv-steps">
                <div class="sv-step"><div class="sv-step-n">1</div><div><div class="sv-step-t">Build</div><div class="sv-step-d">Create a survey, poll or feedback form — add questions (rating, choice, yes/no, text, date) in the builder, or start from a ready template.</div></div></div>
                <div class="sv-step"><div class="sv-step-n">2</div><div><div class="sv-step-t">Choose the audience</div><div class="sv-step-d">Target by role (parents, staff, students) or class, and/or share a public no-login link for external audiences.</div></div></div>
                <div class="sv-step"><div class="sv-step-n">3</div><div><div class="sv-step-t">Publish</div><div class="sv-step-d">Recipients are notified and the survey appears in their “My Surveys”. Each person can answer once (unless you allow changes).</div></div></div>
                <div class="sv-step"><div class="sv-step-n">4</div><div><div class="sv-step-t">Analyse</div><div class="sv-step-d">The report aggregates every answer — averages, distributions, NPS and response rate. Export CSV or publish a report snapshot.</div></div></div>
                <div class="sv-step"><div class="sv-step-n">5</div><div><div class="sv-step-t">Act</div><div class="sv-step-d">Flag a response or a theme to the triage board, assign an owner and a priority, and close the loop from “we heard you” to “we did something”.</div></div></div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-md-6">
            <div class="tpl-card no-hover h-100">
                <div class="tpl-card-head"><h5 class="tpl-card-title"><i class="fas fa-user-secret"></i> Anonymity</h5></div>
                <div class="tpl-card-body">
                    <p class="text-muted mb-2">Turn on <strong>Anonymous responses</strong> when you want candid feedback. Answers are then stored with no link to the person — not even you can trace them back.</p>
                    <p class="text-muted mb-0" style="font-size:13px;"><i class="fas fa-info-circle"></i> The anonymity setting locks once the first response arrives, so results can never be re-identified later.</p>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="tpl-card no-hover h-100">
                <div class="tpl-card-head"><h5 class="tpl-card-title"><i class="fas fa-redo"></i> Recurring feedback</h5></div>
                <div class="tpl-card-body">
                    <p class="text-muted mb-2">Set a feedback form to <strong>repeat</strong> weekly, monthly, quarterly or yearly. Each period re-opens automatically and re-invites recipients.</p>
                    <p class="text-muted mb-0" style="font-size:13px;"><i class="fas fa-info-circle"></i> Every cycle is tracked separately, so you can compare this term against the last.</p>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="tpl-card no-hover h-100">
                <div class="tpl-card-head"><h5 class="tpl-card-title"><i class="fas fa-link"></i> Public links</h5></div>
                <div class="tpl-card-body">
                    <p class="text-muted mb-2">Set the audience to <strong>Public link</strong> to collect feedback from anyone — no login needed. Copy the link from the survey page and share it anywhere.</p>
                    <p class="text-muted mb-0" style="font-size:13px;"><i class="fas fa-info-circle"></i> Public responses are always unattributed, and “one response per device” curbs duplicates.</p>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="tpl-card no-hover h-100">
                <div class="tpl-card-head"><h5 class="tpl-card-title"><i class="fas fa-clipboard-list"></i> Triage board</h5></div>
                <div class="tpl-card-body">
                    <p class="text-muted mb-2">Open a survey’s <strong>Responses</strong>, read what people said, and <strong>Flag</strong> anything that needs follow-up. Flagged items land on the triage board.</p>
                    <p class="text-muted mb-0" style="font-size:13px;"><i class="fas fa-info-circle"></i> Give each item an owner, priority, tags and notes; mark it Actioned when done.</p>
                </div>
            </div>
        </div>
    </div>

    <div class="tpl-card no-hover">
        <div class="tpl-card-head"><h5 class="tpl-card-title"><i class="fas fa-play"></i> Get started</h5></div>
        <div class="tpl-card-body d-flex flex-wrap" style="gap:10px;">
            @can('create', \App\Models\Survey\Survey::class)
                <a href="{{ route('school.survey.create') }}" class="btn tpl-btn-primary"><i class="fas fa-plus mr-1"></i> New survey</a>
                <a href="{{ route('school.survey.create', ['kind' => 'poll']) }}" class="btn tpl-btn-ghost"><i class="fas fa-bolt mr-1"></i> Quick poll</a>
                <a href="{{ route('school.survey.templates') }}" class="btn tpl-btn-ghost"><i class="fas fa-layer-group mr-1"></i> Templates</a>
            @endcan
            <a href="{{ route('school.survey.index') }}" class="btn tpl-btn-ghost"><i class="fas fa-list mr-1"></i> All surveys</a>
        </div>
    </div>
@stop

@section('css')
<style>
    /* Layout only — colors from the global tpl theme. */
    .sv-steps { display: flex; flex-direction: column; gap: 14px; }
    .sv-step { display: flex; gap: 14px; }
    .sv-step-n { flex: 0 0 32px; height: 32px; border-radius: 50%; background: var(--tpl-primary-soft); color: var(--tpl-primary); font-weight: 700; display: flex; align-items: center; justify-content: center; }
    .sv-step-t { font-weight: 600; color: var(--tpl-text); }
    .sv-step-d { color: var(--tpl-text-3); font-size: 13px; }
</style>
@stop
