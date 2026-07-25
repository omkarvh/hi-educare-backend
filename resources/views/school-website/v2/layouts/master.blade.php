@php
    /** @var \App\Models\School $school */
    /** @var \App\Models\SchoolWebsite\Config $config */
    $colors = $colors ?? ['primary' => '#1b5e20', 'secondary' => '#0c3d10', 'accent' => '#f59e0b', 'bg_mode' => 'light'];
    $nav = $nav ?? collect();
    $seo = $config->seo_config ?? [];
    $social = $config->social_links ?? [];
    $tickerItems = collect();
    if (isset($erp['notices'])) { $tickerItems = $erp['notices']->take(6); }
    $pageTitle = ($seoTitle ?? null) ?: ($seo['title'] ?? null) ?: ($school->name ?? config('app.name'));
    $affiliation = data_get($config->header_config, 'affiliation', 'Affiliated to C.B.S.E., New Delhi');
    // Topbar contact — a per-website override falls back to the school profile.
    $topPhone = data_get($config->header_config, 'topbar_phone') ?: ($school->phone ?? null);
    $topEmail = data_get($config->header_config, 'topbar_email') ?: ($school->email ?? null);
    $pairing = \App\Services\SchoolWebsite\FontPairings::resolve(data_get($config->typography, 'pairing'));

    // Which mark appears beside the school name (header + footer). A wide logo
    // with baked-in text often clashes with the typed name — schools can pick
    // the square favicon mark, a dedicated website logo, or none.
    $logoMode = data_get($config->header_config, 'logo_mode', 'logo');
    $brandLogoPath = match ($logoMode) {
        'none'    => null,
        'favicon' => ($config->favicon ?: $school->favicon) ?: $school->logo,
        'custom'  => data_get($config->header_config, 'logo') ?: $school->logo,
        default   => $school->logo,
    };
    $brandLogo = $brandLogoPath ? \App\Support\Media::url($brandLogoPath) : null;
