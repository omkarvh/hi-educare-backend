{{-- Call to Action band — fully tokenized (no hardcoded brand colors). --}}
@once('lp-cta-css')
<style>
    .lp-cta-band {
        background: var(--grad);
        border-radius: var(--r-card);
        padding: clamp(2.5rem, 6vh, 4rem) clamp(1.5rem, 4vw, 4rem);
        color: #fff;
        text-align: center;
    }
    .lp-cta-band h2 {
        font-family: var(--font-head);
        font-weight: 700;
        color: #fff;
        font-size: clamp(1.5rem, 1rem + 1.6vw, 2.2rem);
    }
    .lp-cta-band p {
        color: rgba(255, 255, 255, .85);
        max-width: 560px;
        margin: .75rem auto 1.5rem;
    }
    .lp-cta-band .lp-cta-primary {
        display: inline-block;
        background: #fff;
        color: var(--primary);
        font-family: var(--font-head);
        font-weight: 700;
        border-radius: var(--r-btn);
        padding: .75rem 1.8rem;
        text-decoration: none;
        transition: transform .2s, box-shadow .2s;
    }
    .lp-cta-band .lp-cta-primary:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 24px rgba(0, 0, 0, .18);
    }
    .lp-cta-band .lp-cta-secondary {
        display: inline-block;
        background: transparent;
        color: #fff;
        font-weight: 700;
        border: 2px solid rgba(255, 255, 255, .6);
        border-radius: var(--r-btn);
        padding: .65rem 1.7rem;
        text-decoration: none;
        transition: border-color .2s, background .2s;
    }
    .lp-cta-band .lp-cta-secondary:hover {
        border-color: #fff;
        background: rgba(255, 255, 255, .1);
        color: #fff;
    }
</style>
@endonce

<section class="lp-section">
    <div class="container">
        <div class="lp-cta-band">
            @php
                $ctaTitle = preg_replace('/\{(.+?)\}/', '<span style="opacity:.85">$1</span>', e($section->title));
            @endphp
            <h2>{!! $ctaTitle !!}</h2>
            @if(!empty($section->subtitle))
                <p>{{ $section->subtitle }}</p>
            @endif
            <div class="d-flex flex-wrap gap-3 justify-content-center mt-3">
                <a href="{{ url($section->content['primary_link'] ?? '/register') }}" class="lp-cta-primary">
                    {{ $section->content['primary_text'] ?? 'Start Free Trial' }}
                </a>
                @if(!empty($section->content['secondary_text']))
                    <a href="{{ url($section->content['secondary_link'] ?? '/#contact') }}" class="lp-cta-secondary">
                        {{ $section->content['secondary_text'] }}
                    </a>
                @endif
            </div>
        </div>
    </div>
</section>
