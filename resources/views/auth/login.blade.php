@php
    $__guestFavicon = null;
    $__appName = 'ProjectWorlds';
    $__tagline = 'Smart Schools, Stronger Future';
    $__appLogo = null;
    try { 
        $__guestFavicon = \App\Models\Setting::where('key', 'favicon')->value('value'); 
        $dbAppName = \App\Models\Setting::where('key', 'app_name')->value('value');
        if ($dbAppName) $__appName = $dbAppName;
        
        $dbTagline = \App\Models\Setting::where('key', 'tagline')->value('value');
        if ($dbTagline) $__tagline = $dbTagline;

        $dbLogo = \Illuminate\Support\Facades\Cache::remember('platform_logo_path', 3600, function () {
            return \App\Models\Setting::where('key', 'app_logo')->value('value');
        });
        if ($dbLogo) $__appLogo = \App\Support\Media::url($dbLogo);
    } catch (\Exception $e) {}
    
    try {
        $primaryColor = \App\Models\Setting::where('key', 'front_primary_color')->value('value') ?: '#f26a0f';
    } catch (\Exception $e) {
        $primaryColor = '#f26a0f';
    }
    $pColor = str_starts_with($primaryColor, '#') ? $primaryColor : '#f26a0f';
    $school = config('app.current_school');
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
<meta charset="UTF-8"/>
<meta name="viewport" content="width=device-width,initial-scale=1.0"/>
<meta name="csrf-token" content="{{ csrf_token() }}"/>
<title>{{ $school->name ?? $__appName }} - Welcome Back</title>
<link rel="icon" type="image/png" href="{{ $__guestFavicon ? \App\Support\Media::url($__guestFavicon) : asset('favicon.ico') }}">
{{-- Fonts are loaded non-render-blocking: the stylesheet was previously a plain <link>, which
     blocks first paint on a round trip to Google. Now it downloads at print priority and is
     promoted to screen once it arrives, so the page paints immediately in the fallback face and
     swaps (the URL already carries display=swap). The <noscript> keeps it working without JS. --}}
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;600;700;800;900&family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet" media="print" onload="this.media='screen'"/>
<noscript><link href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;600;700;800;900&family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet"/></noscript>
<style>
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
:root{
  --orange:{{ $pColor }};--ol:{{ $pColor }}cc;--op:{{ $pColor }}15;
  --dark:#1a1a2e;--text:#2d2d2d;--muted:#6b7280;
  --border:#e5e7eb;--white:#fff;--ok:#16a34a;
}
html{height:100%}
/* clip (not hidden): kills sideways scrollbars from decorative elements without
   creating a scroll container, so nothing else changes behaviour */
html,body{max-width:100%;overflow-x:clip}
/* The page is a normal document that scrolls when it must (short/zoomed screens).
   The old height:100vh + overflow:hidden silently threw away anything taller than
   the viewport — the root cause of most of the "broken on my screen" reports. */
