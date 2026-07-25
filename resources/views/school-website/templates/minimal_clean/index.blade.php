{{-- Minimal Clean Template - Main Layout --}}
@extends('school-website.layouts.base')

@section('page_title', 'Home')

@section('template_styles')
<link href="https://fonts.bunny.net/css?family=playfair-display:400,600,700,800&display=swap" rel="stylesheet">
<style>
    /* ============ MINIMAL CLEAN THEME ============ */
    .mn-navbar {
        background: var(--sw-bg-mode);
        padding: 1rem 0;
        transition: box-shadow 0.3s;
    }
    .mn-navbar.scrolled { box-shadow: 0 1px 0 rgba(0,0,0,.06); }
    .mn-navbar .navbar-brand { font-family: 'Playfair Display', serif; font-weight: 700; font-size: 1.3rem; color: var(--sw-text-color); display: flex; align-items: center; gap: 0.5rem; }
    .mn-navbar .navbar-brand img { height: 38px; width: auto; object-fit: contain; }
    .mn-navbar .nav-link { font-weight: 500; color: var(--sw-text-muted); padding: 0.5rem 0.8rem; font-size: 0.9rem; letter-spacing: 0.3px; }
    .mn-navbar .nav-link:hover { color: var(--sw-primary); }

    /* ============ HERO ============ */
    .mn-hero {
        padding: 100px 0 80px;
        text-align: center;
    }
    .mn-hero h1 {
        font-family: 'Playfair Display', serif;
        font-size: 3.5rem;
        font-weight: 800;
        color: var(--sw-text-color);
        line-height: 1.15;
        max-width: 700px;
        margin: 0 auto 1.5rem;
    }
    .mn-hero p {
        font-size: 1.1rem;
        color: var(--sw-text-muted);
        max-width: 550px;
        margin: 0 auto 2rem;
        line-height: 1.7;
    }
    .mn-hero .mn-hero-line {
        width: 60px;
        height: 3px;
        background: var(--sw-primary);
        margin: 0 auto 2rem;
        border-radius: 2px;
    }

    /* ============ SECTIONS ============ */
    .mn-section { padding: 80px 0; }
    .mn-section-head { margin-bottom: 3rem; }
    .mn-section-title {
        font-family: 'Playfair Display', serif;
        font-size: 2rem;
        font-weight: 700;
        margin-bottom: 0.3rem;
    }
    .mn-section-sub { color: var(--sw-text-muted); font-size: 0.95rem; }
    .mn-divider { width: 40px; height: 2px; background: var(--sw-primary); margin-top: 0.8rem; border-radius: 1px; }

    /* ============ CARDS ============ */
    .mn-card {
        background: var(--sw-card-bg);
        border: 1px solid rgba(0,0,0,.05);
        border-radius: 8px;
        padding: 2rem;
        height: 100%;
        transition: border-color 0.3s;
    }
    .mn-card:hover { border-color: var(--sw-primary); }
    .mn-card h5 { font-family: 'Playfair Display', serif; font-weight: 700; font-size: 1.1rem; margin-bottom: 0.5rem; }
    .mn-card p { color: var(--sw-text-muted); font-size: 0.9rem; line-height: 1.7; }
    .mn-card .mn-date { font-size: 0.78rem; color: var(--sw-primary); font-weight: 600; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 0.6rem; }

    /* ============ GALLERY ============ */
    .mn-gallery-item {
        border-radius: 6px;
        overflow: hidden;
        aspect-ratio: 1;
    }
    .mn-gallery-item img {
        width: 100%; height: 100%; object-fit: cover;
        transition: transform 0.4s, filter 0.4s;
        filter: grayscale(20%);
    }
    .mn-gallery-item:hover img { transform: scale(1.05); filter: grayscale(0%); }

    /* ============ CONTACT ============ */
    .mn-contact-row { display: flex; align-items: flex-start; gap: 1rem; margin-bottom: 1.5rem; }
    .mn-contact-row i { color: var(--sw-primary); margin-top: 3px; width: 18px; text-align: center; }
    .mn-contact-row .label { font-size: 0.78rem; color: var(--sw-text-muted); text-transform: uppercase; letter-spacing: 1px; margin-bottom: 2px; }
    .mn-contact-row .value { font-weight: 500; }

    /* ============ FOOTER ============ */
    .mn-footer {
        border-top: 1px solid rgba(0,0,0,.06);
        padding: 40px 0;
        text-align: center;
        color: var(--sw-text-muted);
        font-size: 0.88rem;
    }
    .mn-footer a { color: var(--sw-primary); text-decoration: none; }
</style>
@endsection

