{{--
    Settings Command Center — shell.
    Injected on every superadmin page by vendor/adminlte/page.blade.php.
    Reads config/settings_hub.php for its left nav, loads native sections as AJAX
    partials and shows pre-rendered link-cards for the rest. Namespaced `pw-hub-*`
    so it never collides with the gateway drawer's `gwd-*`.
--}}
@php
    $__hubGroups = config('settings_hub.groups', []);
    $__hubStatus = \App\Support\SettingsHubStatus::summary();
@endphp

{{-- Critical hidden-state CSS — MUST precede the markup. The full stylesheet is
     at the bottom of this file; during a streaming render the browser can paint
     the drawer before reaching it, flashing the whole drawer as page content.
     These rules mirror the closed-state values in the main block below. --}}
<style>
    .pw-hub-overlay{position:fixed;inset:0;opacity:0;visibility:hidden;z-index:1055;}
    .pw-hub{position:fixed;top:0;right:0;height:100%;width:82vw;max-width:1200px;transform:translateX(100%);z-index:1060;overflow:hidden;}
    .pw-hub-toast{position:fixed;opacity:0;pointer-events:none;}
</style>

<div id="pwHubOverlay" class="pw-hub-overlay"></div>

<aside id="pwHubDrawer" class="pw-hub" aria-hidden="true"
       data-section-base="{{ url('superadmin/settings-hub/section') }}">

    <header class="pw-hub-head">
        <div class="pw-hub-brand" data-hub-home role="button" title="Back to overview">
            <span class="pw-hub-brand-ico"><i class="fas fa-cogs"></i></span>
            <div>
                <h4>Settings</h4>
                <span class="pw-hub-brand-sub">Command center</span>
            </div>
        </div>
        <button type="button" class="pw-hub-close" data-hub-close aria-label="Close">&times;</button>
    </header>

    <div class="pw-hub-body">

        {{-- LEFT RAIL --}}
        <nav class="pw-hub-nav" id="pwHubNav">
            <button type="button" class="pw-hub-nav-item pw-hub-nav-home" data-hub-home>
                <span class="pw-hub-nav-ico"><i class="fas fa-home"></i></span>
                <span class="pw-hub-nav-label">Overview</span>
            </button>
            @foreach($__hubGroups as $group)
                <div class="pw-hub-nav-group">{{ $group['label'] }}</div>
                @foreach(($group['sections'] ?? []) as $key => $section)
                    <button type="button" class="pw-hub-nav-item"
                            data-hub-section="{{ $key }}"
                            data-hub-mode="{{ $section['mode'] ?? 'link' }}">
                        <span class="pw-hub-nav-ico"><i class="{{ $section['icon'] ?? 'fas fa-circle' }}"></i></span>
                        <span class="pw-hub-nav-label">{{ $section['label'] }}</span>
                        @if(isset($__hubStatus['status'][$key]) && ! $__hubStatus['status'][$key])
                            <span class="pw-hub-nav-dot" title="Needs setup"></span>
                        @endif
                        @if(($section['mode'] ?? 'link') === 'link')
                            <span class="pw-hub-nav-ext" title="Opens full page"><i class="fas fa-external-link-alt"></i></span>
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
            $__quick  = ['appearance', 'branding', 'general', 'registration', 'payments', 'whatsapp'];
        @endphp
        <section class="pw-hub-pane" id="pwHubPane">
            <div class="pw-hub-welcome" id="pwHubWelcome">

                <div class="pw-hub-welcome-hero">
                    <div class="pw-hub-welcome-ico"><i class="fas fa-sliders-h"></i></div>
                    <div class="pw-hub-welcome-heretext">
                        <h3>Everything, in one place</h3>
                        <p>Configure your whole platform from one panel — common settings save here, advanced tools open their workspace.</p>
                    </div>
                    <div class="pw-hub-stats">
                        <div class="pw-hub-stat"><span class="n">{{ $__total }}</span><span class="l">Sections</span></div>
                        <div class="pw-hub-stat"><span class="n">{{ $__native }}</span><span class="l">Edit here</span></div>
                        <div class="pw-hub-stat"><span class="n">{{ $__total - $__native }}</span><span class="l">Workspaces</span></div>
                    </div>
                </div>

                {{-- Setup completion --}}
                @php $__pct = $__hubStatus['percent']; $__circ = 213.6; @endphp
                <div class="pw-hub-progress {{ count($__hubStatus['attention']) ? '' : 'is-complete' }}">
                    <div class="pw-hub-ring">
                        <svg viewBox="0 0 80 80" width="80" height="80">
                            <circle class="ring-bg" cx="40" cy="40" r="34"></circle>
                            <circle class="ring-fg" cx="40" cy="40" r="34"
                                    style="stroke-dasharray:{{ $__circ }};stroke-dashoffset:{{ $__circ * (1 - $__pct / 100) }};"></circle>
                        </svg>
                        <div class="pw-hub-ring-num">{{ $__pct }}<small>%</small></div>
                    </div>
                    <div class="pw-hub-progress-body">
                        <h4>Setup {{ $__pct }}% complete</h4>
                        <p>{{ $__hubStatus['done'] }} of {{ $__hubStatus['tracked'] }} key integrations configured.</p>
                        @if(count($__hubStatus['attention']))
                            <div class="pw-hub-attention">
                                <span class="pw-hub-attention-label"><i class="fas fa-exclamation-circle"></i> Needs attention</span>
                                @foreach($__hubStatus['attention'] as $__a)
                                    <button type="button" class="pw-hub-attention-chip" data-hub-section="{{ $__a['key'] }}">
                                        <i class="{{ $__a['icon'] }}"></i> {{ $__a['label'] }}
                                    </button>
                                @endforeach
                            </div>
                        @else
                            <div class="pw-hub-allset"><i class="fas fa-check-circle"></i> All key integrations configured — you're all set!</div>
                        @endif
                    </div>
                </div>

                <div class="pw-hub-quick-title"><i class="fas fa-bolt text-warning"></i> Quick setup</div>
                <div class="pw-hub-quick-grid">
                    @foreach($__quick as $__qk)
                        @if(isset($__all[$__qk]))
                            @php $__q = $__all[$__qk]; @endphp
                            <button type="button" class="pw-hub-qtile" data-hub-section="{{ $__qk }}">
                                <span class="pw-hub-qtile-ico"><i class="{{ $__q['icon'] ?? 'fas fa-cog' }}"></i></span>
                                <span class="pw-hub-qtile-body">
                                    <span class="pw-hub-qtile-label">{{ $__q['label'] }}</span>
                                    <span class="pw-hub-qtile-blurb">{{ \Illuminate\Support\Str::limit($__q['blurb'] ?? '', 54) }}</span>
                                </span>
                                <i class="fas fa-chevron-right pw-hub-qtile-arrow"></i>
                            </button>
                        @endif
                    @endforeach
                </div>

                <div class="pw-hub-tips">
                    <i class="fas fa-lightbulb"></i>
                    <span>Tip: pick any section from the left, press <kbd>Esc</kbd> to close, and reopen anytime from the gear icon in the top bar.</span>
                </div>

            </div>
        </section>
    </div>
