@extends('adminlte::page')

@section('title', $album->title)

@section('content_header')
    <div class="d-flex align-items-center">
        <a href="{{ route('parent.gallery.index') }}" class="btn btn-link text-dark p-0 mr-3">
            <i class="fas fa-chevron-left fa-lg"></i>
        </a>
        <div>
            <h1 class="m-0 font-weight-bold">{{ $album->title }}</h1>
            <small class="text-muted"><i class="far fa-calendar-alt mr-1"></i> {{ $album->created_at->format('F d, Y') }} &bull; {{ $album->images->count() }} Photos</small>
        </div>
    </div>
@stop

@section('css')
<link rel="stylesheet" href="{{ asset('local-cdn-cache/cdn-jsdelivr-net-ekko-lightbox.css') }}">
<style>
    body { background-color: #f8fafc; }
    
    .album-header-card {
        background: #fff;
        border-radius: 16px;
        padding: 24px;
        box-shadow: 0 4px 15px rgba(0,0,0,0.05);
        margin-bottom: 30px;
    }
    .album-description {
        font-size: 1rem;
        line-height: 1.6;
        color: #475569;
        margin-bottom: 0;
    }
    
    .gallery-image-card {
        border-radius: 12px;
        overflow: hidden;
        box-shadow: 0 4px 10px rgba(0,0,0,0.05);
        transition: transform 0.2s ease, box-shadow 0.2s ease;
        background: #fff;
        margin-bottom: 24px;
    }
    .gallery-image-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 10px 20px rgba(0,0,0,0.1);
    }
    .gallery-image-link {
        display: block;
        height: 250px;
        overflow: hidden;
        background: #e2e8f0;
        position: relative;
    }
    .gallery-image-link img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        transition: transform 0.4s ease;
    }
    .gallery-image-card:hover .gallery-image-link img {
        transform: scale(1.05);
    }
    .gallery-caption {
        padding: 12px 15px;
        font-size: 0.9rem;
        color: #334155;
        font-weight: 500;
        border-top: 1px solid #f1f5f9;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    
    .ekko-lightbox .modal-dialog {
        max-width: 90vw;
    }
</style>
@stop

@section('content')
<div class="row">
    @if($album->description)
    <div class="col-12">
        <div class="album-header-card">
            <p class="album-description">{{ $album->description }}</p>
        </div>
    </div>
    @endif
    
    <div class="col-12">
        <div class="row">
            @forelse($album->images as $image)
            <div class="col-6 col-md-4 col-lg-3">
                <div class="gallery-image-card">
                    <a href="{{ $image->url }}" data-toggle="lightbox" data-gallery="album-gallery" data-title="{{ $image->caption ?? $album->title }}" class="gallery-image-link">
                        <img src="{{ $image->url }}" alt="{{ $image->caption ?? 'Gallery Image' }}" loading="lazy">
                    </a>
                    @if($image->caption)
                    <div class="gallery-caption" title="{{ $image->caption }}">
                        {{ $image->caption }}
                    </div>
                    @endif
                </div>
            </div>
            @empty
            <div class="col-12">
                <div class="text-center py-5 bg-white rounded-lg shadow-sm" style="border-radius: 16px;">
                    <i class="fas fa-camera-retro fa-4x text-muted mb-3 opacity-50"></i>
                    <h5 class="text-muted font-weight-bold">No Photos Found</h5>
                    <p class="text-muted">There are no photos in this album yet.</p>
                </div>
            </div>
            @endforelse
        </div>
    </div>
</div>
@stop

@section('js')
<script src="{{ asset('local-cdn-cache/cdn-jsdelivr-net-ekko-lightbox.min.js') }}"></script>
<script>
    $(function () {
        // Initialize Lightbox
        $(document).on('click', '[data-toggle="lightbox"]', function (e) {
            e.preventDefault();
            $(this).ekkoLightbox({
                alwaysShowClose: true,
                showArrows: true,
            });
        });
    });
</script>
@stop
