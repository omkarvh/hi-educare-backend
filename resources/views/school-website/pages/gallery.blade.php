@extends('school-website.layouts.base')

@section('page_title', 'Photo Gallery')

@section('template_styles')
<style>
    .page-header { background: var(--sw-primary); color: white; padding: 40px 0; text-align: center; }
    .nav-back { display: inline-flex; align-items: center; text-decoration: none; color: rgba(255,255,255,0.8); margin-bottom: 15px; }
    .nav-back:hover { color: white; }
    .album-card { transition: transform 0.2s; height: 100%; border-radius: 12px; overflow: hidden; }
    .album-card:hover { transform: translateY(-5px); box-shadow: 0 10px 20px rgba(0,0,0,0.1); }
    .album-cover { height: 200px; width: 100%; object-fit: cover; }
    .album-count { position: absolute; top: 15px; right: 15px; background: rgba(0,0,0,0.6); color: white; padding: 4px 10px; border-radius: 20px; font-size: 0.8rem; font-weight: bold; backdrop-filter: blur(4px); }
</style>
@endsection

@section('content')
<div class="page-header">
    <div class="container">
        <a href="{{ url('/') }}" class="nav-back"><i class="fas fa-arrow-left me-2"></i> Back to Home</a>
        <h1 class="fw-bold mb-0">Photo Gallery</h1>
        <p class="text-white-50 mt-2">Memories and events at {{ $school->name }}</p>
    </div>
</div>

<div class="container py-5">
    <div class="row g-4">
        @forelse($albums as $album)
        <div class="col-md-6 col-lg-4">
            <a href="{{ route('school.website.gallery.album', $album) }}" class="text-decoration-none">
                <div class="card album-card border-0 shadow-sm position-relative">
                    @if($album->images->count() > 0)
                        <img src="{{ $album->cover_url }}" class="album-cover" alt="{{ $album->title }}">
                    @else
                        <div class="album-cover bg-light d-flex align-items-center justify-content-center">
                            <i class="fas fa-images fa-3x text-muted opacity-25"></i>
                        </div>
                    @endif
                    <div class="album-count"><i class="fas fa-camera me-1"></i> {{ $album->images->count() }} Photos</div>
                    <div class="card-body p-4">
                        <h5 class="fw-bold text-dark mb-1">{{ $album->title }}</h5>
                        <p class="text-muted small mb-0">{{ \Carbon\Carbon::parse($album->created_at)->format('d M, Y') }}</p>
                    </div>
                </div>
            </a>
        </div>
        @empty
        <div class="col-12 text-center py-5">
            <i class="fas fa-images fa-3x text-muted mb-3"></i>
            <h4 class="text-muted">No photo albums available</h4>
        </div>
        @endforelse
    </div>

    <div class="d-flex justify-content-center mt-5">
        {{ $albums->links('pagination::bootstrap-5') }}
    </div>
</div>

<footer class="bg-dark text-white text-center py-4 mt-5">
    <p class="mb-0">&copy; {{ date('Y') }} {{ $school->name }}. All rights reserved.</p>
</footer>
@endsection
