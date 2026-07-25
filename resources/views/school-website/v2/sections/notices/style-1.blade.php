@php
    /** Card grid of latest notices (live ERP data). */
    $notices = data_get($erp, 'notices', collect());
@endphp
@if($notices->count())
<section class="sw-section sw-section-alt swnotices">
    <div class="sw-container">
        <div class="sw-head-center">
            <span class="sw-eyebrow">{{ data_get($content, 'eyebrow', 'Stay Updated') }}</span>
            <h2 class="sw-title">{{ data_get($content, 'title', 'Latest Notices') }}</h2>
        </div>
            <div class="swnotices-grid">
                @foreach($notices as $notice)
                    <a class="swnotices-card" href="{{ sw_url('/notices/'.$notice->id) }}">
                        <time class="swnotices-date">{{ optional($notice->published_at)->format('d M Y') }}</time>
                        <h3 class="swnotices-title">{{ $notice->title }}</h3>
                        <p class="swnotices-excerpt">{{ \Illuminate\Support\Str::limit(strip_tags($notice->content ?? $notice->body ?? $notice->description ?? ''), 120) }}</p>
                    </a>
                @endforeach
            </div>
            <div style="text-align:center;margin-top:32px">
                <a class="sw-btn" href="{{ sw_url('/notices') }}">View all notices</a>
            </div>
    </div>
</section>
@endif
@push('styles')
<style>
    .swnotices-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(280px,1fr));gap:22px}
    .swnotices-card{display:block;color:inherit;text-decoration:none;background:var(--sw-bg);border:1px solid var(--sw-border);border-left:4px solid var(--sw-primary);border-radius:var(--sw-radius);padding:26px;transition:.2s}
    .swnotices-card:hover{box-shadow:0 12px 30px rgba(17,24,39,.08);transform:translateY(-3px)}
    .swnotices-date{color:var(--sw-accent);font-weight:700;font-size:.82rem}
    .swnotices-title{margin:.4em 0;font-size:1.1rem;font-family:var(--sw-serif)}
    .swnotices-excerpt{color:var(--sw-muted);margin:0;font-size:.95rem}
</style>
@endpush
