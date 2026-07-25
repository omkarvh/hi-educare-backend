@php
    /** Timeline list of notices. */
    $notices = data_get($erp, 'notices', collect());
@endphp
@if($notices->count())
<section class="sw-section swnot2">
    <div class="sw-container" style="max-width:820px">
        <div class="sw-head-center">
            <span class="sw-eyebrow">{{ data_get($content, 'eyebrow', 'Notice Board') }}</span>
            <h2 class="sw-title">{{ data_get($content, 'title', 'Official Notices') }}</h2>
        </div>
            <div class="swnot2-line">
                @foreach($notices as $n)
                    <a class="swnot2-item" href="{{ sw_url('/notices/'.$n->id) }}">
                        <span class="swnot2-node"></span>
                        <div class="swnot2-card">
                            <time>{{ optional($n->published_at)->format('d M Y') }}</time>
                            <h3>{{ $n->title }}</h3>
                            <p>{{ \Illuminate\Support\Str::limit(strip_tags($n->content ?? $n->body ?? $n->description ?? ''), 110) }}</p>
                        </div>
                    </a>
                @endforeach
            </div>
    </div>
</section>
@endif
@push('styles')
<style>
    .swnot2-line{position:relative;padding-left:28px}
    .swnot2-line::before{content:"";position:absolute;left:5px;top:6px;bottom:6px;width:2px;background:var(--sw-border)}
    .swnot2-item{display:block;position:relative;margin-bottom:18px}
    .swnot2-node{position:absolute;left:-27px;top:22px;width:12px;height:12px;border-radius:50%;background:var(--sw-primary);border:3px solid var(--sw-bg);box-shadow:0 0 0 2px var(--sw-primary)}
    .swnot2-card{background:var(--sw-bg);border:1px solid var(--sw-border);border-radius:12px;padding:18px 22px;transition:.2s}
    .swnot2-item:hover .swnot2-card{box-shadow:0 10px 26px rgba(17,24,39,.08);transform:translateX(3px)}
    .swnot2-card time{color:var(--sw-accent);font-weight:700;font-size:.8rem}
    .swnot2-card h3{margin:.3em 0;font-size:1.06rem;font-family:var(--sw-serif)}
    .swnot2-card p{color:var(--sw-muted);margin:0;font-size:.92rem}
</style>
@endpush
