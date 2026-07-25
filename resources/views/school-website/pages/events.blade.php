@extends('school-website.layouts.base')

@section('page_title', 'Events & Calendar')

@section('template_styles')
<style>
    .page-header { background: var(--sw-primary); color: white; padding: 40px 0; text-align: center; }
    .nav-back { display: inline-flex; align-items: center; text-decoration: none; color: rgba(255,255,255,0.8); margin-bottom: 15px; }
    .nav-back:hover { color: white; }
    .event-card { transition: transform 0.2s; height: 100%; border-radius: 12px; }
    .event-card:hover { transform: translateY(-5px); box-shadow: 0 10px 20px rgba(0,0,0,0.1); }
    .event-date-box { 
        background: rgba(var(--sw-primary-rgb, 26,86,219), 0.1); 
        color: var(--sw-primary); 
        border-radius: 10px; 
        padding: 10px; 
        text-align: center; 
        min-width: 80px; 
    }
    .event-date-box .day { font-size: 1.8rem; font-weight: 800; line-height: 1; }
    .event-date-box .month { font-size: 0.85rem; font-weight: 600; text-transform: uppercase; }
</style>
@endsection

@section('content')
<div class="page-header">
    <div class="container">
        <a href="{{ url('/') }}" class="nav-back"><i class="fas fa-arrow-left me-2"></i> Back to Home</a>
        <h1 class="fw-bold mb-0">Upcoming Events</h1>
        <p class="text-white-50 mt-2">Discover what's happening at {{ $school->name }}</p>
    </div>
</div>

<div class="container py-5">
    <div class="row g-4">
        @forelse($events as $event)
        <div class="col-md-6 col-lg-4">
            <div class="card event-card border-0 shadow-sm">
                <div class="card-body p-4 d-flex gap-3">
                    <div class="event-date-box">
                        <div class="day">{{ \Carbon\Carbon::parse($event->start_date)->format('d') }}</div>
                        <div class="month">{{ \Carbon\Carbon::parse($event->start_date)->format('M') }}</div>
                    </div>
                    <div>
                        <h5 class="fw-bold mb-2">{{ $event->title }}</h5>
                        <div class="text-muted small mb-2">
                            <i class="fas fa-clock me-1"></i> {{ \Carbon\Carbon::parse($event->start_time)->format('h:i A') }}
                            @if($event->end_time) - {{ \Carbon\Carbon::parse($event->end_time)->format('h:i A') }} @endif
                        </div>
                        @if($event->location)
                        <div class="text-muted small mb-2">
                            <i class="fas fa-map-marker-alt me-1"></i> {{ $event->location }}
                        </div>
                        @endif
                        <p class="text-muted mb-0 small mt-2">{{ Str::limit($event->description, 80) }}</p>
                    </div>
                </div>
            </div>
        </div>
        @empty
        <div class="col-12 text-center py-5">
            <i class="fas fa-calendar-times fa-3x text-muted mb-3"></i>
            <h4 class="text-muted">No upcoming events</h4>
        </div>
        @endforelse
    </div>

    <div class="d-flex justify-content-center mt-5">
        {{ $events->links('pagination::bootstrap-5') }}
    </div>
</div>

<footer class="bg-dark text-white text-center py-4 mt-5">
    <p class="mb-0">&copy; {{ date('Y') }} {{ $school->name }}. All rights reserved.</p>
</footer>
@endsection
