@php
    /** Centered about with a bordered stat strip. */
    $stats = data_get($erp, 'stats', []);
    $strip = data_get($content, 'items') ?: [
        ['value' => ($stats['students'] ?? 0), 'label' => 'Students'],
        ['value' => ($stats['staff'] ?? 0), 'label' => 'Educators'],
        ['value' => ($stats['classes'] ?? 0), 'label' => 'Classes'],
        ['value' => data_get($content,'years','25+'), 'label' => 'Years'],
    ];
@endphp
<section class="sw-section swabout2">
    <div class="sw-container" style="max-width:820px;text-align:center">
        <span class="sw-eyebrow">{{ data_get($content, 'eyebrow', 'About Our School') }}</span>
        <h2 class="sw-title">{{ data_get($content, 'title', 'Welcome to '.$school->name) }}</h2>
        <p class="swabout2-lead">{!! nl2br(e(data_get($content, 'body', $school->about ?? 'A premier institution dedicated to academic excellence and holistic development.'))) !!}</p>
        @if(data_get($content,'cta_text'))<a class="sw-btn sw-btn-outline" href="{{ sw_url(data_get($content,'cta_link','#')) }}">{{ data_get($content,'cta_text') }}</a>@endif
    </div>
    <div class="sw-container swabout2-strip">
        @foreach($strip as $s)
            <div class="swabout2-stat">
                <div class="swabout2-num">{{ $s['value'] }}</div>
                <div class="swabout2-lbl">{{ $s['label'] }}</div>
            </div>
        @endforeach
    </div>
</section>
@push('styles')
<style>
    .swabout2-lead{font-size:1.15rem;color:var(--sw-muted);margin:0 auto 1.6em;max-width:60ch}
    .swabout2-strip{display:grid;grid-template-columns:repeat(4,1fr);gap:0;margin-top:56px;border:1px solid var(--sw-border);border-radius:var(--sw-radius);overflow:hidden}
    .swabout2-stat{padding:28px 16px;text-align:center;border-right:1px solid var(--sw-border)}
    .swabout2-stat:last-child{border-right:none}
    .swabout2-num{font-family:var(--sw-serif);font-size:2.2rem;font-weight:700;color:var(--sw-primary)}
    .swabout2-lbl{color:var(--sw-muted);text-transform:uppercase;letter-spacing:.06em;font-size:.78rem;margin-top:4px}
    @media(max-width:860px){.swabout2-strip{grid-template-columns:1fr 1fr}.swabout2-stat:nth-child(2){border-right:none}}
</style>
@endpush
