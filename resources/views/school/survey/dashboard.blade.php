@extends('adminlte::page')

@section('title', 'Surveys & Feedback')

@section('content_header')
<div class="sv-hero">
    <div class="sv-hero-main">
        <div class="sv-hero-ico"><i class="fas fa-comment-dots"></i></div>
        <div>
            <h3 class="sv-hero-title">Surveys &amp; Feedback</h3>
            <p class="sv-hero-sub">Your feedback command centre — surveys, responses and follow-ups at a glance.</p>
        </div>
    </div>
    <div class="sv-hero-actions">
        <a href="{{ route('school.survey.guide') }}" class="btn sv-hero-btn"><i class="fas fa-book-open mr-1"></i> Guide</a>
        <a href="{{ route('school.survey.templates') }}" class="btn sv-hero-btn"><i class="fas fa-layer-group mr-1"></i> Templates</a>
        @can('create', \App\Models\Survey\Survey::class)
            <a href="{{ route('school.survey.create') }}" class="btn sv-hero-btn is-solid"><i class="fas fa-plus mr-1"></i> New survey</a>
        @endcan
    </div>
</div>
@stop

@section('content')
    @include('school.survey.partials.flash')

    {{-- Stat tiles --}}
    <div class="sv-stats mb-3">
        <div class="sv-stat" style="--acc: var(--tpl-blue); --acc-soft: var(--tpl-blue-soft);">
            <div class="sv-stat-ico"><i class="fas fa-poll"></i></div>
            <div class="sv-stat-body"><div class="sv-stat-num">{{ $stats['total'] }}</div><div class="sv-stat-lbl">Surveys</div></div>
        </div>
        <div class="sv-stat" style="--acc: var(--tpl-green); --acc-soft: var(--tpl-green-soft);">
            <div class="sv-stat-ico"><i class="fas fa-broadcast-tower"></i></div>
            <div class="sv-stat-body"><div class="sv-stat-num">{{ $stats['published'] }}</div><div class="sv-stat-lbl">Published</div></div>
        </div>
        <div class="sv-stat" style="--acc: var(--tpl-text-3); --acc-soft: var(--tpl-divider);">
            <div class="sv-stat-ico"><i class="fas fa-pencil-ruler"></i></div>
            <div class="sv-stat-body"><div class="sv-stat-num">{{ $stats['draft'] }}</div><div class="sv-stat-lbl">Drafts</div></div>
        </div>
        <div class="sv-stat" style="--acc: var(--tpl-violet); --acc-soft: var(--tpl-violet-soft);">
            <div class="sv-stat-ico"><i class="fas fa-comments"></i></div>
            <div class="sv-stat-body"><div class="sv-stat-num">{{ $stats['responses'] }}</div><div class="sv-stat-lbl">Responses</div></div>
        </div>
        <div class="sv-stat" style="--acc: var(--tpl-primary); --acc-soft: var(--tpl-primary-soft);">
            <div class="sv-stat-ico"><i class="fas fa-chart-line"></i></div>
            <div class="sv-stat-body">
                <div class="sv-stat-num">{{ $stats['avg_rate'] ?? '—' }}{{ $stats['avg_rate'] !== null ? '%' : '' }}</div>
                <div class="sv-stat-lbl">Avg response rate</div>
                @if($stats['avg_rate'] !== null)
                    <div class="sv-stat-bar"><span style="width: {{ (int) $stats['avg_rate'] }}%;"></span></div>
                @endif
            </div>
        </div>
        <div class="sv-stat" style="--acc: var(--tpl-amber); --acc-soft: var(--tpl-amber-soft);">
            <div class="sv-stat-ico"><i class="fas fa-clipboard-list"></i></div>
            <div class="sv-stat-body"><div class="sv-stat-num">{{ $stats['open_feedback'] }}</div><div class="sv-stat-lbl">Open feedback</div></div>
        </div>
    </div>

    <div class="row">
        {{-- Recent surveys --}}
        <div class="col-lg-8">
            <div class="tpl-card no-hover">
                <div class="tpl-card-head">
                    <h5 class="tpl-card-title"><i class="fas fa-history"></i> Recent surveys</h5>
                    <a href="{{ route('school.survey.index') }}" class="btn tpl-btn-ghost btn-sm">View all</a>
                </div>
                <div class="table-responsive">
                    <table class="table tpl-table">
                        <thead><tr><th>Title</th><th>Kind</th><th class="text-center">Sent</th><th style="min-width:150px;">Responses</th><th>Status</th><th class="text-right"></th></tr></thead>
                        <tbody>
                            @forelse($recent as $survey)
                                @php $pct = $survey->invitations_count ? (int) round($survey->responses_count / max($survey->invitations_count, 1) * 100) : null; @endphp
                                <tr>
                                    <td>
                                        <a href="{{ route('school.survey.show', $survey) }}" class="sv-title-cell">
                                            <span class="sv-kind-dot sv-kind-{{ $survey->kind->value }}"><i class="fas fa-{{ $survey->kind->value === 'poll' ? 'chart-bar' : ($survey->kind->value === 'feedback_form' ? 'star-half-alt' : 'clipboard') }}"></i></span>
                                            <span class="sv-title">{{ $survey->title }}</span>
                                        </a>
                                    </td>
                                    <td><span class="tpl-chip is-muted">{{ $survey->kind->label() }}</span></td>
                                    <td class="text-center">{{ $survey->invitations_count }}</td>
                                    <td>
                                        @if($pct !== null)
                                            <div class="sv-rate">
                                                <div class="sv-rate-track"><span style="width: {{ $pct }}%;"></span></div>
                                                <span class="sv-rate-val">{{ $survey->responses_count }} · {{ $pct }}%</span>
                                            </div>
                                        @else
                                            <span class="text-muted">{{ $survey->responses_count }}</span>
                                        @endif
                                    </td>
                                    <td><span class="tpl-chip {{ $survey->status->tplChip() }}">{{ $survey->status->label() }}</span></td>
                                    <td class="text-right"><a href="{{ route('school.survey.show', $survey) }}" class="tpl-icon-btn" title="View"><i class="fas fa-eye"></i></a></td>
                                </tr>
                            @empty
                                <tr><td colspan="6">
                                    <div class="tpl-empty">
                                        <div class="tpl-empty-ico"><i class="fas fa-poll"></i></div>
                                        <div class="tpl-empty-title">No surveys yet</div>
                                        <div class="tpl-empty-sub">Create one from scratch or start from a template.</div>
                                        @can('create', \App\Models\Survey\Survey::class)
                                            <a href="{{ route('school.survey.templates') }}" class="btn tpl-btn-primary mt-3"><i class="fas fa-layer-group mr-1"></i> Browse templates</a>
                                        @endcan
                                    </div>
                                </td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        {{-- Side: quick actions + open feedback --}}
        <div class="col-lg-4">
            <div class="tpl-card no-hover">
                <div class="tpl-card-head"><h5 class="tpl-card-title"><i class="fas fa-bolt"></i> Quick actions</h5></div>
                <div class="tpl-card-body">
                    <a href="{{ route('school.survey.create', ['kind' => 'poll']) }}" class="sv-quick">
                        <span class="sv-quick-ico" style="--acc: var(--tpl-blue); --acc-soft: var(--tpl-blue-soft);"><i class="fas fa-bolt"></i></span>
                        <span class="sv-quick-body"><span class="sv-quick-title">Create a quick poll</span><span class="sv-quick-sub">One question, 15 seconds</span></span>
                        <i class="fas fa-chevron-right sv-quick-arrow"></i>
                    </a>
                    <a href="{{ route('school.survey.templates') }}" class="sv-quick">
                        <span class="sv-quick-ico" style="--acc: var(--tpl-violet); --acc-soft: var(--tpl-violet-soft);"><i class="fas fa-layer-group"></i></span>
                        <span class="sv-quick-body"><span class="sv-quick-title">Start from a template</span><span class="sv-quick-sub">Parent CSAT, NPS, event feedback…</span></span>
                        <i class="fas fa-chevron-right sv-quick-arrow"></i>
                    </a>
                    <a href="{{ route('school.feedback.index') }}" class="sv-quick">
                        <span class="sv-quick-ico" style="--acc: var(--tpl-amber); --acc-soft: var(--tpl-amber-soft);"><i class="fas fa-clipboard-list"></i></span>
                        <span class="sv-quick-body"><span class="sv-quick-title">Feedback triage board</span><span class="sv-quick-sub">Review &amp; action responses</span></span>
                        <i class="fas fa-chevron-right sv-quick-arrow"></i>
                    </a>
                    <a href="{{ route('school.survey.mine') }}" class="sv-quick">
                        <span class="sv-quick-ico" style="--acc: var(--tpl-green); --acc-soft: var(--tpl-green-soft);"><i class="fas fa-inbox"></i></span>
                        <span class="sv-quick-body"><span class="sv-quick-title">My surveys</span><span class="sv-quick-sub">Surveys addressed to you</span></span>
                        <i class="fas fa-chevron-right sv-quick-arrow"></i>
                    </a>
                </div>
            </div>

            <div class="tpl-card no-hover">
                <div class="tpl-card-head">
                    <h5 class="tpl-card-title"><i class="fas fa-flag"></i> Open feedback</h5>
                    <a href="{{ route('school.feedback.index') }}" class="btn tpl-btn-ghost btn-sm">All</a>
                </div>
                <div class="tpl-card-body p-0">
                    @forelse($openFeedback as $action)
                        <a href="{{ route('school.feedback.show', $action) }}" class="sv-fb-row">
                            <span class="tpl-chip {{ $action->priority->tplChip() }}">{{ $action->priority->label() }}</span>
                            <span class="sv-fb-title">{{ \Illuminate\Support\Str::limit($action->title, 46) }}</span>
                            <span class="tpl-chip {{ $action->status->tplChip() }}">{{ $action->status->label() }}</span>
                        </a>
                    @empty
                        <div class="tpl-empty py-4">
                            <div class="tpl-empty-ico"><i class="fas fa-check-circle"></i></div>
                            <div class="tpl-empty-title">All clear</div>
                            <div class="tpl-empty-sub">No open feedback to action.</div>
                        </div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
