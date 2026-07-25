@php
    /** Horizontal timeline of events. */
    $events = data_get($erp, 'events', collect());
@endphp
<section class="sw-section sw-section-alt swev2">
    <div class="sw-container">
        <div class="sw-head-center">
            <span class="sw-eyebrow">{{ data_get($content, 'eyebrow', 'Calendar') }}</span>
            <h2 class="sw-title">{{ data_get($content, 'title', 'Upcoming Events') }}</h2>
        </div>
        @if($events->count())
            <div class="swev2-track">
                @foreach($events as $event)
                    @php $d = $event->start_date ? \Illuminate\Support\Carbon::parse($event->start_date) : null; @endphp
                    <div class="swev2-item">
                        <div class="swev2-node"></div>
                        @if($d)<div class="swev2-date">{{ $d->format('d M') }}</div>@endif
                        <div class="swev2-card">
                            <h3>{{ $event->title }}</h3>
                            <p>{{ \Illuminate\Support\Str::limit(strip_tags($event->description ?? ''), 70) }}</p>
                        </div>
                    </div>
                @endforeach
            </div>
        @else
            <p style="text-align:center;color:var(--sw-muted)">No upcoming events.</p>
        @endif
    </div>
</section>
@push('styles')
<style>
    .swev2-track{display:flex;gap:24px;overflow-x:auto;padding:20px 4px 24px;position:relative}
    .swev2-item{flex:0 0 240px;position:relative;padding-top:34px}
    .swev2-track::before{content:"";position:absolute;left:0;right:0;top:40px;height:2px;background:var(--sw-border)}
    .swev2-node{position:absolute;top:34px;left:0;width:14px;height:14px;border-radius:50%;background:var(--sw-primary);border:3px solid var(--sw-bg);box-shadow:0 0 0 2px var(--sw-primary)}
    .swev2-date{color:var(--sw-accent);font-weight:700;font-size:.85rem;margin-bottom:8px}
    .swev2-card{background:var(--sw-bg);border:1px solid var(--sw-border);border-radius:12px;padding:18px}
    .swev2-card h3{font-size:1.02rem;margin:0 0 .3em;font-family:var(--sw-serif)}
    .swev2-card p{color:var(--sw-muted);margin:0;font-size:.9rem}
</style>
@endpush
