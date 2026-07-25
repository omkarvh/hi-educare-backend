{{-- Modern Academy Template - Main Layout --}}
@extends('school-website.layouts.base')

@section('page_title', 'Home')

@section('template_styles')
<style>
    /* ============ MODERN ACADEMY THEME ============ */
    .ma-navbar {
        background: rgba(255,255,255,0.92);
        backdrop-filter: blur(20px);
        -webkit-backdrop-filter: blur(20px);
        border-bottom: 1px solid rgba(0,0,0,.04);
        padding: 0.6rem 0;
        transition: all 0.3s;
    }
    .ma-navbar.scrolled { box-shadow: 0 8px 40px rgba(0,0,0,.06); }
    .ma-navbar .navbar-brand {
        font-weight: 800; font-size: 1.3rem;
        color: var(--sw-primary);
        display: flex; align-items: center; gap: 0.5rem;
    }
    .ma-navbar .navbar-brand img { height: 42px; width: auto; object-fit: contain; }
    .ma-navbar .nav-link { font-weight: 500; color: #334155; padding: 0.5rem 0.8rem; transition: color 0.2s; font-size: 0.95rem; }
    .ma-navbar .nav-link:hover { color: var(--sw-primary); }

    /* ============ HERO ============ */
    .ma-hero {
        position: relative;
        min-height: 600px;
        display: flex;
        align-items: center;
        background: linear-gradient(160deg, var(--sw-primary) 0%, var(--sw-secondary) 100%);
        overflow: hidden;
    }
    .ma-hero::after {
        content: '';
        position: absolute;
        bottom: -2px; left: 0; right: 0;
        height: 100px;
        background: var(--sw-bg-mode);
        clip-path: ellipse(60% 100% at 50% 100%);
    }
    .ma-hero-bg {
        position: absolute; inset: 0;
        background: url('{{ $config->hero_image ? asset("storage/" . $config->hero_image) : "" }}') center/cover;
        opacity: 0.12;
    }
    .ma-hero h1 { font-size: 3.2rem; font-weight: 800; color: #fff; line-height: 1.15; }
    .ma-hero p { font-size: 1.15rem; color: rgba(255,255,255,0.85); }
    .ma-hero .badge-glow {
        background: rgba(255,255,255,0.18);
        color: #fff;
        padding: 0.5rem 1.2rem;
        border-radius: 50px;
        font-size: 0.85rem;
        font-weight: 600;
        display: inline-flex;
        align-items: center; gap: 0.5rem;
    }

    /* ============ SECTIONS ============ */
    .ma-section { padding: 80px 0; }
    .ma-section-title { font-size: 2rem; font-weight: 800; }
    .ma-section-sub { color: var(--sw-text-muted); font-size: 1.05rem; margin-bottom: 2.5rem; }

    /* ============ GRADIENT CARD ============ */
    .ma-gcard {
        background: var(--sw-card-bg);
        border-radius: 20px;
        border: 1px solid rgba(0,0,0,.04);
        overflow: hidden;
        transition: all 0.4s cubic-bezier(.25,.8,.25,1);
        height: 100%;
    }
    .ma-gcard:hover { transform: translateY(-8px); box-shadow: 0 20px 60px rgba(0,0,0,.07); }
    .ma-gcard .gcard-accent {
        height: 4px;
        background: linear-gradient(90deg, var(--sw-primary), var(--sw-accent));
    }
    .ma-gcard .gcard-body { padding: 1.8rem; }
    .ma-gcard .gcard-icon {
        width: 48px; height: 48px; border-radius: 14px;
        background: linear-gradient(135deg, var(--sw-primary), var(--sw-secondary));
        display: flex; align-items: center; justify-content: center;
        color: #fff; font-size: 1.2rem; margin-bottom: 1rem;
    }
    .ma-gcard h5 { font-weight: 700; font-size: 1.1rem; margin-bottom: 0.5rem; }
    .ma-gcard p { color: var(--sw-text-muted); font-size: 0.9rem; line-height: 1.6; }
    .ma-gcard .gcard-date {
        font-size: 0.78rem; color: var(--sw-primary); font-weight: 700; text-transform: uppercase; letter-spacing: 0.8px;
    }

    /* ============ STAT STRIP ============ */
    .ma-stats-strip {
        background: linear-gradient(135deg, var(--sw-primary), var(--sw-secondary));
        padding: 50px 0;
        color: #fff;
    }
    .ma-stat { text-align: center; }
    .ma-stat-num { font-size: 2.8rem; font-weight: 800; }
    .ma-stat-label { opacity: 0.8; font-size: 0.95rem; }

    /* ============ GALLERY MASONRY ============ */
    .ma-gallery-item {
        border-radius: 16px;
        overflow: hidden;
        position: relative;
        cursor: pointer;
    }
    .ma-gallery-item img {
        width: 100%; height: 100%; object-fit: cover;
        transition: transform 0.6s;
    }
    .ma-gallery-item:hover img { transform: scale(1.1); }
    .ma-gallery-item .overlay {
        position: absolute; inset: 0;
        background: linear-gradient(transparent 60%, rgba(0,0,0,0.7));
        display: flex; align-items: flex-end; padding: 1.2rem;
        opacity: 0; transition: opacity 0.3s;
    }
    .ma-gallery-item:hover .overlay { opacity: 1; }
    .ma-gallery-item .overlay h6 { color: #fff; font-weight: 700; margin: 0; font-size: 0.95rem; }

    /* ============ GLASSMORPHISM CONTACT ============ */
    .ma-glass {
        background: rgba(var(--sw-primary-rgb, 26,86,219), 0.06);
        backdrop-filter: blur(10px);
        border-radius: 24px;
        border: 1px solid rgba(0,0,0,.05);
        padding: 3rem;
    }
    .ma-contact-item { display: flex; align-items: center; gap: 1rem; margin-bottom: 1.5rem; }
    .ma-contact-icon {
        width: 50px; height: 50px; border-radius: 14px;
        background: linear-gradient(135deg, var(--sw-primary), var(--sw-secondary));
        display: flex; align-items: center; justify-content: center;
        color: #fff; font-size: 1.1rem; flex-shrink: 0;
    }

    /* ============ FOOTER ============ */
    .ma-footer { background: #0f172a; color: rgba(255,255,255,0.7); padding: 60px 0 30px; }
    .ma-footer h6 { color: #fff; font-weight: 700; margin-bottom: 1rem; }
    .ma-footer a { color: rgba(255,255,255,0.6); text-decoration: none; transition: color 0.2s; }
    .ma-footer a:hover { color: var(--sw-accent); }
    .ma-footer-line { border-top: 1px solid rgba(255,255,255,0.08); padding-top: 1.5rem; margin-top: 2.5rem; }
</style>
@endsection

@section('content')
    {{-- Navbar --}}
    <nav class="navbar navbar-expand-lg ma-navbar sticky-top" id="ma-nav">
        <div class="container">
            <a class="navbar-brand" href="{{ url('/') }}">
                @if($school->logo)
                    <img src="{{ \App\Support\Media::url($school->logo) }}" alt="{{ $school->name }}">
                @else
                    <i class="fas fa-graduation-cap"></i>
                @endif
                <span class="d-none d-md-inline">{{ $school->short_name ?? $school->name }}</span>
            </a>
            <button class="navbar-toggler border-0 shadow-none" type="button" data-bs-toggle="collapse" data-bs-target="#maNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="maNav">
                <ul class="navbar-nav ms-auto align-items-center gap-1">
                    @foreach($sections as $sec)
                        @if($sec !== 'hero')
                        <li class="nav-item"><a class="nav-link" href="#{{ $sec }}">{{ ucfirst($sec) }}</a></li>
                        @endif
                    @endforeach
                    <li class="nav-item ms-2">
                        <a href="{{ route('login') }}" class="btn btn-sw-primary rounded-pill px-4 py-2 fw-600">
                            <i class="fas fa-arrow-right me-1"></i> Login
                        </a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    {{-- Render sections --}}
    @foreach($sections as $section)
        @switch($section)
            @case('hero')
                {{-- HERO --}}
                <section class="ma-hero">
                    <div class="ma-hero-bg"></div>
                    <div class="container position-relative" style="z-index:2;">
                        <div class="row align-items-center">
                            <div class="col-lg-7 animate__animated animate__fadeInUp">
                                <div class="badge-glow mb-4"><i class="fas fa-star"></i> {{ $school->affiliated_by ?? 'Quality Education' }}</div>
                                <h1>{{ $config->hero_title ?? $school->name }}</h1>
                                <p class="mb-4">{{ $config->hero_subtitle ?? 'Where excellence meets innovation. Shaping future leaders through world-class education.' }}</p>
                                <div class="d-flex gap-3 flex-wrap">
                                    <a href="{{ route('login') }}" class="btn btn-light btn-lg rounded-pill px-4 fw-bold shadow-sm">
                                        Student Portal <i class="fas fa-arrow-right ms-2"></i>
                                    </a>
                                    <a href="#contact" class="btn btn-outline-light btn-lg rounded-pill px-4">
                                        Contact Us
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </section>
                @break

            @case('about')
                {{-- ABOUT --}}
                <section class="ma-section" id="about">
                    <div class="container">
                        <div class="row align-items-center g-5">
                            <div class="col-lg-6">
                                <span class="badge sw-bg-primary text-white rounded-pill px-3 py-2 mb-3">About Us</span>
                                <h2 class="ma-section-title mb-3">{{ $school->name }}</h2>
                                <div class="text-muted" style="line-height: 1.8; font-size: 1.05rem;">
                                    {!! nl2br(e($config->about_content ?? 'We are a forward-thinking institution dedicated to providing exceptional education. Our innovative programs and passionate educators inspire students to achieve their full potential.')) !!}
                                </div>
                            </div>
                            <div class="col-lg-6">
                                <div class="row g-3">
                                    <div class="col-6">
                                        <div class="ma-gcard"><div class="gcard-accent"></div>
                                            <div class="gcard-body text-center">
                                                <div class="gcard-icon mx-auto"><i class="fas fa-user-graduate"></i></div>
                                                <h3 class="fw-800 mb-0">{{ $stats['students'] ?? '—' }}</h3>
                                                <small class="text-muted">Students</small>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-6">
                                        <div class="ma-gcard"><div class="gcard-accent"></div>
                                            <div class="gcard-body text-center">
                                                <div class="gcard-icon mx-auto"><i class="fas fa-chalkboard-teacher"></i></div>
                                                <h3 class="fw-800 mb-0">{{ $stats['staff'] ?? '—' }}</h3>
                                                <small class="text-muted">Faculty</small>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-6">
                                        <div class="ma-gcard"><div class="gcard-accent"></div>
                                            <div class="gcard-body text-center">
                                                <div class="gcard-icon mx-auto"><i class="fas fa-book-open"></i></div>
                                                <h3 class="fw-800 mb-0">{{ $stats['classes'] ?? '—' }}</h3>
                                                <small class="text-muted">Classes</small>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-6">
                                        <div class="ma-gcard"><div class="gcard-accent"></div>
                                            <div class="gcard-body text-center">
                                                <div class="gcard-icon mx-auto"><i class="fas fa-images"></i></div>
                                                <h3 class="fw-800 mb-0">{{ $albums->count() }}</h3>
                                                <small class="text-muted">Albums</small>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </section>
                @break

            @case('stats')
                {{-- STATS STRIP --}}
                <section class="ma-stats-strip" id="stats">
                    <div class="container">
                        <div class="row g-4">
                            <div class="col-6 col-md-3"><div class="ma-stat"><div class="ma-stat-num">{{ $stats['students'] ?? 0 }}+</div><div class="ma-stat-label">Students</div></div></div>
                            <div class="col-6 col-md-3"><div class="ma-stat"><div class="ma-stat-num">{{ $stats['staff'] ?? 0 }}+</div><div class="ma-stat-label">Faculty</div></div></div>
                            <div class="col-6 col-md-3"><div class="ma-stat"><div class="ma-stat-num">{{ $stats['classes'] ?? 0 }}</div><div class="ma-stat-label">Classes</div></div></div>
                            <div class="col-6 col-md-3"><div class="ma-stat"><div class="ma-stat-num">{{ $albums->count() }}</div><div class="ma-stat-label">Photo Albums</div></div></div>
                        </div>
                    </div>
                </section>
                @break

            @case('notices')
                {{-- NOTICES --}}
                <section class="ma-section sw-section-alt" id="notices">
                    <div class="container">
                        <div class="d-flex justify-content-between align-items-end mb-4 flex-wrap gap-2">
                            <div>
                                <span class="badge sw-bg-primary text-white rounded-pill px-3 py-2 mb-2">Announcements</span>
                                <h2 class="ma-section-title mb-0">Latest Notices</h2>
                            </div>
                            @if($notices->count() >= 6)
                            <a href="{{ route('school.website.notices') }}" class="btn btn-outline-primary rounded-pill px-4 fw-600">
                                View All <i class="fas fa-arrow-right ms-1"></i>
                            </a>
                            @endif
                        </div>
                        @if($notices->count() > 0)
                        <div class="row g-4">
                            @foreach($notices as $notice)
                            <div class="col-md-6 col-lg-4">
                                <div class="ma-gcard">
                                    <div class="gcard-accent"></div>
                                    <div class="gcard-body">
                                        <div class="gcard-date mb-2"><i class="far fa-calendar me-1"></i>{{ $notice->published_at ? $notice->published_at->format('d M Y') : $notice->created_at->format('d M Y') }}</div>
                                        <h5>{{ $notice->title }}</h5>
                                        <p>{{ Str::limit(strip_tags($notice->content), 110) }}</p>
                                    </div>
                                </div>
                            </div>
                            @endforeach
                        </div>
                        @else
                        <div class="text-center py-5"><i class="far fa-bell-slash fa-3x text-muted mb-3 d-block"></i><p class="text-muted">No notices at this time.</p></div>
                        @endif
                    </div>
                </section>
                @break

            @case('events')
                {{-- EVENTS --}}
                <section class="ma-section" id="events">
                    <div class="container">
                        <div class="d-flex justify-content-between align-items-end mb-4 flex-wrap gap-2">
                            <div>
                                <span class="badge sw-bg-accent text-white rounded-pill px-3 py-2 mb-2">Calendar</span>
                                <h2 class="ma-section-title mb-0">Upcoming Events</h2>
                            </div>
                            @if($events->count() >= 6)
                            <a href="{{ route('school.website.events') }}" class="btn btn-outline-primary rounded-pill px-4 fw-600">View All <i class="fas fa-arrow-right ms-1"></i></a>
                            @endif
                        </div>
                        @if($events->count() > 0)
                        <div class="row g-4">
                            @foreach($events as $event)
                            <div class="col-md-6 col-lg-4">
                                <div class="ma-gcard">
                                    <div style="background: linear-gradient(135deg, var(--sw-primary), var(--sw-secondary)); padding: 1.5rem; color: #fff;">
                                        <div class="d-flex gap-3 align-items-center">
                                            <div class="text-center" style="min-width: 55px;">
                                                <div style="font-size: 2rem; font-weight: 800; line-height: 1;">{{ $event->start_date->format('d') }}</div>
                                                <div class="small text-uppercase" style="opacity: 0.7;">{{ $event->start_date->format('M') }}</div>
                                            </div>
                                            <div>
                                                <h6 class="fw-bold mb-1">{{ $event->title }}</h6>
                                                @if($event->type)
                                                <span class="badge bg-white bg-opacity-25">{{ ucfirst($event->type) }}</span>
                                                @endif
                                            </div>
                                        </div>
                                    </div>
                                    <div class="gcard-body"><p>{{ Str::limit($event->description, 120) }}</p></div>
                                </div>
                            </div>
                            @endforeach
                        </div>
                        @else
                        <div class="text-center py-5"><i class="far fa-calendar-times fa-3x text-muted mb-3 d-block"></i><p class="text-muted">No upcoming events.</p></div>
                        @endif
                    </div>
                </section>
                @break

            @case('gallery')
                {{-- GALLERY --}}
                <section class="ma-section sw-section-alt" id="gallery">
                    <div class="container">
                        <div class="d-flex justify-content-between align-items-end mb-4 flex-wrap gap-2">
                            <div>
                                <span class="badge sw-bg-primary text-white rounded-pill px-3 py-2 mb-2">Memories</span>
                                <h2 class="ma-section-title mb-0">Photo Gallery</h2>
                            </div>
                            @if($albums->count() >= 8)
                            <a href="{{ route('school.website.gallery') }}" class="btn btn-outline-primary rounded-pill px-4 fw-600">View All <i class="fas fa-arrow-right ms-1"></i></a>
                            @endif
                        </div>
                        @if($albums->count() > 0)
                        <div class="row g-3">
                            @foreach($albums as $album)
                            <div class="col-6 col-md-4 col-lg-3">
                                <a href="{{ route('school.website.gallery.album', $album->id) }}" class="text-decoration-none">
                                    <div class="ma-gallery-item" style="aspect-ratio: 4/3;">
                                        @if($album->cover_url)
                                        <img src="{{ $album->cover_url }}" alt="{{ $album->title }}" loading="lazy">
                                        @else
                                        <div class="d-flex align-items-center justify-content-center h-100" style="background:#f1f5f9;">
                                            <i class="fas fa-images fa-2x text-muted"></i>
                                        </div>
                                        @endif
                                        <div class="overlay">
                                            <div>
                                                <h6>{{ $album->title }}</h6>
                                                <small class="text-white-50">{{ $album->images->count() }} Photos</small>
                                            </div>
                                        </div>
                                    </div>
                                </a>
                            </div>
                            @endforeach
                        </div>
                        @else
                        <div class="text-center py-5"><i class="far fa-images fa-3x text-muted mb-3 d-block"></i><p class="text-muted">Gallery coming soon.</p></div>
                        @endif
                    </div>
                </section>
                @break

            @case('contact')
                {{-- CONTACT --}}
                <section class="ma-section" id="contact">
                    <div class="container">
                        <div class="row justify-content-center">
                            <div class="col-lg-8">
                                <div class="text-center mb-5">
                                    <span class="badge sw-bg-primary text-white rounded-pill px-3 py-2 mb-2">Contact</span>
                                    <h2 class="ma-section-title">Get In Touch</h2>
                                </div>
                                <div class="ma-glass">
                                    @if($school->address)
                                    <div class="ma-contact-item">
                                        <div class="ma-contact-icon"><i class="fas fa-map-marker-alt"></i></div>
                                        <div><h6 class="fw-bold mb-0">Address</h6><p class="text-muted mb-0 small">{{ $school->address }}</p></div>
                                    </div>
                                    @endif
                                    @if($school->phone)
                                    <div class="ma-contact-item">
                                        <div class="ma-contact-icon"><i class="fas fa-phone-alt"></i></div>
                                        <div><h6 class="fw-bold mb-0">Phone</h6><p class="text-muted mb-0 small"><a href="tel:{{ $school->phone }}" class="text-decoration-none text-muted">{{ $school->phone }}</a></p></div>
                                    </div>
                                    @endif
                                    @if($school->email)
                                    <div class="ma-contact-item mb-0">
                                        <div class="ma-contact-icon"><i class="fas fa-envelope"></i></div>
                                        <div><h6 class="fw-bold mb-0">Email</h6><p class="text-muted mb-0 small"><a href="mailto:{{ $school->email }}" class="text-decoration-none text-muted">{{ $school->email }}</a></p></div>
                                    </div>
                                    @endif
                                    @if(!empty($config->social_links))
                                    <div class="text-center mt-4 pt-4 border-top">
                                        <div class="d-flex justify-content-center gap-3">
                                            @foreach($config->social_links as $platform => $url)
                                                @if($url)
                                                @php
                                                    $iconMap = ['facebook'=>'fab fa-facebook-f','twitter'=>'fab fa-x-twitter','instagram'=>'fab fa-instagram','youtube'=>'fab fa-youtube','linkedin'=>'fab fa-linkedin-in','whatsapp'=>'fab fa-whatsapp'];
                                                    $link = $platform === 'whatsapp' ? 'https://wa.me/' . preg_replace('/[^0-9]/', '', $url) : $url;
                                                @endphp
                                                <a href="{{ $link }}" target="_blank" rel="noopener" class="btn btn-sw-primary rounded-circle d-flex align-items-center justify-content-center" style="width:42px;height:42px;">
                                                    <i class="{{ $iconMap[$platform] ?? 'fas fa-link' }}"></i>
                                                </a>
                                                @endif
                                            @endforeach
                                        </div>
                                    </div>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                </section>
                @break
        @endswitch
    @endforeach

    {{-- Footer --}}
    <footer class="ma-footer">
        <div class="container">
            <div class="row g-4">
                <div class="col-lg-4">
                    <div class="d-flex align-items-center gap-2 mb-3">
                        @if($school->logo)
                        <img src="{{ \App\Support\Media::url($school->logo) }}" style="height:36px;filter:brightness(0) invert(1);opacity:0.8;" alt="">
                        @endif
                        <h6 class="mb-0">{{ $school->name }}</h6>
                    </div>
                    <p class="small">{{ Str::limit($config->about_content ?? 'Providing quality education for a brighter future.', 150) }}</p>
                </div>
                <div class="col-lg-2 col-6">
                    <h6>Links</h6>
                    <ul class="list-unstyled small">
                        @foreach($sections as $s)
                            @if($s !== 'hero')<li class="mb-1"><a href="#{{ $s }}">{{ ucfirst($s) }}</a></li>@endif
                        @endforeach
                    </ul>
                </div>
                <div class="col-lg-3 col-6">
                    <h6>Access</h6>
                    <ul class="list-unstyled small">
                        <li class="mb-1"><a href="{{ route('login') }}"><i class="fas fa-sign-in-alt me-1"></i> Login Portal</a></li>
                    </ul>
                </div>
                <div class="col-lg-3">
                    <h6>Contact</h6>
                    @if($school->phone)<p class="small mb-1"><i class="fas fa-phone-alt me-1"></i>{{ $school->phone }}</p>@endif
                    @if($school->email)<p class="small mb-0"><i class="fas fa-envelope me-1"></i>{{ $school->email }}</p>@endif
                </div>
            </div>
            <div class="ma-footer-line text-center small" style="opacity:0.5;">
                &copy; {{ date('Y') }} {{ $school->name }}. All Rights Reserved.
            </div>
        </div>
    </footer>
@endsection

@section('template_scripts')
<script>
window.addEventListener('scroll', () => {
    document.getElementById('ma-nav')?.classList.toggle('scrolled', window.scrollY > 50);
});
document.querySelectorAll('a[href^="#"]').forEach(a => {
    a.addEventListener('click', function(e) {
        e.preventDefault();
        document.querySelector(this.getAttribute('href'))?.scrollIntoView({ behavior: 'smooth' });
    });
});
</script>
@endsection
