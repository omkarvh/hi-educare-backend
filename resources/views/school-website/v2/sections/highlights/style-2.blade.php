@php
    /** Icon strips (horizontal, inline with divider) — flat, not floating. */
    $items = data_get($content, 'items') ?: [
        ['icon' => 'presentation', 'title' => 'Quality Teachers', 'text' => 'Passionate, experienced educators.'],
        ['icon' => 'book-open', 'title' => 'Best Curriculum', 'text' => 'Future-ready, student-focused learning.'],
        ['icon' => 'landmark', 'title' => 'Modern Campus', 'text' => 'Safe, tech-enabled infrastructure.'],
    ];
@endphp
<section class="sw-section swhl2">
    <div class="sw-container">
        <div class="swhl2-grid">
            @foreach($items as $item)
                <div class="swhl2-item">
                    <div class="swhl2-ic">{!! \App\Services\SchoolWebsite\SwIcons::render($item['icon'] ?? null, 'star', 26) !!}</div>
                    <div>
                        <h3 class="swhl2-title">{{ $item['title'] ?? '' }}</h3>
                        <p class="swhl2-text">{{ $item['text'] ?? '' }}</p>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>
@push('styles')
<style>
    .swhl2-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:0;border:1px solid var(--sw-border);border-radius:var(--sw-radius);overflow:hidden}
    .swhl2-item{display:flex;gap:16px;align-items:center;padding:30px 28px;border-right:1px solid var(--sw-border)}
    .swhl2-item:last-child{border-right:none}
    .swhl2-ic{flex-shrink:0;width:54px;height:54px;border-radius:14px;display:grid;place-items:center;font-size:1.5rem;background:color-mix(in srgb,var(--sw-primary) 12%,transparent);color:var(--sw-primary)}
    .swhl2-title{margin:0 0 .2em;font-size:1.08rem}
    .swhl2-text{margin:0;color:var(--sw-muted);font-size:.9rem}
    @media(max-width:860px){.swhl2-grid{grid-template-columns:1fr}.swhl2-item{border-right:none;border-bottom:1px solid var(--sw-border)}.swhl2-item:last-child{border-bottom:none}}
</style>
@endpush
