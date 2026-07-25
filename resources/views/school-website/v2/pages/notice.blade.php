@extends('school-website.v2.layouts.master', ['seoTitle' => $seoTitle ?? null])

@section('content')
    @php
        $d = $notice->published_at ? \Illuminate\Support\Carbon::parse($notice->published_at) : null;
        $isNew = $d && $d->gt(now()->subDays(7));
        $isImportant = ($notice->priority ?? 'normal') !== 'normal';
        /** Admin-authored rich text from the school panel — output as a plain
            string, NEVER Blade/PHP-compiled (cross-tenant RCE guard). */
        $body = trim((string) ($notice->content ?? ''));
    @endphp

    <div class="swpage-banner">
        <div class="sw-container swnd-wrap">
            <a class="swnd-back" href="{{ sw_url('/notices') }}">&#8592; All notices</a>
            <span class="sw-eyebrow" style="color:#fff">Notice Board</span>
            <h1 class="swpage-title">{{ $notice->title }}</h1>
            <p class="swnd-meta">
                @if($d)<time datetime="{{ $d->toDateString() }}">{{ $d->format('d M Y') }}</time>@endif
                @if($isImportant)<span class="swnd-tag" style="background:#dc2626">Important</span>@endif
                @if($isNew)<span class="swnd-tag">New</span>@endif
            </p>
        </div>
    </div>

    <section class="sw-section" style="padding-top:48px">
        <div class="sw-container swnd-wrap">
            <article class="swnd-card">
                @if($body !== '')
                    <div class="swnd-content">{!! $body !!}</div>
                @else
                    <p style="color:var(--sw-muted);margin:0">No further details were provided for this notice.</p>
                @endif
            </article>

            <div class="swnd-foot">
                <a class="sw-btn sw-btn-outline" href="{{ sw_url('/notices') }}">&#8592; Back to all notices</a>
            </div>
        </div>
    </section>
@endsection

@push('styles')
<style>
    /* One reading column: banner and card share a width so their edges line up
       (the default .sw-container is 1180px, which left the card floating). */
    .swnd-wrap{max-width:880px}
    .swpage-banner{background:linear-gradient(135deg,var(--sw-primary),var(--sw-secondary));color:#fff;padding:56px 0 42px;border-top:3px solid var(--sw-accent)}
    .swpage-title{font-family:var(--sw-serif);font-size:clamp(1.7rem,3.4vw,2.5rem);font-weight:700;margin:.2em 0 0;color:#fff}
    .swnd-back{display:inline-block;color:#fff;opacity:.85;font-size:.85rem;font-weight:600;margin-bottom:18px}
    .swnd-back:hover{opacity:1}
    .swnd-meta{display:flex;align-items:center;gap:10px;flex-wrap:wrap;margin:.9em 0 0;color:#fff;opacity:.9;font-size:.9rem}
    .swnd-tag{display:inline-block;background:var(--sw-accent);color:#fff;font-size:.62rem;font-weight:800;letter-spacing:.08em;text-transform:uppercase;padding:3px 9px;border-radius:999px}
    .swnd-card{background:var(--sw-bg);border:1px solid var(--sw-border);border-radius:var(--sw-radius);padding:34px}
    .swnd-content{color:var(--sw-fg);font-size:1rem;line-height:1.75;overflow-wrap:break-word}
    .swnd-content > :first-child{margin-top:0}
    .swnd-content > :last-child{margin-bottom:0}
    /* Editor output often ends with <p><br></p> — otherwise it pads the card. */
    .swnd-content p:empty{display:none}
    .swnd-content > p:last-child:has(> br:only-child){display:none}
    .swnd-content p{margin:0 0 1em}
    .swnd-content h1,.swnd-content h2,.swnd-content h3,.swnd-content h4{font-family:var(--sw-serif);margin:1.4em 0 .5em;line-height:1.3}
    .swnd-content ul,.swnd-content ol{margin:0 0 1em;padding-left:1.4em}
    .swnd-content li{margin-bottom:.4em}
    .swnd-content a{color:var(--sw-primary);text-decoration:underline}
    .swnd-content img{max-width:100%;height:auto;border-radius:10px}
    .swnd-content blockquote{margin:1em 0;padding:.6em 1.1em;border-left:3px solid var(--sw-accent);color:var(--sw-muted)}
    .swnd-content table{width:100%;border-collapse:collapse;margin:0 0 1em;display:block;overflow-x:auto}
    .swnd-content th,.swnd-content td{border:1px solid var(--sw-border);padding:8px 12px;text-align:left}
    .swnd-foot{margin-top:28px}
    @media(max-width:640px){
        .swnd-card{padding:22px 18px}
    }
</style>
@endpush
