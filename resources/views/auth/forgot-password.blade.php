<x-guest-layout>
    <div class="text-center mb-8">
        <h1 class="text-2xl font-black text-gray-900 tracking-tight">Recover Access</h1>
        <p class="text-gray-500 text-sm mt-1 px-4 italic leading-relaxed">
            Forgot your password? No problem. Enter your email or ID and we'll send a recovery link.
        </p>
    </div>

    <!-- Session Status -->
    <x-auth-session-status class="mb-6" :status="session('status')" />

    <form method="POST" action="{{ route('password.email') }}" class="space-y-6">
        @csrf

        <!-- Email Address or ID -->
        <div class="group">
            <label class="block text-[10px] font-bold text-gray-400 uppercase tracking-widest mb-2 px-1">Recovery Identifier</label>
            <div class="relative">
                <i class="fas fa-paper-plane absolute left-4 top-1/2 -translate-y-1/2 text-gray-400 group-focus-within:text-brand-primary transition-colors"></i>
                <input type="text" name="email" value="{{ old('email') }}" required autofocus
                    class="w-full pl-12 pr-4 py-3.5 bg-gray-50 border border-transparent rounded-2xl focus:bg-white focus:border-brand-primary focus:ring-4 focus:ring-brand-primary/10 transition-all outline-none"
                    placeholder="Enter your email or school ID">
            </div>
            <x-input-error :messages="$errors->get('email')" class="mt-1" />
        </div>

        <button type="submit" class="w-full py-4 btn-brand-primary font-black rounded-2xl shadow-2xl shadow-brand-primary/20 hover:bg-brand-primary transition-all hover:-translate-y-1 active:scale-[0.98]">
            Send Reset Link <i class="fas fa-envelope-open-text ml-2"></i>
        </button>
    </form>

    <div class="mt-10 text-center">
        <a href="{{ route('login') }}" class="inline-block text-sm font-black text-brand-primary hover:text-brand-primary/80 transition-all border-b-2 border-brand-primary/10 pb-0.5">
            &larr; Back to login
        </a>
    </div>
</x-guest-layout>