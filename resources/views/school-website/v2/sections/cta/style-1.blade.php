@php
    /** Parallax banner CTA. */
    $bg = data_get($content, 'image');
    $bg = $bg ? \App\Support\Media::url($bg) : null;
@endphp
<section class="swcta" style="{{ $bg ? "background-image:linear-gradient(135deg,rgba(15,23,42,.82),rgba(15,23,42,.72)),url('$bg')" : 'background-image:'.\App\Services\SchoolWebsite\StockImages::themedLayer(\App\Services\SchoolWebsite\StockImages::bandArt()) }}">
    <div class="sw-container swcta-in">
        <span class="sw-eyebrow" style="color:#fff">{{ data_get($content, 'eyebrow', 'Limited Seats') }}</span>
        <h2 class="swcta-title">{{ data_get($content, 'title', "Your Child's Future Begins Here") }}</h2>
        <p class="swcta-sub">{{ data_get($content, 'body', 'Discover how we blend academic excellence with personal growth. Schedule a campus visit or connect with us today.') }}</p>
        <a class="sw-btn sw-btn-accent" href="{{ sw_url(data_get($content, 'cta_link', '/admission')) }}">{{ data_get($content, 'cta_text', 'Explore Admissions') }} &#8594;</a>
    </div>
</section>
@push('styles')
<style>
    .swcta{background-size:cover;background-position:center;background-attachment:fixed;color:#fff;padding:96px 0;text-align:center}
    .swcta-in{max-width:680px;margin:0 auto}
    .swcta-title{font-family:var(--sw-serif);font-size:clamp(1.8rem,4vw,2.8rem);font-weight:700;margin:.2em 0 .4em}
    .swcta-sub{opacity:.92;font-size:1.08rem;margin:0 0 1.8em}
</style>
@endpush
