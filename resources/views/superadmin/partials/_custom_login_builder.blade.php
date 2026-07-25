{{--
    Custom Login Page Design Builder.

    A configuration panel for building a custom login page design. Appears below
    the gallery when the "Custom Design" card is selected. All controls use
    nested input names (custom_login_config[...]) so they arrive as a PHP array.

    Usage:
      @include('superadmin.partials._custom_login_builder', [
          'fieldPrefix' => 'custom_login_config',
          'config'      => $existingConfig ?? [],
      ])
--}}

@php
    $clb = is_array($config ?? null) ? $config : [];
    $fp  = $fieldPrefix ?? 'custom_login_config';

    // Defaults for all configurable properties.
    $defaults = [
        'layout'            => 'centered',
        'bg_type'           => 'gradient',
        'bg_color'          => '#1A365D',
        'bg_gradient_from'  => '#0f172a',
        'bg_gradient_to'    => '#1e3a5f',
        'bg_gradient_angle' => 135,
        'panel_bg'          => '#ffffff',
        'panel_opacity'     => 100,
        'panel_blur'        => 0,
        'accent_color'      => '#6366f1',
        'text_color'        => '#1f2937',
        'heading_text'      => 'Welcome Back',
        'subheading_text'   => 'Sign in to your account',
        'font'              => 'Inter',
        'button_radius'     => 'rounded-xl',
        'show_footer'       => true,
        'footer_text'       => '© ' . date('Y') . ' Your Institution',
    ];

    // Merge saved config over defaults.
    $c = array_merge($defaults, $clb);
@endphp

