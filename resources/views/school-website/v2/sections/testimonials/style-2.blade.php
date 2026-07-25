@php
    /** Single large rotating quote. */
    $items = data_get($erp, 'testimonials', collect());
    if (!$items->count()) {
        $items = collect(array_map(fn ($i) => (object) $i, data_get($content, 'items') ?: []));
    }
    $uid = 'tst2'.$section->id;
@endphp
@if($items->count())
<section class="sw-section sw-section-alt swtst2" id="{{ $uid }}">
    <div class="sw-container" style="max-width:760px;text-align:center">
        <span class="sw-eyebrow">{{ data_get($content, 'eyebrow', 'Testimonials') }}</span>
        <div class="swtst2-stage">
            @foreach($items as $i => $t)
                <figure class="swtst2-slide {{ $i===0?'active':'' }}">
                    <blockquote class="swtst2-quote">&#8220;{{ $t->content }}&#8221;</blockquote>
                    <figcaption class="swtst2-by"><strong>{{ $t->name }}</strong> · {{ $t->role }}</figcaption>
                </figure>
            @endforeach
        </div>
        @if($items->count()>1)
            <div class="swtst2-dots">@foreach($items as $i=>$t)<button data-i="{{ $i }}" class="{{ $i===0?'active':'' }}"></button>@endforeach</div>
        @endif
    </div>
</section>
@endif
@push('styles')
<style>
    .swtst2-stage{position:relative;min-height:180px;margin-top:14px}
    .swtst2-slide{display:none;margin:0}
    .swtst2-slide.active{display:block}
    .swtst2-quote{font-family:var(--sw-serif);font-size:clamp(1.3rem,2.6vw,1.9rem);font-style:italic;color:var(--sw-fg);line-height:1.5;margin:0 0 20px}
    .swtst2-by{color:var(--sw-muted)}
    .swtst2-by strong{color:var(--sw-primary)}
    .swtst2-dots{display:flex;gap:8px;justify-content:center;margin-top:20px}
    .swtst2-dots button{width:10px;height:10px;border-radius:50%;border:0;background:var(--sw-border);cursor:pointer}
    .swtst2-dots button.active{background:var(--sw-primary)}
</style>
@endpush
@if($items->count()>1)
@push('scripts')
<script>
(function(){var r=document.getElementById('{{ $uid }}');if(!r)return;var s=r.querySelectorAll('.swtst2-slide'),d=r.querySelectorAll('.swtst2-dots button'),c=0;function go(n){s[c].classList.remove('active');d[c]&&d[c].classList.remove('active');c=(n+s.length)%s.length;s[c].classList.add('active');d[c]&&d[c].classList.add('active');}d.forEach(function(b){b.addEventListener('click',function(){go(+b.dataset.i);});});setInterval(function(){go(c+1);},6000);})();
</script>
@endpush
@endif
