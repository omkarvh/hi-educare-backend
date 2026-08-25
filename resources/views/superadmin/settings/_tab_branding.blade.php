@php
    // Platform-default brand values (fall back to the Heritage defaults the apps ship with).
    $bPrimary   = $settings['brand_primary']   ?? '#1A365D';
    $bSecondary = $settings['brand_secondary'] ?? '#9B2C2C';
    $bTertiary  = $settings['brand_tertiary']  ?? '#D4AF37';
    $bAccent    = $settings['brand_accent']    ?? '#F37021';
    $bName      = $settings['app_name']        ?? '';
    $bLogo      = $settings['brand_app_logo']  ?? null;
    $bFlag      = ($settings['branding_dynamic_enabled'] ?? '0') === '1';

    $sharedColors = [
        'primary'   => $bPrimary,
        'secondary' => $bSecondary,
        'tertiary'  => $bTertiary,
        'accent'    => $bAccent,
    ];

    // One-click preset palettes for non-technical users. Each fills the 4 color
    // fields below; the user can still fine-tune any color afterwards.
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

    // Per-app registry (config/app_branding.php) — the single source of truth for
    // which apps exist and which colour tokens each one actually consumes.
    $brandApps = config('app_branding.apps', []);

    // Current per-app overlay values. A blank value means "inherits the shared
    // default above"; the field renders it as a PLACEHOLDER, never as a value, so
    // saving an untouched app can never freeze a copy of the shared brand.
    $appState = [];
    foreach ($brandApps as $appKey => $appCfg) {
        $tokens = $appCfg['tokens'] ?? ['primary', 'secondary', 'tertiary', 'accent'];
        $colors = [];
        foreach ($tokens as $token) {
            $colors[$token] = $settings['brand_' . $appKey . '_' . $token] ?? '';
        }

        $name = $settings['brand_' . $appKey . '_app_name'] ?? '';
        $logo = $settings['brand_' . $appKey . '_app_logo'] ?? null;

        $appState[$appKey] = [
            'tokens'    => $tokens,
            'colors'    => $colors,
            'app_name'  => $name,
            'logo'      => $logo,
            'enabled'   => ($settings['brand_' . $appKey . '_enabled'] ?? '1') !== '0',
            'customised' => $name !== '' || !empty($logo) || array_filter($colors) !== [],
        ];
    }
@endphp

