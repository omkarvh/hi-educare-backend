{{-- Classic School - Events Section --}}
<section class="sw-section" id="events">
    <div class="container">
        <div class="text-center mb-5">
            <h6 class="sw-text-primary fw-bold text-uppercase mb-2">What's Happening</h6>
            <h2 class="sw-section-title">Upcoming Events</h2>
            <p class="sw-section-subtitle">Mark your calendars for these important dates</p>
        </div>

        @if($events->count() > 0)
        <div class="row g-4">
            @foreach($events as $event)
            <div class="col-md-6 col-lg-4">
                <div class="sw-card h-100">
                    <div class="sw-bg-primary text-white px-4 py-3">
                        <div class="d-flex align-items-center gap-3">
                            <div class="text-center" style="min-width: 50px;">
                                <div class="fs-2 fw-800 lh-1">{{ $event->start_date->format('d') }}</div>
                                <div class="small text-uppercase" style="opacity: 0.8;">{{ $event->start_date->format('M') }}</div>
                            </div>
                            <div>
                                <h6 class="mb-0 fw-bold">{{ $event->title }}</h6>
                                @if($event->type)
                                <span class="badge bg-white bg-opacity-25 small mt-1">{{ ucfirst($event->type) }}</span>
                                @endif
                            </div>
                        </div>
                    </div>
                    <div class="card-body">
                        <p class="card-text small">{{ Str::limit($event->description, 150) }}</p>
                        @if($event->end_date && $event->end_date != $event->start_date)
                        <div class="small sw-text-muted">
                            <i class="far fa-clock me-1"></i>
                            {{ $event->start_date->format('d M') }} — {{ $event->end_date->format('d M Y') }}
                        </div>
                        @endif
                    </div>
                </div>
            </div>
            @endforeach
        </div>

        @if($events->count() >= 6)
        <div class="text-center mt-4">
            <a href="{{ route('school.website.events') }}" class="btn btn-outline-primary rounded-pill px-4">
                View All Events <i class="fas fa-arrow-right ms-1"></i>
            </a>
        </div>
        @endif
        @else
        <div class="text-center py-5">
            <i class="far fa-calendar-times fa-3x sw-text-muted mb-3 d-block"></i>
            <p class="sw-text-muted">No upcoming events.</p>
        </div>
        @endif
    </div>
</section>
