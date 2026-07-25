@php
    /** Popup notice modal — driven by the notices.is_popup flag the school
        panel already writes. Renders nothing when no live popup notice exists. */
    $popupNotice = \App\Services\SchoolWebsite\PopupNotice::forSchool($school);
    $popupDate = $popupNotice?->published_at ? \Illuminate\Support\Carbon::parse($popupNotice->published_at) : null;
    $popupBody = $popupNotice ? trim(strip_tags((string) $popupNotice->content)) : '';
    // Key includes updated_at so an edited notice pops again for someone who
    // already dismissed the earlier version.
    $popupKey = $popupNotice ? 'sw-popup-'.$popupNotice->id.'-'.optional($popupNotice->updated_at)->timestamp : '';
@endphp

@if($popupNotice)
<div class="swpop" id="swpop" role="dialog" aria-modal="true" aria-labelledby="swpop-title" hidden>
    <div class="swpop-backdrop" data-swpop-close></div>
    <div class="swpop-box">
        <button class="swpop-x" type="button" data-swpop-close aria-label="Close">&times;</button>
        <span class="swpop-badge">Notice</span>
        <h2 class="swpop-title" id="swpop-title">{{ $popupNotice->title }}</h2>
        @if($popupDate)
            <time class="swpop-date" datetime="{{ $popupDate->toDateString() }}">{{ $popupDate->format('d M Y') }}</time>
        @endif
        @if($popupBody !== '')
            <p class="swpop-text">{{ \Illuminate\Support\Str::limit($popupBody, 320) }}</p>
        @endif
        <div class="swpop-actions">
            <a class="sw-btn" href="{{ sw_url('/notices/'.$popupNotice->id) }}">Read full notice</a>
            <button class="sw-btn sw-btn-outline" type="button" data-swpop-close>Dismiss</button>
        </div>
    </div>
</div>

{{-- Style/script are inline, NOT @push'd: this partial renders inside the
     layout body, after @stack('styles') has already output in <head>, so a
     push from here would be silently dropped. --}}
<style>
    .swpop{position:fixed;inset:0;z-index:120;display:grid;place-items:center;padding:20px}
    .swpop[hidden]{display:none}
    .swpop-backdrop{position:absolute;inset:0;background:rgba(9,14,26,.62);backdrop-filter:blur(2px);animation:swpop-fade .25s ease}
    .swpop-box{position:relative;width:min(520px,100%);max-height:88vh;overflow-y:auto;background:var(--sw-bg);border:1px solid var(--sw-border);border-top:4px solid var(--sw-accent);border-radius:var(--sw-radius);padding:34px 32px 28px;box-shadow:0 26px 70px rgba(9,14,26,.34);animation:swpop-in .32s cubic-bezier(.22,.61,.36,1)}
    .swpop-x{position:absolute;top:12px;right:14px;background:none;border:0;font-size:1.7rem;line-height:1;color:var(--sw-muted);cursor:pointer;padding:4px 8px;border-radius:8px}
    .swpop-x:hover{color:var(--sw-fg);background:var(--sw-bg-alt)}
    .swpop-badge{display:inline-block;background:var(--sw-accent);color:#111;font-size:.62rem;font-weight:800;letter-spacing:.1em;text-transform:uppercase;padding:4px 11px;border-radius:999px}
    .swpop-title{font-family:var(--sw-serif);font-size:1.35rem;margin:.55em 0 .2em;color:var(--sw-fg);line-height:1.3}
    .swpop-date{color:var(--sw-muted);font-size:.82rem;font-weight:600}
    .swpop-text{color:var(--sw-muted);margin:1em 0 0;font-size:.95rem;line-height:1.7}
    .swpop-actions{display:flex;gap:12px;flex-wrap:wrap;margin-top:26px}
    @keyframes swpop-fade{from{opacity:0}to{opacity:1}}
    @keyframes swpop-in{from{opacity:0;transform:translateY(18px) scale(.97)}to{opacity:1;transform:none}}
    @media (prefers-reduced-motion: reduce){
        .swpop-backdrop,.swpop-box{animation:none}
    }
    @media(max-width:520px){
        .swpop-box{padding:28px 20px 22px}
        .swpop-actions .sw-btn{flex:1;justify-content:center}
    }
</style>

<script>
(function () {
    var el = document.getElementById('swpop');
    if (!el) return;
    var key = @json($popupKey);

    // Already dismissed this exact version of the notice — never show again.
    try { if (window.localStorage.getItem(key)) return; } catch (e) {}

    function close() {
        el.setAttribute('hidden', '');
        document.body.style.overflow = '';
        try { window.localStorage.setItem(key, '1'); } catch (e) {}
    }

    el.querySelectorAll('[data-swpop-close]').forEach(function (b) {
        b.addEventListener('click', close);
    });
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && !el.hasAttribute('hidden')) close();
    });

    // Let the page paint first so the popup reads as deliberate, not a flash.
    setTimeout(function () {
        el.removeAttribute('hidden');
        document.body.style.overflow = 'hidden';
        var x = el.querySelector('.swpop-x');
        if (x) x.focus();
    }, 700);
})();
</script>
@endif
