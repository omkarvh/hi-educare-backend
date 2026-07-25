@extends('school-website.v2.layouts.master', ['seoTitle' => $seoTitle ?? null])

@section('content')
    <div class="swpage-banner">
        <div class="sw-container">
            <span class="sw-eyebrow" style="color:#fff"><a href="{{ sw_url('/gallery') }}" style="color:#fff">&#8592; All Albums</a></span>
            <h1 class="swpage-title">{{ $album->title }}</h1>
            @if($album->description)<p style="margin:.6em 0 0;opacity:.9">{{ $album->description }}</p>@endif
        </div>
    </div>

    <section class="sw-section">
        <div class="sw-container">
            @if($album->images->count())
                <div class="swalb-grid">
                    @foreach($album->images as $img)
                        <a class="swalb-tile" href="{{ $img->url }}" target="_blank" style="background-image:url('{{ $img->thumb_url }}')">
                            @if($img->caption)<span class="swalb-cap">{{ $img->caption }}</span>@endif
                        </a>
                    @endforeach
                </div>
            @else
                <p style="text-align:center;color:var(--sw-muted)">This album is being filled — please check back soon.</p>
            @endif
        </div>
    </section>
@endsection

@push('styles')
<style>
    .swpage-banner{background:linear-gradient(135deg,var(--sw-primary),var(--sw-secondary));color:#fff;padding:56px 0 42px;border-top:3px solid var(--sw-accent)}
    .swpage-title{font-family:var(--sw-serif);font-size:clamp(2rem,4vw,2.8rem);font-weight:700;margin:.2em 0 0;color:#fff}
    .swalb-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(220px,1fr));gap:14px}
    .swalb-tile{position:relative;aspect-ratio:1;border-radius:12px;background-size:cover;background-position:center;overflow:hidden;display:flex;align-items:flex-end;transition:.2s}
    .swalb-tile:hover{transform:scale(1.02)}
    .swalb-cap{width:100%;padding:10px 12px;color:#fff;font-size:.82rem;background:linear-gradient(to top,rgba(0,0,0,.7),transparent)}
</style>
@endpush