@section('content')
    {{-- Navbar --}}
    <nav class="navbar navbar-expand-lg mn-navbar sticky-top" id="mn-nav">
        <div class="container">
            <a class="navbar-brand" href="{{ url('/') }}">
                @if($school->logo)
                    <img src="{{ \App\Support\Media::url($school->logo) }}" alt="{{ $school->name }}">
                @endif
                {{ $school->short_name ?? $school->name }}
            </a>
            <button class="navbar-toggler border-0 shadow-none" type="button" data-bs-toggle="collapse" data-bs-target="#mnNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="mnNav">
                <ul class="navbar-nav ms-auto align-items-center">
                    @foreach($sections as $sec)
                        @if($sec !== 'hero')
                        <li class="nav-item"><a class="nav-link" href="#{{ $sec }}">{{ ucfirst($sec) }}</a></li>
                        @endif
                    @endforeach
                    <li class="nav-item ms-3">
                        <a href="{{ route('login') }}" class="nav-link fw-600 sw-text-primary">Login →</a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    {{-- Render sections --}}
    @foreach($sections as $section)
        @switch($section)
            @case('hero')
                <section class="mn-hero">
                    <div class="container">
                        <div class="mn-hero-line"></div>
                        <h1>{{ $config->hero_title ?? $school->name }}</h1>
                        <p>{{ $config->hero_subtitle ?? 'A place of learning, growth, and limitless possibilities.' }}</p>
                        <div class="d-flex justify-content-center gap-3 flex-wrap">
                            <a href="{{ route('login') }}" class="btn btn-sw-primary rounded-pill px-4 py-2 fw-600">
                                Access Portal →
                            </a>
                            <a href="#contact" class="btn btn-outline-secondary rounded-pill px-4 py-2">
                                Contact
                            </a>
                        </div>
                    </div>
                </section>
                @break

            @case('about')
                <section class="mn-section" id="about" style="background: var(--sw-section-alt);">
                    <div class="container">
                        <div class="row justify-content-center">
                            <div class="col-lg-8">
                                <div class="mn-section-head text-center">
                                    <h2 class="mn-section-title">About</h2>
                                    <div class="mn-divider mx-auto"></div>
                                </div>
                                <div style="font-size: 1.05rem; line-height: 1.9; color: var(--sw-text-muted); text-align: center;">
                                    {!! nl2br(e($config->about_content ?? 'We believe in the transformative power of education. Our school provides a nurturing environment where every student is inspired to learn, grow, and succeed.')) !!}
                                </div>
                                <div class="row g-4 mt-4">
                                    <div class="col-4 text-center">
                                        <div style="font-size: 2rem; font-weight: 800; color: var(--sw-primary);">{{ $stats['students'] ?? '—' }}</div>
                                        <div class="small text-muted">Students</div>
                                    </div>
                                    <div class="col-4 text-center">
                                        <div style="font-size: 2rem; font-weight: 800; color: var(--sw-primary);">{{ $stats['staff'] ?? '—' }}</div>
                                        <div class="small text-muted">Faculty</div>
                                    </div>
                                    <div class="col-4 text-center">
                                        <div style="font-size: 2rem; font-weight: 800; color: var(--sw-primary);">{{ $stats['classes'] ?? '—' }}</div>
                                        <div class="small text-muted">Classes</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </section>
                @break

            @case('notices')
                <section class="mn-section" id="notices">
                    <div class="container">
                        <div class="mn-section-head">
                            <h2 class="mn-section-title">Notices</h2>
                            <p class="mn-section-sub">Recent announcements</p>
                            <div class="mn-divider"></div>
                        </div>
                        @if($notices->count() > 0)
                        <div class="row g-4">
                            @foreach($notices as $notice)
                            <div class="col-md-6 col-lg-4">
                                <div class="mn-card">
                                    <div class="mn-date">{{ $notice->published_at ? $notice->published_at->format('d M Y') : $notice->created_at->format('d M Y') }}</div>
                                    <h5>{{ $notice->title }}</h5>
                                    <p class="mb-0">{{ Str::limit(strip_tags($notice->content), 100) }}</p>
                                </div>
                            </div>
                            @endforeach
                        </div>
                        @if($notices->count() >= 6)
                        <div class="mt-4"><a href="{{ route('school.website.notices') }}" class="sw-text-primary fw-600 text-decoration-none">View all notices →</a></div>
                        @endif
                        @else
                        <p class="text-muted">No notices at this time.</p>
                        @endif
                    </div>
                </section>
                @break

            @case('events')
                <section class="mn-section" id="events" style="background: var(--sw-section-alt);">
                    <div class="container">
                        <div class="mn-section-head">
                            <h2 class="mn-section-title">Events</h2>
                            <p class="mn-section-sub">Upcoming activities</p>
                            <div class="mn-divider"></div>
                        </div>
                        @if($events->count() > 0)
                        <div class="row g-4">
                            @foreach($events as $event)
                            <div class="col-md-6 col-lg-4">
                                <div class="mn-card">
                                    <div class="d-flex gap-3 align-items-start">
                                        <div class="text-center flex-shrink-0" style="min-width: 50px; padding: 0.5rem; border-right: 2px solid var(--sw-primary);">
                                            <div style="font-size: 1.5rem; font-weight: 800; color: var(--sw-primary); line-height: 1;">{{ $event->start_date->format('d') }}</div>
                                            <div class="text-muted text-uppercase" style="font-size: 0.7rem; letter-spacing: 1px;">{{ $event->start_date->format('M') }}</div>
                                        </div>
                                        <div>
                                            <h5 class="mb-1">{{ $event->title }}</h5>
                                            <p class="mb-0">{{ Str::limit($event->description, 100) }}</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            @endforeach
                        </div>
                        @if($events->count() >= 6)
                        <div class="mt-4"><a href="{{ route('school.website.events') }}" class="sw-text-primary fw-600 text-decoration-none">View all events →</a></div>
                        @endif
                        @else
                        <p class="text-muted">No upcoming events.</p>
                        @endif
                    </div>
                </section>
                @break

            @case('gallery')
                <section class="mn-section" id="gallery">
                    <div class="container">
                        <div class="mn-section-head">
                            <h2 class="mn-section-title">Gallery</h2>
                            <p class="mn-section-sub">Captured moments</p>
                            <div class="mn-divider"></div>
                        </div>
                        @if($albums->count() > 0)
                        <div class="row g-3">
                            @foreach($albums as $album)
                            <div class="col-6 col-md-4 col-lg-3">
                                <a href="{{ route('school.website.gallery.album', $album->id) }}" class="text-decoration-none">
                                    <div class="mn-gallery-item mb-2">
                                        @if($album->cover_url)
                                            <img src="{{ $album->cover_url }}" alt="{{ $album->title }}" loading="lazy">
                                        @else
                                            <div class="d-flex align-items-center justify-content-center h-100" style="background: var(--sw-section-alt);">
                                                <i class="fas fa-images fa-2x text-muted"></i>
                                            </div>
                                        @endif
                                    </div>
                                    <div style="color: var(--sw-text-color); font-weight: 600; font-size: 0.9rem;">{{ $album->title }}</div>
                                    <div class="text-muted small">{{ $album->images->count() }} photos</div>
                                </a>
                            </div>
                            @endforeach
                        </div>
                        @if($albums->count() >= 8)
                        <div class="mt-4"><a href="{{ route('school.website.gallery') }}" class="sw-text-primary fw-600 text-decoration-none">View full gallery →</a></div>
                        @endif
                        @else
                        <p class="text-muted">Gallery coming soon.</p>
                        @endif
                    </div>
                </section>
                @break

            @case('contact')
                <section class="mn-section" id="contact" style="background: var(--sw-section-alt);">
                    <div class="container">
                        <div class="row justify-content-center">
                            <div class="col-lg-6">
                                <div class="mn-section-head text-center">
                                    <h2 class="mn-section-title">Contact</h2>
                                    <div class="mn-divider mx-auto"></div>
                                </div>
                                <div class="mn-card">
                                    @if($school->address)
                                    <div class="mn-contact-row">
                                        <i class="fas fa-map-marker-alt"></i>
                                        <div><div class="label">Address</div><div class="value">{{ $school->address }}</div></div>
                                    </div>
                                    @endif
                                    @if($school->phone)
                                    <div class="mn-contact-row">
                                        <i class="fas fa-phone-alt"></i>
                                        <div><div class="label">Phone</div><div class="value"><a href="tel:{{ $school->phone }}" class="text-decoration-none" style="color:inherit;">{{ $school->phone }}</a></div></div>
                                    </div>
                                    @endif
                                    @if($school->email)
                                    <div class="mn-contact-row mb-0">
                                        <i class="fas fa-envelope"></i>
                                        <div><div class="label">Email</div><div class="value"><a href="mailto:{{ $school->email }}" class="text-decoration-none" style="color:inherit;">{{ $school->email }}</a></div></div>
                                    </div>
                                    @endif
                                    @if(!empty($config->social_links))
                                    <div class="mt-4 pt-3 border-top d-flex gap-3 justify-content-center">
                                        @foreach($config->social_links as $platform => $url)
                                            @if($url)
                                            @php
                                                $iconMap = ['facebook'=>'fab fa-facebook-f','twitter'=>'fab fa-x-twitter','instagram'=>'fab fa-instagram','youtube'=>'fab fa-youtube','linkedin'=>'fab fa-linkedin-in','whatsapp'=>'fab fa-whatsapp'];
                                                $link = $platform === 'whatsapp' ? 'https://wa.me/' . preg_replace('/[^0-9]/', '', $url) : $url;
                                            @endphp
                                            <a href="{{ $link }}" target="_blank" rel="noopener" class="text-muted" title="{{ ucfirst($platform) }}">
                                                <i class="{{ $iconMap[$platform] ?? 'fas fa-link' }} fa-lg"></i>
                                            </a>
                                            @endif
                                        @endforeach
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
    <footer class="mn-footer">
        <div class="container">
            <p class="mb-1">&copy; {{ date('Y') }} {{ $school->name }}</p>
            <p class="mb-0"><a href="{{ route('login') }}">Portal Login</a></p>
        </div>
    </footer>
@endsection

@section('template_scripts')
<script>
window.addEventListener('scroll', () => {
    document.getElementById('mn-nav')?.classList.toggle('scrolled', window.scrollY > 50);
});
document.querySelectorAll('a[href^="#"]').forEach(a => {
    a.addEventListener('click', function(e) {
        e.preventDefault();
        document.querySelector(this.getAttribute('href'))?.scrollIntoView({ behavior: 'smooth' });
    });
});
</script>
@endsection
