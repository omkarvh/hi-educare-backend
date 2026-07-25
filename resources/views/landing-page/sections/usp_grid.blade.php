@once('lp-usp_grid-css')
<style>
    .lp-usp { padding: var(--sect-pad) 0; position: relative; overflow: hidden; }
    .lp-usp .lp-usp-tile {
        padding: 1.5rem 1rem;
        text-align: center;
        height: 100%;
    }
    .lp-usp .lp-usp-tile h6 {
        font-family: var(--font-head);
        font-weight: 600;
        font-size: .9rem;
        color: var(--dark);
        margin: .9rem 0 0;
    }
</style>
@endonce

<section id="usp-grid" class="lp-usp"
    style="{{ $section->background_image ? 'background-image: url(' . \App\Support\Media::url($section->background_image) . '); background-size: cover; background-position: center;' : '' }}">
    <div class="container">
        <x-landing.section-head
            :eyebrow="$section->subtitle"
            :title="$section->title"
            :subtitle="$section->content['description'] ?? null" />

        <div class="row g-4 row-cols-2 row-cols-md-4 row-cols-lg-6">
            @if(isset($section->content['modules']))
                @foreach($section->content['modules'] as $module)
                    <div class="col">
                        <div class="lp-card lp-usp-tile">
                            <span class="lp-icon-tile"><i class="{{ $module['icon'] ?? 'fas fa-star' }}"></i></span>
                            <h6>{{ $module['title'] }}</h6>
                        </div>
                    </div>
                @endforeach
            @endif
        </div>
    </div>
</section>
