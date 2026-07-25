@php
    /** Image cards grid. Uses CMS facilities; falls back to content items. */
    $facilities = data_get($erp, 'facilities', collect());
    $items = $facilities->count() ? $facilities->map(fn($f) => [
        'title' => $f->title, 'text' => $f->description, 'icon' => $f->icon ?: 'graduation-cap',
        'image' => $f->image ? \App\Support\Media::url($f->image) : null,
    ])->all() : (data_get($content, 'items') ?: [
        ['title' => 'Smart Classrooms', 'text' => 'Interactive boards and projectors make learning engaging.', 'icon' => 'monitor'],
        ['title' => 'Modern Laboratories', 'text' => 'Science, computer and language labs for hands-on learning.', 'icon' => 'microscope'],
        ['title' => 'Sports Facilities', 'text' => 'Indoor and outdoor infrastructure promoting fitness.', 'icon' => 'football'],
        ['title' => 'Library', 'text' => 'A well-stocked library fostering a love for reading.', 'icon' => 'book-open'],
    ]);
@endphp
<section class="sw-section swfeat">
    <div class="sw-container">
        <div class="sw-head-center">
            <span class="sw-eyebrow">{{ data_get($content, 'eyebrow', 'Our Facilities') }}</span>
            <h2 class="sw-title">{{ data_get($content, 'title', 'Unique Features') }}</h2>
        </div>
        <div class="swfeat-grid">
            @foreach($items as $item)
                <div class="swfeat-card">
                    @if(!empty($item['image']))
                        <div class="swfeat-img" style="background-image:url('{{ $item['image'] }}')"></div>
                    @else
                        <div class="swfeat-icon">{!! \App\Services\SchoolWebsite\SwIcons::render($item['icon'] ?? null, 'star', 40) !!}</div>
                    @endif
                    <div class="swfeat-body">
                        <h3 class="swfeat-title">{{ $item['title'] ?? '' }}</h3>
                        <p class="swfeat-text">{{ $item['text'] ?? '' }}</p>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>
@push('styles')
<style>
    .swfeat-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(230px,1fr));gap:24px}
    .swfeat-card{background:var(--sw-bg);border:1px solid var(--sw-border);border-radius:var(--sw-radius);overflow:hidden;transition:.25s}
    .swfeat-card:hover{transform:translateY(-5px);box-shadow:0 20px 44px rgba(17,24,39,.12)}
    .swfeat-img{height:160px;background-size:cover;background-position:center}
    .swfeat-icon{height:120px;display:grid;place-items:center;font-size:2.6rem;background:color-mix(in srgb,var(--sw-primary) 8%,transparent);color:var(--sw-primary)}
    .swfeat-body{padding:24px}
    .swfeat-title{font-size:1.15rem;margin:0 0 .4em}
    .swfeat-text{color:var(--sw-muted);margin:0;font-size:.94rem}
</style>
@endpush
