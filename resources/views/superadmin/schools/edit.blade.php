@extends('adminlte::page')
@section('title', 'Edit School')

@section('content_header')
<div class="d-flex flex-wrap align-items-center justify-content-between">
    <div>
        <h3 class="mb-0">Edit School</h3>
        <small class="text-muted">{{ $school->name }} — subscription, features, domain &amp; branding</small>
    </div>
    <a href="{{ route('superadmin.schools.index') }}" class="btn sce-btn-ghost">
        <i class="fas fa-arrow-left mr-1"></i> Back to Schools
    </a>
</div>
@stop

@section('content')

@if (session('error'))
<div class="alert alert-danger alert-dismissible fade show">
    <button type="button" class="close" data-dismiss="alert">&times;</button>
    <i class="fas fa-ban"></i> {{ session('error') }}
</div>
@endif

@if (session('success'))
<div class="alert alert-success alert-dismissible fade show">
    <button type="button" class="close" data-dismiss="alert">&times;</button>
    <i class="fas fa-check-circle"></i> {{ session('success') }}
</div>
@endif

@if ($errors->any())
<div class="alert alert-danger">
    <ul class="mb-0 pl-3">
        @foreach ($errors->all() as $error)
        <li>{{ $error }}</li>
        @endforeach
    </ul>
</div>
@endif

@php
    // Right-rail overview helpers.
    $ovStatus = old('status', $school->status);
    $statusChip = ['active' => 'sce-chip-green', 'inactive' => 'sce-chip-gray', 'suspended' => 'sce-chip-red'][$ovStatus] ?? 'sce-chip-gray';
    $endsAt = $school->subscription_ends_at;
    $daysLeft = $endsAt ? (int) now()->startOfDay()->diffInDays($endsAt->copy()->startOfDay(), false) : null;
@endphp

