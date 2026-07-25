@php
    $content = is_array($section->content) ? $section->content : [];
    $title = $section->title ?? 'Transform School Management';
    $subtitle = $section->subtitle ?? 'Experience the future of education...';
    $ctaTextPrimary = $content['cta_text_primary'] ?? 'Register Your School';
    $ctaLinkPrimary = $content['cta_link_primary'] ?? route('register');
    $ctaTextSecondary = $content['cta_text_secondary'] ?? 'View Demo';
    $ctaLinkSecondary = $content['cta_link_secondary'] ?? '#contact';
    $eyebrow = $content['eyebrow'] ?? '';

    // Right-side illustration (stored as background_image for legacy reasons)
    $bgImage = $section->background_image ? \App\Support\Media::url($section->background_image) : '';

    // One {highlighted} word in the brand color
    $titleHtml = preg_replace('/\{(.+?)\}/', '<span class="lp-accent">$1</span>', e($title));
@endphp

@once('lp-hero-css')
<style>
    .lp-hero {
        position: relative;
        background: var(--bg-soft);
        padding: var(--sect-pad) 0;
        overflow: hidden;
    }
    .lp-hero::before {
        content: '';
        position: absolute;
        top: -20%;
        right: -10%;
        width: 55%;
        height: 80%;
        background: radial-gradient(closest-side, var(--p-soft), transparent);
        pointer-events: none;
    }
    .lp-hero .lp-hero-inner { position: relative; }
    .lp-hero h1 {
        font-family: var(--font-head);
        font-weight: 700;
        color: var(--dark);
        font-size: clamp(2rem, 1.2rem + 2.8vw, 3.4rem);
        line-height: 1.15;
    }
    .lp-hero h1 .lp-accent { color: var(--primary); }
    .lp-hero .lp-hero-lead {
        color: var(--muted);
        font-size: clamp(1rem, .9rem + .4vw, 1.2rem);
        margin: 1.25rem 0 1.75rem;
        max-width: 540px;
    }
    .lp-hero .lp-hero-ctas { display: flex; flex-wrap: wrap; gap: .75rem; }
    .lp-hero .lp-hero-img img {
        max-width: 100%;
        height: auto;
        border-radius: var(--r-card);
    }
    @media (max-width: 991px) {
        .lp-hero { text-align: center; }
        .lp-hero .lp-hero-lead { margin-left: auto; margin-right: auto; }
        .lp-hero .lp-hero-ctas { justify-content: center; }
    }
</style>
@endonce

<section id="hero" class="lp-hero">
    <div class="container lp-hero-inner">
        <div class="row align-items-center gy-5">
            <div class="col-lg-6">
                @if($eyebrow)
                    <span class="lp-eyebrow">{{ $eyebrow }}</span>
                @endif
                <h1>{!! $titleHtml !!}</h1>
                <p class="lp-hero-lead">{{ $subtitle }}</p>
                <div class="lp-hero-ctas">
                    <a href="{{ $ctaLinkPrimary }}" class="lp-btn">{{ $ctaTextPrimary }}</a>
                    <a href="{{ $ctaLinkSecondary }}" class="lp-btn-ghost">{{ $ctaTextSecondary }}</a>
                </div>
            </div>
            @if($bgImage)
                <div class="col-lg-6 lp-hero-img d-none d-lg-block">
                    <img src="{{ $bgImage }}" alt="{{ strip_tags(str_replace(['{', '}'], '', $title)) }}">
                </div>
            @endif
        </div>
    </div>
</section>
