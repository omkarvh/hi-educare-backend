{{-- Classic School Template - Main Layout --}}
@extends('school-website.layouts.base')

@section('page_title', 'Home')

@section('template_styles')
<style>
    /* ============ NAVBAR ============ */
    .sw-navbar {
        background: var(--sw-card-bg);
        box-shadow: 0 2px 20px rgba(0,0,0,.06);
        padding: 0.8rem 0;
        transition: all 0.3s ease;
    }
    .sw-navbar.scrolled {
        box-shadow: 0 4px 30px rgba(0,0,0,.1);
    }
    .sw-navbar .navbar-brand {
        font-weight: 800;
        font-size: 1.4rem;
        color: var(--sw-primary);
        display: flex;
        align-items: center;
        gap: 0.6rem;
    }
    .sw-navbar .navbar-brand img {
        height: 45px;
        width: auto;
        object-fit: contain;
    }
    .sw-navbar .nav-link {
        font-weight: 500;
        color: var(--sw-text-color);
        padding: 0.5rem 1rem;
        transition: color 0.2s;
    }
    .sw-navbar .nav-link:hover,
    .sw-navbar .nav-link.active {
        color: var(--sw-primary);
    }

    /* ============ HERO ============ */
    .sw-hero {
        position: relative;
        min-height: 540px;
        display: flex;
        align-items: center;
        background: linear-gradient(135deg, var(--sw-primary), var(--sw-secondary));
        overflow: hidden;
    }
    .sw-hero::before {
        content: '';
        position: absolute;
        inset: 0;
        background: url('{{ $config->hero_image ? asset("storage/" . $config->hero_image) : "" }}') center/cover no-repeat;
        opacity: 0.15;
    }
    .sw-hero-content {
        position: relative;
        z-index: 2;
    }
    .sw-hero h1 {
        font-size: 3rem;
        font-weight: 800;
        color: #fff;
        line-height: 1.2;
        margin-bottom: 1.2rem;
    }
    .sw-hero p {
        font-size: 1.15rem;
        color: rgba(255,255,255,0.85);
        max-width: 600px;
    }

    /* ============ SECTION STYLING ============ */
    .sw-section {
        padding: 80px 0;
    }
    .sw-section-title {
        font-size: 2rem;
        font-weight: 800;
        margin-bottom: 0.5rem;
        color: var(--sw-text-color);
    }
    .sw-section-subtitle {
        color: var(--sw-text-muted);
        font-size: 1.05rem;
        margin-bottom: 2.5rem;
    }

    /* ============ CARDS ============ */
    .sw-card {
        background: var(--sw-card-bg);
        border: 1px solid rgba(0,0,0,.06);
        border-radius: 16px;
        overflow: hidden;
        transition: transform 0.3s, box-shadow 0.3s;
        height: 100%;
    }
    .sw-card:hover {
        transform: translateY(-6px);
        box-shadow: 0 12px 40px rgba(0,0,0,.08);
    }
    .sw-card .card-body {
        padding: 1.5rem;
    }
    .sw-card .card-title {
        font-weight: 700;
        font-size: 1.1rem;
        margin-bottom: 0.5rem;
    }
    .sw-card .card-text {
        color: var(--sw-text-muted);
        font-size: 0.92rem;
        line-height: 1.6;
    }
    .sw-card .card-date {
        font-size: 0.8rem;
        color: var(--sw-primary);
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }

    /* ============ GALLERY ============ */
    .sw-gallery-img {
        border-radius: 12px;
        overflow: hidden;
        aspect-ratio: 4/3;
        cursor: pointer;
    }
    .sw-gallery-img img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        transition: transform 0.5s;
    }
    .sw-gallery-img:hover img {
        transform: scale(1.08);
    }

    /* ============ CONTACT ============ */
    .sw-contact-icon {
        width: 50px;
        height: 50px;
        border-radius: 12px;
        background: rgba(var(--sw-primary-rgb, 26,86,219), 0.1);
        display: flex;
        align-items: center;
        justify-content: center;
        color: var(--sw-primary);
        font-size: 1.2rem;
        flex-shrink: 0;
    }

    /* ============ FOOTER ============ */
    .sw-footer {
        background: var(--sw-secondary);
        color: rgba(255,255,255,0.8);
        padding: 60px 0 30px;
    }
    .sw-footer h6 {
        color: #fff;
        font-weight: 700;
        margin-bottom: 1rem;
    }
    .sw-footer a {
        color: rgba(255,255,255,0.7);
        text-decoration: none;
        transition: color 0.2s;
    }
    .sw-footer a:hover {
        color: #fff;
    }
    .sw-footer-bottom {
        border-top: 1px solid rgba(255,255,255,0.15);
        padding-top: 1.5rem;
        margin-top: 2rem;
    }

    /* ============ STATS ============ */
    .sw-stat-card {
        text-align: center;
        padding: 2rem 1rem;
    }
    .sw-stat-number {
        font-size: 2.5rem;
        font-weight: 800;
        color: var(--sw-primary);
    }
    .sw-stat-label {
        color: var(--sw-text-muted);
        font-weight: 500;
        font-size: 0.95rem;
    }

    /* ============ ABOUT ============ */
    .sw-about-content {
        font-size: 1.05rem;
        line-height: 1.8;
        color: var(--sw-text-muted);
    }