<div class="row">
    {{-- ============ Main form column ============ --}}
    <div class="col-lg-8">
        <form method="POST" action="{{ route('superadmin.schools.update', $school->id) }}" enctype="multipart/form-data">
            @csrf
            @method('PUT')

            {{-- Section: School Identity --}}
            <section class="sce-section">
                <div class="sce-section-head">
                    <span class="sce-ico"><i class="fas fa-school"></i></span>
                    <div>
                        <h4 class="sce-section-title">School Identity</h4>
                        <p class="sce-section-sub">Primary details and the main admin contact.</p>
                    </div>
                </div>
                <div class="sce-section-body">
                    <div class="row">
                        <div class="form-group col-md-6">
                            <label class="sce-label" for="name">School Name <span class="sce-req">*</span></label>
                            <input type="text" id="name" name="name" class="form-control sce-input" value="{{ old('name', $school->name) }}" required>
                        </div>
                        <div class="form-group col-md-6">
                            <label class="sce-label" for="slug">School Slug (URL Identifier) <span class="sce-req">*</span></label>
                            <input type="text" id="slug" name="slug" class="form-control sce-input" value="{{ old('slug', $school->slug) }}" required>
                            <small class="sce-hint">Used for public links (e.g. /apply/<b>your-slug</b>). Must be unique — changing it breaks links already shared with parents.</small>
                        </div>
                        <div class="form-group col-md-6">
                            <label class="sce-label" for="email">School Admin Email <span class="sce-req">*</span></label>
                            <input type="email" id="email" name="email" class="form-control sce-input" value="{{ old('email', $school->email) }}" required>
                        </div>
                        <div class="form-group col-md-6">
                            <label class="sce-label" for="phone">School / Admin Mobile Number</label>
                            <input type="text" id="phone" name="phone" class="form-control sce-input" value="{{ old('phone', $school->phone) }}" placeholder="e.g. +1 234 567 8900">
                        </div>
                    </div>
                </div>
            </section>

            {{-- Section: Subscription & Status --}}
            <section class="sce-section">
                <div class="sce-section-head">
                    <span class="sce-ico"><i class="fas fa-rocket"></i></span>
                    <div>
                        <h4 class="sce-section-title">Subscription &amp; Status</h4>
                        <p class="sce-section-sub">Account state, plan and renewal date.</p>
                    </div>
                    @if(!is_null($daysLeft))
                        @if($daysLeft < 0)
                            <span class="sce-chip sce-chip-red ml-auto"><i class="fas fa-exclamation-circle"></i> Expired {{ abs($daysLeft) }}d ago</span>
                        @elseif($daysLeft <= 30)
                            <span class="sce-chip sce-chip-amber ml-auto"><i class="far fa-clock"></i> {{ $daysLeft }} days left</span>
                        @else
                            <span class="sce-chip sce-chip-green ml-auto"><i class="far fa-check-circle"></i> {{ $daysLeft }} days left</span>
                        @endif
                    @endif
                </div>
                <div class="sce-section-body">
                    <div class="row">
                        <div class="form-group col-md-4">
                            <label class="sce-label" for="status">Account Status <span class="sce-req">*</span></label>
                            <select id="status" class="form-control sce-select" name="status">
                                <option value="active" {{ old('status', $school->status) == 'active' ? 'selected' : '' }}>Active</option>
                                <option value="inactive" {{ old('status', $school->status) == 'inactive' ? 'selected' : '' }}>Inactive</option>
                                <option value="suspended" {{ old('status', $school->status) == 'suspended' ? 'selected' : '' }}>Suspended</option>
                            </select>
                        </div>
                        <div class="form-group col-md-4">
                            <label class="sce-label" for="plan_id">Subscription Plan <span class="sce-req">*</span></label>
                            <select id="plan_id" class="form-control sce-select" name="plan_id" required>
                                @foreach($plans as $plan)
                                <option value="{{ $plan->id }}" {{ old('plan_id', $school->plan_id) == $plan->id ? 'selected' : '' }}>
                                    {{ $plan->name }} (Up to {{ $plan->max_students }} Students)
                                </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-group col-md-4">
                            <label class="sce-label" for="subscription_ends_at">Subscription Ends At</label>
                            <input type="date" id="subscription_ends_at" class="form-control sce-input" name="subscription_ends_at" value="{{ old('subscription_ends_at', $school->subscription_ends_at ? $school->subscription_ends_at->format('Y-m-d') : '') }}">
                        </div>
                    </div>
                </div>
            </section>

            {{-- Section: Feature Control --}}
            <section class="sce-section">
                <div class="sce-section-head">
                    <span class="sce-ico"><i class="fas fa-sliders-h"></i></span>
                    <div>
                        <h4 class="sce-section-title">Feature Control</h4>
                        <p class="sce-section-sub">Platform-level switches for this school.</p>
                    </div>
                </div>
                <div class="sce-section-body">
                    <div class="sce-toggle-row">
                        <div>
                            <p class="sce-toggle-name"><i class="fas fa-credit-card mr-1 text-muted"></i> Online Fee Payments</p>
                            <p class="sce-toggle-desc">Allows the school admin to configure a payment gateway for parents.</p>
                        </div>
                        <div class="sce-toggle-ctl custom-control custom-switch custom-switch-lg">
                            <input type="hidden" name="online_fee_payment_enabled" value="0">
                            <input type="checkbox" class="custom-control-input" id="online_fee_payment_enabled" name="online_fee_payment_enabled" value="1" {{ old('online_fee_payment_enabled', $school->online_fee_payment_enabled) ? 'checked' : '' }}>
                            <label class="custom-control-label" for="online_fee_payment_enabled"></label>
                        </div>
                    </div>
                    <div class="sce-toggle-row">
                        <div>
                            <p class="sce-toggle-name"><i class="fas fa-sms mr-1 text-muted"></i> SMS Notifications</p>
                            <p class="sce-toggle-desc">Allows SMS alerts through the platform's default SMS provider. The school's own custom SMS gateway works regardless of this switch.</p>
                        </div>
                        <div class="sce-toggle-ctl custom-control custom-switch custom-switch-lg">
                            <input type="hidden" name="sms_notifications_enabled" value="0">
                            <input type="checkbox" class="custom-control-input" id="sms_notifications_enabled" name="sms_notifications_enabled" value="1" {{ old('sms_notifications_enabled', $school->sms_notifications_enabled) ? 'checked' : '' }}>
                            <label class="custom-control-label" for="sms_notifications_enabled"></label>
                        </div>
                    </div>
                    <div class="sce-toggle-row">
                        <div>
                            <p class="sce-toggle-name"><i class="fas fa-envelope mr-1 text-muted"></i> Email Notifications (Platform SMTP)</p>
                            <p class="sce-toggle-desc">Allows notification emails through the platform's default SMTP. The school's own SMTP works regardless. Login credentials, OTP and password-reset emails are never blocked.</p>
                        </div>
                        <div class="sce-toggle-ctl custom-control custom-switch custom-switch-lg">
                            <input type="hidden" name="mail_notifications_enabled" value="0">
                            <input type="checkbox" class="custom-control-input" id="mail_notifications_enabled" name="mail_notifications_enabled" value="1" {{ old('mail_notifications_enabled', $school->mail_notifications_enabled) ? 'checked' : '' }}>
                            <label class="custom-control-label" for="mail_notifications_enabled"></label>
                        </div>
                    </div>
                </div>
            </section>

            {{-- Section: Module Overrides --}}
            <section class="sce-section">
                <div class="sce-section-head">
                    <span class="sce-ico"><i class="fas fa-th-large"></i></span>
                    <div>
                        <h4 class="sce-section-title">Module Overrides</h4>
                        <p class="sce-section-sub">Tick a module to <b>disable</b> it for this school specifically, even if their plan includes it.</p>
                    </div>
                </div>
                <div class="sce-section-body">
                    @php
                        $planFeatures = is_array($school->plan?->features) ? $school->plan->features : [];
                        $restrictedModules = is_array($school->restricted_modules) ? $school->restricted_modules : [];
                    @endphp
                    <div class="sce-mod-grid mb-3">
                        @foreach(config('modules') as $key => $module)
                        @if(!$module['is_core'])
                        <label class="sce-mod" for="restrict_{{ $key }}">
                            <input type="checkbox" name="restricted_modules[]" id="restrict_{{ $key }}" value="{{ $key }}" {{ in_array($key, old('restricted_modules', $restrictedModules)) ? 'checked' : '' }}>
                            <span class="sce-mod-box"><i class="fas fa-ban"></i></span>
                            <span class="sce-mod-body">
                                <span class="sce-mod-name">{{ $module['name'] }}</span>
                                @if(!in_array($key, $planFeatures))
                                <span class="sce-mod-warn"><i class="fas fa-exclamation-triangle mr-1"></i>Not in current plan</span>
                                @endif
                            </span>
                        </label>
                        @endif
                        @endforeach
                    </div>
                </div>
            </section>

            {{-- Section: Custom Domain & White-Labeling (exclusive) --}}
            <section class="sce-section sce-premium">
                <div class="sce-section-head">
                    <span class="sce-ico"><i class="fas fa-globe"></i></span>
                    <div>
                        <h4 class="sce-section-title">Custom Domain &amp; White-Labeling <span class="sce-excl-badge"><i class="fas fa-crown mr-1"></i>Exclusive</span></h4>
                        <p class="sce-section-sub">Serve this school's portal on their own domain with their own login design.</p>
                    </div>
                </div>
                <div class="sce-section-body">
                    <div class="row">
                        <div class="form-group col-md-7">
                            <label class="sce-label" for="custom_domain">Custom Domain / Subdomain</label>
                            <div class="input-group sce-domain-group">
                                <div class="input-group-prepend">
                                    <span class="input-group-text"><i class="fas fa-link"></i></span>
                                </div>
                                <input type="text" id="custom_domain" name="custom_domain" class="form-control sce-input" value="{{ old('custom_domain', $school->custom_domain) }}" placeholder="portal.yourschool.com">
                            </div>
                            <small class="sce-hint">Leave empty to use the system default URL. Once DNS + SSL are configured, set the status to <b>Active</b>.</small>
                        </div>
                        <div class="form-group col-md-5">
                            <label class="sce-label" for="domain_status">Domain Status</label>
                            <select id="domain_status" class="form-control sce-select" name="domain_status">
                                <option value="pending" {{ old('domain_status', $school->domain_status) == 'pending' ? 'selected' : '' }}>⏳ Pending Setup</option>
                                <option value="active" {{ old('domain_status', $school->domain_status) == 'active' ? 'selected' : '' }}>🟢 Active (Live)</option>
                                <option value="failed" {{ old('domain_status', $school->domain_status) == 'failed' ? 'selected' : '' }}>🔴 Validation Failed</option>
                            </select>
                        </div>
                        <div class="form-group col-12">
                            <button type="button" class="sce-guide-btn" data-sdg-open>
                                <i class="fas fa-book-open"></i> Open the Domain Setup Guide
                                <span class="text-muted font-weight-normal">— DNS records · Nginx · Apache · Wildcard · SSL</span>
                            </button>
                        </div>
                    </div>

                    <hr style="border-color:#f3f4f6; margin: 6px 0 16px;">

                    <div class="form-group">
                        <label class="sce-label">Login Design Style</label>
                        @include('superadmin.partials._login_style_picker', [
                            'name'     => 'login_style',
                            'selected' => old('login_style', $school->login_style),
                        ])
                        <small class="sce-hint mt-2">Applies on this school's custom-domain login page. Live Preview shows the design with platform branding; on the school's domain it uses their own logo and name.</small>

                        @include('superadmin.partials._custom_login_builder', [
                            'fieldPrefix' => 'custom_login_config',
                            'config'      => old('custom_login_config', $school->custom_login_config ?? []),
                        ])
                    </div>

                    <hr style="border-color:#f3f4f6; margin: 6px 0 16px;">

                    {{-- Per-school Firebase push config (white-label / Tier B) --}}
                    @php $fcm = old('fcm_app_config', optional($school->fcmConfig)->app_config ?? []); @endphp
                    <div class="form-group">
                        <label class="sce-label mb-1"><i class="fas fa-bell mr-1"></i> Own App Push Notifications (Firebase)</label>
                        <p class="sce-hint mt-0 mb-2">
                            For schools that publish their <b>own app package name</b> on their own store account.
                            Register that package inside the platform Firebase project, then paste <b>its</b>
                            App ID &amp; API Key here. The app is configured from the backend at login — nothing is
                            baked into the build. Leave blank to use the platform-default app config.
                        </p>

                        <div class="custom-control custom-switch mb-3">
                            <input type="checkbox" class="custom-control-input" id="fcm_config_active" name="fcm_app_config[is_active]" value="1"
                                {{ old('fcm_app_config.is_active', optional($school->fcmConfig)->is_active ?? true) ? 'checked' : '' }}>
                            <label class="custom-control-label" for="fcm_config_active">Use this school's own Firebase app config</label>
                        </div>

                        <div class="row">
                            <div class="col-12">
                                <div class="sce-label text-uppercase" style="font-size:.72rem;letter-spacing:.04em;opacity:.75;">
                                    <i class="fas fa-mobile-alt mr-1"></i> Parent / Student app package
                                </div>
                            </div>
                            <div class="form-group col-md-6">
                                <label class="sce-label" for="fcm_app_id">App ID <span class="text-muted">(per package)</span></label>
                                <input type="text" id="fcm_app_id" name="fcm_app_config[appId]" class="form-control sce-input"
                                    value="{{ $fcm['appId'] ?? '' }}" placeholder="1:250000000000:android:abc123...">
                            </div>
                            <div class="form-group col-md-6">
                                <label class="sce-label" for="fcm_api_key">API Key <span class="text-muted">(per package)</span></label>
                                <input type="text" id="fcm_api_key" name="fcm_app_config[apiKey]" class="form-control sce-input"
                                    value="{{ $fcm['apiKey'] ?? '' }}" placeholder="AIza...">
                            </div>

                            <div class="col-12">
                                <div class="sce-label text-uppercase" style="font-size:.72rem;letter-spacing:.04em;opacity:.75;">
                                    <i class="fas fa-user-tie mr-1"></i> Staff app package
                                    <span class="text-muted text-lowercase" style="letter-spacing:0;">— only if the school also ships its own staff app</span>
                                </div>
                            </div>
                            <div class="form-group col-md-6">
                                <label class="sce-label" for="fcm_staff_app_id">Staff App ID</label>
                                <input type="text" id="fcm_staff_app_id" name="fcm_app_config[staff][appId]" class="form-control sce-input"
                                    value="{{ $fcm['staff']['appId'] ?? '' }}" placeholder="inherits the App ID above">
                            </div>
                            <div class="form-group col-md-6">
                                <label class="sce-label" for="fcm_staff_api_key">Staff API Key</label>
                                <input type="text" id="fcm_staff_api_key" name="fcm_app_config[staff][apiKey]" class="form-control sce-input"
                                    value="{{ $fcm['staff']['apiKey'] ?? '' }}" placeholder="inherits the API Key above">
                            </div>

                            <div class="col-12">
                                <div class="sce-label text-uppercase" style="font-size:.72rem;letter-spacing:.04em;opacity:.75;">
                                    <i class="fas fa-bus mr-1"></i> Driver app package
                                    <span class="text-muted text-lowercase" style="letter-spacing:0;">— needed for bus trip reminders to reach drivers</span>
                                </div>
                            </div>
                            <div class="form-group col-md-6">
                                <label class="sce-label" for="fcm_driver_app_id">Driver App ID</label>
                                <input type="text" id="fcm_driver_app_id" name="fcm_app_config[driver][appId]" class="form-control sce-input"
                                    value="{{ $fcm['driver']['appId'] ?? '' }}" placeholder="inherits the App ID above">
                            </div>
                            <div class="form-group col-md-6">
                                <label class="sce-label" for="fcm_driver_api_key">Driver API Key</label>
                                <input type="text" id="fcm_driver_api_key" name="fcm_app_config[driver][apiKey]" class="form-control sce-input"
                                    value="{{ $fcm['driver']['apiKey'] ?? '' }}" placeholder="inherits the API Key above">
                            </div>

                            <div class="col-12"><hr class="mt-0 mb-3"></div>
                            <div class="form-group col-md-4">
                                <label class="sce-label" for="fcm_sender_id">Messaging Sender ID</label>
                                <input type="text" id="fcm_sender_id" name="fcm_app_config[messagingSenderId]" class="form-control sce-input"
                                    value="{{ $fcm['messagingSenderId'] ?? '' }}" placeholder="inherits platform default">
                            </div>
                            <div class="form-group col-md-4">
                                <label class="sce-label" for="fcm_project_id">Project ID</label>
                                <input type="text" id="fcm_project_id" name="fcm_app_config[projectId]" class="form-control sce-input"
                                    value="{{ $fcm['projectId'] ?? '' }}" placeholder="inherits platform default">
                            </div>
                            <div class="form-group col-md-4">
                                <label class="sce-label" for="fcm_storage_bucket">Storage Bucket</label>
                                <input type="text" id="fcm_storage_bucket" name="fcm_app_config[storageBucket]" class="form-control sce-input"
                                    value="{{ $fcm['storageBucket'] ?? '' }}" placeholder="optional">
                            </div>
                        </div>
                        <small class="sce-hint">
                            <i class="fas fa-info-circle mr-1"></i> Sender ID / Project ID / Storage Bucket are shared across the
                            Firebase project — leave them blank to inherit the platform defaults. Sending uses the platform
                            service account, so no separate key is needed here. A school with its own apps publishes
                            <b>two</b> packages, so register both in the Firebase project and give each its own App ID above;
                            staff logins receive the staff pair, parent/student logins the first one.
                        </small>
                    </div>
                </div>
            </section>

            {{-- Sticky action bar --}}
            <div class="sce-actionbar">
                <span class="sce-actionbar-hint"><i class="fas fa-info-circle mr-1"></i> Changes apply immediately — the school does not need to log out.</span>
                @if(config('app.demo_mode'))
                <button type="button" class="btn sce-btn-primary" disabled title="Saving is disabled in demo mode for security" style="filter:grayscale(.5);">
                    <i class="fas fa-lock mr-1"></i> Update disabled in demo mode
                </button>
                @else
                <button type="submit" class="btn sce-btn-primary">
                    <i class="fas fa-save mr-1"></i> Update School Details
                </button>
                @endif
            </div>
        </form>
    </div>

    {{-- ============ Right rail: overview & tips ============ --}}
    <div class="col-lg-4">
        <div class="sce-side">
            <div class="sce-ov">
                <div class="sce-ov-band">
                    @if($school->logo_url)
                        <span class="sce-ov-avatar sce-ov-avatar-img"><img src="{{ $school->logo_url }}" alt="{{ $school->name }} logo"></span>
                    @else
                        <span class="sce-ov-avatar">{{ strtoupper(mb_substr($school->name, 0, 1)) }}</span>
                    @endif
                    <div>
                        <p class="sce-ov-name">{{ $school->name }}</p>
                        <span class="sce-ov-slug">/{{ $school->slug }}</span>
                    </div>
                </div>
                <div class="sce-ov-body">
                    <div class="sce-ov-row">
                        <span class="sce-ov-key">Status</span>
                        <span class="sce-chip {{ $statusChip }}">{{ ucfirst($ovStatus) }}</span>
                    </div>
                    <div class="sce-ov-row">
                        <span class="sce-ov-key">Plan</span>
                        <span class="sce-ov-val">{{ $school->plan?->name ?? '—' }}</span>
                    </div>
                    <div class="sce-ov-row">
                        <span class="sce-ov-key">Expires</span>
                        <span class="sce-ov-val">{{ $endsAt ? $endsAt->format('d M Y') : '—' }}</span>
                    </div>
                    <div class="sce-ov-row">
                        <span class="sce-ov-key">Custom domain</span>
                        @if($school->custom_domain)
                            <span class="sce-chip {{ $school->domain_status === 'active' ? 'sce-chip-green' : ($school->domain_status === 'failed' ? 'sce-chip-red' : 'sce-chip-amber') }}" title="{{ $school->custom_domain }}">
                                <i class="fas fa-globe"></i> {{ \Illuminate\Support\Str::limit($school->custom_domain, 22) }}
                            </span>
                        @else
                            <span class="sce-chip sce-chip-gray">Not set</span>
                        @endif
                    </div>
                    <div class="sce-ov-row">
                        <span class="sce-ov-key">Quick links</span>
                        <span>
                            <a href="{{ route('superadmin.schools.analytics', $school->id) }}" class="sce-chip sce-chip-indigo" style="text-decoration:none;"><i class="fas fa-chart-line"></i> Analytics</a>
                        </span>
                    </div>
                </div>
            </div>

            <div class="sce-tips">
                <div class="sce-tips-title"><i class="far fa-lightbulb mr-1"></i> Good to know</div>
                <div class="sce-tip"><i class="fas fa-link"></i><span><b>Slug changes break links.</b> The admission link <code>/apply/{{ $school->slug }}</code> is public — parents may already have it.</span></div>
                <div class="sce-tip"><i class="fas fa-crown"></i><span><b>Custom domains are a premium differentiator.</b> Full DNS, web-server and SSL instructions are in the <a href="#" data-sdg-open>Setup Guide</a>.</span></div>
                <div class="sce-tip"><i class="fas fa-paint-brush"></i><span><b>White-labeling is instant.</b> Changing the Login Style updates the school's portal design the moment you save.</span></div>
                <div class="sce-tip"><i class="fas fa-cloud"></i><span><b>Shared hosting?</b> The school's domain must be added as an <i>Alias</i> in cPanel — see the Shared Hosting tab of the guide.</span></div>
            </div>
        </div>
    </div>
