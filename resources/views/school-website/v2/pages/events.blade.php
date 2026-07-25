@extends('school-website.v2.layouts.master', ['seoTitle' => $seoTitle ?? null])

@section('content')
    <div class="swpage-banner">
        <div class="sw-container">
            <span class="sw-eyebrow" style="color:#fff">School Calendar</span>
            <h1 class="swpage-title">Events &amp; Activities</h1>
        </div>
    </div>

    <section class="sw-section">
        <div class="sw-container">
            @forelse($events as $event)
                @php $d = $event->start_date ? \Illuminate\Support\Carbon::parse($event->start_date) : null; @endphp
                <article class="swev-card">
                    @if($d)
                        <div class="swev-date">
                            <span class="swev-day">{{ $d->format('d') }}</span>
                            <span class="swev-mon">{{ $d->format('M Y') }}</span>
                        </div>
                    @endif
                    <div>
                        <h2 class="swev-title">{{ $event->title }}</h2>
                        <p class="swev-meta">@if($d){{ $d->format('l') }}@endif @if($event->venue ?? null) · {{ $event->venue }}@endif</p>
                        @if(trim(strip_tags($event->description ?? '')) !== '')
                            <p class="swev-desc">{{ strip_tags($event->description) }}</p>
                        @endif
                    </div>
                </article>
            @empty
                <p style="text-align:center;color:var(--sw-muted)">Nothing scheduled right now — please check back soon.</p>
            @endforelse

            @if($events->hasPages())
                <div class="swlist-pager" style="display:flex;justify-content:space-between;margin-top:32px">
                    @if($events->previousPageUrl())<a class="sw-btn sw-btn-outline" href="{{ $events->previousPageUrl() }}">&#8592; Newer</a>@else<span></span>@endif
                    @if($events->nextPageUrl())<a class="sw-btn sw-btn-outline" href="{{ $events->nextPageUrl() }}">Older &#8594;</a>@endif
                </div>
            @endif
        </div>
    </section>
@endsection

@push('styles')
<style>
    .swpage-banner{background:linear-gradient(135deg,var(--sw-primary),var(--sw-secondary));color:#fff;padding:56px 0 42px;border-top:3px solid var(--sw-accent)}
    .swpage-title{font-family:var(--sw-serif);font-size:clamp(2rem,4vw,2.8rem);font-weight:700;margin:.2em 0 0;color:#fff}
    .swev-card{display:flex;gap:22px;align-items:flex-start;background:var(--sw-bg);border:1px solid var(--sw-border);border-radius:var(--sw-radius);padding:24px 28px;margin-bottom:18px}
    .swev-date{flex-shrink:0;min-width:84px;border-radius:12px;background:linear-gradient(135deg,var(--sw-primary),var(--sw-secondary));color:#fff;display:flex;flex-direction:column;align-items:center;justify-content:center;padding:12px 10px}
    .swev-day{font-family:var(--sw-serif);font-size:1.7rem;font-weight:700;line-height:1}
    .swev-mon{text-transform:uppercase;font-size:.68rem;letter-spacing:.08em;margin-top:4px}
    .swev-title{font-family:var(--sw-serif);font-size:1.25rem;margin:0 0 .2em}
    .swev-meta{color:var(--sw-accent);font-weight:600;font-size:.85rem;margin:0 0 .5em}
    .swev-desc{color:var(--sw-muted);font-size:.95rem;margin:0}
</style>
@endpush
