@extends('adminlte::page')

@section('title', 'Master Theme Customizer')

@section('content_header')
<h1>Master Theme & Aesthetic Customizer</h1>
@stop

@section('content')
@include('partials.demo-settings-lock')
<div class="row">
    {{-- 1. GLOBAL BRANDING CARD --}}
    <div class="col-md-12">
        <div class="card card-outline card-info">
            <div class="card-header">
                <h3 class="card-title text-bold"><i class="fas fa-fingerprint"></i> Global Frontend Branding</h3>
                <div class="card-tools">
                    <button type="button" class="btn btn-tool" data-card-widget="collapse"><i class="fas fa-minus"></i></button>
                </div>
            </div>
            <div class="card-body">
                {{-- No hidden 'theme' field here: this form must only save the
                     branding colors, never re-save the panel theme selection. --}}
                <form action="{{ route('superadmin.theme.update') }}" method="POST">
                    @csrf
                    <div class="row">
                        <div class="col-md-3">
                            <div class="form-group text-center">
                                <label class="d-block">Primary Brand Color</label>
                                <input type="color" name="front_primary" class="form-control form-control-color w-100" value="{{ $adminSettings['front_primary_color'] ?? '#0d6efd' }}" style="height: 60px;">
                                <small class="text-muted">Main action color across the public site.</small>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group text-center">
                                <label class="d-block">Secondary Accent Color</label>
                                <input type="color" name="front_secondary" class="form-control form-control-color w-100" value="{{ $adminSettings['front_secondary_color'] ?? '#6c757d' }}" style="height: 60px;">
                                <small class="text-muted">Used for secondary buttons and accents.</small>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group text-center">
                                <label class="d-block">Platform Console Accent</label>
                                <input type="color" name="platform_accent" class="form-control form-control-color w-100" value="{{ $adminSettings['admin_platform_accent'] ?? '#0e7490' }}" style="height: 60px;">
                                <small class="text-muted">Superadmin dashboards only — kept distinct from the school panel color.</small>
                            </div>
                        </div>
                        <div class="col-md-3">
                            {{-- Invisible label keeps the button top-aligned with the
                                 color swatches; 60px matches their height exactly. --}}
                            <div class="form-group text-center">
                                <label class="d-block">&nbsp;</label>
                                <button type="submit" class="btn btn-info btn-block" style="height: 60px;"><i class="fas fa-save"></i> Save Brand Identity</button>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- 2. MASTER DASHBOARD AESTHETICS --}}
    <div class="col-md-12">
        <form action="{{ route('superadmin.theme.update') }}" method="POST">
            @csrf


            <div class="card card-outline card-primary">
                <div class="card-header">
                    <h3 class="card-title text-bold"><i class="fas fa-tachometer-alt"></i> Master Dashboard Aesthetics (AdminLTE)</h3>
                </div>
                <div class="card-body">
                    <div class="row">
                        {{-- Sidebar Controls --}}
                        <div class="col-md-4">
                            <h5 class="text-primary border-bottom pb-2 mb-3"><i class="fas fa-columns"></i> Sidebar Design</h5>

                            <div class="form-group">
                                <label>Sidebar Theme</label>
                                <select name="admin_sidebar_theme" class="form-control">
                                    <option value="dark" {{ ($adminSettings['admin_sidebar_theme'] ?? 'dark') === 'dark' ? 'selected' : '' }}>Dark Professional (Charcoal)</option>
                                    <option value="light" {{ ($adminSettings['admin_sidebar_theme'] ?? 'dark') === 'light' ? 'selected' : '' }}>Light Clean (White)</option>
                                    @foreach(['primary', 'secondary', 'info', 'success', 'danger', 'indigo', 'purple', 'pink', 'navy', 'lightblue', 'teal', 'cyan'] as $v)
                                    <option value="{{ $v }}" {{ ($adminSettings['admin_sidebar_theme'] ?? 'dark') === $v ? 'selected' : '' }}>Legacy {{ ucfirst($v) }} (Solid)</option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="form-group">
                                <label>Sidebar Accent Color</label>
                                <select name="admin_sidebar_accent" class="form-control">
                                    @php
                                    $accents = ['primary', 'info', 'success', 'danger', 'warning', 'indigo', 'navy', 'purple', 'fuchsia', 'pink', 'maroon', 'orange', 'lime', 'teal', 'olive'];
                                    @endphp
                                    @foreach($accents as $acc)
                                    <option value="{{ $acc }}" {{ ($adminSettings['admin_sidebar_accent'] ?? 'primary') === $acc ? 'selected' : '' }}>{{ ucfirst($acc) }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="custom-control custom-switch custom-switch-off-danger custom-switch-on-success mb-2">
                                <input type="checkbox" class="custom-control-input" id="sidebar_fixed" name="admin_sidebar_fixed" value="1" {{ ($adminSettings['admin_sidebar_fixed'] ?? '1') === '1' ? 'checked' : '' }}>
                                <label class="custom-control-label" for="sidebar_fixed">Fixed Sidebar (Scroll only content)</label>
                            </div>
                            <div class="custom-control custom-switch mb-2">
                                <input type="checkbox" class="custom-control-input" id="sidebar_mini" name="admin_sidebar_mini" value="1" {{ ($adminSettings['admin_sidebar_mini'] ?? '1') === '1' ? 'checked' : '' }}>
                                <label class="custom-control-label" for="sidebar_mini">Enable Sidebar Mini (On collapse)</label>
                            </div>
                        </div>

                        {{-- Navbar Controls --}}
                        <div class="col-md-4 border-left border-right">
                            <h5 class="text-primary border-bottom pb-2 mb-3"><i class="fas fa-window-maximize"></i> Top Navbar Design</h5>

                            <div class="form-group">
                                <label>Navbar Color Variant</label>
                                <select name="admin_navbar_variant" class="form-control">
                                    <option value="white" {{ ($adminSettings['admin_navbar_variant'] ?? 'primary') === 'white' ? 'selected' : '' }}>Clean White</option>
                                    <option value="dark" {{ ($adminSettings['admin_navbar_variant'] ?? 'primary') === 'dark' ? 'selected' : '' }}>Dark Night</option>
                                    @foreach(['primary', 'secondary', 'info', 'success', 'danger', 'indigo', 'purple', 'pink', 'navy', 'lightblue', 'teal', 'cyan'] as $v)
                                    <option value="{{ $v }}" {{ ($adminSettings['admin_navbar_variant'] ?? 'primary') === $v ? 'selected' : '' }}>Legacy {{ ucfirst($v) }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="custom-control custom-switch custom-switch-off-danger custom-switch-on-success mb-2">
                                <input type="checkbox" class="custom-control-input" id="navbar_fixed" name="admin_navbar_fixed" value="1" {{ ($adminSettings['admin_navbar_fixed'] ?? '1') === '1' ? 'checked' : '' }}>
                                <label class="custom-control-label" for="navbar_fixed">Sticky Top Navbar</label>
                            </div>

                            <div class="mt-4 p-3 bg-light rounded text-center">
                                <i class="fas fa-moon mb-2" style="font-size: 24px;"></i>
                                <div class="custom-control custom-switch custom-switch-off-light custom-switch-on-dark shadow-sm py-2 rounded border">
                                    <input type="checkbox" class="custom-control-input" id="dark_mode" name="admin_layout_dark_mode" value="1" {{ ($adminSettings['admin_layout_dark_mode'] ?? '0') === '1' ? 'checked' : '' }}>
                                    <label class="custom-control-label text-bold" for="dark_mode">ACTIVATE SYSTEM DARK MODE</label>
                                </div>
                                <p class="small text-muted mt-2">Forces the entire dashboard into a premium dark aesthetic.</p>
                            </div>
                        </div>

                        {{-- Theme Presets --}}
                        <div class="col-md-4">
                            <h5 class="text-primary border-bottom pb-2 mb-3"><i class="fas fa-swatchbook"></i> Theme Presets</h5>
                            <p class="small text-muted mb-3">Quickly switch between pre-designed color palettes for the whole system.</p>

                            <div class="row text-center mb-3" id="preset-container">
                                <div class="col-3 px-1">
                                    <div class="preset-box border {{ $currentTheme === 'default' ? 'border-primary shadow selected' : '' }} p-2 rounded" style="cursor: pointer; background: #f4f6f9;" data-preset="default" onclick="selectPreset(this, 'theme_default')">
                                        <div style="height: 15px; background: #f37021;" class="mb-1 rounded-sm"></div>
                                        <div style="height: 30px; background: #343a40;" class="rounded-sm"></div>
                                        <small class="d-block mt-1">Default</small>
                                        <input type="radio" name="theme" id="theme_default" value="default" class="d-none" {{ $currentTheme === 'default' ? 'checked' : '' }}>
                                    </div>
                                </div>
                                <div class="col-3 px-1">
                                    <div class="preset-box border {{ $currentTheme === 'ocean' ? 'border-primary shadow selected' : '' }} p-2 rounded" style="cursor: pointer; background: #f4f6f9;" data-preset="ocean" onclick="selectPreset(this, 'theme_ocean')">
                                        <div style="height: 15px; background: #007bff;" class="mb-1 rounded-sm"></div>
                                        <div style="height: 30px; background: #2c2f33;" class="rounded-sm"></div>
                                        <small class="d-block mt-1">Ocean</small>
                                        <input type="radio" name="theme" id="theme_ocean" value="ocean" class="d-none" {{ $currentTheme === 'ocean' ? 'checked' : '' }}>
                                    </div>
                                </div>
                                <div class="col-3 px-1">
                                    <div class="preset-box border {{ $currentTheme === 'royal' ? 'border-primary shadow selected' : '' }} p-2 rounded" style="cursor: pointer; background: #f4f6f9;" data-preset="royal" onclick="selectPreset(this, 'theme_royal')">
                                        <div style="height: 15px; background: #6f42c1;" class="mb-1 rounded-sm"></div>
                                        <div style="height: 30px; background: #1f1a24;" class="rounded-sm"></div>
                                        <small class="d-block mt-1">Royal</small>
                                        <input type="radio" name="theme" id="theme_royal" value="royal" class="d-none" {{ $currentTheme === 'royal' ? 'checked' : '' }}>
                                    </div>
                                </div>
                                <div class="col-3 px-1">
                                    <div class="preset-box border {{ $currentTheme === 'custom' ? 'border-primary shadow selected' : '' }} p-2 rounded" style="cursor: pointer; background: #f4f6f9;" data-preset="custom" onclick="selectPreset(this, 'theme_custom')">
                                        <div id="custom_preview_primary" style="height: 15px; background: {{ $adminSettings['admin_custom_primary'] ?? 'var(--tpl-primary)' }};" class="mb-1 rounded-sm"></div>
                                        <div id="custom_preview_sidebar" style="height: 30px; background: {{ $adminSettings['admin_custom_sidebar'] ?? '#343a40' }};" class="rounded-sm"></div>
                                        <small class="d-block mt-1">Custom</small>
                                        <input type="radio" name="theme" id="theme_custom" value="custom" class="d-none" {{ $currentTheme === 'custom' ? 'checked' : '' }}>
                                    </div>
                                </div>
                            </div>

                            <hr>
                            <div class="form-group mb-0">
                                <label>Custom Colors</label>
                                <p class="small text-muted mb-2">Used when the <strong>Custom</strong> preset is selected. The primary color becomes the panel-wide accent (buttons, pills, switches, links) on every SuperAdmin and School Admin page.</p>
                                <div class="row">
                                    <div class="col-6">
                                        <label class="small mb-1">Panel Accent (Primary)</label>
                                        <input type="color" name="custom_primary" id="custom_primary_input" class="form-control mb-1" value="{{ $adminSettings['admin_custom_primary'] ?? '#4f46e5' }}" title="Panel Accent (Primary)">
                                    </div>
                                    <div class="col-6">
                                        <label class="small mb-1">Sidebar Background</label>
                                        <input type="color" name="custom_sidebar" id="custom_sidebar_input" class="form-control mb-1" value="{{ $adminSettings['admin_custom_sidebar'] ?? '#343a40' }}" title="Sidebar Background">
                                    </div>
                                </div>
                            </div>
                            <script>
                                /**
                                 * Select a theme preset: check its radio, and
                                 * toggle visual selected state on all preset boxes.
                                 */
                                function selectPreset(clickedBox, radioId) {
                                    // Deselect all preset boxes
                                    document.querySelectorAll('#preset-container .preset-box').forEach(function (box) {
                                        box.classList.remove('border-primary', 'shadow', 'selected');
                                    });
                                    // Select the clicked one
                                    clickedBox.classList.add('border-primary', 'shadow', 'selected');
                                    document.getElementById(radioId).checked = true;
                                }

                                // Touching a custom color selects the Custom preset and updates its swatch.
                                document.getElementById('custom_primary_input').addEventListener('input', function () {
                                    var customBox = document.querySelector('.preset-box[data-preset="custom"]');
                                    selectPreset(customBox, 'theme_custom');
                                    document.getElementById('custom_preview_primary').style.background = this.value;
                                });
                                document.getElementById('custom_sidebar_input').addEventListener('input', function () {
                                    var customBox = document.querySelector('.preset-box[data-preset="custom"]');
                                    selectPreset(customBox, 'theme_custom');
                                    document.getElementById('custom_preview_sidebar').style.background = this.value;
                                });
                            </script>
                        </div>
                    </div>
                </div>
                <div class="card-footer bg-light p-3 border-top">
                    <button type="submit" class="btn btn-primary btn-lg float-right shadow"><i class="fas fa-check-circle"></i> Apply Aesthetic Changes Globally</button>
                    <p class="mb-0 text-muted"><i class="fas fa-history"></i> Changes are applied instantly to all SuperAdmins and School Admins.</p>
                </div>
            </div>
        </form>
    </div>
</div>

<style>
    .preset-box {
        transition: all 0.2s ease;
        border-width: 2px !important;
        border-color: #dee2e6 !important;
        position: relative;
    }

    .preset-box:hover {
        border-color: #007bff !important;
        background: #fff !important;
        transform: translateY(-2px);
    }

    .preset-box.selected {
        border-color: #007bff !important;
        border-width: 3px !important;
        background: #fff !important;
        box-shadow: 0 0 0 3px rgba(0, 123, 255, 0.25) !important;
    }

    .preset-box.selected::after {
        content: '\f058';
        font-family: 'Font Awesome 5 Free';
        font-weight: 900;
        position: absolute;
        top: -8px;
        right: -8px;
        background: #007bff;
        color: #fff;
        border-radius: 50%;
        width: 20px;
        height: 20px;
        font-size: 11px;
        line-height: 20px;
        text-align: center;
    }

    .form-control-color {
        padding: .2rem !important;
    }
</style>
@stop