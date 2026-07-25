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
    <link href="https://fonts.bunny.net/css?family=fraunces:400,500,600|inter:300,400,500,600&display=swap" rel="stylesheet" />

    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        :root {
            --ivory: #faf7f2;
            --ink: #1c1917;
            --stone: #78716c;
            --hair: #e7e0d5;
            --gold: #b08d3f;
        }
        body {
            font-family: 'Inter', sans-serif;
            min-height: 100vh;
            background: var(--ivory);
            color: var(--ink);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
        }
        /* faint corner ornament */
        body::before {
            content: '';
            position: fixed; top: 0; right: 0;
            width: 42vw; height: 42vw;
            background: radial-gradient(circle at top right, rgba(176, 141, 63, .08), transparent 65%);
            pointer-events: none;
        }
        .shell { width: 100%; max-width: 400px; position: relative; }
        .brand { text-align: center; margin-bottom: 40px; }
        .brand img { height: 76px; margin: 0 auto 20px; display: block; }
        .brand .mono {
            width: 60px; height: 60px; margin: 0 auto 20px;
            border: 1px solid var(--hair);
            border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            font-family: 'Fraunces', serif;
            font-size: 24px; color: var(--gold);
            background: #fff;
        }
        .brand .rule { width: 44px; height: 2px; background: var(--gold); margin: 0 auto 20px; }
        .brand h1 { font-family: 'Fraunces', serif; font-weight: 500; font-size: 30px; letter-spacing: -.01em; }
        .brand p { margin-top: 10px; font-size: 11.5px; color: var(--stone); letter-spacing: .28em; text-transform: uppercase; font-weight: 400; }
        .card {
            background: #fff;
            border: 1px solid var(--hair);
            border-radius: 4px;
            padding: 42px 38px;
            box-shadow: 0 1px 2px rgba(28, 25, 23, .03), 0 24px 60px -24px rgba(28, 25, 23, .12);
        }
        .field { margin-bottom: 26px; }
        .field label {
            display: flex; justify-content: space-between; align-items: baseline;
            font-size: 10.5px; font-weight: 600; letter-spacing: .18em; text-transform: uppercase;
            color: var(--stone); margin-bottom: 10px;
        }
        .field label a { font-size: 11px; letter-spacing: .04em; text-transform: none; font-weight: 500; color: var(--gold); text-decoration: none; }
        .field label a:hover { text-decoration: underline; }
        .field input[type="text"], .field input[type="password"] {
            width: 100%;
            padding: 12px 2px;
            border: none;
            border-bottom: 1px solid var(--hair);
            background: transparent;
            font-family: inherit;
            font-size: 15px;
            color: var(--ink);
            outline: none;
            border-radius: 0;
            transition: border-color .25s;
        }
        .field input::placeholder { color: #c9c1b2; }
        .field input:focus { border-bottom-color: var(--gold); }
        .err { margin-top: 8px; font-size: 12.5px; color: #b91c1c; }
        .status-msg { margin-bottom: 20px; font-size: 13px; color: #15803d; }
        .row-opts { display: flex; align-items: center; margin-bottom: 30px; }
        .row-opts input { width: 15px; height: 15px; accent-color: var(--gold); }
        .row-opts label { margin-left: 10px; font-size: 13px; color: var(--stone); }
        .btn-submit {
            width: 100%;
            padding: 15px;
            border: 1px solid var(--ink);
            background: var(--ink);
            color: var(--ivory);
            font-family: inherit;
            font-size: 12px;
            font-weight: 600;
            letter-spacing: .22em;
            text-transform: uppercase;
            cursor: pointer;
            border-radius: 2px;
            transition: background .2s, color .2s;
        }
        .btn-submit:hover { background: transparent; color: var(--ink); }
        .foot { text-align: center; margin-top: 34px; font-size: 10.5px; color: #b3aa99; letter-spacing: .24em; text-transform: uppercase; }
        .preview-pill {
            position: fixed; top: 16px; left: 50%; transform: translateX(-50%);
            z-index: 50; padding: 7px 18px; border-radius: 999px;
            background: #fff; border: 1px solid var(--gold);
            color: var(--gold); font-size: 11.5px; font-weight: 600; letter-spacing: .1em;
            box-shadow: 0 6px 18px rgba(28, 25, 23, .08);
        }
        @media (max-width: 480px) { .card { padding: 32px 24px; } }
    </style>
</head>

<body>
    @if(!empty($isPreview))
    <div class="preview-pill">DESIGN PREVIEW — MINIMAL LUXE</div>
    @endif

    <div class="shell">
        <div class="brand">
            @if($brandLogo)
            <img src="{{ $brandLogo }}" alt="{{ $brandName }}">
            @else
            <div class="mono">{{ mb_substr($brandName, 0, 1) }}</div>
            @endif
            <div class="rule"></div>
            <h1>{{ $brandName }}</h1>
            <p>Member Sign In</p>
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
                        <a href="{{ route('password.request') }}">Forgot password?</a>
                        @endif
                    </label>
                    <input id="password" type="password" name="password" required autocomplete="current-password" placeholder="••••••••">
                    @error('password')<div class="err">{{ $message }}</div>@enderror
                </div>

                <div class="row-opts">
                    <input id="remember_me" type="checkbox" name="remember">
                    <label for="remember_me">Remember me</label>
                </div>

                <button type="submit" class="btn-submit">Sign In</button>
            </form>

            @if(!empty($otpLoginEnabled))
                <div style="
                    --otpx-accent-override: var(--gold);
                    --otpx-fg: var(--ink);
                    --otpx-muted: var(--stone);
                    --otpx-border: var(--hair);
                    --otpx-radius: 4px;
                ">
                    @include('auth.partials.otp-login')
                </div>
            @endif
        </div>

        <div class="foot">{{ $brandName }} &middot; {{ date('Y') }}</div>
    </div>

@include('auth.partials.ajax-login')
</body>

</html>
