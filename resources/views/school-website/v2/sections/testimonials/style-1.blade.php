@php
    /** Slider cards from CMS testimonials; content fallback. */
    $items = data_get($erp, 'testimonials', collect());
    if (!$items->count()) {
        $items = collect(array_map(fn ($i) => (object) $i, data_get($content, 'items') ?: []));
    }
    $uid = 'tst'.$section->id;
@endphp
@if($items->count())
<section class="sw-section swtst" id="{{ $uid }}">
    <div class="sw-container">
        <div class="sw-head-center">
            <span class="sw-eyebrow">{{ data_get($content, 'eyebrow', 'Voices') }}</span>
            <h2 class="sw-title">{{ data_get($content, 'title', 'What Our Community Says') }}</h2>
        </div>
        <div class="swtst-track">
            @foreach($items as $t)
                @php $img = ($t->image ?? null) ? \App\Support\Media::url($t->image) : null; @endphp
                <figure class="swtst-card">
                    <div class="swtst-quote">&#8220;</div>
                    <blockquote class="swtst-text">{{ $t->content }}</blockquote>
                    <figcaption class="swtst-by">
                        @if($img)<img src="{{ $img }}" alt="{{ $t->name }}">@else<span class="swtst-avatar">{{ strtoupper(mb_substr($t->name,0,1)) }}</span>@endif
                        <span><strong>{{ $t->name }}</strong><br><small>{{ $t->role }}</small></span>
                    </figcaption>
                </figure>
            @endforeach
        </div>
    </div>
</section>
@endif
@push('styles')
<style>
    .swtst-track{display:grid;grid-template-columns:repeat(auto-fit,minmax(300px,1fr));gap:24px}
    .swtst-card{background:var(--sw-bg);border:1px solid var(--sw-border);border-radius:var(--sw-radius);padding:30px;position:relative;margin:0}
    .swtst-quote{font-family:var(--sw-serif);font-size:3.5rem;color:var(--sw-accent);line-height:.6;opacity:.5}
    .swtst-text{font-size:1.02rem;color:var(--sw-fg);margin:10px 0 22px;font-style:italic}
    .swtst-by{display:flex;align-items:center;gap:12px;color:var(--sw-muted)}
    .swtst-by img,.swtst-avatar{width:46px;height:46px;border-radius:50%;object-fit:cover}
    .swtst-avatar{display:grid;place-items:center;background:var(--sw-primary);color:#fff;font-weight:700}
    .swtst-by strong{color:var(--sw-fg)}
</style>
@endpush
