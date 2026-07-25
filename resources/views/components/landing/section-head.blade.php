@props(['eyebrow' => null, 'title' => '', 'subtitle' => null, 'align' => 'center'])

@php
    // Admin titles may mark one highlighted word as {word} — escape first, then wrap.
    $titleHtml = preg_replace('/\{(.+?)\}/', '<span class="lp-accent">$1</span>', e($title));
@endphp

<div {{ $attributes->merge(['class' => 'lp-head' . ($align === 'left' ? ' lp-head-left' : '')]) }}>
    @if($eyebrow)
        <span class="lp-eyebrow">{{ $eyebrow }}</span>
    @endif
    <h2 class="lp-title">{!! $titleHtml !!}</h2>
    @if($subtitle)
        <p class="lp-subtitle">{{ $subtitle }}</p>
    @endif
</div>
