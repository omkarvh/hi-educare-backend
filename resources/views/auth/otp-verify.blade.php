<x-guest-layout>
    <!-- Platform Logo -->

    <div class="mb-4 text-sm text-gray-600">
        {{ __('A verification code has been sent to your registered email and phone number. Please enter it below to complete your login.') }}
    </div>

    @if($maskedPhone ?? null)
    <div class="mb-4 px-3 py-2 bg-gray-50 rounded-lg border border-gray-200 text-sm text-gray-500">
        <i class="fas fa-phone-alt text-xs mr-1"></i> OTP sent to: <span class="font-bold text-gray-700">{{ $maskedPhone }}</span>
    </div>
    @endif

    <!-- Session Status -->
    @if(session('success'))
    <div class="mb-4 font-medium text-sm text-green-600">
        {{ session('success') }}
    </div>
    @endif

    @if(session('error'))
    <div class="mb-4 font-medium text-sm text-red-600">
        {{ session('error') }}
    </div>
    @endif

    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form method="POST" action="{{ route('otp.check') }}">
        @csrf

        <!-- OTP -->
        <div>
            <x-input-label for="otp" :value="__('One-Time Password')" />
            <x-text-input id="otp" class="block mt-1 w-full text-center text-xl tracking-[0.5em] font-bold" type="text" name="otp" required autofocus inputmode="numeric" pattern="[0-9]*" maxlength="6" autocomplete="one-time-code" placeholder="• • • • • •" />
            <x-input-error :messages="$errors->get('otp')" class="mt-2" />
        </div>

        <div class="flex items-center justify-between mt-4">
            <!-- Resend OTP -->
            <div x-data="otpTimer()" x-init="init()">
                <template x-if="canResend">
                    <form method="POST" action="{{ route('otp.resend') }}" class="inline">
                        @csrf
                        <button type="submit" class="text-sm font-semibold text-indigo-600 hover:text-indigo-500 underline underline-offset-2 transition-colors">
                            {{ __('Resend OTP') }}
                        </button>
                    </form>
                </template>
                <template x-if="!canResend">
                    <span class="text-sm text-gray-400">
                        Resend in <span x-text="countdown" class="font-bold text-gray-600"></span>s
                    </span>
                </template>
            </div>

            <x-primary-button>
                {{ __('Verify & Log In') }}
            </x-primary-button>
        </div>
    </form>

    <div class="mt-6 text-center">
        <a href="{{ route('login') }}" class="text-xs text-gray-400 hover:text-gray-600 transition-colors">
            &larr; {{ __('Back to Login') }}
        </a>
    </div>

    <script>
        function otpTimer() {
            return {
                countdown: 60,
                canResend: false,
                init() {
                    @php
                        $cooldown = session('otp_resend_cooldown');
                        $remaining = $cooldown ? max(0, (int) now()->diffInSeconds($cooldown, false)) : 0;
                    @endphp
                    this.countdown = {{ $remaining }};

                    if (this.countdown <= 0) {
                        this.canResend = true;
                        return;
                    }

                    const interval = setInterval(() => {
                        this.countdown--;
                        if (this.countdown <= 0) {
                            this.canResend = true;
                            clearInterval(interval);
                        }
                    }, 1000);
                }
            };
        }
    </script>
</x-guest-layout>