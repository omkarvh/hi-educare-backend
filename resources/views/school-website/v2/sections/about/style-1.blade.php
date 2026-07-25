@php
    /** Image + text + badge. */
    $img = data_get($content, 'image');
    $img = $img ? \App\Support\Media::url($img) : null;
@endphp
<section class="sw-section swabout">
    <div class="sw-container swabout-grid">
        <div class="swabout-media">
            @if($img)
                <img src="{{ $img }}" alt="{{ data_get($content, 'title', $school->name) }}">
            @else
                <div class="swabout-ph" style="background-image:{{ \App\Services\SchoolWebsite\StockImages::themedLayer(\App\Services\SchoolWebsite\StockImages::aboutArt()) }}">
                    @if($school->logo ?? null)<img src="{{ \App\Support\Media::url($school->logo) }}" alt="{{ $school->name }}" style="height:88px;width:auto;border-radius:0">@endif
                </div>
            @endif
            @if(data_get($content, 'badge'))
                <span class="swabout-badge">{{ data_get($content, 'badge') }}</span>
            @endif
        </div>
        <div class="swabout-body">
            <p class="sw-eyebrow">{{ data_get($content, 'eyebrow', 'About Us') }}</p>
            <h2 class="sw-title">{{ data_get($content, 'title', 'Welcome to '.$school->name) }}</h2>
            <div class="swabout-text">
                {!! nl2br(e(data_get($content, 'body', $school->about ?? ''))) !!}
            </div>
            @if(data_get($content, 'cta_text'))
                <a class="sw-btn" href="{{ sw_url(data_get($content, 'cta_link', '#')) }}">{{ data_get($content, 'cta_text') }}</a>
            @endif
        </div>
    </div>
</section>
@push('styles')
<style>
    .swabout-grid{display:grid;grid-template-columns:1fr 1.1fr;gap:48px;align-items:center}
    .swabout-media{position:relative}
    .swabout-media img{border-radius:var(--sw-radius);width:100%;object-fit:cover;aspect-ratio:4/3}
    .swabout-ph{border-radius:var(--sw-radius);aspect-ratio:4/3;display:grid;place-items:center;color:#fff;background:linear-gradient(135deg,var(--sw-primary),var(--sw-secondary));background-size:cover;background-position:center}
    .swabout-badge{position:absolute;bottom:-16px;right:-16px;background:var(--sw-accent);color:#fff;padding:14px 20px;border-radius:12px;font-weight:700;box-shadow:0 10px 24px rgba(0,0,0,.15)}
    .swabout-text{color:var(--sw-muted);margin:0 0 1.4em}
    @media(max-width:820px){.swabout-grid{grid-template-columns:1fr}}
</style>
@endpush
