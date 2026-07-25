{{-- Flashy University Template --}}
@extends('school-website.layouts.base')

@section('page_title', 'Home')

@section('template_styles')
<style>
    :root {
        --flashy-primary: var(--sw-primary);
        --flashy-secondary: var(--sw-secondary);
        --flashy-accent: var(--sw-accent);
    }
    
    body {
        font-family: 'Inter', sans-serif;
        background-color: var(--sw-bg-mode);
        overflow-x: hidden;
    }

    /* Navbar Glassmorphism */
    .flashy-navbar {
        background: rgba(255, 255, 255, 0.1);
        backdrop-filter: blur(15px);
        -webkit-backdrop-filter: blur(15px);
        position: fixed;
        width: 100%;
        top: 0;
        z-index: 1000;
        transition: all 0.4s ease;
        padding: 15px 0;
    }
    .flashy-navbar.scrolled {
        background: rgba(var(--sw-primary-rgb, 26,86,219), 0.95);
        padding: 10px 0;
        box-shadow: 0 10px 30px rgba(0,0,0,0.2);
    }
    .flashy-navbar .navbar-brand {
        font-weight: 900;
        color: #fff;
        text-transform: uppercase;
        letter-spacing: 1px;
    }
    .flashy-navbar .nav-link {
        color: #fff !important;
        font-weight: 600;
        margin: 0 10px;
        position: relative;
    }
    .flashy-navbar .nav-link::after {
        content: '';
        position: absolute;
        width: 0; height: 3px;
        bottom: -5px; left: 0;
        background-color: var(--flashy-accent);
        transition: width 0.3s;
    }
    .flashy-navbar .nav-link:hover::after {
        width: 100%;
    }

    /* Carousel Hero */
    .flashy-hero-carousel {
        height: 100vh;
        min-height: 600px;
        background: #000;
        position: relative;
    }
    .flashy-hero-carousel .carousel-inner, .flashy-hero-carousel .carousel-item {
        height: 100%;
    }
    .carousel-image {
        width: 100%;
        height: 100%;
        object-fit: cover;
        opacity: 0.6;
        transition: transform 10s linear;
    }
    .carousel-item.active .carousel-image {
        transform: scale(1.1); /* Slow zoom effect */
    }
    .hero-caption {
        position: absolute;
        top: 50%;
        left: 50%;
        transform: translate(-50%, -50%);
        text-align: center;
        z-index: 10;
        width: 80%;
    }
    .hero-title {
        font-size: 4.5rem;
        font-weight: 900;
        color: #fff;
        text-transform: uppercase;
        text-shadow: 0 5px 15px rgba(0,0,0,0.5);
        margin-bottom: 20px;
        line-height: 1.1;
    }
    .hero-subtitle {
        font-size: 1.5rem;
        color: var(--flashy-accent);
        font-weight: 700;
        text-shadow: 0 2px 10px rgba(0,0,0,0.5);
    }

    /* Flashy Marquee */
    .flashy-marquee-wrap {
        background: var(--flashy-accent);
        color: #fff;
        padding: 12px 0;
        font-weight: 800;
        font-size: 1.1rem;
        text-transform: uppercase;
        letter-spacing: 2px;
        box-shadow: 0 5px 15px rgba(0,0,0,0.2);
        position: relative;
        z-index: 20;
        display: flex;
        overflow: hidden;
    }
    .marquee-content {
        display: inline-block;
        white-space: nowrap;
        animation: scrollMarquee 25s linear infinite;
    }
    @keyframes scrollMarquee {
        0% { transform: translateX(100%); }
        100% { transform: translateX(-100%); }
    }

    /* General Section Styling */
    .flashy-section {
        padding: 100px 0;
        position: relative;
    }
    .section-title {
        font-size: 3rem;
        font-weight: 900;
        color: var(--sw-text-color);
        margin-bottom: 50px;
        text-align: center;
        text-transform: uppercase;
        position: relative;
    }
    .section-title::after {
        content: '';
        position: absolute;
        bottom: -15px;
        left: 50%;
        transform: translateX(-50%);
        width: 80px;
        height: 6px;
        background: var(--flashy-accent);
        border-radius: 3px;
    }

    /* Interactive Cards */
    .flashy-card {
        background: var(--sw-card-bg);
        border-radius: 20px;
        overflow: hidden;
        border: none;
        box-shadow: 0 15px 35px rgba(0,0,0,0.05);
        transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
        height: 100%;
        position: relative;
        z-index: 1;
    }
    .flashy-card::before {
        content: '';
        position: absolute;
        top: 0; left: 0; width: 100%; height: 100%;
        background: linear-gradient(135deg, var(--flashy-primary), var(--flashy-secondary));
        z-index: -1;
        opacity: 0;
        transition: opacity 0.4s ease;
    }
    .flashy-card:hover {
        transform: translateY(-15px) scale(1.02);
        box-shadow: 0 30px 60px rgba(0,0,0,0.15);
    }
    .flashy-card:hover::before {
        opacity: 0.05;
    }

    /* Animated Stats Counters */
    .stat-box {
        background: linear-gradient(135deg, var(--flashy-primary), var(--flashy-secondary));
        border-radius: 20px;
        padding: 40px 20px;
        text-align: center;
        color: white;
        box-shadow: 0 20px 40px rgba(var(--sw-primary-rgb, 26,86,219), 0.3);
        transition: transform 0.3s ease;
    }
    .stat-box:hover {
        transform: scale(1.05) rotate(2deg);
    }
    .counter-value {
        font-size: 4rem;
        font-weight: 900;
        line-height: 1;
        margin-bottom: 10px;
    }
    .counter-label {
        font-size: 1.2rem;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 1px;
        color: var(--flashy-accent);
    }

    /* Gallery Grid */
    .flashy-gallery-item {
        position: relative;
        overflow: hidden;
        border-radius: 15px;
        cursor: pointer;
        aspect-ratio: 1;
    }
    .flashy-gallery-item img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        transition: transform 0.6s ease;
    }
    .flashy-gallery-overlay {
        position: absolute;
        inset: 0;
        background: rgba(var(--sw-primary-rgb, 26,86,219), 0.8);
        display: flex;
        align-items: center;
        justify-content: center;
        opacity: 0;
        transition: opacity 0.4s ease;
    }
    .flashy-gallery-item:hover img {
        transform: scale(1.2) rotate(-3deg);
    }
    .flashy-gallery-item:hover .flashy-gallery-overlay {
        opacity: 1;
    }

    /* Scroll Animation Reveal Class */
    .reveal {
        opacity: 0;
        transform: translateY(50px);
        transition: all 0.8s ease-out;
    }
    .reveal.active {
        opacity: 1;
        transform: translateY(0);
    }

    /* Footer */
    .flashy-footer {
        background: #0f172a;
        color: white;
        padding: 80px 0 30px;
        position: relative;
        overflow: hidden;
    }
    .flashy-footer::before {
        content: '';
        position: absolute;
        top: 0; left: 0; width: 100%; height: 5px;
        background: linear-gradient(90deg, var(--flashy-primary), var(--flashy-accent), var(--flashy-secondary));
    }
