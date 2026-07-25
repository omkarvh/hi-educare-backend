@php
    /**
     * Campus Pro — a restrained, institutional login screen.
     *
     * BRANDING SOURCE — read this before changing it.
     * This page is part of the WEBSITE, so it reads the WEB branding settings:
     *   app_logo            → Settings ▸ General ▸ Site Logo
     *   app_name            → Settings ▸ General ▸ Site Name
     *   front_primary_color → Settings ▸ Appearance ▸ Primary Brand Color
     *
     * It must NOT use BrandingService. That service resolves `brand_app_logo` / `brand_primary`,
     * which are the *mobile app* branding settings (Settings ▸ App Branding) — a different logo
     * (the app icon) and a different palette, intended for the Flutter apps. Wiring the login page
     * to it rendered the app icon in the platform's app colour instead of the site logo in the
     * site's brand colour.
     *
     * Per-school overrides still apply: a school's own logo and name win over the platform's.
     *
     * The shades below are derived from the one configured primary, so the whole page recolours
     * from a single setting — no second colour to keep in sync.
     */
    $school = config('app.current_school');

    $settings = \App\Models\Setting::whereIn('key', [
        'app_name', 'app_logo', 'front_primary_color', 'tagline', 'favicon',
    ])->pluck('value', 'key');

    // pluck() omits keys that have no row, so every read must be null-coalesced — not just
    // `?:`, which still raises "Undefined array key" on a setting that was never saved.
    $appName   = ($settings['app_name'] ?? '') ?: 'School ERP';
    $brandName = $school->name ?? $appName;

    $brandLogo = ($school && $school->logo)
        ? \App\Support\Media::url($school->logo)
        : (!empty($settings['app_logo']) ? \App\Support\Media::url($settings['app_logo']) : null);

    // Derive the palette from the single configured brand colour.
    $primary = (string) ($settings['front_primary_color'] ?? '');
    if (!preg_match('/^#[0-9a-fA-F]{6}$/', (string) $primary)) {
        $primary = '#f26a0f'; // platform default
    }

    [$pr, $pg, $pb] = sscanf($primary, '#%02x%02x%02x');

    $shift = function (int $r, int $g, int $b, float $amt) {
        // amt > 0 lightens toward white, amt < 0 darkens toward black.
        $t = $amt > 0 ? 255 : 0;
        $a = abs($amt);
        return sprintf('#%02x%02x%02x',
            (int) round($r + ($t - $r) * $a),
            (int) round($g + ($t - $g) * $a),
            (int) round($b + ($t - $b) * $a),
        );
    };

    $primaryDark  = $shift($pr, $pg, $pb, -0.42); // deep end of the panel gradient
    $primaryMid   = $shift($pr, $pg, $pb, -0.14);
    $primaryLight = $shift($pr, $pg, $pb, 0.14);

    // Contrast-pick the text colour that sits ON the coloured panel, so a pale brand colour
    // (yellow, mint) still gets readable dark text instead of unreadable white.
    $luminance = (0.299 * $pr + 0.587 * $pg + 0.114 * $pb) / 255;
    $onPrimary = $luminance > 0.62 ? '#111827' : '#ffffff';

    $tagline = ($settings['tagline'] ?? '') ?: 'Excellence in Education';
    $favicon = $settings['favicon'] ?? null;
    $year    = date('Y');
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="csrf-token" content="{{ csrf_token() }}">
<meta name="theme-color" content="{{ $primaryDark }}">
<title>{{ $brandName }} — Sign In</title>
<link rel="icon" href="{{ $favicon ? \App\Support\Media::url($favicon) : asset('favicon.ico') }}">

{{-- Non-render-blocking font load: downloads at print priority, promoted on arrival. --}}
<link rel="preconnect" href="https://fonts.bunny.net">
<link href="https://fonts.bunny.net/css?family=inter:400,500,600,700,800&display=swap" rel="stylesheet" media="print" onload="this.media='all'">
<noscript><link href="https://fonts.bunny.net/css?family=inter:400,500,600,700,800&display=swap" rel="stylesheet"></noscript>

