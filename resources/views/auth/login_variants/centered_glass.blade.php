<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ config('app.current_school')->name ?? config('settings.app_name', 'School ERP') }} - Secure Portal</title>

    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=lexend:300,400,500,600,700&display=swap" rel="stylesheet" />

    <!-- Scripts -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        body {
            font-family: 'Lexend', sans-serif;
            background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);
        }

        .glass-container {
            background: rgba(255, 255, 255, 0.05);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.1);
        }

        .input-glass {
            background: rgba(255, 255, 255, 0.03);
            border: 1px solid rgba(255, 255, 255, 0.1);
            color: white;
        }

        .input-glass:focus {
            background: rgba(255, 255, 255, 0.07);
            border-color: rgba(59, 130, 246, 0.5);
        }

        .animated-bg {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            z-index: -1;
            overflow: hidden;
        }

        .bubble {
            position: absolute;
            background: rgba(59, 130, 246, 0.1);
            border-radius: 50%;
            filter: blur(40px);
        }
    </style>
</head>

<body class="antialiased text-white">
    @if(!empty($isPreview))
    <div style="position:fixed;top:16px;left:50%;transform:translateX(-50%);z-index:50;padding:7px 18px;border-radius:999px;background:rgba(15,23,42,.85);border:1px solid rgba(59,130,246,.5);color:#93c5fd;font-size:12px;font-weight:600;letter-spacing:.08em;backdrop-filter:blur(8px);">DESIGN PREVIEW — Centered Glassmorphism</div>
    @endif
    <div class="animated-bg">
        <div class="bubble w-96 h-96 top-[-10%] left-[-10%]"></div>
        <div class="bubble w-80 h-80 bottom-[-5%] right-[-5%] bg-indigo-500/10"></div>
    </div>

    <div class="min-h-screen flex items-center justify-center p-6">
        <div class="w-full max-w-[440px]">
            @php $school = config('app.current_school'); @endphp

            <div class="text-center mb-8">
                @if($school && $school->logo)
                <img src="{{ \App\Support\Media::url($school->logo) }}" alt="{{ $school->name }}" class="h-24 mx-auto mb-6 drop-shadow-2xl">
                @else
                <div class="w-20 h-20 bg-blue-600 rounded-2xl flex items-center justify-center mx-auto mb-6 shadow-xl shadow-blue-900/40 rotate-3">
                    <x-platform-logo class="w-12 h-auto text-white" />
                </div>
                @endif
                <h1 class="text-3xl font-bold tracking-tight mb-2">{{ $school->name ?? 'Student Portal' }}</h1>
                <p class="text-slate-400 font-light">Precision Learning Ecosystem</p>
            </div>

            <div class="glass-container rounded-[2rem] p-10 shadow-2xl border border-white/10">
                <x-auth-session-status class="mb-6 text-blue-400" :status="session('status')" />

                <form method="POST" action="{{ route('login') }}" data-ajax-login>
                    @csrf

                    <div class="space-y-6">
                        <!-- Email or ID -->
                        <div>
                            <label class="block text-sm font-medium text-slate-300 mb-2 pl-1">Email or ID</label>
                            <input id="email" class="input-glass block w-full px-5 py-4 rounded-2xl focus:ring-0 transition-all placeholder:text-slate-600" type="text" name="email" value="{{ old('email') }}" required autofocus autocomplete="username" placeholder="Email or Admission No" />
                            <x-input-error :messages="$errors->get('email')" class="mt-2 text-rose-400" />
                        </div>

                        <!-- Password -->
                        <div>
                            <div class="flex justify-between items-center mb-2 pl-1">
                                <label class="block text-sm font-medium text-slate-300">Access Key</label>
                                @if (Route::has('password.request'))
                                <a class="text-xs text-blue-400 hover:text-blue-300 transition-colors" href="{{ route('password.request') }}">Recover Access</a>
                                @endif
                            </div>
                            <input id="password" class="input-glass block w-full px-5 py-4 rounded-2xl focus:ring-0 transition-all placeholder:text-slate-600" type="password" name="password" required autocomplete="current-password" placeholder="Enter your password" />
                            <x-input-error :messages="$errors->get('password')" class="mt-2 text-rose-400" />
                        </div>

                        <!-- Options -->
                        <div class="flex items-center">
                            <input id="remember_me" type="checkbox" class="h-4 w-4 rounded border-white/10 bg-white/5 text-blue-500 focus:ring-offset-slate-900 focus:ring-blue-500/50" name="remember">
                            <label for="remember_me" class="ml-3 block text-sm text-slate-400">Keep me synchronized</label>
                        </div>

                        <button type="submit" class="w-full bg-blue-600 hover:bg-blue-500 text-white font-bold py-4 rounded-2xl shadow-lg shadow-blue-600/20 transition-all hover:scale-[1.02] active:scale-[0.98]">
                            Authorization Login
                        </button>
                    </div>
                </form>

                @if(!empty($otpLoginEnabled))
                    <div style="
                        --otpx-accent-override: #3b82f6;
                        --otpx-accent-contrast: #fff;
                        --otpx-fg: #e2e8f0;
                        --otpx-muted: #94a3b8;
                        --otpx-surface: #1e293b;
                        --otpx-input-bg: rgba(255,255,255,.04);
                        --otpx-border: rgba(255,255,255,.12);
                        --otpx-danger: #fda4af;
                    ">
                        @include('auth.partials.otp-login')
                    </div>
                @endif
            </div>

            <div class="text-center mt-10">
                <p class="text-xs text-slate-500 uppercase tracking-widest font-medium">Powering {{ $school->name ?? 'Modern Institutions' }} &copy; {{ date('Y') }}</p>
            </div>

            @include('auth.partials.ajax-login')
        </div>
    </div>
</body>

</html>