</style>
@endsection

@section('content')

    {{-- Navbar --}}
    <nav class="navbar navbar-expand-lg flashy-navbar" id="flashyNavbar">
        <div class="container">
            <a class="navbar-brand d-flex align-items-center gap-2" href="{{ url('/') }}">
                @if($school->logo)
                    <img src="{{ \App\Support\Media::url($school->logo) }}" alt="Logo" style="height: 50px; border-radius: 50%; box-shadow: 0 0 15px rgba(255,255,255,0.3);">
                @else
                    <i class="fas fa-bolt text-warning"></i>
                @endif
                {{ $school->short_name ?: $school->name }}
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <i class="fas fa-bars text-white"></i>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto align-items-center">
                    @foreach($sections as $sec)
                        @if($sec !== 'hero')
                        <li class="nav-item"><a class="nav-link" href="#{{ $sec }}">{{ ucfirst($sec) }}</a></li>
                        @endif
                    @endforeach
                    <li class="nav-item ms-3">
                        <a href="{{ route('login') }}" class="btn btn-sw-accent rounded-pill px-4 fw-bold shadow-lg animate__animated animate__pulse animate__infinite">Login Portal <i class="fas fa-arrow-right ms-1"></i></a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    {{-- Hero Carousel --}}
    @if(in_array('hero', $sections))
    <div id="flashyHeroCarousel" class="carousel slide flashy-hero-carousel carousel-fade" data-bs-ride="carousel" data-bs-interval="6000">
        <div class="carousel-inner">
            <div class="carousel-item active">
                <img src="{{ $config->hero_image ? \App\Support\Media::url($config->hero_image) : 'https://images.unsplash.com/photo-1541339907198-e08756dedf3f?ixlib=rb-4.0.3&auto=format&fit=crop&w=1920&q=80' }}" class="carousel-image" alt="Hero 1">
                <div class="hero-caption">
                    <h1 class="hero-title animate__animated animate__zoomIn">{{ $config->hero_title ?: $school->name }}</h1>
                    <p class="hero-subtitle animate__animated animate__fadeInUp animate__delay-1s">{{ $config->hero_subtitle ?: 'Igniting Minds, Inspiring Futures' }}</p>
                    <a href="#about" class="btn btn-lg btn-sw-primary rounded-pill mt-4 px-5 py-3 fw-bold animate__animated animate__bounceInUp animate__delay-2s shadow-lg">Discover More</a>
                </div>
            </div>
            @if($albums->count() > 0 && $albums->first()->images->count() > 0)
            <div class="carousel-item">
                <img src="{{ $albums->first()->cover_url }}" class="carousel-image" alt="Hero 2">
                <div class="hero-caption">
                    <h1 class="hero-title animate__animated animate__fadeInDown">World-Class Facilities</h1>
                    <p class="hero-subtitle animate__animated animate__fadeInUp animate__delay-1s">Experience education beyond the classroom</p>
                </div>
            </div>
            @endif
        </div>
        <button class="carousel-control-prev" type="button" data-bs-target="#flashyHeroCarousel" data-bs-slide="prev">
            <span class="carousel-control-prev-icon" aria-hidden="true"></span>
            <span class="visually-hidden">Previous</span>
        </button>
        <button class="carousel-control-next" type="button" data-bs-target="#flashyHeroCarousel" data-bs-slide="next">
            <span class="carousel-control-next-icon" aria-hidden="true"></span>
            <span class="visually-hidden">Next</span>
        </button>
    </div>
    @endif

    {{-- Scrolling Marquee --}}
    @if(in_array('notices', $sections) && $notices->count() > 0)
    <div class="flashy-marquee-wrap">
        <div class="marquee-content">
            @foreach($notices as $notice)
                <span class="mx-5"><i class="fas fa-bolt text-warning me-2"></i> {{ $notice->title }}</span>
            @endforeach
            @foreach($notices as $notice)
                <span class="mx-5"><i class="fas fa-bolt text-warning me-2"></i> {{ $notice->title }}</span>
            @endforeach
        </div>
    </div>
    @endif

    {{-- About Section --}}
    @if(in_array('about', $sections))
    <section id="about" class="flashy-section bg-white">
        <div class="container reveal">
            <div class="row align-items-center">
                <div class="col-lg-6 mb-5 mb-lg-0">
                    <h2 class="section-title text-start ms-0 mb-4">About Us</h2>
                    <p class="lead text-muted" style="line-height: 1.8;">{!! nl2br(e($config->about_content ?: 'Welcome to our vibrant academic community.')) !!}</p>
                    <a href="#contact" class="btn btn-outline-dark rounded-pill px-4 mt-3 fw-bold">Get in Touch</a>
                </div>
                <div class="col-lg-6 position-relative">
                    <div class="p-3" style="background: linear-gradient(135deg, var(--flashy-accent), var(--flashy-primary)); border-radius: 30px; transform: rotate(5deg);">
                        <img src="{{ $config->hero_image ? \App\Support\Media::url($config->hero_image) : 'https://images.unsplash.com/photo-1523050854058-8df90110c9f1?ixlib=rb-4.0.3&auto=format&fit=crop&w=800&q=80' }}" class="img-fluid rounded" style="transform: rotate(-5deg); box-shadow: 0 20px 40px rgba(0,0,0,0.3);" alt="About">
                    </div>
                </div>
            </div>
        </div>
    </section>
    @endif

    {{-- Stats Counters --}}
    @if(in_array('stats', $sections))
    <section id="stats" class="flashy-section sw-section-alt">
        <div class="container reveal">
            <div class="row g-4 justify-content-center">
                <div class="col-md-4">
                    <div class="stat-box">
                        <i class="fas fa-user-graduate fa-3x mb-3 text-white-50"></i>
                        <div class="counter-value" data-target="{{ $stats['students'] ?? 1500 }}">0</div>
                        <div class="counter-label">Enrolled Students</div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="stat-box" style="background: linear-gradient(135deg, var(--flashy-secondary), var(--flashy-accent));">
                        <i class="fas fa-chalkboard-teacher fa-3x mb-3 text-white-50"></i>
                        <div class="counter-value" data-target="{{ $stats['staff'] ?? 120 }}">0</div>
                        <div class="counter-label">Expert Faculty</div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="stat-box">
                        <i class="fas fa-book-open fa-3x mb-3 text-white-50"></i>
                        <div class="counter-value" data-target="{{ $stats['classes'] ?? 50 }}">0</div>
                        <div class="counter-label">Academic Programs</div>
                    </div>
                </div>
            </div>
        </div>
    </section>
    @endif

    {{-- Events Section --}}
    @if(in_array('events', $sections))
    <section id="events" class="flashy-section bg-white">
        <div class="container reveal">
            <h2 class="section-title">Campus Events</h2>
            <div class="row g-4">
                @forelse($events as $event)
                <div class="col-lg-4 col-md-6">
                    <div class="card flashy-card">
                        <div class="card-body p-4 text-center">
                            <div class="mb-3 d-inline-block p-3 rounded-circle" style="background: rgba(var(--sw-primary-rgb, 26,86,219), 0.1); color: var(--flashy-primary);">
                                <i class="fas fa-calendar-star fa-2x"></i>
                            </div>
                            <h4 class="fw-bold mb-3">{{ $event->title }}</h4>
                            <p class="text-muted mb-4">{{ \Carbon\Carbon::parse($event->start_date)->format('F d, Y') }} | {{ \Carbon\Carbon::parse($event->start_time)->format('h:i A') }}</p>
                            <a href="{{ route('school.website.events') }}" class="btn btn-outline-primary rounded-pill px-4">Details</a>
                        </div>
                    </div>
                </div>
                @empty
                <div class="col-12 text-center text-muted">No upcoming events.</div>
                @endforelse
            </div>
        </div>
    </section>
    @endif

    {{-- Gallery Section --}}
    @if(in_array('gallery', $sections) && $albums->count() > 0)
    <section id="gallery" class="flashy-section sw-section-alt">
        <div class="container reveal">
            <h2 class="section-title">Life on Campus</h2>
            <div class="row g-3">
                @foreach($albums->take(6) as $album)
                    @if($album->images->count() > 0)
                    <div class="col-md-4 col-6">
                        <a href="{{ route('school.website.gallery.album', $album) }}">
                            <div class="flashy-gallery-item shadow-sm">
                                <img src="{{ $album->cover_url }}" alt="{{ $album->title }}">
                                <div class="flashy-gallery-overlay">
                                    <h5 class="text-white text-center fw-bold px-3 m-0"><i class="fas fa-camera d-block mb-2 fa-2x"></i>{{ $album->title }}</h5>
                                </div>
                            </div>
                        </a>
                    </div>
                    @endif
                @endforeach
            </div>
            <div class="text-center mt-5">
                <a href="{{ route('school.website.gallery') }}" class="btn btn-lg btn-sw-primary rounded-pill px-5 fw-bold shadow">View Full Gallery</a>
            </div>
        </div>
    </section>
    @endif

    {{-- Footer --}}
    <footer id="contact" class="flashy-footer">
        <div class="container">
            <div class="row g-5">
                <div class="col-lg-4">
                    <h3 class="fw-bold mb-4 text-uppercase"><i class="fas fa-graduation-cap text-warning me-2"></i>{{ $school->name }}</h3>
                    <p class="text-white-50">Empowering the next generation of leaders through excellence in education, innovation, and community engagement.</p>
                </div>
                <div class="col-lg-4">
                    <h5 class="fw-bold mb-4 text-uppercase" style="color: var(--flashy-accent);">Quick Links</h5>
                    <ul class="list-unstyled" style="line-height: 2;">
                        <li><a href="#about" class="text-white-50 text-decoration-none">About University</a></li>
                        <li><a href="#events" class="text-white-50 text-decoration-none">Events & Activities</a></li>
                        <li><a href="#gallery" class="text-white-50 text-decoration-none">Campus Gallery</a></li>
                        <li><a href="{{ route('login') }}" class="text-white-50 text-decoration-none">Student Portal</a></li>
                    </ul>
                </div>
                <div class="col-lg-4">
                    <h5 class="fw-bold mb-4 text-uppercase" style="color: var(--flashy-accent);">Contact Us</h5>
                    <ul class="list-unstyled text-white-50" style="line-height: 2;">
                        <li><i class="fas fa-map-marker-alt me-2"></i> {{ $school->address ?: 'Campus Address' }}</li>
                        <li><i class="fas fa-phone me-2"></i> {{ $school->phone ?: 'Contact Number' }}</li>
                        <li><i class="fas fa-envelope me-2"></i> {{ $school->email }}</li>
                    </ul>
                    <div class="mt-4">
                        @if(!empty($config->social_links['facebook'])) <a href="{{ $config->social_links['facebook'] }}" class="btn btn-outline-light rounded-circle me-2"><i class="fab fa-facebook-f"></i></a> @endif
                        @if(!empty($config->social_links['twitter'])) <a href="{{ $config->social_links['twitter'] }}" class="btn btn-outline-light rounded-circle me-2"><i class="fab fa-twitter"></i></a> @endif
                        @if(!empty($config->social_links['instagram'])) <a href="{{ $config->social_links['instagram'] }}" class="btn btn-outline-light rounded-circle me-2"><i class="fab fa-instagram"></i></a> @endif
                    </div>
                </div>
            </div>
            <div class="text-center border-top border-secondary pt-4 mt-5 text-white-50">
                &copy; {{ date('Y') }} {{ $school->name }}. All rights reserved.
            </div>
        </div>
    </footer>