@stop

@section('css')
<style>
    /* ── Hero header ─────────────────────────────────────────────────────── */
    .sv-hero {
        display: flex; flex-wrap: wrap; gap: 16px; align-items: center; justify-content: space-between;
        background: var(--tpl-grad); border-radius: 16px; padding: 22px 24px; color: #fff;
        box-shadow: 0 10px 30px var(--tpl-primary-shadow);
    }
    .sv-hero-main { display: flex; align-items: center; gap: 16px; }
    .sv-hero-ico {
        width: 52px; height: 52px; border-radius: 14px; display: grid; place-items: center; font-size: 24px;
        background: rgba(255, 255, 255, .18); color: #fff; flex: none; backdrop-filter: blur(2px);
    }
    .sv-hero-title { margin: 0; font-size: 22px; font-weight: 800; color: #fff; letter-spacing: -.01em; }
    .sv-hero-sub { margin: 3px 0 0; font-size: 13px; color: rgba(255, 255, 255, .85); }
    .sv-hero-actions { display: flex; flex-wrap: wrap; gap: 8px; }
    .sv-hero-btn {
        border: 1px solid rgba(255, 255, 255, .45); color: #fff !important; background: rgba(255, 255, 255, .1);
        border-radius: var(--tpl-radius-sm); font-weight: 600; font-size: 13px; padding: 7px 14px; transition: .15s;
    }
    .sv-hero-btn:hover { background: rgba(255, 255, 255, .22); border-color: #fff; }
    .sv-hero-btn.is-solid { background: #fff; color: var(--tpl-primary) !important; border-color: #fff; }
    .sv-hero-btn.is-solid:hover { filter: brightness(.97); }

    /* ── Stat tiles ──────────────────────────────────────────────────────── */
    .sv-stats { display: grid; grid-template-columns: repeat(auto-fill, minmax(min(100%, 200px), 1fr)); gap: 14px; }
    .sv-stat {
        position: relative; display: flex; align-items: center; gap: 14px; background: #fff;
        border: 1px solid var(--tpl-border); border-radius: var(--tpl-radius); padding: 16px 16px 16px 20px;
        overflow: hidden; transition: transform .18s ease, box-shadow .18s ease, border-color .18s ease;
    }
    .sv-stat::before { content: ''; position: absolute; left: 0; top: 0; bottom: 0; width: 4px; background: var(--acc); }
    .sv-stat:hover { transform: translateY(-2px); box-shadow: var(--tpl-card-shadow); border-color: var(--acc); }
    .sv-stat-ico {
        width: 46px; height: 46px; border-radius: 12px; display: grid; place-items: center; font-size: 19px;
        background: var(--acc-soft); color: var(--acc); flex: none;
    }
    .sv-stat-body { min-width: 0; flex: 1; }
    .sv-stat-num { font-size: 26px; font-weight: 800; color: var(--tpl-text); line-height: 1; letter-spacing: -.02em; }
    .sv-stat-lbl { font-size: 12px; color: var(--tpl-text-3); margin-top: 5px; font-weight: 500; }
    .sv-stat-bar { height: 5px; border-radius: 4px; background: var(--acc-soft); margin-top: 8px; overflow: hidden; }
    .sv-stat-bar > span { display: block; height: 100%; border-radius: 4px; background: var(--acc); }

    /* ── Recent surveys table ────────────────────────────────────────────── */
    .sv-title-cell { display: flex; align-items: center; gap: 10px; }
    .sv-kind-dot {
        width: 30px; height: 30px; border-radius: 8px; display: grid; place-items: center; font-size: 12px; flex: none;
        background: var(--tpl-blue-soft); color: var(--tpl-blue);
    }
    .sv-kind-poll { background: var(--tpl-amber-soft); color: var(--tpl-amber); }
    .sv-kind-feedback_form { background: var(--tpl-violet-soft); color: var(--tpl-violet); }
    .sv-title { font-weight: 600; color: var(--tpl-text); }
    .sv-title-cell:hover .sv-title { color: var(--tpl-primary); }
    .sv-rate { display: flex; align-items: center; gap: 10px; }
    .sv-rate-track { flex: 1; height: 6px; border-radius: 4px; background: var(--tpl-divider); overflow: hidden; min-width: 60px; }
    .sv-rate-track > span { display: block; height: 100%; border-radius: 4px; background: var(--tpl-grad); }
    .sv-rate-val { font-size: 12px; color: var(--tpl-text-3); white-space: nowrap; }

    /* ── Quick actions ───────────────────────────────────────────────────── */
    .sv-quick {
        display: flex; align-items: center; gap: 12px; padding: 10px 12px; border: 1px solid var(--tpl-border);
        border-radius: 10px; margin-bottom: 8px; color: var(--tpl-text-2); transition: .15s;
    }
    .sv-quick:last-child { margin-bottom: 0; }
    .sv-quick:hover { border-color: var(--tpl-primary-border); background: var(--tpl-primary-soft); transform: translateX(2px); }
    .sv-quick-ico {
        width: 38px; height: 38px; border-radius: 10px; display: grid; place-items: center; font-size: 15px; flex: none;
        background: var(--acc-soft); color: var(--acc);
    }
    .sv-quick-body { flex: 1; display: flex; flex-direction: column; min-width: 0; }
    .sv-quick-title { font-weight: 600; color: var(--tpl-text); font-size: 14px; }
    .sv-quick-sub { font-size: 11.5px; color: var(--tpl-text-3); }
    .sv-quick-arrow { font-size: 11px; color: var(--tpl-text-muted); transition: .15s; }
    .sv-quick:hover .sv-quick-arrow { color: var(--tpl-primary); transform: translateX(2px); }

    /* ── Open feedback ───────────────────────────────────────────────────── */
    .sv-fb-row { display: flex; align-items: center; gap: 8px; padding: 11px 16px; border-bottom: 1px solid var(--tpl-divider); transition: .12s; }
    .sv-fb-row:last-child { border-bottom: 0; }
    .sv-fb-row:hover { background: var(--tpl-bg-soft); }
    .sv-fb-title { flex: 1; font-size: 13px; color: var(--tpl-text); }

    @media (max-width: 575px) {
        .sv-hero { padding: 18px; }
        .sv-hero-actions { width: 100%; }
        .sv-hero-btn { flex: 1; text-align: center; }
    }
</style>
@stop
