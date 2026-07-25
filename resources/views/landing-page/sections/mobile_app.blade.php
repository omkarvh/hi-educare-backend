@php
    $content = $section->content ?? [];
    $bgImage = $content['background_image'] ?? null;
@endphp

@once('lp-mobile_app-css')
<style>
    .lp-mapp { padding: var(--sect-pad) 0; position: relative; overflow: hidden; background: var(--bg-soft); }
    .lp-mapp .lp-mapp-overlay {
        position: absolute;
        inset: 0;
        background: linear-gradient(90deg, #fff 0%, rgba(255, 255, 255, .95) 40%, rgba(255, 255, 255, .4) 100%);
        z-index: 0;
    }
    .lp-mapp .lp-mapp-bg { position: absolute; inset: 0; background-size: cover; background-position: center; z-index: 0; }
    .lp-mapp h2 {
        font-family: var(--font-head);
        font-weight: 700;
        color: var(--dark);
        font-size: clamp(1.8rem, 1.2rem + 2vw, 2.8rem);
        line-height: 1.2;
    }
    .lp-mapp .lp-mapp-lead { color: var(--muted); font-size: clamp(.95rem, .85rem + .3vw, 1.15rem); }
    .lp-mapp .lp-store-btn {
        display: flex;
        align-items: center;
        gap: .8rem;
        background: var(--dark);
        color: #fff;
        border-radius: var(--r-btn);
        padding: .8rem 1.4rem;
        text-decoration: none;
        transition: transform .2s ease, box-shadow .2s ease;
        line-height: 1.1;
    }
    .lp-mapp .lp-store-btn:hover { transform: translateY(-3px); box-shadow: var(--shadow-pop); color: #fff; }
    .lp-mapp .lp-store-btn small { display: block; opacity: .75; font-size: .68rem; }
    .lp-mapp .lp-store-btn .fs-6 { font-family: var(--font-head); font-weight: 700; }
    .lp-mapp .lp-mapp-blob {
        position: absolute;
        top: 50%;
        left: 50%;
        transform: translate(-50%, -50%);
        width: 70%;
        aspect-ratio: 1;
        border-radius: 50%;
        background: radial-gradient(closest-side, var(--p-soft), transparent);
        z-index: 0;
        pointer-events: none;
    }
    .lp-mapp .lp-mapp-shot {
        max-height: 560px;
        transform: rotate(-5deg);
        transition: transform .4s ease;
        border-radius: var(--r-card);
    }
    .lp-mapp .lp-mapp-shot:hover { transform: rotate(0deg); }
    .lp-mapp .lp-mapp-placeholder {
        width: 260px;
        height: 520px;
        margin: 0 auto;
        background: var(--dark);
        border: 10px solid var(--border);
        border-radius: 32px;
        display: flex;
        align-items: center;
        justify-content: center;
        color: #fff;
        position: relative;
        z-index: 1;
    }
    @media (hover: none) {
        .lp-mapp .lp-store-btn:hover, .lp-mapp .lp-mapp-shot:hover { transform: none; }
    }
</style>
@endonce

<section class="lp-mapp" @if($section->background_color) style="background-color: {{ $section->background_color }};" @endif>
    @if($bgImage)
        <div class="lp-mapp-bg" style="background-image: url('{{ $bgImage }}');"></div>
        <div class="lp-mapp-overlay"></div>
    @endif

    <div class="container position-relative" style="z-index: 1;">
        <div class="row align-items-center gy-5">
            <div class="col-lg-6">
                <span class="lp-eyebrow">{{ $section->subtitle ?? 'Mobile App' }}</span>
                <h2 class="mb-3">{{ $section->title }}</h2>
                <p class="lp-mapp-lead mb-4">{{ $content['description'] ?? 'Download our app to manage your school on the go. Available for iOS and Android.' }}</p>

                <div class="d-flex flex-wrap gap-3">
                    @if(!empty($content['ios_link']))
                        <a href="{{ $content['ios_link'] }}" class="lp-store-btn">
                            <i class="fab fa-apple fa-2x"></i>
                            <span><small>Download on the</small><span class="fs-6">App Store</span></span>
                        </a>
                    @endif
                    @if(!empty($content['android_link']))
                        <a href="{{ $content['android_link'] }}" class="lp-store-btn">
                            <i class="fab fa-google-play fa-2x"></i>
                            <span><small>GET IT ON</small><span class="fs-6">Google Play</span></span>
                        </a>
                    @endif
                </div>
            </div>
            <div class="col-lg-6 text-center position-relative">
                @if(!$bgImage)
                    <div class="lp-mapp-blob"></div>
                @endif

                @if(!empty($content['image_url']))
                    <img src="{{ $content['image_url'] }}" alt="Mobile App" class="img-fluid position-relative z-1 lp-mapp-shot">
                @else
                    <div class="lp-mapp-placeholder">
                        <div class="text-center p-4">
                            <i class="fas fa-mobile-alt fa-4x mb-3" style="color: var(--muted);"></i>
                            <h5>App Mockup</h5>
                            <p class="small" style="color: var(--muted);">Upload an image to replace this placeholder.</p>
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </div>
</section>
