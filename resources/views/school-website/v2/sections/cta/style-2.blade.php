@php
    /** Contained gradient card CTA. */
@endphp
<section class="sw-section swcta2">
    <div class="sw-container">
        <div class="swcta2-card">
            <div class="swcta2-glow"></div>
            <div class="swcta2-in">
                <span class="sw-eyebrow" style="color:rgba(255,255,255,.9)">{{ data_get($content, 'eyebrow', 'Admissions 2026-27') }}</span>
                <h2 class="swcta2-title">{{ data_get($content, 'title', 'Ready to Join Our Family?') }}</h2>
                <p class="swcta2-sub">{{ data_get($content, 'body', 'Take the first step towards a brighter future. Enquire today and our team will reach out.') }}</p>
                <a class="sw-btn sw-btn-accent" href="{{ sw_url(data_get($content, 'cta_link', '/admission')) }}">{{ data_get($content, 'cta_text', 'Enquire Now') }} &#8594;</a>
            </div>
        </div>
    </div>
</section>
@push('styles')
<style>
    .swcta2-card{position:relative;background:linear-gradient(135deg,var(--sw-primary),var(--sw-secondary));border-radius:26px;padding:64px 40px;text-align:center;color:#fff;overflow:hidden}
    .swcta2-glow{position:absolute;top:-40%;right:-10%;width:60%;height:180%;background:radial-gradient(circle,rgba(255,255,255,.18),transparent 60%)}
    .swcta2-in{position:relative;max-width:600px;margin:0 auto}
    .swcta2-title{font-family:var(--sw-serif);font-size:clamp(1.7rem,3.6vw,2.6rem);font-weight:700;margin:.2em 0 .4em}
    .swcta2-sub{opacity:.92;font-size:1.06rem;margin:0 0 1.6em}
</style>
@endpush
