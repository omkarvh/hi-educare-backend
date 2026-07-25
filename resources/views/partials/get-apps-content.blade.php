{{--
    "Get the Apps" drawer — content (lazy-loaded by partials/get-apps-drawer).
    $apps: audience-filtered card data from App\Support\AppDistribution::appsFor().

    QR strategy: Android cards get one QR — the Play Store link when set
    (public, durable), otherwise a temporary signed download URL (the scanning
    phone has no panel session). Windows installers get no QR: they are
    downloaded on the PC itself.
--}}
@php
    // Branded logo/name: per-school for school users and portal parents
    // (via the active child's school), platform brand otherwise.
    $brandLogo = null;
    try {
        $school = auth()->user()?->school;
        if (!$school && session()->has('active_student_id')) {
            $school = \App\Models\Student::with('school')->find(session('active_student_id'))?->school;
        }
        $brand     = app(\App\Services\BrandingService::class)->resolveCached($school);
        $brandLogo = $brand['logo_url'] ?? null;
    } catch (\Throwable $e) {
        // Branding is cosmetic — the FA icon fallback below always works.
    }

    // Apps that are white-labeled by dynamic branding (show the branded logo).
    $brandedApps = ['parent', 'staff', 'driver'];

    $qrSvg = function (?string $url) {
        if (!$url) return null;
        try {
            return \SimpleSoftwareIO\QrCode\Facades\QrCode::format('svg')->size(106)->margin(0)->generate($url);
        } catch (\Throwable $e) {
            return null;
        }
    };
@endphp

@forelse ($apps as $appKey => $app)
    <div class="pw-apps-card">
        <div class="pw-apps-card-head">
            @if ($brandLogo && in_array($appKey, $brandedApps))
                <img src="{{ $brandLogo }}" alt="" class="pw-apps-logo">
            @else
                <span class="pw-apps-logo-fa"><i class="{{ $app['icon'] }}"></i></span>
            @endif
            <div>
                <h5>{{ $app['label'] }}</h5>
                @php $apk = $app['releases']['android_apk'] ?? null; $exe = $app['releases']['windows_exe'] ?? null; @endphp
                @if ($apk || $exe)
                    <span class="pw-apps-ver">
                        @if ($apk) v{{ $apk->version ?: '—' }} · {{ $apk->humanSize() }} @endif
                        @if ($exe) {{ $apk ? ' · ' : '' }}Windows {{ $exe->version ? 'v' . $exe->version : '' }} · {{ $exe->humanSize() }} @endif
                    </span>
                @endif
            </div>
        </div>

        <p class="pw-apps-blurb">{{ $app['blurb'] }}</p>

        @php $notes = $apk?->release_notes ?: $exe?->release_notes; @endphp
        @if ($notes)
            <div class="pw-apps-notes"><i class="fas fa-info-circle mr-1"></i>{{ Str::limit($notes, 160) }}</div>
        @endif

        @php
            $qrUrl = null;
            if ($app['play_url'] !== '') {
                $qrUrl = $app['play_url'];
                $qrLabel = 'Scan to open the Play Store';
            } elseif ($apk) {
                $qrUrl = URL::temporarySignedRoute('downloads.app.qr', now()->addHours(6), [
                    'appKey' => $appKey, 'platform' => 'android_apk',
                ]);
                $qrLabel = 'Scan with your phone to download (link valid 6 h)';
            }
            $qr = $qrSvg($qrUrl);
        @endphp

        <div class="pw-apps-row">
            <div class="pw-apps-actions">
                @if ($apk)
                    <a class="pw-apps-btn pw-apps-btn-apk" href="{{ route('downloads.app', [$appKey, 'android_apk']) }}">
                        <i class="fab fa-android"></i> Download APK <small>({{ $apk->humanSize() }})</small>
                    </a>
                @endif
                @if ($exe)
                    <a class="pw-apps-btn pw-apps-btn-exe" href="{{ route('downloads.app', [$appKey, 'windows_exe']) }}">
                        <i class="fab fa-windows"></i> Download for Windows <small>({{ $exe->humanSize() }})</small>
                    </a>
                @endif
                @if ($app['play_url'] !== '')
                    <a class="pw-apps-btn pw-apps-btn-play" href="{{ $app['play_url'] }}" target="_blank" rel="noopener">
                        <i class="fab fa-google-play"></i> Get it on Google Play
                    </a>
                @endif
                @if ($app['appstore_url'] !== '')
                    <a class="pw-apps-btn pw-apps-btn-ios" href="{{ $app['appstore_url'] }}" target="_blank" rel="noopener">
                        <i class="fab fa-apple"></i> Download on the App Store
                    </a>
                @endif
            </div>

            @if ($qr)
                <div class="pw-apps-qr">
                    {!! $qr !!}
                    <span class="pw-apps-qr-label">{{ $qrLabel }}</span>
                </div>
            @endif
        </div>
    </div>
@empty
    <div class="pw-apps-empty">
        <i class="fas fa-box-open"></i>
        No apps are available for download yet.
    </div>
@endforelse
