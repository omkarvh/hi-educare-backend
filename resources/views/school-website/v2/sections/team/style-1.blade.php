@php
    /** Profile cards. Content-driven (admin adds members); optional photo. */
    $items = data_get($content, 'items') ?: [];
@endphp
@if(count($items))
<section class="sw-section sw-section-alt swteam">
    <div class="sw-container">
        <div class="sw-head-center">
            <span class="sw-eyebrow">{{ data_get($content, 'eyebrow', 'Our People') }}</span>
            <h2 class="sw-title">{{ data_get($content, 'title', 'Meet the Team') }}</h2>
        </div>
        <div class="swteam-grid">
            @foreach($items as $m)
                @php $img = !empty($m['image']) ? \App\Support\Media::url($m['image']) : null; @endphp
                <div class="swteam-card">
                    @if($img)<div class="swteam-photo" style="background-image:url('{{ $img }}')"></div>
                    @else<div class="swteam-photo swteam-ph">{{ strtoupper(mb_substr($m['name'] ?? 'T',0,1)) }}</div>@endif
                    <h3 class="swteam-name">{{ $m['name'] ?? '' }}</h3>
                    <p class="swteam-role">{{ $m['role'] ?? '' }}</p>
                </div>
            @endforeach
        </div>
    </div>
</section>
@endif
@push('styles')
<style>
    .swteam-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:24px}
    .swteam-card{background:var(--sw-bg);border:1px solid var(--sw-border);border-radius:var(--sw-radius);padding:24px;text-align:center;transition:.2s}
    .swteam-card:hover{box-shadow:0 14px 32px rgba(17,24,39,.1)}
    .swteam-photo{width:110px;height:110px;border-radius:50%;margin:0 auto 16px;background-size:cover;background-position:center;border:3px solid var(--sw-bg-alt)}
    .swteam-ph{display:grid;place-items:center;font-size:2.4rem;font-weight:800;color:#fff;background:linear-gradient(135deg,var(--sw-primary),var(--sw-secondary))}
    .swteam-name{font-size:1.1rem;margin:0 0 .2em;font-family:var(--sw-serif)}
    .swteam-role{color:var(--sw-muted);margin:0;font-size:.9rem}
</style>
@endpush
