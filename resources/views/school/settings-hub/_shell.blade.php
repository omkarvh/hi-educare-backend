{{--
    School Settings Command Center — shell.
    Injected on every school-admin page by vendor/adminlte/page.blade.php.
    Reads config/school_settings_hub.php for its left nav, loads native sections
    as AJAX partials (Phase 2) and shows pre-rendered link-cards for the rest.
    Namespaced `sch-hub-*` so it never collides with the superadmin `pw-hub-*`
    drawer or the gateway `gwd-*` drawer.
--}}
@php
    $__hubGroups = config('school_settings_hub.groups', []);
    $__hubStatus = \App\Support\SchoolSettingsHubStatus::summary();
@endphp

{{-- Critical hidden-state CSS — MUST precede the markup. The full stylesheet is
     at the bottom of this file; during a streaming render the browser can paint
     the drawer before reaching it, flashing the whole drawer as page content.
     These rules mirror the closed-state values in the main block below. --}}
<style>
    .sch-hub-overlay{position:fixed;inset:0;opacity:0;visibility:hidden;z-index:1055;}
    .sch-hub{position:fixed;top:0;right:0;height:100%;width:82vw;max-width:1200px;transform:translateX(100%);z-index:1060;overflow:hidden;}
    .sch-hub-toast{position:fixed;opacity:0;pointer-events:none;}
</style>

<div id="schHubOverlay" class="sch-hub-overlay"></div>

<aside id="schHubDrawer" class="sch-hub" aria-hidden="true"
       data-section-base="{{ url('school/settings-hub/section') }}">

    <header class="sch-hub-head">
        <div class="sch-hub-brand" data-hub-home role="button" title="Back to overview">
            <span class="sch-hub-brand-ico"><i class="fas fa-cogs"></i></span>
            <div>
                <h4>Settings</h4>
                <span class="sch-hub-brand-sub">Command center</span>
            </div>
        </div>
        <button type="button" class="sch-hub-close" data-hub-close aria-label="Close">&times;</button>
    </header>

    <div class="sch-hub-body">

        {{-- LEFT RAIL --}}
        <nav class="sch-hub-nav" id="schHubNav">
            <button type="button" class="sch-hub-nav-item sch-hub-nav-home" data-hub-home>
                <span class="sch-hub-nav-ico"><i class="fas fa-home"></i></span>
                <span class="sch-hub-nav-label">Overview</span>
            </button>
            @foreach($__hubGroups as $group)
                <div class="sch-hub-nav-group">{{ $group['label'] }}</div>
                @foreach(($group['sections'] ?? []) as $key => $section)
                    <button type="button" class="sch-hub-nav-item"
                            data-hub-section="{{ $key }}"
                            data-hub-mode="{{ $section['mode'] ?? 'link' }}">
                        <span class="sch-hub-nav-ico"><i class="{{ $section['icon'] ?? 'fas fa-circle' }}"></i></span>
                        <span class="sch-hub-nav-label">{{ $section['label'] }}</span>
                        @if(isset($__hubStatus['status'][$key]) && ! $__hubStatus['status'][$key])
                            <span class="sch-hub-nav-dot" title="Needs setup"></span>
                        @endif
                        @if(($section['mode'] ?? 'link') === 'link')
                            <span class="sch-hub-nav-ext" title="Opens full page"><i class="fas fa-external-link-alt"></i></span>
                        @endif
                    </button>
                @endforeach
            @endforeach
        </nav>

        {{-- RIGHT PANE --}}
        @php
            $__all = [];
            foreach($__hubGroups as $__g){ foreach(($__g['sections'] ?? []) as $__k => $__s){ $__all[$__k] = $__s; } }
            $__total  = count($__all);
            $__native = collect($__all)->where('mode', 'native')->count();
            $__quick  = ['profile', 'finance', 'notifications', 'gateways', 'attendance', 'telegram'];
        @endphp
        <section class="sch-hub-pane" id="schHubPane">
            <div class="sch-hub-welcome" id="schHubWelcome">

                <div class="sch-hub-welcome-hero">
                    <div class="sch-hub-welcome-ico"><i class="fas fa-sliders-h"></i></div>
                    <div class="sch-hub-welcome-heretext">
                        <h3>Everything, in one place</h3>
                        <p>Configure your whole school from one panel — common settings save here, advanced tools open their workspace.</p>
                    </div>
                    <div class="sch-hub-stats">
                        <div class="sch-hub-stat"><span class="n">{{ $__total }}</span><span class="l">Sections</span></div>
                        <div class="sch-hub-stat"><span class="n">{{ $__native }}</span><span class="l">Edit here</span></div>
                        <div class="sch-hub-stat"><span class="n">{{ $__total - $__native }}</span><span class="l">Workspaces</span></div>
                    </div>
                </div>

                {{-- Setup completion --}}
                @php $__pct = $__hubStatus['percent']; $__circ = 213.6; @endphp
                <div class="sch-hub-progress {{ count($__hubStatus['attention']) ? '' : 'is-complete' }}">
                    <div class="sch-hub-ring">
                        <svg viewBox="0 0 80 80" width="80" height="80">
                            <circle class="ring-bg" cx="40" cy="40" r="34"></circle>
                            <circle class="ring-fg" cx="40" cy="40" r="34"
                                    style="stroke-dasharray:{{ $__circ }};stroke-dashoffset:{{ $__circ * (1 - $__pct / 100) }};"></circle>
                        </svg>
                        <div class="sch-hub-ring-num">{{ $__pct }}<small>%</small></div>
                    </div>
                    <div class="sch-hub-progress-body">
                        <h4>Setup {{ $__pct }}% complete</h4>
                        <p>{{ $__hubStatus['done'] }} of {{ $__hubStatus['tracked'] }} key integrations configured.</p>
                        @if(count($__hubStatus['attention']))
                            <div class="sch-hub-attention">
                                <span class="sch-hub-attention-label"><i class="fas fa-exclamation-circle"></i> Needs attention</span>
                                @foreach($__hubStatus['attention'] as $__a)
                                    <button type="button" class="sch-hub-attention-chip" data-hub-section="{{ $__a['key'] }}">
                                        <i class="{{ $__a['icon'] }}"></i> {{ $__a['label'] }}
                                    </button>
                                @endforeach
                            </div>
                        @else
                            <div class="sch-hub-allset"><i class="fas fa-check-circle"></i> All key integrations configured — you're all set!</div>
                        @endif
                    </div>
                </div>

                <div class="sch-hub-quick-title"><i class="fas fa-bolt text-warning"></i> Quick setup</div>
                <div class="sch-hub-quick-grid">
                    @foreach($__quick as $__qk)
                        @if(isset($__all[$__qk]))
                            @php $__q = $__all[$__qk]; @endphp
                            <button type="button" class="sch-hub-qtile" data-hub-section="{{ $__qk }}">
                                <span class="sch-hub-qtile-ico"><i class="{{ $__q['icon'] ?? 'fas fa-cog' }}"></i></span>
                                <span class="sch-hub-qtile-body">
                                    <span class="sch-hub-qtile-label">{{ $__q['label'] }}</span>
                                    <span class="sch-hub-qtile-blurb">{{ \Illuminate\Support\Str::limit($__q['blurb'] ?? '', 54) }}</span>
                                </span>
                                <i class="fas fa-chevron-right sch-hub-qtile-arrow"></i>
                            </button>
                        @endif
                    @endforeach
                </div>

                <div class="sch-hub-tips">
                    <i class="fas fa-lightbulb"></i>
                    <span>Tip: pick any section from the left, press <kbd>Esc</kbd> to close, and reopen anytime from the gear icon in the top bar.</span>
                </div>

            </div>
        </section>
    </div>
