@extends('adminlte::page')

@section('title', 'Notice Board')

@section('content_header')
<div class="d-flex flex-wrap justify-content-between align-items-center tpl-page-head">
    <h1 class="m-0">Notice Board</h1>
</div>
@stop

@section('css')
<style>
    /* ── Notice timeline (nt-*) — built on the tpl design language ── */
    .nt-timeline { position: relative; padding-left: 46px; }
    .nt-timeline::before {
        content: '';
        position: absolute;
        left: 16px;
        top: 8px;
        bottom: 8px;
        width: 2px;
        background: var(--tpl-border);
    }

    .nt-date {
        display: inline-block;
        margin: 26px 0 12px -46px;
        padding: 4px 13px;
        border-radius: 999px;
        background: var(--tpl-primary);
        color: #fff;
        font-size: 12px;
        font-weight: 700;
        letter-spacing: .2px;
    }
    .nt-date:first-child { margin-top: 0; }

    .nt-item { position: relative; margin-bottom: 12px; }
    .nt-dot {
        position: absolute;
        left: -45px;
        top: 12px;
        width: 32px;
        height: 32px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 12px;
        background: var(--tpl-primary-soft);
        color: var(--tpl-primary);
        border: 2px solid #fff;
        box-shadow: 0 0 0 1px var(--tpl-border);
    }

    .nt-head {
        display: flex;
        align-items: baseline;
        justify-content: space-between;
        gap: 12px;
        padding: 12px 16px;
        border-bottom: 1px solid var(--tpl-line);
    }
    .nt-title { font-size: 14.5px; font-weight: 700; color: var(--tpl-text); margin: 0; }
    .nt-time { font-size: 12px; color: var(--tpl-text-muted); white-space: nowrap; }
    .nt-time i { margin-right: 4px; }

    .nt-body { padding: 14px 16px; font-size: 13.5px; color: var(--tpl-text-2); line-height: 1.6; }

    /* End-of-timeline cap */
    .nt-end {
        position: relative;
        height: 32px;
    }
    .nt-end .nt-dot {
        top: 0;
        background: var(--tpl-divider);
        color: var(--tpl-text-muted);
    }

    /* Notice modal */
    .nt-modal .modal-content { border: none; border-radius: var(--tpl-radius); overflow: hidden; }
    .nt-modal .modal-header { border-bottom: 1px solid var(--tpl-line); padding: 14px 18px; }
    .nt-modal .modal-title { font-size: 15px; font-weight: 700; color: var(--tpl-text); }
    .nt-modal .modal-body { color: var(--tpl-text-2); font-size: 14px; line-height: 1.65; }
    .nt-modal .modal-footer { border-top: 1px solid var(--tpl-line); }

    @media (max-width: 575.98px) {
        .nt-head { flex-direction: column; gap: 4px; }
    }
</style>
@stop

@section('content')
@if($notices->isEmpty())
    <div class="tpl-card no-hover">
        <div class="tpl-empty">
            <div class="tpl-empty-ico"><i class="fas fa-bullhorn"></i></div>
            <div class="tpl-empty-title">No notices yet</div>
            <div class="tpl-empty-sub">Notices published by the school will appear here.</div>
        </div>
    </div>
@else
<div class="nt-timeline">
    @foreach($notices as $notice)
        <div class="nt-date">{{ $notice->published_at->format('d M, Y') }}</div>

        <div class="nt-item">
            <span class="nt-dot"><i class="fas fa-bullhorn"></i></span>

            <div class="tpl-card no-hover">
                <div class="nt-head">
                    <h3 class="nt-title">{{ $notice->title }}</h3>
                    <span class="nt-time"><i class="fas fa-clock"></i>{{ $notice->created_at->diffForHumans() }}</span>
                </div>
                <div class="nt-body">
                    {{ \Illuminate\Support\Str::limit(strip_tags($notice->content), 250) }}
                </div>
                <div class="tpl-card-foot">
                    <button type="button" class="btn tpl-btn-ghost" data-toggle="modal" data-target="#noticeModal_{{ $notice->id }}">
                        Read more <i class="fas fa-arrow-right ml-1"></i>
                    </button>
                </div>
            </div>
        </div>

        {{-- Full notice --}}
        <div class="modal fade nt-modal" id="noticeModal_{{ $notice->id }}" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-lg modal-dialog-scrollable">
                <div class="modal-content">
                    <div class="modal-header">
                        <h4 class="modal-title">{{ $notice->title }}</h4>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <div class="modal-body">
                        {!! $notice->content !!}
                    </div>
                    <div class="modal-footer justify-content-between">
                        <span class="nt-time">Published on {{ $notice->published_at->format('d F, Y') }}</span>
                        <button type="button" class="btn tpl-btn-ghost" data-dismiss="modal">Close</button>
                    </div>
                </div>
            </div>
        </div>
    @endforeach

    <div class="nt-end"><span class="nt-dot"><i class="fas fa-clock"></i></span></div>
</div>

<div class="d-flex justify-content-center mt-3">
    {{ $notices->links() }}
</div>
@endif
@stop
