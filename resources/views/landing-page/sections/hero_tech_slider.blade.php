@php
    $title = $section->title ?? 'The {Ultimate} School ERP';
    $content = is_array($section->content) ? $section->content : [];
    $sectionId = 'hero';

    $slides = $content['slides'] ?? [
        [
            'badge' => '🚀 Next-Gen School Management',
            'title' => 'The {Ultimate} School ERP',
            'description' => 'Multi-school management with 50+ modules, 3 mobile apps, biometric integration, and complete source code ownership.',
            'cta_primary_text' => 'Start Free Trial',
            'cta_primary_link' => '/register',
            'cta_secondary_text' => 'View Live Demo',
            'cta_secondary_link' => '#demo-videos',
            'image' => '',
            'stats' => [
                ['number' => '50+', 'label' => 'Modules'],
                ['number' => '500+', 'label' => 'Schools'],
                ['number' => '3', 'label' => 'Mobile Apps'],
                ['number' => '99.9%', 'label' => 'Uptime'],
            ],
        ],
        [
            'badge' => '📱 Flutter Mobile Apps',
            'title' => 'Parent, Staff & {Driver} Apps',
            'description' => 'Real-time notifications, attendance tracking, fee payments, homework, GPS bus tracking — all from the parent\'s phone.',
            'cta_primary_text' => 'Download APK',
            'cta_primary_link' => '#',
            'cta_secondary_text' => 'Watch Demo',
            'cta_secondary_link' => '#demo-videos',
            'image' => '',
            'stats' => [],
        ],
        [
            'badge' => '💰 Fee Collection & Finance',
            'title' => 'Automate {Fee} Collection',
            'description' => 'Online payments via Razorpay/Stripe, auto-receipt generation, due reminders via WhatsApp, and comprehensive financial reports.',
            'cta_primary_text' => 'Start Free Trial',
            'cta_primary_link' => '/register',
            'cta_secondary_text' => 'See Pricing',
            'cta_secondary_link' => '#pricing',
            'image' => '',
            'stats' => [],
        ],
    ];

    $autoPlaySpeed = $content['autoplay_speed'] ?? 5000;
    $slideCount = count($slides);
@endphp