</aside>

{{-- Pre-rendered link-cards (hidden) — copied into the pane on demand --}}
<div id="schHubCards" hidden>
    @foreach($__hubGroups as $group)
        @foreach(($group['sections'] ?? []) as $key => $section)
            @if(($section['mode'] ?? 'link') === 'link')
                <div data-hub-card="{{ $key }}">
                    @include('school.settings-hub._link_card', ['section' => $section])
                </div>
            @endif
        @endforeach
    @endforeach
</div>

{{-- Toast --}}
<div id="schHubToast" class="sch-hub-toast" role="status" aria-live="polite"></div>

{{-- Styles/scripts are inlined (not @push'd): the layout's @stack('css') in <head>
     is resolved before the body renders, so a pushed <style> would arrive too late. --}}
<style>
    :root{ --schh-primary:#2f7fe0; --schh-ink:#2c3038; --schh-muted:#8a95a5; --schh-line:#eef1f5; }

    .sch-hub-overlay{position:fixed;inset:0;background:rgba(18,23,33,.5);opacity:0;visibility:hidden;transition:opacity .22s;z-index:1055;}
    .sch-hub-overlay.open{opacity:1;visibility:visible;}

    .sch-hub{position:fixed;top:0;right:0;height:100%;width:82vw;max-width:1200px;background:#f6f8fb;
            box-shadow:-8px 0 40px rgba(0,0,0,.18);transform:translateX(100%);transition:transform .28s cubic-bezier(.4,0,.2,1);
            z-index:1060;display:flex;flex-direction:column;overflow:hidden;}
    .sch-hub.open{transform:translateX(0);}

    /* Hide the global AI chatbot FAB (z-index:9999) while the drawer is open —
       it otherwise floats over the sticky save bar. */
    body.sch-hub-drawer-open .chatbot-fab,
    body.sch-hub-drawer-open .chatbot-widget-container{display:none !important;}

    /* Header */
    .sch-hub-head{display:flex;align-items:center;justify-content:space-between;padding:16px 22px;background:#fff;border-bottom:1px solid var(--schh-line);flex-shrink:0;}
    .sch-hub-brand{display:flex;align-items:center;gap:13px;}
    .sch-hub-brand-ico{width:42px;height:42px;border-radius:11px;background:linear-gradient(135deg,#2f7fe0,#6157d6);color:#fff;display:flex;align-items:center;justify-content:center;font-size:18px;}
    .sch-hub-brand h4{margin:0;font-size:18px;font-weight:700;color:var(--schh-ink);line-height:1.1;}
    .sch-hub-brand-sub{font-size:12px;color:var(--schh-muted);text-transform:uppercase;letter-spacing:.04em;}
    .sch-hub-close{background:none;border:none;font-size:30px;line-height:1;color:#adb5bd;cursor:pointer;transition:color .15s;}
    .sch-hub-close:hover{color:var(--schh-ink);}

    /* Body: two panes */
    .sch-hub-body{flex:1;display:flex;min-height:0;}
    .sch-hub-nav{width:250px;flex-shrink:0;background:#fff;border-right:1px solid var(--schh-line);overflow-y:auto;padding:10px 0;}
    .sch-hub-nav-group{font-size:11px;text-transform:uppercase;letter-spacing:.05em;color:var(--schh-muted);font-weight:700;padding:14px 20px 6px;}
    .sch-hub-nav-item{display:flex;align-items:center;gap:12px;width:100%;background:none;border:none;text-align:left;
                     padding:10px 18px;cursor:pointer;color:#4a5260;font-size:14.5px;border-left:3px solid transparent;transition:background .12s,color .12s;}
    .sch-hub-nav-item:hover{background:#f2f6fc;color:var(--schh-ink);}
    .sch-hub-nav-item.active{background:#eaf2fe;color:var(--schh-primary);border-left-color:var(--schh-primary);font-weight:600;}
    .sch-hub-nav-ico{width:22px;text-align:center;font-size:15px;opacity:.9;}
    .sch-hub-nav-label{flex:1;min-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;}
    .sch-hub-nav-ext{font-size:10px;color:#c2cad6;}
    .sch-hub-nav-home{border-bottom:1px solid var(--schh-line);margin-bottom:4px;}
    .sch-hub-nav-home .sch-hub-nav-ico{color:var(--schh-primary);}
    .sch-hub-brand[data-hub-home]{cursor:pointer;border-radius:9px;padding:4px 8px;margin:-4px -8px;transition:background .12s;}
    .sch-hub-brand[data-hub-home]:hover{background:#f2f6fc;}

    /* Pane */
    .sch-hub-pane{flex:1;overflow-y:auto;padding:20px 28px;min-width:0;}
    .sch-hub-fade{animation:schHubFade .22s ease;}
    @keyframes schHubFade{from{opacity:0;transform:translateY(6px);}to{opacity:1;transform:none;}}

    /* Welcome — compact single-row hero to save vertical space */
    .sch-hub-welcome{max-width:820px;margin:0 auto;color:var(--schh-muted);}
    .sch-hub-welcome-hero{display:flex;align-items:center;gap:15px;text-align:left;padding:2px 0;}
    .sch-hub-welcome-ico{width:50px;height:50px;flex-shrink:0;border-radius:14px;background:linear-gradient(135deg,#eaf2fe,#eeecfd);color:var(--schh-primary);display:flex;align-items:center;justify-content:center;font-size:22px;box-shadow:0 4px 12px rgba(47,127,224,.15);}
    .sch-hub-welcome-heretext{flex:1;min-width:0;}
    .sch-hub-welcome h3{color:var(--schh-ink);font-weight:700;margin-bottom:2px;font-size:19px;line-height:1.2;}
    .sch-hub-welcome-hero p{margin:0;font-size:13px;line-height:1.4;}

    /* Stat chips — inline on the right of the hero */
    .sch-hub-stats{display:flex;gap:9px;flex-shrink:0;flex-wrap:wrap;}
    .sch-hub-stat{background:#fff;border:1px solid var(--schh-line);border-radius:11px;padding:7px 14px;min-width:74px;text-align:center;box-shadow:0 2px 8px rgba(20,30,50,.04);}
    .sch-hub-stat .n{display:block;font-size:19px;font-weight:800;color:var(--schh-primary);line-height:1.1;}
    .sch-hub-stat .l{display:block;font-size:10px;text-transform:uppercase;letter-spacing:.04em;color:var(--schh-muted);font-weight:600;margin-top:1px;}
    @media (max-width:640px){ .sch-hub-welcome-hero{flex-wrap:wrap;} .sch-hub-stats{width:100%;} }

    /* Setup completion card */
    .sch-hub-progress{display:flex;align-items:center;gap:18px;background:#fff;border:1px solid var(--schh-line);border-radius:14px;padding:13px 20px;margin-top:14px;box-shadow:0 2px 12px rgba(20,30,50,.05);}
    .sch-hub-ring{position:relative;width:62px;height:62px;flex-shrink:0;}
    .sch-hub-ring svg{width:62px;height:62px;transform:rotate(-90deg);}
    .sch-hub-ring .ring-bg{fill:none;stroke:#eef1f5;stroke-width:8;}
    .sch-hub-ring .ring-fg{fill:none;stroke:#e0a325;stroke-width:8;stroke-linecap:round;transition:stroke-dashoffset .6s ease;}
    .sch-hub-progress.is-complete .ring-fg{stroke:#1a9e6f;}
    .sch-hub-ring-num{position:absolute;inset:0;display:flex;align-items:center;justify-content:center;font-size:16px;font-weight:800;color:var(--schh-ink);}
    .sch-hub-ring-num small{font-size:11px;font-weight:600;margin-left:1px;color:var(--schh-muted);}
    .sch-hub-progress-body{flex:1;min-width:0;}
    .sch-hub-progress-body h4{margin:0 0 2px;font-size:16px;font-weight:700;color:var(--schh-ink);}
    .sch-hub-progress-body > p{margin:0 0 10px;font-size:13px;color:var(--schh-muted);}
    .sch-hub-attention{display:flex;flex-wrap:wrap;align-items:center;gap:7px;}
    .sch-hub-attention-label{font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.04em;color:#c07a12;margin-right:2px;}
    .sch-hub-attention-label i{margin-right:3px;}
    .sch-hub-attention-chip{display:inline-flex;align-items:center;gap:6px;background:#fff7e9;border:1px solid #f3dca6;color:#8a6212;border-radius:20px;padding:4px 11px;font-size:12.5px;font-weight:500;cursor:pointer;transition:background .12s,border-color .12s;}
    .sch-hub-attention-chip:hover{background:#fdeecb;border-color:#e6c477;}
    .sch-hub-attention-chip i{font-size:11px;}
    .sch-hub-allset{display:inline-flex;align-items:center;gap:8px;color:#127a53;font-weight:600;font-size:13.5px;}
    .sch-hub-allset i{font-size:16px;}
    @media (max-width:768px){ .sch-hub-progress{flex-direction:column;text-align:center;} .sch-hub-attention{justify-content:center;} }

    /* Nav "needs setup" dot */
    .sch-hub-nav-dot{width:7px;height:7px;border-radius:50%;background:#e0a325;flex-shrink:0;box-shadow:0 0 0 2px rgba(224,163,37,.18);}

    /* Quick setup grid */
    .sch-hub-quick-title{font-size:13px;font-weight:700;color:var(--schh-ink);text-transform:uppercase;letter-spacing:.04em;margin:16px 0 10px;display:flex;align-items:center;gap:8px;}
    .sch-hub-quick-grid{display:grid;grid-template-columns:repeat(2,1fr);gap:12px;}
    .sch-hub-qtile{display:flex;align-items:center;gap:13px;text-align:left;background:#fff;border:1px solid var(--schh-line);border-radius:13px;padding:14px 16px;cursor:pointer;transition:transform .13s,box-shadow .13s,border-color .13s;}
    .sch-hub-qtile:hover{transform:translateY(-2px);box-shadow:0 8px 22px rgba(30,50,90,.1);border-color:#cfe0fa;}
    .sch-hub-qtile-ico{width:42px;height:42px;flex-shrink:0;border-radius:11px;background:#eaf2fe;color:var(--schh-primary);display:flex;align-items:center;justify-content:center;font-size:17px;}
    .sch-hub-qtile-body{flex:1;min-width:0;}
    .sch-hub-qtile-label{display:block;font-weight:600;color:var(--schh-ink);font-size:14.5px;}
    .sch-hub-qtile-blurb{display:block;font-size:12px;color:var(--schh-muted);margin-top:2px;line-height:1.35;}
    .sch-hub-qtile-arrow{color:#c2cad6;font-size:12px;flex-shrink:0;transition:transform .13s,color .13s;}
    .sch-hub-qtile:hover .sch-hub-qtile-arrow{color:var(--schh-primary);transform:translateX(3px);}

    /* Tip strip */
    .sch-hub-tips{display:flex;align-items:center;gap:11px;margin:16px 0 6px;padding:11px 14px;background:#fffaf0;border:1px solid #f6e6c4;border-radius:11px;color:#8a6d2f;font-size:13px;}
    .sch-hub-tips i{color:#e0a325;font-size:16px;}
    .sch-hub-tips kbd{background:#fff;border:1px solid #e5d3a8;border-radius:5px;padding:1px 6px;font-size:11px;color:#8a6d2f;box-shadow:0 1px 0 #e5d3a8;}
    @media (max-width:768px){ .sch-hub-quick-grid{grid-template-columns:1fr;} }

    /* Panel wrapper for native sections */
    .sch-hub-panel-head{margin-bottom:20px;}
    .sch-hub-panel-head h2{font-size:22px;font-weight:700;color:var(--schh-ink);margin:0 0 4px;}
    .sch-hub-panel-head p{color:var(--schh-muted);margin:0;}

    /* Link card */
    .sch-hub-linkcard{max-width:640px;margin:4vh auto 0;background:#fff;border:1px solid var(--schh-line);border-radius:16px;padding:34px 34px 30px;text-align:center;box-shadow:0 2px 14px rgba(20,30,50,.05);}
    .sch-hub-linkcard-ico{width:70px;height:70px;border-radius:18px;margin:0 auto 18px;background:linear-gradient(135deg,#eaf2fe,#eeecfd);color:var(--schh-primary);display:flex;align-items:center;justify-content:center;font-size:28px;}
    .sch-hub-linkcard h2{font-size:22px;font-weight:700;color:var(--schh-ink);margin:0 0 8px;}
    .sch-hub-linkcard p{color:#5b6472;font-size:15px;margin:0 auto 18px;max-width:480px;}
    .sch-hub-linkcard-bullets{list-style:none;padding:0;margin:0 auto 24px;max-width:400px;text-align:left;display:inline-block;}
    .sch-hub-linkcard-bullets li{color:#4a5260;font-size:14px;padding:6px 0 6px 26px;position:relative;}
    .sch-hub-linkcard-bullets li:before{content:"\f00c";font-family:"Font Awesome 5 Free";font-weight:900;color:#1a9e6f;position:absolute;left:0;top:6px;font-size:12px;}
    .sch-hub-linkcard-open{display:inline-flex;align-items:center;gap:9px;background:var(--schh-primary);color:#fff;border:none;border-radius:10px;padding:12px 26px;font-size:15px;font-weight:600;text-decoration:none;transition:background .15s,transform .1s;}
    .sch-hub-linkcard-open:hover{background:#1f6bc7;color:#fff;transform:translateY(-1px);}
    .sch-hub-linkcard-note{display:block;margin-top:14px;font-size:12px;color:#adb5bd;}

    /* Skeleton */
    .sch-hub-skel{max-width:640px;margin:2vh auto 0;}
    .sch-hub-skel-bar{height:16px;border-radius:8px;margin-bottom:14px;background:linear-gradient(90deg,#eef1f5 25%,#e2e7ee 37%,#eef1f5 63%);background-size:400% 100%;animation:schHubShimmer 1.3s ease infinite;}
    .sch-hub-skel-bar.lg{height:30px;width:45%;margin-bottom:22px;}
    .sch-hub-skel-bar.sm{width:70%;}
    .sch-hub-skel-card{height:150px;border-radius:14px;margin-top:8px;background:linear-gradient(90deg,#eef1f5 25%,#e2e7ee 37%,#eef1f5 63%);background-size:400% 100%;animation:schHubShimmer 1.3s ease infinite;}
    @keyframes schHubShimmer{0%{background-position:100% 0;}100%{background-position:0 0;}}

    /* Toast */
    .sch-hub-toast{position:fixed;bottom:26px;right:26px;z-index:1075;display:flex;align-items:center;gap:10px;
                  background:#1f2a37;color:#fff;padding:13px 20px;border-radius:11px;box-shadow:0 8px 30px rgba(0,0,0,.25);
                  font-size:14.5px;font-weight:500;opacity:0;transform:translateY(14px);pointer-events:none;transition:opacity .2s,transform .2s;}
    .sch-hub-toast.show{opacity:1;transform:none;}
    .sch-hub-toast.ok{background:#127a53;}
    .sch-hub-toast.err{background:#b23b3b;}
    .sch-hub-toast i{font-size:16px;}

    /* Gear launcher in the top navbar — highlighted to draw attention to the new
       Settings Command Center: tinted circular badge, a gentle pulsing ring and a
       small "new" dot. */
    .nav-link.sch-hub-navicon{
        font-size:0 !important;padding:0 !important;margin:0 6px;cursor:pointer;
        display:flex !important;align-items:center;justify-content:center;align-self:center;
        width:34px;height:34px;border-radius:50%;position:relative;
        background:linear-gradient(135deg,#eaf2fe,#eeecfd);
        box-shadow:0 0 0 0 rgba(47,127,224,.5);
        animation:schHubGearPulse 2.4s ease-out infinite;
    }
    .nav-link.sch-hub-navicon i{font-size:17px !important;line-height:1;color:#2f7fe0;transition:color .15s,transform .45s;}
    .nav-link.sch-hub-navicon:hover{animation:none;background:linear-gradient(135deg,#dbe9ff,#e4defb);}
    .nav-link.sch-hub-navicon:hover i{color:#1f6bc7;transform:rotate(90deg);}
    .nav-link.sch-hub-navicon::after{content:"";position:absolute;top:0;right:0;width:9px;height:9px;border-radius:50%;background:#ef5da8;border:2px solid #fff;box-shadow:0 0 0 1px rgba(0,0,0,.03);}
    @keyframes schHubGearPulse{
        0%{box-shadow:0 0 0 0 rgba(47,127,224,.5);}
        70%{box-shadow:0 0 0 9px rgba(47,127,224,0);}
        100%{box-shadow:0 0 0 0 rgba(47,127,224,0);}
    }
    @media (prefers-reduced-motion: reduce){ .nav-link.sch-hub-navicon{animation:none;} }

    /* Save bar used by native panels (Phase 2) */
    .sch-hub-savebar{position:sticky;bottom:-26px;margin:22px -30px -26px;padding:14px 30px;background:#fff;border-top:1px solid var(--schh-line);
                    display:flex;justify-content:flex-end;gap:12px;align-items:center;}

    /* Reused settings tab partials — give their bare markup a clean look */
    .sch-hub-reused{background:#fff;border:1px solid var(--schh-line);border-radius:14px;padding:22px 24px;box-shadow:0 2px 12px rgba(20,30,50,.04);}
    .sch-hub-reused .section-header{font-size:15px;font-weight:700;color:var(--schh-ink);border-bottom:1px solid var(--schh-line);padding-bottom:9px;margin:4px 0 18px;}
    .sch-hub-reused .section-header:not(:first-child){margin-top:26px;}
    .sch-hub-reused hr{border-top-color:var(--schh-line);}
    .sch-hub-reused .callout{margin:10px 0;}
    .sch-hub-reused .form-group{margin-bottom:1rem;}
    .sch-hub-reused .form-group > label{font-weight:600;color:#4a5260;font-size:13px;margin-bottom:4px;}
    .sch-hub-reused .form-text,.sch-hub-reused small{font-size:11.5px;}
    .sch-hub-reused .sub-head{font-weight:700;color:var(--schh-ink);font-size:13.5px;border-bottom:1px solid var(--schh-line);padding-bottom:7px;margin:20px 0 14px;}

    /* Native theme picker (hidden radio + styled label, no JS needed) */
    .sch-hub-theme-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(160px,1fr));gap:12px;}
    .sch-hub-theme-grid label{margin:0;cursor:pointer;}
    .sch-hub-preset-radio{position:absolute;opacity:0;width:0;height:0;}
    .sch-hub-theme{border:2px solid #e9ecef;border-radius:10px;overflow:hidden;background:#fff;display:block;transition:border-color .12s,box-shadow .12s;}
    .sch-hub-theme-thumb{display:block;position:relative;height:96px;background:#f4f6f9;overflow:hidden;border-bottom:1px solid #eef1f5;}
    .sch-hub-theme-thumb img{width:100%;height:100%;object-fit:cover;display:block;}
    .sch-hub-theme-thumb i{position:absolute;inset:0;display:none;align-items:center;justify-content:center;color:#c7cdd6;font-size:22px;}
    .sch-hub-theme-thumb.is-empty i{display:flex;}
    .sch-hub-theme-name{display:block;padding:9px 8px;text-align:center;font-size:12.5px;font-weight:600;color:#4a5260;line-height:1.25;transition:color .12s;}
    .sch-hub-preset-radio:checked + .sch-hub-theme{border-color:var(--schh-primary);box-shadow:0 0 0 2px rgba(47,127,224,.18);}
    .sch-hub-preset-radio:checked + .sch-hub-theme .sch-hub-theme-name{color:var(--schh-primary);}

    /* Numbering live-preview chip */
    .sch-hub-preview{font-family:'Courier New',monospace;font-weight:700;font-size:17px;color:var(--schh-primary);}
    .sch-hub-preview-wrap{background:#f6f8fb;border:1px solid var(--schh-line);border-radius:9px;padding:9px 14px;margin-bottom:14px;}

    @media (max-width:768px){
        .sch-hub{width:100vw;max-width:100vw;}
        .sch-hub-body{flex-direction:column;}
        .sch-hub-nav{width:100%;display:flex;flex-wrap:nowrap;overflow-x:auto;border-right:none;border-bottom:1px solid var(--schh-line);padding:6px;}
        .sch-hub-nav-group{display:none;}
        .sch-hub-nav-item{border-left:none;border-bottom:3px solid transparent;white-space:nowrap;width:auto;padding:9px 14px;}
        .sch-hub-nav-item.active{border-left:none;border-bottom-color:var(--schh-primary);}
        .sch-hub-nav-ext{display:none;}
        .sch-hub-pane{padding:18px;}
        .sch-hub-savebar{bottom:-18px;margin:16px -18px -18px;padding:12px 16px;
                        flex-direction:column;align-items:stretch;gap:9px;}
        .sch-hub-savebar > span{order:2;text-align:center;margin:0 !important;font-size:12px;}
        .sch-hub-savebar .btn{order:1;width:100%;}
    }
</style>

<script>
(function(){
    var drawer  = document.getElementById('schHubDrawer');
    if (!drawer) return;
    var overlay = document.getElementById('schHubOverlay'),
        pane    = document.getElementById('schHubPane'),
        nav     = document.getElementById('schHubNav'),
        cards   = document.getElementById('schHubCards'),
        toastEl = document.getElementById('schHubToast'),
        base    = drawer.getAttribute('data-section-base'),
        welcome = document.getElementById('schHubWelcome').outerHTML,
        current = null, toastTimer = null;

    var SKELETON =
        '<div class="sch-hub-skel">'+
        '<div class="sch-hub-skel-bar lg"></div>'+
        '<div class="sch-hub-skel-bar"></div>'+
        '<div class="sch-hub-skel-bar sm"></div>'+
        '<div class="sch-hub-skel-card"></div></div>';

    function open(){ drawer.classList.add('open'); overlay.classList.add('open'); drawer.setAttribute('aria-hidden','false'); document.body.style.overflow='hidden'; document.body.classList.add('sch-hub-drawer-open'); }
    function close(){
        drawer.classList.remove('open'); overlay.classList.remove('open'); drawer.setAttribute('aria-hidden','true'); document.body.style.overflow=''; document.body.classList.remove('sch-hub-drawer-open');
        if (location.hash.indexOf('#settings') === 0){ history.replaceState(null,'',location.pathname+location.search); }
    }

    function setActive(key){
        nav.querySelectorAll('.sch-hub-nav-item').forEach(function(b){
            b.classList.toggle('active', b.getAttribute('data-hub-section') === key);
        });
    }

    function render(html){ pane.innerHTML = html; pane.classList.remove('sch-hub-fade'); void pane.offsetWidth; pane.classList.add('sch-hub-fade'); pane.scrollTop = 0; }

    function showCard(key){
        var card = cards.querySelector('[data-hub-card="'+key+'"]');
        render(card ? card.innerHTML : '<div class="p-4 text-muted">Not available.</div>');
    }

    function loadNative(key){
        render(SKELETON);
        fetch(base + '/' + key, {headers:{'X-Requested-With':'XMLHttpRequest'}, credentials:'same-origin'})
            .then(function(r){ if(!r.ok) throw new Error(r.status); return r.text(); })
            .then(function(html){ render(html); enhance(); })
            .catch(function(){ render('<div class="p-4 text-danger">Could not load this section. <a href="javascript:location.reload()">Reload</a>.</div>'); });
    }

    // --- Native-panel enhancers (injected HTML can't run <script>, so we
    //     delegate: currency-symbol sync + fee/admission/roll live previews) ---
    function pval(id){ var el = pane.querySelector('#' + id); return el ? el.value : ''; }
    function pchecked(id){ var el = pane.querySelector('#' + id); return el ? el.checked : false; }

    function syncCurrency(){
        var sel = pane.querySelector('#sch_currency'); if (!sel) return;
        var opt = sel.options[sel.selectedIndex], hid = pane.querySelector('#sch_currency_symbol');
        if (opt && hid){ hid.value = opt.getAttribute('data-symbol') || ''; }
    }

    function fmtSession(name, format){
        if (!name) return '';
        var parts = name.split(/[-\/]/);
        if (format === 'full') return name;
        if (parts.length >= 2){ return parts[0].trim().slice(-2) + '-' + parts[1].trim().slice(-2); }
        return name.slice(-2);
    }
    function fmtDate(fmt){
        var months = ['JAN','FEB','MAR','APR','MAY','JUN','JUL','AUG','SEP','OCT','NOV','DEC'];
        var now = new Date(), m = months[now.getMonth()], yy = String(now.getFullYear()).slice(-2),
            yyyy = String(now.getFullYear()), mm = String(now.getMonth() + 1).padStart(2, '0');
        if (fmt === 'MY') return m + yy;
        if (fmt === 'Y')  return yyyy;
        if (fmt === 'mY') return mm + '-' + yy;
        return m + yy;
    }
    function updatePreview(kind){
        var out = pane.querySelector('#' + kind + '-preview'); if (!out) return;
        var form = pane.querySelector('[data-session-name]');
        var session = form ? form.getAttribute('data-session-name') : '';
        var prefix = (pval(kind + '_prefix') || '').trim();
        var sep = pval(kind + '_separator') || '/';
        var padding = parseInt(pval(kind + '_padding')) || (kind === 'roll' ? 3 : 4);
        var seg = [];
        if (prefix){ seg.push(prefix.replace(new RegExp(sep.replace(/[.*+?^${}()|[\]\\]/g, '\\$&') + '+$'), '')); }
        if (pchecked(kind + '_include_session') && session){
            var s = fmtSession(session, pval(kind + '_session_format') || 'short'); if (s) seg.push(s);
        }
        if (kind !== 'roll' && pchecked(kind + '_include_date')){
            var d = fmtDate(pval(kind + '_date_format') || (kind === 'admission' ? 'Y' : 'MY')); if (d) seg.push(d);
        }
        var nextNum = kind === 'roll' ? 1 : (parseInt(pval(kind + '_next_number')) || 1);
        seg.push(String(nextNum).padStart(padding, '0'));
        out.textContent = (sep ? seg.join(sep) : seg.join('')) || '---';
    }
    // Payment-gateway panel: show + enable ONLY the selected gateway's inputs
    // (disabled inputs don't submit, so hidden gateways never overwrite creds),
    // swap the instructions, and hide the mode selector for qr/manual flows.
    function gatewayToggle(){
        var chk = pane.querySelector('#online_fee_payment_enabled'),
            cfg = pane.querySelector('#gateway_config_fields');
        if (chk && cfg){ cfg.style.display = chk.checked ? 'block' : 'none'; }
    }
    function gatewayRefresh(){
        var sel = pane.querySelector('#gateway_id'); if (!sel) return;
        var id = sel.value;
        var form = pane.querySelector('[data-gateway-meta]'), meta = {};
        if (form){ try { meta = JSON.parse(form.getAttribute('data-gateway-meta') || '{}'); } catch (e){} }

        pane.querySelectorAll('.gateway-fields').forEach(function(block){
            var match = block.getAttribute('data-gateway-fields') === id;
            block.style.display = match ? 'block' : 'none';
            block.querySelectorAll('input, select, textarea').forEach(function(el){ el.disabled = !match; });
        });

        var def = pane.querySelector('#instructions_default'); if (def){ def.style.display = id ? 'none' : 'block'; }
        pane.querySelectorAll('.gateway-instructions').forEach(function(block){
            block.style.display = block.getAttribute('data-gateway-instructions') === id ? 'block' : 'none';
        });

        var flow = (meta[id] || {}).flow, modeGroup = pane.querySelector('#payment_mode_group');
        if (modeGroup){
            if (flow === 'qr' || flow === 'manual'){
                var pm = pane.querySelector('#payment_mode'); if (pm) pm.value = 'live';
                modeGroup.style.display = 'none';
            } else { modeGroup.style.display = 'block'; }
        }
    }
    function enhanceGateway(){
        if (!pane.querySelector('#gateway_id') && !pane.querySelector('#online_fee_payment_enabled')) return;
        gatewayToggle();
        gatewayRefresh();
    }

    function enhance(){
        syncCurrency();
        ['receipt', 'admission', 'roll'].forEach(updatePreview);
        enhanceGateway();
    }
    function onPaneFieldChange(e){
        var id = e.target.id || '';
        if (id === 'sch_currency'){ syncCurrency(); return; }
        if (id === 'online_fee_payment_enabled'){ gatewayToggle(); return; }
        if (id === 'gateway_id'){ gatewayRefresh(); return; }
        var m = id.match(/^(receipt|admission|roll)_/);
        if (m){ updatePreview(m[1]); }
    }
    pane.addEventListener('input', onPaneFieldChange);
    pane.addEventListener('change', onPaneFieldChange);

    function select(key){
        var btn = nav.querySelector('.sch-hub-nav-item[data-hub-section="'+key+'"]');
        if (!btn) return;
        current = key;
        setActive(key);
        if (btn.getAttribute('data-hub-mode') === 'native'){ loadNative(key); }
        else { showCard(key); }
    }

    function goHome(){
        current = null;
        nav.querySelectorAll('.sch-hub-nav-item').forEach(function(b){ b.classList.remove('active'); });
        var homeBtn = nav.querySelector('.sch-hub-nav-home'); if (homeBtn) homeBtn.classList.add('active');
        render(welcome);
    }

    function toast(msg, kind){
        toastEl.className = 'sch-hub-toast show ' + (kind||'ok');
        toastEl.innerHTML = '<i class="fas ' + (kind==='err'?'fa-exclamation-circle':'fa-check-circle') + '"></i>' + msg;
        clearTimeout(toastTimer);
        toastTimer = setTimeout(function(){ toastEl.classList.remove('show'); }, 2600);
    }

    // --- Nav clicks -------------------------------------------------------
    nav.addEventListener('click', function(e){
        var btn = e.target.closest('.sch-hub-nav-item'); if(!btn) return;
        if (btn.hasAttribute('data-hub-home')) return;   // Overview — handled globally
        var key = btn.getAttribute('data-hub-section');
        history.replaceState(null,'','#settings/'+key);
        select(key);
    });

    // Welcome-pane shortcuts (quick-setup tiles + "needs attention" chips)
    pane.addEventListener('click', function(e){
        var tile = e.target.closest('[data-hub-section]'); if(!tile) return;
        var key = tile.getAttribute('data-hub-section');
        history.replaceState(null,'','#settings/'+key);
        select(key);
    });

    // --- AJAX save for native panels (Phase 2 — any form in the pane) -----
    pane.addEventListener('submit', function(e){
        var form = e.target.closest('form'); if(!form) return;
        e.preventDefault();
        var btn = form.querySelector('[type="submit"]'), orig = btn ? btn.innerHTML : '';
        if (btn){ btn.disabled = true; btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Saving…'; }
        fetch(form.getAttribute('action'), {
            method: (form.getAttribute('method')||'POST').toUpperCase(),
            body: new FormData(form),
            headers: {'X-Requested-With':'XMLHttpRequest','Accept':'application/json'},
            credentials:'same-origin'
        }).then(function(r){
            if (r.status === 422){ return r.json().then(function(d){ throw {v:d}; }); }
            if (!r.ok && !r.redirected) throw {};
            toast('Settings saved');
            if (current) loadNative(current);   // reload to reflect persisted values
        }).catch(function(err){
            var msg = 'Could not save. Please check your inputs.';
            if (err && err.v && err.v.errors){ msg = Object.values(err.v.errors)[0][0]; }
            toast(msg, 'err');
            if (btn){ btn.disabled = false; btn.innerHTML = orig; }
        });
    });

    // --- Close handlers ---------------------------------------------------
    overlay.addEventListener('click', close);
    document.addEventListener('click', function(e){ if (e.target.closest('[data-hub-close]')) close(); });

    // Home / Overview — return to the welcome screen from anywhere
    document.addEventListener('click', function(e){
        if (!e.target.closest('[data-hub-home]')) return;
        e.preventDefault();
        if (!drawer.classList.contains('open')) open();
        history.replaceState(null,'','#settings');
        goHome();
    });
    document.addEventListener('keydown', function(e){ if (e.key==='Escape' && drawer.classList.contains('open')) close(); });

    // --- Triggers: any element linking to #settings ----------------------
    document.addEventListener('click', function(e){
        var t = e.target.closest('[data-hub-open], a[href^="#settings"]');
        if (!t) return;
        e.preventDefault();
        var href = t.getAttribute('href') || t.getAttribute('data-hub-open') || '#settings';
        history.replaceState(null,'',href);
        routeFromHash(true);
    });

    // --- Hash routing -----------------------------------------------------
    function routeFromHash(forceOpen){
        var h = location.hash || '';
        if (h.indexOf('#settings') !== 0){ if(!forceOpen) return; h = '#settings'; }
        open();
        var parts = h.replace('#settings','').replace(/^\//,'');
        if (parts){ select(parts); }
        else { goHome(); }
    }
    window.addEventListener('hashchange', function(){ routeFromHash(false); });
    if ((location.hash||'').indexOf('#settings') === 0){ routeFromHash(true); }
})();
</script>