@endsection

@section('template_scripts')
<script>
    // Solid Navbar on Scroll
    const navbar = document.getElementById('flashyNavbar');
    window.addEventListener('scroll', () => {
        if (window.scrollY > 80) {
            navbar.classList.add('scrolled');
        } else {
            navbar.classList.remove('scrolled');
        }
    });

    // Reveal elements on scroll
    function reveal() {
        var reveals = document.querySelectorAll(".reveal");
        for (var i = 0; i < reveals.length; i++) {
            var windowHeight = window.innerHeight;
            var elementTop = reveals[i].getBoundingClientRect().top;
            var elementVisible = 100;
            if (elementTop < windowHeight - elementVisible) {
                reveals[i].classList.add("active");
            }
        }
    }
    window.addEventListener("scroll", reveal);
    reveal(); // Trigger once on load

    // Animated Counters
    const counters = document.querySelectorAll('.counter-value');
    const speed = 200; // lower = faster

    const animateCounters = () => {
        counters.forEach(counter => {
            const updateCount = () => {
                const target = +counter.getAttribute('data-target');
                const count = +counter.innerText;
                const inc = target / speed;

                if (count < target) {
                    counter.innerText = Math.ceil(count + inc);
                    setTimeout(updateCount, 15);
                } else {
                    counter.innerText = target;
                }
            };
            
            // Only animate when in view
            const rect = counter.getBoundingClientRect();
            if(rect.top < window.innerHeight && counter.innerText == '0') {
                updateCount();
            }
        });
    }
    window.addEventListener('scroll', animateCounters);
    setTimeout(animateCounters, 500); // trigger if already in view
</script>
@endsection
