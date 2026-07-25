@php
    /** Calendar cards from live ERP events. */
    $events = data_get($erp, 'events', collect());
@endphp
@if($events->count())
<section class="sw-section swevents">
    <div class="sw-container">
        <div class="sw-head-center">
            <span class="sw-eyebrow">{{ data_get($content, 'eyebrow', "What's On") }}</span>
            <h2 class="sw-title">{{ data_get($content, 'title', 'Upcoming Events') }}</h2>
        </div>
            <div class="swevents-grid">
                @foreach($events as $event)
                    @php $d = $event->start_date ? \Illuminate\Support\Carbon::parse($event->start_date) : null; @endphp
                    <article class="swevents-card">
                        @if($d)
                            <div class="swevents-date">
                                <span class="swevents-day">{{ $d->format('d') }}</span>
                                <span class="swevents-mon">{{ $d->format('M') }}</span>
                            </div>
                        @endif
                        <div class="swevents-body">
                            <h3 class="swevents-title">{{ $event->title }}</h3>
                            <p class="swevents-meta">@if($d){{ $d->format('l, g:i A') }}@endif @if($event->venue ?? null)· {{ $event->venue }}@endif</p>
                            <p class="swevents-desc">{{ \Illuminate\Support\Str::limit(strip_tags($event->description ?? ''), 90) }}</p>
                        </div>
                    </article>
                @endforeach
            </div>
            <div style="text-align:center;margin-top:32px"><a class="sw-btn sw-btn-outline" href="{{ sw_url('/events') }}">All events</a></div>
    </div>
</section>
@endif
@push('styles')
<style>
    .swevents-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(320px,1fr));gap:22px}
    .swevents-card{display:flex;gap:18px;background:var(--sw-bg);border:1px solid var(--sw-border);border-radius:var(--sw-radius);padding:22px;transition:.2s}
    .swevents-card:hover{box-shadow:0 12px 30px rgba(17,24,39,.08)}
    .swevents-date{flex-shrink:0;width:66px;height:66px;border-radius:12px;background:linear-gradient(135deg,var(--sw-primary),var(--sw-secondary));color:#fff;display:flex;flex-direction:column;align-items:center;justify-content:center}
    .swevents-day{font-family:var(--sw-serif);font-size:1.5rem;font-weight:700;line-height:1}
    .swevents-mon{text-transform:uppercase;font-size:.7rem;letter-spacing:.08em}
    .swevents-title{font-size:1.08rem;margin:0 0 .25em;font-family:var(--sw-serif)}
    .swevents-meta{color:var(--sw-accent);font-weight:600;font-size:.82rem;margin:0 0 .5em}
    .swevents-desc{color:var(--sw-muted);font-size:.92rem;margin:0}
</style>
@endpush
