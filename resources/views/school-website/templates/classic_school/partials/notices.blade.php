{{-- Classic School - Notices Section --}}
<section class="sw-section sw-section-alt" id="notices">
    <div class="container">
        <div class="text-center mb-5">
            <h6 class="sw-text-primary fw-bold text-uppercase mb-2">Stay Informed</h6>
            <h2 class="sw-section-title">Latest Notices</h2>
            <p class="sw-section-subtitle">Important announcements and updates from our school</p>
        </div>

        @if($notices->count() > 0)
        <div class="row g-4">
            @foreach($notices as $notice)
            <div class="col-md-6 col-lg-4">
                <div class="sw-card h-100">
                    <div class="card-body d-flex flex-column">
                        <div class="card-date mb-2">
                            <i class="far fa-calendar-alt me-1"></i>
                            {{ $notice->published_at ? $notice->published_at->format('d M Y') : $notice->created_at->format('d M Y') }}
                        </div>
                        <h5 class="card-title">{{ $notice->title }}</h5>
                        <p class="card-text flex-grow-1">{{ Str::limit(strip_tags($notice->content), 120) }}</p>
                    </div>
                </div>
            </div>
            @endforeach
        </div>

        @if($notices->count() >= 6)
        <div class="text-center mt-4">
            <a href="{{ route('school.website.notices') }}" class="btn btn-outline-primary rounded-pill px-4">
                View All Notices <i class="fas fa-arrow-right ms-1"></i>
            </a>
        </div>
        @endif
        @else
        <div class="text-center py-5">
            <i class="far fa-bell-slash fa-3x sw-text-muted mb-3 d-block"></i>
            <p class="sw-text-muted">No notices at this time.</p>
        </div>
        @endif
    </div>
</section>
