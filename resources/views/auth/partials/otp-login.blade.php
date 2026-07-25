{{--
    Passwordless OTP login — shared across auth.login and all auth.login_variants.*

    The backend for this (OtpPasswordlessController, OtpLoginService, the four
    otp-login.* routes, the per-school `otp_enabled` column and the platform-wide
    `otp_enabled_for_schools` setting) was fully built and working, but NO login view
    ever rendered it — $otpLoginEnabled was computed, passed to the view, and ignored by
    all five. This partial is the missing entry point.

    Self-contained by necessity: the five host views do not share a CSS system (the
    default login is hand-written CSS, the variants are Tailwind, mostly dark). So this
    ships its own scoped styles under .otpx and renders as an overlay, which means it
    drops into any host without touching that host's layout. Hosts theme it by setting
    the --otpx-* custom properties; the fallbacks below are a neutral light theme.

    Requires: $otpLoginEnabled (bool), provided by AuthenticatedSessionController::create().
--}}

@php
    // Stage is derived from PERSISTENT session keys, not flashes, so a page reload in the
    // middle of the flow resumes where the user was instead of silently resetting to step 1.
    $otpAccounts = session('otp_passwordless_accounts');
    $otpStage = $otpAccounts
        ? 'picker'
        : (session('otp_passwordless_user_id') ? 'code' : 'identifier');

    // Auto-open when the user is mid-flow, or when a submission bounced back with an error.
    $otpOpen = $otpStage !== 'identifier'
        || $errors->has('identifier')
        || $errors->has('otp');

    $otpCooldown = session('otp_resend_cooldown');
    $otpCooldownLeft = ($otpCooldown && now()->isBefore($otpCooldown))
        ? (int) now()->diffInSeconds($otpCooldown)
        : 0;
@endphp

<div class="otpx" data-otpx-open="{{ $otpOpen ? '1' : '0' }}">

    {{-- Say "OTP". Users know that word — it is what their bank, their telco and every other app
         calls it. "One-time code" is a literal translation nobody actually uses. --}}
    <button type="button" class="otpx-trigger" data-otpx-action="open">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
        <span>Sign in with OTP</span>
    </button>

    <div class="otpx-overlay" data-otpx-overlay hidden>
        <div class="otpx-panel" role="dialog" aria-modal="true" aria-labelledby="otpx-title">

            <form method="POST" action="{{ route('otp-login.cancel') }}" class="otpx-close-form">
                @csrf
                {{-- A real POST, not a JS-only close: the flow's session keys must actually be
                     cleared, otherwise reopening the page drops the user back into the OTP step. --}}
                <button type="submit" class="otpx-close" aria-label="Close">&times;</button>
            </form>

            {{-- ── Step 1: identifier ─────────────────────────────────────────── --}}
            @if ($otpStage === 'identifier')
                <h2 class="otpx-title" id="otpx-title">Sign in with OTP</h2>
                <p class="otpx-sub">Enter your registered mobile number or email and we'll send you an OTP. No password needed.</p>

                <form method="POST" action="{{ route('otp-login.request') }}">
                    @csrf
                    <label class="otpx-label" for="otpx-identifier">Mobile number or email</label>
                    <input
                        id="otpx-identifier"
                        class="otpx-input"
                        type="text"
                        name="identifier"
                        value="{{ old('identifier') }}"
                        placeholder="e.g. 9876543210"
                        autocomplete="tel"
                        required
                        autofocus
                    />
                    @error('identifier')
                        <p class="otpx-error">{{ $message }}</p>
                    @enderror

                    <button type="submit" class="otpx-btn">Send OTP</button>
                </form>

            {{-- ── Step 1b: this identifier belongs to more than one school ────── --}}
            @elseif ($otpStage === 'picker')
                <h2 class="otpx-title" id="otpx-title">Choose your account</h2>
                <p class="otpx-sub">This mobile number is registered at more than one school. Pick the one you want to sign in to.</p>

                <form method="POST" action="{{ route('otp-login.select') }}">
                    @csrf
                    <div class="otpx-accounts">
                        @foreach ($otpAccounts as $account)
                            <button type="submit" name="user_id" value="{{ $account['user_id'] }}" class="otpx-account">
                                <span class="otpx-account-school">{{ $account['school_name'] }}</span>
                                <span class="otpx-account-role">{{ ucfirst(str_replace('_', ' ', $account['user_type'])) }}</span>
                            </button>
                        @endforeach
                    </div>
                    @error('identifier')
                        <p class="otpx-error">{{ $message }}</p>
                    @enderror
                </form>

            {{-- ── Step 2: enter the code ─────────────────────────────────────── --}}
            @else
                <h2 class="otpx-title" id="otpx-title">Enter OTP</h2>
                <p class="otpx-sub">
                    @if (session('otp_masked'))
                        OTP sent via {{ session('otp_channels', 'SMS') }} to <strong>{{ session('otp_masked') }}</strong>.
                    @else
                        We've sent an OTP to your registered mobile number.
                    @endif
                </p>

                <form method="POST" action="{{ route('otp-login.verify') }}">
                    @csrf
                    <label class="otpx-label" for="otpx-code">OTP</label>
                    <input
                        id="otpx-code"
                        class="otpx-input otpx-code"
                        type="text"
                        name="otp"
                        inputmode="numeric"
                        autocomplete="one-time-code"
                        placeholder="••••••"
                        maxlength="8"
                        required
                        autofocus
                    />
                    @error('otp')
                        <p class="otpx-error">{{ $message }}</p>
                    @enderror

                    <button type="submit" class="otpx-btn">Verify &amp; Sign In</button>
                </form>

                <form method="POST" action="{{ route('otp-login.resend-web') }}" class="otpx-resend-form">
                    @csrf
                    <button type="submit" class="otpx-link" data-otpx-resend data-otpx-cooldown="{{ $otpCooldownLeft }}">
                        Resend OTP
                    </button>
                </form>
            @endif

            <form method="POST" action="{{ route('otp-login.cancel') }}">
                @csrf
                <button type="submit" class="otpx-link otpx-back">Use my password instead</button>
            </form>
        </div>
    </div>
