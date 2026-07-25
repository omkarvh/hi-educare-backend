@php
    $titleHtml = preg_replace('/\{(.+?)\}/', '<span style="color: var(--primary)">$1</span>', e($section->title));
@endphp

@once('lp-hero_modern_glass-css')
<style>
    .lp-hmg {
        position: relative;
        overflow: hidden;
        background: var(--dark);
        min-height: min(90dvh, 900px);
        display: flex;
        align-items: center;
        padding: var(--sect-pad) 0;
    }
    .lp-hmg .lp-hmg-blobs {
        position: absolute;
        inset: 0;
        z-index: 0;
        filter: blur(80px);
    }
    .lp-hmg .lp-hmg-blob {
        position: absolute;
        border-radius: 50%;
        opacity: .5;
        animation: lp-hmg-move 20s infinite alternate;
    }
    .lp-hmg .lp-hmg-blob-1 { top: 10%; left: 10%; width: 40%; aspect-ratio: 1; background: var(--primary); animation-duration: 25s; }
    .lp-hmg .lp-hmg-blob-2 { bottom: 20%; right: 10%; width: 32%; aspect-ratio: 1; background: var(--secondary); animation-duration: 30s; }
    .lp-hmg .lp-hmg-blob-3 { bottom: 10%; left: 30%; width: 24%; aspect-ratio: 1; background: var(--primary); opacity: .3; animation-duration: 22s; }
    @keyframes lp-hmg-move {
        from { transform: translate(0, 0) scale(1); }
        to { transform: translate(8%, -6%) scale(1.1); }
    }
    .lp-hmg .lp-hmg-grid {
        position: absolute;
        inset: 0;
        background-image: linear-gradient(rgba(255, 255, 255, .03) 1px, transparent 1px), linear-gradient(90deg, rgba(255, 255, 255, .03) 1px, transparent 1px);
        background-size: 50px 50px;
    }
    .lp-hmg .lp-hmg-card {
        position: relative;
        overflow: hidden;
        background: rgba(255, 255, 255, .04);
        backdrop-filter: blur(20px);
        -webkit-backdrop-filter: blur(20px);
        border: 1px solid rgba(255, 255, 255, .1);
        border-radius: calc(var(--r-card) * 1.5);
        box-shadow: 0 25px 50px -12px rgba(0, 0, 0, .5);
        padding: clamp(2rem, 5vw, 3.5rem);
    }
    .lp-hmg .lp-hmg-glow {
        position: absolute;
        top: 0;
        left: 50%;
        transform: translate(-50%, -50%);
        width: 60%;
        height: 50%;
        background: radial-gradient(circle, rgba(var(--primary-rgb), .25) 0%, transparent 70%);
        filter: blur(40px);
        pointer-events: none;
    }
    .lp-hmg .lp-hmg-eyebrow {
        display: inline-flex;
        align-items: center;
        gap: .5rem;
        padding: .35rem 1rem;
        border-radius: var(--r-pill);
        border: 1px solid rgba(var(--primary-rgb), .35);
        background: rgba(var(--primary-rgb), .12);
        color: var(--primary);
        font-weight: 700;
        font-size: .75rem;
        letter-spacing: 2px;
        text-transform: uppercase;
        margin-bottom: 1.5rem;
    }
    .lp-hmg .lp-hmg-dot {
        width: 8px;
        height: 8px;
        border-radius: 50%;
        background: var(--primary);
        animation: lp-hmg-pulse 2s cubic-bezier(.4, 0, .6, 1) infinite;
    }
    @keyframes lp-hmg-pulse { 0%, 100% { opacity: 1; } 50% { opacity: .5; } }
    .lp-hmg h1 {
        font-family: var(--font-head);
        font-weight: 700;
        color: #fff;
        font-size: clamp(2rem, 1.2rem + 3vw, 3.6rem);
        line-height: 1.12;
        margin-bottom: 1.25rem;
    }
    .lp-hmg .lp-hmg-lead {
        color: rgba(255, 255, 255, .75);
        font-size: clamp(1rem, .9rem + .4vw, 1.25rem);
        max-width: 800px;
        margin: 0 auto 2rem;
    }
    .lp-hmg .lp-hmg-ghost {
        display: inline-block;
        color: #fff;
        border: 2px solid rgba(255, 255, 255, .5);
        border-radius: var(--r-btn);
        padding: .75rem 2rem;
        font-weight: 700;
        text-decoration: none;
        transition: border-color .2s, background .2s;
    }
    .lp-hmg .lp-hmg-ghost:hover { border-color: #fff; background: rgba(255, 255, 255, .08); color: #fff; }
    @media (prefers-reduced-motion: reduce) {
        .lp-hmg .lp-hmg-blob, .lp-hmg .lp-hmg-dot { animation: none; }
    }
</style>
@endonce

<section id="hero" class="lp-hmg">
    <div class="lp-hmg-blobs">
        <div class="lp-hmg-blob lp-hmg-blob-1"></div>
        <div class="lp-hmg-blob lp-hmg-blob-2"></div>
        <div class="lp-hmg-blob lp-hmg-blob-3"></div>
    </div>
    <div class="lp-hmg-grid"></div>

    <div class="container position-relative" style="z-index: 2;">
        <div class="row align-items-center justify-content-center">
            <div class="col-lg-10 text-center">
                <div class="lp-hmg-card animate__animated animate__zoomIn">
                    <div class="lp-hmg-glow"></div>

                    @if($section->subtitle)
                        <span class="lp-hmg-eyebrow"><span class="lp-hmg-dot"></span>{{ $section->subtitle }}</span>
                    @endif

                    <h1>{!! $titleHtml !!}</h1>

                    @if(isset($section->content['description']))
                        <p class="lp-hmg-lead">{{ $section->content['description'] }}</p>
                    @endif

                    <div class="d-flex flex-wrap justify-content-center gap-3">
                        @if(isset($section->content['cta_text_primary']))
                            <a href="{{ $section->content['cta_link_primary'] ?? '#' }}" class="lp-btn" style="padding: .75rem 2rem;">
                                {{ $section->content['cta_text_primary'] }}
                            </a>
                        @endif
                        @if(isset($section->content['cta_text_secondary']))
                            <a href="{{ $section->content['cta_link_secondary'] ?? '#' }}" class="lp-hmg-ghost">
                                {{ $section->content['cta_text_secondary'] }}
                            </a>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
