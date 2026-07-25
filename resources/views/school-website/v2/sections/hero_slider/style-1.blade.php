@php
    /** Fullscreen carousel. Uses hero slides; falls back to section content. */
    $items = ($slides ?? collect())->count()
        ? $slides
        : collect([(object) [
            'image'    => data_get($content, 'image'),
            'title'    => data_get($content, 'title', $school->name),
            'subtitle' => data_get($content, 'subtitle'),
            'cta_text' => data_get($content, 'cta_text'),
            'cta_link' => data_get($content, 'cta_link'),
        ]]);
    $uid = 'hero'.$section->id;
@endphp
<section class="swhero" id="{{ $uid }}">
    <div class="swhero-track">
        @foreach($items as $i => $slide)
            @php
                $img = $slide->image ? \App\Support\Media::url($slide->image) : null;
                $art = \App\Services\SchoolWebsite\StockImages::heroArt($i);
            @endphp
            <div class="swhero-slide {{ $i === 0 ? 'active' : '' }}" style="{{ $img ? "background-image:linear-gradient(rgba(15,23,42,.55),rgba(15,23,42,.55)),url('$img')" : 'background-image:'.\App\Services\SchoolWebsite\StockImages::themedLayer($art) }}">
                <div class="sw-container swhero-in">
                    @if(data_get($content,'eyebrow'))<span class="swhero-eyebrow">{{ data_get($content,'eyebrow') }}</span>@endif
                    @if($slide->title)<h1 class="swhero-title">{{ $slide->title }}</h1>@endif
                    @if($slide->subtitle)<p class="swhero-sub">{{ $slide->subtitle }}</p>@endif
                    @if(!empty($slide->cta_text))<a class="sw-btn sw-btn-glass swhero-cta" href="{{ sw_url($slide->cta_link ?: '#') }}">{{ $slide->cta_text }} &#8594;</a>@endif
                </div>
            </div>
        @endforeach
    </div>
    @if($items->count() > 1)
        <div class="swhero-dots">
            @foreach($items as $i => $slide)
                <button data-i="{{ $i }}" class="{{ $i === 0 ? 'active' : '' }}" aria-label="Slide {{ $i + 1 }}"></button>
            @endforeach
        </div>
    @endif
</section>
@push('styles')
<style>
    .swhero{position:relative}
    .swhero-slide{display:none;min-height:86vh;align-items:center;background-size:cover !important;background-position:center !important;color:#fff}
    .swhero-slide.active{display:flex}
    .swhero-in{max-width:820px}
    .swhero-eyebrow{display:inline-block;color:#fff;background:rgba(255,255,255,.16);border:1px solid rgba(255,255,255,.35);padding:6px 16px;border-radius:999px;font-size:.74rem;letter-spacing:.14em;text-transform:uppercase;font-weight:600;margin-bottom:20px}
    .swhero-title{font-family:var(--sw-serif);font-size:clamp(2.2rem,5.4vw,4rem);font-weight:700;line-height:1.1;margin:0 0 .35em;text-shadow:0 2px 24px rgba(0,0,0,.4)}
    .swhero-sub{font-size:1.2rem;opacity:.95;margin:0 0 1.8em;max-width:620px}
    .swhero-dots{position:absolute;bottom:24px;left:0;right:0;display:flex;gap:10px;justify-content:center}
    .swhero-dots button{width:12px;height:12px;border-radius:50%;border:2px solid #fff;background:transparent;cursor:pointer;padding:0}
    .swhero-dots button.active{background:#fff}
</style>
@endpush
@if($items->count() > 1)
@push('scripts')
<script>
(function(){
    var root=document.getElementById('{{ $uid }}');
    if(!root)return;
    var slides=root.querySelectorAll('.swhero-slide'),dots=root.querySelectorAll('.swhero-dots button'),cur=0;
    function go(n){slides[cur].classList.remove('active');dots[cur]&&dots[cur].classList.remove('active');cur=(n+slides.length)%slides.length;slides[cur].classList.add('active');dots[cur]&&dots[cur].classList.add('active');}
    dots.forEach(function(d){d.addEventListener('click',function(){go(+d.dataset.i);});});
    setInterval(function(){go(cur+1);},6000);
})();
</script>
@endpush
@endif