body{font-family:'Nunito',sans-serif;display:flex;min-height:100vh;background:#fcf9f7;position:relative;}
body::before{
  content:'';position:fixed;top:-20%;right:0;width:60vw;height:120vh;
  background:radial-gradient(circle at 70% 30%, var(--op) 0%, transparent 60%);
  pointer-events:none;z-index:0;
}

/* ==== LEFT ==== */
.left{
  flex:1;min-width:0;position:relative;
  display:flex;flex-direction:column;
  background:transparent;
}
.left-content{
  flex:1;
  display:flex;flex-direction:column;justify-content:center;
  padding:clamp(20px,3.5vh,48px) clamp(28px,5vw,80px);
  /* keep the centred copy clear of the fixed bottom scene */
  padding-bottom:clamp(170px,30vh,340px);
  position:relative;
  z-index:3;
}

/* dot grid */
.dots{position:absolute;top:20px;right:80px;display:grid;grid-template-columns:repeat(6,1fr);gap:7px;opacity:.3;pointer-events:none;z-index:2}
.dots span{width:4px;height:4px;border-radius:50%;background:var(--orange);display:block}

/* particles */
.particles-container{position:absolute;inset:0;overflow:hidden;pointer-events:none;z-index:1;}
.particle{position:absolute;opacity:0;animation:floatParticle linear infinite;}
@keyframes floatParticle {
  0%{transform:translateY(50px) rotate(0deg) scale(0.8);opacity:0;}
  20%{opacity:0.6;}
  80%{opacity:0.6;}
  100%{transform:translateY(-150px) rotate(360deg) scale(1.2);opacity:0;}
}
.particle.circle{border-radius:50%;}
.particle.square{border-radius:4px;}
.particle.cross{background:transparent !important;}
.particle.cross::before,.particle.cross::after{content:'';position:absolute;background:currentColor;border-radius:2px;}
.particle.cross::before{width:100%;height:3px;top:calc(50% - 1.5px);left:0;}
.particle.cross::after{height:100%;width:3px;left:calc(50% - 1.5px);top:0;}

/* logo */
.logo{display:flex;align-items:center;gap:12px;position:relative;z-index:3}
.logo svg{width:52px;height:52px}
/* Logo auto-fit. Admins upload anything — a wide wordmark, a tall crest, a square icon, a
   2000px PNG, a 40px favicon. Sizing by height alone (the old `height:52px; width:auto`) made
   wide wordmarks sprawl across the column and left tall marks looking tiny.
   Constrain BOTH axes and let object-fit:contain letterbox inside them: the logo scales down to
   whichever limit it hits first, never distorts, and never overflows — whatever its aspect ratio.
   The fixed-height frame keeps the header from jumping around depending on the upload. */
.logo-frame{
  height:56px;
  display:flex;align-items:center;justify-content:flex-start;
  flex-shrink:0;
}
.brand-logo{
  max-height:100%;
  max-width:220px;
  width:auto;height:auto;
  object-fit:contain;
  border-radius:8px;
  display:block;
}

/* Mobile-only caption under an image logo — hidden on desktop, where the left column already
   carries the hero copy. */
.m-brand{display:none;}
.logo-text .brand{font-family:'Poppins',sans-serif;font-weight:800;font-size:1.35rem;color:var(--dark);letter-spacing:-.3px}
.logo-text .brand b{color:var(--orange);font-weight:800}
.logo-text .tag{
  font-size:.72rem;color:var(--orange);font-weight:700;
  background:rgba(242,106,15,0.1);padding:4px 12px;
  border-radius:20px;display:inline-flex;align-items:center;gap:4px;
  margin-top:2px;border:1px solid rgba(242,106,15,0.2);
}

/* hero — clamp() so the type scales smoothly with the viewport instead of
   snapping between breakpoints (or overflowing on zoom) */
.hero{margin-top:clamp(14px,2.5vh,26px);position:relative;z-index:3}
.hero h1{font-family:'Poppins',sans-serif;font-size:clamp(1.8rem,1.1rem + 1.6vw,2.5rem);font-weight:700;line-height:1.2;color:var(--dark)}
.hero h1 .hl{color:var(--orange)}
.hero p{margin-top:12px;font-size:clamp(.88rem,.78rem + .25vw,1rem);color:var(--muted);max-width:440px;line-height:1.6}

/* feature cards */
.features{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:clamp(10px,1.2vw,16px);margin-top:clamp(14px,2.5vh,26px);position:relative;z-index:3;max-width:560px}
.fc{
  background:#ffffff;border-radius:16px;padding:16px 20px;display:flex;align-items:center;gap:14px;
  box-shadow:0 8px 24px rgba(0,0,0,.04);
  border:1px solid #f0f0f0;
  transition:transform .3s cubic-bezier(0.4, 0, 0.2, 1),box-shadow .3s,border-color .3s;
}
.fc:hover{transform:translateY(-4px);box-shadow:0 12px 28px rgba(242,106,15,.12);border-color:rgba(242,106,15,.2);}
.fi{width:46px;height:46px;background:var(--op);border-radius:12px;display:flex;align-items:center;justify-content:center;flex-shrink:0}
.fi svg{width:22px;height:22px;color:var(--orange);fill:none;stroke:currentColor;stroke-width:2;stroke-linecap:round;stroke-linejoin:round}
.ft{font-weight:800;font-size:.95rem;color:var(--dark)}
.fs{font-size:.8rem;color:var(--muted);font-weight:600}

/* ==== SCENE AREA (footer illustration) ==== */
/* Fixed to the bottom of the VIEWPORT and spanning the FULL page width, so the
   ground/hills flow underneath the sign-in card instead of cutting off at the left
   column's edge — the scene anchors the whole composition on any screen width.
   pointer-events:none keeps it purely decorative; the card sits above it (z-index). */
.scene-wrap{
  position:fixed;left:0;right:0;bottom:0;
  height:clamp(170px,30vh,340px);
  z-index:0;pointer-events:none;
}

/* sky / gradient background of scene */
.scene-wrap::before{
  content:'';position:absolute;inset:0;
  background: url('data:image/svg+xml;utf8,<svg viewBox="0 0 1440 400" xmlns="http://www.w3.org/2000/svg" preserveAspectRatio="none"><path d="M0,150 C480,300 960,0 1440,150 L1440,400 L0,400 Z" fill="%23f26a0f" opacity="0.1"/><path d="M0,170 C480,320 960,20 1440,170 L1440,400 L0,400 Z" fill="url(%23g)"/><defs><linearGradient id="g" x1="0" y1="0" x2="0" y2="1"><stop offset="0%" stop-color="%23ffeedd"/><stop offset="100%" stop-color="%23fde3cc"/></linearGradient></defs></svg>') no-repeat center bottom;
  background-size: 100% 100%;
}

/* school SVG illustration */
.school-scene{
  position:absolute;bottom:0;left:0;width:100%;height:100%;
}

/* dashboard mockup — anchored proportionally to the scene, not in fixed pixels,
   so it can never ride up out of the illustration on smaller scenes */
.mockup-wrap{
  position:absolute;bottom:22%;left:clamp(24px,5vw,80px);
  display:flex;align-items:flex-end;gap:10px;
  z-index:4;
  filter:drop-shadow(0 16px 32px rgba(0,0,0,.22));
}
.screen{background:var(--white);border-radius:10px;overflow:hidden}
.screen-lg{width:210px;height:138px}
.screen-sm{width:135px;height:96px;margin-bottom:12px}
.sbar{height:22px;background:linear-gradient(90deg,var(--orange),var(--ol));display:flex;align-items:center;padding:0 8px;gap:4px}
.sdot{width:5px;height:5px;border-radius:50%;background:rgba(255,255,255,.5)}
.sbody{padding:8px;display:flex;flex-direction:column;gap:5px}
.sline{height:5px;border-radius:3px;background:#f0f0f0}
.sline.ac{background:var(--op);width:60%}
.chart{display:flex;align-items:flex-end;gap:3px;height:42px;margin-top:4px}
.b{width:13px;border-radius:3px 3px 0 0}
.b.or{background:var(--orange)}
.b.li{background:var(--ol)}
.b.gr{background:#f0f0f0}

/* trusted badge — offset past the sign-in card's column (card width + its side
   margins), so it lands in the open scene area instead of hiding behind the card */
.trusted{
  position:absolute;bottom:22%;
  right:calc(clamp(400px,30vw,470px) + clamp(20px,4.5vw,80px) + clamp(12px,2vw,32px) + 24px);
  z-index:4;background:var(--white);border-radius:40px;
  padding:9px 16px 9px 9px;display:flex;align-items:center;gap:9px;
  box-shadow:0 8px 24px rgba(0,0,0,.14);font-size:.82rem;
}
.t-shield{width:32px;height:32px;background:linear-gradient(135deg,var(--orange),var(--ol));border-radius:50%;display:flex;align-items:center;justify-content:center}
.t-shield svg{width:15px;height:15px;fill:white}
.avs{display:flex}
.av{width:22px;height:22px;border-radius:50%;border:2px solid white;margin-left:-6px;background:linear-gradient(135deg,#f97316,#fb923c);font-size:.5rem;color:white;display:flex;align-items:center;justify-content:center;font-weight:700}
.av:first-child{margin-left:0}
.av.more{background:var(--orange);font-size:.5rem}
.t-label{font-weight:800;color:var(--dark);font-size:.84rem;white-space:nowrap}

/* location pin — hovers near the school building (scene centre), never under the card */
.pin{position:absolute;bottom:78%;left:53%;z-index:5;animation:bob 2.4s ease-in-out infinite}
@keyframes bob{0%,100%{transform:translateY(0)}50%{transform:translateY(-8px)}}
.pin svg{width:28px;height:28px;filter:drop-shadow(0 4px 6px rgba(0,0,0,.25))}

/* ==== RIGHT ==== */
.right{
  width:clamp(400px,30vw,470px);flex-shrink:0;background:var(--white);
  /* align-self:center is the key line: the card is exactly as tall as its content
     and floats vertically centred. The old stretched card left a huge empty white
     area below the form on tall screens and read as broken. */
  align-self:center;
  display:flex;flex-direction:column;
  padding:clamp(24px,3vh,36px) clamp(24px,2.2vw,40px);
  box-shadow:0 30px 60px rgba(242,106,15,.08);
  position:relative;
  border-radius:36px;
  margin:clamp(16px,3vh,40px) clamp(20px,4.5vw,80px) clamp(16px,3vh,40px) clamp(12px,2vw,32px);
  border-top:6px solid var(--orange);
  border-left:6px solid var(--orange);
  z-index:10;
  /* NOTE: must stay overflow:visible. The shield badge is deliberately positioned OUTSIDE this
     card (right:-24px), so any overflow value other than visible creates a clipping context and
     slices it in half. Tall content is handled by letting the PAGE scroll
     rather than by scrolling this card. */
  overflow:visible;
}
.shield-badge{
  position:absolute;top:28px;right:-24px;
  width:60px;height:60px;
  background:var(--orange);
  border-radius:16px;
  display:flex;align-items:center;justify-content:center;
  box-shadow:0 12px 28px rgba(242,106,15,.3);
}
.shield-badge svg{width:30px;height:30px;fill:white;}
.fhead{text-align:center;margin-bottom:20px}
.fhead h2{font-family:'Poppins',sans-serif;font-size:1.75rem;font-weight:700;color:var(--dark);}
.fhead p{font-size:.9rem;color:var(--muted);margin-top:4px;font-weight:500}
.fgrp{margin-bottom:16px}
.fgrp label{display:block;font-size:.85rem;font-weight:800;color:var(--dark);margin-bottom:8px}
.iw{position:relative;display:flex;align-items:center;border:1.5px solid #e5e7eb;border-radius:14px;background:#ffffff;transition:border-color .2s,box-shadow .2s}
.iw:focus-within{border-color:var(--orange);box-shadow:0 0 0 4px rgba(242,106,15,.1);}
.iw.valid{border-color:var(--ok)}
.ii{width:50px;display:flex;align-items:center;justify-content:center;color:var(--muted);flex-shrink:0}
.ii svg{width:20px;height:20px;fill:none;stroke:currentColor;stroke-width:2;stroke-linecap:round;stroke-linejoin:round}
.iw input{flex:1;border:none;outline:none;background:transparent;font-family:'Nunito',sans-serif;font-size:1.05rem;font-weight:600;color:var(--dark);padding:12px 0}
.iw input::placeholder{color:#b0b7c0;font-weight:600}
.isuf{padding-right:16px;display:flex;align-items:center}
.isuf svg{width:20px;height:20px;cursor:pointer;color:var(--muted);transition:color .2s;fill:none;stroke:currentColor;stroke-width:2;stroke-linecap:round;stroke-linejoin:round}
.isuf svg:hover{color:var(--orange)}
.vchk{color:var(--ok)!important}
.extras{display:flex;align-items:center;justify-content:space-between;margin-bottom:16px}
.cbwrap{display:flex;align-items:center;gap:10px;cursor:pointer}
.cbwrap input[type=checkbox]{display:none}
.cbox{width:20px;height:20px;border-radius:6px;border:2px solid var(--border);display:flex;align-items:center;justify-content:center;background:var(--white);transition:background .2s,border-color .2s}
.cbwrap input:checked+.cbox{background:var(--orange);border-color:var(--orange)}
.cbox svg{width:12px;height:12px;stroke:white;stroke-width:3;fill:none;display:none}
.cbwrap input:checked+.cbox svg{display:block}
.cblabel{font-size:.9rem;font-weight:700;color:var(--text)}
.flink{font-size:.9rem;font-weight:700;color:var(--orange);text-decoration:none}
.flink:hover{text-decoration:underline}
.btn{width:100%;padding:14px 24px;background:var(--orange);color:white;border:none;border-radius:40px;font-family:'Poppins',sans-serif;font-size:1.1rem;font-weight:700;cursor:pointer;display:flex;align-items:center;justify-content:center;position:relative;box-shadow:0 8px 24px rgba(242,106,15,.35);transition:transform .2s,box-shadow .2s}
.btn:hover{transform:translateY(-2px);box-shadow:0 12px 32px rgba(242,106,15,.45)}
.btn .barrow{position:absolute;right:12px;top:50%;transform:translateY(-50%);width:32px;height:32px;background:white;border-radius:50%;display:flex;align-items:center;justify-content:center;box-shadow:0 2px 8px rgba(0,0,0,.15)}
.btn .barrow svg{width:18px;height:18px;stroke:var(--orange);fill:none;stroke-width:3;stroke-linecap:round;stroke-linejoin:round}
.qa-title{text-align:center;font-size:.85rem;font-weight:800;color:var(--orange);margin:20px 0 12px;display:flex;align-items:center;justify-content:center;gap:16px;text-transform:uppercase;letter-spacing:1px;}
.qa-title::before, .qa-title::after {content:''; height:1.5px; flex:1; background:var(--orange); opacity:0.3; border-radius:2px;}
.qa-subtitle{text-align:center;font-size:.95rem;font-weight:800;color:var(--dark);margin-bottom:12px;}
.qgrid{display:grid;grid-template-columns:repeat(3,1fr);gap:12px;margin-bottom:16px}
.qbtn{border:1px solid #f0f0f0;border-radius:16px;padding:12px 8px 10px;display:flex;flex-direction:column;align-items:center;gap:8px;background:#ffffff;cursor:pointer;transition:all .2s;box-shadow:0 4px 12px rgba(0,0,0,.02)}
.qbtn:hover{border-color:var(--orange);background:rgba(242,106,15,.04);transform:translateY(-2px);box-shadow:0 8px 20px rgba(242,106,15,.1)}
.qbtn svg{width:28px;height:28px;stroke:var(--orange);fill:none;stroke-width:2;}
.qbtn span{font-size:.8rem;font-weight:800;color:var(--dark)}
/* Inline field errors for the shared AJAX login partial. The partial fills any
   [data-error-for] slot the host provides, so these are this design's own styling for them;
   it also adds .axl-invalid to the failed input, which we reflect on the input's wrapper. */
.ferr{display:none;margin-top:6px;font-size:.8rem;font-weight:700;color:#b91c1c}
.ferr.show{display:block}
.iw:has(input.axl-invalid){border-color:#f87171}
.btn[disabled]{cursor:not-allowed;opacity:.85}
.reglink{text-align:center;font-size:.81rem;color:var(--muted);font-weight:600;margin-top:24px;}
.reglink a{color:var(--orange);font-weight:800;text-decoration:none}
.reglink a:hover{text-decoration:underline}

/* ==== SHORT DESKTOP VIEWPORTS (720p laptops, zoomed browsers) ====
   The base layout now scrolls and everything scales with clamp(), so shortness is no
   longer a failure mode — this tier only tightens rhythm so the form still fits on
   one screen without scrolling, and drops the decorations that need vertical room. */
@media(min-width:1025px) and (max-height:820px){
  .mockup-wrap,.pin{display:none}
  .scene-wrap{height:clamp(120px,22vh,220px)}
  .left-content{padding-bottom:clamp(120px,22vh,220px)}
  .trusted{bottom:18%}
  .shield-badge{width:46px;height:46px;top:18px;right:-18px;border-radius:13px}
  .shield-badge svg{width:22px;height:22px}
  .fhead{margin-bottom:14px}
  .fhead h2{font-size:1.4rem}
  .fhead p{font-size:.82rem}
  .fgrp{margin-bottom:12px}
  .fgrp label{font-size:.8rem;margin-bottom:5px}
  .iw{border-radius:12px}
  .iw input{padding:9px 0;font-size:.98rem}
  .ii{width:44px}
  .extras{margin-bottom:12px}
  .btn{padding:11px 22px;font-size:1rem}
  .btn .barrow{width:28px;height:28px}
  .qa-title{margin:14px 0 6px;font-size:.76rem}
  .qa-subtitle{font-size:.86rem;margin-bottom:8px}
  .qgrid{gap:8px;margin-bottom:10px}
  .qbtn{padding:8px 6px 7px;gap:5px;border-radius:12px}
  .qbtn svg{width:22px;height:22px}
  .qbtn span{font-size:.72rem}
  .reglink{margin-top:12px;font-size:.76rem}
  /* the shared OTP partial's trigger button */
  .otpx-trigger{margin-top:10px;padding:9px 14px;font-size:.86rem}
}

/* Very short (e.g. 1366x720 with browser toolbars): drop the feature cards and the
   trusted badge too, so the hero + form are never the things being squeezed. */
@media(min-width:1025px) and (max-height:700px){
  .features,.trusted{display:none}
  .scene-wrap{height:clamp(100px,18vh,170px)}
  .left-content{padding-bottom:clamp(100px,18vh,170px)}
}

/* ==== MOBILE RESPONSIVE ==== */
/* ==== MOBILE — treated as an app screen, not a web page ====
   The old mobile view was the desktop layout stacked: a marketing hero, then a card floating
   under it, with the page scrolling behind. It read as a website. This makes the sheet fill the
   screen and behave like a native sign-in view. */
@media(max-width:1024px){
  html, body { height:auto !important; overflow-y:auto !important; overflow-x:hidden !important; }

  body{
    /* dvh, not vh: on mobile browsers vh includes the address bar, so a 100vh layout jumps and
       overflows the moment the bar collapses. dvh tracks the *visible* viewport. */
    display:flex !important;
    flex-direction:column;
    min-height:100dvh;
    /* stop the grey flash box on tap that makes web UI feel non-native */
    -webkit-tap-highlight-color:transparent;
  }
  body::before{display:none;}

  .left{flex:0 0 auto;height:auto;overflow:visible;}
  .left-content{
    padding:calc(22px + env(safe-area-inset-top)) 24px 18px;
    min-height:auto;
  }

  /* Compact, centred brand header. */
  .logo{justify-content:center;margin-top:0;}
  .logo svg{width:56px;height:56px}
  .logo-frame{height:58px;justify-content:center;}
  .brand-logo{max-width:min(240px, 60vw);}
  .logo-text{text-align:center}
  .logo-text .tag{display:none;}

  .m-brand{display:block;text-align:center;margin-top:12px;}
  .m-brand-name{
    font-family:'Poppins',sans-serif;font-weight:800;font-size:1.15rem;
    color:var(--dark);letter-spacing:-.2px;line-height:1.3;
  }
  .m-brand-tag{
    margin-top:5px;font-size:.7rem;font-weight:700;color:var(--orange);
    text-transform:uppercase;letter-spacing:.09em;
  }

  /* Hide the marketing hero: it opened with "Welcome Back," — the exact greeting the sign-in
     card repeats immediately below — so the page said "Welcome Back" twice within one screen. */
  .hero{display:none;}
  .features, .scene-wrap, .particles-container, .dots {display:none;}

  /* The sheet. Grows to fill whatever height is left, so it always reaches the bottom of the
     screen instead of ending mid-air with page background showing beneath it. */
  .right{
    flex:1 1 auto;
    width:100%;max-width:none;margin:0;
    align-self:stretch;
    display:flex;flex-direction:column;justify-content:flex-start;
    border:none;
    border-radius:28px 28px 0 0;
    padding:30px 22px calc(32px + env(safe-area-inset-bottom)) 22px !important;
    box-shadow:0 -12px 32px rgba(0,0,0,.06);
    min-height:auto;
    overflow-y:visible; /* the PAGE scrolls on mobile, not the card */
  }
  .shield-badge{display:none;}
  .fhead{margin-bottom:20px}

  /* Native-feeling controls: 16px is the threshold below which iOS Safari auto-zooms the page
     on focus — the single most "this is a website" tell on a mobile login form. */
  .iw{border-radius:14px}
  .iw input{font-size:16px;padding:14px 0;}
  .btn{
    min-height:52px;
    border-radius:16px;      /* rounded rect, like a platform button — not a web pill */
    font-size:1.05rem;
  }
  .btn .barrow{display:none} /* the floating arrow badge is a web flourish */
  .qgrid{grid-template-columns:repeat(2,1fr);}
  .qbtn{min-height:74px;border-radius:14px}
  .otpx-trigger{min-height:50px;border-radius:16px;font-size:.95rem}
}

/* Touch devices: kill hover transforms. On a touchscreen :hover sticks after a tap, so cards
   and buttons stay lifted — which reads as broken rather than interactive. */
@media(hover:none){
  .fc:hover,.btn:hover,.qbtn:hover{transform:none;}
  .btn:active{transform:scale(.985);}
  .qbtn:active{background:rgba(242,106,15,.08);}
}

@media(max-width:480px){
  .left-content{padding:calc(18px + env(safe-area-inset-top)) 20px 14px;}
  .logo-frame{height:52px;}
  .m-brand-name{font-size:1.05rem;}
  .right{padding:26px 20px calc(28px + env(safe-area-inset-bottom)) 20px !important;}
  .fhead h2{font-size:1.5rem}
}
</style>
</head>
<body>
@if(!empty($isPreview))
<div style="position:fixed;top:16px;left:50%;transform:translateX(-50%);z-index:9999;padding:7px 18px;border-radius:999px;background:#fff;border:1px solid var(--orange);color:var(--orange);font-size:12px;font-weight:700;letter-spacing:.08em;box-shadow:0 6px 18px rgba(0,0,0,.12);">DESIGN PREVIEW — System Default</div>
@endif

<!-- ==== LEFT ==== -->
<div class="left">

  <!-- dot grid -->
  <div class="dots" id="dots"></div>

  <!-- particles -->
  <div class="particles-container" id="particles"></div>

  <div class="left-content">
    <!-- logo -->
    {{-- The height was an inline style, which CSS could not responsively override. It is now a
         class so the logo can breathe at a different size on mobile. --}}
    <div class="logo">
      @if($school && $school->logo)
          <div class="logo-frame"><img class="brand-logo" src="{{ \App\Support\Media::url($school->logo) }}" alt="{{ $school->name }}"></div>
      @elseif($__appLogo)
          <div class="logo-frame"><img class="brand-logo" src="{{ $__appLogo }}" alt="{{ $__appName }}"></div>
      @else
          <svg viewBox="0 0 46 46" fill="none" xmlns="http://www.w3.org/2000/svg">
            <circle cx="23" cy="23" r="22" fill="#2d2d2d"/>
            <path d="M23 2 A21 21 0 0 1 44 23 L23 23 Z" fill="var(--orange)"/>
            <path d="M23 23 A21 21 0 0 1 2 23 L23 23 Z" fill="#555"/>
          </svg>
          <div class="logo-text">
            <div class="brand">{{ $school->name ?? $__appName }}</div>
            <div class="tag">
              <svg viewBox="0 0 24 24" style="width:12px;height:12px;fill:currentColor"><path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/></svg>
              {{ $__tagline }}
            </div>
          </div>
      @endif
    </div>

    {{-- Mobile-only brand line. When a logo IMAGE is configured the block above renders the image
         and nothing else — no name, no tagline — so on mobile the logo floated alone above a
         heading that repeated the card's own greeting. This gives the image a proper caption.
         Only rendered in the image case; the no-logo branch already prints the name itself. --}}
    @if(($school && $school->logo) || $__appLogo)
      <div class="m-brand">
        <div class="m-brand-name">{{ $school->name ?? $__appName }}</div>
        <div class="m-brand-tag">{{ $__tagline }}</div>
      </div>
    @endif

    <!-- hero -->
    <div class="hero">
      <h1>Welcome Back,<br><span class="hl">Let's Continue<br>Excellence!</span></h1>
      <p>Manage your institute securely and efficiently with {{ $__appName }} Multi School ERP.</p>
    </div>

    <!-- features -->
    <div class="features">
      <div class="fc">
        <div class="fi"><svg viewBox="0 0 24 24"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg></div>
        <div><div class="ft">Secure &amp; Reliable</div><div class="fs">Enterprise Grade Security</div></div>
      </div>
      <div class="fc">
        <div class="fi"><svg viewBox="0 0 24 24"><path d="M13 2L3 14h9l-1 8 10-12h-9l1-8z"/></svg></div>
        <div><div class="ft">Blazing Fast</div><div class="fs">Real-time Performance</div></div>
      </div>
      <div class="fc">
        <div class="fi"><svg viewBox="0 0 24 24"><path d="M18 10h-1.26A8 8 0 1 0 9 20h9a5 5 0 0 0 0-10z"/></svg></div>
        <div><div class="ft">All-in-One Platform</div><div class="fs">Everything You Need</div></div>
      </div>
      <div class="fc">
        <div class="fi"><svg viewBox="0 0 24 24"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg></div>
        <div><div class="ft">Smart &amp; Scalable</div><div class="fs">Built for the Future</div></div>
      </div>
    </div>
  </div>

  <!-- SCENE -->
  <div class="scene-wrap">
    <!-- School building SVG scene -->
    <svg class="school-scene" viewBox="0 0 900 340" preserveAspectRatio="xMidYMax meet" xmlns="http://www.w3.org/2000/svg">
      <!-- Sky gradient -->
      <defs>
        <linearGradient id="sky" x1="0" y1="0" x2="0" y2="1">
          <stop offset="0%" stop-color="#fde3cc" stop-opacity="0"/>
          <stop offset="100%" stop-color="#f8b07a" stop-opacity=".35"/>
        </linearGradient>
        <linearGradient id="road" x1="0" y1="0" x2="0" y2="1">
          <stop offset="0%" stop-color="#d4a574"/>
          <stop offset="100%" stop-color="#c8956a"/>
        </linearGradient>
        <linearGradient id="grass" x1="0" y1="0" x2="0" y2="1">
          <stop offset="0%" stop-color="#a8d5a2"/>
          <stop offset="100%" stop-color="#7cba74"/>
        </linearGradient>
        <linearGradient id="bldg1" x1="0" y1="0" x2="0" y2="1">
          <stop offset="0%" stop-color="#fce8d2"/>
          <stop offset="100%" stop-color="#f5d0a8"/>
        </linearGradient>
        <linearGradient id="bldg2" x1="0" y1="0" x2="0" y2="1">
          <stop offset="0%" stop-color="#fdf0e4"/>
          <stop offset="100%" stop-color="#f8dfc5"/>
        </linearGradient>
        <linearGradient id="win" x1="0" y1="0" x2="1" y2="1">
          <stop offset="0%" stop-color="#87ceeb"/>
          <stop offset="100%" stop-color="#b0e0ff"/>
        </linearGradient>
      </defs>

      <!-- Background wash -->
      <rect width="900" height="340" fill="url(#sky)"/>

      <!-- Trees (back row) -->
      <g opacity=".7">
        <ellipse cx="60" cy="210" rx="28" ry="38" fill="#5da85a"/>
        <rect x="56" y="240" width="8" height="25" fill="#8b6914"/>
        <ellipse cx="820" cy="200" rx="32" ry="42" fill="#4e9e4b"/>
        <rect x="816" y="234" width="8" height="28" fill="#8b6914"/>
        <ellipse cx="760" cy="215" rx="22" ry="30" fill="#6ab864"/>
        <rect x="756" y="238" width="7" height="20" fill="#8b6914"/>
      </g>

      <!-- Ground -->
      <rect x="0" y="268" width="900" height="72" fill="url(#grass)"/>
      <!-- Path -->
      <path d="M340,340 L400,270 L500,270 L560,340 Z" fill="#d4b483" opacity=".8"/>

      <!-- Main school building (center) -->
      <rect x="240" y="120" width="420" height="152" fill="url(#bldg1)" rx="4"/>
      <!-- Roof ridge line -->
      <rect x="240" y="118" width="420" height="6" fill="#e8a468" rx="3"/>
      <!-- Columns / pillars -->
      <rect x="270" y="150" width="14" height="122" fill="#e8c49a" rx="3"/>
      <rect x="310" y="150" width="14" height="122" fill="#e8c49a" rx="3"/>
      <rect x="576" y="150" width="14" height="122" fill="#e8c49a" rx="3"/>
      <rect x="616" y="150" width="14" height="122" fill="#e8c49a" rx="3"/>
      <!-- Central entrance arch -->
      <path d="M400,272 L400,195 Q450,160 500,195 L500,272 Z" fill="#c8894a"/>
      <path d="M410,272 L410,200 Q450,170 490,200 L490,272 Z" fill="#1a1a2e" opacity=".5"/>
      <!-- Door frame -->
      <rect x="428" y="220" width="44" height="52" fill="#1a1a2e" opacity=".7" rx="2"/>
      <!-- Windows - main building -->
      <g fill="url(#win)" stroke="#c8894a" stroke-width="1.5">
        <rect x="265" y="160" width="30" height="28" rx="2"/>
        <rect x="315" y="160" width="30" height="28" rx="2"/>
        <rect x="555" y="160" width="30" height="28" rx="2"/>
        <rect x="605" y="160" width="30" height="28" rx="2"/>
        <rect x="360" y="165" width="28" height="26" rx="2"/>
        <rect x="512" y="165" width="28" height="26" rx="2"/>
        <!-- Upper floor windows -->
        <rect x="265" y="210" width="30" height="26" rx="2"/>
        <rect x="315" y="210" width="30" height="26" rx="2"/>
        <rect x="555" y="210" width="30" height="26" rx="2"/>
        <rect x="605" y="210" width="30" height="26" rx="2"/>
      </g>
      <!-- Window cross bars -->
      <line x1="280" y1="160" x2="280" y2="188" stroke="#c8894a" stroke-width="1"/>
      <line x1="265" y1="174" x2="295" y2="174" stroke="#c8894a" stroke-width="1"/>
      <line x1="330" y1="160" x2="330" y2="188" stroke="#c8894a" stroke-width="1"/>
      <line x1="315" y1="174" x2="345" y2="174" stroke="#c8894a" stroke-width="1"/>

      <!-- School sign board -->
      <rect x="375" y="126" width="150" height="28" fill="var(--orange)" rx="4"/>
      <text x="450" y="145" text-anchor="middle" font-family="Poppins,sans-serif" font-size="11" font-weight="700" fill="white">{{ mb_strtoupper($__appName) }}</text>

      <!-- Left wing -->
      <rect x="130" y="155" width="115" height="115" fill="url(#bldg2)" rx="3"/>
      <rect x="130" y="153" width="115" height="5" fill="#e8a468" rx="2"/>
      <g fill="url(#win)" stroke="#c8894a" stroke-width="1.2">
        <rect x="148" y="168" width="25" height="22" rx="2"/>
        <rect x="185" y="168" width="25" height="22" rx="2"/>
        <rect x="148" y="205" width="25" height="22" rx="2"/>
        <rect x="185" y="205" width="25" height="22" rx="2"/>
      </g>
      <!-- Left wing door -->
      <rect x="195" y="235" width="28" height="35" fill="#1a1a2e" opacity=".6" rx="2"/>

      <!-- Right wing -->
      <rect x="655" y="155" width="115" height="115" fill="url(#bldg2)" rx="3"/>
      <rect x="655" y="153" width="115" height="5" fill="#e8a468" rx="2"/>
      <g fill="url(#win)" stroke="#c8894a" stroke-width="1.2">
        <rect x="673" y="168" width="25" height="22" rx="2"/>
        <rect x="710" y="168" width="25" height="22" rx="2"/>
        <rect x="673" y="205" width="25" height="22" rx="2"/>
        <rect x="710" y="205" width="25" height="22" rx="2"/>
      </g>
      <rect x="677" y="235" width="28" height="35" fill="#1a1a2e" opacity=".6" rx="2"/>

      <!-- Flag pole -->
      <line x1="450" y1="60" x2="450" y2="120" stroke="#aaa" stroke-width="2.5"/>
      <path d="M450,62 L480,72 L450,82 Z" fill="var(--orange)"/>

      <!-- Front trees / bushes -->
      <ellipse cx="200" cy="270" rx="18" ry="22" fill="#4e9e4b"/>
      <rect x="197" y="285" width="6" height="14" fill="#7b5e14"/>
      <ellipse cx="700" cy="270" rx="18" ry="22" fill="#5da85a"/>
      <rect x="697" y="285" width="6" height="14" fill="#7b5e14"/>
      <ellipse cx="155" cy="272" rx="13" ry="16" fill="#6ab864"/>
      <ellipse cx="738" cy="273" rx="13" ry="16" fill="#4e9e4b"/>

      <!-- Bushes front -->
      <ellipse cx="390" cy="275" rx="20" ry="12" fill="#5da85a"/>
      <ellipse cx="510" cy="275" rx="20" ry="12" fill="#5da85a"/>
      <ellipse cx="340" cy="275" rx="12" ry="8" fill="#4e9e4b"/>
      <ellipse cx="560" cy="275" rx="12" ry="8" fill="#4e9e4b"/>

      <!-- Curved wave overlay -->
      <path d="M0,295 C120,275 240,310 360,292 C480,274 620,308 900,290 L900,340 L0,340 Z" fill="rgba(242,106,15,.18)"/>
      <path d="M0,310 C180,295 350,320 530,305 C680,293 800,318 900,306 L900,340 L0,340 Z" fill="rgba(242,106,15,.12)"/>

      <!-- Kids walking silhouettes -->
      <!-- kid 1 -->
      <g transform="translate(430,253)">
        <circle cx="0" cy="-38" r="7" fill="#5c3d1e"/>
        <rect x="-5" y="-31" width="10" height="18" fill="#3b82f6" rx="3"/>
        <rect x="-8" y="-13" width="5" height="14" fill="#1e40af" rx="2"/>
        <rect x="3" y="-13" width="5" height="14" fill="#1e40af" rx="2"/>
        <!-- backpack -->
        <rect x="4" y="-28" width="7" height="12" fill="#ef4444" rx="2"/>
      </g>
      <!-- kid 2 -->
      <g transform="translate(455,252)">
        <circle cx="0" cy="-40" r="7" fill="#c68642"/>
        <rect x="-5" y="-33" width="10" height="18" fill="#ec4899" rx="3"/>
        <rect x="-8" y="-15" width="5" height="13" fill="#9d174d" rx="2"/>
        <rect x="3" y="-15" width="5" height="13" fill="#9d174d" rx="2"/>
        <!-- backpack -->
        <rect x="4" y="-30" width="7" height="11" fill="#6366f1" rx="2"/>
      </g>
      <!-- kid 3 -->
      <g transform="translate(478,254)">
        <circle cx="0" cy="-38" r="7" fill="#8b5a2b"/>
        <rect x="-5" y="-31" width="10" height="18" fill="#f59e0b" rx="3"/>
        <rect x="-8" y="-13" width="5" height="14" fill="#b45309" rx="2"/>
        <rect x="3" y="-13" width="5" height="14" fill="#b45309" rx="2"/>
        <!-- backpack -->
        <rect x="4" y="-28" width="7" height="12" fill="var(--orange)" rx="2"/>
      </g>
    </svg>

    <!-- dashboard mockup -->
    <div class="mockup-wrap">
      <div class="screen screen-lg">
        <div class="sbar"><span class="sdot"></span><span class="sdot"></span><span class="sdot"></span></div>
        <div class="sbody">
          <div class="sline" style="width:75%"></div>
          <div class="sline ac"></div>
          <div class="chart">
            <div class="b or" style="height:100%"></div>
            <div class="b gr" style="height:62%"></div>
            <div class="b li" style="height:80%"></div>
            <div class="b gr" style="height:48%"></div>
            <div class="b or" style="height:88%"></div>
            <div class="b gr" style="height:70%"></div>
            <div class="b li" style="height:55%"></div>
            <div class="b or" style="height:92%"></div>
          </div>
          <div class="sline" style="width:50%;margin-top:2px"></div>
        </div>
      </div>
      <div class="screen screen-sm">
        <div class="sbar"><span class="sdot"></span><span class="sdot"></span></div>
        <div class="sbody">
          <div class="sline" style="width:70%"></div>
          <div class="sline ac" style="width:50%"></div>
          <div class="sline" style="width:85%;margin-top:2px"></div>
          <div class="sline ac" style="width:40%;margin-top:2px"></div>
        </div>
      </div>
    </div>

    <!-- trusted badge -->
    <div class="trusted">
      <div class="t-shield"><svg viewBox="0 0 24 24"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg></div>
      <div class="avs">
        <div class="av">A</div>
        <div class="av" style="background:linear-gradient(135deg,#7c3aed,#a78bfa)">B</div>
        <div class="av" style="background:linear-gradient(135deg,#0ea5e9,#38bdf8)">C</div>
        <div class="av" style="background:linear-gradient(135deg,#16a34a,#4ade80)">D</div>
        <div class="av" style="background:linear-gradient(135deg,#e11d48,#fb7185)">E</div>
        <div class="av more">+24</div>
      </div>
      <div class="t-label">Trusted by 1000+ Schools</div>
    </div>

    <!-- pin -->
    <div class="pin">
      <svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
        <path d="M12 2C8.13 2 5 5.13 5 9c0 5.25 7 13 7 13s7-7.75 7-13c0-3.87-3.13-7-7-7z" fill="var(--orange)"/>
        <circle cx="12" cy="9" r="2.5" fill="white"/>
      </svg>
    </div>
  </div>

</div><!-- /left -->

<!-- â”€â”€  RIGHT â”€â”€  -->
<div class="right">
  <div class="shield-badge">
    <svg viewBox="0 0 24 24"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
  </div>

  <div class="fhead">
    <h2>Welcome Back 👋</h2>
    <p>Sign in to access your dashboard</p>
  </div>

  @php
      // OTP errors are rendered inline inside the OTP modal — don't also repeat them in
      // this banner above the password form, where they'd read as a password failure.
      $__loginError = session('error')
          ?? collect(['email', 'password'])->map(fn ($f) => $errors->first($f))->filter()->first();
  @endphp
  @if ($__loginError)
      <div style="background: #fef2f2; border: 1px solid #f87171; color: #b91c1c; padding: 12px; border-radius: 12px; margin-bottom: 16px; font-size: 0.85rem; font-weight: 700;">
          {{ $__loginError }}
      </div>
  @endif
  @if (session('success'))
      <div style="background: #f0fdf4; border: 1px solid #4ade80; color: #15803d; padding: 12px; border-radius: 12px; margin-bottom: 16px; font-size: 0.85rem; font-weight: 700;">
          {{ session('success') }}
      </div>
  @endif

  <form method="POST" action="{{ route('login') }}" id="loginForm" data-ajax-login>
    @csrf

    <div class="fgrp">
      <label for="email">Email or Admission ID</label>
      <div class="iw">
        <div class="ii"><svg viewBox="0 0 24 24"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg></div>
        <input type="text" name="email" id="email" value="{{ old('email') }}" required autofocus placeholder="Enter email or admission ID"/>
      </div>
      <p class="ferr" data-error-for="email"></p>
    </div>

    <div class="fgrp">
      <label for="password">Master Password
        @if (Route::has('password.request'))
            <a href="{{ route('password.request') }}" class="flink" style="float:right">Forgot Password?</a>
        @endif
      </label>
      <div class="iw">
        <div class="ii"><svg viewBox="0 0 24 24"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg></div>
        <input type="password" name="password" id="password" required placeholder="Enter your password"/>
        <div class="isuf"><svg id="eye" onclick="togglePwd()" viewBox="0 0 24 24"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg></div>
      </div>
      <p class="ferr" data-error-for="password"></p>
    </div>

    <div class="extras">
      <label class="cbwrap">
        <input type="checkbox" name="remember" id="remember_me"/>
        <div class="cbox"><svg viewBox="0 0 12 12"><polyline points="2,6 5,9 10,3"/></svg></div>
        <span class="cblabel">Keep me signed in</span>
      </label>
    </div>

    <button type="submit" class="btn" id="loginBtn">
      Sign In to Dashboard
      <div class="barrow"><svg viewBox="0 0 24 24"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg></div>
    </button>
  </form>

  @if(!empty($otpLoginEnabled))
    <div style="--otpx-accent-override: var(--orange); --otpx-border: #e5e7eb;">
      @include('auth.partials.otp-login')
    </div>
  @endif

  @if(config('app.demo_mode'))
  <div class="qa-title">OR</div>
  <div class="qa-subtitle">Quick Access</div>

  <div class="qgrid">
    {{-- "Super Admin" reads as just another admin next to School/Branch Admin,
         and demo visitors are often non-technical — "Platform Owner" says who
         actually owns the SaaS without jargon. Label only: the demo role key and
         the user_type behind it are unchanged. --}}
    <a href="{{ route('demo.login.role', 'superadmin') }}" class="qbtn" style="text-decoration:none"
       title="Owns the whole platform — every school, billing, and system settings">
      <svg viewBox="0 0 24 24"><path d="M12 2l8 4v6c0 5-3.4 8.6-8 10-4.6-1.4-8-5-8-10V6z"/><path d="M9 12l2 2 4-4"/></svg>
      <span>Platform Owner</span>
    </a>
    <a href="{{ route('demo.login.role', 'branchadmin') }}" class="qbtn" style="text-decoration:none"
       title="Runs a group of schools — one login across several branches">
      <svg viewBox="0 0 24 24"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="8.5" y="14" width="7" height="7" rx="1"/><path d="M6.5 10v2h11v-2M12 12v2"/></svg>
      <span>Branch Admin</span>
    </a>
    <a href="{{ route('demo.login.role', 'schooladmin') }}" class="qbtn" style="text-decoration:none"
       title="Runs one school — staff, students, fees and settings">
      <svg viewBox="0 0 24 24"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
      <span>School Admin</span>
    </a>
    <a href="{{ route('demo.login.role', 'teacher') }}" class="qbtn" style="text-decoration:none"
       title="Classes, attendance, homework, marks and lesson plans">
      <svg viewBox="0 0 24 24"><path d="M22 10v6M2 10l10-5 10 5-10 5z"/><path d="M6 12v5c3 3 9 3 12 0v-5"/></svg>
      <span>Teacher</span>
    </a>
    <a href="{{ route('demo.login.role', 'accountant') }}" class="qbtn" style="text-decoration:none"
       title="Fee collection, receipts, dues and financial reports">
      <svg viewBox="0 0 24 24"><rect x="2" y="3" width="20" height="14" rx="2"/><line x1="8" y1="21" x2="16" y2="21"/><line x1="12" y1="17" x2="12" y2="21"/></svg>
      <span>Accountant</span>
    </a>
    {{-- Student and Parent share one portal, so they share one button and land
         on the parent account. --}}
    <a href="{{ route('demo.login.role', 'parent') }}" class="qbtn" style="text-decoration:none"
       title="Family portal — attendance, results, fees and notices">
      <svg viewBox="0 0 24 24"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
      <span>Student / Parent</span>
    </a>
  </div>
  @endif

  <div class="reglink">New to {{ $__appName }}? <a href="{{ route('register') }}">Create your school account →</a></div>
</div>

<script>
// dot grid
(function(){
  const g=document.getElementById('dots');
  for(let i=0;i<30;i++){const s=document.createElement('span');g.appendChild(s)}
})();

// particles — skipped entirely for users who asked for reduced motion, and thinned out on
// small/low-core devices where 35 continuously-animating nodes are the main source of jank.
(function(){
  const pc = document.getElementById('particles');
  if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;

  const lowPower = (navigator.hardwareConcurrency || 4) <= 4 || window.innerWidth < 1024;
  const count = lowPower ? 12 : 24;

  const colors = ['#f26a0f', '#16a34a', '#3b82f6', '#ec4899', '#8b5cf6'];
  const shapes = ['circle', 'square', 'cross'];
  for(let i=0; i<count; i++) {
    const p = document.createElement('div');
    const size = Math.random() * 10 + 6;
    const color = colors[Math.floor(Math.random() * colors.length)];
    const shape = shapes[Math.floor(Math.random() * shapes.length)];
    
    p.className = 'particle ' + shape;
    if(shape !== 'cross') p.style.backgroundColor = color;
    else p.style.color = color;
    
    p.style.width = size + 'px';
    p.style.height = size + 'px';
    p.style.left = Math.random() * 100 + '%';
    p.style.top = Math.random() * 100 + '%';
    
    const duration = Math.random() * 20 + 15;
    const delay = Math.random() * 15;
    p.style.animationDuration = duration + 's';
    p.style.animationDelay = '-' + delay + 's';
    
    pc.appendChild(p);
  }
})();

function togglePwd(){
  const i=document.getElementById('password');
  i.type=i.type==='password'?'text':'password';
}

</script>

{{-- Shared AJAX submit — see auth/partials/ajax-login.blade.php. This view used to carry its own
     copy of the logic; it now uses the same partial as the four login variants, so all five
     designs behave identically on a failed login. --}}
@include('auth.partials.ajax-login')
</body>
</html>
