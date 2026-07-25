@php
    /** Video-background hero (falls back to first slide image / gradient). */
    $slide = ($slides ?? collect())->first();
    $video = data_get($content, 'video_url');
    $img = $slide && $slide->image ? \App\Support\Media::url($slide->image) : null;
    $title = $slide->title ?? data_get($content, 'title', $school->name);
    $subtitle = $slide->subtitle ?? data_get($content, 'subtitle');
    $ctaText = $slide->cta_text ?? data_get($content, 'cta_text', 'Apply Now');
    $ctaLink = $slide->cta_link ?? data_get($content, 'cta_link', '/admission');
@endphp
<section class="swhero3">
    @if($video)
        <video class="swhero3-bg" autoplay muted loop playsinline src="{{ $video }}"></video>
    @elseif($img)
        <div class="swhero3-bg" style="background:url('{{ $img }}') center/cover"></div>
    @else
        <div class="swhero3-bg" style="background-image:{{ \App\Services\SchoolWebsite\StockImages::themedLayer(\App\Services\SchoolWebsite\StockImages::heroArt(0)) }};background-size:cover;background-position:center"></div>
    @endif
    <div class="swhero3-ov"></div>
    <div class="sw-container swhero3-in">
        @if(data_get($content,'eyebrow'))<span class="swhero-eyebrow">{{ data_get($content,'eyebrow') }}</span>@endif
        <h1 class="swhero3-title">{{ $title }}</h1>
        @if($subtitle)<p class="swhero3-sub">{{ $subtitle }}</p>@endif
        <a class="sw-btn sw-btn-glass" href="{{ sw_url($ctaLink) }}">{{ $ctaText }} &#8594;</a>
    </div>
</section>
@push('styles')
<style>
    .swhero3{position:relative;min-height:88vh;display:flex;align-items:center;color:#fff;overflow:hidden}
    .swhero3-bg{position:absolute;inset:0;width:100%;height:100%;object-fit:cover}
    .swhero3-ov{position:absolute;inset:0;background:linear-gradient(135deg,rgba(15,23,42,.7),rgba(15,23,42,.5))}
    .swhero3-in{position:relative;max-width:820px;text-align:center;margin:0 auto}
    .swhero-eyebrow{display:inline-block;color:#fff;background:rgba(255,255,255,.16);border:1px solid rgba(255,255,255,.35);padding:6px 16px;border-radius:999px;font-size:.74rem;letter-spacing:.14em;text-transform:uppercase;font-weight:600;margin-bottom:20px}
    .swhero3-title{font-family:var(--sw-serif);font-size:clamp(2.2rem,5.4vw,4rem);font-weight:700;line-height:1.1;margin:0 0 .35em;text-shadow:0 2px 24px rgba(0,0,0,.4)}
    .swhero3-sub{font-size:1.2rem;opacity:.95;margin:0 auto 1.8em;max-width:620px}
</style>
@endpush
