@php
    /** Icon feature list (two columns, horizontal rows). */
    $facilities = data_get($erp, 'facilities', collect());
    $items = $facilities->count() ? $facilities->map(fn($f) => ['title'=>$f->title,'text'=>$f->description,'icon'=>$f->icon ?: 'check-circle'])->all() : (data_get($content, 'items') ?: [
        ['title' => 'Smart Classrooms', 'text' => 'Interactive, technology-enabled learning spaces.', 'icon' => 'monitor'],
        ['title' => 'Modern Labs', 'text' => 'Fully equipped science and computer laboratories.', 'icon' => 'microscope'],
        ['title' => 'Sports Complex', 'text' => 'Indoor and outdoor facilities for every sport.', 'icon' => 'football'],
        ['title' => 'Digital Library', 'text' => 'Thousands of books and online resources.', 'icon' => 'book-open'],
    ]);
@endphp
<section class="sw-section sw-section-alt swfeat2">
    <div class="sw-container">
        <div class="sw-head-center">
            <span class="sw-eyebrow">{{ data_get($content, 'eyebrow', 'Why Choose Us') }}</span>
            <h2 class="sw-title">{{ data_get($content, 'title', 'Everything Your Child Needs') }}</h2>
        </div>
        <div class="swfeat2-grid">
            @foreach($items as $item)
                <div class="swfeat2-row">
                    <div class="swfeat2-ic">{!! \App\Services\SchoolWebsite\SwIcons::render($item['icon'] ?? null, 'check-circle', 26) !!}</div>
                    <div>
                        <h3 class="swfeat2-title">{{ $item['title'] ?? '' }}</h3>
                        <p class="swfeat2-text">{{ $item['text'] ?? '' }}</p>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>
@push('styles')
<style>
    .swfeat2-grid{display:grid;grid-template-columns:1fr 1fr;gap:24px 40px}
    .swfeat2-row{display:flex;gap:18px;align-items:flex-start}
    .swfeat2-ic{flex-shrink:0;width:52px;height:52px;border-radius:14px;display:grid;place-items:center;font-size:1.4rem;background:color-mix(in srgb,var(--sw-primary) 12%,transparent);color:var(--sw-primary)}
    .swfeat2-title{font-size:1.1rem;margin:0 0 .3em}
    .swfeat2-text{color:var(--sw-muted);margin:0;font-size:.94rem}
    @media(max-width:860px){.swfeat2-grid{grid-template-columns:1fr}}
</style>
@endpush
