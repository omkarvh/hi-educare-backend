@php
    /** Split image + text hero (no full carousel). Uses first slide / content. */
    $slide = ($slides ?? collect())->first();
    $title = $slide->title ?? data_get($content, 'title', 'Welcome to '.$school->name);
    $subtitle = $slide->subtitle ?? data_get($content, 'subtitle');
    $img = $slide && $slide->image ? \App\Support\Media::url($slide->image) : (data_get($content,'image') ? \App\Support\Media::url(data_get($content,'image')) : null);
    $ctaText = $slide->cta_text ?? data_get($content, 'cta_text', 'Apply Now');
    $ctaLink = $slide->cta_link ?? data_get($content, 'cta_link', '/admission');
@endphp
<section class="swhero2">
    <div class="sw-container swhero2-grid">
        <div class="swhero2-text">
            <span class="sw-eyebrow">{{ data_get($content, 'eyebrow', 'Admissions Open') }}</span>
            <h1 class="swhero2-title">{{ $title }}</h1>
            @if($subtitle)<p class="swhero2-sub">{{ $subtitle }}</p>@endif
            <div class="swhero2-actions">
                <a class="sw-btn" href="{{ sw_url($ctaLink) }}">{{ $ctaText }} &#8594;</a>
                <a class="sw-btn sw-btn-outline" href="{{ sw_url('/about') }}">Learn More</a>
            </div>
        </div>
        <div class="swhero2-media">
            @if($img)<img src="{{ $img }}" alt="{{ $school->name }}">
            @else<div class="swhero2-ph" style="background-image:{{ \App\Services\SchoolWebsite\StockImages::themedLayer(\App\Services\SchoolWebsite\StockImages::aboutArt()) }}">
                @if($school->logo ?? null)<img src="{{ \App\Support\Media::url($school->logo) }}" alt="{{ $school->name }}" style="height:88px;width:auto;border-radius:0;box-shadow:none">@endif
            </div>@endif
        </div>
    </div>
</section>
@push('styles')
<style>
    .swhero2{padding:70px 0;background:var(--sw-bg-alt)}
    .swhero2-grid{display:grid;grid-template-columns:1.1fr 1fr;gap:56px;align-items:center}
    .swhero2-title{font-size:clamp(2rem,4.6vw,3.4rem);font-weight:700;line-height:1.1;margin:.2em 0 .35em}
    .swhero2-sub{font-size:1.15rem;color:var(--sw-muted);margin:0 0 1.8em;max-width:46ch}
    .swhero2-actions{display:flex;gap:12px;flex-wrap:wrap}
    .swhero2-media img{border-radius:24px;width:100%;aspect-ratio:4/3.4;object-fit:cover;box-shadow:0 26px 60px rgba(17,24,39,.18)}
    .swhero2-ph{border-radius:24px;aspect-ratio:4/3.4;display:grid;place-items:center;color:#fff;background:linear-gradient(135deg,var(--sw-primary),var(--sw-secondary));background-size:cover;background-position:center}
    @media(max-width:860px){.swhero2-grid{grid-template-columns:1fr;gap:32px}}
</style>
@endpush
