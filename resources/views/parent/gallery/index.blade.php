@extends('adminlte::page')

@section('title', 'Image Gallery')

@section('content_header')
<div class="d-flex align-items-center tpl-page-head">
    <a href="{{ route('parent.dashboard') }}" class="btn btn-link text-dark p-0 mr-3 d-md-none">
        <i class="fas fa-chevron-left fa-lg"></i>
    </a>
    <h1 class="m-0">Image Gallery</h1>
</div>
@stop

@section('css')
<style>
    /* ── Gallery album cards (ga-*) — built on tpl-card / tpl-grid-cards ── */
    .ga-grid { grid-template-columns: repeat(auto-fill, minmax(min(100%, 300px), 1fr)); }

    .ga-link { display: block; color: inherit; }
    .ga-link:hover, .ga-link:focus { text-decoration: none; color: inherit; }
    .ga-card { height: 100%; display: flex; flex-direction: column; }
    .ga-link:focus-visible .ga-card {
        border-color: var(--tpl-primary);
        box-shadow: 0 0 0 3px var(--tpl-primary-focus);
    }

    .ga-cover {
        position: relative;
        height: 190px;
        background: var(--tpl-primary-soft);
    }
    .ga-cover img { width: 100%; height: 100%; object-fit: cover; display: block; }
    .ga-cover-fallback {
        height: 100%;
        display: flex;
        align-items: center;
        justify-content: center;
        background: var(--tpl-grad);
        color: rgba(255, 255, 255, .65);
        font-size: 2.5rem;
    }
    .ga-count {
        position: absolute;
        top: 12px;
        right: 12px;
        background: rgba(255, 255, 255, .94);
        color: var(--tpl-text);
        padding: 4px 11px;
        border-radius: 999px;
        font-size: 12px;
        font-weight: 700;
        box-shadow: 0 2px 6px rgba(17, 24, 39, .18);
    }
    .ga-count i { color: var(--tpl-text-3); margin-right: 4px; }

    .ga-body {
        padding: 14px 16px;
        flex: 1 1 auto;
        display: flex;
        flex-direction: column;
    }
    .ga-title {
        font-size: 15px;
        font-weight: 700;
        color: var(--tpl-text);
        margin: 0 0 6px;
        line-height: 1.4;
    }
    .ga-desc {
        color: var(--tpl-text-3);
        font-size: 13px;
        line-height: 1.5;
        margin: 0 0 12px;
        flex: 1 1 auto;
    }
    .ga-foot {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 10px;
        margin-top: auto;
        padding-top: 12px;
        border-top: 1px solid var(--tpl-line);
        font-size: 12.5px;
        color: var(--tpl-text-muted);
    }
    .ga-foot i { margin-right: 4px; }
    .ga-cta { color: var(--tpl-primary); font-weight: 600; white-space: nowrap; }
    .ga-cta i { margin: 0 0 0 4px; transition: transform .15s ease; }
    .ga-link:hover .ga-cta i { transform: translateX(3px); }
</style>
@stop

@section('content')
@if($albums->isEmpty())
    <div class="tpl-card no-hover">
        <div class="tpl-empty">
            <div class="tpl-empty-ico"><i class="fas fa-photo-video"></i></div>
            <div class="tpl-empty-title">No photo albums yet</div>
            <div class="tpl-empty-sub">The school hasn't published any photo galleries recently. Check back later.</div>
        </div>
    </div>
@else
<div class="tpl-grid-cards ga-grid">
    @foreach($albums as $album)
    <a href="{{ route('parent.gallery.show', $album->id) }}" class="ga-link">
        <div class="tpl-card ga-card">
            <div class="ga-cover">
                @if($album->cover_url)
                    <img src="{{ $album->cover_url }}" alt="{{ $album->title }}">
                @else
                    <div class="ga-cover-fallback"><i class="fas fa-images"></i></div>
                @endif
                <span class="ga-count"><i class="fas fa-camera"></i>{{ $album->images_count }}</span>
            </div>

            <div class="ga-body">
                <h3 class="ga-title">{{ $album->title }}</h3>
                @if($album->description)
                    <p class="ga-desc">{{ Str::limit($album->description, 100) }}</p>
                @endif

                <div class="ga-foot">
                    <span><i class="far fa-calendar-alt"></i>{{ $album->created_at->format('M d, Y') }}</span>
                    <span class="ga-cta">View Gallery <i class="fas fa-arrow-right"></i></span>
                </div>
            </div>
        </div>
    </a>
    @endforeach
</div>
@endif
@stop
