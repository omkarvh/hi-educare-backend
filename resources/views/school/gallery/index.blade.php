@extends('adminlte::page')
@section('title', 'Image Gallery')

@section('content_header')
<div class="tpl-page-head d-flex flex-wrap justify-content-between align-items-center">
    <div>
        <h3 class="mb-0"><i class="fas fa-images mr-2"></i>Image Gallery</h3>
        <small class="text-muted">Photo albums for school events and activities</small>
    </div>
    <a href="{{ route('school.gallery.create') }}" class="btn tpl-btn-primary">
        <i class="fas fa-plus mr-1"></i> Create Album
    </a>
</div>
@stop

@section('content')
@include('school.partials._alerts')

@if($albums->isEmpty())
    <div class="tpl-card no-hover">
        <div class="tpl-empty">
            <div class="tpl-empty-ico"><i class="fas fa-images"></i></div>
            <div class="tpl-empty-title">No albums yet</div>
            <div class="tpl-empty-sub mb-3">
                Create your first album to start uploading photos of school events, activities, and more.
            </div>
            <a href="{{ route('school.gallery.create') }}" class="btn tpl-btn-primary">
                <i class="fas fa-plus mr-1"></i> Create First Album
            </a>
        </div>
    </div>
@else
    <div class="tpl-grid-cards">
        @foreach($albums as $album)
        <div class="tpl-card gal-card">
            {{-- Cover --}}
            <a href="{{ route('school.gallery.show', $album) }}" class="gal-cover">
                @if($album->cover_url)
                    <img src="{{ $album->cover_url }}" alt="{{ $album->title }}">
                @else
                    <div class="gal-cover-empty"><i class="fas fa-images"></i></div>
                @endif
                <span class="gal-status tpl-chip {{ $album->is_published ? 'is-green' : 'is-muted' }}">
                    <i class="fas {{ $album->is_published ? 'fa-eye' : 'fa-eye-slash' }} mr-1"></i>{{ $album->is_published ? 'Published' : 'Draft' }}
                </span>
            </a>

            <div class="tpl-card-body gal-body">
                <a href="{{ route('school.gallery.show', $album) }}" class="gal-title">{{ $album->title }}</a>
                @if($album->description)
                    <p class="gal-desc">{{ Str::limit($album->description, 80) }}</p>
                @endif
                <div class="gal-meta">
                    <span><i class="fas fa-image mr-1"></i>{{ $album->images_count }} {{ Str::plural('image', $album->images_count) }}</span>
                    @if(!empty($album->social_posted_to['facebook']))
                        <span class="tpl-chip is-blue" title="Posted to Facebook"><i class="fab fa-facebook-f"></i></span>
                    @endif
                    @if(!empty($album->social_posted_to['instagram']))
                        <span class="tpl-chip is-violet" title="Posted to Instagram"><i class="fab fa-instagram"></i></span>
                    @endif
                </div>
            </div>

            <div class="tpl-card-foot justify-content-between">
                <small class="text-muted">{{ $album->created_at->diffForHumans() }}</small>
                <div class="text-nowrap">
                    <a href="{{ route('school.gallery.show', $album) }}" class="tpl-icon-btn" title="View album">
                        <i class="fas fa-eye"></i>
                    </a>
                    <a href="{{ route('school.gallery.edit', $album) }}" class="tpl-icon-btn" title="Edit album">
                        <i class="fas fa-pen"></i>
                    </a>
                    <form action="{{ route('school.gallery.destroy', $album) }}" method="POST" class="d-inline m-0"
                          onsubmit="return confirm('Delete this album and ALL its images permanently?');">
                        @csrf @method('DELETE')
                        <button type="submit" class="tpl-icon-btn is-danger" title="Delete album">
                            <i class="fas fa-trash"></i>
                        </button>
                    </form>
                </div>
            </div>
        </div>
        @endforeach
    </div>
@endif
@stop

@section('css')
<style>
    .gal-card { display: flex; flex-direction: column; }

    .gal-cover {
        position: relative;
        display: block;
        height: 200px;
        overflow: hidden;
        background: var(--tpl-bg-soft);
    }
    .gal-cover img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        transition: transform .3s ease;
    }
    .gal-card:hover .gal-cover img { transform: scale(1.05); }
    .gal-cover-empty {
        display: flex;
        align-items: center;
        justify-content: center;
        height: 100%;
        font-size: 42px;
        color: var(--tpl-border-strong);
    }
    /* Status rides on the cover so the body stays about the album itself. */
    .gal-status {
        position: absolute;
        top: 10px;
        right: 10px;
        box-shadow: 0 1px 4px rgba(17, 24, 39, .18);
    }

    .gal-body { flex: 1 1 auto; }
    /* Deliberately not .card-title — AdminLTE styles that inline-block, which ran
       the title and description together. */
    .gal-title {
        display: block;
        font-weight: 700;
        font-size: 1rem;
        color: var(--tpl-text);
        margin-bottom: 4px;
    }
    .gal-title:hover { color: var(--tpl-primary); text-decoration: none; }
    .gal-desc { font-size: 12.5px; color: var(--tpl-text-3); margin-bottom: 8px; }
    .gal-meta {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 6px;
        font-size: 12px;
        color: var(--tpl-text-3);
    }
    .gal-meta > span:first-child { margin-right: auto; }
</style>
@stop
