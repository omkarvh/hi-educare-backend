@php
    /** Parallax background strip with light counters. */
    $stats = data_get($erp, 'stats', []);
    $items = data_get($content, 'items') ?: [
        ['label' => 'Students Enrolled', 'value' => $stats['students'] ?? 0],
        ['label' => 'Expert Teachers', 'value' => $stats['staff'] ?? 0],
        ['label' => 'Classes', 'value' => $stats['classes'] ?? 0],
        ['label' => 'Years of Excellence', 'value' => data_get($content,'years',25)],
    ];
    $bg = data_get($content, 'image');
    $bg = $bg ? \App\Support\Media::url($bg) : null;
@endphp
<section class="swstats2" style="{{ $bg ? "background-image:linear-gradient(rgba(15,23,42,.8),rgba(15,23,42,.8)),url('$bg')" : 'background:linear-gradient(135deg,var(--sw-secondary),var(--sw-primary))' }}">
    <div class="sw-container swstats2-grid">
        @foreach($items as $item)
            <div class="swstats2-cell">
                <div class="swstats2-num" data-count="{{ (int) preg_replace('/\D/','',(string)($item['value'] ?? 0)) }}">0</div>
                <div class="swstats2-lbl">{{ $item['label'] ?? '' }}</div>
            </div>
        @endforeach
    </div>
</section>
@push('styles')
<style>
    .swstats2{background-size:cover;background-position:center;background-attachment:fixed;color:#fff;padding:72px 0}
    .swstats2-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:20px;text-align:center}
    .swstats2-cell{border-right:1px solid rgba(255,255,255,.16)}
    .swstats2-cell:last-child{border-right:none}
    .swstats2-num{font-family:var(--sw-serif);font-size:3.2rem;font-weight:700;line-height:1}
    .swstats2-lbl{opacity:.85;text-transform:uppercase;letter-spacing:.06em;font-size:.82rem;margin-top:6px}
    @media(max-width:860px){.swstats2-cell{border-right:none}}
</style>
@endpush
@push('scripts')
<script>
(function(){
    var nums=document.querySelectorAll('.swstats2-num');
    function run(el){var t=+el.dataset.count,s=Math.max(1,Math.floor(t/60)),c=0;var iv=setInterval(function(){c+=s;if(c>=t){c=t;clearInterval(iv);}el.textContent=c.toLocaleString();},20);}
    if('IntersectionObserver' in window){var io=new IntersectionObserver(function(es){es.forEach(function(e){if(e.isIntersecting){run(e.target);io.unobserve(e.target);}});});nums.forEach(function(n){io.observe(n);});}else{nums.forEach(run);}
})();
</script>
@endpush
