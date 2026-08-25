{{-- Native panel: App Branding (mobile white-label). Posts to superadmin.settings.branding.update. --}}
@php $brandingOn = ($settings['branding_dynamic_enabled'] ?? '0') === '1'; @endphp

<div class="pw-hub-panel-head">
    <h2><i class="fas fa-fingerprint text-primary"></i> App Branding</h2>
    <p>White-label the parent, staff &amp; driver mobile apps with your own identity.</p>
</div>

<form data-hub-form action="{{ route('superadmin.settings.branding.update') }}" method="POST" enctype="multipart/form-data">
    @csrf

    <div class="card card-outline card-info">
        <div class="card-header"><h3 class="card-title font-weight-bold"><i class="fas fa-mobile-alt"></i> Mobile Identity</h3></div>
        <div class="card-body">
            <div class="p-3 mb-3 rounded d-flex align-items-center" style="gap:12px;background:#f2f6fc;">
                <div class="custom-control custom-switch custom-switch-off-danger custom-switch-on-success">
                    <input type="checkbox" class="custom-control-input" id="pwhBrandOn" name="branding_dynamic_enabled" value="1" {{ $brandingOn ? 'checked' : '' }}>
                    <label class="custom-control-label font-weight-bold" for="pwhBrandOn">Enable dynamic branding</label>
                </div>
                <small class="text-muted ml-auto">When off, apps use the built-in default brand.</small>
            </div>

            <div class="form-group">
                <label>App Name <small class="text-muted">(max 40 chars)</small></label>
                <input type="text" name="app_name" class="form-control" maxlength="40"
                       value="{{ $settings['app_name'] ?? '' }}" placeholder="Shown under the app icon">
            </div>

            <div class="form-group">
                <label>App Logo <small class="text-muted">(PNG/JPG, ≤ 2MB — separate from the web logo)</small></label>
                <input type="file" name="brand_app_logo" class="form-control-file" accept="image/png,image/jpeg">
                @if(!empty($settings['brand_app_logo']))
                    <div class="mt-2"><img src="{{ \App\Support\Media::url($settings['brand_app_logo']) }}" alt="app logo" style="height:44px;"></div>
                @endif
            </div>
        </div>
    </div>

    <div class="card card-outline card-secondary">
        <div class="card-header"><h3 class="card-title font-weight-bold"><i class="fas fa-palette"></i> Brand Palette</h3></div>
        <div class="card-body">
            <div class="row">
                @php
                    // Defaults must match BrandingService::hardDefaults(), or an
                    // untouched install saves a colour it was never actually using.
                    $colors = [
                        'brand_primary'   => ['Primary', '#1A365D'],
                        'brand_secondary' => ['Secondary', '#9B2C2C'],
                        'brand_tertiary'  => ['Tertiary', '#D4AF37'],
                        'brand_accent'    => ['Accent', '#F37021'],
                    ];
                @endphp
                @foreach($colors as $name => [$label, $default])
                    <div class="col-3 form-group text-center">
                        <label class="d-block">{{ $label }}</label>
                        <input type="color" name="{{ $name }}" class="form-control" style="height:52px;"
                               value="{{ $settings[$name] ?? $default }}">
                    </div>
                @endforeach
            </div>
            <small class="text-muted">Colors drive buttons, headers and accents inside the mobile apps.</small>

            {{-- This panel edits the SHARED brand only; it deliberately posts no
                 apps[] blocks, so saving here never disturbs a per-app override. --}}
            <div class="alert alert-light border mt-3 mb-0 text-sm">
                <i class="fas fa-mobile-alt mr-1"></i>
                The Parent, Staff and Driver apps inherit these values. To give one app its own name,
                logo or colours, use <a href="{{ route('superadmin.settings.index') }}#content-branding">Settings → App Branding</a>.
                Saving here leaves any per-app override untouched.
            </div>
        </div>
    </div>

    <div class="pw-hub-savebar">
        <span class="text-muted small mr-auto"><i class="fas fa-info-circle"></i> Apps refresh branding on next launch.</span>
        <button type="submit" class="btn btn-primary px-4"><i class="fas fa-save"></i> Save branding</button>
    </div>
</form>
