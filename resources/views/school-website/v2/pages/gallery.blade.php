@extends('school-website.v2.layouts.master', ['seoTitle' => $seoTitle ?? null])

@section('content')
    <div class="swpage-banner">
        <div class="sw-container">
            <span class="sw-eyebrow" style="color:#fff">Campus Life</span>
            <h1 class="swpage-title">Photo Gallery</h1>
        </div>
    </div>

    <section class="sw-section">
        <div class="sw-container">
            @if($albums->count())
                <div class="swgalp-grid">
                    @foreach($albums as $album)
                        @php $cover = $album->images->first(); @endphp
                        <a class="swgalp-card" href="{{ sw_url('/gallery/'.$album->id) }}" @if($cover) style="background-image:url('{{ $cover->thumb_url }}')" @endif>
                            <div class="swgalp-ov">
                                <span class="swgalp-title">{{ $album->title }}</span>
                                <span class="swgalp-count">{{ $album->images_count }} photos</span>
                            </div>
                        </a>
                    @endforeach
                </div>

                @if($albums->hasPages())
                    <div style="display:flex;justify-content:space-between;margin-top:32px">
                        @if($albums->previousPageUrl())<a class="sw-btn sw-btn-outline" href="{{ $albums->previousPageUrl() }}">&#8592; Newer</a>@else<span></span>@endif
                        @if($albums->nextPageUrl())<a class="sw-btn sw-btn-outline" href="{{ $albums->nextPageUrl() }}">Older &#8594;</a>@endif
                    </div>
                @endif
            @else
                <p style="text-align:center;color:var(--sw-muted)">Photos are on their way — please check back soon.</p>
            @endif
        </div>
    </section>
@endsection

@push('styles')
<style>
    .swpage-banner{background:linear-gradient(135deg,var(--sw-primary),var(--sw-secondary));color:#fff;padding:56px 0 42px;border-top:3px solid var(--sw-accent)}
    .swpage-title{font-family:var(--sw-serif);font-size:clamp(2rem,4vw,2.8rem);font-weight:700;margin:.2em 0 0;color:#fff}
    .swgalp-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(260px,1fr));gap:18px}
    .swgalp-card{position:relative;aspect-ratio:4/3;border-radius:14px;background:linear-gradient(135deg,var(--sw-primary),var(--sw-secondary));background-size:cover;background-position:center;overflow:hidden;display:flex;align-items:flex-end}
    .swgalp-ov{width:100%;padding:16px;color:#fff;background:linear-gradient(to top,rgba(0,0,0,.72),transparent)}
    .swgalp-title{display:block;font-weight:700;font-family:var(--sw-serif);font-size:1.05rem}
    .swgalp-count{font-size:.8rem;opacity:.85}
</style>
@endpush
