@php
    /** Masonry-ish grid from live gallery albums (first image as cover). */
    $albums = data_get($erp, 'albums', collect());
    $tiles = collect();
    foreach ($albums as $album) {
        if ($album->images->count()) {
            $tiles->push(['url' => $album->cover_url, 'title' => $album->title, 'count' => $album->images->count()]);
        }
    }
@endphp
@if($tiles->count())
<section class="sw-section sw-section-alt swgal">
    <div class="sw-container">
        <div class="sw-head-center">
            <span class="sw-eyebrow">{{ data_get($content, 'eyebrow', 'Photo Gallery') }}</span>
            <h2 class="sw-title">{{ data_get($content, 'title', 'Campus Life & Events') }}</h2>
        </div>
            <div class="swgal-grid">
                @foreach($tiles->take(8) as $tile)
                    <a class="swgal-tile" href="{{ sw_url('/gallery') }}" style="background-image:url('{{ $tile['url'] }}')">
                        <div class="swgal-ov">
                            <span class="swgal-title">{{ $tile['title'] }}</span>
                            <span class="swgal-count">{{ $tile['count'] }} photos</span>
                        </div>
                    </a>
                @endforeach
            </div>
            <div style="text-align:center;margin-top:32px"><a class="sw-btn" href="{{ sw_url('/gallery') }}">View Full Gallery</a></div>
    </div>
</section>
@endif
@push('styles')
<style>
    .swgal-grid{display:grid;grid-template-columns:repeat(4,1fr);gap:14px}
    .swgal-tile{position:relative;aspect-ratio:1;border-radius:12px;background-size:cover;background-position:center;overflow:hidden;display:block}
    .swgal-tile:first-child{grid-column:span 2;grid-row:span 2}
    .swgal-ov{position:absolute;inset:0;background:linear-gradient(to top,rgba(0,0,0,.65),transparent 55%);display:flex;flex-direction:column;justify-content:flex-end;padding:16px;color:#fff;opacity:0;transition:.25s}
    .swgal-tile:hover .swgal-ov{opacity:1}
    .swgal-title{font-weight:700;font-family:var(--sw-serif)}
    .swgal-count{font-size:.8rem;opacity:.85}
    @media(max-width:860px){.swgal-grid{grid-template-columns:repeat(2,1fr)}.swgal-tile:first-child{grid-column:span 2;grid-row:auto}}
</style>
@endpush