</div>

@php
    $sb       = is_array($school->branding) ? $school->branding : [];
    $sbColors = $sb['colors'] ?? [];
    $sbName   = $sb['app_name'] ?? '';
    $sbLogo   = $sb['logo_override'] ?? null;
    $sbApps   = is_array($sb['apps'] ?? null) ? $sb['apps'] : [];
    // `terms` (academic wording) shares this column and is a different feature —
    // a school with only wording set is NOT branding-overridden.
    $hasOverride = $sbName !== '' || !empty($sbLogo) || !empty($sbColors) || !empty($sbApps);
    // Effective platform brand — shown as the "inherited" default for blank fields.
    $brandingService = app(\App\Services\BrandingService::class);
    $platform = $brandingService->resolve(null);
    $pc = $platform['colors'];

    // Per-app registry + this school's per-app overlay state. The inherited value
    // shown for each app is what the app resolves to WITHOUT this school's block,
    // i.e. the school-wide override where set, else the platform brand.
    $brandApps = config('app_branding.apps', []);
    $schoolAppState = [];
    foreach ($brandApps as $appKey => $appCfg) {
        $tokens  = $appCfg['tokens'] ?? ['primary', 'secondary', 'tertiary', 'accent'];
        $block   = is_array($sbApps[$appKey] ?? null) ? $sbApps[$appKey] : [];
        $bColors = is_array($block['colors'] ?? null) ? $block['colors'] : [];

        $inherit = [];
        foreach ($tokens as $token) {
            $inherit[$token] = $sbColors[$token] ?? $pc[$token] ?? '#000000';
        }

        $schoolAppState[$appKey] = [
            'tokens'     => $tokens,
            'colors'     => $bColors,
            'inherit'    => $inherit,
            'app_name'   => $block['app_name'] ?? '',
            'logo'       => $block['logo_override'] ?? null,
            'customised' => $block !== [],
        ];
    }
    $inheritName = $sbName !== '' ? $sbName : $platform['app_name'];

    // One-click preset palettes (same set as the platform App Branding tab).
    $presets = [
        ['name' => 'Heritage', 'primary' => '#1A365D', 'secondary' => '#9B2C2C', 'tertiary' => '#D4AF37', 'accent' => '#F37021'],
        ['name' => 'Orange',   'primary' => '#C2410C', 'secondary' => '#7C2D12', 'tertiary' => '#F59E0B', 'accent' => '#F97316'],
        ['name' => 'Ocean',    'primary' => '#1E3A8A', 'secondary' => '#0E7490', 'tertiary' => '#0EA5E9', 'accent' => '#3B82F6'],
        ['name' => 'Emerald',  'primary' => '#064E3B', 'secondary' => '#047857', 'tertiary' => '#D97706', 'accent' => '#10B981'],
        ['name' => 'Teal',     'primary' => '#0F766E', 'secondary' => '#115E59', 'tertiary' => '#CA8A04', 'accent' => '#14B8A6'],
        ['name' => 'Royal',    'primary' => '#4C1D95', 'secondary' => '#6D28D9', 'tertiary' => '#D4AF37', 'accent' => '#8B5CF6'],
        ['name' => 'Crimson',  'primary' => '#7F1D1D', 'secondary' => '#B91C1C', 'tertiary' => '#D4AF37', 'accent' => '#EF4444'],
        ['name' => 'Sunset',   'primary' => '#9A3412', 'secondary' => '#C2410C', 'tertiary' => '#EAB308', 'accent' => '#F97316'],
        ['name' => 'Indigo',   'primary' => '#1E293B', 'secondary' => '#4338CA', 'tertiary' => '#D4AF37', 'accent' => '#6366F1'],
    ];