@once('lp-hero_tech_slider-css')
<style>
    /* ====== HERO TECH SLIDER ====== */
    .hero-tech-slider {
        position: relative;
        min-height: 0;
        padding: 7rem 0 4rem;
        display: flex;
        align-items: center;
        background: var(--dark);
        overflow: hidden;
    }

    /* Animated grid background */
    .hts-grid {
        position: absolute;
        inset: 0;
        background-image:
            linear-gradient(rgba(255, 255, 255, 0.02) 1px, transparent 1px),
            linear-gradient(90deg, rgba(255, 255, 255, 0.02) 1px, transparent 1px);
        background-size: 60px 60px;
        pointer-events: none;
    }

    /* Animated gradient orbs */
    .hts-orb {
        position: absolute;
        border-radius: 50%;
        filter: blur(100px);
        opacity: 0.15;
        pointer-events: none;
        animation: hts-float 20s infinite alternate;
    }

    .hts-orb-1 {
        width: 400px; height: 400px;
        top: -10%; left: -5%;
        background: var(--primary);
        animation-duration: 25s;
    }

    .hts-orb-2 {
        width: 350px; height: 350px;
        bottom: -15%; right: -5%;
        background: var(--ok);
        animation-duration: 30s;
        animation-direction: alternate-reverse;
    }

    .hts-orb-3 {
        width: 250px; height: 250px;
        top: 40%; left: 50%;
        background: var(--secondary);
        animation-duration: 22s;
    }

    @keyframes hts-float {
        0% { transform: translate(0, 0) scale(1); }
        33% { transform: translate(30px, -40px) scale(1.05); }
        66% { transform: translate(-20px, 30px) scale(0.95); }
        100% { transform: translate(50px, -20px) scale(1.1); }
    }

    /* Slide container */
    .hts-slides-wrapper {
        position: relative;
        width: 100%;
        z-index: 1;
    }

    .hts-slide {
        display: none;
        animation: hts-fadeIn 0.8s ease;
    }

    .hts-slide.active {
        display: block;
    }

    @keyframes hts-fadeIn {
        from { opacity: 0; transform: translateY(20px); }
        to { opacity: 1; transform: translateY(0); }
    }

    /* Badge */
    .hts-badge {
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
        background: rgba(16, 185, 129, 0.1);
        border: 1px solid rgba(16, 185, 129, 0.2);
        color: color-mix(in srgb, var(--ok), #fff 40%);
        padding: 0.4rem 1.1rem;
        border-radius: 50px;
        font-size: 0.78rem;
        font-weight: 600;
        letter-spacing: 0.5px;
        margin-bottom: 1rem;
    }

    /* Title */
    .hts-title {
        color: rgba(255,255,255,.95);
        font-size: 2.8rem;
        font-weight: 800;
        line-height: 1.15;
        margin-bottom: 1rem;
        letter-spacing: -1px;
    }

    .hts-title .hts-gradient {
        background: linear-gradient(135deg, var(--ok), var(--secondary), color-mix(in srgb, var(--primary), #fff 25%));
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        background-clip: text;
    }

    .hts-desc {
        color: rgba(255,255,255,.6);
        font-size: 1.05rem;
        line-height: 1.6;
        max-width: 520px;
        margin-bottom: 1.5rem;
    }

    /* CTAs */
    .hts-cta-row {
        display: flex;
        flex-wrap: wrap;
        gap: 0.7rem;
        margin-bottom: 2rem;
    }

    .hts-btn-primary {
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
        padding: 0.7rem 1.6rem;
        background: var(--ok);
        color: #fff;
        border-radius: 50px;
        font-weight: 700;
        font-size: 0.9rem;
        text-decoration: none;
        transition: all 0.3s;
        box-shadow: 0 4px 20px rgba(16, 185, 129, 0.3);
    }

    .hts-btn-primary:hover {
        background: color-mix(in srgb, var(--ok), #000 10%);
        transform: translateY(-2px);
        box-shadow: 0 6px 30px rgba(16, 185, 129, 0.4);
        color: #fff;
    }

    .hts-btn-secondary {
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
        padding: 0.7rem 1.6rem;
        background: rgba(255, 255, 255, 0.06);
        color: rgba(255,255,255,.75);
        border: 1px solid rgba(255, 255, 255, 0.1);
        border-radius: 50px;
        font-weight: 600;
        font-size: 0.9rem;
        text-decoration: none;
        transition: all 0.3s;
    }

    .hts-btn-secondary:hover {
        background: rgba(255, 255, 255, 0.1);
        color: rgba(255,255,255,.95);
        transform: translateY(-2px);
    }

    /* Stats strip */
    .hts-stats {
        display: flex;
        gap: 2rem;
        flex-wrap: wrap;
    }

    .hts-stat-item {
        text-align: left;
    }

    .hts-stat-num {
        font-size: 1.4rem;
        font-weight: 800;
        color: #fff;
        line-height: 1;
    }

    .hts-stat-label {
        font-size: 0.7rem;
        color: rgba(255,255,255,.5);
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 1px;
        margin-top: 2px;
    }

    /* Hero image area */
    .hts-image-col {
        position: relative;
    }

    .hts-image-wrapper {
        position: relative;
        border-radius: 1rem;
        overflow: hidden;
        border: 1px solid rgba(255, 255, 255, 0.08);
        box-shadow: 0 20px 50px rgba(0, 0, 0, 0.4);
    }

    .hts-image-wrapper img {
        width: 100%;
        height: auto;
        display: block;
    }

    .hts-image-glow {
        position: absolute;
        inset: -2px;
        border-radius: 1rem;
        background: linear-gradient(135deg, rgba(16, 185, 129, 0.15), rgba(6, 182, 212, 0.15), rgba(99, 102, 241, 0.15));
        z-index: -1;
        filter: blur(20px);
    }

    /* Slide indicators */
    .hts-indicators {
        display: flex;
        justify-content: center;
        gap: 0.5rem;
        margin-top: 2rem;
        position: relative;
        z-index: 2;
    }

    .hts-dot {
        width: 10px;
        height: 10px;
        border-radius: 50%;
        border: none;
        background: rgba(255, 255, 255, 0.15);
        cursor: pointer;
        transition: all 0.3s;
        padding: 0;
    }

    .hts-dot.active {
        background: var(--ok);
        width: 28px;
        border-radius: 5px;
        box-shadow: 0 0 12px rgba(16, 185, 129, 0.4);
    }

    /* Progress bar */
    .hts-progress {
        position: absolute;
        bottom: 0;
        left: 0;
        right: 0;
        height: 3px;
        background: rgba(255, 255, 255, 0.05);
        z-index: 2;
    }

    .hts-progress-bar {
        height: 100%;
        background: linear-gradient(90deg, var(--ok), var(--secondary));
        width: 0%;
        transition: width linear;
    }

    /* Responsive */
    @media (max-width: 991px) {
        .hts-title { font-size: 2.2rem; }
        .hero-tech-slider { padding: var(--sect-pad) 0; }
        .hts-image-col { margin-top: 1.5rem; }
        .hts-desc { font-size: 0.95rem; }
    }

    @media (max-width: 576px) {
        .hero-tech-slider { padding: var(--sect-pad) 0; }
        .hts-title { font-size: 1.7rem; letter-spacing: -0.5px; }
        .hts-desc { font-size: 0.88rem; line-height: 1.5; margin-bottom: 1rem; }
        .hts-badge { font-size: 0.7rem; padding: 0.3rem 0.9rem; margin-bottom: 0.8rem; }
        .hts-btn-primary, .hts-btn-secondary { padding: 0.6rem 1.2rem; font-size: 0.82rem; }
        .hts-cta-row { margin-bottom: 1.5rem; }
        .hts-stats { gap: 1.2rem; }
        .hts-stat-num { font-size: 1.2rem; }
        .hts-stat-label { font-size: 0.62rem; }
        .hts-indicators { margin-top: 1.5rem; }
    }
</style>
@endonce

<section id="{{ $sectionId }}" class="hero-tech-slider">
    <div class="hts-grid"></div>
    <div class="hts-orb hts-orb-1"></div>
    <div class="hts-orb hts-orb-2"></div>
    <div class="hts-orb hts-orb-3"></div>

    <div class="container">
        <div class="hts-slides-wrapper" id="hts-wrapper-{{ $sectionId }}">
            @foreach($slides as $sIdx => $slide)
                @php
                    $slideTitle = $slide['title'] ?? 'Welcome';
                    $slideDesc = $slide['description'] ?? '';
                    $slideBadge = $slide['badge'] ?? '';
                    $ctaPrimaryText = $slide['cta_primary_text'] ?? '';
                    $ctaPrimaryLink = $slide['cta_primary_link'] ?? '#';
                    $ctaSecondaryText = $slide['cta_secondary_text'] ?? '';
                    $ctaSecondaryLink = $slide['cta_secondary_link'] ?? '#';
                    $slideImage = $slide['image'] ?? '';
                    $slideStats = $slide['stats'] ?? [];
                @endphp

                <div class="hts-slide {{ $sIdx === 0 ? 'active' : '' }}" data-slide="{{ $sIdx }}">
                    <div class="row align-items-center">
                        <div class="col-lg-{{ !empty($slideImage) ? '6' : '10 mx-auto text-center' }}">
                            @if(!empty($slideBadge))
                                <div class="hts-badge">{{ $slideBadge }}</div>
                            @endif

                            <h1 class="hts-title">
                                {!! preg_replace('/\{(.+?)\}/', '<span class="hts-gradient">$1</span>', e($slideTitle)) !!}
                            </h1>

                            @if(!empty($slideDesc))
                                <p class="hts-desc {{ empty($slideImage) ? 'mx-auto' : '' }}">{{ $slideDesc }}</p>
                            @endif

                            <div class="hts-cta-row {{ empty($slideImage) ? 'justify-content-center' : '' }}">
                                @if(!empty($ctaPrimaryText))
                                    <a href="{{ $ctaPrimaryLink }}" class="hts-btn-primary">
                                        {{ $ctaPrimaryText }} <i class="fas fa-arrow-right"></i>
                                    </a>
                                @endif
                                @if(!empty($ctaSecondaryText))
                                    <a href="{{ $ctaSecondaryLink }}" class="hts-btn-secondary">
                                        <i class="fas fa-play-circle"></i> {{ $ctaSecondaryText }}
                                    </a>
                                @endif
                            </div>

                            @if(!empty($slideStats))
                                <div class="hts-stats {{ empty($slideImage) ? 'justify-content-center' : '' }}">
                                    @foreach($slideStats as $st)
                                        <div class="hts-stat-item">
                                            <div class="hts-stat-num">{{ $st['number'] ?? '0' }}</div>
                                            <div class="hts-stat-label">{{ $st['label'] ?? '' }}</div>
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                        </div>

                        @if(!empty($slideImage))
                            <div class="col-lg-6 hts-image-col">
                                <div class="hts-image-glow"></div>
                                <div class="hts-image-wrapper">
                                    <img src="{{ str_starts_with($slideImage, 'http') ? $slideImage : \App\Support\Media::url($slideImage) }}"
                                         alt="{{ strip_tags($slideTitle) }}" loading="lazy">
                                </div>
                            </div>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>

        @if($slideCount > 1)
            <div class="hts-indicators" id="hts-dots-{{ $sectionId }}">
                @for($i = 0; $i < $slideCount; $i++)
                    <button class="hts-dot {{ $i === 0 ? 'active' : '' }}" data-index="{{ $i }}" aria-label="Slide {{ $i + 1 }}"></button>
                @endfor
            </div>
        @endif
    </div>

    @if($slideCount > 1)
        <div class="hts-progress">
            <div class="hts-progress-bar" id="hts-progress-{{ $sectionId }}"></div>
        </div>
    @endif
</section>

@if($slideCount > 1)
<script>
document.addEventListener('DOMContentLoaded', function() {
    var wrapper = document.getElementById('hts-wrapper-{{ $sectionId }}');
    if (!wrapper) return;

    var slides = wrapper.querySelectorAll('.hts-slide');
    var dots = document.querySelectorAll('#hts-dots-{{ $sectionId }} .hts-dot');
    var progressBar = document.getElementById('hts-progress-{{ $sectionId }}');
    var current = 0;
    var total = slides.length;
    var speed = {{ (int)$autoPlaySpeed }};
    var timer = null;
    var progressTimer = null;

    function goTo(index) {
        slides[current].classList.remove('active');
        if (dots[current]) dots[current].classList.remove('active');
        current = index % total;
        slides[current].classList.add('active');
        if (dots[current]) dots[current].classList.add('active');
        startProgress();
    }

    function next() {
        goTo(current + 1);
    }

    function startProgress() {
        if (!progressBar) return;
        clearInterval(progressTimer);
        progressBar.style.transition = 'none';
        progressBar.style.width = '0%';
        void progressBar.offsetHeight; // force reflow
        progressBar.style.transition = 'width ' + speed + 'ms linear';
        progressBar.style.width = '100%';
    }

    function startAutoplay() {
        clearInterval(timer);
        timer = setInterval(next, speed);
        startProgress();
    }

    dots.forEach(function(dot) {
        dot.addEventListener('click', function() {
            goTo(parseInt(this.dataset.index));
            startAutoplay();
        });
    });

    startAutoplay();
});
</script>
@endif
