@php
    $title = $section->title ?? 'See It In Action';
    $subtitle = $section->subtitle ?? 'Watch our platform demo videos to explore features before you buy.';
    $content = is_array($section->content) ? $section->content : [];
    $videos = $content['videos'] ?? [];
    $bgStyle = $content['bg_style'] ?? 'gradient'; // gradient | solid | pattern | image
    $bgImage = $content['bg_image'] ?? '';
    $sectionId = 'demo-videos';
    $videoCount = count($videos);
    $useCarousel = $videoCount > 3;

    // Robust YouTube ID extractor — handles ALL known URL patterns:
    // youtube.com/watch?v=ID, youtube.com/watch?si=xxx&v=ID, youtube.com/embed/ID,
    // youtube.com/shorts/ID, youtube.com/live/ID, youtube.com/v/ID, youtu.be/ID
    $extractYouTubeId = function(string $url): ?string {
        if (empty($url)) return null;

        // Pattern 1: query param ?v=ID (works regardless of param position)
        if (preg_match('/[?&]v=([a-zA-Z0-9_-]{11})/', $url, $m)) {
            return $m[1];
        }
        // Pattern 2: path-based — /embed/, /shorts/, /live/, /v/
        if (preg_match('/youtube\.com\/(?:embed|shorts|live|v)\/([a-zA-Z0-9_-]{11})/', $url, $m)) {
            return $m[1];
        }
        // Pattern 3: youtu.be/ID
        if (preg_match('/youtu\.be\/([a-zA-Z0-9_-]{11})/', $url, $m)) {
            return $m[1];
        }
        return null;
    };

    // Process each video once and attach computed fields
    $processedVideos = [];
    foreach ($videos as $vIdx => $video) {
        $videoUrl   = $video['url'] ?? '';
        $thumbnail  = trim($video['thumbnail'] ?? '');
        $ytId       = $extractYouTubeId($videoUrl);

        // Only trust custom thumbnail if it looks like a real URL or path
        if (!empty($thumbnail) && !preg_match('#^(https?://|/)#i', $thumbnail)) {
            $thumbnail = ''; // Discard garbage/partial text
        }

        // Auto-generate YouTube thumbnail (hqdefault always exists)
        if (empty($thumbnail) && $ytId) {
            $thumbnail = 'https://img.youtube.com/vi/' . $ytId . '/hqdefault.jpg';
        }

        // Convert to embed format
        $embedUrl = $videoUrl;
        if ($ytId) {
            $embedUrl = 'https://www.youtube.com/embed/' . $ytId . '?autoplay=1&rel=0';
        } elseif (preg_match('/vimeo\.com\/(\d+)/', $videoUrl, $m)) {
            $embedUrl = 'https://player.vimeo.com/video/' . $m[1] . '?autoplay=1';
        }

        $isDirectVideo = preg_match('/\.(mp4|webm|ogg)(\?|$)/i', $videoUrl);

        $processedVideos[] = array_merge($video, [
            'thumbnail'     => $thumbnail,
            'embed_url'     => $embedUrl,
            'is_direct'     => (bool) $isDirectVideo,
            'yt_id'         => $ytId,
        ]);
    }
@endphp