@endphp

<div id="school-branding" class="card mt-3">
    <div class="card-header d-flex align-items-center" style="gap:12px;">
        <span class="sce-ico"><i class="fas fa-mobile-alt"></i></span>
        <div>
            <h3 class="card-title d-block">Mobile App Branding Override</h3>
            <p class="sce-section-sub mb-0">Dedicated logo, name and colors for the mobile apps.</p>
        </div>
        <div class="card-tools ml-auto">
            <span class="sce-chip {{ $hasOverride ? 'sce-chip-green' : 'sce-chip-gray' }}">
                {{ $hasOverride ? 'Custom override active' : 'Inheriting platform default' }}
            </span>
        </div>
    </div>
    <form method="POST" action="{{ route('superadmin.schools.branding.update', $school->id) }}" enctype="multipart/form-data" id="schoolBrandingForm">
        @csrf
        <div class="card-body">
            <p class="text-muted text-sm">
                Leave a field blank to inherit the platform default. Uploaded logo is a dedicated
                <strong>mobile</strong> logo, separate from the school's web logo.
            </p>

            <div class="form-group">
                <div class="custom-control custom-switch">
                    <input type="checkbox" class="custom-control-input" id="use_platform_default" name="use_platform_default" value="1">
                    <label class="custom-control-label" for="use_platform_default">
                        <strong>Use platform default</strong> — clears this school's override on save.
                    </label>
                </div>
            </div>

            <fieldset id="school_brand_fields">
                {{-- One-click preset palettes (for non-technical users) --}}
                <div class="form-group">
                    <label class="sce-label d-block mb-2">
                        <i class="fas fa-palette mr-1"></i> Quick Themes
                        <small class="text-muted font-weight-normal text-lowercase">— click one to apply, then fine-tune below.</small>
                    </label>
                    <div class="d-flex flex-wrap" style="gap: 8px;">
                        @foreach($presets as $p)
                        <button type="button" class="sb-preset btn p-0 shadow-sm"
                                data-primary="{{ $p['primary'] }}" data-secondary="{{ $p['secondary'] }}"
                                data-tertiary="{{ $p['tertiary'] }}" data-accent="{{ $p['accent'] }}"
                                title="Apply {{ $p['name'] }} theme"
                                style="border:1px solid #dee2e6; border-radius:8px; overflow:hidden; width:96px;">
                            <span style="display:flex; height:24px;">
                                <span style="flex:2; background:{{ $p['primary'] }};"></span>
                                <span style="flex:1; background:{{ $p['secondary'] }};"></span>
                                <span style="flex:1; background:{{ $p['tertiary'] }};"></span>
                                <span style="flex:1; background:{{ $p['accent'] }};"></span>
                            </span>
                            <span style="display:block; font-size:10px; padding:3px 2px; background:#fff; color:#334155; font-weight:600;">
                                {{ $p['name'] }}
                            </span>
                        </button>
                        @endforeach
                    </div>
                </div>

                <div class="form-group">
                    <label class="sce-label">App Display Name</label>
                    <input type="text" name="app_name" maxlength="40" class="form-control sce-input"
                           value="{{ old('app_name', $sbName) }}" placeholder="Inherits: {{ $platform['app_name'] }}">
                </div>

                <div class="row">
                    @foreach([
                        ['colors_primary', 'Primary', $sbColors['primary'] ?? '', $pc['primary']],
                        ['colors_secondary', 'Secondary', $sbColors['secondary'] ?? '', $pc['secondary']],
                        ['colors_tertiary', 'Tertiary', $sbColors['tertiary'] ?? '', $pc['tertiary']],
                        ['colors_accent', 'Accent', $sbColors['accent'] ?? '', $pc['accent']],
                    ] as [$field, $label, $cur, $inherit])
                    <div class="col-md-3 col-6 form-group">
                        <label class="sce-label mb-1">{{ $label }}</label>
                        <div class="input-group input-group-sm">
                            <div class="input-group-prepend">
                                <input type="color" class="sb-color-picker" data-target="{{ $field }}"
                                       value="{{ $cur ?: $inherit }}"
                                       style="width:42px;height:calc(2.25rem + 2px);padding:2px;border:1px solid #ced4da;border-right:0;border-radius:.2rem 0 0 .2rem;cursor:pointer;">
                            </div>
                            <input type="text" name="{{ $field }}" id="{{ $field }}"
                                   class="form-control sb-color-hex @error($field) is-invalid @enderror"
                                   value="{{ old($field, $cur) }}" maxlength="7" placeholder="{{ $inherit }}">
                        </div>
                        @error($field)<span class="invalid-feedback d-block">{{ $message }}</span>@enderror
                    </div>
                    @endforeach
                </div>

                <div class="form-group">
                    <label class="sce-label">Mobile App Logo (separate from web logo)</label>
                    @if($sbLogo)
                        <img src="{{ \App\Support\Media::url($sbLogo) }}" height="40" class="d-block my-2 border p-1 bg-white">
                    @endif
                    <x-adminlte-input-file name="logo_override" igroup-size="sm" placeholder="Choose app logo..." />
                    @error('logo_override')<span class="invalid-feedback d-block">{{ $message }}</span>@enderror
                </div>

                {{-- Per-app overrides. Everything above is school-wide; these blocks
                     let one app differ from the rest for this school. --}}
                <hr class="my-3">
                <label class="sce-label d-block mb-2">
                    <i class="fas fa-mobile-alt mr-1"></i> Per-app overrides
                    <small class="text-muted font-weight-normal text-lowercase">— only if one app needs to differ from the settings above.</small>
                </label>

                <ul class="nav nav-pills nav-sm mb-3" role="tablist">
                    @foreach($brandApps as $appKey => $appCfg)
                    <li class="nav-item">
                        <a class="nav-link {{ $loop->first ? 'active' : '' }}" data-toggle="pill"
                           href="#sbapp-{{ $appKey }}" role="tab">
                            <i class="{{ $appCfg['icon'] ?? 'fas fa-mobile-alt' }} mr-1"></i>
                            {{ $appCfg['label'] ?? $appKey }}
                            <span class="badge badge-light ml-1 sb-app-state" data-for="{{ $appKey }}">
                                {{ $schoolAppState[$appKey]['customised'] ? 'Custom' : 'Inherits' }}
                            </span>
                        </a>
                    </li>
                    @endforeach
                </ul>

                <div class="tab-content">
                    @foreach($brandApps as $appKey => $appCfg)
                    @php $sa = $schoolAppState[$appKey]; @endphp
                    <div class="tab-pane fade {{ $loop->first ? 'show active' : '' }}" id="sbapp-{{ $appKey }}" role="tabpanel">
                        <div class="sb-app-panel" data-app="{{ $appKey }}">
                            <input type="hidden" name="apps[{{ $appKey }}][present]" value="1">

                            @if(!empty($appCfg['note']))
                            <p class="text-muted text-sm mb-2"><i class="fas fa-info-circle mr-1"></i> {{ $appCfg['note'] }}</p>
                            @endif

                            <div class="custom-control custom-switch mb-2">
                                <input type="checkbox" class="custom-control-input sb-app-customise"
                                       id="sb_{{ $appKey }}_customise" name="apps[{{ $appKey }}][customise]" value="1"
                                       {{ old("apps.$appKey.customise", $sa['customised']) ? 'checked' : '' }}>
                                <label class="custom-control-label" for="sb_{{ $appKey }}_customise">
                                    <strong>Customise this app for this school</strong>
                                    <span class="text-muted">— off means it follows the settings above.</span>
                                </label>
                            </div>

                            <div class="sb-app-fields">
                                <div class="form-group">
                                    <label class="sce-label mb-1">App Display Name</label>
                                    <input type="text" maxlength="40" class="form-control form-control-sm sce-input"
                                           name="apps[{{ $appKey }}][app_name]"
                                           value="{{ old("apps.$appKey.app_name", $sa['app_name']) }}"
                                           placeholder="Inherits: {{ $inheritName }}">
                                </div>

                                <div class="row">
                                    @foreach($sa['tokens'] as $token)
                                    <div class="col-md-3 col-6 form-group">
                                        <label class="sce-label mb-1 text-capitalize">{{ $token }}</label>
                                        <div class="input-group input-group-sm">
                                            <div class="input-group-prepend">
                                                <input type="color" class="sb-app-picker" data-token="{{ $token }}"
                                                       value="{{ old("apps.$appKey.$token", ($sa['colors'][$token] ?? '') ?: $sa['inherit'][$token]) }}"
                                                       style="width:42px;height:calc(2.25rem + 2px);padding:2px;border:1px solid #ced4da;border-right:0;border-radius:.2rem 0 0 .2rem;cursor:pointer;">
                                            </div>
                                            <input type="text" data-token="{{ $token }}" maxlength="7"
                                                   class="form-control sb-app-hex @error("apps.$appKey.$token") is-invalid @enderror"
                                                   name="apps[{{ $appKey }}][{{ $token }}]"
                                                   value="{{ old("apps.$appKey.$token", $sa['colors'][$token] ?? '') }}"
                                                   placeholder="{{ $sa['inherit'][$token] }}">
                                        </div>
                                        @error("apps.$appKey.$token")<span class="invalid-feedback d-block">{{ $message }}</span>@enderror
                                    </div>
                                    @endforeach
                                </div>

                                <div class="form-group mb-0">
                                    <label class="sce-label mb-1">App Logo <small class="text-muted">(blank inherits)</small></label>
                                    @if($sa['logo'])
                                        <div class="d-flex align-items-center mb-2" style="gap:10px;">
                                            <img src="{{ \App\Support\Media::url($sa['logo']) }}" height="34" class="border p-1 bg-white">
                                            <div class="custom-control custom-checkbox">
                                                <input type="checkbox" class="custom-control-input"
                                                       id="sb_{{ $appKey }}_remove_logo" name="apps[{{ $appKey }}][remove_logo]" value="1">
                                                <label class="custom-control-label text-danger" for="sb_{{ $appKey }}_remove_logo">Remove</label>
                                            </div>
                                        </div>
                                    @endif
                                    <input type="file" name="apps[{{ $appKey }}][app_logo]" accept="image/png,image/jpeg"
                                           class="form-control-file @error("apps.$appKey.app_logo") is-invalid @enderror">
                                    @error("apps.$appKey.app_logo")<span class="invalid-feedback d-block">{{ $message }}</span>@enderror
                                </div>
                            </div>
                        </div>
                    </div>
                    @endforeach
                </div>
            </fieldset>
        </div>
        <div class="card-footer text-right">
            <button type="submit" class="btn sce-btn-secondary"><i class="fas fa-save mr-1"></i> Save School Branding</button>
        </div>
    </form>
