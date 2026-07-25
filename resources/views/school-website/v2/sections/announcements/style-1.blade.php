@php
    /** Scrolling list of announcements (latest notices). */
    $notices = data_get($erp, 'notices', collect());
@endphp
@if($notices->count())
<section class="sw-section swann">
    <div class="sw-container">
        <div class="swann-head">
            <div>
                <span class="sw-eyebrow">{{ data_get($content, 'eyebrow', 'Latest Announcements') }}</span>
                <h2 class="sw-title">{{ data_get($content, 'title', 'News & Updates') }}</h2>
            </div>
            <a class="sw-btn sw-btn-outline" href="{{ sw_url('/notices') }}">View All &#8594;</a>
        </div>
            <div class="swann-list">
                @foreach($notices as $n)
                    <a class="swann-item" href="{{ sw_url('/notices/'.$n->id) }}">
                        <span class="swann-dot"></span>
                        <span class="swann-body">
                            <strong>{{ $n->title }}</strong>
                            <small>{{ optional($n->published_at)->format('d M Y') }}</small>
                        </span>
                        <i class="swann-arrow">&#8594;</i>
                    </a>
                @endforeach
            </div>
    </div>
</section>
@endif
@push('styles')
<style>
    .swann-head{display:flex;align-items:flex-end;justify-content:space-between;margin-bottom:36px;flex-wrap:wrap;gap:14px}
    .swann-list{display:flex;flex-direction:column;gap:2px}
    .swann-item{display:flex;align-items:center;gap:16px;padding:18px 20px;border-radius:12px;transition:.15s}
    .swann-item:hover{background:var(--sw-bg-alt)}
    .swann-dot{width:10px;height:10px;border-radius:50%;background:var(--sw-accent);flex-shrink:0}
    .swann-body{flex:1;display:flex;justify-content:space-between;align-items:center;gap:16px}
    .swann-body strong{color:var(--sw-fg)}
    .swann-body small{color:var(--sw-muted);white-space:nowrap}
    .swann-arrow{color:var(--sw-primary);opacity:0;transition:.15s}
    .swann-item:hover .swann-arrow{opacity:1}
</style>
@endpush