@once
<style>
    /* ── Custom Login Builder ── */
    .clb-panel {
        display: none;
        margin-top: 20px;
        border: 2px solid #e0e7ff;
        border-radius: 16px;
        background: #fafbff;
        overflow: hidden;
        animation: clbSlideIn .3s ease;
    }
    .clb-panel.clb-visible { display: block; }
    @keyframes clbSlideIn { from { opacity: 0; transform: translateY(-8px); } to { opacity: 1; transform: translateY(0); } }

    .clb-header {
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 16px 20px;
        background: linear-gradient(135deg, #eef2ff 0%, #e0e7ff 100%);
        border-bottom: 1px solid #c7d2fe;
    }
    .clb-header-icon {
        width: 40px;
        height: 40px;
        border-radius: 12px;
        background: #6366f1;
        color: #fff;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 16px;
    }
    .clb-header h5 { margin: 0; font-weight: 700; font-size: .95rem; color: #312e81; }
    .clb-header p { margin: 2px 0 0; font-size: .78rem; color: #6b7280; }

    .clb-body { padding: 20px; }

    .clb-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 20px;
    }
    @media (max-width: 768px) { .clb-grid { grid-template-columns: 1fr; } }

    .clb-section {
        background: #fff;
        border: 1px solid #e5e7eb;
        border-radius: 12px;
        padding: 16px;
    }
    .clb-section-title {
        font-weight: 700;
        font-size: .82rem;
        color: #374151;
        margin-bottom: 14px;
        display: flex;
        align-items: center;
        gap: 8px;
    }
    .clb-section-title i { color: #6366f1; font-size: .9rem; }

    .clb-field { margin-bottom: 14px; }
    .clb-field:last-child { margin-bottom: 0; }
    .clb-field label {
        display: block;
        font-size: .76rem;
        font-weight: 600;
        color: #4b5563;
        margin-bottom: 5px;
    }

    .clb-color-row {
        display: flex;
        align-items: center;
        gap: 8px;
    }
    .clb-color-picker {
        width: 40px;
        height: 36px;
        padding: 2px;
        border: 1px solid #d1d5db;
        border-radius: 8px;
        cursor: pointer;
        flex-shrink: 0;
    }
    .clb-color-hex {
        flex: 1;
        font-family: monospace;
    }

    /* Layout selector */
    .clb-layout-options {
        display: flex;
        gap: 10px;
    }
    .clb-layout-option {
        flex: 1;
        border: 2px solid #e5e7eb;
        border-radius: 12px;
        padding: 12px;
        text-align: center;
        cursor: pointer;
        transition: all .15s;
        background: #fff;
    }
    .clb-layout-option:hover { border-color: #a5b4fc; }
    .clb-layout-option.clb-lo-active { border-color: #6366f1; background: #eef2ff; }
    .clb-layout-option input { display: none; }
    .clb-layout-option .clb-lo-mockup {
        height: 52px;
        display: flex;
        gap: 4px;
        margin-bottom: 6px;
        border-radius: 6px;
        overflow: hidden;
        border: 1px solid #e5e7eb;
    }
    .clb-layout-option .clb-lo-label { font-size: .72rem; font-weight: 700; color: #374151; }

    /* BG type tabs */
    .clb-bg-tabs {
        display: flex;
        background: #f3f4f6;
        border-radius: 10px;
        padding: 3px;
        margin-bottom: 12px;
    }
    .clb-bg-tab {
        flex: 1;
        padding: 6px 0;
        text-align: center;
        font-size: .72rem;
        font-weight: 600;
        color: #6b7280;
        border-radius: 8px;
        cursor: pointer;
        border: none;
        background: transparent;
        transition: all .15s;
    }
    .clb-bg-tab.clb-bgt-active {
        background: #fff;
        color: #6366f1;
        box-shadow: 0 1px 3px rgba(0,0,0,.08);
    }
    .clb-bg-tab input { display: none; }

    .clb-bg-pane { display: none; }
    .clb-bg-pane.clb-bgp-active { display: block; }

    /* Slider */
    .clb-slider-row {
        display: flex;
        align-items: center;
        gap: 10px;
    }
    .clb-slider-row input[type="range"] { flex: 1; }
    .clb-slider-val {
        min-width: 36px;
        text-align: right;
        font-size: .78rem;
        font-weight: 600;
        color: #4b5563;
    }

    /* Font selector */
    .clb-font-option {
        display: inline-block;
        padding: 6px 14px;
        border: 2px solid #e5e7eb;
        border-radius: 8px;
        font-size: .78rem;
        font-weight: 500;
        cursor: pointer;
        transition: all .15s;
        margin: 0 4px 6px 0;
    }
    .clb-font-option:hover { border-color: #a5b4fc; }
    .clb-font-option.clb-fo-active { border-color: #6366f1; background: #eef2ff; color: #4338ca; }
    .clb-font-option input { display: none; }

    /* Button radius selector */
    .clb-radius-options { display: flex; gap: 8px; flex-wrap: wrap; }
    .clb-radius-opt {
        padding: 6px 14px;
        border: 2px solid #e5e7eb;
        border-radius: 8px;
        font-size: .72rem;
        font-weight: 600;
        cursor: pointer;
        transition: all .15s;
        background: #fff;
    }
    .clb-radius-opt:hover { border-color: #a5b4fc; }
    .clb-radius-opt.clb-ro-active { border-color: #6366f1; background: #eef2ff; color: #4338ca; }
    .clb-radius-opt input { display: none; }

    /* Full-width section */
    .clb-full { grid-column: 1 / -1; }

    /* Mini live preview */
    .clb-preview-wrap {
        grid-column: 1 / -1;
        background: #fff;
        border: 1px solid #e5e7eb;
        border-radius: 12px;
        padding: 16px;
    }
    .clb-preview-title {
        font-weight: 700;
        font-size: .82rem;
        color: #374151;
        margin-bottom: 12px;
        display: flex;
        align-items: center;
        gap: 8px;
    }
    .clb-preview-title i { color: #6366f1; }
    .clb-preview-frame {
        width: 100%;
        height: 220px;
        border-radius: 10px;
        border: 1px solid #e5e7eb;
        overflow: hidden;
        position: relative;
        transition: all .3s ease;
    }
    .clb-preview-frame .clb-pf-bg {
        position: absolute;
        inset: 0;
        transition: all .3s ease;
    }
    .clb-preview-frame .clb-pf-card {
        position: absolute;
        transition: all .3s ease;
        display: flex;
        flex-direction: column;
        justify-content: center;
        padding: 16px;
    }
    .clb-preview-frame .clb-pf-line {
        height: 5px;
        border-radius: 3px;
        margin-bottom: 5px;
        background: rgba(0,0,0,.1);
    }
    .clb-preview-frame .clb-pf-btn {
        height: 10px;
        border-radius: 3px;
        margin-top: 4px;
    }
    .clb-preview-frame .clb-pf-heading {
        font-size: 9px;
        font-weight: 700;
        margin-bottom: 3px;
        line-height: 1.2;
    }
    .clb-preview-frame .clb-pf-sub {
        font-size: 7px;
        margin-bottom: 8px;
        opacity: .7;
    }
    /* Split layout: brand pane on left */
    .clb-preview-frame .clb-pf-brand {
        position: absolute;
        left: 0;
        top: 0;
        bottom: 0;
        transition: all .3s ease;
    }
</style>
@endonce

<div class="clb-panel" id="clb-panel-{{ Str::slug($fp) }}" data-clb-prefix="{{ $fp }}">
    <div class="clb-header">
        <div class="clb-header-icon"><i class="fas fa-palette"></i></div>
        <div>
            <h5>Custom Login Design Builder</h5>
            <p>Configure every aspect of your login page below. Changes take effect on save.</p>
        </div>
    </div>

    <div class="clb-body">
        <div class="clb-grid">
            {{-- ── 1. Layout ── --}}
            <div class="clb-section clb-full">
                <div class="clb-section-title"><i class="fas fa-columns"></i> Layout</div>
                <div class="clb-layout-options" data-clb-layout>
                    <label class="clb-layout-option {{ $c['layout'] === 'split' ? 'clb-lo-active' : '' }}">
                        <input type="radio" name="{{ $fp }}[layout]" value="split" {{ $c['layout'] === 'split' ? 'checked' : '' }}>
                        <div class="clb-lo-mockup">
                            <span style="flex: 1.1; background: #6366f1;"></span>
                            <span style="flex: 1; background: #f8fafc; display:flex; flex-direction:column; justify-content:center; padding:8px; gap:3px;">
                                <span style="height:3px; background:#d1d5db; border-radius:2px; width:60%;"></span>
                                <span style="height:3px; background:#d1d5db; border-radius:2px; width:80%;"></span>
                                <span style="height:5px; background:#6366f1; border-radius:2px; width:80%; margin-top:2px;"></span>
                            </span>
                        </div>
                        <span class="clb-lo-label">Split Panel</span>
                    </label>
                    <label class="clb-layout-option {{ $c['layout'] === 'centered' ? 'clb-lo-active' : '' }}">
                        <input type="radio" name="{{ $fp }}[layout]" value="centered" {{ $c['layout'] === 'centered' ? 'checked' : '' }}>
                        <div class="clb-lo-mockup" style="background: #f1f5f9; justify-content: center; align-items: center;">
                            <span style="width: 45%; height: 80%; background: #fff; border-radius: 6px; border:1px solid #e2e8f0; display:flex; flex-direction:column; justify-content:center; padding:8px; gap:3px;">
                                <span style="height:3px; background:#d1d5db; border-radius:2px; width:60%; margin:0 auto;"></span>
                                <span style="height:3px; background:#d1d5db; border-radius:2px; width:80%; margin:0 auto;"></span>
                                <span style="height:5px; background:#6366f1; border-radius:2px; width:80%; margin:2px auto 0;"></span>
                            </span>
                        </div>
                        <span class="clb-lo-label">Centered Card</span>
                    </label>
                </div>
            </div>

            {{-- ── 2. Background ── --}}
            <div class="clb-section">
                <div class="clb-section-title"><i class="fas fa-image"></i> Background</div>

                <div class="clb-bg-tabs" data-clb-bgtabs>
                    <label class="clb-bg-tab {{ $c['bg_type'] === 'solid' ? 'clb-bgt-active' : '' }}">
                        <input type="radio" name="{{ $fp }}[bg_type]" value="solid" {{ $c['bg_type'] === 'solid' ? 'checked' : '' }}>
                        Solid
                    </label>
                    <label class="clb-bg-tab {{ $c['bg_type'] === 'gradient' ? 'clb-bgt-active' : '' }}">
                        <input type="radio" name="{{ $fp }}[bg_type]" value="gradient" {{ $c['bg_type'] === 'gradient' ? 'checked' : '' }}>
                        Gradient
                    </label>
                    <label class="clb-bg-tab {{ $c['bg_type'] === 'image' ? 'clb-bgt-active' : '' }}">
                        <input type="radio" name="{{ $fp }}[bg_type]" value="image" {{ $c['bg_type'] === 'image' ? 'checked' : '' }}>
                        Image
                    </label>
                </div>

                {{-- Solid pane --}}
                <div class="clb-bg-pane {{ $c['bg_type'] === 'solid' ? 'clb-bgp-active' : '' }}" data-clb-bgpane="solid">
                    <div class="clb-field">
                        <label>Background Color</label>
                        <div class="clb-color-row">
                            <input type="color" class="clb-color-picker" data-clb-sync="{{ $fp }}_bg_color" value="{{ $c['bg_color'] }}">
                            <input type="text" class="form-control form-control-sm clb-color-hex" name="{{ $fp }}[bg_color]" id="{{ $fp }}_bg_color" value="{{ $c['bg_color'] }}" maxlength="7" placeholder="#1A365D">
                        </div>
                    </div>
                </div>

                {{-- Gradient pane --}}
                <div class="clb-bg-pane {{ $c['bg_type'] === 'gradient' ? 'clb-bgp-active' : '' }}" data-clb-bgpane="gradient">
                    <div class="clb-field">
                        <label>From Color</label>
                        <div class="clb-color-row">
                            <input type="color" class="clb-color-picker" data-clb-sync="{{ $fp }}_bg_gradient_from" value="{{ $c['bg_gradient_from'] }}">
                            <input type="text" class="form-control form-control-sm clb-color-hex" name="{{ $fp }}[bg_gradient_from]" id="{{ $fp }}_bg_gradient_from" value="{{ $c['bg_gradient_from'] }}" maxlength="7">
                        </div>
                    </div>
                    <div class="clb-field">
                        <label>To Color</label>
                        <div class="clb-color-row">
                            <input type="color" class="clb-color-picker" data-clb-sync="{{ $fp }}_bg_gradient_to" value="{{ $c['bg_gradient_to'] }}">
                            <input type="text" class="form-control form-control-sm clb-color-hex" name="{{ $fp }}[bg_gradient_to]" id="{{ $fp }}_bg_gradient_to" value="{{ $c['bg_gradient_to'] }}" maxlength="7">
                        </div>
                    </div>
                    <div class="clb-field">
                        <label>Angle ({{ $c['bg_gradient_angle'] }}°)</label>
                        <div class="clb-slider-row">
                            <input type="range" name="{{ $fp }}[bg_gradient_angle]" min="0" max="360" value="{{ $c['bg_gradient_angle'] }}" data-clb-slider>
                            <span class="clb-slider-val">{{ $c['bg_gradient_angle'] }}°</span>
                        </div>
                    </div>
                </div>

                {{-- Image pane --}}
                <div class="clb-bg-pane {{ $c['bg_type'] === 'image' ? 'clb-bgp-active' : '' }}" data-clb-bgpane="image">
                    <div class="clb-field">
                        <label>Upload Background Image</label>
                        <input type="file" name="{{ $fp }}[bg_image_file]" class="form-control-file" accept="image/jpeg,image/png,image/webp">
                        @if(!empty($c['bg_image']))
                        <small class="text-muted mt-1 d-block"><i class="fas fa-check-circle text-success"></i> Current: {{ basename($c['bg_image']) }}</small>
                        @endif
                    </div>
                    <div class="clb-field">
                        <label>Overlay Color (optional)</label>
                        <div class="clb-color-row">
                            <input type="color" class="clb-color-picker" data-clb-sync="{{ $fp }}_bg_color" value="{{ $c['bg_color'] }}">
                            <input type="text" class="form-control form-control-sm clb-color-hex" name="{{ $fp }}[bg_color]" value="{{ $c['bg_color'] }}" maxlength="7">
                        </div>
                    </div>
                </div>
            </div>

            {{-- ── 3. Panel & Colors ── --}}
            <div class="clb-section">
                <div class="clb-section-title"><i class="fas fa-paint-brush"></i> Panel & Colors</div>

                <div class="clb-field">
                    <label>Panel Background</label>
                    <div class="clb-color-row">
                        <input type="color" class="clb-color-picker" data-clb-sync="{{ $fp }}_panel_bg" value="{{ $c['panel_bg'] }}">
                        <input type="text" class="form-control form-control-sm clb-color-hex" name="{{ $fp }}[panel_bg]" id="{{ $fp }}_panel_bg" value="{{ $c['panel_bg'] }}" maxlength="7">
                    </div>
                </div>

                <div class="clb-field">
                    <label>Panel Opacity ({{ $c['panel_opacity'] }}%)</label>
                    <div class="clb-slider-row">
                        <input type="range" name="{{ $fp }}[panel_opacity]" min="10" max="100" value="{{ $c['panel_opacity'] }}" data-clb-slider>
                        <span class="clb-slider-val">{{ $c['panel_opacity'] }}%</span>
                    </div>
                    <small class="text-muted" style="font-size:.7rem;">Below 100% enables glassmorphism effect.</small>
                </div>

                <div class="clb-field">
                    <label>Backdrop Blur ({{ $c['panel_blur'] }}px)</label>
                    <div class="clb-slider-row">
                        <input type="range" name="{{ $fp }}[panel_blur]" min="0" max="30" value="{{ $c['panel_blur'] }}" data-clb-slider>
                        <span class="clb-slider-val">{{ $c['panel_blur'] }}px</span>
                    </div>
                </div>

                <div class="clb-field">
                    <label>Accent Color (buttons, links)</label>
                    <div class="clb-color-row">
                        <input type="color" class="clb-color-picker" data-clb-sync="{{ $fp }}_accent_color" value="{{ $c['accent_color'] }}">
                        <input type="text" class="form-control form-control-sm clb-color-hex" name="{{ $fp }}[accent_color]" id="{{ $fp }}_accent_color" value="{{ $c['accent_color'] }}" maxlength="7">
                    </div>
                </div>

                <div class="clb-field">
                    <label>Text Color (on panel)</label>
                    <div class="clb-color-row">
                        <input type="color" class="clb-color-picker" data-clb-sync="{{ $fp }}_text_color" value="{{ $c['text_color'] }}">
                        <input type="text" class="form-control form-control-sm clb-color-hex" name="{{ $fp }}[text_color]" id="{{ $fp }}_text_color" value="{{ $c['text_color'] }}" maxlength="7">
                    </div>
                </div>
            </div>

            {{-- ── 4. Typography ── --}}
            <div class="clb-section">
                <div class="clb-section-title"><i class="fas fa-font"></i> Typography</div>
                <div class="clb-field">
                    <label>Font Family</label>
                    <div data-clb-fontpicker>
                        @foreach(['Inter', 'Lexend', 'Poppins', 'Outfit', 'Plus Jakarta Sans'] as $font)
                        <label class="clb-font-option {{ $c['font'] === $font ? 'clb-fo-active' : '' }}" style="font-family: '{{ $font }}', sans-serif;">
                            <input type="radio" name="{{ $fp }}[font]" value="{{ $font }}" {{ $c['font'] === $font ? 'checked' : '' }}>
                            {{ $font }}
                        </label>
                        @endforeach
                    </div>
                </div>
            </div>

            {{-- ── 5. Content ── --}}
            <div class="clb-section">
                <div class="clb-section-title"><i class="fas fa-heading"></i> Content</div>
                <div class="clb-field">
                    <label>Heading Text</label>
                    <input type="text" class="form-control form-control-sm" name="{{ $fp }}[heading_text]" value="{{ $c['heading_text'] }}" maxlength="100" placeholder="Welcome Back">
                </div>
                <div class="clb-field">
                    <label>Subheading Text</label>
                    <input type="text" class="form-control form-control-sm" name="{{ $fp }}[subheading_text]" value="{{ $c['subheading_text'] }}" maxlength="200" placeholder="Sign in to your account">
                </div>
                <div class="clb-field">
                    <label>Footer Text</label>
                    <input type="text" class="form-control form-control-sm" name="{{ $fp }}[footer_text]" value="{{ $c['footer_text'] }}" maxlength="200" placeholder="© 2026 Your Institution">
                </div>
            </div>

            {{-- ── 6. Button Style ── --}}
            <div class="clb-section clb-full">
                <div class="clb-section-title"><i class="fas fa-mouse-pointer"></i> Button Style</div>
                <div class="clb-radius-options" data-clb-radius>
                    @foreach([
                        'rounded-none' => 'Sharp',
                        'rounded-lg'   => 'Rounded',
                        'rounded-xl'   => 'Large Rounded',
                        'rounded-full' => 'Pill',
                    ] as $val => $label)
                    <label class="clb-radius-opt {{ $c['button_radius'] === $val ? 'clb-ro-active' : '' }}">
                        <input type="radio" name="{{ $fp }}[button_radius]" value="{{ $val }}" {{ $c['button_radius'] === $val ? 'checked' : '' }}>
                        {{ $label }}
                    </label>
                    @endforeach
                </div>
            </div>

            {{-- ── 7. Mini Live Preview ── --}}
            <div class="clb-preview-wrap">
                <div class="clb-preview-title"><i class="fas fa-eye"></i> Live Preview</div>
                <div class="clb-preview-frame" id="clb-preview-{{ Str::slug($fp) }}">
                    <div class="clb-pf-bg"></div>
                    <div class="clb-pf-brand"></div>
                    <div class="clb-pf-card">
                        <div class="clb-pf-heading"></div>
                        <div class="clb-pf-sub"></div>
                        <div class="clb-pf-line" style="width: 60%;"></div>
                        <div class="clb-pf-line" style="width: 90%;"></div>
                        <div class="clb-pf-line" style="width: 90%;"></div>
                        <div class="clb-pf-btn"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

@once
<script>
document.addEventListener('DOMContentLoaded', function () {

    document.querySelectorAll('.clb-panel').forEach(function (panel) {

        // ── Color pickers sync ──
        panel.querySelectorAll('.clb-color-picker').forEach(function (picker) {
            var targetId = picker.dataset.clbSync;
            picker.addEventListener('input', function () {
                var hex = document.getElementById(targetId);
                if (hex) hex.value = picker.value.toUpperCase();
                updatePreview(panel);
            });
        });
        panel.querySelectorAll('.clb-color-hex').forEach(function (hex) {
            hex.addEventListener('input', function () {
                if (/^#[0-9A-Fa-f]{6}$/.test(hex.value)) {
                    var picker = panel.querySelector('.clb-color-picker[data-clb-sync="' + hex.id + '"]');
                    if (picker) picker.value = hex.value;
                }
                updatePreview(panel);
            });
        });

        // ── Layout selector ──
        panel.querySelectorAll('[data-clb-layout] input').forEach(function (radio) {
            radio.addEventListener('change', function () {
                panel.querySelectorAll('.clb-layout-option').forEach(function (o) { o.classList.remove('clb-lo-active'); });
                radio.closest('.clb-layout-option').classList.add('clb-lo-active');
                updatePreview(panel);
            });
        });

        // ── BG type tabs ──
        panel.querySelectorAll('[data-clb-bgtabs] input').forEach(function (radio) {
            radio.addEventListener('change', function () {
                panel.querySelectorAll('.clb-bg-tab').forEach(function (t) { t.classList.remove('clb-bgt-active'); });
                radio.closest('.clb-bg-tab').classList.add('clb-bgt-active');
                panel.querySelectorAll('.clb-bg-pane').forEach(function (p) { p.classList.remove('clb-bgp-active'); });
                var pane = panel.querySelector('[data-clb-bgpane="' + radio.value + '"]');
                if (pane) pane.classList.add('clb-bgp-active');
                updatePreview(panel);
            });
        });

        // ── Sliders ──
        panel.querySelectorAll('[data-clb-slider]').forEach(function (slider) {
            slider.addEventListener('input', function () {
                var val = slider.closest('.clb-slider-row').querySelector('.clb-slider-val');
                if (val) val.textContent = slider.value + (slider.name.includes('angle') ? '°' : (slider.name.includes('blur') ? 'px' : '%'));
                updatePreview(panel);
            });
        });

        // ── Font picker ──
        panel.querySelectorAll('[data-clb-fontpicker] input').forEach(function (radio) {
            radio.addEventListener('change', function () {
                panel.querySelectorAll('.clb-font-option').forEach(function (o) { o.classList.remove('clb-fo-active'); });
                radio.closest('.clb-font-option').classList.add('clb-fo-active');
                updatePreview(panel);
            });
        });

        // ── Button radius ──
        panel.querySelectorAll('[data-clb-radius] input').forEach(function (radio) {
            radio.addEventListener('change', function () {
                panel.querySelectorAll('.clb-radius-opt').forEach(function (o) { o.classList.remove('clb-ro-active'); });
                radio.closest('.clb-radius-opt').classList.add('clb-ro-active');
                updatePreview(panel);
            });
        });

        // ── Text inputs ──
        panel.querySelectorAll('input[type="text"]').forEach(function (inp) {
            inp.addEventListener('input', function () { updatePreview(panel); });
        });

        // ── Initial preview ──
        updatePreview(panel);
    });

    function getVal(panel, name) {
        var prefix = panel.dataset.clbPrefix;
        var exactName = prefix + '[' + name + ']';
        
        // CSS selectors with brackets must be escaped, or we can use attribute selectors with quotes.
        // E.g., [name="custom_login_config[layout]"]
        var el = panel.querySelector('[name="' + exactName + '"]');
        if (!el) return '';
        
        if (el.type === 'radio' || el.type === 'checkbox') {
            var checked = panel.querySelector('[name="' + exactName + '"]:checked');
            return checked ? checked.value : '';
        }
        return el.value;
    }

    function updatePreview(panel) {
        var prefix = panel.dataset.clbPrefix;
        var frame = panel.querySelector('.clb-preview-frame');
        if (!frame) return;

        var layout      = getVal(panel, 'layout') || 'centered';
        var bgType      = getVal(panel, 'bg_type') || 'gradient';
        var bgColor     = getVal(panel, 'bg_color') || '#1A365D';
        var gradFrom    = getVal(panel, 'bg_gradient_from') || '#0f172a';
        var gradTo      = getVal(panel, 'bg_gradient_to') || '#1e3a5f';
        var gradAngle   = getVal(panel, 'bg_gradient_angle') || '135';
        var panelBg     = getVal(panel, 'panel_bg') || '#ffffff';
        var panelOp     = parseInt(getVal(panel, 'panel_opacity') || '100', 10);
        var panelBlur   = parseInt(getVal(panel, 'panel_blur') || '0', 10);
        var accent      = getVal(panel, 'accent_color') || '#6366f1';
        var textColor   = getVal(panel, 'text_color') || '#1f2937';
        var fontFamily  = getVal(panel, 'font') || 'Inter';
        var heading     = getVal(panel, 'heading_text') || 'Welcome Back';
        var subheading  = getVal(panel, 'subheading_text') || 'Sign in to your account';
        var btnRadius   = getVal(panel, 'button_radius') || 'rounded-xl';

        // BG
        var bg = frame.querySelector('.clb-pf-bg');
        if (bgType === 'solid') {
            bg.style.background = bgColor;
        } else if (bgType === 'gradient') {
            bg.style.background = 'linear-gradient(' + gradAngle + 'deg, ' + gradFrom + ', ' + gradTo + ')';
        } else {
            bg.style.background = bgColor; // fallback for image
        }

        // Panel color with opacity
        function hexToRgba(hex, alpha) {
            hex = hex.replace('#', '');
            var r = parseInt(hex.substring(0, 2), 16);
            var g = parseInt(hex.substring(2, 4), 16);
            var b = parseInt(hex.substring(4, 6), 16);
            return 'rgba(' + r + ',' + g + ',' + b + ',' + alpha + ')';
        }
        var panelBgColor = hexToRgba(panelBg, panelOp / 100);

        var brand = frame.querySelector('.clb-pf-brand');
        var card = frame.querySelector('.clb-pf-card');

        if (layout === 'split') {
            brand.style.display = 'block';
            brand.style.width = '45%';
            brand.style.background = accent;

            card.style.position = 'absolute';
            card.style.left = '45%';
            card.style.top = '0';
            card.style.right = '0';
            card.style.bottom = '0';
            card.style.width = 'auto';
            card.style.height = 'auto';
            card.style.borderRadius = '0';
            card.style.background = panelBgColor;
            if (panelBlur > 0) {
                card.style.backdropFilter = 'blur(' + panelBlur + 'px)';
            } else {
                card.style.backdropFilter = 'none';
            }
        } else {
            brand.style.display = 'none';

            card.style.position = 'absolute';
            card.style.left = '50%';
            card.style.top = '50%';
            card.style.transform = 'translate(-50%, -50%)';
            card.style.right = 'auto';
            card.style.bottom = 'auto';
            card.style.width = '55%';
            card.style.height = '75%';
            card.style.borderRadius = '12px';
            card.style.background = panelBgColor;
            if (panelBlur > 0) {
                card.style.backdropFilter = 'blur(' + panelBlur + 'px)';
                card.style.border = '1px solid rgba(255,255,255,.15)';
                card.style.boxShadow = 'none';
            } else {
                card.style.backdropFilter = 'none';
                card.style.border = '1px solid rgba(0,0,0,.06)';
                card.style.boxShadow = '0 3px 10px rgba(0,0,0,.08)';
            }
        }

        // Apply Font
        frame.style.fontFamily = "'" + fontFamily + "', sans-serif";

        // Text
        var headingEl = card.querySelector('.clb-pf-heading');
        var subEl = card.querySelector('.clb-pf-sub');
        headingEl.textContent = heading;
        headingEl.style.color = textColor;
        subEl.textContent = subheading;
        subEl.style.color = textColor;

        // Lines + button
        card.querySelectorAll('.clb-pf-line').forEach(function (line) {
            // Derive a subtle line color from the text color
            line.style.background = textColor.replace('#', '');
            line.style.background = hexToRgba(textColor, 0.15);
        });

        var btn = card.querySelector('.clb-pf-btn');
        btn.style.background = accent;
        btn.style.width = '90%';

        var radiusMap = { 'rounded-none': '0', 'rounded-lg': '4px', 'rounded-xl': '6px', 'rounded-full': '20px' };
        btn.style.borderRadius = radiusMap[btnRadius] || '6px';
    }
});
</script>
@endonce