</style>
@endsection

@section('content')
    {{-- Navigation --}}
    <nav class="navbar navbar-expand-lg sw-navbar sticky-top" id="sw-navbar">
        <div class="container">
            <a class="navbar-brand" href="{{ url('/') }}">
                @if($school->logo)
                    <img src="{{ \App\Support\Media::url($school->logo) }}" alt="{{ $school->name }}">
                @else
                    <i class="fas fa-graduation-cap"></i>
                @endif
                <span>{{ $school->short_name ?? $school->name }}</span>
            </a>
            <button class="navbar-toggler border-0 shadow-none" type="button" data-bs-toggle="collapse" data-bs-target="#swNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="swNav">
                <ul class="navbar-nav ms-auto align-items-center gap-1">
                    @foreach($sections as $sec)
                        @if($sec !== 'hero')
                        <li class="nav-item">
                            <a class="nav-link" href="#{{ $sec }}">{{ ucfirst($sec) }}</a>
                        </li>
                        @endif
                    @endforeach
                    <li class="nav-item ms-2">
                        <a href="{{ route('login') }}" class="btn btn-sw-primary rounded-pill px-4 py-2">
                            <i class="fas fa-sign-in-alt me-1"></i> Login
                        </a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    {{-- Render sections in order --}}
    @foreach($sections as $section)
        @switch($section)
            @case('hero')
                @include('school-website.templates.classic_school.partials.hero')
                @break
            @case('about')
                @include('school-website.templates.classic_school.partials.about')
                @break
            @case('stats')
                @include('school-website.templates.classic_school.partials.stats')
                @break
            @case('notices')
                @include('school-website.templates.classic_school.partials.notices')
                @break
            @case('events')
                @include('school-website.templates.classic_school.partials.events')
                @break
            @case('gallery')
                @include('school-website.templates.classic_school.partials.gallery')
                @break
            @case('contact')
                @include('school-website.templates.classic_school.partials.contact')
                @break
        @endswitch
    @endforeach

    {{-- Footer --}}
    @include('school-website.templates.classic_school.partials.footer')
@endsection

@section('template_scripts')
<script>
    // Sticky navbar shadow
    window.addEventListener('scroll', () => {
        document.getElementById('sw-navbar')?.classList.toggle('scrolled', window.scrollY > 50);
    });

    // Smooth scroll for anchor links
    document.querySelectorAll('a[href^="#"]').forEach(anchor => {
        anchor.addEventListener('click', function(e) {
            e.preventDefault();
            const target = document.querySelector(this.getAttribute('href'));
            if (target) {
                target.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
        });
    });
</script>
@endsection
