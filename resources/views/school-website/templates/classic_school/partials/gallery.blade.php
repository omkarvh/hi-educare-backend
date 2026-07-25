{{-- Classic School - Gallery Section --}}
<section class="sw-section sw-section-alt" id="gallery">
    <div class="container">
        <div class="text-center mb-5">
            <h6 class="sw-text-primary fw-bold text-uppercase mb-2">Our Moments</h6>
            <h2 class="sw-section-title">Photo Gallery</h2>
            <p class="sw-section-subtitle">Capturing memories and milestones of our school community</p>
        </div>

        @if($albums->count() > 0)
        <div class="row g-4">
            @foreach($albums as $album)
            <div class="col-6 col-md-4 col-lg-3">
                <a href="{{ route('school.website.gallery.album', $album->id) }}" class="text-decoration-none">
                    <div class="sw-gallery-img mb-2">
                        @if($album->cover_url)
                            <img src="{{ $album->cover_url }}" alt="{{ $album->title }}" loading="lazy">
                        @else
                            <div class="d-flex align-items-center justify-content-center h-100" style="background: var(--sw-section-alt);">
                                <i class="fas fa-images fa-3x sw-text-muted"></i>
                            </div>
                        @endif
                    </div>
                    <h6 class="fw-bold mb-1" style="color: var(--sw-text-color);">{{ $album->title }}</h6>
                    <small class="sw-text-muted">{{ $album->images_count ?? $album->images->count() }} Photos</small>
                </a>
            </div>
            @endforeach
        </div>

        @if($albums->count() >= 8)
        <div class="text-center mt-4">
            <a href="{{ route('school.website.gallery') }}" class="btn btn-outline-primary rounded-pill px-4">
                View Full Gallery <i class="fas fa-arrow-right ms-1"></i>
            </a>
        </div>
        @endif
        @else
        <div class="text-center py-5">
            <i class="far fa-images fa-3x sw-text-muted mb-3 d-block"></i>
            <p class="sw-text-muted">Gallery coming soon.</p>
        </div>
        @endif
    </div>
</section>