<form action="{{ route('superadmin.settings.branding.update') }}" method="POST" enctype="multipart/form-data" id="brandingForm">
    @csrf
    <h5 class="section-header header-teal"><i class="fas fa-mobile-alt"></i> Mobile App Branding (White-Label)</h5>

    <div class="alert alert-info text-sm">
        <i class="fas fa-info-circle mr-1"></i>
        These are the <strong>platform defaults</strong>. Set a shared identity below, then override any
        individual app that needs its own look. A school can override all of this from its own edit page.
        The apps keep their built-in theme until the master switch is ON.
    </div>

    {{-- Master flag --}}
    <div class="form-group">
        <div class="custom-control custom-switch">
            <input type="checkbox" class="custom-control-input" id="branding_dynamic_enabled"
                   name="branding_dynamic_enabled" value="1" {{ $bFlag ? 'checked' : '' }}>
            <label class="custom-control-label" for="branding_dynamic_enabled">
                <strong>Enable dynamic branding in the apps</strong>
                <span class="text-muted">— when OFF, apps use their built-in default theme (safe fallback).</span>
            </label>
        </div>
    </div>

    {{-- ===================================================================
         SHARED DEFAULTS — inherited by every app unless overridden below
    =================================================================== --}}
    <div class="card card-outline card-teal">
        <div class="card-header">
            <h3 class="card-title font-weight-bold"><i class="fas fa-layer-group mr-1"></i> Shared defaults</h3>
            <span class="text-muted text-sm ml-2">Inherited by every app unless that app overrides it below.</span>
        </div>
        <div class="card-body">

            {{-- One-click preset palettes (for non-technical users) --}}
            <div class="form-group">
                <label class="d-block mb-2">
                    <i class="fas fa-palette mr-1 text-teal"></i> Quick Themes
                    <small class="text-muted font-weight-normal">— click one to apply, then fine-tune the colors below if you want.</small>
                </label>
                <div class="d-flex flex-wrap" style="gap: 10px;">
                    @foreach($presets as $p)
                    <button type="button" class="brand-preset btn p-0 shadow-sm"
                            data-primary="{{ $p['primary'] }}" data-secondary="{{ $p['secondary'] }}"
                            data-tertiary="{{ $p['tertiary'] }}" data-accent="{{ $p['accent'] }}"
                            title="Apply {{ $p['name'] }} theme"
                            style="border:1px solid #dee2e6; border-radius:10px; overflow:hidden; width:104px;">
                        <span style="display:flex; height:28px;">
                            <span style="flex:2; background:{{ $p['primary'] }};"></span>
                            <span style="flex:1; background:{{ $p['secondary'] }};"></span>
                            <span style="flex:1; background:{{ $p['tertiary'] }};"></span>
                            <span style="flex:1; background:{{ $p['accent'] }};"></span>
                        </span>
                        <span style="display:block; font-size:11px; padding:4px 2px; background:#fff; color:#334155; font-weight:600;">
                            {{ $p['name'] }}
                        </span>
                    </button>
                    @endforeach
                </div>
            </div>

            <div class="form-group">
                <label>App Display Name</label>
                <input type="text" name="app_name" maxlength="40" id="brand_name_input"
                       class="form-control @error('app_name') is-invalid @enderror"
                       value="{{ old('app_name', $bName) }}" placeholder="e.g. Heritage School">
                @error('app_name')<span class="invalid-feedback">{{ $message }}</span>@enderror
                <small class="text-muted">Shown on the app bar / splash. Max 40 chars. Shared with the site name.</small>
            </div>

            <div class="row">
                @foreach([
                    ['brand_primary', 'Primary', $bPrimary, 'App bar, buttons, headers'],
                    ['brand_secondary', 'Secondary', $bSecondary, 'Badges, alerts'],
                    ['brand_tertiary', 'Tertiary', $bTertiary, 'Highlights, stars'],
                    ['brand_accent', 'Accent', $bAccent, 'Action colour (staff FAB)'],
                ] as [$field, $label, $val, $hint])
                <div class="col-md-3 col-6 form-group">
                    <label class="mb-1">{{ $label }} Color</label>
                    <div class="input-group input-group-sm">
                        <div class="input-group-prepend">
                            <input type="color" class="brand-color-picker"
                                   data-target="{{ $field }}" value="{{ old($field, $val) }}"
                                   style="width:42px;height:calc(2.25rem + 2px);padding:2px;border:1px solid #ced4da;border-right:0;border-radius:.2rem 0 0 .2rem;cursor:pointer;">
                        </div>
                        <input type="text" name="{{ $field }}" id="{{ $field }}"
                               class="form-control brand-color-hex @error($field) is-invalid @enderror"
                               value="{{ old($field, $val) }}" maxlength="7" pattern="^#[0-9A-Fa-f]{6}$">
                    </div>
                    @error($field)<span class="invalid-feedback d-block">{{ $message }}</span>@enderror
                    <small class="text-muted">{{ $hint }}</small>
                </div>
                @endforeach
            </div>

            <div class="form-group mb-0">
                <label>Mobile App Logo (PNG/JPG, separate from the web logo)</label>
                @if($bLogo)
                    <img src="{{ \App\Support\Media::url($bLogo) }}" height="44" class="d-block my-2 border p-1 bg-white">
                @endif
                <x-adminlte-input-file name="brand_app_logo" igroup-size="sm" placeholder="Choose app logo..." />
                @error('brand_app_logo')<span class="invalid-feedback d-block">{{ $message }}</span>@enderror
                <small class="text-muted">Recommended: square or wide transparent PNG, ~512px. The mobile logo
                    differs in size/aspect from the web logo, so it is uploaded separately.</small>
            </div>
        </div>
    </div>

    {{-- ===================================================================
         PER-APP OVERRIDES — each app shows ONLY the tokens it really uses
    =================================================================== --}}
    <div class="card card-outline card-primary">
        <div class="card-header">
            <h3 class="card-title font-weight-bold"><i class="fas fa-mobile-alt mr-1"></i> Per-app overrides</h3>
            <span class="text-muted text-sm ml-2">Leave an app inheriting unless it genuinely needs its own look.</span>
        </div>
        <div class="card-body">

            <ul class="nav nav-pills mb-3" id="brandAppTabs" role="tablist">
                @foreach($brandApps as $appKey => $appCfg)
                <li class="nav-item">
                    <a class="nav-link {{ $loop->first ? 'active' : '' }}" data-toggle="pill"
                       href="#brandapp-{{ $appKey }}" role="tab">
                        <i class="{{ $appCfg['icon'] ?? 'fas fa-mobile-alt' }} mr-1"></i>
                        {{ $appCfg['label'] ?? $appKey }}
                        <span class="badge badge-light ml-1 brand-app-state" data-for="{{ $appKey }}">
                            {{ $appState[$appKey]['customised'] ? 'Custom' : 'Inherits' }}
                        </span>
                    </a>
                </li>
                @endforeach
            </ul>

            <div class="tab-content">
                @foreach($brandApps as $appKey => $appCfg)
                @php $st = $appState[$appKey]; @endphp
                <div class="tab-pane fade {{ $loop->first ? 'show active' : '' }}" id="brandapp-{{ $appKey }}" role="tabpanel">

                    {{-- Guarantees the block is present in the request even when every
                         checkbox is off, so the controller knows this app was submitted. --}}
                    <input type="hidden" name="apps[{{ $appKey }}][present]" value="1">

                    <div class="brand-app-panel" data-app="{{ $appKey }}"
                         data-surface="{{ $appCfg['surface'] ?? 'light' }}"
                         data-preview="{{ $appCfg['preview'] ?? 'parent' }}">

                        @if(!empty($appCfg['note']))
                        <div class="alert alert-secondary text-sm py-2">
                            <i class="fas fa-info-circle mr-1"></i> {{ $appCfg['note'] }}
                        </div>
                        @endif

                        <div class="d-flex flex-wrap align-items-center mb-3" style="gap:24px;">
                            <div class="custom-control custom-switch">
                                <input type="checkbox" class="custom-control-input brand-app-enabled"
                                       id="app_{{ $appKey }}_enabled" name="apps[{{ $appKey }}][enabled]" value="1"
                                       {{ old("apps.$appKey.enabled", $st['enabled']) ? 'checked' : '' }}>
                                <label class="custom-control-label" for="app_{{ $appKey }}_enabled">
                                    Dynamic branding on for this app
                                </label>
                            </div>
                            <div class="custom-control custom-switch">
                                <input type="checkbox" class="custom-control-input brand-app-customise"
                                       id="app_{{ $appKey }}_customise" name="apps[{{ $appKey }}][customise]" value="1"
                                       {{ old("apps.$appKey.customise", $st['customised']) ? 'checked' : '' }}>
                                <label class="custom-control-label" for="app_{{ $appKey }}_customise">
                                    <strong>Customise this app</strong>
                                    <span class="text-muted">— off means it inherits the shared defaults.</span>
                                </label>
                            </div>
                        </div>

                        <div class="row brand-app-fields">
                            <div class="col-md-7">
                                <div class="form-group">
                                    <label class="mb-1">App Display Name</label>
                                    <input type="text" maxlength="40"
                                           class="form-control form-control-sm brand-app-name @error("apps.$appKey.app_name") is-invalid @enderror"
                                           name="apps[{{ $appKey }}][app_name]"
                                           value="{{ old("apps.$appKey.app_name", $st['app_name']) }}"
                                           placeholder="Inherits: {{ $bName !== '' ? $bName : config('app.name') }}">
                                    @error("apps.$appKey.app_name")<span class="invalid-feedback">{{ $message }}</span>@enderror
                                </div>

                                <div class="row">
                                    @foreach($st['tokens'] as $token)
                                    <div class="col-6 form-group">
                                        <label class="mb-1 text-capitalize">{{ $token }}</label>
                                        <div class="input-group input-group-sm">
                                            <div class="input-group-prepend">
                                                <input type="color" class="brand-app-picker" data-token="{{ $token }}"
                                                       value="{{ old("apps.$appKey.$token", $st['colors'][$token] ?: $sharedColors[$token]) }}"
                                                       style="width:42px;height:calc(2.25rem + 2px);padding:2px;border:1px solid #ced4da;border-right:0;border-radius:.2rem 0 0 .2rem;cursor:pointer;">
                                            </div>
                                            <input type="text" data-token="{{ $token }}" maxlength="7"
                                                   pattern="^#[0-9A-Fa-f]{6}$"
                                                   class="form-control brand-app-hex @error("apps.$appKey.$token") is-invalid @enderror"
                                                   name="apps[{{ $appKey }}][{{ $token }}]"
                                                   value="{{ old("apps.$appKey.$token", $st['colors'][$token]) }}"
                                                   placeholder="{{ $sharedColors[$token] }}">
                                        </div>
                                        @error("apps.$appKey.$token")<span class="invalid-feedback d-block">{{ $message }}</span>@enderror
                                    </div>
                                    @endforeach
                                </div>

                                <div class="form-group">
                                    <label class="mb-1">App Logo <small class="text-muted">(blank inherits the shared logo)</small></label>
                                    @if($st['logo'])
                                        <div class="d-flex align-items-center mb-2" style="gap:10px;">
                                            <img src="{{ \App\Support\Media::url($st['logo']) }}" height="36" class="border p-1 bg-white">
                                            <div class="custom-control custom-checkbox">
                                                <input type="checkbox" class="custom-control-input"
                                                       id="app_{{ $appKey }}_remove_logo" name="apps[{{ $appKey }}][remove_logo]" value="1">
                                                <label class="custom-control-label text-danger" for="app_{{ $appKey }}_remove_logo">Remove</label>
                                            </div>
                                        </div>
                                    @endif
                                    <input type="file" name="apps[{{ $appKey }}][app_logo]" accept="image/png,image/jpeg"
                                           class="form-control-file @error("apps.$appKey.app_logo") is-invalid @enderror">
                                    @error("apps.$appKey.app_logo")<span class="invalid-feedback d-block">{{ $message }}</span>@enderror
                                </div>

                                <button type="button" class="btn btn-xs btn-outline-secondary brand-app-copy">
                                    <i class="fas fa-clone mr-1"></i> Copy shared colours into these fields
                                </button>

                                <div class="brand-app-wcag text-sm mt-2"></div>
                            </div>

                            {{-- Per-app preview: the real surface this app renders on --}}
                            <div class="col-md-5">
                                <label class="text-muted">Live Preview — {{ $appCfg['label'] ?? $appKey }}</label>
                                <div class="brand-phone" style="max-width:230px;margin:auto;border:8px solid #1f2937;border-radius:28px;overflow:hidden;box-shadow:0 6px 18px rgba(0,0,0,.18);">
                                    @if(($appCfg['preview'] ?? '') === 'driver')
                                        <div class="pv-bar" style="padding:14px 12px;display:flex;align-items:center;gap:8px;background:#0D1B2A;color:#E6F1FF;">
                                            <img class="pv-logo" src="" style="height:22px;display:none;border-radius:4px;">
                                            <span class="pv-title" style="font-weight:600;font-size:14px;"></span>
                                        </div>
                                        <div style="background:#0D1B2A;padding:14px 12px;min-height:230px;">
                                            <div style="background:#112240;border:1px solid #1A3358;border-radius:14px;padding:12px;margin-bottom:12px;">
                                                <div style="font-weight:600;color:#E6F1FF;font-size:13px;">Route 12 — Morning</div>
                                                <div style="color:#8892B0;font-size:11px;margin-top:2px;">18 students · 6 stops</div>
                                            </div>
                                            <button type="button" class="pv-btn" style="width:100%;border:0;border-radius:10px;padding:9px;font-size:12px;font-weight:600;">Start Trip</button>
                                        </div>
                                    @else
                                        <div class="pv-bar" style="padding:14px 12px;display:flex;align-items:center;gap:8px;">
                                            <img class="pv-logo" src="" style="height:22px;display:none;background:rgba(255,255,255,.15);border-radius:4px;">
                                            <span class="pv-title" style="font-weight:600;font-size:14px;"></span>
                                        </div>
                                        <div style="background:#F8FAFC;padding:14px 12px;min-height:230px;">
                                            <div style="background:#fff;border:1px solid #E2E8F0;border-radius:14px;padding:12px;margin-bottom:12px;">
                                                <div style="font-weight:600;color:#1E293B;font-size:13px;">Attendance</div>
                                                <div style="color:#64748B;font-size:11px;margin-top:2px;">Present today</div>
                                                <span class="pv-badge" style="display:inline-block;margin-top:8px;color:#fff;font-size:10px;padding:2px 8px;border-radius:10px;">Notice</span>
                                                <span class="pv-star" style="font-size:14px;margin-left:6px;">★</span>
                                            </div>
                                            <button type="button" class="pv-btn" style="width:100%;border:0;border-radius:10px;padding:9px;font-size:12px;font-weight:600;">
                                                {{ ($appCfg['preview'] ?? '') === 'staff' ? 'Take Attendance' : 'Pay Fees' }}
                                            </button>
                                            @if(($appCfg['preview'] ?? '') === 'staff')
                                            <div style="display:flex;justify-content:flex-end;margin-top:14px;">
                                                <div class="pv-fab" style="width:42px;height:42px;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:18px;box-shadow:0 3px 8px rgba(0,0,0,.2);">+</div>
                                            </div>
                                            @endif
                                        </div>
                                    @endif
                                </div>
                                <p class="text-center text-muted text-sm mt-2">Approximate — the apps derive light/dark shades automatically.</p>
                            </div>
                        </div>
                    </div>
                </div>
                @endforeach
            </div>
        </div>
    </div>

    <div class="tab-save-bar text-right">
        <button type="submit" class="btn btn-primary"><i class="fas fa-save mr-1"></i> Save App Branding</button>
    </div>