@endphp
<!DOCTYPE html>
<html lang="en" data-bg-mode="{{ $colors['bg_mode'] ?? 'light' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $pageTitle }}</title>
    @php $seoDesc = $seoDescription ?? ($seo['description'] ?? ''); @endphp
    <meta name="description" content="{{ $seoDesc }}">
    @if(!empty($seo['keywords']))<meta name="keywords" content="{{ $seo['keywords'] }}">@endif
    {{-- Open Graph / social share --}}
    <meta property="og:title" content="{{ $pageTitle }}">
    <meta property="og:description" content="{{ $seoDesc }}">
    <meta property="og:type" content="website">
    @if(!empty($seo['og_image']))<meta property="og:image" content="{{ \App\Support\Media::url($seo['og_image']) }}">@endif
    @if($school->logo ?? null)
        <link rel="icon" href="{{ \App\Support\Media::url($config->favicon ?: $school->logo) }}">
    @endif
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    @if($pairing['google'])<link href="{{ $pairing['google'] }}" rel="stylesheet">@endif
    <style>
        :root{
            --sw-primary: {{ $colors['primary'] ?? '#1b5e20' }};
            --sw-secondary: {{ $colors['secondary'] ?? '#0c3d10' }};
            --sw-accent: {{ $colors['accent'] ?? '#f59e0b' }};
            --sw-fg:#1f2937; --sw-muted:#6b7280; --sw-bg:#ffffff; --sw-bg-alt:#f7f9f8;
            --sw-border:#e6eae8; --sw-radius:16px; --sw-maxw:1180px;
            --sw-serif: {!! $pairing['heading'] !!};
            --sw-sans: {!! $pairing['body'] !!};
        }
        html[data-bg-mode="dark"]{--sw-fg:#e5e7eb;--sw-muted:#9ca3af;--sw-bg:#0b1220;--sw-bg-alt:#0f1830;--sw-border:#1f2a44;}
        *{box-sizing:border-box}
        html{scroll-behavior:smooth}
        body{margin:0;font-family:var(--sw-sans);color:var(--sw-fg);background:var(--sw-bg);line-height:1.65;font-size:16px}
        a{color:inherit;text-decoration:none}
        img{max-width:100%;display:block}
        h1,h2,h3,.sw-serif{font-family:var(--sw-serif);letter-spacing:-.01em}
        .sw-container{max-width:var(--sw-maxw);margin:0 auto;padding:0 22px}
        .sw-section{padding:84px 0}
        .sw-section-alt{background:var(--sw-bg-alt)}
        .sw-eyebrow{display:inline-block;color:var(--sw-primary);font-weight:700;letter-spacing:.16em;text-transform:uppercase;font-size:.72rem;margin-bottom:.6em}
        .sw-eyebrow::before{content:"";display:inline-block;width:26px;height:2px;background:var(--sw-accent);vertical-align:middle;margin-right:10px;margin-bottom:4px}
        .sw-title{font-size:clamp(1.8rem,3.6vw,2.6rem);margin:0 0 .35em;font-weight:700;color:var(--sw-fg)}
        .sw-head-center{text-align:center;max-width:640px;margin:0 auto 52px}
        .sw-btn{display:inline-flex;align-items:center;gap:8px;padding:13px 30px;border-radius:999px;background:var(--sw-primary);color:#fff;font-weight:600;font-family:var(--sw-sans);transition:.2s;border:0;cursor:pointer;white-space:nowrap}
        .sw-btn:hover{filter:brightness(1.08);transform:translateY(-1px)}
        .sw-btn-accent{background:var(--sw-accent)}
        .sw-btn-glass{background:rgba(255,255,255,.14);border:1.5px solid rgba(255,255,255,.6);backdrop-filter:blur(4px)}
        .sw-btn-outline{background:transparent;border:1.5px solid var(--sw-primary);color:var(--sw-primary)}

        /* Topbar */
        .sw-topbar{background:var(--sw-secondary);color:rgba(255,255,255,.85);font-size:.82rem}
        .sw-topbar-in{display:flex;align-items:center;justify-content:space-between;gap:16px;height:38px;overflow:hidden}
        .sw-ticker{display:flex;align-items:center;gap:8px;overflow:hidden;flex:1}
        .sw-ticker-label{background:var(--sw-accent);color:#111;font-weight:700;padding:2px 10px;border-radius:4px;font-size:.7rem;white-space:nowrap;text-transform:uppercase}
        .sw-ticker-track{white-space:nowrap;animation:sw-marquee 28s linear infinite}
        .sw-ticker-track a{margin-right:44px;opacity:.9}
        @keyframes sw-marquee{from{transform:translateX(0)}to{transform:translateX(-50%)}}
        .sw-topbar-meta{display:flex;gap:18px;white-space:nowrap}
        .sw-topbar-meta a:hover{color:#fff}

        /* Header */
        .sw-header{position:sticky;top:0;z-index:50;background:var(--sw-bg);border-bottom:1px solid var(--sw-border);box-shadow:0 1px 0 rgba(0,0,0,.02)}
        .sw-header-in{display:flex;align-items:center;justify-content:space-between;gap:20px;min-height:80px}
        .sw-brand{display:flex;align-items:center;gap:14px}
        .sw-brand img{height:52px;width:auto}
        .sw-brand-name{display:block;font-family:var(--sw-serif);font-weight:700;font-size:1.15rem;line-height:1.15;color:var(--sw-fg)}
        .sw-brand-sub{font-size:.7rem;color:var(--sw-muted);letter-spacing:.04em;text-transform:uppercase}
        .sw-nav{display:flex;gap:22px;align-items:center}
        .sw-nav a{font-weight:600;font-size:.9rem;color:var(--sw-fg);position:relative;padding:6px 0;white-space:nowrap}
        .sw-nav a::after{content:"";position:absolute;left:0;bottom:0;width:0;height:2px;background:var(--sw-primary);transition:width .2s}
        .sw-nav a:hover{color:var(--sw-primary)}
        .sw-nav a:hover::after{width:100%}
        .sw-nav-toggle{display:none;background:none;border:0;font-size:1.6rem;cursor:pointer;color:var(--sw-fg)}

        /* Footer */
        .sw-footer{background:var(--sw-secondary);color:rgba(255,255,255,.72);padding:64px 0 26px}
        .sw-footer a{color:rgba(255,255,255,.72)}
        .sw-footer a:hover{color:#fff}
        .sw-footer-grid{display:grid;grid-template-columns:2fr 1fr 1fr;gap:40px}
        .sw-footer h4{color:#fff;font-family:var(--sw-serif);margin:0 0 16px;font-size:1.05rem}
        .sw-footer-brand{display:flex;align-items:center;gap:12px;margin-bottom:14px}
        .sw-footer-brand img{height:46px}
        .sw-footer-social{display:flex;gap:10px;margin-top:16px}
        .sw-footer-social a{width:38px;height:38px;border-radius:50%;background:rgba(255,255,255,.1);display:grid;place-items:center;transition:.2s}
        .sw-footer-social a:hover{background:var(--sw-accent);color:#111}
        .sw-footer-bottom{border-top:1px solid rgba(255,255,255,.12);margin-top:44px;padding-top:22px;font-size:.82rem;color:rgba(255,255,255,.55);display:flex;justify-content:space-between;flex-wrap:wrap;gap:10px}

        /* Floating action */
        .sw-fab{position:fixed;right:24px;bottom:24px;z-index:60;display:flex;flex-direction:column;gap:12px}
        .sw-fab a,.sw-fab button{width:54px;height:54px;border-radius:50%;border:0;cursor:pointer;display:grid;place-items:center;background:var(--sw-primary);color:#fff;font-size:1.2rem;box-shadow:0 10px 26px rgba(0,0,0,.22);transition:.2s}
        .sw-fab a:hover,.sw-fab button:hover{transform:translateY(-2px)}

        /* Nav collapses early — 7+ items plus the CTA overflow long before phone width */
        @media(max-width:1150px){
            .sw-nav{position:absolute;top:100%;left:0;right:0;flex-direction:column;align-items:flex-start;background:var(--sw-bg);padding:16px 22px;border-bottom:1px solid var(--sw-border);display:none;box-shadow:0 12px 24px rgba(0,0,0,.08)}
            .sw-nav.open{display:flex}
            .sw-nav-toggle{display:block}
        }
        @media(max-width:860px){
            .sw-topbar-meta{display:none}
            .sw-footer-grid{grid-template-columns:1fr;gap:28px}
            .sw-section{padding:60px 0}
        }

        /* ---- Motion (gated behind html.sw-anim, set by JS; skipped when
                prefers-reduced-motion or JS is unavailable) ---- */
        @media (prefers-reduced-motion: no-preference){
            html.sw-anim .sw-reveal{opacity:0;transform:translateY(22px);transition:opacity .65s ease,transform .65s cubic-bezier(.22,.61,.36,1)}
            html.sw-anim .sw-reveal.sw-in{opacity:1;transform:none}
            @keyframes sw-rise{from{opacity:0;transform:translateY(26px)}to{opacity:1;transform:none}}
            html.sw-anim .swhero-slide.active .swhero-in>*,
            html.sw-anim .swhero3-in>*,
            html.sw-anim .swhero2-text>*{animation:sw-rise .7s cubic-bezier(.22,.61,.36,1) both}
            html.sw-anim .swhero-slide.active .swhero-in>*:nth-child(2),
            html.sw-anim .swhero3-in>*:nth-child(2),
            html.sw-anim .swhero2-text>*:nth-child(2){animation-delay:.12s}
            html.sw-anim .swhero-slide.active .swhero-in>*:nth-child(3),
            html.sw-anim .swhero3-in>*:nth-child(3),
            html.sw-anim .swhero2-text>*:nth-child(3){animation-delay:.24s}
            html.sw-anim .swhero-slide.active .swhero-in>*:nth-child(4),
            html.sw-anim .swhero3-in>*:nth-child(4),
            html.sw-anim .swhero2-text>*:nth-child(4){animation-delay:.36s}
            @keyframes sw-pulse{0%{box-shadow:0 0 0 0 color-mix(in srgb,var(--sw-accent) 55%,transparent)}70%{box-shadow:0 0 0 7px transparent}100%{box-shadow:0 0 0 0 transparent}}
            .swann-dot,.swnot2-node{animation:sw-pulse 2.2s infinite}
            .swgal-tile,.swgal2-card,.swgalp-card,.swalb-tile{transition:transform .35s ease}
            .swgal-tile:hover,.swgal2-card:hover,.swgalp-card:hover,.swalb-tile:hover{transform:scale(1.025)}
        }
    </style>
    @stack('styles')
    {!! $config->header_scripts ?? '' !!}
    @if($config->custom_css)<style>{!! $config->custom_css !!}</style>@endif
</head>
<body>
    {{-- Topbar + Header — style chosen in Settings (header_config.style) --}}
    @php
        $headerView = 'school-website.v2.layouts.headers.'.data_get($config->header_config, 'style', 'classic');
        if (!view()->exists($headerView)) {
            $headerView = 'school-website.v2.layouts.headers.classic';
        }
    @endphp
    @include($headerView)

    <main>
        @yield('content')
    </main>

    {{-- Footer — style chosen in Settings (footer_config.style) --}}
    @php
        $footerView = 'school-website.v2.layouts.footers.'.data_get($config->footer_config, 'style', 'columns');
        if (!view()->exists($footerView)) {
            $footerView = 'school-website.v2.layouts.footers.columns';
        }
    @endphp
    @include($footerView)

    {{-- Popup notice (notices.is_popup) — self-hides when none is live. --}}
    @include('school-website.v2.layouts._popup-notice')

    <div class="sw-fab">
        @if(($config->enquiry_mode ?? 'floating') !== 'off')
            <a href="{{ sw_url('/admission') }}" title="Enquire Now">&#9993;</a>
        @endif
        <button onclick="window.scrollTo({top:0,behavior:'smooth'})" title="Back to top">&#8593;</button>
    </div>

    {{-- Scroll-reveal engine: tags known blocks, staggers siblings, reveals on
         viewport entry. Content stays fully visible without JS / reduced motion. --}}
    <script>
    (function () {
        if (!('IntersectionObserver' in window)
            || window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
        document.documentElement.classList.add('sw-anim');

        var selectors = [
            '.sw-head-center', '.swhl-card', '.swhl2-item', '.swfeat-card', '.swfeat2-row',
            '.swnotices-card', '.swann-head', '.swann-item', '.swtst-card', '.swtst2-stage',
            '.swevents-card', '.swgal-tile', '.swgal2-card', '.swstats-card',
            '.swabout-media', '.swabout-body', '.swabout2-grid > *', '.swabout3-in > *',
            '.swteam-card', '.swfaq-item', '.swcta-in', '.swcta2-card',
            '.swcontact-form', '.swcontact-info', '.swcon2-form',
            '.swdisc-block', '.swlist-card', '.swev-card', '.swgalp-card', '.swalb-tile',
            '.swadm-card', '.swadm-steps li', '.swres-exam', '.swres-card', '.swres2-in',
            '.swtop-stat', '.swtop-card', '.swfee-in', '.swnl-row'
        ].join(',');

        var els = document.querySelectorAll(selectors);
        var perParent = new Map();
        els.forEach(function (el) {
            el.classList.add('sw-reveal');
            var p = el.parentElement, i = perParent.get(p) || 0;
            el.style.transitionDelay = Math.min(i * 80, 400) + 'ms';
            perParent.set(p, i + 1);
        });

        var io = new IntersectionObserver(function (entries) {
            entries.forEach(function (e) {
                if (e.isIntersecting) { e.target.classList.add('sw-in'); io.unobserve(e.target); }
            });
        }, { threshold: .1, rootMargin: '0px 0px -36px 0px' });
        els.forEach(function (el) { io.observe(el); });
    })();
    </script>

    {!! $config->footer_scripts ?? '' !!}
    @stack('scripts')
</body>
</html>
