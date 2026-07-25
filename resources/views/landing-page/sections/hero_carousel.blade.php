@php
    $slides = $section->content['slides'] ?? [];
    $id = 'heroCarousel_' . $section->id;
@endphp

@once('lp-hero_carousel-css')
<style>
    .lp-hcar {
        background: var(--dark);
        padding: var(--sect-pad) 0;
    }
    .lp-hcar .lp-hcar-caption { text-align: center; margin-bottom: 2.5rem; }
    .lp-hcar .lp-hcar-caption h1 {
        font-family: var(--font-head);
        font-weight: 700;
        color: #fff;
        font-size: clamp(1.9rem, 1.2rem + 2.4vw, 3.2rem);
        letter-spacing: -1px;
        margin-bottom: 1rem;
    }
    .lp-hcar .lp-hcar-caption p {
        color: rgba(255, 255, 255, .65);
        font-size: clamp(.95rem, .85rem + .3vw, 1.15rem);
        max-width: 700px;
        margin: 0 auto;
    }
    .lp-hcar .lp-hcar-wrapper {
        border-radius: var(--r-card);
        overflow: hidden;
        box-shadow: 0 20px 40px rgba(0, 0, 0, .4);
        position: relative;
        max-width: 1000px;
    }
    .lp-hcar .lp-hcar-ctas { text-align: center; margin-top: 2.5rem; }
    .lp-hcar .lp-hcar-ghost {
        display: inline-block;
        color: #fff;
        border: 2px solid rgba(255, 255, 255, .5);
        border-radius: var(--r-btn);
        padding: .7rem 2rem;
        font-weight: 700;
        text-decoration: none;
        transition: border-color .2s, background .2s;
    }
    .lp-hcar .lp-hcar-ghost:hover { border-color: #fff; background: rgba(255, 255, 255, .08); color: #fff; }
    .lp-hcar .carousel-control-prev,
    .lp-hcar .carousel-control-next {
        width: 50px;
        height: 50px;
        top: 50%;
        transform: translateY(-50%);
        background: rgba(0, 0, 0, .4);
        border-radius: 50%;
        margin: 0 20px;
        opacity: 0;
        transition: opacity .3s;
    }
    .lp-hcar .lp-hcar-wrapper:hover .carousel-control-prev,
    .lp-hcar .lp-hcar-wrapper:hover .carousel-control-next { opacity: 1; }
    .lp-hcar .lp-hcar-empty {
        background: color-mix(in srgb, var(--dark), #fff 8%);
        min-height: 400px;
    }
    @media (max-width: 768px) {
        .lp-hcar .lp-hcar-wrapper { border-radius: var(--r-chip); }
        .lp-hcar .carousel-control-prev,
        .lp-hcar .carousel-control-next { display: none; }
    }
</style>
@endonce

<section id="{{ $id }}" class="carousel slide lp-hcar" data-bs-ride="carousel" data-bs-interval="5000">
    <div class="container">

        <div class="carousel-inner">
            @forelse($slides as $index => $slide)
                @php
                    $title = trim(strip_tags(str_replace('&nbsp;', '', $slide['title'] ?? '')));
                    $subtitle = trim(strip_tags(str_replace('&nbsp;', '', $slide['subtitle'] ?? '')));
                    $cta = trim(strip_tags(str_replace('&nbsp;', '', $slide['cta_text'] ?? '')));
                    $cta2 = trim(strip_tags(str_replace('&nbsp;', '', $slide['cta2_text'] ?? '')));
                @endphp
                <div class="carousel-item {{ $index == 0 ? 'active' : '' }}">

                    @if(!empty($title) || !empty($subtitle))
                        <div class="lp-hcar-caption">
                            @if(!empty($title))
                                <h1 class="animated fadeInDown">{{ $title }}</h1>
                            @endif
                            @if(!empty($subtitle))
                                <p class="animated fadeInUp">{{ $subtitle }}</p>
                            @endif
                        </div>
                    @endif

                    <div class="lp-hcar-wrapper mx-auto">
                        <img src="{{ $slide['image'] ?? asset('images/default-hero.jpg') }}" class="d-block w-100" alt="{{ $title ?: 'Slide' }}">

                        @if(count($slides) > 1)
                            <button class="carousel-control-prev" type="button" data-bs-target="#{{ $id }}" data-bs-slide="prev">
                                <span class="carousel-control-prev-icon" aria-hidden="true"></span>
                                <span class="visually-hidden">Previous</span>
                            </button>
                            <button class="carousel-control-next" type="button" data-bs-target="#{{ $id }}" data-bs-slide="next">
                                <span class="carousel-control-next-icon" aria-hidden="true"></span>
                                <span class="visually-hidden">Next</span>
                            </button>
                        @endif
                    </div>

                    @if(!empty($cta) || !empty($cta2))
                        <div class="lp-hcar-ctas animated fadeInUp delay-1s d-flex justify-content-center flex-wrap gap-3">
                            @if(!empty($cta))
                                <a href="{{ $slide['cta_link'] ?? '#' }}" class="lp-btn" style="padding: .7rem 2rem;">{{ $cta }}</a>
                            @endif
                            @if(!empty($cta2))
                                <a href="{{ $slide['cta2_link'] ?? '#' }}" class="lp-hcar-ghost">{{ $cta2 }}</a>
                            @endif
                        </div>
                    @endif

                </div>
            @empty
                {{-- Default slide if none exist --}}
                <div class="carousel-item active">
                    <div class="lp-hcar-caption">
                        <h1>Welcome to Our School</h1>
                        <p>Add slides in the admin panel to customize this section.</p>
                    </div>
                    <div class="lp-hcar-wrapper lp-hcar-empty mx-auto"></div>
                </div>
            @endforelse
        </div>

    </div>
</section>

<script>
    document.addEventListener("DOMContentLoaded", function() {
        var carouselElement = document.getElementById('{{ $id }}');
        if (!carouselElement) return;

        // Only start autoplay if we have more than 1 slide
        var slideCount = carouselElement.querySelectorAll('.carousel-item').length;
        if (slideCount <= 1) return;

        var startCarousel = function() {
            if (typeof window.bootstrap !== 'undefined') {
                var carousel = window.bootstrap.Carousel.getInstance(carouselElement);
                if (!carousel) {
                    carousel = new window.bootstrap.Carousel(carouselElement, {
                        interval: 3000,
                        pause: "hover",
                        ride: "carousel"
                    });
                }
                carousel.cycle();
            } else if (typeof window.jQuery !== 'undefined' && typeof window.jQuery.fn.carousel !== 'undefined') {
                window.jQuery(carouselElement).carousel({
                    interval: 3000,
                    pause: "hover",
                    ride: "carousel"
                });
                window.jQuery(carouselElement).carousel('cycle');
            } else {
                // Vanilla JS fallback if framework isn't loaded yet
                setInterval(function() {
                    var nextBtn = carouselElement.querySelector('.carousel-control-next');
                    if(nextBtn) nextBtn.click();
                }, 2000);
            }
        };

        // Delay slightly to ensure Bootstrap has fully parsed the DOM
        setTimeout(startCarousel, 500);
    });
</script>