</aside>

{{-- Pre-rendered link-cards (hidden) — copied into the pane on demand --}}
<div id="pwHubCards" hidden>
    @foreach($__hubGroups as $group)
        @foreach(($group['sections'] ?? []) as $key => $section)
            @if(($section['mode'] ?? 'link') === 'link')
                <div data-hub-card="{{ $key }}">
                    @include('superadmin.settings-hub._link_card', ['section' => $section])
                </div>
            @endif
        @endforeach
    @endforeach
</div>

{{-- Toast --}}
<div id="pwHubToast" class="pw-hub-toast" role="status" aria-live="polite"></div>

{{-- Styles/scripts are inlined (not @push'd): the layout's @stack('css') in <head>
     is resolved before the body renders, so a pushed <style> would arrive too late. --}}
<style>
    :root{ --pwh-primary:#2f7fe0; --pwh-ink:#2c3038; --pwh-muted:#8a95a5; --pwh-line:#eef1f5; }

    .pw-hub-overlay{position:fixed;inset:0;background:rgba(18,23,33,.5);opacity:0;visibility:hidden;transition:opacity .22s;z-index:1055;}
    .pw-hub-overlay.open{opacity:1;visibility:visible;}

    .pw-hub{position:fixed;top:0;right:0;height:100%;width:82vw;max-width:1200px;background:#f6f8fb;
            box-shadow:-8px 0 40px rgba(0,0,0,.18);transform:translateX(100%);transition:transform .28s cubic-bezier(.4,0,.2,1);
            z-index:1060;display:flex;flex-direction:column;overflow:hidden;}
    .pw-hub.open{transform:translateX(0);}

    /* Header */
    .pw-hub-head{display:flex;align-items:center;justify-content:space-between;padding:16px 22px;background:#fff;border-bottom:1px solid var(--pwh-line);flex-shrink:0;}
    .pw-hub-brand{display:flex;align-items:center;gap:13px;}
    .pw-hub-brand-ico{width:42px;height:42px;border-radius:11px;background:linear-gradient(135deg,#2f7fe0,#6157d6);color:#fff;display:flex;align-items:center;justify-content:center;font-size:18px;}
    .pw-hub-brand h4{margin:0;font-size:18px;font-weight:700;color:var(--pwh-ink);line-height:1.1;}
    .pw-hub-brand-sub{font-size:12px;color:var(--pwh-muted);text-transform:uppercase;letter-spacing:.04em;}
    .pw-hub-close{background:none;border:none;font-size:30px;line-height:1;color:#adb5bd;cursor:pointer;transition:color .15s;}
    .pw-hub-close:hover{color:var(--pwh-ink);}

    /* Body: two panes */
    .pw-hub-body{flex:1;display:flex;min-height:0;}
    .pw-hub-nav{width:250px;flex-shrink:0;background:#fff;border-right:1px solid var(--pwh-line);overflow-y:auto;padding:10px 0;}
    .pw-hub-nav-group{font-size:11px;text-transform:uppercase;letter-spacing:.05em;color:var(--pwh-muted);font-weight:700;padding:14px 20px 6px;}
    .pw-hub-nav-item{display:flex;align-items:center;gap:12px;width:100%;background:none;border:none;text-align:left;
                     padding:10px 18px;cursor:pointer;color:#4a5260;font-size:14.5px;border-left:3px solid transparent;transition:background .12s,color .12s;}
    .pw-hub-nav-item:hover{background:#f2f6fc;color:var(--pwh-ink);}
    .pw-hub-nav-item.active{background:#eaf2fe;color:var(--pwh-primary);border-left-color:var(--pwh-primary);font-weight:600;}
    .pw-hub-nav-ico{width:22px;text-align:center;font-size:15px;opacity:.9;}
    .pw-hub-nav-label{flex:1;min-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;}
    .pw-hub-nav-ext{font-size:10px;color:#c2cad6;}
    .pw-hub-nav-home{border-bottom:1px solid var(--pwh-line);margin-bottom:4px;}
    .pw-hub-nav-home .pw-hub-nav-ico{color:var(--pwh-primary);}
    .pw-hub-brand[data-hub-home]{cursor:pointer;border-radius:9px;padding:4px 8px;margin:-4px -8px;transition:background .12s;}
    .pw-hub-brand[data-hub-home]:hover{background:#f2f6fc;}

    /* Pane */
    .pw-hub-pane{flex:1;overflow-y:auto;padding:20px 28px;min-width:0;}
    .pw-hub-fade{animation:pwHubFade .22s ease;}
    @keyframes pwHubFade{from{opacity:0;transform:translateY(6px);}to{opacity:1;transform:none;}}

    /* Welcome — compact single-row hero to save vertical space */
    .pw-hub-welcome{max-width:820px;margin:0 auto;color:var(--pwh-muted);}
    .pw-hub-welcome-hero{display:flex;align-items:center;gap:15px;text-align:left;padding:2px 0;}
    .pw-hub-welcome-ico{width:50px;height:50px;flex-shrink:0;border-radius:14px;background:linear-gradient(135deg,#eaf2fe,#eeecfd);color:var(--pwh-primary);display:flex;align-items:center;justify-content:center;font-size:22px;box-shadow:0 4px 12px rgba(47,127,224,.15);}
    .pw-hub-welcome-heretext{flex:1;min-width:0;}
    .pw-hub-welcome h3{color:var(--pwh-ink);font-weight:700;margin-bottom:2px;font-size:19px;line-height:1.2;}
    .pw-hub-welcome-hero p{margin:0;font-size:13px;line-height:1.4;}

    /* Stat chips — inline on the right of the hero */
    .pw-hub-stats{display:flex;gap:9px;flex-shrink:0;flex-wrap:wrap;}
    .pw-hub-stat{background:#fff;border:1px solid var(--pwh-line);border-radius:11px;padding:7px 14px;min-width:74px;text-align:center;box-shadow:0 2px 8px rgba(20,30,50,.04);}
    .pw-hub-stat .n{display:block;font-size:19px;font-weight:800;color:var(--pwh-primary);line-height:1.1;}
    .pw-hub-stat .l{display:block;font-size:10px;text-transform:uppercase;letter-spacing:.04em;color:var(--pwh-muted);font-weight:600;margin-top:1px;}
    @media (max-width:640px){ .pw-hub-welcome-hero{flex-wrap:wrap;} .pw-hub-stats{width:100%;} }

    /* Setup completion card */
    .pw-hub-progress{display:flex;align-items:center;gap:18px;background:#fff;border:1px solid var(--pwh-line);border-radius:14px;padding:13px 20px;margin-top:14px;box-shadow:0 2px 12px rgba(20,30,50,.05);}
    .pw-hub-ring{position:relative;width:62px;height:62px;flex-shrink:0;}
    .pw-hub-ring svg{width:62px;height:62px;transform:rotate(-90deg);}
    .pw-hub-ring .ring-bg{fill:none;stroke:#eef1f5;stroke-width:8;}
    .pw-hub-ring .ring-fg{fill:none;stroke:#e0a325;stroke-width:8;stroke-linecap:round;transition:stroke-dashoffset .6s ease;}
    .pw-hub-progress.is-complete .ring-fg{stroke:#1a9e6f;}
    .pw-hub-ring-num{position:absolute;inset:0;display:flex;align-items:center;justify-content:center;font-size:16px;font-weight:800;color:var(--pwh-ink);}
    .pw-hub-ring-num small{font-size:11px;font-weight:600;margin-left:1px;color:var(--pwh-muted);}
    .pw-hub-progress-body{flex:1;min-width:0;}
    .pw-hub-progress-body h4{margin:0 0 2px;font-size:16px;font-weight:700;color:var(--pwh-ink);}
    .pw-hub-progress-body > p{margin:0 0 10px;font-size:13px;color:var(--pwh-muted);}
    .pw-hub-attention{display:flex;flex-wrap:wrap;align-items:center;gap:7px;}
    .pw-hub-attention-label{font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.04em;color:#c07a12;margin-right:2px;}
    .pw-hub-attention-label i{margin-right:3px;}
    .pw-hub-attention-chip{display:inline-flex;align-items:center;gap:6px;background:#fff7e9;border:1px solid #f3dca6;color:#8a6212;border-radius:20px;padding:4px 11px;font-size:12.5px;font-weight:500;cursor:pointer;transition:background .12s,border-color .12s;}
    .pw-hub-attention-chip:hover{background:#fdeecb;border-color:#e6c477;}
    .pw-hub-attention-chip i{font-size:11px;}
    .pw-hub-allset{display:inline-flex;align-items:center;gap:8px;color:#127a53;font-weight:600;font-size:13.5px;}
    .pw-hub-allset i{font-size:16px;}
    @media (max-width:768px){ .pw-hub-progress{flex-direction:column;text-align:center;} .pw-hub-attention{justify-content:center;} }

    /* Nav "needs setup" dot */
    .pw-hub-nav-dot{width:7px;height:7px;border-radius:50%;background:#e0a325;flex-shrink:0;box-shadow:0 0 0 2px rgba(224,163,37,.18);}

    /* Quick setup grid */
    .pw-hub-quick-title{font-size:13px;font-weight:700;color:var(--pwh-ink);text-transform:uppercase;letter-spacing:.04em;margin:16px 0 10px;display:flex;align-items:center;gap:8px;}
    .pw-hub-quick-grid{display:grid;grid-template-columns:repeat(2,1fr);gap:12px;}
    .pw-hub-qtile{display:flex;align-items:center;gap:13px;text-align:left;background:#fff;border:1px solid var(--pwh-line);border-radius:13px;padding:14px 16px;cursor:pointer;transition:transform .13s,box-shadow .13s,border-color .13s;}
    .pw-hub-qtile:hover{transform:translateY(-2px);box-shadow:0 8px 22px rgba(30,50,90,.1);border-color:#cfe0fa;}
    .pw-hub-qtile-ico{width:42px;height:42px;flex-shrink:0;border-radius:11px;background:#eaf2fe;color:var(--pwh-primary);display:flex;align-items:center;justify-content:center;font-size:17px;}
    .pw-hub-qtile-body{flex:1;min-width:0;}
    .pw-hub-qtile-label{display:block;font-weight:600;color:var(--pwh-ink);font-size:14.5px;}
    .pw-hub-qtile-blurb{display:block;font-size:12px;color:var(--pwh-muted);margin-top:2px;line-height:1.35;}
    .pw-hub-qtile-arrow{color:#c2cad6;font-size:12px;flex-shrink:0;transition:transform .13s,color .13s;}
    .pw-hub-qtile:hover .pw-hub-qtile-arrow{color:var(--pwh-primary);transform:translateX(3px);}

    /* Tip strip */
    .pw-hub-tips{display:flex;align-items:center;gap:11px;margin:16px 0 6px;padding:11px 14px;background:#fffaf0;border:1px solid #f6e6c4;border-radius:11px;color:#8a6d2f;font-size:13px;}
    .pw-hub-tips i{color:#e0a325;font-size:16px;}
    .pw-hub-tips kbd{background:#fff;border:1px solid #e5d3a8;border-radius:5px;padding:1px 6px;font-size:11px;color:#8a6d2f;box-shadow:0 1px 0 #e5d3a8;}
    @media (max-width:768px){ .pw-hub-quick-grid{grid-template-columns:1fr;} }

    /* Panel wrapper for native sections */
    .pw-hub-panel-head{margin-bottom:20px;}
    .pw-hub-panel-head h2{font-size:22px;font-weight:700;color:var(--pwh-ink);margin:0 0 4px;}
    .pw-hub-panel-head p{color:var(--pwh-muted);margin:0;}

    /* Link card */
    .pw-hub-linkcard{max-width:640px;margin:4vh auto 0;background:#fff;border:1px solid var(--pwh-line);border-radius:16px;padding:34px 34px 30px;text-align:center;box-shadow:0 2px 14px rgba(20,30,50,.05);}
    .pw-hub-linkcard-ico{width:70px;height:70px;border-radius:18px;margin:0 auto 18px;background:linear-gradient(135deg,#eaf2fe,#eeecfd);color:var(--pwh-primary);display:flex;align-items:center;justify-content:center;font-size:28px;}
    .pw-hub-linkcard h2{font-size:22px;font-weight:700;color:var(--pwh-ink);margin:0 0 8px;}
    .pw-hub-linkcard p{color:#5b6472;font-size:15px;margin:0 auto 18px;max-width:480px;}
    .pw-hub-linkcard-bullets{list-style:none;padding:0;margin:0 auto 24px;max-width:400px;text-align:left;display:inline-block;}
    .pw-hub-linkcard-bullets li{color:#4a5260;font-size:14px;padding:6px 0 6px 26px;position:relative;}
    .pw-hub-linkcard-bullets li:before{content:"\f00c";font-family:"Font Awesome 5 Free";font-weight:900;color:#1a9e6f;position:absolute;left:0;top:6px;font-size:12px;}
    .pw-hub-linkcard-open{display:inline-flex;align-items:center;gap:9px;background:var(--pwh-primary);color:#fff;border:none;border-radius:10px;padding:12px 26px;font-size:15px;font-weight:600;text-decoration:none;transition:background .15s,transform .1s;}
    .pw-hub-linkcard-open:hover{background:#1f6bc7;color:#fff;transform:translateY(-1px);}
    .pw-hub-linkcard-note{display:block;margin-top:14px;font-size:12px;color:#adb5bd;}

    /* Skeleton */
    .pw-hub-skel{max-width:640px;margin:2vh auto 0;}
    .pw-hub-skel-bar{height:16px;border-radius:8px;margin-bottom:14px;background:linear-gradient(90deg,#eef1f5 25%,#e2e7ee 37%,#eef1f5 63%);background-size:400% 100%;animation:pwHubShimmer 1.3s ease infinite;}
    .pw-hub-skel-bar.lg{height:30px;width:45%;margin-bottom:22px;}
    .pw-hub-skel-bar.sm{width:70%;}
    .pw-hub-skel-card{height:150px;border-radius:14px;margin-top:8px;background:linear-gradient(90deg,#eef1f5 25%,#e2e7ee 37%,#eef1f5 63%);background-size:400% 100%;animation:pwHubShimmer 1.3s ease infinite;}
    @keyframes pwHubShimmer{0%{background-position:100% 0;}100%{background-position:0 0;}}

    /* Toast */
    .pw-hub-toast{position:fixed;bottom:26px;right:26px;z-index:1075;display:flex;align-items:center;gap:10px;
                  background:#1f2a37;color:#fff;padding:13px 20px;border-radius:11px;box-shadow:0 8px 30px rgba(0,0,0,.25);
                  font-size:14.5px;font-weight:500;opacity:0;transform:translateY(14px);pointer-events:none;transition:opacity .2s,transform .2s;}
    .pw-hub-toast.show{opacity:1;transform:none;}
    .pw-hub-toast.ok{background:#127a53;}
    .pw-hub-toast.err{background:#b23b3b;}
    .pw-hub-toast i{font-size:16px;}

    /* Gear launcher in the top navbar — highlighted to draw attention to the
       Settings Command Center: tinted circular badge, a gentle pulsing ring and a
       small "new" dot. */
    .nav-link.pw-hub-navicon{
        font-size:0 !important;padding:0 !important;margin:0 6px;cursor:pointer;
        display:flex !important;align-items:center;justify-content:center;align-self:center;
        width:34px;height:34px;border-radius:50%;position:relative;
        background:linear-gradient(135deg,#eaf2fe,#eeecfd);
        box-shadow:0 0 0 0 rgba(47,127,224,.5);
        animation:pwHubGearPulse 2.4s ease-out infinite;
    }
    .nav-link.pw-hub-navicon i{font-size:17px !important;line-height:1;color:#2f7fe0;transition:color .15s,transform .45s;}
    .nav-link.pw-hub-navicon:hover{animation:none;background:linear-gradient(135deg,#dbe9ff,#e4defb);}
    .nav-link.pw-hub-navicon:hover i{color:#1f6bc7;transform:rotate(90deg);}
    .nav-link.pw-hub-navicon::after{content:"";position:absolute;top:0;right:0;width:9px;height:9px;border-radius:50%;background:#ef5da8;border:2px solid #fff;box-shadow:0 0 0 1px rgba(0,0,0,.03);}
    @keyframes pwHubGearPulse{
        0%{box-shadow:0 0 0 0 rgba(47,127,224,.5);}
        70%{box-shadow:0 0 0 9px rgba(47,127,224,0);}
        100%{box-shadow:0 0 0 0 rgba(47,127,224,0);}
    }
    @media (prefers-reduced-motion: reduce){ .nav-link.pw-hub-navicon{animation:none;} }

    /* Highlighted "Settings" quick-action chip on the dashboard */
    .action-card.pw-hub-quick{background:linear-gradient(135deg,#eef4ff,#efeaff) !important;border:1px solid #cdd9fb !important;font-weight:600;position:relative;}
    .action-card.pw-hub-quick i{color:#5b4bd6 !important;}
    .action-card.pw-hub-quick::after{content:"New";position:absolute;top:-7px;right:-6px;background:#ef5da8;color:#fff;font-size:9px;font-weight:700;line-height:1;padding:3px 6px;border-radius:10px;letter-spacing:.02em;}

    /* Save bar used by native panels */
    .pw-hub-savebar{position:sticky;bottom:-26px;margin:22px -30px -26px;padding:14px 30px;background:#fff;border-top:1px solid var(--pwh-line);
                    display:flex;justify-content:flex-end;gap:12px;align-items:center;}

    /* Reused settings tab partials — give their bare markup a clean look */
    .pw-hub-reused{background:#fff;border:1px solid var(--pwh-line);border-radius:14px;padding:22px 24px;box-shadow:0 2px 12px rgba(20,30,50,.04);}
    .pw-hub-reused .section-header{font-size:15px;font-weight:700;color:var(--pwh-ink);border-bottom:1px solid var(--pwh-line);padding-bottom:9px;margin:4px 0 18px;}
    .pw-hub-reused .section-header:not(:first-child){margin-top:26px;}
    .pw-hub-reused .tab-save-bar{border-top:1px solid var(--pwh-line);padding-top:16px;margin-top:20px;}
    .pw-hub-reused hr{border-top-color:var(--pwh-line);}
    .pw-hub-reused .callout{margin:10px 0;}

    /* Appearance preset highlight (pure CSS — inline JS won't run in injected HTML) */
    .pwh-preset{transition:border-color .12s,box-shadow .12s;}
    .pwh-preset-radio:checked + .pwh-preset{border-color:var(--pwh-primary) !important;box-shadow:0 0 0 2px rgba(47,127,224,.25);}

    @media (max-width:768px){
        .pw-hub{width:100vw;max-width:100vw;}
        .pw-hub-body{flex-direction:column;}
        .pw-hub-nav{width:100%;display:flex;flex-wrap:nowrap;overflow-x:auto;border-right:none;border-bottom:1px solid var(--pwh-line);padding:6px;}
        .pw-hub-nav-group{display:none;}
        .pw-hub-nav-item{border-left:none;border-bottom:3px solid transparent;white-space:nowrap;width:auto;padding:9px 14px;}
        .pw-hub-nav-item.active{border-left:none;border-bottom-color:var(--pwh-primary);}
        .pw-hub-nav-ext{display:none;}
        .pw-hub-pane{padding:18px;}
        /* Save bar: match the 18px mobile padding and stack note over a full-width button */
        .pw-hub-savebar{bottom:-18px;margin:16px -18px -18px;padding:12px 16px;
                        flex-direction:column;align-items:stretch;gap:9px;}
        .pw-hub-savebar > span{order:2;text-align:center;margin:0 !important;font-size:12px;}
        .pw-hub-savebar .btn{order:1;width:100%;}
    }
</style>

<script>
(function(){
    var drawer  = document.getElementById('pwHubDrawer');
    if (!drawer) return;
    var overlay = document.getElementById('pwHubOverlay'),
        pane    = document.getElementById('pwHubPane'),
        nav     = document.getElementById('pwHubNav'),
        cards   = document.getElementById('pwHubCards'),
        toastEl = document.getElementById('pwHubToast'),
        base    = drawer.getAttribute('data-section-base'),
        welcome = document.getElementById('pwHubWelcome').outerHTML,
        current = null, toastTimer = null;

    var SKELETON =
        '<div class="pw-hub-skel">'+
        '<div class="pw-hub-skel-bar lg"></div>'+
        '<div class="pw-hub-skel-bar"></div>'+
        '<div class="pw-hub-skel-bar sm"></div>'+
        '<div class="pw-hub-skel-card"></div></div>';

    function open(){ drawer.classList.add('open'); overlay.classList.add('open'); drawer.setAttribute('aria-hidden','false'); document.body.style.overflow='hidden'; }
    function close(){
        drawer.classList.remove('open'); overlay.classList.remove('open'); drawer.setAttribute('aria-hidden','true'); document.body.style.overflow='';
        if (location.hash.indexOf('#settings') === 0){ history.replaceState(null,'',location.pathname+location.search); }
    }

    function setActive(key){
        nav.querySelectorAll('.pw-hub-nav-item').forEach(function(b){
            b.classList.toggle('active', b.getAttribute('data-hub-section') === key);
        });
    }

    var DEMO_MODE = {{ config('app.demo_mode') ? 'true' : 'false' }};

    // Demo mode = read-only settings: after every panel render, disable all
    // buttons that would save/apply/test (the backend rejects them with 403
    // anyway — this makes the lock visible) and show a notice bar.
    function applyDemoLock(){
        if (!DEMO_MODE) return;
        pane.querySelectorAll('button[type=submit], input[type=submit]').forEach(function(b){
            b.disabled = true;
            b.title = 'Disabled in demo mode';
        });
        pane.querySelectorAll('form').forEach(function(f){
            f.addEventListener('submit', function(e){ e.preventDefault(); }, true);
        });
        if (!pane.querySelector('.pw-hub-demo-note')) {
            var note = document.createElement('div');
            note.className = 'pw-hub-demo-note';
            note.style.cssText = 'background:#fff3cd;border:1px solid #ffc107;color:#664d03;padding:8px 12px;border-radius:8px;margin-bottom:14px;font-size:13px;';
            note.innerHTML = '<i class="fas fa-lock mr-1"></i><strong>Demo mode:</strong> settings are read-only — changes are disabled for security.';
            pane.prepend(note);
        }
    }

    function render(html){ pane.innerHTML = html; pane.classList.remove('pw-hub-fade'); void pane.offsetWidth; pane.classList.add('pw-hub-fade'); pane.scrollTop = 0; applyDemoLock(); }

    function showCard(key){
        var card = cards.querySelector('[data-hub-card="'+key+'"]');
        render(card ? card.innerHTML : '<div class="p-4 text-muted">Not available.</div>');
    }

    function loadNative(key){
        render(SKELETON);
        fetch(base + '/' + key, {headers:{'X-Requested-With':'XMLHttpRequest'}, credentials:'same-origin'})
            .then(function(r){ if(!r.ok) throw new Error(r.status); return r.text(); })
            .then(function(html){ render(html); })
            .catch(function(){ render('<div class="p-4 text-danger">Could not load this section. <a href="javascript:location.reload()">Reload</a>.</div>'); });
    }

    function select(key){
        var btn = nav.querySelector('.pw-hub-nav-item[data-hub-section="'+key+'"]');
        if (!btn) return;
        current = key;
        setActive(key);
        if (btn.getAttribute('data-hub-mode') === 'native'){ loadNative(key); }
        else { showCard(key); }
    }

    function goHome(){
        current = null;
        nav.querySelectorAll('.pw-hub-nav-item').forEach(function(b){ b.classList.remove('active'); });
        var homeBtn = nav.querySelector('.pw-hub-nav-home'); if (homeBtn) homeBtn.classList.add('active');
        render(welcome);
    }

    function toast(msg, kind){
        toastEl.className = 'pw-hub-toast show ' + (kind||'ok');
        toastEl.innerHTML = '<i class="fas ' + (kind==='err'?'fa-exclamation-circle':'fa-check-circle') + '"></i>' + msg;
        clearTimeout(toastTimer);
        toastTimer = setTimeout(function(){ toastEl.classList.remove('show'); }, 2600);
    }

    // --- Nav clicks -------------------------------------------------------
    nav.addEventListener('click', function(e){
        var btn = e.target.closest('.pw-hub-nav-item'); if(!btn) return;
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

    // --- AJAX save for native panels (any form in the pane) --------------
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
