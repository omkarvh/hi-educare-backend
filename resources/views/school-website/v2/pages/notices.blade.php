@extends('school-website.v2.layouts.master', ['seoTitle' => $seoTitle ?? null])

@section('content')
    <div class="swpage-banner">
        <div class="sw-container">
            <span class="sw-eyebrow" style="color:#fff">Notice Board</span>
            <h1 class="swpage-title">Notices &amp; Circulars</h1>
        </div>
    </div>

    <section class="sw-section" style="padding-top:48px">
        <div class="sw-container">
            <div class="swnl">
                @forelse($notices as $n)
                    @php
                        $d = $n->published_at ? \Illuminate\Support\Carbon::parse($n->published_at) : null;
                        $body = trim(strip_tags($n->content ?? $n->body ?? $n->description ?? ''));
                        $isNew = $d && $d->gt(now()->subDays(7));
                        $isImportant = ($n->priority ?? 'normal') !== 'normal';
                    @endphp
                    <a class="swnl-row" href="{{ sw_url('/notices/'.$n->id) }}">
                        <div class="swnl-date">
                            <span class="swnl-day">{{ $d ? $d->format('d') : '—' }}</span>
                            <span class="swnl-mon">{{ $d ? $d->format('M Y') : '' }}</span>
                        </div>
                        <div class="swnl-body">
                            <h2 class="swnl-title">{{ $n->title }} @if($isImportant)<span class="swnl-new" style="background:#dc2626">Important</span>@endif @if($isNew)<span class="swnl-new">New</span>@endif</h2>
                            @if($body !== '')
                                <p class="swnl-excerpt">{{ \Illuminate\Support\Str::limit($body, 180) }}</p>
                            @endif
                        </div>
                        <span class="swnl-ic">{!! \App\Services\SchoolWebsite\SwIcons::svg('bell', 17) !!}</span>
                    </a>
                @empty
                    <p style="text-align:center;color:var(--sw-muted)">Nothing here yet — please check back soon.</p>
                @endforelse
            </div>

            @if($notices->hasPages())
                <div class="swlist-pager">
                    @if($notices->previousPageUrl())<a class="sw-btn sw-btn-outline" href="{{ $notices->previousPageUrl() }}">&#8592; Newer</a>@else<span></span>@endif
                    @if($notices->nextPageUrl())<a class="sw-btn sw-btn-outline" href="{{ $notices->nextPageUrl() }}">Older &#8594;</a>@endif
                </div>
            @endif
        </div>
    </section>
@endsection

@push('styles')
<style>
    .swpage-banner{background:linear-gradient(135deg,var(--sw-primary),var(--sw-secondary));color:#fff;padding:56px 0 42px;border-top:3px solid var(--sw-accent)}
    .swpage-title{font-family:var(--sw-serif);font-size:clamp(2rem,4vw,2.8rem);font-weight:700;margin:.2em 0 0;color:#fff}
    .swnl{border:1px solid var(--sw-border);border-radius:var(--sw-radius);overflow:hidden;background:var(--sw-bg)}
    .swnl-row{display:flex;align-items:center;gap:20px;padding:18px 22px;border-bottom:1px solid var(--sw-border);transition:.15s;color:inherit;text-decoration:none}
    .swnl-row:last-child{border-bottom:none}
    .swnl-row:hover{background:color-mix(in srgb,var(--sw-primary) 3.5%,var(--sw-bg))}
    .swnl-date{flex-shrink:0;width:72px;height:64px;border-radius:12px;background:linear-gradient(135deg,var(--sw-primary),var(--sw-secondary));color:#fff;display:flex;flex-direction:column;align-items:center;justify-content:center}
    .swnl-day{font-family:var(--sw-serif);font-size:1.45rem;font-weight:700;line-height:1}
    .swnl-mon{text-transform:uppercase;font-size:.62rem;letter-spacing:.08em;margin-top:3px;opacity:.9}
    .swnl-body{flex:1;min-width:0}
    .swnl-title{font-family:var(--sw-serif);font-size:1.12rem;margin:0;color:var(--sw-fg)}
    .swnl-new{display:inline-block;background:var(--sw-accent);color:#fff;font-family:var(--sw-sans);font-size:.62rem;font-weight:800;letter-spacing:.08em;text-transform:uppercase;padding:3px 9px;border-radius:999px;vertical-align:3px;margin-left:8px}
    .swnl-excerpt{color:var(--sw-muted);margin:.35em 0 0;font-size:.92rem}
    .swnl-ic{flex-shrink:0;color:var(--sw-border);transition:.15s}
    .swnl-row:hover .swnl-ic{color:var(--sw-primary)}
    .swlist-pager{display:flex;justify-content:space-between;margin-top:28px}
    @media(max-width:640px){
        .swnl-row{gap:14px;padding:14px 16px}
        .swnl-date{width:58px;height:54px}
        .swnl-ic{display:none}
    }
</style>
@endpush
