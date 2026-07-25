<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ config('app.current_school')->name ?? config('settings.app_name', 'School ERP') }} - Login</title>

    {{-- Dynamic font loading --}}
    @php
        $cc = $customConfig ?? [];
        $defaults = [
            'layout'            => 'centered',
            'bg_type'           => 'gradient',
            'bg_color'          => '#1A365D',
            'bg_gradient_from'  => '#0f172a',
            'bg_gradient_to'    => '#1e3a5f',
            'bg_gradient_angle' => 135,
            'panel_bg'          => '#ffffff',
            'panel_opacity'     => 100,
            'panel_blur'        => 0,
            'accent_color'      => '#6366f1',
            'text_color'        => '#1f2937',
            'heading_text'      => 'Welcome Back',
            'subheading_text'   => 'Sign in to your account',
            'font'              => 'Inter',
            'button_radius'     => 'rounded-xl',
            'show_footer'       => true,
            'footer_text'       => '© ' . date('Y') . ' Your Institution',
            'bg_image'          => null,
        ];
        $c = array_merge($defaults, $cc);

        $fontMap = [
            'Inter'             => 'Inter:wght@300;400;500;600;700',
            'Lexend'            => 'Lexend:wght@300;400;500;600;700',
            'Poppins'           => 'Poppins:wght@300;400;500;600;700',
            'Outfit'            => 'Outfit:wght@300;400;500;600;700',
            'Plus Jakarta Sans' => 'Plus+Jakarta+Sans:wght@300;400;500;600;700',
        ];
        $fontQuery = $fontMap[$c['font']] ?? $fontMap['Inter'];

        // Determine if the design is "dark" (low-luminance background).
        $isDark = false;
        $bgHex = $c['bg_type'] === 'gradient' ? $c['bg_gradient_from'] : $c['bg_color'];
        if (preg_match('/^#([0-9A-Fa-f]{6})$/', $bgHex, $m)) {
            $r = hexdec(substr($m[1], 0, 2));
            $g = hexdec(substr($m[1], 2, 2));
            $b = hexdec(substr($m[1], 4, 2));
            $isDark = ($r * 0.299 + $g * 0.587 + $b * 0.114) < 128;
        }

        // Panel opacity to CSS rgba.
        $panelOpFloat = max(0, min(100, (int) $c['panel_opacity'])) / 100;
        $panelHex = ltrim($c['panel_bg'], '#');
        $pr = hexdec(substr($panelHex, 0, 2));
        $pg = hexdec(substr($panelHex, 2, 2));
        $pb = hexdec(substr($panelHex, 4, 2));
        $panelRgba = "rgba({$pr},{$pg},{$pb},{$panelOpFloat})";

        // Background CSS.
        if ($c['bg_type'] === 'image' && !empty($c['bg_image'])) {
            $bgCss = "url('" . asset('storage/' . $c['bg_image']) . "') center/cover no-repeat fixed";
        } elseif ($c['bg_type'] === 'gradient') {
            $bgCss = "linear-gradient({$c['bg_gradient_angle']}deg, {$c['bg_gradient_from']}, {$c['bg_gradient_to']})";
        } else {
            $bgCss = $c['bg_color'];
        }

        // Button border-radius.
        $btnRadiusMap = [
            'rounded-none' => '0',
            'rounded-lg'   => '8px',
            'rounded-xl'   => '16px',
            'rounded-full' => '9999px',
        ];
        $btnRadius = $btnRadiusMap[$c['button_radius']] ?? '16px';

        // Input border-radius: slightly smaller than button.
        $inputRadiusMap = [
            'rounded-none' => '0',
            'rounded-lg'   => '6px',
            'rounded-xl'   => '12px',
            'rounded-full' => '9999px',
        ];
        $inputRadius = $inputRadiusMap[$c['button_radius']] ?? '12px';

        // OTP theming variables — adapt to the accent and dark/light.
        $otpAccent         = $c['accent_color'];
        $otpAccentContrast = '#ffffff';
        $otpFg             = $isDark ? '#e2e8f0' : $c['text_color'];
        $otpMuted          = $isDark ? '#94a3b8' : '#6b7280';
        $otpSurface        = $isDark ? 'rgba(255,255,255,.06)' : '#f9fafb';
        $otpInputBg        = $isDark ? 'rgba(255,255,255,.04)' : '#fff';
        $otpBorder         = $isDark ? 'rgba(255,255,255,.12)' : 'rgba(0,0,0,.1)';
        $otpDanger         = $isDark ? '#fda4af' : '#e11d48';
    @endphp

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family={{ $fontQuery }}&display=swap" rel="stylesheet" />

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        :root {
            --clp-font:         '{{ $c['font'] }}', sans-serif;
            --clp-bg:           {{ $bgCss }};
            --clp-panel:        {{ $panelRgba }};
            --clp-accent:       {{ $c['accent_color'] }};
            --clp-text:         {{ $c['text_color'] }};
            --clp-btn-radius:   {{ $btnRadius }};
            --clp-input-radius: {{ $inputRadius }};
            --clp-blur:         {{ (int) $c['panel_blur'] }}px;
        }

        * { box-sizing: border-box; margin: 0; padding: 0; }

        body {
            font-family: var(--clp-font);
            min-height: 100vh;
            background: var(--clp-bg);
            color: var(--clp-text);
            display: flex;
        }

        /* ── Overlay for image backgrounds ── */
        @if($c['bg_type'] === 'image')
        body::before {
            content: '';
            position: fixed;
            inset: 0;
            background: {{ $c['bg_color'] }};
            opacity: .55;
            z-index: 0;
        }
        body > * { position: relative; z-index: 1; }
        @endif

        /* ══════════════════════════════════════════
           SPLIT LAYOUT
           ══════════════════════════════════════════ */
        @if($c['layout'] === 'split')
        .clp-wrap {
            display: flex;
            width: 100%;
            min-height: 100vh;
        }
        .clp-brand {
            flex: 0 0 45%;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 48px 32px;
            background: var(--clp-accent);
            color: #fff;
            position: relative;
            overflow: hidden;
        }
        .clp-brand::after {
            content: '';
            position: absolute;
            inset: 0;
            background: repeating-linear-gradient(
                45deg,
                transparent,
                transparent 40px,
                rgba(255,255,255,.03) 40px,
                rgba(255,255,255,.03) 80px
            );
        }
        .clp-brand > * { position: relative; z-index: 1; }
        .clp-brand-logo { max-height: 120px; margin-bottom: 24px; filter: drop-shadow(0 4px 12px rgba(0,0,0,.2)); }
        .clp-brand-name { font-size: 1.75rem; font-weight: 700; text-align: center; margin-bottom: 6px; }
        .clp-brand-tagline { font-size: .9rem; opacity: .85; text-align: center; }

        .clp-form-side {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 40px;
            background: var(--clp-panel);
            @if((int)$c['panel_blur'] > 0)
            backdrop-filter: blur(var(--clp-blur));
            -webkit-backdrop-filter: blur(var(--clp-blur));
            @endif
        }
        .clp-card { width: 100%; max-width: 420px; }
        @media (max-width: 768px) {
            .clp-wrap { flex-direction: column; }
            .clp-brand { flex: 0 0 auto; padding: 32px 24px; }
            .clp-form-side { padding: 32px 24px; }
        }
        @endif

        /* ══════════════════════════════════════════
           CENTERED LAYOUT
           ══════════════════════════════════════════ */
        @if($c['layout'] === 'centered')
        .clp-wrap {
            width: 100%;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 32px 16px;
        }
        .clp-brand { display: none; }
        .clp-form-side { display: contents; }
        .clp-card {
            width: 100%;
            max-width: 460px;
            background: var(--clp-panel);
            border-radius: 24px;
            padding: 48px 40px;
            box-shadow: 0 20px 60px rgba(0,0,0,.12);
            @if((int)$c['panel_blur'] > 0)
            backdrop-filter: blur(var(--clp-blur));
            -webkit-backdrop-filter: blur(var(--clp-blur));
            border: 1px solid rgba(255,255,255,.15);
            @else
            border: 1px solid rgba(0,0,0,.05);
            @endif
        }
        @media (max-width: 480px) {
            .clp-card { padding: 36px 24px; border-radius: 20px; }
        }
        @endif

        /* ── Shared elements ── */
        .clp-logo-centered { max-height: 80px; margin: 0 auto 20px; display: block; filter: drop-shadow(0 2px 8px rgba(0,0,0,.12)); }
        .clp-heading { font-size: 1.6rem; font-weight: 700; margin-bottom: 4px; text-align: {{ $c['layout'] === 'centered' ? 'center' : 'left' }}; }
        .clp-sub { font-size: .9rem; opacity: .7; margin-bottom: 28px; text-align: {{ $c['layout'] === 'centered' ? 'center' : 'left' }}; }

        .clp-form-group { margin-bottom: 20px; }
        .clp-label {
            display: block;
            font-size: .82rem;
            font-weight: 600;
            margin-bottom: 6px;
            opacity: .85;
        }
        .clp-input {
            width: 100%;
            padding: 14px 16px;
            border: 1.5px solid {{ $isDark ? 'rgba(255,255,255,.12)' : 'rgba(0,0,0,.1)' }};
            border-radius: var(--clp-input-radius);
            background: {{ $isDark ? 'rgba(255,255,255,.04)' : '#fff' }};
            color: var(--clp-text);
            font-family: var(--clp-font);
            font-size: .9rem;
            outline: none;
            transition: border-color .2s, box-shadow .2s;
        }
        .clp-input:focus {
            border-color: var(--clp-accent);
            box-shadow: 0 0 0 3px {{ $c['accent_color'] }}22;
        }
        .clp-input::placeholder { color: {{ $isDark ? 'rgba(255,255,255,.3)' : 'rgba(0,0,0,.25)' }}; }

        .clp-row { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; }
        .clp-remember { display: flex; align-items: center; gap: 8px; font-size: .82rem; }
        .clp-remember input[type="checkbox"] {
            width: 16px; height: 16px; accent-color: var(--clp-accent); border-radius: 4px;
        }
        .clp-forgot {
            font-size: .82rem;
            font-weight: 500;
            color: var(--clp-accent);
            text-decoration: none;
        }
        .clp-forgot:hover { text-decoration: underline; }

        .clp-btn {
            width: 100%;
            padding: 14px;
            background: var(--clp-accent);
            color: #fff;
            font-family: var(--clp-font);
            font-size: .95rem;
            font-weight: 700;
            border: none;
            border-radius: var(--clp-btn-radius);
            cursor: pointer;
            transition: transform .1s, box-shadow .2s, filter .2s;
            box-shadow: 0 4px 14px {{ $c['accent_color'] }}33;
        }
        .clp-btn:hover { filter: brightness(1.08); transform: translateY(-1px); box-shadow: 0 6px 20px {{ $c['accent_color'] }}44; }
        .clp-btn:active { transform: translateY(0); }

        .clp-footer {
            text-align: center;
            margin-top: 32px;
            font-size: .75rem;
            opacity: .5;
        }

        /* Error display (Blade validation + axl-error from ajax-login) */
        .clp-error {
            margin: 6px 0 0;
            font-size: .8rem;
            font-weight: 600;
            color: {{ $isDark ? '#fda4af' : '#e11d48' }};
        }
    </style>
