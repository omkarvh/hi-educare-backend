@extends('school-website.layouts.base')

@section('page_title', 'All Circulars & Notices')

@section('template_styles')
<style>
    .page-header { background: var(--sw-primary); color: white; padding: 40px 0; text-align: center; }
    .nav-back { display: inline-flex; align-items: center; text-decoration: none; color: rgba(255,255,255,0.8); margin-bottom: 15px; }
    .nav-back:hover { color: white; }
    .notice-card { transition: transform 0.2s; height: 100%; border-radius: 12px; }
    .notice-card:hover { transform: translateY(-5px); box-shadow: 0 10px 20px rgba(0,0,0,0.1); }
</style>
@endsection

@section('content')
<div class="page-header">
    <div class="container">
        <a href="{{ url('/') }}" class="nav-back"><i class="fas fa-arrow-left me-2"></i> Back to Home</a>
        <h1 class="fw-bold mb-0">Notice Board</h1>
        <p class="text-white-50 mt-2">Latest circulars and announcements from {{ $school->name }}</p>
    </div>
</div>

<div class="container py-5">
    <div class="row g-4">
        @forelse($notices as $notice)
        <div class="col-md-6 col-lg-4">
            <div class="card notice-card border-0 shadow-sm">
                <div class="card-body p-4">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <span class="badge bg-primary bg-opacity-10 text-primary px-3 py-2 rounded-pill">
                            <i class="fas fa-calendar-alt me-1"></i> {{ \Carbon\Carbon::parse($notice->published_at)->format('d M, Y') }}
                        </span>
                        @if($notice->published_at >= now()->subDays(3))
                            <span class="badge bg-danger">NEW</span>
                        @endif
                    </div>
                    <h5 class="fw-bold mb-3">{{ $notice->title }}</h5>
                    <p class="text-muted mb-0">{{ Str::limit($notice->content, 120) }}</p>
                </div>
            </div>
        </div>
        @empty
        <div class="col-12 text-center py-5">
            <i class="fas fa-bell-slash fa-3x text-muted mb-3"></i>
            <h4 class="text-muted">No notices available</h4>
        </div>
        @endforelse
    </div>

    <div class="d-flex justify-content-center mt-5">
        {{ $notices->links('pagination::bootstrap-5') }}
    </div>
</div>

<footer class="bg-dark text-white text-center py-4 mt-5">
    <p class="mb-0">&copy; {{ date('Y') }} {{ $school->name }}. All rights reserved.</p>
</footer>
@endsection
