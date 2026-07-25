@php
    /** Gradient number cards on a light background. */
    $stats = data_get($erp, 'stats', []);
    $items = data_get($content, 'items') ?: [
        ['label' => 'Students', 'value' => $stats['students'] ?? 0, 'g' => 'linear-gradient(135deg,#6366f1,#4f46e5)'],
        ['label' => 'Teachers', 'value' => $stats['staff'] ?? 0, 'g' => 'linear-gradient(135deg,#10b981,#059669)'],
        ['label' => 'Classes', 'value' => $stats['classes'] ?? 0, 'g' => 'linear-gradient(135deg,#f59e0b,#d97706)'],
        ['label' => 'Years', 'value' => data_get($content,'years',25), 'g' => 'linear-gradient(135deg,#ec4899,#db2777)'],
    ];
@endphp
<section class="sw-section swstats3">
    <div class="sw-container">
        <div class="sw-head-center">
            <span class="sw-eyebrow">{{ data_get($content, 'eyebrow', 'Our Impact') }}</span>
            <h2 class="sw-title">{{ data_get($content, 'title', 'Numbers That Speak') }}</h2>
        </div>
        <div class="swstats3-grid">
            @foreach($items as $item)
                <div class="swstats3-card" style="background:{{ $item['g'] }}">
                    <div class="swstats3-num" data-count="{{ (int) preg_replace('/\D/','',(string)($item['value'] ?? 0)) }}">0</div>
                    <div class="swstats3-lbl">{{ $item['label'] ?? '' }}</div>
                </div>
            @endforeach
        </div>
    </div>
</section>
@push('styles')
<style>
    .swstats3-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:22px}
    .swstats3-card{border-radius:20px;padding:36px 24px;text-align:center;color:#fff;box-shadow:0 16px 36px rgba(17,24,39,.14)}
    .swstats3-num{font-family:var(--sw-serif);font-size:3rem;font-weight:700;line-height:1}
    .swstats3-lbl{margin-top:8px;text-transform:uppercase;letter-spacing:.06em;font-size:.82rem;opacity:.92}
</style>
@endpush
@push('scripts')
<script>
(function(){var nums=document.querySelectorAll('.swstats3-num');function run(el){var t=+el.dataset.count,s=Math.max(1,Math.floor(t/60)),c=0;var iv=setInterval(function(){c+=s;if(c>=t){c=t;clearInterval(iv);}el.textContent=c.toLocaleString();},20);}if('IntersectionObserver' in window){var io=new IntersectionObserver(function(es){es.forEach(function(e){if(e.isIntersecting){run(e.target);io.unobserve(e.target);}});});nums.forEach(function(n){io.observe(n);});}else{nums.forEach(run);}})();
</script>
@endpush