<style>
:root{
  --pri:{{ $primary }};
  --pri-mid:{{ $primaryMid }};
  --pri-dark:{{ $primaryDark }};
  --pri-light:{{ $primaryLight }};
  --on-pri:{{ $onPrimary }};
  --ink:#111827;
  --muted:#6b7280;
  --line:#e5e7eb;
  --bg:#ffffff;
  --danger:#dc2626;
}
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
html,body{min-height:100%}
body{
  font-family:'Inter',system-ui,-apple-system,'Segoe UI',sans-serif;
  color:var(--ink);
  background:var(--bg);
  display:flex;
  min-height:100dvh;
  -webkit-font-smoothing:antialiased;
  -webkit-tap-highlight-color:transparent;
}

/* ─────────── LEFT: institutional panel ─────────── */
.cp-brand{
  flex:0 0 44%;
  position:relative;
  overflow:hidden;
  display:flex;flex-direction:column;
  justify-content:space-between;
  padding:56px 56px 44px;
  background:linear-gradient(155deg,var(--pri-dark) 0%,var(--pri-mid) 55%,var(--pri) 100%);
  color:var(--on-pri);
}
/* restrained geometry — no floating confetti; this should read serious */
.cp-brand::before{
  content:'';position:absolute;inset:0;
  background-image:
    radial-gradient(circle at 1px 1px, currentColor 1px, transparent 0);
  background-size:26px 26px;
  opacity:.10;
  pointer-events:none;
}
.cp-brand::after{
  content:'';position:absolute;
  right:-18%;bottom:-28%;
  width:70%;aspect-ratio:1;
  border-radius:50%;
  background:rgba(255,255,255,.06);
  pointer-events:none;
}
.cp-brand-top{position:relative;z-index:1;display:flex;align-items:center;gap:14px}
.cp-logo-frame{
  height:52px;display:flex;align-items:center;justify-content:center;flex-shrink:0;
  background:rgba(255,255,255,.14);
  border:1px solid rgba(255,255,255,.18);
  border-radius:12px;padding:8px 12px;
}
/* Auto-fit ANY uploaded logo: constrain both axes, contain, never upscale, never distort. */
.cp-logo{max-height:100%;max-width:190px;width:auto;height:auto;object-fit:contain;display:block}
.cp-logo-fallback{
  width:44px;height:44px;border-radius:11px;flex-shrink:0;
  display:flex;align-items:center;justify-content:center;
  background:rgba(255,255,255,.16);
  font-weight:800;font-size:20px;
}
.cp-wordmark{font-weight:700;font-size:1.02rem;letter-spacing:-.01em;line-height:1.25}

.cp-brand-mid{position:relative;z-index:1;max-width:460px}
.cp-brand-mid h1{
  font-size:2.6rem;font-weight:800;line-height:1.15;letter-spacing:-.03em;
}
.cp-brand-mid p{
  margin-top:18px;font-size:1.02rem;line-height:1.65;opacity:.86;font-weight:400;
}
.cp-points{margin-top:34px;display:flex;flex-direction:column;gap:14px}
.cp-point{display:flex;align-items:center;gap:12px;font-size:.94rem;font-weight:500;opacity:.94}
.cp-point svg{
  width:20px;height:20px;flex-shrink:0;
  fill:none;stroke:currentColor;stroke-width:2;stroke-linecap:round;stroke-linejoin:round;
}
.cp-brand-foot{position:relative;z-index:1;font-size:.78rem;opacity:.62;letter-spacing:.02em}

/* ─────────── RIGHT: the form ─────────── */
.cp-form{
  flex:1;
  display:flex;align-items:center;justify-content:center;
  padding:48px 40px;
  overflow-y:auto;
}
.cp-inner{width:100%;max-width:404px}

