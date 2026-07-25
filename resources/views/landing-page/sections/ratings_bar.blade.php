@php
    $items = $section->content['items'] ?? [];
    $overall = $section->content['overall'] ?? '4.8';
@endphp

@once('lp-ratings_bar-css')
<style>
    .lp-ratings { padding: var(--sect-pad) 0; background: var(--bg-soft); }
    .lp-ratings .lp-rating-card {
        text-align: center;
        padding: 1.4rem 1rem;
        height: 100%;
    }
    .lp-ratings .lp-rating-icon { margin-bottom: .8rem; }
    .lp-ratings .lp-rating-score {
        font-family: var(--font-head);
        font-weight: 800;
        font-size: 1.6rem;
        color: var(--dark);
    }
    .lp-ratings .lp-rating-stars { color: #f59e0b; font-size: .8rem; letter-spacing: 2px; }
    .lp-ratings .lp-rating-platform { color: var(--muted); font-weight: 700; font-size: .82rem; margin-top: .35rem; }
</style>
@endonce

<section class="lp-ratings">
    <div class="container">
        <x-landing.section-head
            :eyebrow="$section->content['eyebrow'] ?? '⭐ Trusted Reviews'"
            :title="$section->title"
            :subtitle="$section->subtitle" />

        <div class="row g-3 justify-content-center row-cols-2 row-cols-md-4">
            @foreach($items as $item)
                <div class="col">
                    <div class="lp-card lp-rating-card">
                        <span class="lp-icon-tile lp-rating-icon"><i class="{{ $item['icon'] ?? 'fas fa-star' }}"></i></span>
                        <div class="lp-rating-score">{{ $item['rating'] ?? $overall }}</div>
                        <div class="lp-rating-stars">
                            @for($i = 0; $i < 5; $i++)<i class="fas fa-star"></i>@endfor
                        </div>
                        <div class="lp-rating-platform">{{ $item['platform'] ?? '' }}</div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>