</form>

<script>
(function () {
    // --- color math (mirrors BrandingService) ---
    function hexToRgb(h) { h = h.replace('#',''); return [parseInt(h.substr(0,2),16), parseInt(h.substr(2,2),16), parseInt(h.substr(4,2),16)]; }
    function isHex(v) { return /^#[0-9A-Fa-f]{6}$/.test(v); }
    function lum(h) { var c = hexToRgb(h); return (0.299*c[0] + 0.587*c[1] + 0.114*c[2]) / 255; }
    function onColor(h) { return lum(h) > 0.55 ? '#1E293B' : '#FFFFFF'; }
    function contrast(h1, h2) {
        function L(h){var c=hexToRgb(h).map(function(v){v/=255;return v<=0.03928?v/12.92:Math.pow((v+0.055)/1.055,2.4);});return 0.2126*c[0]+0.7152*c[1]+0.0722*c[2];}
        var a = L(h1), b = L(h2); var hi = Math.max(a,b), lo = Math.min(a,b); return (hi+0.05)/(lo+0.05);
    }

    var DEFAULTS = { primary:'#1A365D', secondary:'#9B2C2C', tertiary:'#D4AF37', accent:'#F37021' };
    var DRIVER_BG = '#0D1B2A';

    function val(id) { var el = document.getElementById(id); return el ? el.value.trim() : ''; }

    // The shared palette is live-editable, so every "inherited" value is read
    // from the shared field rather than a snapshot taken at page load.
    function sharedColor(token) {
        var v = val('brand_' + token);
        return isHex(v) ? v : DEFAULTS[token];
    }
    function sharedName() {
        return val('brand_name_input') || 'App Name';
    }

    // ── Shared card: picker <-> hex sync + presets ────────────────────────────
    document.querySelectorAll('.brand-color-picker').forEach(function (p) {
        p.addEventListener('input', function () {
            var t = document.getElementById(p.dataset.target);
            if (t) t.value = p.value.toUpperCase();
            renderAll();
        });
    });
    document.querySelectorAll('.brand-color-hex').forEach(function (t) {
        t.addEventListener('input', function () {
            if (isHex(t.value)) {
                var picker = document.querySelector('.brand-color-picker[data-target="' + t.id + '"]');
                if (picker) picker.value = t.value;
            }
            renderAll();
        });
    });
    var nameEl = document.getElementById('brand_name_input');
    if (nameEl) nameEl.addEventListener('input', renderAll);

    function setSharedColor(id, hex) {
        var t = document.getElementById(id);
        if (t) t.value = hex.toUpperCase();
        var picker = document.querySelector('.brand-color-picker[data-target="' + id + '"]');
        if (picker) picker.value = hex;
    }
    document.querySelectorAll('.brand-preset').forEach(function (b) {
        b.addEventListener('click', function () {
            setSharedColor('brand_primary', b.dataset.primary);
            setSharedColor('brand_secondary', b.dataset.secondary);
            setSharedColor('brand_tertiary', b.dataset.tertiary);
            setSharedColor('brand_accent', b.dataset.accent);
            renderAll();
        });
    });

    // live logo preview on the shared file pick
    var sharedFile = document.querySelector('#brandingForm input[name="brand_app_logo"]');
    if (sharedFile) sharedFile.addEventListener('change', function (e) {
        if (e.target.files && e.target.files[0]) {
            sharedLogoUrl = URL.createObjectURL(e.target.files[0]);
            renderAll();
        }
    });

    var sharedLogoUrl = @json($bLogo ? \App\Support\Media::url($bLogo) : null);
    var appLogoUrls = @json(collect($appState)->map(fn ($s) => $s['logo'] ? \App\Support\Media::url($s['logo']) : null));

    // ── Per-app panels ───────────────────────────────────────────────────────
    document.querySelectorAll('.brand-app-panel').forEach(function (panel) {
        var app = panel.dataset.app;

        panel.querySelectorAll('.brand-app-picker').forEach(function (p) {
            p.addEventListener('input', function () {
                var t = panel.querySelector('.brand-app-hex[data-token="' + p.dataset.token + '"]');
                if (t) t.value = p.value.toUpperCase();
                // Picking a colour is an explicit customisation.
                var c = panel.querySelector('.brand-app-customise');
                if (c && !c.checked) { c.checked = true; }
                renderAll();
            });
        });
        panel.querySelectorAll('.brand-app-hex').forEach(function (t) {
            t.addEventListener('input', function () {
                if (isHex(t.value)) {
                    var picker = panel.querySelector('.brand-app-picker[data-token="' + t.dataset.token + '"]');
                    if (picker) picker.value = t.value;
                }
                renderAll();
            });
        });
        var an = panel.querySelector('.brand-app-name');
        if (an) an.addEventListener('input', renderAll);

        panel.querySelectorAll('.brand-app-customise, .brand-app-enabled').forEach(function (c) {
            c.addEventListener('change', renderAll);
        });

        var copy = panel.querySelector('.brand-app-copy');
        if (copy) copy.addEventListener('click', function () {
            panel.querySelectorAll('.brand-app-hex').forEach(function (t) {
                t.value = sharedColor(t.dataset.token).toUpperCase();
                var picker = panel.querySelector('.brand-app-picker[data-token="' + t.dataset.token + '"]');
                if (picker) picker.value = t.value;
            });
            var c = panel.querySelector('.brand-app-customise');
            if (c) c.checked = true;
            renderAll();
        });

        var fileEl = panel.querySelector('input[type="file"]');
        if (fileEl) fileEl.addEventListener('change', function (e) {
            if (e.target.files && e.target.files[0]) {
                appLogoUrls[app] = URL.createObjectURL(e.target.files[0]);
                var c = panel.querySelector('.brand-app-customise');
                if (c) c.checked = true;
                renderAll();
            }
        });
    });

    function renderPanel(panel) {
        var app        = panel.dataset.app;
        var surface    = panel.dataset.surface;
        var customised = !!(panel.querySelector('.brand-app-customise') || {}).checked;

        // A colour is EFFECTIVE only when this app is customised and the field
        // holds a valid hex; otherwise it inherits the shared value live.
        function eff(token) {
            if (!customised) return sharedColor(token);
            var el = panel.querySelector('.brand-app-hex[data-token="' + token + '"]');
            var v = el ? el.value.trim() : '';
            return isHex(v) ? v : sharedColor(token);
        }

        var primary   = eff('primary');
        var secondary = eff('secondary');
        var tertiary  = eff('tertiary');
        var accent    = eff('accent');

        var nameEl2 = panel.querySelector('.brand-app-name');
        var name = (customised && nameEl2 && nameEl2.value.trim()) ? nameEl2.value.trim() : sharedName();
        if (nameEl2) nameEl2.placeholder = 'Inherits: ' + sharedName();

        // Keep the per-app placeholders honest while the shared palette changes.
        panel.querySelectorAll('.brand-app-hex').forEach(function (t) {
            t.placeholder = sharedColor(t.dataset.token);
        });

        var logo = (customised && appLogoUrls[app]) ? appLogoUrls[app] : sharedLogoUrl;

        var bar   = panel.querySelector('.pv-bar');
        var title = panel.querySelector('.pv-title');
        var btn   = panel.querySelector('.pv-btn');
        var badge = panel.querySelector('.pv-badge');
        var star  = panel.querySelector('.pv-star');
        var fab   = panel.querySelector('.pv-fab');
        var logoEl = panel.querySelector('.pv-logo');

        if (title) title.textContent = name;
        if (logoEl) {
            if (logo) { logoEl.src = logo; logoEl.style.display = ''; }
            else { logoEl.style.display = 'none'; }
        }

        if (surface === 'dark') {
            // The driver UI is a fixed dark navy theme; only the action colour
            // is configurable, so that is all the preview may recolour.
            if (btn) { btn.style.background = accent; btn.style.color = onColor(accent); }
        } else {
            if (bar) { bar.style.background = primary; bar.style.color = onColor(primary); }
            if (btn) { btn.style.background = primary; btn.style.color = onColor(primary); }
            if (badge) { badge.style.background = secondary; badge.style.color = onColor(secondary); }
            if (star) star.style.color = tertiary;
            if (fab) { fab.style.background = accent; fab.style.color = onColor(accent); }
        }

        // Contrast is checked against the surface this app actually renders on:
        // the driver's action colour sits on dark navy, not on white.
        var hint = panel.querySelector('.brand-app-wcag');
        if (hint) {
            var subject = surface === 'dark' ? accent : primary;
            var against = surface === 'dark' ? DRIVER_BG : onColor(primary);
            var label   = surface === 'dark' ? 'Action colour on the dark background' : 'Primary text contrast';
            var ratio   = contrast(subject, against);
            hint.innerHTML = ratio < 4.5
                ? '<span class="text-danger"><i class="fas fa-exclamation-triangle"></i> ' + label + ' is low (' + ratio.toFixed(1) + ':1). It may be hard to read.</span>'
                : '<span class="text-success"><i class="fas fa-check-circle"></i> ' + label + ' OK (' + ratio.toFixed(1) + ':1).</span>';
        }

        var fields = panel.querySelector('.brand-app-fields');
        if (fields) fields.style.opacity = customised ? '1' : '.62';

        var chip = document.querySelector('.brand-app-state[data-for="' + app + '"]');
        if (chip) chip.textContent = customised ? 'Custom' : 'Inherits';
    }

    function renderAll() {
        document.querySelectorAll('.brand-app-panel').forEach(renderPanel);
    }

    renderAll();
})();
</script>
