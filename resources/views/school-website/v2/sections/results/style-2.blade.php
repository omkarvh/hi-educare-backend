@php
    /** Compact results-portal banner. Hidden until public results exist. */
    $exams = data_get($erp, 'resultExams', collect());
    $isPreview = app()->bound('school-website.base');
    $portalUrl = $isPreview ? route('public.results.slug', $school->slug) : route('public.results');
@endphp
@if($exams->count())
<section class="swres2" style="background-image:{{ \App\Services\SchoolWebsite\StockImages::themedLayer(\App\Services\SchoolWebsite\StockImages::bandArt()) }};background-size:cover;background-position:center">
    <div class="sw-container swres2-in">
        <div class="swres2-ic">{!! \App\Services\SchoolWebsite\SwIcons::svg('trophy', 30) !!}</div>
        <div style="flex:1">
            <h2 class="swres2-title">{{ data_get($content, 'title', 'Results Announced') }}</h2>
            <p class="swres2-sub">{{ data_get($content, 'body', $exams->first()->name.' results are now available online. Check securely with your admission number.') }}</p>
        </div>
        <a class="sw-btn sw-btn-glass" href="{{ $portalUrl }}">{{ data_get($content, 'cta_text', 'Check Result') }} &#8594;</a>
    </div>
</section>
@endif
@push('styles')
<style>
    .swres2{padding:52px 0;color:#fff}
    .swres2-in{display:flex;align-items:center;gap:26px;flex-wrap:wrap}
    .swres2-ic{width:64px;height:64px;border-radius:16px;display:grid;place-items:center;background:rgba(255,255,255,.14);border:1px solid rgba(255,255,255,.3);flex-shrink:0}
    .swres2-title{font-family:var(--sw-serif);margin:0 0 .15em;font-size:1.5rem;color:#fff}
    .swres2-sub{margin:0;opacity:.9;font-size:.95rem}
</style>
@endpush
