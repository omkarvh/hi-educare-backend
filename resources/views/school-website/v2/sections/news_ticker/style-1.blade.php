@php
    /** Marquee ticker of latest notices. */
    $notices = data_get($erp, 'notices', collect());
    $label = data_get($content, 'title', 'Announcements');
@endphp
@if($notices->count())
<section class="swtick">
    <div class="sw-container swtick-in">
        <span class="swtick-label">&#128226; {{ $label }}</span>
        <div class="swtick-view">
            <div class="swtick-track">
                @foreach($notices as $n)<a href="{{ sw_url('/notices') }}">{{ $n->title }}</a><span class="swtick-sep">&bull;</span>@endforeach
                @foreach($notices as $n)<a href="{{ sw_url('/notices') }}">{{ $n->title }}</a><span class="swtick-sep">&bull;</span>@endforeach
            </div>
        </div>
    </div>
</section>
@endif
@push('styles')
<style>
    .swtick{background:var(--sw-primary);color:#fff}
    .swtick-in{display:flex;align-items:center;gap:16px;height:52px;overflow:hidden}
    .swtick-label{background:var(--sw-accent);color:#111;font-weight:700;padding:5px 14px;border-radius:6px;white-space:nowrap;font-size:.85rem}
    .swtick-view{overflow:hidden;flex:1}
    .swtick-track{display:inline-flex;white-space:nowrap;animation:swtickmove 30s linear infinite}
    .swtick-track a{margin:0 6px;font-weight:500}
    .swtick-track a:hover{text-decoration:underline}
    .swtick-sep{opacity:.5;margin:0 8px}
    @keyframes swtickmove{from{transform:translateX(0)}to{transform:translateX(-50%)}}
</style>
@endpush
