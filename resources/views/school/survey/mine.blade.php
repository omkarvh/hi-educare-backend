@extends('adminlte::page')

@section('title', 'My Surveys')

@section('content_header')
<div class="tpl-page-head">
    <h3 class="mb-0">My Surveys</h3>
    <small class="text-muted">Surveys addressed to you — pending and completed.</small>
</div>
@stop

@section('content')
    @include('school.survey.partials.flash')

    <div class="tpl-card no-hover">
        <div class="tpl-card-head">
            <h5 class="tpl-card-title"><i class="fas fa-inbox"></i> Inbox</h5>
            <span class="text-muted" style="font-size:12px;">{{ $invitations->count() }} {{ Str::plural('survey', $invitations->count()) }}</span>
        </div>
        <div class="tpl-card-body p-0">
            @forelse($invitations as $invitation)
                <div class="sv-inbox-row">
                    <div>
                        <span class="sv-inbox-title">{{ $invitation->survey->title }}</span>
                        <span class="tpl-chip is-muted ml-1">{{ $invitation->survey->kind->label() }}</span>
                        @if($invitation->survey->description)
                            <div class="text-muted" style="font-size:13px;">{{ \Illuminate\Support\Str::limit($invitation->survey->description, 100) }}</div>
                        @endif
                        @if($invitation->survey->closes_at)
                            <div class="text-muted" style="font-size:12px;"><i class="far fa-clock"></i> Closes {{ $invitation->survey->closes_at->diffForHumans() }}</div>
                        @endif
                    </div>
                    <div class="text-nowrap">
                        @if($invitation->hasResponded() && !$invitation->survey->allow_resubmit)
                            <span class="tpl-chip is-green"><i class="fas fa-check"></i> Done</span>
                        @else
                            <a href="{{ route('school.survey.respond', $invitation->token) }}" class="btn tpl-btn-primary btn-sm">
                                {{ $invitation->hasResponded() ? 'Update answer' : 'Respond' }} <i class="fas fa-arrow-right ml-1"></i>
                            </a>
                        @endif
                    </div>
                </div>
            @empty
                <div class="tpl-empty">
                    <div class="tpl-empty-ico"><i class="fas fa-inbox"></i></div>
                    <div class="tpl-empty-title">Nothing to answer right now</div>
                    <div class="tpl-empty-sub">Surveys addressed to you will appear here.</div>
                </div>
            @endforelse
        </div>
    </div>
@stop

@section('css')
<style>
    /* Layout only — colors from the global tpl theme. */
    .sv-inbox-row { display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 14px 18px; border-bottom: 1px solid var(--tpl-divider); }
    .sv-inbox-row:last-child { border-bottom: 0; }
    .sv-inbox-title { font-weight: 600; color: var(--tpl-text); }
</style>
@stop
