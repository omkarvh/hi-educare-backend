@php
    $apps = $section->content['apps'] ?? [];
@endphp

@once('lp-apps_ecosystem-css')
<style>
    .lp-eco { padding: var(--sect-pad) 0; }
    .lp-eco .lp-eco-card {
        padding: 1.5rem;
        height: 100%;
        display: flex;
        flex-direction: column;
    }
    .lp-eco .lp-eco-head { display: flex; align-items: center; gap: .9rem; margin-bottom: .75rem; }
    .lp-eco .lp-eco-card h5 {
        font-family: var(--font-head);
        font-weight: 600;
        font-size: 1rem;
        color: var(--dark);
        margin: 0;
    }
    .lp-eco .lp-eco-platform {
        display: inline-block;
        background: var(--p-soft);
        color: var(--primary);
        font-weight: 700;
        font-size: .68rem;
        border-radius: var(--r-pill);
        padding: .15rem .6rem;
        margin-top: .25rem;
    }
    .lp-eco .lp-eco-card p { color: var(--muted); font-size: .88rem; margin: 0; }
    .lp-eco .lp-eco-link {
        margin-top: .9rem;
        color: var(--primary);
        font-weight: 700;
        font-size: .85rem;
        text-decoration: none;
    }
</style>
@endonce

<section class="lp-eco">
    <div class="container">
        <x-landing.section-head
            :eyebrow="$section->subtitle"
            :title="$section->title"
            :subtitle="$section->content['description'] ?? null" />

        <div class="row g-3 g-md-4 row-cols-1 row-cols-md-2 row-cols-lg-3">
            @foreach($apps as $app)
                <div class="col">
                    <div class="lp-card lp-eco-card">
                        <div class="lp-eco-head">
                            <span class="lp-icon-tile"><i class="{{ $app['icon'] ?? 'fas fa-cube' }}"></i></span>
                            <div>
                                <h5>{{ $app['name'] ?? '' }}</h5>
                                @if(!empty($app['platform']))
                                    <span class="lp-eco-platform">{{ $app['platform'] }}</span>
                                @endif
                            </div>
                        </div>
                        <p>{{ $app['desc'] ?? '' }}</p>
                        @if(!empty($app['link']))
                            <a href="{{ url($app['link']) }}" class="lp-eco-link">Learn more <i class="fas fa-arrow-right ms-1"></i></a>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>
