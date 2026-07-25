@php
    $slides = $section->content['slides'] ?? [];
    $autoplay = (int) ($section->content['autoplay'] ?? 6000);
    $id = 'lpHeroSlider_' . $section->id;
@endphp

@once('lp-hero_slider-css')
<style>
    .lp-hslider {
        position: relative;
        background: var(--bg-soft);
        overflow: hidden;
    }
    .lp-hslider::before {
        content: '';
        position: absolute;
        top: -25%;
        right: -12%;
        width: 55%;
        height: 90%;
        background: radial-gradient(closest-side, var(--p-soft), transparent);
        pointer-events: none;
    }
    .lp-hslider .carousel-item {
        padding: calc(var(--sect-pad) * 1.1) 0 calc(var(--sect-pad) * 1.35);
    }
    /* Smooth crossfade instead of a jumpy slide */
    .lp-hslider .carousel-item { transition: opacity .8s ease; }
    .lp-hslider .lp-hs-eyebrow { margin-bottom: 1.1rem; }
    .lp-hslider h2 {
        font-family: var(--font-head);
        font-weight: 700;
        color: var(--dark);
        font-size: clamp(2rem, 1.2rem + 2.6vw, 3.3rem);
        line-height: 1.14;
        margin-bottom: 1.1rem;
    }
    .lp-hslider h2 .lp-accent { color: var(--primary); }
    .lp-hslider .lp-hs-lead {
        color: var(--muted);
        font-size: clamp(1rem, .9rem + .35vw, 1.18rem);
        max-width: 520px;
        margin-bottom: 1.75rem;
    }
    .lp-hslider .lp-hs-ctas { display: flex; flex-wrap: wrap; gap: .75rem; }
    .lp-hslider .lp-hs-media { position: relative; }
    .lp-hslider .lp-hs-media img {
        width: 100%;
        height: auto;
        border-radius: var(--r-card);
        box-shadow: var(--shadow-pop);
    }
    .lp-hslider .lp-hs-media-placeholder {
        border-radius: var(--r-card);
        background: linear-gradient(150deg, var(--p-soft), #fff);
        border: 1px solid var(--p-border);
        min-height: 320px;
        display: flex;
        align-items: center;
        justify-content: center;
        color: var(--primary);
        font-size: 3rem;
    }
    /* Controls: elongating dot pills + circular ghost arrows, bottom of section */
    .lp-hslider .lp-hs-controls {
        position: absolute;
        bottom: clamp(1.25rem, 3vh, 2rem);
        left: 0;
        right: 0;
        z-index: 5;
    }
    .lp-hslider .lp-hs-controls .container {
        display: flex;
        align-items: center;
        justify-content: space-between;
    }
    .lp-hslider .lp-hs-dots { display: flex; gap: 8px; }
    .lp-hslider .lp-hs-dot {
        width: 10px;
        height: 10px;
        border-radius: var(--r-pill);
        border: none;
        background: var(--p-border);
        padding: 0;
        cursor: pointer;
        transition: width .3s ease, background-color .3s ease;
    }
    .lp-hslider .lp-hs-dot.active { width: 28px; background: var(--primary); }
    .lp-hslider .lp-hs-arrows { display: flex; gap: 8px; }
    .lp-hslider .lp-hs-arrow {
        width: 40px;
        height: 40px;
        border-radius: 50%;
        border: 1px solid var(--border);
        background: #fff;
        color: var(--muted);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        transition: color .2s, border-color .2s, background-color .2s;
    }
    .lp-hslider .lp-hs-arrow:hover { color: var(--primary); border-color: var(--primary); background: var(--p-soft); }
    @media (max-width: 991px) {
        .lp-hslider .carousel-item { text-align: center; }
        .lp-hslider .lp-hs-lead { margin-left: auto; margin-right: auto; }
        .lp-hslider .lp-hs-ctas { justify-content: center; }
        .lp-hslider .lp-hs-media { margin-top: 2.5rem; }
    }
    @media (prefers-reduced-motion: reduce) {
        .lp-hslider .carousel-item { transition: none; }
    }
</style>
@endonce

<section id="{{ $id }}" class="lp-hslider carousel carousel-fade slide" data-bs-ride="{{ count($slides) > 1 ? 'carousel' : 'false' }}" data-bs-interval="{{ $autoplay }}">
    <div class="carousel-inner">
        @forelse($slides as $index => $slide)
            @php
                $slideTitle = preg_replace('/\{(.+?)\}/', '<span class="lp-accent">$1</span>', e($slide['title'] ?? ''));
                $slideImage = !empty($slide['image'])
                    ? (str_starts_with($slide['image'], 'http') ? $slide['image'] : \App\Support\Media::url($slide['image']))
                    : '';
            @endphp
            <div class="carousel-item {{ $index === 0 ? 'active' : '' }}">
                <div class="container position-relative">
                    <div class="row align-items-center gy-4">
                        <div class="col-lg-6">
                            @if(!empty($slide['eyebrow']))
                                <span class="lp-eyebrow lp-hs-eyebrow">{{ $slide['eyebrow'] }}</span>
                            @endif
                            <h2>{!! $slideTitle !!}</h2>
                            @if(!empty($slide['description']))
                                <p class="lp-hs-lead">{{ $slide['description'] }}</p>
                            @endif
                            <div class="lp-hs-ctas">
                                @if(!empty($slide['cta_text']))
                                    <a href="{{ url($slide['cta_link'] ?? '/register') }}" class="lp-btn">{{ $slide['cta_text'] }}</a>
                                @endif
                                @if(!empty($slide['cta2_text']))
                                    <a href="{{ url($slide['cta2_link'] ?? '/#contact') }}" class="lp-btn-ghost">{{ $slide['cta2_text'] }}</a>
                                @endif
                            </div>
                        </div>
                        <div class="col-lg-6 lp-hs-media">
                            @if($slideImage)
                                <img src="{{ $slideImage }}" alt="{{ strip_tags(str_replace(['{', '}'], '', $slide['title'] ?? 'Slide')) }}">
                            @else
                                <div class="lp-hs-media-placeholder"><i class="fas fa-images"></i></div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        @empty
            <div class="carousel-item active">
                <div class="container text-center">
                    <h2>Add slides to this slider</h2>
                    <p class="lp-hs-lead mx-auto">Edit this section in the admin panel to add your first slide.</p>
                </div>
            </div>
        @endforelse
    </div>

    @if(count($slides) > 1)
        <div class="lp-hs-controls">
            <div class="container">
                <div class="lp-hs-dots" role="tablist">
                    @foreach($slides as $index => $slide)
                        <button type="button" class="lp-hs-dot {{ $index === 0 ? 'active' : '' }}" data-bs-target="#{{ $id }}" data-bs-slide-to="{{ $index }}" aria-label="Slide {{ $index + 1 }}"></button>
                    @endforeach
                </div>
                <div class="lp-hs-arrows">
                    <button type="button" class="lp-hs-arrow" data-bs-target="#{{ $id }}" data-bs-slide="prev" aria-label="Previous slide"><i class="fas fa-arrow-left"></i></button>
                    <button type="button" class="lp-hs-arrow" data-bs-target="#{{ $id }}" data-bs-slide="next" aria-label="Next slide"><i class="fas fa-arrow-right"></i></button>
                </div>
            </div>
        </div>

        <script>
            document.addEventListener('DOMContentLoaded', function () {
                var el = document.getElementById('{{ $id }}');
                if (!el) return;
                // Keep the custom dot pills in sync with the carousel
                el.addEventListener('slid.bs.carousel', function (e) {
                    el.querySelectorAll('.lp-hs-dot').forEach(function (dot, i) {
                        dot.classList.toggle('active', i === e.to);
                    });
                });
            });
        </script>
    @endif
</section>