</div>

@include('superadmin.schools._domain_guide_drawer')

<script>
(function () {
    function isHex(v){ return /^#[0-9A-Fa-f]{6}$/.test(v); }
    document.querySelectorAll('.sb-color-picker').forEach(function (p) {
        p.addEventListener('input', function () {
            var t = document.getElementById(p.dataset.target);
            if (t) t.value = p.value.toUpperCase();
        });
    });
    document.querySelectorAll('.sb-color-hex').forEach(function (t) {
        t.addEventListener('input', function () {
            if (isHex(t.value)) {
                var picker = document.querySelector('.sb-color-picker[data-target="' + t.id + '"]');
                if (picker) picker.value = t.value;
            }
        });
    });
    // "Use platform default" disables the override fields.
    var toggle = document.getElementById('use_platform_default');
    var fields = document.getElementById('school_brand_fields');
    function setFieldsDisabled(disabled) {
        if (!fields) return;
        fields.style.opacity = disabled ? '0.45' : '1';
        fields.querySelectorAll('input').forEach(function (el) { el.disabled = disabled; });
    }
    if (toggle && fields) {
        toggle.addEventListener('change', function () { setFieldsDisabled(toggle.checked); });
    }

    // One-click preset palettes: applying one means a custom override, so turn
    // off "use platform default" and fill the 4 color fields + pickers.
    function setColor(id, hex) {
        var t = document.getElementById(id);
        if (t) t.value = hex.toUpperCase();
        var picker = document.querySelector('.sb-color-picker[data-target="' + id + '"]');
        if (picker) picker.value = hex;
    }
    document.querySelectorAll('.sb-preset').forEach(function (b) {
        b.addEventListener('click', function () {
            if (toggle && toggle.checked) { toggle.checked = false; setFieldsDisabled(false); }
            setColor('colors_primary', b.dataset.primary);
            setColor('colors_secondary', b.dataset.secondary);
            setColor('colors_tertiary', b.dataset.tertiary);
            setColor('colors_accent', b.dataset.accent);
            syncAppPlaceholders();
        });
    });

    // ── Per-app override panels ──────────────────────────────────────────────
    // Blank means inherit, so the placeholder must track the school-wide field
    // above it live — otherwise it would advertise a value that is no longer
    // what blank resolves to.
    function schoolWide(token) {
        var el = document.getElementById('colors_' + token);
        var v = el ? el.value.trim() : '';
        return isHex(v) ? v.toUpperCase() : (el ? el.placeholder : '');
    }
    function syncAppPlaceholders() {
        document.querySelectorAll('.sb-app-hex').forEach(function (t) {
            var inherited = schoolWide(t.dataset.token);
            if (inherited) t.placeholder = inherited;
        });
    }
    document.querySelectorAll('.sb-color-hex').forEach(function (t) {
        t.addEventListener('input', syncAppPlaceholders);
    });
    document.querySelectorAll('.sb-color-picker').forEach(function (p) {
        p.addEventListener('input', syncAppPlaceholders);
    });

    document.querySelectorAll('.sb-app-panel').forEach(function (panel) {
        var app = panel.dataset.app;
        var customise = panel.querySelector('.sb-app-customise');
        var fieldsEl = panel.querySelector('.sb-app-fields');

        function paint() {
            var on = !!(customise && customise.checked);
            if (fieldsEl) fieldsEl.style.opacity = on ? '1' : '.62';
            var chip = document.querySelector('.sb-app-state[data-for="' + app + '"]');
            if (chip) chip.textContent = on ? 'Custom' : 'Inherits';
        }

        panel.querySelectorAll('.sb-app-picker').forEach(function (p) {
            p.addEventListener('input', function () {
                var t = panel.querySelector('.sb-app-hex[data-token="' + p.dataset.token + '"]');
                if (t) t.value = p.value.toUpperCase();
                if (customise && !customise.checked) { customise.checked = true; }
                if (toggle && toggle.checked) { toggle.checked = false; setFieldsDisabled(false); }
                paint();
            });
        });
        panel.querySelectorAll('.sb-app-hex').forEach(function (t) {
            t.addEventListener('input', function () {
                if (isHex(t.value)) {
                    var picker = panel.querySelector('.sb-app-picker[data-token="' + t.dataset.token + '"]');
                    if (picker) picker.value = t.value;
                }
            });
        });
        var fileEl = panel.querySelector('input[type="file"]');
        if (fileEl) fileEl.addEventListener('change', function () {
            if (customise && !customise.checked) { customise.checked = true; paint(); }
        });
        if (customise) customise.addEventListener('change', paint);
        paint();
    });

    syncAppPlaceholders();
})();
</script>
@stop

@section('css')
@include('superadmin.schools._form_styles')
@stop
