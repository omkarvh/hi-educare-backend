@php
    $school = config('app.current_school');
    $__appName = 'School ERP';
    $__appLogo = null;
    try {
        $dbAppName = \App\Models\Setting::where('key', 'app_name')->value('value');
        if ($dbAppName) $__appName = $dbAppName;
        $dbLogo = \Illuminate\Support\Facades\Cache::remember('platform_logo_path', 3600, function () {
            return \App\Models\Setting::where('key', 'app_logo')->value('value');
        });
        if ($dbLogo) $__appLogo = \App\Support\Media::url($dbLogo);
    } catch (\Exception $e) {}
    $brandName = $school->name ?? $__appName;
    $brandLogo = ($school && $school->logo) ? \App\Support\Media::url($school->logo) : $__appLogo;
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ $brandName }} - Sign In</title>

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=sora:300,400,500,600,700&display=swap" rel="stylesheet" />

    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: 'Sora', sans-serif;
            min-height: 100vh;
            background: #0b1026;
            color: #e6eaf5;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
            overflow-x: hidden;
        }
        /* Aurora ribbons */
        .aurora { position: fixed; inset: 0; z-index: 0; overflow: hidden; }
        .aurora span {
            position: absolute;
            width: 60vmax; height: 60vmax;
            border-radius: 50%;
            filter: blur(90px);
            opacity: .45;
            animation: drift 18s ease-in-out infinite alternate;
        }
        .aurora .a1 { background: #0e7490; top: -25%; left: -15%; }
        .aurora .a2 { background: #6d28d9; bottom: -30%; right: -15%; animation-delay: -6s; }
        .aurora .a3 { background: #065f46; top: 40%; left: 55%; width: 40vmax; height: 40vmax; animation-delay: -12s; }
        @keyframes drift {
            0%   { transform: translate(0, 0) scale(1); }
            100% { transform: translate(6vmax, -4vmax) scale(1.15); }
        }
        /* Stars */
        .stars { position: fixed; inset: 0; z-index: 0; background-image:
            radial-gradient(1px 1px at 20% 30%, rgba(255,255,255,.7) 50%, transparent 51%),
            radial-gradient(1px 1px at 70% 15%, rgba(255,255,255,.5) 50%, transparent 51%),
            radial-gradient(1.5px 1.5px at 85% 65%, rgba(255,255,255,.6) 50%, transparent 51%),
            radial-gradient(1px 1px at 40% 80%, rgba(255,255,255,.4) 50%, transparent 51%),
            radial-gradient(1px 1px at 10% 70%, rgba(255,255,255,.5) 50%, transparent 51%),
            radial-gradient(1.5px 1.5px at 55% 45%, rgba(255,255,255,.45) 50%, transparent 51%);
        }
        .shell { position: relative; z-index: 1; width: 100%; max-width: 430px; }
        .brand { text-align: center; margin-bottom: 28px; }
        .brand img { height: 88px; margin: 0 auto 18px; display: block; filter: drop-shadow(0 8px 24px rgba(34, 211, 238, .35)); }
        .brand .mono {
            width: 74px; height: 74px; margin: 0 auto 18px;
            border-radius: 22px;
            background: linear-gradient(135deg, #22d3ee, #6d28d9);
            display: flex; align-items: center; justify-content: center;
            font-size: 30px; font-weight: 700; color: #fff;
            box-shadow: 0 12px 34px rgba(34, 211, 238, .35);
        }
        .brand h1 { font-size: 26px; font-weight: 600; letter-spacing: -.02em; }
        .brand p { margin-top: 6px; font-size: 13px; color: #8b93ad; font-weight: 300; letter-spacing: .14em; text-transform: uppercase; }
        .card {
            background: rgba(255, 255, 255, .06);
            border: 1px solid rgba(255, 255, 255, .12);
            border-radius: 26px;
            padding: 38px 34px;
            backdrop-filter: blur(22px);
            -webkit-backdrop-filter: blur(22px);
            box-shadow: 0 30px 80px rgba(0, 0, 0, .45);
        }
        .field { margin-bottom: 20px; }
        .field label { display: flex; justify-content: space-between; align-items: center; font-size: 13px; color: #aeb6cf; margin-bottom: 8px; padding-left: 2px; }
        .field label a { font-size: 12px; color: #22d3ee; text-decoration: none; }
        .field label a:hover { color: #67e8f9; }
        .field input[type="text"], .field input[type="password"] {
            width: 100%;
            padding: 14px 18px;
            border-radius: 14px;
            border: 1px solid rgba(255, 255, 255, .12);
            background: rgba(255, 255, 255, .04);
            color: #fff;
            font-family: inherit;
            font-size: 14.5px;
            outline: none;
            transition: border-color .2s, background .2s, box-shadow .2s;
        }
        .field input::placeholder { color: #5b6480; }
        .field input:focus { border-color: rgba(34, 211, 238, .6); background: rgba(255, 255, 255, .07); box-shadow: 0 0 0 4px rgba(34, 211, 238, .12); }
        .err { margin-top: 7px; font-size: 12.5px; color: #fb7185; }
        .status-msg { margin-bottom: 18px; font-size: 13px; color: #34d399; }
        .row-opts { display: flex; align-items: center; margin-bottom: 24px; }
        .row-opts input { width: 16px; height: 16px; accent-color: #22d3ee; }
        .row-opts label { margin-left: 10px; font-size: 13px; color: #8b93ad; }
        .btn-submit {
            width: 100%;
            padding: 15px;
            border: none;
            border-radius: 14px;
            background: linear-gradient(135deg, #22d3ee 0%, #818cf8 55%, #a855f7 100%);
            color: #0b1026;
            font-family: inherit;
            font-size: 15px;
            font-weight: 700;
            cursor: pointer;
            transition: transform .15s, box-shadow .2s, filter .2s;
            box-shadow: 0 14px 34px rgba(99, 102, 241, .35);
        }
        .btn-submit:hover { transform: translateY(-2px); filter: brightness(1.08); }
        .btn-submit:active { transform: translateY(0) scale(.99); }
        .foot { text-align: center; margin-top: 26px; font-size: 11.5px; color: #565f7c; letter-spacing: .18em; text-transform: uppercase; }
        .preview-pill {
            position: fixed; top: 16px; left: 50%; transform: translateX(-50%);
            z-index: 50; padding: 7px 18px; border-radius: 999px;
            background: rgba(15, 23, 42, .85); border: 1px solid rgba(34, 211, 238, .5);
            color: #67e8f9; font-size: 12px; font-weight: 600; letter-spacing: .08em;
            backdrop-filter: blur(8px);
        }
        @media (max-width: 480px) { .card { padding: 30px 22px; } }
    </style>
</head>

<body>
    @if(!empty($isPreview))
    <div class="preview-pill">DESIGN PREVIEW — Aurora Night</div>
    @endif

    <div class="stars"></div>
    <div class="aurora"><span class="a1"></span><span class="a2"></span><span class="a3"></span></div>

    <div class="shell">
        <div class="brand">
            @if($brandLogo)
            <img src="{{ $brandLogo }}" alt="{{ $brandName }}">
            @else
            <div class="mono">{{ mb_substr($brandName, 0, 1) }}</div>
            @endif
            <h1>{{ $brandName }}</h1>
            <p>Secure Access Portal</p>
        </div>

        <div class="card">
            @if(session('status'))
            <div class="status-msg">{{ session('status') }}</div>
            @endif

            <form method="POST" action="{{ route('login') }}" data-ajax-login>
                @csrf

                <div class="field">
                    <label for="email">Email or Admission ID</label>
                    <input id="email" type="text" name="email" value="{{ old('email') }}" required autofocus autocomplete="username" placeholder="you@school.com">
                    @error('email')<div class="err">{{ $message }}</div>@enderror
                </div>

                <div class="field">
                    <label for="password">
                        <span>Password</span>
                        @if (Route::has('password.request'))
                        <a href="{{ route('password.request') }}">Forgot?</a>
                        @endif
                    </label>
                    <input id="password" type="password" name="password" required autocomplete="current-password" placeholder="••••••••">
                    @error('password')<div class="err">{{ $message }}</div>@enderror
                </div>

                <div class="row-opts">
                    <input id="remember_me" type="checkbox" name="remember">
                    <label for="remember_me">Keep me signed in</label>
                </div>

                <button type="submit" class="btn-submit">Sign In</button>
            </form>

            @if(!empty($otpLoginEnabled))
                <div style="
                    --otpx-accent-override: #22d3ee;
                    --otpx-accent-contrast: #06212b;
                    --otpx-fg: #e6eaf5;
                    --otpx-muted: #8b93ad;
                    --otpx-surface: #131a36;
                    --otpx-input-bg: rgba(255,255,255,.04);
                    --otpx-border: rgba(255,255,255,.12);
                    --otpx-danger: #fda4af;
                ">
                    @include('auth.partials.otp-login')
                </div>
            @endif
        </div>

        <div class="foot">{{ $brandName }} &copy; {{ date('Y') }}</div>
    </div>

@include('auth.partials.ajax-login')
</body>

</html>
