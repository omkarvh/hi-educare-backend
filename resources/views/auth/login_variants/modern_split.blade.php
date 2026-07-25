<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ config('app.current_school')->name ?? config('settings.app_name', 'School ERP') }} - Login</title>

    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=outfit:300,400,500,600,700&display=swap" rel="stylesheet" />

    <!-- Scripts -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        body {
            font-family: 'Outfit', sans-serif;
        }

        .glass-effect {
            background: rgba(255, 255, 255, 0.85);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.3);
        }
    </style>
</head>

<body class="antialiased bg-gray-100">
    @if(!empty($isPreview))
    <div style="position:fixed;top:16px;left:50%;transform:translateX(-50%);z-index:50;padding:7px 18px;border-radius:999px;background:#fff;border:1px solid #1d4ed8;color:#1d4ed8;font-size:12px;font-weight:600;letter-spacing:.08em;box-shadow:0 6px 18px rgba(0,0,0,.12);">DESIGN PREVIEW — Modern Split</div>
    @endif
    <div class="min-h-screen flex flex-col md:flex-row shadow-2xl">
        <!-- Left Side: Branding/Image -->
        <div class="hidden md:flex md:w-1/2 bg-blue-700 items-center justify-center p-12 relative overflow-hidden">
            <div class="absolute inset-0 opacity-20">
                <svg class="w-full h-full" viewBox="0 0 100 100" preserveAspectRatio="none">
                    <path d="M0 100 C 20 0 50 0 100 100 Z" fill="white" />
                </svg>
            </div>

            <div class="relative z-10 text-center text-white">
                @php $school = config('app.current_school'); @endphp
                @if($school && $school->logo)
                <img src="{{ \App\Support\Media::url($school->logo) }}" alt="{{ $school->name }}" class="h-32 mx-auto mb-8 drop-shadow-lg">
                @else
                <div class="w-32 h-32 bg-white/10 rounded-full flex items-center justify-center mx-auto mb-8 border border-white/20">
                    <x-platform-logo class="w-20 h-auto opacity-80" />
                </div>
                @endif

                <h1 class="text-4xl font-bold mb-4">{{ $school->name ?? 'School Management System' }}</h1>
                <p class="text-xl text-blue-100 font-light max-w-md mx-auto">Welcome to our digital campus. Please log in to your account to continue your learning journey.</p>

                <div class="mt-12 flex justify-center gap-4">
                    <span class="px-4 py-2 bg-white/10 rounded-full text-sm font-medium border border-white/20">Secure Portal</span>
                    <span class="px-4 py-2 bg-white/10 rounded-full text-sm font-medium border border-white/20">24/7 Access</span>
                </div>
            </div>
        </div>

        <!-- Right Side: Login Form -->
        <div class="w-full md:w-1/2 bg-white flex items-center justify-center p-8 md:p-16">
            <div class="w-full max-w-md">
                <!-- Mobile Logo -->
                <div class="flex md:hidden justify-center mb-8">
                    @if($school && $school->logo)
                    <img src="{{ \App\Support\Media::url($school->logo) }}" alt="{{ $school->name }}" class="h-20 drop-shadow-sm">
                    @else
                    <x-platform-logo class="w-24 h-auto" />
                    @endif
                </div>

                <div class="mb-10 text-center md:text-left">
                    <h2 class="text-3xl font-bold text-gray-900 mb-2">Login to Account</h2>
                    <p class="text-gray-500">Enter your credentials below to get started</p>
                </div>

                <x-auth-session-status class="mb-4" :status="session('status')" />

                <form method="POST" action="{{ route('login') }}" data-ajax-login>
                    @csrf

                    <!-- Email or ID -->
                    <div class="mb-6">
                        <label for="email" class="block text-sm font-semibold text-gray-700 mb-2">Email or ID</label>
                        <div class="relative">
                            <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-gray-400">
                                <i class="fas fa-user"></i>
                            </span>
                            <input id="email" class="block w-full pl-10 pr-4 py-3 bg-gray-50 border border-gray-200 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all" type="text" name="email" value="{{ old('email') }}" required autofocus autocomplete="username" placeholder="Email or Admission ID" />
                        </div>
                        <x-input-error :messages="$errors->get('email')" class="mt-2" />
                    </div>

                    <!-- Password -->
                    <div class="mb-6">
                        <div class="flex justify-between items-center mb-2">
                            <label for="password" class="block text-sm font-semibold text-gray-700">Password</label>
                            @if (Route::has('password.request'))
                            <a class="text-sm font-semibold text-blue-600 hover:text-blue-700" href="{{ route('password.request') }}">
                                Forgot?
                            </a>
                            @endif
                        </div>
                        <div class="relative">
                            <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-gray-400">
                                <i class="fas fa-lock"></i>
                            </span>
                            <input id="password" class="block w-full pl-10 pr-4 py-3 bg-gray-50 border border-gray-200 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all" type="password" name="password" required autocomplete="current-password" placeholder="Enter your password" />
                        </div>
                        <x-input-error :messages="$errors->get('password')" class="mt-2" />
                    </div>

                    <!-- Remember Me -->
                    <div class="flex items-center mb-8">
                        <input id="remember_me" type="checkbox" class="h-4 w-4 rounded border-gray-300 text-blue-600 focus:ring-blue-500" name="remember">
                        <label for="remember_me" class="ml-2 block text-sm text-gray-600 font-medium">Remember for 30 days</label>
                    </div>

                    <button type="submit" class="w-full bg-blue-600 hover:bg-blue-700 text-white font-bold py-3.5 rounded-xl shadow-lg shadow-blue-200 transition-all active:scale-[0.98]">
                        Sign In
                    </button>

                    @if(config('app.env') === 'local')
                    <div class="mt-8 p-4 bg-yellow-50 rounded-xl border border-yellow-100">
                        <p class="text-xs text-yellow-700 font-medium leading-relaxed">
                            <i class="fas fa-info-circle mr-1"></i> Testing Note: You are logged into a white-labeled portal for <strong>{{ $school->name ?? 'Default' }}</strong>. Check current_school config.
                        </p>
                    </div>
                    @endif
                </form>

                @if(!empty($otpLoginEnabled))
                    <div style="--otpx-accent-override: #2563eb; --otpx-border: #e5e7eb;">
                        @include('auth.partials.otp-login')
                    </div>
                @endif
            </div>
        </div>
    </div>

@include('auth.partials.ajax-login')
</body>

</html>