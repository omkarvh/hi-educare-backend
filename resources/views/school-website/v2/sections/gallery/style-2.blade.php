@php
    /** Horizontal scroll carousel of album covers. */
    $albums = data_get($erp, 'albums', collect());
    $tiles = collect();
    foreach ($albums as $album) {
        if ($album->images->count()) $tiles->push(['url'=>$album->cover_url,'title'=>$album->title]);
    }
@endphp
@if($tiles->count())
<section class="sw-section swgal2">
    <div class="sw-container">
        <div class="swann-head" style="display:flex;justify-content:space-between;align-items:flex-end;margin-bottom:32px;flex-wrap:wrap;gap:12px">
            <div>
                <span class="sw-eyebrow">{{ data_get($content, 'eyebrow', 'Gallery') }}</span>
                <h2 class="sw-title" style="margin:0">{{ data_get($content, 'title', 'Moments at '.$school->name) }}</h2>
            </div>
            <a class="sw-btn sw-btn-outline" href="{{ sw_url('/gallery') }}">View All &#8594;</a>
        </div>
    </div>
        <div class="swgal2-scroll">
            @foreach($tiles as $t)
                <a class="swgal2-card" href="{{ sw_url('/gallery') }}" style="background-image:url('{{ $t['url'] }}')">
                    <span class="swgal2-cap">{{ $t['title'] }}</span>
                </a>
            @endforeach
        </div>
</section>
@endif
@push('styles')
<style>
    .swgal2-scroll{display:flex;gap:18px;overflow-x:auto;padding:6px 22px 20px;scroll-snap-type:x mandatory}
    .swgal2-card{position:relative;flex:0 0 320px;height:230px;border-radius:16px;background-size:cover;background-position:center;scroll-snap-align:start;overflow:hidden;display:flex;align-items:flex-end}
    .swgal2-cap{width:100%;padding:16px;color:#fff;font-weight:600;background:linear-gradient(to top,rgba(0,0,0,.7),transparent)}
    .swgal2-scroll::-webkit-scrollbar{height:8px}
    .swgal2-scroll::-webkit-scrollbar-thumb{background:var(--sw-border);border-radius:8px}
</style>
@endpush
