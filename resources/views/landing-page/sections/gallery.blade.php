@php
    $title = $section->title ?? 'Our Gallery';
    $subtitle = $section->subtitle ?? 'Moments captured at our school.';
    $images = $section->content['images'] ?? [];
@endphp

@once('lp-gallery-css')
<style>
    .gallery-section {
        background-color: #fff;
        padding: var(--sect-pad) 0;
    }
    .masonry-grid {
        column-count: 3;
        column-gap: 1.5rem;
    }
    @media (max-width: 992px) {
        .masonry-grid {
            column-count: 2;
        }
    }
    @media (max-width: 576px) {
        .masonry-grid {
            column-count: 1;
        }
    }
    .masonry-item {
        break-inside: avoid;
        margin-bottom: 1.5rem;
        position: relative;
        overflow: hidden;
        border-radius: var(--r-card);
        cursor: pointer;
        transition: transform 0.3s ease;
    }
    .masonry-item img {
        width: 100%;
        height: auto;
        display: block;
        transition: transform 0.5s ease;
    }
    .masonry-item:hover {
        transform: translateY(-5px);
        box-shadow: 0 10px 30px rgba(0,0,0,0.15);
    }
    .masonry-item:hover img {
        transform: scale(1.05); /* Slight zoom on hover */
    }
    .masonry-caption {
        position: absolute;
        bottom: 0;
        left: 0;
        right: 0;
        background: linear-gradient(to top, rgba(0,0,0,0.8), transparent);
        padding: 1.5rem;
        color: white;
        opacity: 0;
        transition: opacity 0.3s ease;
    }
    .masonry-item:hover .masonry-caption {
        opacity: 1;
    }
</style>
@endonce

<section id="gallery" class="gallery-section">
    <div class="container">
        <x-landing.section-head
            :eyebrow="$section->content['eyebrow'] ?? 'Gallery'"
            :title="$title"
            :subtitle="$subtitle" />

        @if(!empty($images))
            <div class="masonry-grid">
                @foreach($images as $img)
                    @if(!empty($img['image']))
                        <div class="masonry-item shadow-sm">
                            <img src="{{ $img['image'] }}" alt="{{ $img['caption'] ?? 'Gallery Image' }}" loading="lazy">
                            @if(!empty($img['caption']))
                                <div class="masonry-caption">
                                    <p class="mb-0 fw-bold">{{ $img['caption'] }}</p>
                                </div>
                            @endif
                        </div>
                    @endif
                @endforeach
            </div>
        @else
             <div class="text-center py-5">
                <i class="fas fa-images fa-4x text-muted mb-3"></i>
                <p class="text-muted">No images added to the gallery yet.</p>
            </div>
        @endif
    </div>
</section>