</head>

<body class="antialiased">
    @if(!empty($isPreview))
    <div style="position:fixed;top:16px;left:50%;transform:translateX(-50%);z-index:50;padding:7px 18px;border-radius:999px;background:rgba(15,23,42,.85);border:1px solid rgba(99,102,241,.5);color:#a5b4fc;font-size:12px;font-weight:600;letter-spacing:.08em;backdrop-filter:blur(8px);">DESIGN PREVIEW — Custom Design</div>
    @endif

    <div class="clp-wrap">
        {{-- Brand Panel (split layout only) --}}
        @if($c['layout'] === 'split')
        <div class="clp-brand">
            @php $school = config('app.current_school'); @endphp
            @if($school && $school->logo)
                <img src="{{ \App\Support\Media::url($school->logo) }}" alt="{{ $school->name }}" class="clp-brand-logo">
            @else
                <div style="width:72px;height:72px;border-radius:18px;background:rgba(255,255,255,.15);display:flex;align-items:center;justify-content:center;margin-bottom:24px;">
                    <x-platform-logo class="w-10 h-auto text-white" />
                </div>
            @endif
            <div class="clp-brand-name">{{ $school->name ?? config('settings.app_name', 'School ERP') }}</div>
            <div class="clp-brand-tagline">{{ $c['subheading_text'] }}</div>
        </div>
        @endif

        <div class="clp-form-side">
            <div class="clp-card">
                @php $school = config('app.current_school'); @endphp

                {{-- Logo (centered layout only) --}}
                @if($c['layout'] === 'centered')
                    @if($school && $school->logo)
                        <img src="{{ \App\Support\Media::url($school->logo) }}" alt="{{ $school->name }}" class="clp-logo-centered">
                    @else
                        <div style="width:64px;height:64px;border-radius:16px;background:{{ $c['accent_color'] }};display:flex;align-items:center;justify-content:center;margin:0 auto 20px;">
                            <x-platform-logo class="w-8 h-auto text-white" />
                        </div>
                    @endif
                @endif

                <h1 class="clp-heading">{{ $c['heading_text'] }}</h1>
                <p class="clp-sub">{{ $c['subheading_text'] }}</p>

                <x-auth-session-status class="clp-error mb-4" :status="session('status')" />

                <form method="POST" action="{{ route('login') }}" data-ajax-login>
                    @csrf

                    <div class="clp-form-group">
                        <label class="clp-label" for="email">Email or ID</label>
                        <input id="email" class="clp-input" type="text" name="email" value="{{ old('email') }}" required autofocus autocomplete="username" placeholder="Email or Admission No">
                        <x-input-error :messages="$errors->get('email')" class="clp-error" />
                    </div>

                    <div class="clp-form-group">
                        <label class="clp-label" for="password">Password</label>
                        <input id="password" class="clp-input" type="password" name="password" required autocomplete="current-password" placeholder="Enter your password">
                        <x-input-error :messages="$errors->get('password')" class="clp-error" />
                    </div>

                    <div class="clp-row">
                        <label class="clp-remember">
                            <input id="remember_me" type="checkbox" name="remember">
                            Remember me
                        </label>
                        @if(Route::has('password.request'))
                        <a class="clp-forgot" href="{{ route('password.request') }}">Forgot password?</a>
                        @endif
                    </div>

                    <button type="submit" class="clp-btn">Sign In</button>
                </form>

                @if(!empty($otpLoginEnabled))
                    <div style="
                        --otpx-accent-override: {{ $otpAccent }};
                        --otpx-accent-contrast: {{ $otpAccentContrast }};
                        --otpx-fg: {{ $otpFg }};
                        --otpx-muted: {{ $otpMuted }};
                        --otpx-surface: {{ $otpSurface }};
                        --otpx-input-bg: {{ $otpInputBg }};
                        --otpx-border: {{ $otpBorder }};
                        --otpx-danger: {{ $otpDanger }};
                    ">
                        @include('auth.partials.otp-login')
                    </div>
                @endif

                @if($c['show_footer'] ?? true)
                <div class="clp-footer">{{ $c['footer_text'] }}</div>
                @endif

                @include('auth.partials.ajax-login')
            </div>
        </div>
    </div>
</body>

</html>
