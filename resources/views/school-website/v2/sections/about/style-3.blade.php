@php
    /** Video / image showcase with play button + text. */
    $img = data_get($content, 'image');
    $img = $img ? \App\Support\Media::url($img) : null;
    $video = data_get($content, 'video_url');
@endphp
<section class="sw-section sw-section-alt swabout3">
    <div class="sw-container swabout3-grid">
        <div class="swabout3-body">
            <span class="sw-eyebrow">{{ data_get($content, 'eyebrow', 'Our Story') }}</span>
            <h2 class="sw-title">{{ data_get($content, 'title', 'A Legacy of Excellence') }}</h2>
            <div class="swabout3-text">{!! nl2br(e(data_get($content, 'body', $school->about ?? 'For decades we have shaped confident, compassionate and capable young people.'))) !!}</div>
            @if(data_get($content,'cta_text'))<a class="sw-btn" href="{{ sw_url(data_get($content,'cta_link','#')) }}">{{ data_get($content,'cta_text') }}</a>@endif
        </div>
        <div class="swabout3-media">
            @if($img)<div class="swabout3-vid" style="background-image:url('{{ $img }}')">
                @if($video)<a class="swabout3-play" href="{{ $video }}" target="_blank">&#9658;</a>@endif
            </div>
            @else<div class="swabout3-vid swabout3-ph">@if($video)<a class="swabout3-play" href="{{ $video }}" target="_blank">&#9658;</a>@endif</div>@endif
        </div>
    </div>
</section>
@push('styles')
<style>
    .swabout3-grid{display:grid;grid-template-columns:1fr 1fr;gap:52px;align-items:center}
    .swabout3-text{color:var(--sw-muted);margin:0 0 1.5em}
    .swabout3-vid{position:relative;border-radius:20px;aspect-ratio:16/10;background-size:cover;background-position:center;box-shadow:0 22px 50px rgba(17,24,39,.16)}
    .swabout3-ph{background:linear-gradient(135deg,var(--sw-primary),var(--sw-secondary))}
    .swabout3-play{position:absolute;inset:0;margin:auto;width:74px;height:74px;border-radius:50%;background:rgba(255,255,255,.92);color:var(--sw-primary);display:grid;place-items:center;font-size:1.6rem;padding-left:4px}
    .swabout3-play:hover{transform:scale(1.06)}
    @media(max-width:860px){.swabout3-grid{grid-template-columns:1fr;gap:28px}}
</style>
@endpush
