@php
    // Platform-default brand values (fall back to the Heritage defaults the apps ship with).
    $bPrimary   = $settings['brand_primary']   ?? '#1A365D';
    $bSecondary = $settings['brand_secondary'] ?? '#9B2C2C';
    $bTertiary  = $settings['brand_tertiary']  ?? '#D4AF37';
    $bAccent    = $settings['brand_accent']    ?? '#F37021';
    $bName      = $settings['app_name']        ?? '';
    $bLogo      = $settings['brand_app_logo']  ?? null;
    $bFlag      = ($settings['branding_dynamic_enabled'] ?? '0') === '1';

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
@endphp

<form action="{{ route('superadmin.settings.branding.update') }}" method="POST" enctype="multipart/form-data" id="brandingForm">
    @csrf
    <h5 class="section-header header-teal"><i class="fas fa-mobile-alt"></i> Mobile App Branding (White-Label)</h5>

    <div class="alert alert-info text-sm">
        <i class="fas fa-info-circle mr-1"></i>
        This is the <strong>platform default</strong> brand used by the Parent, Staff and Driver apps.
        A school can override it from its own edit page. The apps keep their built-in theme until the
        master switch below is ON.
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

    <div class="row">
        {{-- Left: controls --}}
        <div class="col-md-7">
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
                    ['brand_accent', 'Accent', $bAccent, 'Staff/Driver accent, FAB'],
                ] as [$field, $label, $val, $hint])
                <div class="col-6 form-group">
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

            <div class="form-group">
                <label>Mobile App Logo (PNG/JPG, separate from the web logo)</label>
                @if($bLogo)
                    <img src="{{ \App\Support\Media::url($bLogo) }}" height="44" class="d-block my-2 border p-1 bg-white">
                @endif
                <x-adminlte-input-file name="brand_app_logo" igroup-size="sm" placeholder="Choose app logo..." />
                @error('brand_app_logo')<span class="invalid-feedback d-block">{{ $message }}</span>@enderror
                <small class="text-muted">Recommended: square or wide transparent PNG, ~512px. The mobile logo
                    differs in size/aspect from the web logo, so it is uploaded separately.</small>
            </div>

            <div id="wcag_hint" class="text-sm mt-2"></div>
        </div>

        {{-- Right: live phone preview --}}
        <div class="col-md-5">
            <label class="text-muted">Live Preview</label>
            <div style="max-width:230px;margin:auto;border:8px solid #1f2937;border-radius:28px;overflow:hidden;box-shadow:0 6px 18px rgba(0,0,0,.18);">
                <div id="pv_appbar" style="padding:14px 12px;display:flex;align-items:center;gap:8px;">
                    <img id="pv_logo" src="{{ $bLogo ? \App\Support\Media::url($bLogo) : '' }}"
                         style="height:22px;{{ $bLogo ? '' : 'display:none;' }}background:rgba(255,255,255,.15);border-radius:4px;">
                    <span id="pv_title" style="font-weight:600;font-size:14px;">{{ $bName ?: 'App Name' }}</span>
                </div>
                <div style="background:#F8FAFC;padding:14px 12px;min-height:230px;">
                    <div style="background:#fff;border:1px solid #E2E8F0;border-radius:14px;padding:12px;margin-bottom:12px;">
                        <div style="font-weight:600;color:#1E293B;font-size:13px;">Attendance</div>
                        <div style="color:#64748B;font-size:11px;margin-top:2px;">Present today</div>
                        <span id="pv_badge" style="display:inline-block;margin-top:8px;color:#fff;font-size:10px;padding:2px 8px;border-radius:10px;">Notice</span>
                        <span id="pv_star" style="font-size:14px;margin-left:6px;">★</span>
                    </div>
                    <button id="pv_btn" style="width:100%;border:0;border-radius:10px;padding:9px;font-size:12px;font-weight:600;">Pay Fees</button>
                    <div style="display:flex;justify-content:flex-end;margin-top:14px;">
                        <div id="pv_fab" style="width:42px;height:42px;border-radius:50%;display:flex;align-items:center;justify-content:center;color:#fff;font-size:18px;box-shadow:0 3px 8px rgba(0,0,0,.2);">+</div>
                    </div>
                </div>
            </div>
            <p class="text-center text-muted text-sm mt-2">Approximate — actual apps derive light/dark shades automatically.</p>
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
        function L(h){var c=hexToRgb(h).map(function(v){v/=255;return v<=0.03928?v/12.92:Math.pow((v+0.055)/1.055,2.4);});return 0.2126*c[0]+0.7152*c[1]+0.114*c[2];}
        var a = L(h1), b = L(h2); var hi = Math.max(a,b), lo = Math.min(a,b); return (hi+0.05)/(lo+0.05);
    }

    function val(id) { var el = document.getElementById(id); return el ? el.value.trim() : ''; }

    function render() {
        var primary = isHex(val('brand_primary')) ? val('brand_primary') : '#1A365D';
        var secondary = isHex(val('brand_secondary')) ? val('brand_secondary') : '#9B2C2C';
        var tertiary = isHex(val('brand_tertiary')) ? val('brand_tertiary') : '#D4AF37';
        var accent = isHex(val('brand_accent')) ? val('brand_accent') : '#F37021';

        var bar = document.getElementById('pv_appbar');
        bar.style.background = primary; bar.style.color = onColor(primary);
        document.getElementById('pv_title').textContent = val('brand_name_input') || 'App Name';
        var btn = document.getElementById('pv_btn'); btn.style.background = primary; btn.style.color = onColor(primary);
        document.getElementById('pv_badge').style.background = secondary;
        document.getElementById('pv_badge').style.color = onColor(secondary);
        document.getElementById('pv_star').style.color = tertiary;
        var fab = document.getElementById('pv_fab'); fab.style.background = accent; fab.style.color = onColor(accent);

        // WCAG hint for the primary app-bar text
        var ratio = contrast(primary, onColor(primary));
        var hint = document.getElementById('wcag_hint');
        if (ratio < 4.5) {
            hint.innerHTML = '<span class="text-danger"><i class="fas fa-exclamation-triangle"></i> Primary color has low text contrast (' + ratio.toFixed(1) + ':1). Text may be hard to read — consider a darker primary.</span>';
        } else {
            hint.innerHTML = '<span class="text-success"><i class="fas fa-check-circle"></i> Primary contrast OK (' + ratio.toFixed(1) + ':1).</span>';
        }
    }

    // sync color picker <-> hex text, re-render on any change
    document.querySelectorAll('.brand-color-picker').forEach(function (p) {
        p.addEventListener('input', function () {
            var t = document.getElementById(p.dataset.target);
            if (t) t.value = p.value.toUpperCase();
            render();
        });
    });
    document.querySelectorAll('.brand-color-hex').forEach(function (t) {
        t.addEventListener('input', function () {
            if (isHex(t.value)) {
                var picker = document.querySelector('.brand-color-picker[data-target="' + t.id + '"]');
                if (picker) picker.value = t.value;
            }
            render();
        });
    });
    var nameEl = document.getElementById('brand_name_input');
    if (nameEl) nameEl.addEventListener('input', render);

    // One-click preset palettes: fill the 4 color fields + pickers, then re-render.
    function setColor(id, hex) {
        var t = document.getElementById(id);
        if (t) t.value = hex.toUpperCase();
        var picker = document.querySelector('.brand-color-picker[data-target="' + id + '"]');
        if (picker) picker.value = hex;
    }
    document.querySelectorAll('.brand-preset').forEach(function (b) {
        b.addEventListener('click', function () {
            setColor('brand_primary', b.dataset.primary);
            setColor('brand_secondary', b.dataset.secondary);
            setColor('brand_tertiary', b.dataset.tertiary);
            setColor('brand_accent', b.dataset.accent);
            render();
        });
    });

    // live logo preview on file pick
    var fileEl = document.querySelector('#brandingForm input[type="file"]');
    if (fileEl) fileEl.addEventListener('change', function (e) {
        if (e.target.files && e.target.files[0]) {
            var img = document.getElementById('pv_logo');
            img.src = URL.createObjectURL(e.target.files[0]); img.style.display = '';
        }
    });

    render();
})();
</script>
