@extends('adminlte::page')
@section('title', 'Classwork & Logbook')

@section('content_header')
<div class="d-flex flex-wrap justify-content-between align-items-center tpl-page-head">
    <h1 class="m-0">Classwork &amp; Logbook</h1>
</div>
@stop

@section('css')
<style>
    /* ── Classwork & logbook (cw-*) — built on the tpl design language ── */
    .cw-head {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        padding: 14px 16px 0;
    }
    .cw-date { font-size: 12.5px; font-weight: 600; color: var(--tpl-text-3); white-space: nowrap; }
    .cw-date i { margin-right: 5px; color: var(--tpl-text-muted); }

    .cw-body { padding: 12px 16px 16px; }
    .cw-topic { font-size: 1.15rem; font-weight: 700; color: var(--tpl-text); margin: 0 0 4px; }
    .cw-teacher { font-size: 13px; color: var(--tpl-text-3); margin: 0 0 12px; }
    .cw-teacher strong { color: var(--tpl-text-2); }

    .cw-content {
        background: var(--tpl-bg-soft);
        border: 1px solid var(--tpl-border);
        border-radius: var(--tpl-radius-sm);
        padding: 14px 16px;
        font-size: 13.5px;
        line-height: 1.6;
        color: var(--tpl-text-2);
    }
    .cw-content > :last-child { margin-bottom: 0; }

    .cw-attach { margin-top: 14px; }
    .cw-attach-label {
        display: block;
        font-size: 11px;
        font-weight: 600;
        letter-spacing: .4px;
        text-transform: uppercase;
        color: var(--tpl-text-muted);
        margin-bottom: 7px;
    }
    .cw-attach-list { display: flex; flex-wrap: wrap; gap: 8px; }
</style>
@stop

@section('content')
{{-- Filters --}}
<div class="tpl-card no-hover tpl-filter mb-3">
    <div class="tpl-card-body">
        <form action="{{ route('parent.study-center.classwork') }}" method="GET" class="form-row align-items-end">
            <div class="col-md-4 mb-2 mb-md-0">
                <label for="date">Date</label>
                <input type="date" name="date" id="date" class="form-control" value="{{ request('date') }}">
            </div>
            <div class="col-md-4 mb-2 mb-md-0">
                <label for="subject_id">@term('subject')</label>
                <select name="subject_id" id="subject_id" class="form-control">
                    <option value="">All @terms('subject')</option>
                    @foreach($subjects as $subject)
                        <option value="{{ $subject->id }}" @selected(request('subject_id') == $subject->id)>{{ $subject->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4">
                <button type="submit" class="btn tpl-btn-primary btn-block">
                    <i class="fas fa-filter mr-2"></i> Filter
                </button>
            </div>
        </form>
    </div>
</div>

{{-- Entries --}}
@forelse($classworks as $classwork)
    @php
        [$typeTone, $typeIcon] = match ($classwork->type) {
            'logbook' => ['is-green', 'fa-clipboard-list'],
            'notes' => ['is-amber', 'fa-sticky-note'],
            default => ['is-blue', 'fa-book-open'],
        };
    @endphp

    <div class="tpl-card no-hover mb-3" x-data>
        <div class="cw-head">
            <div class="tpl-card-chips">
                <span class="tpl-chip {{ $typeTone }}"><i class="fas {{ $typeIcon }} mr-1"></i> {{ ucfirst($classwork->type) }}</span>
                @if($classwork->subject)
                    <span class="tpl-chip is-muted">{{ $classwork->subject->name }}</span>
                @endif
            </div>
            <span class="cw-date"><i class="far fa-calendar-alt"></i>{{ $classwork->date->format('D, d M Y') }}</span>
        </div>

        <div class="cw-body">
            <h3 class="cw-topic">{{ $classwork->topic }}</h3>
            <p class="cw-teacher">Taught by <strong>{{ $classwork->staff->user->name ?? 'Unknown Teacher' }}</strong></p>

            @if($classwork->content)
                <div class="cw-content">{!! $classwork->content !!}</div>
            @endif

            @if(is_array($classwork->attachments) && count($classwork->attachments) > 0)
                @php
                    $docViewerPayload = collect($classwork->attachments)->map(function ($path, $index) {
                        $ext = pathinfo($path, PATHINFO_EXTENSION);
                        return [
                            'name' => 'Attachment ' . ($index + 1) . '.' . $ext,
                            'url' => \App\Support\Media::url($path),
                            'ext' => $ext,
                        ];
                    })->toJson();
                @endphp
                <div class="cw-attach">
                    <span class="cw-attach-label"><i class="fas fa-paperclip mr-1"></i> Attachments</span>
                    <div class="cw-attach-list">
                        @foreach($classwork->attachments as $index => $attachment)
                            <button type="button" class="btn tpl-btn-ghost"
                                    @click="$dispatch('open-document-viewer', { documents: {{ $docViewerPayload }}, index: {{ $index }} })">
                                <i class="fas fa-eye mr-1"></i> Attachment {{ $index + 1 }}
                            </button>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>
    </div>
@empty
    <div class="tpl-card no-hover">
        <div class="tpl-empty">
            <div class="tpl-empty-ico"><i class="fas fa-folder-open"></i></div>
            <div class="tpl-empty-title">No entries found</div>
            <div class="tpl-empty-sub">There are no classwork or logbook entries for the selected filters.</div>
        </div>
    </div>
@endforelse

@if($classworks->hasPages())
    <div class="d-flex justify-content-center mt-3 mb-4">
        {{ $classworks->appends(request()->query())->links() }}
    </div>
@endif

<x-document-viewer />
@stop
