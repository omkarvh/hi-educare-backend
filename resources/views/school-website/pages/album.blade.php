@extends('school-website.layouts.base')

@section('page_title', $album->title)

@section('template_styles')
<link href="{{ asset('local-cdn-cache/cdn-jsdelivr-net-glightbox.min.css') }}" rel="stylesheet">
<style>
    .page-header { background: var(--sw-primary); color: white; padding: 40px 0; text-align: center; }
    .nav-back { display: inline-flex; align-items: center; text-decoration: none; color: rgba(255,255,255,0.8); margin-bottom: 15px; }
    .nav-back:hover { color: white; }
    .gallery-img { transition: transform 0.3s; border-radius: 8px; width: 100%; height: 200px; object-fit: cover; cursor: pointer; }
    .gallery-img:hover { transform: scale(1.03); box-shadow: 0 10px 20px rgba(0,0,0,0.15); }
</style>
@endsection

@section('content')
<div class="page-header">
    <div class="container">
        <a href="{{ route('school.website.gallery') }}" class="nav-back"><i class="fas fa-arrow-left me-2"></i> Back to Albums</a>
        <h1 class="fw-bold mb-0">{{ $album->title }}</h1>
        <p class="text-white-50 mt-2"><i class="fas fa-camera me-1"></i> {{ $album->images->count() }} Photos &bull; {{ \Carbon\Carbon::parse($album->created_at)->format('d M, Y') }}</p>
    </div>
</div>

<div class="container py-5">
    @if($album->description)
    <div class="row justify-content-center mb-5">
        <div class="col-lg-8 text-center">
            <p class="lead text-muted">{{ $album->description }}</p>
        </div>
    </div>
    @endif

    <div class="row g-4">
        @forelse($album->images as $image)
        <div class="col-sm-6 col-md-4 col-lg-3">
            <a href="{{ $image->url }}" class="glightbox" data-gallery="album-{{ $album->id }}" data-description="{{ $image->caption }}">
                <img src="{{ $image->thumb_url }}" class="gallery-img shadow-sm" alt="{{ $image->caption ?: $album->title }}">
            </a>
            @if($image->caption)
            <div class="text-center mt-2 small text-muted">{{ $image->caption }}</div>
            @endif
        </div>
        @empty
        <div class="col-12 text-center py-5">
            <i class="fas fa-images fa-3x text-muted mb-3"></i>
            <h4 class="text-muted">No photos in this album yet</h4>
        </div>
        @endforelse
    </div>
</div>

<footer class="bg-dark text-white text-center py-4 mt-auto">
    <p class="mb-0">&copy; {{ date('Y') }} {{ $school->name }}. All rights reserved.</p>
</footer>
@endsection

@section('template_scripts')
<script src="{{ asset('local-cdn-cache/cdn-jsdelivr-net-glightbox.min.js') }}"></script>
<script>
    document.addEventListener("DOMContentLoaded", () => {
        const lightbox = GLightbox({
            selector: '.glightbox',
            touchNavigation: true,
            loop: true,
            zoomable: true
        });
    });
</script>
@endsection
