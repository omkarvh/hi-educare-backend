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
                    $colors = [
                        'brand_primary'   => ['Primary', '#2F7FE0'],
                        'brand_secondary' => ['Secondary', '#6157D6'],
                        'brand_tertiary'  => ['Tertiary', '#1A9E6F'],
                        'brand_accent'    => ['Accent', '#D68A13'],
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
        </div>
    </div>

    <div class="pw-hub-savebar">
        <span class="text-muted small mr-auto"><i class="fas fa-info-circle"></i> Apps refresh branding on next launch.</span>
        <button type="submit" class="btn btn-primary px-4"><i class="fas fa-save"></i> Save branding</button>
    </div>
</form>
