@php
    /** Floating cards that overlap the hero (SecondShift-style). */
    $items = data_get($content, 'items') ?: [
        ['icon' => 'presentation', 'title' => 'Quality Teachers', 'text' => 'Passionate educators fostering growth, inclusivity and critical thinking.'],
        ['icon' => 'book-open', 'title' => 'Best Curriculum', 'text' => 'Comprehensive, innovative and student-focused curriculum built for real-world skills.'],
        ['icon' => 'landmark', 'title' => 'Modern Infrastructure', 'text' => 'State-of-the-art, technology-enabled spaces designed to enhance learning.'],
    ];
@endphp
<section class="swhl">
    <div class="sw-container">
        <div class="swhl-grid">
            @foreach($items as $item)
                <div class="swhl-card">
                    <div class="swhl-icon">{!! \App\Services\SchoolWebsite\SwIcons::render($item['icon'] ?? null, 'star', 28) !!}</div>
                    <h3 class="swhl-title">{{ $item['title'] ?? '' }}</h3>
                    <p class="swhl-text">{{ $item['text'] ?? '' }}</p>
                </div>
            @endforeach
        </div>
    </div>
</section>
@push('styles')
<style>
    .swhl{position:relative;z-index:5;margin-top:-70px}
    .swhl-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:26px}
    .swhl-card{background:var(--sw-bg);border:1px solid var(--sw-border);border-radius:var(--sw-radius);padding:34px 28px;box-shadow:0 18px 44px rgba(17,24,39,.10);transition:.25s;border-top:4px solid var(--sw-primary)}
    .swhl-card:hover{transform:translateY(-6px);box-shadow:0 26px 56px rgba(17,24,39,.16)}
    .swhl-icon{width:60px;height:60px;border-radius:14px;display:grid;place-items:center;font-size:1.7rem;background:color-mix(in srgb,var(--sw-primary) 12%,transparent);color:var(--sw-primary);margin-bottom:18px}
    .swhl-title{font-size:1.2rem;margin:0 0 .4em}
    .swhl-text{color:var(--sw-muted);margin:0;font-size:.95rem}
    @media(max-width:860px){.swhl{margin-top:32px}.swhl-grid{grid-template-columns:1fr}}
</style>
@endpush
