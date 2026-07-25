<x-guest-layout>
    <div class="text-center mb-10">
        <h1 class="text-2xl font-black text-gray-900 tracking-tight">Welcome Back</h1>
        <p class="text-gray-500 text-sm mt-1">Manage your institute securely and efficiently.</p>
    </div>

    <!-- Session Status -->
    <x-auth-session-status class="mb-6" :status="session('status')" />

    {{-- Error Flash Message --}}
    @if (session('error'))
    <div class="mb-6 p-4 rounded-2xl bg-red-50 border border-red-100 flex items-center gap-3 text-red-700 text-sm font-bold">
        <i class="fas fa-exclamation-triangle text-red-500"></i>
        <span>{{ session('error') }}</span>
    </div>
    @endif

    {{-- Success Flash Message --}}
    @if (session('success'))
    <div class="mb-6 p-4 rounded-2xl bg-green-50 border border-green-100 flex items-center gap-3 text-green-700 text-sm font-bold">
        <i class="fas fa-check-circle text-green-500"></i>
        <span>{{ session('success') }}</span>
    </div>
    @endif

    {{-- ====================================================================
         TAB SWITCHER
    ===================================================================== --}}
    @if($otpLoginEnabled ?? false)
    <div class="flex mb-8 rounded-2xl bg-gray-100 p-1" id="login-tabs">
        <button type="button" onclick="switchTab('password')" id="tab-password"
            class="flex-1 py-2.5 rounded-xl text-xs font-bold uppercase tracking-wider transition-all text-center tab-btn tab-active">
            <i class="fas fa-lock mr-1.5"></i> Password
        </button>
        <button type="button" onclick="switchTab('otp')" id="tab-otp"
            class="flex-1 py-2.5 rounded-xl text-xs font-bold uppercase tracking-wider transition-all text-center tab-btn">
            <i class="fas fa-sms mr-1.5"></i> Login with OTP
        </button>
    </div>
    @endif

    {{-- ====================================================================
         PASSWORD LOGIN FORM
    ===================================================================== --}}
    <div id="panel-password">
        <form method="POST" action="{{ route('login') }}" class="space-y-6">
            @csrf

            <!-- Email Address or ID -->
            <div class="group">
                <label class="block text-[10px] font-bold text-gray-400 uppercase tracking-widest mb-2 px-1">Email or Admission ID</label>
                <div class="relative">
                    <i class="fas fa-user-circle absolute left-4 top-1/2 -translate-y-1/2 text-gray-400 group-focus-within:text-brand-primary transition-colors"></i>
                    <input type="text" name="email" value="{{ old('email') }}" required autofocus
                        class="w-full pl-12 pr-4 py-3.5 bg-gray-50 border border-transparent rounded-2xl focus:bg-white focus:border-brand-primary focus:ring-4 focus:ring-brand-primary/10 transition-all outline-none"
                        placeholder="admin@school.com">
                </div>
                <x-input-error :messages="$errors->get('email')" class="mt-1" />
            </div>

            <!-- Password -->
            <div class="group">
                <div class="flex items-center justify-between mb-2 px-1">
                    <label class="block text-[10px] font-bold text-gray-400 uppercase tracking-widest">Master Password</label>
                    @if (Route::has('password.request'))
                    <a class="text-[10px] font-bold text-brand-primary hover:text-indigo-800 transition-colors uppercase tracking-widest" href="{{ route('password.request') }}">
                        Forgot?
                    </a>
                    @endif
                </div>
                <div class="relative">
                    <i class="fas fa-key absolute left-4 top-1/2 -translate-y-1/2 text-gray-400 group-focus-within:text-brand-primary transition-colors"></i>
                    <input type="password" name="password" required
                        class="w-full pl-12 pr-4 py-3.5 bg-gray-50 border border-transparent rounded-2xl focus:bg-white focus:border-brand-primary focus:ring-4 focus:ring-brand-primary/10 transition-all outline-none"
                        placeholder="••••••••">
                </div>
                <x-input-error :messages="$errors->get('password')" class="mt-1" />
            </div>

            <!-- Remember Me -->
            <div class="flex items-center justify-between px-1">
                <label for="remember_me" class="inline-flex items-center cursor-pointer group">
                    <input id="remember_me" type="checkbox" name="remember" class="w-4 h-4 rounded border-gray-300 text-brand-primary shadow-sm focus:ring-indigo-500 transition-all">
                    <span class="ms-2 text-[11px] font-bold text-gray-400 uppercase tracking-wider group-hover:text-gray-600 transition-colors">Keep me signed in</span>
                </label>
            </div>

            <button type="submit" class="w-full py-4 btn-brand-primary font-black rounded-2xl shadow-2xl shadow-brand-primary/20 hover:bg-brand-primary transition-all hover:-translate-y-1 active:scale-[0.98]">
                Sign Into Dashboard <i class="fas fa-sign-in-alt ml-2"></i>
            </button>
        </form>
    </div>

    {{-- ====================================================================
         OTP LOGIN PANEL
    ===================================================================== --}}
    @if($otpLoginEnabled ?? false)
    <div id="panel-otp" class="hidden">

        {{-- STATE 1: Enter phone/email --}}
        @if (!session('otp_sent') && !session('otp_picker'))
        <form method="POST" action="{{ route('otp-login.request') }}" class="space-y-6">
            @csrf
            <div class="group">
                <label class="block text-[10px] font-bold text-gray-400 uppercase tracking-widest mb-2 px-1">Phone Number or Email</label>
                <div class="relative">
                    <i class="fas fa-mobile-alt absolute left-4 top-1/2 -translate-y-1/2 text-gray-400 group-focus-within:text-brand-primary transition-colors"></i>
                    <input type="text" name="identifier" value="{{ old('identifier', session('otp_passwordless_identifier', '')) }}" required
                        class="w-full pl-12 pr-4 py-3.5 bg-gray-50 border border-transparent rounded-2xl focus:bg-white focus:border-brand-primary focus:ring-4 focus:ring-brand-primary/10 transition-all outline-none"
                        placeholder="9876543210 or parent@email.com">
                </div>
                <x-input-error :messages="$errors->get('identifier')" class="mt-1" />
            </div>

            <button type="submit" class="w-full py-4 btn-brand-primary font-black rounded-2xl shadow-2xl shadow-brand-primary/20 hover:bg-brand-primary transition-all hover:-translate-y-1 active:scale-[0.98]">
                Send OTP <i class="fas fa-paper-plane ml-2"></i>
            </button>
        </form>
        @endif

        {{-- STATE 2: Multi-school picker --}}
        @if (session('otp_picker') && session('otp_passwordless_accounts'))
        <div class="space-y-3">
            <div class="p-4 rounded-2xl bg-amber-50 border border-amber-100 flex items-center gap-3 text-amber-700 text-sm font-bold">
                <i class="fas fa-info-circle text-amber-500"></i>
                <span>Multiple accounts found. Select your school:</span>
            </div>
            @foreach (session('otp_passwordless_accounts') as $account)
            <form method="POST" action="{{ route('otp-login.select') }}">
                @csrf
                <input type="hidden" name="user_id" value="{{ $account['user_id'] }}">
                <button type="submit"
                    class="w-full flex items-center gap-4 p-4 rounded-2xl bg-gray-50 border border-gray-200 hover:bg-brand-primary/5 hover:border-brand-primary/30 transition-all group text-left">
                    <div class="w-10 h-10 rounded-full bg-brand-primary/10 flex items-center justify-center flex-shrink-0">
                        <i class="fas {{ $account['user_type'] === 'parent' ? 'fa-users' : 'fa-id-badge' }} text-brand-primary"></i>
                    </div>
                    <div class="flex-1 min-w-0">
                        <p class="font-bold text-gray-800 text-sm truncate">{{ $account['school_name'] }}</p>
                        <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">{{ ucfirst($account['user_type']) }}</p>
                    </div>
                    <i class="fas fa-chevron-right text-gray-300 group-hover:text-brand-primary transition-colors"></i>
                </button>
            </form>
            @endforeach
        </div>
        @endif

        {{-- STATE 3: OTP sent — enter code --}}
        @if (session('otp_sent'))
        <div class="space-y-6">
            {{-- Channel indicator --}}
            <div class="p-4 rounded-2xl bg-green-50 border border-green-100 text-green-700 text-sm font-bold flex items-center gap-3">
                <i class="fas fa-check-circle text-green-500"></i>
                <span>OTP sent via {{ session('otp_channels', 'WhatsApp') }} to {{ session('otp_masked', '••••') }}</span>
            </div>

            <form method="POST" action="{{ route('otp-login.verify') }}" class="space-y-6">
                @csrf
                <div class="group">
                    <label class="block text-[10px] font-bold text-gray-400 uppercase tracking-widest mb-2 px-1">Enter OTP</label>
                    <input type="text" name="otp" required autofocus maxlength="6" inputmode="numeric" pattern="[0-9]*"
                        class="w-full py-4 text-center text-2xl font-black tracking-[0.5em] bg-gray-50 border border-transparent rounded-2xl focus:bg-white focus:border-brand-primary focus:ring-4 focus:ring-brand-primary/10 transition-all outline-none"
                        placeholder="• • • • • •">
                    <x-input-error :messages="$errors->get('otp')" class="mt-1" />
                </div>

                <button type="submit" class="w-full py-4 btn-brand-primary font-black rounded-2xl shadow-2xl shadow-brand-primary/20 hover:bg-brand-primary transition-all hover:-translate-y-1 active:scale-[0.98]">
                    Verify & Login <i class="fas fa-sign-in-alt ml-2"></i>
                </button>
            </form>

            {{-- Resend --}}
            <div class="flex items-center justify-between px-1">
                <form method="POST" action="{{ route('otp-login.resend-web') }}">
                    @csrf
                    <button type="submit" class="text-xs font-bold text-brand-primary hover:text-indigo-800 transition-colors uppercase tracking-wider" id="resend-btn">
                        <i class="fas fa-redo mr-1"></i> Resend OTP
                    </button>
                </form>
                <span class="text-xs text-gray-400 font-bold" id="resend-timer"></span>
            </div>
        </div>
        @endif
    </div>
    @endif

    @if(config('app.demo_mode'))
    <div class="mt-8 pt-6 border-t border-gray-100">
        <p class="text-[10px] font-bold text-gray-400 uppercase tracking-widest text-center mb-4">Quick Demo Access</p>
        <div class="grid grid-cols-2 gap-3 sm:grid-cols-3">
            <a href="{{ route('demo.login.role', 'superadmin') }}" class="flex flex-col items-center justify-center p-3 rounded-xl bg-slate-50 border border-slate-200 hover:bg-slate-100 hover:border-slate-300 transition-all text-slate-700 hover:text-slate-900 group">
                <i class="fas fa-crown mb-1.5 text-slate-400 group-hover:text-brand-primary transition-colors text-lg"></i>
                <span class="text-[10px] font-bold uppercase tracking-wider text-center">Superadmin</span>
            </a>
            <a href="{{ route('demo.login.role', 'schooladmin') }}" class="flex flex-col items-center justify-center p-3 rounded-xl bg-slate-50 border border-slate-200 hover:bg-slate-100 hover:border-slate-300 transition-all text-slate-700 hover:text-slate-900 group">
                <i class="fas fa-school mb-1.5 text-slate-400 group-hover:text-brand-primary transition-colors text-lg"></i>
                <span class="text-[10px] font-bold uppercase tracking-wider text-center">School Admin</span>
            </a>
            <a href="{{ route('demo.login.role', 'teacher') }}" class="flex flex-col items-center justify-center p-3 rounded-xl bg-slate-50 border border-slate-200 hover:bg-slate-100 hover:border-slate-300 transition-all text-slate-700 hover:text-slate-900 group">
                <i class="fas fa-chalkboard-teacher mb-1.5 text-slate-400 group-hover:text-brand-primary transition-colors text-lg"></i>
                <span class="text-[10px] font-bold uppercase tracking-wider text-center">Teacher</span>
            </a>
            <a href="{{ route('demo.login.role', 'accountant') }}" class="flex flex-col items-center justify-center p-3 rounded-xl bg-slate-50 border border-slate-200 hover:bg-slate-100 hover:border-slate-300 transition-all text-slate-700 hover:text-slate-900 group">
                <i class="fas fa-calculator mb-1.5 text-slate-400 group-hover:text-brand-primary transition-colors text-lg"></i>
                <span class="text-[10px] font-bold uppercase tracking-wider text-center">Accountant</span>
            </a>
            <a href="{{ route('demo.login.role', 'student') }}" class="flex flex-col items-center justify-center p-3 rounded-xl bg-slate-50 border border-slate-200 hover:bg-slate-100 hover:border-slate-300 transition-all text-slate-700 hover:text-slate-900 group">
                <i class="fas fa-user-graduate mb-1.5 text-slate-400 group-hover:text-brand-primary transition-colors text-lg"></i>
                <span class="text-[10px] font-bold uppercase tracking-wider text-center">Student</span>
            </a>
            <a href="{{ route('demo.login.role', 'parent') }}" class="flex flex-col items-center justify-center p-3 rounded-xl bg-slate-50 border border-slate-200 hover:bg-slate-100 hover:border-slate-300 transition-all text-slate-700 hover:text-slate-900 group">
                <i class="fas fa-user-friends mb-1.5 text-slate-400 group-hover:text-brand-primary transition-colors text-lg"></i>
                <span class="text-[10px] font-bold uppercase tracking-wider text-center">Parent</span>
            </a>
        </div>
    </div>
    @endif

    <div class="mt-10 text-center">
        <p class="text-[11px] font-bold text-gray-400 uppercase tracking-widest">New to the platform?</p>
        <a href="{{ route('register') }}" class="inline-block mt-2 text-sm font-black text-brand-primary hover:text-brand-primary/80 transition-all border-b-2 border-brand-primary/10 pb-0.5">
            Create your school account &rarr;
        </a>
    </div>

    {{-- ====================================================================
         TAB JS + RESEND TIMER
    ===================================================================== --}}
    <script>
        function switchTab(tab) {
            const passPanel = document.getElementById('panel-password');
            const otpPanel = document.getElementById('panel-otp');
            const tabPass = document.getElementById('tab-password');
            const tabOtp = document.getElementById('tab-otp');

            if (tab === 'otp') {
                passPanel.classList.add('hidden');
                otpPanel.classList.remove('hidden');
                tabOtp.classList.add('tab-active');
                tabPass.classList.remove('tab-active');
            } else {
                otpPanel.classList.add('hidden');
                passPanel.classList.remove('hidden');
                tabPass.classList.add('tab-active');
                tabOtp.classList.remove('tab-active');
            }
        }

        // Auto-show OTP tab if OTP was sent or picker is shown
        document.addEventListener('DOMContentLoaded', function() {
            @if (session('otp_sent') || session('otp_picker') || $errors->has('identifier') || $errors->has('otp'))
                switchTab('otp');
            @endif

            // Resend cooldown timer
            @if (session('otp_sent'))
                let countdown = 60;
                const timerEl = document.getElementById('resend-timer');
                const resendBtn = document.getElementById('resend-btn');
                if (resendBtn) resendBtn.style.display = 'none';

                const interval = setInterval(() => {
                    countdown--;
                    if (timerEl) timerEl.textContent = 'Resend in ' + countdown + 's';
                    if (countdown <= 0) {
                        clearInterval(interval);
                        if (timerEl) timerEl.textContent = '';
                        if (resendBtn) resendBtn.style.display = '';
                    }
                }, 1000);
            @endif
        });
    </script>

    <style>
        .tab-btn {
            color: #9ca3af;
            background: transparent;
            cursor: pointer;
        }
        .tab-btn.tab-active {
            background: white;
            color: #1f2937;
            box-shadow: 0 1px 3px rgba(0,0,0,0.08);
        }
    </style>
</x-guest-layout>