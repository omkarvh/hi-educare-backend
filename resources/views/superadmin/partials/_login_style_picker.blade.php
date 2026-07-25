{{--
    Login design gallery picker (radio cards with pure-CSS mini mockups).

    Usage:
      @include('superadmin.partials._login_style_picker', [
          'name'     => 'platform_login_style',   // input name
          'selected' => $currentValue,            // currently saved key
      ])

    Catalog lives in config/login_styles.php. Preview opens the real page via
    superadmin.settings.login-preview in a new tab.

    The 'custom' design card renders a special paint-brush thumbnail and, when
    selected, shows/hides the builder panel (_custom_login_builder.blade.php)
    which must be included by the parent form.
--}}
@once
<style>
    .lsp-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(230px, 1fr)); gap: 16px; }
    .lsp-card { position: relative; border: 2px solid #e5e7eb; border-radius: 14px; background: #fff; overflow: hidden; transition: border-color .15s, box-shadow .15s; }
    .lsp-card:hover { border-color: #c7d2fe; box-shadow: 0 6px 18px rgba(79, 70, 229, .08); }
    .lsp-card input[type="radio"] { position: absolute; opacity: 0; pointer-events: none; }
    .lsp-card.lsp-active { border-color: #6366f1; box-shadow: 0 6px 20px rgba(99, 102, 241, .18); }
    .lsp-card.lsp-active .lsp-check { opacity: 1; transform: scale(1); }
    .lsp-thumb-wrap { display: block; cursor: pointer; margin: 0; }
    .lsp-thumb { height: 118px; display: flex; padding: 10px; gap: 8px; }
    .lsp-thumb .lsp-pane { border-radius: 6px; }
    .lsp-panel { display: flex; flex-direction: column; justify-content: center; gap: 5px; padding: 10px; }
    .lsp-line { height: 5px; border-radius: 3px; background: rgba(120, 120, 140, .28); }
    .lsp-line.lsp-dark-line { background: rgba(255, 255, 255, .35); }
    .lsp-btn-line { height: 9px; border-radius: 5px; margin-top: 3px; }
    .lsp-check { position: absolute; top: 8px; right: 8px; width: 24px; height: 24px; border-radius: 50%; background: #6366f1; color: #fff; display: flex; align-items: center; justify-content: center; font-size: 12px; opacity: 0; transform: scale(.6); transition: all .15s; z-index: 2; }
    .lsp-meta { padding: 10px 12px 12px; border-top: 1px solid #f1f5f9; }
    .lsp-meta .lsp-label { font-weight: 700; font-size: .86rem; color: #1f2937; line-height: 1.25; }
    .lsp-meta .lsp-tagline { font-size: .74rem; color: #6b7280; margin: 3px 0 8px; line-height: 1.35; min-height: 30px; }
    .lsp-badge { display: inline-block; font-size: .62rem; font-weight: 700; text-transform: uppercase; letter-spacing: .5px; padding: 2px 8px; border-radius: 10px; background: #eef2ff; color: #4f46e5; margin-left: 6px; vertical-align: 2px; }
    .lsp-badge-custom { background: linear-gradient(135deg, #eef2ff, #e0e7ff); color: #6366f1; }
    .lsp-preview-btn { font-size: .74rem; font-weight: 600; color: #4f46e5; text-decoration: none; }
    .lsp-preview-btn:hover { color: #3730a3; text-decoration: none; }

    /* Custom card special thumbnail */
    .lsp-thumb-custom {
        height: 118px;
        display: flex;
        align-items: center;
        justify-content: center;
        background: linear-gradient(135deg, #6366f1 0%, #818cf8 50%, #a78bfa 100%);
        position: relative;
        overflow: hidden;
    }
    .lsp-thumb-custom::before {
        content: '';
        position: absolute;
        inset: 0;
        background: repeating-linear-gradient(45deg, transparent, transparent 12px, rgba(255,255,255,.06) 12px, rgba(255,255,255,.06) 24px);
    }
    .lsp-thumb-custom .lsp-custom-icon {
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 6px;
        position: relative;
        z-index: 1;
    }
    .lsp-thumb-custom .lsp-custom-icon i {
        font-size: 28px;
        color: #fff;
        text-shadow: 0 2px 8px rgba(0,0,0,.15);
    }
    .lsp-thumb-custom .lsp-custom-icon span {
        font-size: .68rem;
        font-weight: 700;
        color: rgba(255,255,255,.9);
        text-transform: uppercase;
        letter-spacing: 1px;
    }
</style>
@endonce

@php
    $lspStyles = config('login_styles', []);
    $lspSelected = $selected ?? 'default';
    if (!array_key_exists($lspSelected, $lspStyles)) { $lspSelected = 'default'; }
    $lspName = $name ?? 'platform_login_style';
    $lspGroup = 'lsp_' . str_replace(['[', ']', '.'], '_', $lspName);
@endphp

<div class="lsp-grid" data-lsp-group="{{ $lspGroup }}">
    @foreach($lspStyles as $key => $style)
    @php $t = $style['thumb']; $isCustom = !empty($style['customizable']); @endphp
    <div class="lsp-card {{ $lspSelected === $key ? 'lsp-active' : '' }}" data-lsp-key="{{ $key }}">
        <span class="lsp-check"><i class="fas fa-check"></i></span>
        <label class="lsp-thumb-wrap">
            <input type="radio" name="{{ $lspName }}" value="{{ $key }}" {{ $lspSelected === $key ? 'checked' : '' }}>

            @if($isCustom)
                {{-- Special custom design thumbnail --}}
                <span class="lsp-thumb-custom">
                    <span class="lsp-custom-icon">
                        <i class="fas fa-palette"></i>
                        <span>Your Design</span>
                    </span>
                </span>
            @else
                <span class="lsp-thumb d-flex" style="background: {{ $t['layout'] === 'split' ? $t['panel'] : $t['bg'] }};">
                    @if($t['layout'] === 'split')
                        <span class="lsp-pane" style="flex: 1.1; background: {{ $t['bg'] }};"></span>
                        <span class="lsp-pane lsp-panel" style="flex: 1; background: {{ $t['panel'] }}; border: 1px solid rgba(0,0,0,.05);">
                            <span class="lsp-line {{ $t['dark'] ? 'lsp-dark-line' : '' }}" style="width: 70%;"></span>
                            <span class="lsp-line {{ $t['dark'] ? 'lsp-dark-line' : '' }}" style="width: 90%;"></span>
                            <span class="lsp-line {{ $t['dark'] ? 'lsp-dark-line' : '' }}" style="width: 90%;"></span>
                            <span class="lsp-btn-line" style="width: 90%; background: {{ $t['accent'] }};"></span>
                        </span>
                    @else
                        <span class="lsp-pane lsp-panel mx-auto my-auto" style="width: 62%; height: 84%; background: {{ $t['panel'] }}; {{ $t['dark'] ? 'backdrop-filter: blur(2px); border: 1px solid rgba(255,255,255,.15);' : 'border: 1px solid rgba(0,0,0,.06); box-shadow: 0 3px 10px rgba(0,0,0,.08);' }}">
                            <span class="lsp-line {{ $t['dark'] ? 'lsp-dark-line' : '' }}" style="width: 55%; margin: 0 auto;"></span>
                            <span class="lsp-line {{ $t['dark'] ? 'lsp-dark-line' : '' }}" style="width: 85%; margin: 0 auto;"></span>
                            <span class="lsp-line {{ $t['dark'] ? 'lsp-dark-line' : '' }}" style="width: 85%; margin: 0 auto;"></span>
                            <span class="lsp-btn-line" style="width: 85%; margin: 3px auto 0; background: {{ $t['accent'] }};"></span>
                        </span>
                    @endif
                </span>
            @endif
        </label>
        <div class="lsp-meta d-flex flex-column">
            <div>
                <span class="lsp-label">{{ $style['label'] }}</span>
                @if(!empty($style['badge']))<span class="lsp-badge {{ $isCustom ? 'lsp-badge-custom' : '' }}">{{ $style['badge'] }}</span>@endif
            </div>
            <div class="lsp-tagline">{{ $style['tagline'] }}</div>
            @if($isCustom)
                <span class="lsp-preview-btn" style="cursor: default; opacity: .5;" title="Save your custom design first, then use Live Preview">
                    <i class="fas fa-palette mr-1"></i> Configure below
                </span>
            @else
                <a href="{{ route('superadmin.settings.login-preview', $key) }}" target="_blank" rel="noopener" class="lsp-preview-btn">
                    <i class="fas fa-external-link-alt mr-1"></i> Live Preview
                </a>
            @endif
        </div>
    </div>
    @endforeach
</div>

@once
<script>
    document.addEventListener('change', function (e) {
        if (!e.target.matches('.lsp-grid input[type="radio"]')) return;
        var grid = e.target.closest('.lsp-grid');
        grid.querySelectorAll('.lsp-card').forEach(function (c) { c.classList.remove('lsp-active'); });
        e.target.closest('.lsp-card').classList.add('lsp-active');

        // Toggle the custom login builder panel visibility.
        // Find the builder panel that follows this grid (sibling in the same form).
        var selectedKey = e.target.value;
        var form = grid.closest('form');
        if (!form) return;
        var builders = form.querySelectorAll('.clb-panel');
        builders.forEach(function (panel) {
            if (selectedKey === 'custom') {
                panel.classList.add('clb-visible');
            } else {
                panel.classList.remove('clb-visible');
            }
        });
    });

    // On page load, show the builder if custom is already selected.
    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('.lsp-grid').forEach(function (grid) {
            var checked = grid.querySelector('input[type="radio"]:checked');
            if (checked && checked.value === 'custom') {
                var form = grid.closest('form');
                if (form) {
                    form.querySelectorAll('.clb-panel').forEach(function (p) { p.classList.add('clb-visible'); });
                }
            }
        });
    });
</script>
@endonce