.cp-head{margin-bottom:30px}
.cp-head h2{font-size:1.72rem;font-weight:800;letter-spacing:-.025em}
.cp-head p{margin-top:7px;font-size:.94rem;color:var(--muted)}

.cp-alert{
  margin-bottom:20px;padding:12px 14px;border-radius:10px;
  background:#fef2f2;border:1px solid #fecaca;color:#b91c1c;
  font-size:.86rem;font-weight:600;
}
.cp-alert.ok{background:#f0fdf4;border-color:#bbf7d0;color:#15803d}

.cp-field{margin-bottom:18px}
.cp-label{
  display:flex;justify-content:space-between;align-items:baseline;
  font-size:.82rem;font-weight:600;color:var(--ink);margin-bottom:8px;
}
.cp-label a{font-size:.8rem;font-weight:600;color:var(--pri);text-decoration:none}
.cp-label a:hover{text-decoration:underline}
.cp-inputwrap{position:relative;display:flex;align-items:center}
.cp-inputwrap input{
  width:100%;
  padding:13px 15px;
  font:inherit;font-size:.98rem;
  color:var(--ink);
  background:#fff;
  border:1.5px solid var(--line);
  border-radius:11px;
  outline:none;
  transition:border-color .16s, box-shadow .16s;
}
.cp-inputwrap input::placeholder{color:#9ca3af}
.cp-inputwrap input:focus{
  border-color:var(--pri);
  box-shadow:0 0 0 3.5px color-mix(in srgb, var(--pri) 16%, transparent);
}
.cp-inputwrap input.axl-invalid{border-color:var(--danger)}
.cp-eye{
  position:absolute;right:12px;
  width:20px;height:20px;cursor:pointer;color:var(--muted);
  fill:none;stroke:currentColor;stroke-width:2;stroke-linecap:round;stroke-linejoin:round;
}
.cp-eye:hover{color:var(--pri)}

.cp-remember{display:flex;align-items:center;gap:9px;margin:6px 0 22px;cursor:pointer}
.cp-remember input{width:16px;height:16px;accent-color:var(--pri);cursor:pointer}
.cp-remember span{font-size:.88rem;color:var(--muted);font-weight:500}

.cp-submit{
  width:100%;min-height:50px;
  border:none;border-radius:11px;
  background:var(--pri);color:var(--on-pri);
  font:inherit;font-size:1rem;font-weight:700;
  cursor:pointer;
  transition:filter .16s, transform .08s;
}
.cp-submit:hover{filter:brightness(1.07)}
.cp-submit:active{transform:scale(.99)}
.cp-submit[disabled]{opacity:.65;cursor:not-allowed}

.cp-reg{margin-top:26px;text-align:center;font-size:.86rem;color:var(--muted)}
.cp-reg a{color:var(--pri);font-weight:700;text-decoration:none}
.cp-reg a:hover{text-decoration:underline}

/* demo quick access */
.cp-or{
  display:flex;align-items:center;gap:14px;
  margin:26px 0 16px;
  font-size:.72rem;font-weight:700;color:var(--muted);
  text-transform:uppercase;letter-spacing:.1em;
}
.cp-or::before,.cp-or::after{content:'';flex:1;height:1px;background:var(--line)}
.cp-demo{display:grid;grid-template-columns:repeat(3,1fr);gap:9px}
.cp-demo a{
  display:flex;flex-direction:column;align-items:center;gap:6px;
  padding:12px 6px;
  border:1px solid var(--line);border-radius:11px;
  text-decoration:none;color:var(--ink);
  font-size:.74rem;font-weight:600;
  transition:border-color .16s, background .16s;
}
.cp-demo a:hover{border-color:var(--pri);background:color-mix(in srgb, var(--pri) 5%, transparent)}
.cp-demo svg{width:20px;height:20px;stroke:var(--pri);fill:none;stroke-width:2;stroke-linecap:round;stroke-linejoin:round}

.cp-preview{
  position:fixed;top:16px;left:50%;transform:translateX(-50%);z-index:99;
  padding:7px 18px;border-radius:999px;
  background:#fff;border:1px solid var(--pri);color:var(--pri);
  font-size:11.5px;font-weight:700;letter-spacing:.08em;
  box-shadow:0 6px 18px rgba(0,0,0,.1);
}

/* ─────────── MOBILE: an app screen, not a stacked page ─────────── */
@media(max-width:900px){
  body{flex-direction:column;min-height:100dvh}

  .cp-brand{
    flex:0 0 auto;
    padding:calc(26px + env(safe-area-inset-top)) 24px 30px;
    align-items:center;text-align:center;
    border-radius:0 0 26px 26px;
    gap:16px;
  }
  .cp-brand::after{display:none}
  .cp-brand-top{flex-direction:column;gap:12px}
  .cp-logo-frame{height:56px}
  .cp-logo{max-width:min(230px,58vw)}
  .cp-brand-mid{max-width:none}
  /* The headline and trust points are desktop marketing. On a phone the user came to sign in —
     the form is the screen, not a scroll target below a pitch. */
  .cp-brand-mid h1,.cp-brand-mid p,.cp-points,.cp-brand-foot{display:none}

  .cp-form{
    flex:1 1 auto;
    align-items:flex-start;
    padding:30px 22px calc(30px + env(safe-area-inset-bottom));
    overflow-y:visible;
  }
  .cp-inner{max-width:440px;margin:0 auto}
  .cp-head{text-align:center;margin-bottom:24px}

  /* 16px is the threshold below which iOS Safari zooms the whole page on focus — the single
     biggest "this is a website" tell on a mobile sign-in form. */
  .cp-inputwrap input{font-size:16px;padding:14px 15px;border-radius:12px}
  .cp-submit{min-height:52px;border-radius:13px;font-size:1.03rem}
  .cp-demo{grid-template-columns:repeat(2,1fr)}
}
@media(max-width:420px){
  .cp-brand{padding:calc(20px + env(safe-area-inset-top)) 20px 24px;border-radius:0 0 22px 22px}
  .cp-form{padding:26px 18px calc(26px + env(safe-area-inset-bottom))}
  .cp-head h2{font-size:1.5rem}
}

/* On touch devices :hover sticks after a tap, leaving buttons looking stuck-on. */
@media(hover:none){
  .cp-submit:hover,.cp-demo a:hover{filter:none}
  .cp-submit:active{transform:scale(.985)}
}
</style>
</head>
<body>

@if(!empty($isPreview))
  <div class="cp-preview">DESIGN PREVIEW — CAMPUS PRO</div>
@endif

<!-- ══ LEFT: institution ══ -->
<aside class="cp-brand">
  <div class="cp-brand-top">
    @if($brandLogo)
      <div class="cp-logo-frame">
        <img class="cp-logo" src="{{ $brandLogo }}" alt="{{ $brandName }}">
      </div>
    @else
      <div class="cp-logo-fallback">{{ mb_strtoupper(mb_substr($brandName, 0, 1)) }}</div>
    @endif
    <div class="cp-wordmark">{{ $brandName }}</div>
  </div>

  <div class="cp-brand-mid">
    <h1>The campus,<br>in one place.</h1>
    <p>Admissions, attendance, examinations, fees and reporting — managed from a single secure portal for staff, students and parents.</p>

    <div class="cp-points">
      <div class="cp-point">
        <svg viewBox="0 0 24 24"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><polyline points="9 12 11 14 15 10"/></svg>
        <span>Role-based access &amp; full audit trail</span>
      </div>
      <div class="cp-point">
        <svg viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
        <span>Attendance, exams &amp; timetables</span>
      </div>
      <div class="cp-point">
        <svg viewBox="0 0 24 24"><path d="M12 1v22"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg>
        <span>Fee collection &amp; financial reporting</span>
      </div>
    </div>
  </div>

  <div class="cp-brand-foot">{{ $tagline }} &middot; &copy; {{ $year }} {{ $brandName }}</div>
</aside>

<!-- ══ RIGHT: sign in ══ -->
<main class="cp-form">
  <div class="cp-inner">

    <div class="cp-head">
      <h2>Sign in</h2>
      <p>Use your institutional credentials to continue.</p>
    </div>

    @php
      // OTP errors render inside the OTP panel; don't duplicate them in this banner.
      $__err = session('error') ?? collect(['email','password'])->map(fn($f) => $errors->first($f))->filter()->first();
    @endphp
    @if($__err)
      <div class="cp-alert">{{ $__err }}</div>
    @endif
    @if(session('status'))
      <div class="cp-alert ok">{{ session('status') }}</div>
    @endif

    <form method="POST" action="{{ route('login') }}" data-ajax-login>
      @csrf

      <div class="cp-field">
        <label class="cp-label" for="email">Email or Admission ID</label>
        <div class="cp-inputwrap">
          <input id="email" type="text" name="email" value="{{ old('email') }}"
                 required autofocus autocomplete="username"
                 placeholder="name@institution.edu">
        </div>
        <p class="axl-error" data-error-for="email" style="display:none"></p>
      </div>

      <div class="cp-field">
        <label class="cp-label" for="password">
          <span>Password</span>
          @if(Route::has('password.request'))
            <a href="{{ route('password.request') }}">Forgot?</a>
          @endif
        </label>
        <div class="cp-inputwrap">
          <input id="password" type="password" name="password" required
                 autocomplete="current-password" placeholder="Enter your password">
          <svg class="cp-eye" onclick="cpTogglePwd()" viewBox="0 0 24 24">
            <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/>
          </svg>
        </div>
        <p class="axl-error" data-error-for="password" style="display:none"></p>
      </div>

      <label class="cp-remember">
        <input type="checkbox" name="remember">
        <span>Keep me signed in</span>
      </label>

      <button type="submit" class="cp-submit">Sign In</button>
    </form>

    @if(!empty($otpLoginEnabled))
      <div style="--otpx-accent-override:var(--pri); --otpx-border:var(--line); --otpx-radius:11px;">
        @include('auth.partials.otp-login')
      </div>
    @endif

    @if(config('app.demo_mode'))
      <div class="cp-or">Demo Access</div>
      <div class="cp-demo">
        <a href="{{ route('demo.login.role','superadmin') }}">
          <svg viewBox="0 0 24 24"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/></svg>
          Super Admin
        </a>
        <a href="{{ route('demo.login.role','schooladmin') }}">
          <svg viewBox="0 0 24 24"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
          School Admin
        </a>
        <a href="{{ route('demo.login.role','teacher') }}">
          <svg viewBox="0 0 24 24"><path d="M22 10v6M2 10l10-5 10 5-10 5z"/><path d="M6 12v5c3 3 9 3 12 0v-5"/></svg>
          Teacher
        </a>
        <a href="{{ route('demo.login.role','accountant') }}">
          <svg viewBox="0 0 24 24"><rect x="2" y="3" width="20" height="14" rx="2"/><line x1="8" y1="21" x2="16" y2="21"/><line x1="12" y1="17" x2="12" y2="21"/></svg>
          Accountant
        </a>
        <a href="{{ route('demo.login.role','student') }}">
          <svg viewBox="0 0 24 24"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
          Student
        </a>
        <a href="{{ route('demo.login.role','parent') }}">
          <svg viewBox="0 0 24 24"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/></svg>
          Parent
        </a>
      </div>
    @endif

    <div class="cp-reg">
      New to {{ $appName }}? <a href="{{ route('register') }}">Create your school account &rarr;</a>
    </div>

  </div>
</main>

<script>
function cpTogglePwd(){
  var i = document.getElementById('password');
  i.type = i.type === 'password' ? 'text' : 'password';
}
</script>

@include('auth.partials.ajax-login')
</body>
</html>
