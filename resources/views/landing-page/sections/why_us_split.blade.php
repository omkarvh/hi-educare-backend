@php
    $content = $section->content ?? [];
    $points = $content['points'] ?? [];
    $image = !empty($content['image']) ? \App\Support\Media::url($content['image']) : '';
@endphp

@once('lp-why_us_split-css')
<style>
    .lp-why { padding: var(--sect-pad) 0; background: var(--bg-soft); }
    .lp-why .lp-why-point { display: flex; gap: 1rem; margin-bottom: 1.5rem; }
    .lp-why .lp-why-num {
        width: 40px;
        height: 40px;
        border-radius: var(--r-chip);
        background: var(--p-soft);
        color: var(--primary);
        font-family: var(--font-head);
        font-weight: 800;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }
    .lp-why .lp-why-point h5 {
        font-family: var(--font-head);
        font-weight: 600;
        font-size: 1.05rem;
        color: var(--dark);
        margin-bottom: .25rem;
    }
    .lp-why .lp-why-point p { color: var(--muted); margin: 0; }
    .lp-why .lp-why-img {
        border-radius: var(--r-card);
        box-shadow: var(--shadow-pop);
        max-width: 100%;
    }
    .lp-why .lp-why-img-placeholder {
        border-radius: var(--r-card);
        background: linear-gradient(150deg, var(--p-soft), #fff);
        border: 1px solid var(--p-border);
        min-height: 340px;
        display: flex;
        align-items: center;
        justify-content: center;
        color: var(--primary);
        font-size: 3rem;
    }
</style>
@endonce

<section class="lp-why">
    <div class="container">
        <div class="row align-items-center gy-5">
            <div class="col-lg-6">
                @if($image)
                    <img src="{{ $image }}" alt="{{ strip_tags(str_replace(['{', '}'], '', $section->title)) }}" class="lp-why-img">
                @else
                    <div class="lp-why-img-placeholder"><i class="fas fa-school"></i></div>
                @endif
            </div>
            <div class="col-lg-6">
                <x-landing.section-head
                    align="left"
                    :eyebrow="$content['eyebrow'] ?? 'Why Choose Us'"
                    :title="$section->title"
                    :subtitle="$section->subtitle" />

                @foreach($points as $i => $point)
                    <div class="lp-why-point">
                        <span class="lp-why-num">{{ $i + 1 }}</span>
                        <div>
                            <h5>{{ $point['title'] ?? '' }}</h5>
                            <p>{{ $point['description'] ?? '' }}</p>
                        </div>
                    </div>
                @endforeach

                @if(!empty($content['cta_text']))
                    <a href="{{ url($content['cta_link'] ?? '/register') }}" class="lp-btn mt-2">{{ $content['cta_text'] }}</a>
                @endif
            </div>
        </div>
    </div>
</section>
