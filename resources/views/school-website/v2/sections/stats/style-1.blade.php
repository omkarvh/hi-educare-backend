@php
    /** Counter cards. Pulls live ERP counts; content can add custom items. */
    $stats = data_get($erp, 'stats', []);
    $items = data_get($content, 'items') ?: [
        ['label' => 'Students', 'value' => $stats['students'] ?? 0, 'icon' => 'graduation-cap'],
        ['label' => 'Teachers', 'value' => $stats['staff'] ?? 0, 'icon' => 'presentation'],
        ['label' => 'Classes',  'value' => $stats['classes'] ?? 0, 'icon' => 'book-open'],
    ];
@endphp
<section class="sw-section swstats" style="background-image:{{ \App\Services\SchoolWebsite\StockImages::themedLayer(\App\Services\SchoolWebsite\StockImages::bandArt()) }};background-size:cover;background-position:center;color:#fff">
    <div class="sw-container">
        <div class="sw-head-center">
            <span class="sw-eyebrow" style="color:#fff">{{ data_get($content, 'eyebrow', 'By the numbers') }}</span>
            <h2 class="sw-title" style="color:#fff">{{ data_get($content, 'title', 'Our School at a Glance') }}</h2>
        </div>
        <div class="swstats-grid">
            @foreach($items as $item)
                <div class="swstats-card">
                    <div class="swstats-icon">{!! \App\Services\SchoolWebsite\SwIcons::render($item['icon'] ?? null, 'star', 30) !!}</div>
                    <div class="swstats-num" data-count="{{ (int) ($item['value'] ?? 0) }}">0</div>
                    <div class="swstats-label">{{ $item['label'] ?? '' }}</div>
                </div>
            @endforeach
        </div>
    </div>
</section>
@push('styles')
<style>
    .swstats-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:24px}
    .swstats-card{background:rgba(255,255,255,.08);border:1px solid rgba(255,255,255,.16);border-radius:var(--sw-radius);padding:34px 20px;text-align:center;backdrop-filter:blur(3px)}
    .swstats-icon{font-size:2rem;margin-bottom:10px;opacity:.9;color:#fff;display:flex;justify-content:center}
    .swstats-num{font-family:var(--sw-serif);font-size:3rem;font-weight:700;color:#fff;line-height:1}
    .swstats-label{color:rgba(255,255,255,.82);font-weight:600;margin-top:8px;letter-spacing:.04em;text-transform:uppercase;font-size:.82rem}
</style>
@endpush
@push('scripts')
<script>
(function(){
    var nums=document.querySelectorAll('.swstats-num');
    function run(el){var t=+el.dataset.count,s=Math.max(1,Math.floor(t/60)),c=0;var iv=setInterval(function(){c+=s;if(c>=t){c=t;clearInterval(iv);}el.textContent=c.toLocaleString();},20);}
    if('IntersectionObserver' in window){
        var io=new IntersectionObserver(function(es){es.forEach(function(e){if(e.isIntersecting){run(e.target);io.unobserve(e.target);}});});
        nums.forEach(function(n){io.observe(n);});
    }else{nums.forEach(run);}
})();
</script>
@endpush