</div>

<style>
    /* Scoped under .otpx so nothing here can leak into the five very different host
       layouts. Hosts override the --otpx-* vars to match their own palette. */
    .otpx {
        --otpx-accent: var(--otpx-accent-override, #f26a0f);
        --otpx-accent-contrast: #fff;
        --otpx-fg: #1a1a2e;
        --otpx-muted: #6b7280;
        --otpx-surface: #fff;
        --otpx-input-bg: #fff;
        --otpx-border: #e5e7eb;
        --otpx-radius: 14px;
        --otpx-danger: #b91c1c;
    }

    .otpx-trigger {
        width: 100%;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        padding: 12px 16px;
        margin-top: 14px;
        cursor: pointer;
        font: inherit;
        font-size: .92rem;
        font-weight: 700;
        color: var(--otpx-accent);
        background: transparent;
        border: 1.5px solid var(--otpx-border);
        border-radius: var(--otpx-radius);
        transition: border-color .18s, background-color .18s;
    }
    .otpx-trigger:hover { border-color: var(--otpx-accent); background: color-mix(in srgb, var(--otpx-accent) 7%, transparent); }
    .otpx-trigger svg { width: 18px; height: 18px; fill: none; stroke: currentColor; stroke-width: 2; stroke-linecap: round; }

    .otpx-overlay {
        position: fixed;
        inset: 0;
        z-index: 9999;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 20px;
        background: rgba(15, 23, 42, .55);
        -webkit-backdrop-filter: blur(4px);
        backdrop-filter: blur(4px);
    }
    .otpx-overlay[hidden] { display: none; }

    .otpx-panel {
        position: relative;
        width: 100%;
        max-width: 400px;
        max-height: 90vh;
        overflow-y: auto;
        padding: 30px 28px 24px;
        border-radius: 24px;
        background: var(--otpx-surface);
        color: var(--otpx-fg);
        box-shadow: 0 24px 60px rgba(0, 0, 0, .3);
        text-align: left;
        /* Host pages are a mix of font stacks; inherit rather than impose one. */
        font-family: inherit;
    }

    .otpx-close-form { position: absolute; top: 12px; right: 14px; margin: 0; }
    .otpx-close {
        border: 0; background: transparent; cursor: pointer;
        font-size: 1.7rem; line-height: 1; color: var(--otpx-muted); padding: 4px 8px;
    }
    .otpx-close:hover { color: var(--otpx-fg); }

    .otpx-title { margin: 0 0 6px; font-size: 1.4rem; font-weight: 800; color: var(--otpx-fg); }
    .otpx-sub { margin: 0 0 20px; font-size: .88rem; line-height: 1.5; color: var(--otpx-muted); }
    .otpx-sub strong { color: var(--otpx-fg); }

    .otpx-label { display: block; margin-bottom: 7px; font-size: .82rem; font-weight: 700; color: var(--otpx-fg); }

    .otpx-input {
        width: 100%;
        padding: 13px 15px;
        font: inherit;
        font-size: 1rem;
        color: var(--otpx-fg);
        background: var(--otpx-input-bg);
        border: 1.5px solid var(--otpx-border);
        border-radius: var(--otpx-radius);
        outline: none;
        transition: border-color .18s, box-shadow .18s;
    }
    .otpx-input:focus {
        border-color: var(--otpx-accent);
        box-shadow: 0 0 0 4px color-mix(in srgb, var(--otpx-accent) 15%, transparent);
    }
    .otpx-code { letter-spacing: .45em; text-align: center; font-size: 1.3rem; font-weight: 700; }

    .otpx-btn {
        width: 100%;
        margin-top: 16px;
        padding: 13px 20px;
        cursor: pointer;
        font: inherit;
        font-size: 1rem;
        font-weight: 700;
        color: var(--otpx-accent-contrast);
        background: var(--otpx-accent);
        border: 0;
        border-radius: 40px;
        transition: filter .18s, transform .18s;
    }
    .otpx-btn:hover { filter: brightness(1.08); }
    .otpx-btn:active { transform: translateY(1px); }
    .otpx-btn[disabled] { opacity: .6; cursor: not-allowed; }

    .otpx-accounts { display: flex; flex-direction: column; gap: 10px; }
    .otpx-account {
        display: flex; flex-direction: column; gap: 2px;
        width: 100%; padding: 14px 16px;
        cursor: pointer; text-align: left; font: inherit;
        background: var(--otpx-input-bg);
        border: 1.5px solid var(--otpx-border);
        border-radius: var(--otpx-radius);
        transition: border-color .18s, background-color .18s;
    }
    .otpx-account:hover { border-color: var(--otpx-accent); background: color-mix(in srgb, var(--otpx-accent) 7%, transparent); }
    .otpx-account-school { font-size: .95rem; font-weight: 700; color: var(--otpx-fg); }
    .otpx-account-role { font-size: .78rem; color: var(--otpx-muted); }

    .otpx-error { margin: 8px 0 0; font-size: .82rem; font-weight: 600; color: var(--otpx-danger); }

    .otpx-resend-form { margin: 0; }
    .otpx-link {
        display: block; width: 100%; margin-top: 14px; padding: 4px;
        cursor: pointer; font: inherit; font-size: .85rem; font-weight: 700;
        color: var(--otpx-accent); background: transparent; border: 0;
    }
    .otpx-link:hover { text-decoration: underline; }
    .otpx-link[disabled] { color: var(--otpx-muted); cursor: not-allowed; text-decoration: none; }
    .otpx-back { color: var(--otpx-muted); font-weight: 600; }

    @media (max-width: 480px) {
        .otpx-panel { padding: 26px 20px 20px; border-radius: 20px; }
    }
</style>

<script>
(function () {
    var wrap = document.querySelector('.otpx');
    if (!wrap) return;

    var overlay = wrap.querySelector('[data-otpx-overlay]');

    function open() {
        overlay.hidden = false;
        var focusable = overlay.querySelector('input, button');
        if (focusable) focusable.focus();
    }

    wrap.querySelectorAll('[data-otpx-action="open"]').forEach(function (btn) {
        btn.addEventListener('click', open);
    });

    // Reopen automatically when the server bounced us back mid-flow (an OTP was sent, an
    // account must be picked, or a code was wrong). Without this the redirect would land
    // on the password form and the user would have no idea their code had been sent.
    if (wrap.dataset.otpxOpen === '1') open();

    // Resend cooldown. The server enforces this for real (OtpLoginService::setResendCooldown);
    // this only reflects the remaining time so the button isn't a trap that fails on click.
    var resend = wrap.querySelector('[data-otpx-resend]');
    if (resend) {
        var left = parseInt(resend.dataset.otpxCooldown, 10) || 0;
        var label = resend.textContent.trim();

        if (left > 0) {
            resend.disabled = true;
            var tick = setInterval(function () {
                left -= 1;
                if (left <= 0) {
                    clearInterval(tick);
                    resend.disabled = false;
                    resend.textContent = label;
                } else {
                    resend.textContent = label + ' in ' + left + 's';
                }
            }, 1000);
            resend.textContent = label + ' in ' + left + 's';
        }
    }
})();
</script>
