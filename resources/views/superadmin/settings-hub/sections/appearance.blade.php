{{-- Native panel: Appearance. Posts to superadmin.theme.update (existing endpoint). --}}
@php
    $sidebarTheme = $adminSettings->get('admin_sidebar_theme', 'dark');
    $navbarVariant = $adminSettings->get('admin_navbar_variant', 'primary');
    $darkMode = $adminSettings->get('admin_layout_dark_mode', '0') === '1';
    $sidebarFixed = $adminSettings->get('admin_sidebar_fixed', '1') === '1';
    $sidebarMini = $adminSettings->get('admin_sidebar_mini', '1') === '1';
    $presets = ['default' => '#f37021', 'ocean' => '#007bff', 'royal' => '#6f42c1'];
@endphp

<div class="pw-hub-panel-head">
    <h2><i class="fas fa-paint-brush text-primary"></i> Appearance</h2>
    <p>Theme presets, dark mode, sidebar &amp; navbar styling and public brand colors.</p>
</div>

<form data-hub-form action="{{ route('superadmin.theme.update') }}" method="POST">
    @csrf

    {{-- Theme presets --}}
    <div class="card card-outline card-primary">
        <div class="card-header"><h3 class="card-title font-weight-bold"><i class="fas fa-swatchbook"></i> Theme Preset</h3></div>
        <div class="card-body">
            <div class="row text-center">
                @foreach(['default' => 'Default', 'ocean' => 'Ocean', 'royal' => 'Royal', 'custom' => 'Custom'] as $val => $label)
                    <div class="col-3">
                        <label class="d-block mb-0" style="cursor:pointer;">
                            <input type="radio" name="theme" value="{{ $val }}" class="d-none pwh-preset-radio"
                                   {{ $currentTheme === $val ? 'checked' : '' }}>
                            <span class="pwh-preset border rounded p-2 d-block {{ $currentTheme === $val ? 'border-primary shadow' : '' }}">
                                <span class="d-block rounded-sm mb-1" style="height:14px;background:{{ $presets[$val] ?? '#94a3b8' }};"></span>
                                <span class="d-block rounded-sm" style="height:26px;background:#2c2f33;"></span>
                                <small class="d-block mt-1">{{ $label }}</small>
                            </span>
                        </label>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    <div class="row">
        {{-- Sidebar & Navbar --}}
        <div class="col-md-6">
            <div class="card card-outline card-info h-100">
                <div class="card-header"><h3 class="card-title font-weight-bold"><i class="fas fa-columns"></i> Layout</h3></div>
                <div class="card-body">
                    <div class="form-group">
                        <label>Sidebar Theme</label>
                        <select name="admin_sidebar_theme" class="form-control">
                            <option value="dark" {{ $sidebarTheme === 'dark' ? 'selected' : '' }}>Dark Professional</option>
                            <option value="light" {{ $sidebarTheme === 'light' ? 'selected' : '' }}>Light Clean</option>
                            @foreach(['primary','info','success','danger','indigo','purple','navy','teal'] as $v)
                                <option value="{{ $v }}" {{ $sidebarTheme === $v ? 'selected' : '' }}>{{ ucfirst($v) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Navbar Variant</label>
                        <select name="admin_navbar_variant" class="form-control">
                            <option value="white" {{ $navbarVariant === 'white' ? 'selected' : '' }}>Clean White</option>
                            <option value="dark" {{ $navbarVariant === 'dark' ? 'selected' : '' }}>Dark Night</option>
                            @foreach(['primary','info','success','danger','indigo','purple','navy','teal'] as $v)
                                <option value="{{ $v }}" {{ $navbarVariant === $v ? 'selected' : '' }}>{{ ucfirst($v) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="custom-control custom-switch mb-2">
                        <input type="checkbox" class="custom-control-input" id="pwhSidebarFixed" name="admin_sidebar_fixed" value="1" {{ $sidebarFixed ? 'checked' : '' }}>
                        <label class="custom-control-label" for="pwhSidebarFixed">Fixed sidebar</label>
                    </div>
                    <div class="custom-control custom-switch">
                        <input type="checkbox" class="custom-control-input" id="pwhSidebarMini" name="admin_sidebar_mini" value="1" {{ $sidebarMini ? 'checked' : '' }}>
                        <label class="custom-control-label" for="pwhSidebarMini">Sidebar mini on collapse</label>
                    </div>
                </div>
            </div>
        </div>

        {{-- Colors + dark mode --}}
        <div class="col-md-6">
            <div class="card card-outline card-secondary h-100">
                <div class="card-header"><h3 class="card-title font-weight-bold"><i class="fas fa-fill-drip"></i> Colors</h3></div>
                <div class="card-body">
                    <div class="p-3 mb-3 bg-light rounded text-center">
                        <div class="custom-control custom-switch custom-switch-off-light custom-switch-on-dark">
                            <input type="checkbox" class="custom-control-input" id="pwhDark" name="admin_layout_dark_mode" value="1" {{ $darkMode ? 'checked' : '' }}>
                            <label class="custom-control-label font-weight-bold" for="pwhDark"><i class="fas fa-moon"></i> System Dark Mode</label>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-6 form-group text-center">
                            <label class="d-block">Public Primary</label>
                            <input type="color" name="front_primary" class="form-control" style="height:48px;"
                                   value="{{ $adminSettings->get('front_primary_color', '#0d6efd') }}">
                        </div>
                        <div class="col-6 form-group text-center">
                            <label class="d-block">Public Accent</label>
                            <input type="color" name="front_secondary" class="form-control" style="height:48px;"
                                   value="{{ $adminSettings->get('front_secondary_color', '#6c757d') }}">
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-6 form-group text-center">
                            <label class="d-block">Custom Primary</label>
                            <input type="color" name="custom_primary" class="form-control" style="height:48px;"
                                   value="{{ $adminSettings->get('admin_custom_primary', '#f37021') }}">
                        </div>
                        <div class="col-6 form-group text-center">
                            <label class="d-block">Custom Sidebar</label>
                            <input type="color" name="custom_sidebar" class="form-control" style="height:48px;"
                                   value="{{ $adminSettings->get('admin_custom_sidebar', '#343a40') }}">
                        </div>
                    </div>
                    <small class="text-muted">Custom colors apply when the <strong>Custom</strong> preset is selected.</small>
                </div>
            </div>
        </div>
    </div>

    <div class="pw-hub-savebar">
        <span class="text-muted small mr-auto"><i class="fas fa-info-circle"></i> Applies to all superadmins &amp; school admins.</span>
        <button type="submit" class="btn btn-primary px-4"><i class="fas fa-check-circle"></i> Apply changes</button>
    </div>
</form>
