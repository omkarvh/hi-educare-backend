@once('lp-app_download_grid-css')
<style>
    .lp-appgrid { padding: var(--sect-pad) 0; position: relative; overflow: hidden; }
    .lp-appgrid .lp-app-card {
        text-align: center;
        padding: 1.5rem 1rem;
        height: 100%;
        display: flex;
        flex-direction: column;
    }
    .lp-appgrid .lp-app-icon {
        width: 68px;
        height: 68px;
        font-size: 1.7rem;
        border-radius: 50%;
        margin: 0 auto 1.1rem;
        transition: transform .25s ease, background-color .25s ease, color .25s ease;
    }
    .lp-appgrid .lp-app-card:hover .lp-app-icon {
        background: var(--primary);
        color: #fff;
        transform: scale(1.08) rotate(5deg);
    }
    .lp-appgrid .lp-app-card h5 {
        font-family: var(--font-head);
        font-weight: 600;
        font-size: 1rem;
        color: var(--dark);
    }
    .lp-appgrid .lp-app-card p { color: var(--muted); }
    @media (max-width: 576px) {
        .lp-appgrid .lp-app-icon { width: 50px; height: 50px; font-size: 1.25rem; }
    }
</style>
@endonce

<section class="lp-appgrid"
    style="{{ $section->background_image ? 'background-image: url(' . \App\Support\Media::url($section->background_image) . '); background-size: cover; background-position: center;' : 'background-color: var(--bg-soft);' }}">
    <div class="container position-relative" style="z-index: 1;">
        <x-landing.section-head
            :eyebrow="$section->subtitle"
            :title="$section->title"
            :subtitle="$section->content['description'] ?? null" />

        <div class="row g-3 g-md-4 row-cols-2 row-cols-lg-4">
            @if(isset($section->content['apps']) && is_array($section->content['apps']))
                @foreach($section->content['apps'] as $app)
                    <div class="col">
                        <div class="lp-card lp-app-card">
                            <span class="lp-icon-tile lp-app-icon"><i class="{{ $app['icon'] ?? 'fas fa-mobile-alt' }}"></i></span>
                            <h5 class="mb-2">{{ $app['name'] }}</h5>
                            <p class="small mb-3 flex-grow-1 d-none d-sm-block">{{ $app['desc'] ?? '' }}</p>
                            <a href="{{ $app['link'] ?? '#' }}" class="lp-btn w-100 mt-auto" style="padding: .5rem 1rem; font-size: .85rem;">
                                <i class="fas fa-download me-1"></i> <span class="d-none d-sm-inline">Download</span><span class="d-inline d-sm-none">Get</span>
                            </a>
                        </div>
                    </div>
                @endforeach
            @endif
        </div>
    </div>
</section>
