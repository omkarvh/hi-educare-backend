@php
$maxWidth = 'sm:max-w-2xl';
@endphp

<x-guest-layout :maxWidth="$maxWidth">
    <div x-data="registerWizard({
        initialStep: @if($errors->hasAny(['school_name', 'name', 'email', 'phone'])) 2 @elseif($errors->hasAny(['password', 'captcha_answer'])) 3 @else 1 @endif,
        initialPlan: '{{ old('plan_id', $plans->first()->id ?? '') }}',
        initialErrors: @js($errors->messages()),
        initialCaptcha: @js(session('captcha_challenge', '5 + 3')),
        urls: {
            validateStep: @js(route('register.validate-step')),
            check: @js(route('register.check')),
            captcha: @js(route('register.captcha')),
        },
    })" class="relative">

        <!-- Step Indicator -->
        <div class="mb-10 px-4">
            <div class="flex items-center justify-between relative">
                <!-- Progress Line -->
                <div class="absolute top-1/2 left-0 w-full h-0.5 bg-gray-100 -translate-y-1/2"></div>
                <div class="absolute top-1/2 left-0 h-0.5 bg-brand-primary -translate-y-1/2 transition-all duration-500" :style="'width: ' + ((step - 1) / (totalSteps - 1) * 100) + '%'"></div>

                <!-- Step 1 -->
                <div class="relative z-10 flex flex-col items-center">
                    <div class="w-10 h-10 rounded-full flex items-center justify-center transition-all duration-300 border-2"
                        :class="step >= 1 ? 'bg-brand-primary border-brand-primary text-white shadow-lg shadow-brand-primary/20' : 'bg-white border-gray-200 text-gray-400'">
                        <i class="fas" :class="step > 1 ? 'fa-check' : 'fa-layer-group'"></i>
                    </div>
                    <span class="absolute -bottom-7 text-[10px] font-bold uppercase tracking-wider transition-colors" :class="step >= 1 ? 'text-brand-primary' : 'text-gray-400'">Membership</span>
                </div>

                <!-- Step 2 -->
                <div class="relative z-10 flex flex-col items-center">
                    <div class="w-10 h-10 rounded-full flex items-center justify-center transition-all duration-300 border-2"
                        :class="step >= 2 ? 'bg-brand-primary border-brand-primary text-white shadow-lg shadow-brand-primary/20' : 'bg-white border-gray-200 text-gray-400'">
                        <i class="fas" :class="step > 2 ? 'fa-check' : 'fa-university'"></i>
                    </div>
                    <span class="absolute -bottom-7 text-[10px] font-bold uppercase tracking-wider transition-colors" :class="step >= 2 ? 'text-brand-primary' : 'text-gray-400'">Institute</span>
                </div>

                <!-- Step 3 -->
                <div class="relative z-10 flex flex-col items-center">
                    <div class="w-10 h-10 rounded-full flex items-center justify-center transition-all duration-300 border-2"
                        :class="step >= 3 ? 'bg-brand-primary border-brand-primary text-white shadow-lg shadow-brand-primary/20' : 'bg-white border-gray-200 text-gray-400'">
                        <i class="fas fa-shield-alt"></i>
                    </div>
                    <span class="absolute -bottom-7 text-[10px] font-bold uppercase tracking-wider transition-colors" :class="step >= 3 ? 'text-brand-primary' : 'text-gray-400'">Security</span>
                </div>
            </div>
        </div>

        <div class="text-center mb-8 pt-4">
            <h1 class="text-2xl font-black text-gray-900 tracking-tight" x-show="step === 1">Choose Your Smart Plan</h1>
            <h1 class="text-2xl font-black text-gray-900 tracking-tight" x-show="step === 2" x-cloak>Institute Identification</h1>
            <h1 class="text-2xl font-black text-gray-900 tracking-tight" x-show="step === 3" x-cloak>Finalize Your Security</h1>
            <p class="text-gray-500 text-sm mt-1">Unlock professional management tools in minutes.</p>
        </div>

        {{-- Keeps a real action/method: if the JS fails to load, this degrades to a plain POST
             and registration still works. --}}
        <form method="POST" action="{{ route('register') }}" id="registrationForm" class="mt-4" @submit.prevent="submit">
            @csrf

            <div x-show="formError" x-cloak class="mb-6 p-4 rounded-2xl bg-red-50 border border-red-200 text-sm font-bold text-red-700" x-text="formError"></div>

            <!-- STEP 1: PLAN SELECTION -->
            <div x-show="step === 1" x-transition:enter="transition ease-out duration-300" x-transition:enter-start="opacity-0 translate-x-8" x-transition:enter-end="opacity-100 translate-x-0">
                <div class="grid grid-cols-1 gap-4 mb-8">
                    @foreach($plans as $plan)
                    <label class="relative block cursor-pointer group">
                        <input type="radio" name="plan_id" value="{{ $plan->id }}" class="sr-only" x-model="selectedPlan">
                        <div class="p-5 rounded-2xl border-2 transition-all duration-300 bg-white hover:shadow-xl"
                            :class="selectedPlan == {{ $plan->id }} ? 'border-brand-primary bg-brand-primary-light ring-4 ring-brand-primary' : 'border-gray-100 group-hover:border-gray-300'">

                            <div class="flex items-center justify-between">
                                <div class="flex items-center">
                                    <div class="w-12 h-12 rounded-xl flex items-center justify-center text-xl transition-all"
                                        :class="selectedPlan == {{ $plan->id }} ? 'bg-brand-primary text-white' : 'bg-gray-50 text-gray-400'">
                                        <i class="fas @if($plan->is_trial) fa-seedling @else fa-rocket @endif"></i>
                                    </div>
                                    <div class="ml-4">
                                        <h4 class="font-black text-gray-900">{{ $plan->name }}</h4>
                                        <p class="text-xs text-gray-500 font-medium tracking-tight">Access for up to <b>{{ $plan->max_students }} Students</b></p>
                                    </div>
                                </div>
                                <div class="text-right">
                                    <div class="text-xl font-black @if($plan->is_trial) text-emerald-600 @else text-gray-900 @endif">
                                        @if($plan->is_trial) FREE @else {{ $currencySymbol }}{{ number_format($plan->price_monthly, 0) }} @endif
                                    </div>
                                    <div class="text-[10px] font-bold text-gray-400 uppercase tracking-widest mt-1">
                                        @if($plan->is_trial) {{ $plan->trial_days }} Days Trial @else Per Month @endif
                                    </div>
                                </div>
                            </div>

                            @if($plan->description)
                            <div class="mt-3 text-xs text-gray-500 italic px-2 border-l-2 border-brand-primary ml-1">
                                {{ $plan->description }}
                            </div>
                            @endif

                            <!-- Checkbox Icon -->
                            <div class="absolute -top-3 -right-3 w-8 h-8 rounded-full bg-brand-primary text-white flex items-center justify-center shadow-lg transition-transform"
                                :class="selectedPlan == {{ $plan->id }} ? 'scale-100' : 'scale-0'">
                                <i class="fas fa-check text-xs"></i>
                            </div>
                        </div>
                    </label>
                    @endforeach
                </div>

                <button type="button" @click="next(2)" :disabled="busy" class="w-full py-4 bg-brand-primary text-white font-black rounded-2xl shadow-xl shadow-brand-primary/20 hover:brightness-110 transition-all flex items-center justify-center disabled:opacity-60">
                    <span x-show="!busy">Proceed to Details <i class="fas fa-arrow-right ml-2"></i></span>
                    <span x-show="busy" x-cloak><i class="fas fa-circle-notch fa-spin"></i></span>
                </button>
            </div>

            <!-- STEP 2: ACCOUNT DETAILS -->
            <div x-show="step === 2" x-cloak x-transition:enter="transition ease-out duration-300" x-transition:enter-start="opacity-0 translate-x-8" x-transition:enter-end="opacity-100 translate-x-0" class="space-y-6">

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div class="group">
                        <label class="block text-[10px] font-bold text-gray-400 uppercase tracking-widest mb-2 px-1">Institute Name</label>
                        <div class="relative">
                            <i class="fas fa-school absolute left-4 top-1/2 -translate-y-1/2 text-gray-400 group-focus-within:text-brand-primary transition-colors"></i>
                            <input type="text" name="school_name" value="{{ old('school_name') }}" required
                                @input.debounce.400ms="checkField('school_name', $event.target.value)"
                                class="w-full pl-12 pr-4 py-3.5 bg-gray-50 border border-transparent rounded-2xl focus:bg-white focus:border-brand-primary focus:ring-4 focus:ring-brand-primary/10 transition-all outline-none"
                                :class="errors.school_name ? 'border-red-300 bg-red-50' : ''"
                                placeholder="e.g. Apex Academy">
                            <i x-show="checking.school_name" x-cloak class="fas fa-circle-notch fa-spin absolute right-4 top-1/2 -translate-y-1/2 text-gray-300"></i>
                        </div>
                        <p x-show="errors.school_name" x-cloak class="mt-1 text-sm text-red-600 font-medium" x-text="errors.school_name?.[0]"></p>
                        {{-- The slug is silently de-duplicated server-side. Show the user the address
                             they will actually get, instead of surprising them with "apex-academy-2". --}}
                        <p x-show="hints.school_name && !errors.school_name" x-cloak class="mt-1 text-xs text-gray-500 font-medium" x-text="hints.school_name"></p>
                    </div>

                    <div class="group">
                        <label class="block text-[10px] font-bold text-gray-400 uppercase tracking-widest mb-2 px-1">Head Admin Name</label>
                        <div class="relative">
                            <i class="fas fa-user-tie absolute left-4 top-1/2 -translate-y-1/2 text-gray-400 group-focus-within:text-brand-primary transition-colors"></i>
                            <input type="text" name="name" value="{{ old('name') }}" required
                                class="w-full pl-12 pr-4 py-3.5 bg-gray-50 border border-transparent rounded-2xl focus:bg-white focus:border-brand-primary focus:ring-4 focus:ring-brand-primary/10 transition-all outline-none"
                                :class="errors.name ? 'border-red-300 bg-red-50' : ''"
                                placeholder="Your full name">
                        </div>
                        <p x-show="errors.name" x-cloak class="mt-1 text-sm text-red-600 font-medium" x-text="errors.name?.[0]"></p>
                    </div>

                    <div class="group">
                        <label class="block text-[10px] font-bold text-gray-400 uppercase tracking-widest mb-2 px-1">Professional Email</label>
                        <div class="relative">
                            <i class="fas fa-envelope absolute left-4 top-1/2 -translate-y-1/2 text-gray-400 group-focus-within:text-brand-primary transition-colors"></i>
                            <input type="email" name="email" value="{{ old('email') }}" required
                                @input.debounce.400ms="checkField('email', $event.target.value)"
                                class="w-full pl-12 pr-4 py-3.5 bg-gray-50 border border-transparent rounded-2xl focus:bg-white focus:border-brand-primary focus:ring-4 focus:ring-brand-primary/10 transition-all outline-none"
                                :class="errors.email ? 'border-red-300 bg-red-50' : (hints.email ? 'border-emerald-300 bg-emerald-50/40' : '')"
                                placeholder="admin@school.com">
                            <i x-show="checking.email" x-cloak class="fas fa-circle-notch fa-spin absolute right-4 top-1/2 -translate-y-1/2 text-gray-300"></i>
                            <i x-show="hints.email && !checking.email" x-cloak class="fas fa-check absolute right-4 top-1/2 -translate-y-1/2 text-emerald-500"></i>
                        </div>
                        <p x-show="errors.email" x-cloak class="mt-1 text-sm text-red-600 font-medium" x-text="errors.email?.[0]"></p>
                    </div>

                    <div class="group">
                        <label class="block text-[10px] font-bold text-gray-400 uppercase tracking-widest mb-2 px-1">Contact Number</label>
                        <div class="relative">
                            <i class="fas fa-phone-alt absolute left-4 top-1/2 -translate-y-1/2 text-gray-400 group-focus-within:text-brand-primary transition-colors"></i>
                            <input type="text" name="phone" value="{{ old('phone') }}" required
                                class="w-full pl-12 pr-4 py-3.5 bg-gray-50 border border-transparent rounded-2xl focus:bg-white focus:border-brand-primary focus:ring-4 focus:ring-brand-primary/10 transition-all outline-none"
                                :class="errors.phone ? 'border-red-300 bg-red-50' : ''"
                                placeholder="+1 234 567 890">
                        </div>
                        <p x-show="errors.phone" x-cloak class="mt-1 text-sm text-red-600 font-medium" x-text="errors.phone?.[0]"></p>
                    </div>
                </div>

                <div class="flex gap-4 pt-4">
                    <button type="button" @click="step = 1" class="flex-none px-6 py-4 bg-gray-100 text-gray-600 font-bold rounded-2xl hover:bg-gray-200 transition-all">
                        <i class="fas fa-chevron-left"></i>
                    </button>
                    <button type="button" @click="next(3)" :disabled="busy" class="flex-grow py-4 bg-brand-primary text-white font-black rounded-2xl shadow-xl shadow-brand-primary/20 hover:brightness-110 transition-all disabled:opacity-60">
                        <span x-show="!busy">Security Check <i class="fas fa-arrow-right ml-2"></i></span>
                        <span x-show="busy" x-cloak><i class="fas fa-circle-notch fa-spin"></i></span>
                    </button>
                </div>
            </div>

            <!-- STEP 3: SECURITY & CAPTCHA -->
            <div x-show="step === 3" x-cloak x-transition:enter="transition ease-out duration-300" x-transition:enter-start="opacity-0 translate-x-8" x-transition:enter-end="opacity-100 translate-x-0" class="space-y-6">

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div class="group">
                        <label class="block text-[10px] font-bold text-gray-400 uppercase tracking-widest mb-2 px-1">Secure Password</label>
                        <div class="relative">
                            <i class="fas fa-lock absolute left-4 top-1/2 -translate-y-1/2 text-gray-400 group-focus-within:text-brand-primary transition-colors"></i>
                            <input type="password" name="password" required x-model="password"
                                class="w-full pl-12 pr-4 py-3.5 bg-gray-50 border border-transparent rounded-2xl focus:bg-white focus:border-brand-primary focus:ring-4 focus:ring-brand-primary/10 transition-all outline-none"
                                :class="errors.password ? 'border-red-300 bg-red-50' : ''"
                                placeholder="••••••••">
                        </div>

                        {{-- Advisory only. The server enforces min 8 + mixed case + numbers; this
                             meter nudges toward something stronger without blocking on it. --}}
                        <div x-show="password.length > 0" x-cloak class="mt-2">
                            <div class="h-1.5 w-full bg-gray-100 rounded-full overflow-hidden">
                                <div class="h-full rounded-full transition-all duration-300"
                                     :class="strength.color"
                                     :style="'width: ' + strength.percent + '%'"></div>
                            </div>
                            <p class="mt-1 text-xs font-bold" :class="strength.text" x-text="strength.label"></p>
                        </div>

                        <p x-show="errors.password" x-cloak class="mt-1 text-sm text-red-600 font-medium" x-text="errors.password?.[0]"></p>
                    </div>

                    <div class="group">
                        <label class="block text-[10px] font-bold text-gray-400 uppercase tracking-widest mb-2 px-1">Confirm Identity</label>
                        <div class="relative">
                            <i class="fas fa-check-double absolute left-4 top-1/2 -translate-y-1/2 text-gray-400 group-focus-within:text-brand-primary transition-colors"></i>
                            <input type="password" name="password_confirmation" required
                                class="w-full pl-12 pr-4 py-3.5 bg-gray-50 border border-transparent rounded-2xl focus:bg-white focus:border-brand-primary focus:ring-4 focus:ring-brand-primary/10 transition-all outline-none"
                                placeholder="••••••••">
                        </div>
                    </div>
                </div>

                @if(\App\Models\Setting::where('key', 'reg_math_captcha_enabled')->value('value') != '0')
                <div class="bg-brand-primary/5 p-6 rounded-3xl border border-brand-primary/10 text-center relative overflow-hidden group">
                    <div class="absolute -right-4 -top-4 w-16 h-16 bg-brand-primary/10 rounded-full blur-xl group-hover:scale-150 transition-transform duration-700"></div>

                    <label class="block text-[11px] font-extrabold text-brand-primary uppercase tracking-wider mb-3">Antispan Shield Verification</label>
                    <div class="flex items-center justify-center space-x-4 mb-4">
                        {{-- Bound to state, not re-rendered from the session: with the AJAX submit,
                             a failed registration no longer reloads the page, so the challenge is
                             only ever replaced when the captcha ITSELF was answered wrongly. A
                             mistyped email used to cost the user a brand new sum to solve. --}}
                        <div class="px-6 py-3 bg-white border border-brand-primary/10 rounded-2xl text-xl font-black text-brand-primary shadow-sm" x-text="captcha"></div>
                        <div class="text-xl font-bold text-gray-400">=</div>
                        <input type="number" name="captcha_answer" required x-model="captchaAnswer"
                            class="w-32 px-4 py-3 bg-white border border-brand-primary/20 rounded-2xl text-center text-xl font-black text-brand-primary focus:ring-4 focus:ring-brand-primary/10 outline-none transition-all"
                            placeholder="?">
                    </div>
                    <p x-show="errors.captcha_answer" x-cloak class="mt-1 text-sm text-red-600 font-medium" x-text="errors.captcha_answer?.[0]"></p>
                    <p class="text-[10px] text-brand-primary/60 font-bold italic tracking-tighter">Please solve this simple math to prove you are human.</p>
                </div>
                @endif

                <div class="flex gap-4 pt-4">
                    <button type="button" @click="step = 2" class="flex-none px-6 py-4 bg-gray-100 text-gray-600 font-bold rounded-2xl hover:bg-gray-200 transition-all">
                        <i class="fas fa-chevron-left"></i>
                    </button>
                    <button type="submit" :disabled="busy" class="flex-grow py-4 bg-brand-primary text-white font-black rounded-2xl shadow-2xl shadow-brand-primary/40 hover:brightness-110 transition-all hover:-translate-y-1 active:scale-[0.98] disabled:opacity-60 disabled:hover:translate-y-0">
                        <span x-show="!busy">Complete Registration <i class="fas fa-shield-check ml-2"></i></span>
                        <span x-show="busy" x-cloak><i class="fas fa-circle-notch fa-spin mr-2"></i> Creating your school…</span>
                    </button>
                </div>
            </div>
        </form>

        <div class="mt-10 text-center">
            <p class="text-[11px] font-bold text-gray-400 uppercase tracking-widest">Already managing an institute?</p>
            <a href="{{ route('login') }}" class="inline-block mt-2 text-sm font-black text-brand-primary hover:brightness-90 transition-all border-b-2 border-brand-primary/10 pb-0.5">
                Sign back into your dashboard &rarr;
            </a>
        </div>
    </div>

    <script>
        function registerWizard(config) {
            return {
                step: config.initialStep,
                totalSteps: 3,
                selectedPlan: config.initialPlan,
                errors: config.initialErrors || {},
                hints: {},
                checking: {},
                formError: '',
                busy: false,
                password: '',
                captcha: config.initialCaptcha,
                captchaAnswer: '',

                get form() { return document.getElementById('registrationForm'); },

                get strength() {
                    const p = this.password;
                    let score = 0;
                    if (p.length >= 8) score++;
                    if (p.length >= 12) score++;
                    if (/[a-z]/.test(p) && /[A-Z]/.test(p)) score++;
                    if (/\d/.test(p)) score++;
                    if (/[^A-Za-z0-9]/.test(p)) score++;

                    if (score <= 2) return { percent: 33, label: 'Weak — add length, a capital, and a number', color: 'bg-red-400', text: 'text-red-500' };
                    if (score <= 3) return { percent: 66, label: 'Good — a symbol would make it stronger', color: 'bg-amber-400', text: 'text-amber-600' };
                    return { percent: 100, label: 'Strong', color: 'bg-emerald-500', text: 'text-emerald-600' };
                },

                payload(extra) {
                    const data = new FormData(this.form);
                    Object.entries(extra || {}).forEach(([k, v]) => data.set(k, v));
                    return data;
                },

                async post(url, extra) {
                    return fetch(url, {
                        method: 'POST',
                        body: this.payload(extra),
                        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                        credentials: 'same-origin',
                    });
                },

                // Gate each step against the REAL server rules, so the user cannot reach step 3
                // only to be told their email was taken back on step 2.
                async next(target) {
                    this.busy = true;
                    this.formError = '';
                    this.errors = {};

                    try {
                        const res = await this.post(config.urls.validateStep, { step: this.step });

                        if (res.ok) {
                            this.step = target;
                        } else if (res.status === 422) {
                            const data = await res.json();
                            this.errors = data.errors || {};
                        } else {
                            this.formError = 'Could not verify those details. Please try again.';
                        }
                    } catch (e) {
                        // Never strand the user on a network blip — let them proceed and have the
                        // final submit be the authority. The server validates everything again anyway.
                        this.step = target;
                    }

                    this.busy = false;
                },

                async checkField(field, value) {
                    value = (value || '').trim();
                    delete this.errors[field];
                    delete this.hints[field];

                    if (value.length < 3) return;

                    this.checking[field] = true;

                    try {
                        const res = await this.post(config.urls.check, { field, value });
                        if (!res.ok) return;

                        const data = await res.json();
                        if (data.available) {
                            this.hints[field] = field === 'school_name' ? data.message : '';
                        } else {
                            this.errors[field] = [data.message];
                        }
                    } catch (e) {
                        // A failed availability probe is advisory only — stay quiet and let the
                        // submit decide rather than showing a scary error for a dropped packet.
                    }

                    this.checking[field] = false;
                },

                async refreshCaptcha() {
                    try {
                        const res = await fetch(config.urls.captcha, { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' });
                        const data = await res.json();
                        this.captcha = data.challenge;
                        this.captchaAnswer = '';
                    } catch (e) { /* keep the old challenge; the server still holds its answer */ }
                },

                async submit() {
                    this.busy = true;
                    this.formError = '';
                    this.errors = {};

                    try {
                        const res = await this.post(this.form.action);

                        if (res.ok) {
                            const data = await res.json();
                            window.location.assign(data.redirect || '/');
                            return; // keep the button spinning through navigation
                        }

                        if (res.status === 422) {
                            const data = await res.json();
                            this.errors = data.errors || {};

                            // Only burn a new captcha when the captcha was the thing that failed.
                            if (this.errors.captcha_answer) {
                                await this.refreshCaptcha();
                            }

                            // Send the user back to the step that actually has the problem.
                            if (['school_name', 'name', 'email', 'phone'].some(f => this.errors[f])) {
                                this.step = 2;
                            } else if (['password', 'captcha_answer'].some(f => this.errors[f])) {
                                this.step = 3;
                            } else if (this.errors.plan_id) {
                                this.step = 1;
                            }
                        } else if (res.status === 419) {
                            window.location.reload(); // expired CSRF — only case we cannot fix in place
                            return;
                        } else if (res.status === 429) {
                            this.formError = 'Too many attempts. Please wait a moment and try again.';
                        } else {
                            this.formError = 'An unexpected error occurred. Please try again.';
                        }
                    } catch (e) {
                        this.formError = 'Could not reach the server. Check your connection and try again.';
                    }

                    this.busy = false;
                },
            };
        }
    </script>

    <style>
        [x-cloak] {
            display: none !important;
        }

        /* Premium Scrollbars for long plan lists */
        .premium-scrollbar::-webkit-scrollbar {
            width: 4px;
        }

        .premium-scrollbar::-webkit-scrollbar-track {
            background: transparent;
        }

        .premium-scrollbar::-webkit-scrollbar-thumb {
            background: var(--brand-primary-light);
            border-radius: 10px;
        }

        input::placeholder {
            color: #cbd5e1;
            font-weight: 500;
        }
    </style>
</x-guest-layout>