@once('lp-demo_videos-css')
<style>
    .demo-videos-section {
        position: relative;
        padding: var(--sect-pad) 0;
        overflow: hidden;
    }

    .demo-videos-section.bg-gradient-style {
        background: linear-gradient(135deg, var(--dark) 0%, color-mix(in srgb, var(--dark), var(--primary) 25%) 50%, color-mix(in srgb, var(--dark), #fff 5%) 100%);
    }

    .demo-videos-section.bg-solid-style {
        background: var(--dark);
    }

    .demo-videos-section.bg-pattern-style {
        background: var(--dark);
        background-image:
            radial-gradient(circle at 20% 50%, rgba(99, 102, 241, 0.08) 0%, transparent 50%),
            radial-gradient(circle at 80% 20%, rgba(139, 92, 246, 0.08) 0%, transparent 50%),
            radial-gradient(circle at 60% 80%, rgba(59, 130, 246, 0.06) 0%, transparent 50%);
    }

    .demo-videos-section.bg-image-style {
        background-size: cover;
        background-position: center;
        background-repeat: no-repeat;
        background-attachment: fixed;
    }

    .demo-videos-section.bg-image-style .dv-bg-overlay {
        position: absolute;
        inset: 0;
        background: rgba(15, 23, 42, 0.85);
        z-index: 0;
    }

    .demo-videos-section .container {
        position: relative;
        z-index: 1;
    }

    /* Floating orbs background */
    .demo-videos-section::before,
    .demo-videos-section::after {
        content: '';
        position: absolute;
        border-radius: 50%;
        filter: blur(80px);
        opacity: 0.15;
        pointer-events: none;
        z-index: 0;
    }

    .demo-videos-section::before {
        width: 500px;
        height: 500px;
        background: var(--primary);
        top: -100px;
        left: -150px;
        animation: dv-float-orb 12s ease-in-out infinite alternate;
    }

    .demo-videos-section::after {
        width: 400px;
        height: 400px;
        background: var(--primary);
        bottom: -100px;
        right: -150px;
        animation: dv-float-orb 10s ease-in-out 2s infinite alternate-reverse;
    }

    @keyframes dv-float-orb {
        0% { transform: translate(0, 0) scale(1); }
        100% { transform: translate(40px, -30px) scale(1.15); }
    }

    .demo-videos-section .container {
        position: relative;
        z-index: 1;
    }

    /* Section Header */
    .dv-section-badge {
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
        background: rgba(99, 102, 241, 0.15);
        border: 1px solid rgba(99, 102, 241, 0.3);
        color: color-mix(in srgb, var(--primary), #fff 45%);
        padding: 0.4rem 1.2rem;
        border-radius: 50px;
        font-size: 0.8rem;
        font-weight: 600;
        letter-spacing: 1px;
        text-transform: uppercase;
        margin-bottom: 1.5rem;
        animation: dv-fadeInUp 0.6s ease-out;
    }

    .dv-section-badge i {
        font-size: 0.7rem;
    }

    .dv-section-title {
        color: #ffffff;
        font-size: 2.8rem;
        font-weight: 800;
        line-height: 1.2;
        margin-bottom: 1rem;
        letter-spacing: -0.5px;
        animation: dv-fadeInUp 0.6s ease-out 0.15s both;
    }

    .dv-section-title .dv-gradient-text {
        background: linear-gradient(135deg, color-mix(in srgb, var(--primary), #fff 25%), color-mix(in srgb, var(--primary), #fff 35%), var(--secondary));
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        background-clip: text;
    }

    .dv-section-subtitle {
        color: rgba(255,255,255,.6);
        font-size: 1.15rem;
        max-width: 620px;
        margin: 0 auto 3.5rem;
        animation: dv-fadeInUp 0.6s ease-out 0.3s both;
    }

    @keyframes dv-fadeInUp {
        from { opacity: 0; transform: translateY(25px); }
        to { opacity: 1; transform: translateY(0); }
    }

    /* ====== CAROUSEL WRAPPER ====== */
    .dv-carousel-wrapper {
        position: relative;
    }

    .dv-carousel-track {
        display: flex;
        gap: 1.5rem;
        overflow-x: auto;
        scroll-behavior: smooth;
        scroll-snap-type: x mandatory;
        -ms-overflow-style: none;
        scrollbar-width: none;
        padding-bottom: 1rem;
    }

    .dv-carousel-track::-webkit-scrollbar {
        display: none;
    }

    .dv-carousel-track .dv-carousel-slide {
        flex: 0 0 calc(33.333% - 1rem);
        scroll-snap-align: start;
        min-width: 320px;
    }

    @media (max-width: 992px) {
        .dv-carousel-track .dv-carousel-slide {
            flex: 0 0 calc(50% - 0.75rem);
            min-width: 300px;
        }
    }

    @media (max-width: 576px) {
        .dv-carousel-track .dv-carousel-slide {
            flex: 0 0 85%;
            min-width: 280px;
        }
    }

    /* Carousel Navigation Arrows */
    .dv-carousel-nav {
        position: absolute;
        top: 50%;
        transform: translateY(-50%);
        width: 52px;
        height: 52px;
        border-radius: 50%;
        background: rgba(99, 102, 241, 0.85);
        backdrop-filter: blur(10px);
        border: 2px solid rgba(255, 255, 255, 0.15);
        color: #fff;
        font-size: 1.1rem;
        display: flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        z-index: 5;
        box-shadow: 0 4px 25px rgba(99, 102, 241, 0.35);
    }

    .dv-carousel-nav:hover {
        background: rgba(99, 102, 241, 1);
        transform: translateY(-50%) scale(1.1);
        box-shadow: 0 4px 35px rgba(99, 102, 241, 0.55);
    }

    .dv-carousel-nav:active {
        transform: translateY(-50%) scale(0.95);
    }

    .dv-carousel-nav.dv-nav-prev {
        left: -26px;
    }

    .dv-carousel-nav.dv-nav-next {
        right: -26px;
    }

    .dv-carousel-nav.dv-nav-disabled {
        opacity: 0.3;
        pointer-events: none;
    }

    @media (max-width: 768px) {
        .dv-carousel-nav.dv-nav-prev { left: -10px; }
        .dv-carousel-nav.dv-nav-next { right: -10px; }
        .dv-carousel-nav { width: 40px; height: 40px; font-size: 0.9rem; }
    }

    /* Carousel Dots Indicator */
    .dv-carousel-dots {
        display: flex;
        justify-content: center;
        gap: 0.5rem;
        margin-top: 2rem;
    }

    .dv-carousel-dot {
        width: 10px;
        height: 10px;
        border-radius: 50%;
        background: rgba(255, 255, 255, 0.2);
        border: none;
        cursor: pointer;
        transition: all 0.3s;
        padding: 0;
    }

    .dv-carousel-dot.active {
        background: color-mix(in srgb, var(--primary), #fff 25%);
        width: 28px;
        border-radius: 10px;
    }

    /* Counter Badge */
    .dv-counter-badge {
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
        color: rgba(255,255,255,.6);
        font-size: 0.85rem;
        font-weight: 500;
        margin-top: 1rem;
    }

    .dv-counter-badge span {
        color: color-mix(in srgb, var(--primary), #fff 25%);
        font-weight: 700;
    }

    /* ====== VIDEO CARD ====== */
    .dv-video-card {
        background: rgba(255, 255, 255, 0.04);
        backdrop-filter: blur(20px);
        -webkit-backdrop-filter: blur(20px);
        border: 1px solid rgba(255, 255, 255, 0.08);
        border-radius: 1.2rem;
        overflow: hidden;
        transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
        cursor: pointer;
        height: 100%;
        display: flex;
        flex-direction: column;
    }

    .dv-video-card:hover {
        transform: translateY(-8px);
        border-color: rgba(99, 102, 241, 0.3);
        box-shadow:
            0 20px 60px rgba(0, 0, 0, 0.3),
            0 0 40px rgba(99, 102, 241, 0.1);
    }

    /* Thumbnail Area */
    .dv-thumbnail-wrapper {
        position: relative;
        padding-top: 56.25%; /* 16:9 ratio */
        overflow: hidden;
        background: linear-gradient(135deg, color-mix(in srgb, var(--dark), var(--primary) 30%), color-mix(in srgb, var(--dark), var(--primary) 35%));
    }

    .dv-thumbnail-wrapper img.dv-thumb-img {
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        object-fit: cover;
        transition: transform 0.6s cubic-bezier(0.4, 0, 0.2, 1);
    }

    .dv-thumb-fallback {
        position: absolute;
        inset: 0;
        background: linear-gradient(135deg, color-mix(in srgb, var(--dark), var(--primary) 30%), color-mix(in srgb, var(--dark), var(--primary) 35%));
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .dv-thumb-fallback i {
        font-size: 3rem;
        color: rgba(255, 255, 255, 0.15);
    }

    .dv-video-card:hover .dv-thumb-img {
        transform: scale(1.08);
    }

    /* Play button overlay */
    .dv-play-overlay {
        position: absolute;
        inset: 0;
        display: flex;
        align-items: center;
        justify-content: center;
        background: rgba(0, 0, 0, 0.25);
        transition: background 0.3s;
    }

    .dv-video-card:hover .dv-play-overlay {
        background: rgba(0, 0, 0, 0.4);
    }

    .dv-play-btn {
        width: 72px;
        height: 72px;
        border-radius: 50%;
        background: rgba(99, 102, 241, 0.85);
        backdrop-filter: blur(10px);
        display: flex;
        align-items: center;
        justify-content: center;
        transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
        box-shadow: 0 0 30px rgba(99, 102, 241, 0.4);
    }

    .dv-play-btn i {
        color: #fff;
        font-size: 1.5rem;
        margin-left: 4px;
    }

    .dv-video-card:hover .dv-play-btn {
        transform: scale(1.15);
        box-shadow: 0 0 50px rgba(99, 102, 241, 0.6);
        background: rgba(99, 102, 241, 1);
    }

    /* Duration badge */
    .dv-duration-badge {
        position: absolute;
        bottom: 12px;
        right: 12px;
        background: rgba(0, 0, 0, 0.75);
        color: #fff;
        font-size: 0.75rem;
        font-weight: 600;
        padding: 3px 10px;
        border-radius: 6px;
        letter-spacing: 0.5px;
    }

    /* Category tag */
    .dv-category-tag {
        position: absolute;
        top: 12px;
        left: 12px;
        background: rgba(99, 102, 241, 0.85);
        color: #fff;
        font-size: 0.7rem;
        font-weight: 700;
        padding: 4px 12px;
        border-radius: 50px;
        text-transform: uppercase;
        letter-spacing: 0.8px;
    }

    /* Card Body */
    .dv-card-body {
        padding: 1.5rem;
        flex: 1;
        display: flex;
        flex-direction: column;
    }

    .dv-card-body h5 {
        color: rgba(255,255,255,.95);
        font-weight: 700;
        font-size: 1.1rem;
        margin-bottom: 0.5rem;
        line-height: 1.4;
        transition: color 0.3s;
    }

    .dv-video-card:hover .dv-card-body h5 {
        color: color-mix(in srgb, var(--primary), #fff 45%);
    }

    .dv-card-body p {
        color: rgba(255,255,255,.6);
        font-size: 0.88rem;
        line-height: 1.6;
        margin-bottom: auto;
    }

    .dv-card-footer {
        padding: 0 1.5rem 1.5rem;
        display: flex;
        align-items: center;
        justify-content: space-between;
    }

    .dv-watch-label {
        color: color-mix(in srgb, var(--primary), #fff 25%);
        font-size: 0.82rem;
        font-weight: 600;
        display: flex;
        align-items: center;
        gap: 0.4rem;
        transition: gap 0.3s;
    }

    .dv-video-card:hover .dv-watch-label {
        gap: 0.7rem;
    }

    /* Video Modal */
    .dv-modal-overlay {
        display: none;
        position: fixed;
        inset: 0;
        z-index: 99999;
        background: rgba(0, 0, 0, 0.92);
        backdrop-filter: blur(8px);
        align-items: center;
        justify-content: center;
        padding: 2rem;
        animation: dv-fadeIn 0.3s ease;
    }

    .dv-modal-overlay.active {
        display: flex;
    }

    @keyframes dv-fadeIn {
        from { opacity: 0; }
        to { opacity: 1; }
    }

    .dv-modal-close {
        position: absolute;
        top: 1.5rem;
        right: 1.5rem;
        width: 48px;
        height: 48px;
        border-radius: 50%;
        background: rgba(255, 255, 255, 0.1);
        border: 1px solid rgba(255, 255, 255, 0.2);
        color: #fff;
        font-size: 1.5rem;
        display: flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        transition: all 0.3s;
        z-index: 10;
    }

    .dv-modal-close:hover {
        background: rgba(255, 255, 255, 0.2);
        transform: rotate(90deg);
    }

    .dv-modal-content {
        width: 100%;
        max-width: 960px;
        border-radius: 1rem;
        overflow: hidden;
        box-shadow: 0 25px 80px rgba(0, 0, 0, 0.5);
        animation: dv-scaleIn 0.35s cubic-bezier(0.4, 0, 0.2, 1);
    }

    @keyframes dv-scaleIn {
        from { opacity: 0; transform: scale(0.92); }
        to { opacity: 1; transform: scale(1); }
    }

    .dv-modal-content .dv-embed-container {
        position: relative;
        padding-top: 56.25%;
        background: #000;
    }

    .dv-modal-content .dv-embed-container iframe,
    .dv-modal-content .dv-embed-container video {
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        border: 0;
    }

    /* Empty State */
    .dv-empty-state {
        padding: 4rem 2rem;
        text-align: center;
    }

    .dv-empty-state i {
        font-size: 3.5rem;
        color: rgba(99, 102, 241, 0.3);
        margin-bottom: 1.5rem;
    }

    .dv-empty-state p {
        color: rgba(255,255,255,.5);
        font-size: 1.1rem;
    }

    /* Responsive */
    @media (max-width: 768px) {
        .dv-section-title {
            font-size: 2rem;
        }
        .dv-play-btn {
            width: 56px;
            height: 56px;
        }
        .dv-play-btn i {
            font-size: 1.2rem;
        }
        .demo-videos-section {
            padding: var(--sect-pad) 0;
        }
    }
</style>
@endonce

<section id="{{ $sectionId }}" class="demo-videos-section bg-{{ $bgStyle }}-style"
    @if($bgStyle === 'image' && !empty($bgImage))
        style="background-image: url('{{ str_starts_with($bgImage, 'http') ? $bgImage : \App\Support\Media::url($bgImage) }}');"
    @endif
>
    @if($bgStyle === 'image')
        <div class="dv-bg-overlay"></div>
    @endif
    <div class="container">
        {{-- Section Header --}}
        <div class="text-center">
            <div class="dv-section-badge">
                <i class="fas fa-circle"></i> Product Demo
            </div>
            <h2 class="dv-section-title">
                {!! preg_replace('/\{(.+?)\}/', '<span class="dv-gradient-text">$1</span>', e($title)) !!}
            </h2>
            @if($subtitle)
                <p class="dv-section-subtitle">{{ $subtitle }}</p>
            @endif
        </div>

        @if(!empty($videos))
            @if($useCarousel)
                {{-- ========== CAROUSEL MODE (>3 videos) ========== --}}
                <div class="dv-carousel-wrapper" id="dv-carousel-{{ $sectionId }}">
                    <button class="dv-carousel-nav dv-nav-prev dv-nav-disabled" aria-label="Previous videos">
                        <i class="fas fa-chevron-left"></i>
                    </button>
                    <button class="dv-carousel-nav dv-nav-next" aria-label="Next videos">
                        <i class="fas fa-chevron-right"></i>
                    </button>

                    <div class="dv-carousel-track">
                        @foreach($processedVideos as $vIdx => $pv)
                            @php
                                $thumbnail  = $pv['thumbnail'];
                                $videoTitle = $pv['title'] ?? 'Demo Video';
                                $videoDesc  = $pv['description'] ?? '';
                                $duration   = $pv['duration'] ?? '';
                                $category   = $pv['category'] ?? '';
                                $embedUrl   = $pv['embed_url'];
                                $isDirectVideo = $pv['is_direct'];
                            @endphp

                            <div class="dv-carousel-slide">
                                <div class="dv-video-card" data-video-url="{{ $embedUrl }}" data-video-type="{{ $isDirectVideo ? 'direct' : 'embed' }}">
                                    <div class="dv-thumbnail-wrapper">
                                        @if(!empty($thumbnail))
                                            <img class="dv-thumb-img"
                                                 src="{{ $thumbnail }}"
                                                 alt="{{ $videoTitle }}"
                                                 loading="lazy"
                                                 onerror="this.style.display='none';this.nextElementSibling.style.display='flex';">
                                            <div class="dv-thumb-fallback" style="display:none;">
                                                <i class="fas fa-film"></i>
                                            </div>
                                        @else
                                            <div class="dv-thumb-fallback">
                                                <i class="fas fa-film"></i>
                                            </div>
                                        @endif
                                        <div class="dv-play-overlay">
                                            <div class="dv-play-btn">
                                                <i class="fas fa-play"></i>
                                            </div>
                                        </div>
                                        @if(!empty($duration))
                                            <span class="dv-duration-badge">{{ $duration }}</span>
                                        @endif
                                        @if(!empty($category))
                                            <span class="dv-category-tag">{{ $category }}</span>
                                        @endif
                                    </div>
                                    <div class="dv-card-body">
                                        <h5>{{ $videoTitle }}</h5>
                                        @if(!empty($videoDesc))
                                            <p>{{ $videoDesc }}</p>
                                        @endif
                                    </div>
                                    <div class="dv-card-footer">
                                        <span class="dv-watch-label">
                                            Watch Demo <i class="fas fa-arrow-right"></i>
                                        </span>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    {{-- Dot Indicators --}}
                    <div class="dv-carousel-dots" id="dv-dots-{{ $sectionId }}"></div>

                    {{-- Counter --}}
                    <div class="text-center">
                        <div class="dv-counter-badge">
                            <i class="fas fa-play-circle"></i>
                            <span>{{ $videoCount }}</span> demo videos available — scroll to explore
                        </div>
                    </div>
                </div>
            @else
                {{-- ========== GRID MODE (≤3 videos) ========== --}}
                <div class="row g-4">
                    @foreach($processedVideos as $vIdx => $pv)
                        @php
                            $thumbnail  = $pv['thumbnail'];
                            $videoTitle = $pv['title'] ?? 'Demo Video';
                            $videoDesc  = $pv['description'] ?? '';
                            $duration   = $pv['duration'] ?? '';
                            $category   = $pv['category'] ?? '';
                            $embedUrl   = $pv['embed_url'];
                            $isDirectVideo = $pv['is_direct'];
                            $colSize    = $videoCount <= 2 ? 'col-lg-6' : 'col-lg-4 col-md-6';
                        @endphp

                        <div class="{{ $colSize }}">
                            <div class="dv-video-card" data-video-url="{{ $embedUrl }}" data-video-type="{{ $isDirectVideo ? 'direct' : 'embed' }}">
                                <div class="dv-thumbnail-wrapper">
                                    @if(!empty($thumbnail))
                                        <img class="dv-thumb-img"
                                             src="{{ $thumbnail }}"
                                             alt="{{ $videoTitle }}"
                                             loading="lazy"
                                             onerror="this.style.display='none';this.nextElementSibling.style.display='flex';">
                                        <div class="dv-thumb-fallback" style="display:none;">
                                            <i class="fas fa-film"></i>
                                        </div>
                                    @else
                                        <div class="dv-thumb-fallback">
                                            <i class="fas fa-film"></i>
                                        </div>
                                    @endif
                                    <div class="dv-play-overlay">
                                        <div class="dv-play-btn">
                                            <i class="fas fa-play"></i>
                                        </div>
                                    </div>
                                    @if(!empty($duration))
                                        <span class="dv-duration-badge">{{ $duration }}</span>
                                    @endif
                                    @if(!empty($category))
                                        <span class="dv-category-tag">{{ $category }}</span>
                                    @endif
                                </div>
                                <div class="dv-card-body">
                                    <h5>{{ $videoTitle }}</h5>
                                    @if(!empty($videoDesc))
                                        <p>{{ $videoDesc }}</p>
                                    @endif
                                </div>
                                <div class="dv-card-footer">
                                    <span class="dv-watch-label">
                                        Watch Demo <i class="fas fa-arrow-right"></i>
                                    </span>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        @else
            <div class="dv-empty-state">
                <i class="fas fa-video"></i>
                <p>No demo videos have been added yet.</p>
            </div>
        @endif
    </div>

    {{-- Video Modal --}}
    <div class="dv-modal-overlay" id="dv-modal-{{ $sectionId }}">
        <button class="dv-modal-close" aria-label="Close video">
            <i class="fas fa-times"></i>
        </button>
        <div class="dv-modal-content">
            <div class="dv-embed-container" id="dv-player-{{ $sectionId }}"></div>
        </div>
    </div>
</section>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const sectionId = '{{ $sectionId }}';
    const sectionEl = document.getElementById(sectionId);
    const modal = document.getElementById('dv-modal-' + sectionId);
    const playerContainer = document.getElementById('dv-player-' + sectionId);

    if (!sectionEl || !modal || !playerContainer) return;

    // ===== MODAL: Open on card click =====
    sectionEl.querySelectorAll('.dv-video-card').forEach(function(card) {
        card.addEventListener('click', function() {
            var url = this.getAttribute('data-video-url');
            var type = this.getAttribute('data-video-type');
            if (!url) return;

            if (type === 'direct') {
                playerContainer.innerHTML = '<video controls autoplay style="width:100%;height:100%;"><source src="' + url + '" type="video/mp4">Your browser does not support the video tag.</video>';
            } else {
                playerContainer.innerHTML = '<iframe src="' + url + '" allow="autoplay; fullscreen; picture-in-picture" allowfullscreen></iframe>';
            }

            modal.classList.add('active');
            document.body.style.overflow = 'hidden';
        });
    });

    function closeModal() {
        modal.classList.remove('active');
        playerContainer.innerHTML = '';
        document.body.style.overflow = '';
    }

    modal.querySelector('.dv-modal-close').addEventListener('click', closeModal);
    modal.addEventListener('click', function(e) { if (e.target === modal) closeModal(); });
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape' && modal.classList.contains('active')) closeModal();
    });

    // ===== CAROUSEL LOGIC =====
    var carouselWrapper = document.getElementById('dv-carousel-' + sectionId);
    if (carouselWrapper) {
        var track = carouselWrapper.querySelector('.dv-carousel-track');
        var prevBtn = carouselWrapper.querySelector('.dv-nav-prev');
        var nextBtn = carouselWrapper.querySelector('.dv-nav-next');
        var dotsContainer = document.getElementById('dv-dots-' + sectionId);
        var slides = track.querySelectorAll('.dv-carousel-slide');
        var totalSlides = slides.length;

        // Calculate visible slides dynamically
        function getVisibleCount() {
            var w = window.innerWidth;
            if (w <= 576) return 1;
            if (w <= 992) return 2;
            return 3;
        }

        // Build dots
        function buildDots() {
            dotsContainer.innerHTML = '';
            var visibleCount = getVisibleCount();
            var pages = Math.ceil(totalSlides / visibleCount);
            for (var i = 0; i < pages; i++) {
                var dot = document.createElement('button');
                dot.className = 'dv-carousel-dot' + (i === 0 ? ' active' : '');
                dot.setAttribute('data-page', i);
                dot.setAttribute('aria-label', 'Go to page ' + (i + 1));
                dot.addEventListener('click', function() {
                    var page = parseInt(this.getAttribute('data-page'));
                    var visCount = getVisibleCount();
                    var targetSlide = slides[page * visCount];
                    if (targetSlide) {
                        track.scrollTo({ left: targetSlide.offsetLeft - track.offsetLeft, behavior: 'smooth' });
                    }
                });
                dotsContainer.appendChild(dot);
            }
        }

        buildDots();
        window.addEventListener('resize', buildDots);

        // Update nav state + active dot on scroll
        function updateNavState() {
            var scrollLeft = track.scrollLeft;
            var maxScroll = track.scrollWidth - track.clientWidth;

            prevBtn.classList.toggle('dv-nav-disabled', scrollLeft <= 5);
            nextBtn.classList.toggle('dv-nav-disabled', scrollLeft >= maxScroll - 5);

            // Update dots
            var visibleCount = getVisibleCount();
            var pages = Math.ceil(totalSlides / visibleCount);
            var currentPage = 0;
            if (maxScroll > 0) {
                currentPage = Math.round((scrollLeft / maxScroll) * (pages - 1));
            }
            dotsContainer.querySelectorAll('.dv-carousel-dot').forEach(function(dot, idx) {
                dot.classList.toggle('active', idx === currentPage);
            });
        }

        track.addEventListener('scroll', updateNavState);

        // Arrow click handlers
        prevBtn.addEventListener('click', function() {
            var slideWidth = slides[0].offsetWidth + 24; // 24 = gap
            track.scrollBy({ left: -slideWidth * getVisibleCount(), behavior: 'smooth' });
        });

        nextBtn.addEventListener('click', function() {
            var slideWidth = slides[0].offsetWidth + 24;
            track.scrollBy({ left: slideWidth * getVisibleCount(), behavior: 'smooth' });
        });

        // Touch/swipe support is native via CSS scroll-snap
        // Initial state
        setTimeout(updateNavState, 100);
    }

    // ===== SCROLL ANIMATIONS =====
    var observer = new IntersectionObserver(function(entries) {
        entries.forEach(function(entry) {
            if (entry.isIntersecting) {
                entry.target.style.opacity = '1';
                entry.target.style.transform = 'translateY(0)';
            }
        });
    }, { threshold: 0.1 });

    sectionEl.querySelectorAll('.dv-video-card').forEach(function(card, idx) {
        card.style.opacity = '0';
        card.style.transform = 'translateY(30px)';
        card.style.transition = 'opacity 0.6s ease ' + (idx * 0.1) + 's, transform 0.6s ease ' + (idx * 0.1) + 's';
        observer.observe(card);
    });
});
</script>
