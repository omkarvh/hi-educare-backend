{{-- Inline (not @push('css')): this partial renders inside the page's content
     section, after the layout has already yielded its head CSS. --}}
<style>
    .sa-theme-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(190px, 1fr));
        gap: 14px;
    }
    .sa-theme-card-label { cursor: pointer; margin: 0; display: block; }
    .sa-theme-card-label input[type="checkbox"] { display: none; }
    .sa-theme-card {
        border: 2px solid #e9ecef;
        border-radius: 8px;
        overflow: hidden;
        background: #fff;
        transition: border-color .18s ease, box-shadow .18s ease, opacity .18s ease;
        opacity: .55;
        filter: grayscale(75%);
        height: 100%;
        display: flex;
        flex-direction: column;
    }
    .sa-theme-card-label input[type="checkbox"]:checked + .sa-theme-card {
        border-color: #007bff;
        box-shadow: 0 0 0 3px rgba(0,123,255,.18);
        opacity: 1;
        filter: none;
    }
    .sa-theme-card-label:hover .sa-theme-card { opacity: 1; filter: none; }

    .sa-theme-preview {
        height: 104px;
        background: #f4f6f9;
        position: relative;
        border-bottom: 1px solid #e9ecef;
    }
    .sa-theme-thumb {
        width: 100%; height: 100%;
        object-fit: cover;
        position: absolute; top: 0; left: 0; z-index: 2;
    }
    /* Wireframe fallback, shown only if the PNG is missing. */
    .sa-theme-wire { width: 100%; height: 100%; padding: 10px; display: flex; flex-wrap: wrap; gap: 4px; position: relative; z-index: 1; }
    .sa-theme-wire::before { content: ''; position: absolute; left: 0; top: 0; bottom: 0; width: 28px; background: #343a40; }
    .sa-theme-wire::after  { content: ''; position: absolute; left: 28px; top: 0; right: 0; height: 14px; background: #fff; box-shadow: 0 1px 2px rgba(0,0,0,.1); }
    .sa-theme-wire span { background: #e9ecef; height: 18px; border-radius: 3px; margin-left: 24px; margin-top: 14px; flex: 1 1 40%; }

    .sa-theme-name {
        padding: 9px 10px 4px;
        font-size: 12.5px;
        font-weight: 600;
        text-align: center;
        color: #495057;
        line-height: 1.3;
        flex: 1 1 auto;
    }
    .sa-theme-foot {
        padding: 6px 10px 9px;
        text-align: center;
        font-size: 11.5px;
        font-weight: 600;
        color: #adb5bd;
    }
    .sa-theme-card-label input[type="checkbox"]:checked + .sa-theme-card .sa-theme-foot { color: #007bff; }
    .sa-theme-foot .fa-square      { display: inline; }
    .sa-theme-foot .fa-check-square{ display: none; }
    .sa-theme-card-label input[type="checkbox"]:checked + .sa-theme-card .sa-theme-foot .fa-square       { display: none; }
    .sa-theme-card-label input[type="checkbox"]:checked + .sa-theme-card .sa-theme-foot .fa-check-square { display: inline; }

    .sa-default-badge {
        position: absolute; top: 6px; right: 6px; z-index: 3;
        background: #28a745; color: #fff;
        border-radius: 20px; padding: 2px 9px;
        font-size: 10.5px; font-weight: 700;
        box-shadow: 0 1px 4px rgba(0,0,0,.2);
        display: none;
    }
    .sa-theme-card.is-default .sa-default-badge { display: block; }
    .sa-theme-card.is-default { border-color: #28a745; }
    .sa-theme-card-label input[type="checkbox"]:checked + .sa-theme-card.is-default {
        box-shadow: 0 0 0 3px rgba(40,167,69,.18);
    }
</style>

<form action="{{ route('superadmin.settings.update') }}" method="POST">
    @csrf
    <h5 class="section-header header-warning"><i class="fas fa-th-large"></i> Dashboard Theme Settings</h5>

    @php
        // Single source of truth — same catalog the school panel and the live
        // theme switcher read, so a new theme shows up here automatically.
        $allThemes = \App\Support\DashboardThemes::ALL;

        $allowed = isset($settings['allowed_dashboard_themes'])
            ? json_decode($settings['allowed_dashboard_themes'], true)
            : \App\Support\DashboardThemes::DEFAULT_ALLOWED;
        $allowed = is_array($allowed) ? $allowed : [];

        $currentDefault = old('default_dashboard_theme', $settings['default_dashboard_theme'] ?? 'classic');
    @endphp

    <div class="form-group">
        <label>Allowed Dashboard Themes</label>
        <small class="d-block text-muted mb-3">
            Tick the dashboard styles schools may choose in their own settings. Greyed-out cards are hidden from every school.
        </small>

        <div class="sa-theme-grid" id="saThemeGrid">
            @foreach($allThemes as $key => $label)
                <label class="sa-theme-card-label">
                    <input class="sa-theme-check" type="checkbox"
                           id="theme_{{ $key }}"
                           name="allowed_dashboard_themes[]"
                           value="{{ $key }}"
                           {{ in_array($key, $allowed) ? 'checked' : '' }}>
                    <div class="sa-theme-card {{ $currentDefault === $key ? 'is-default' : '' }}" data-theme="{{ $key }}">
                        <div class="sa-theme-preview">
                            <span class="sa-default-badge">DEFAULT</span>
                            <img src="{{ asset('assets/images/themes/' . $key . '.png') }}"
                                 alt="{{ $label }}" class="sa-theme-thumb"
                                 onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                            <div class="sa-theme-wire" style="display:none;"><span></span><span></span><span style="flex:1 1 100%"></span></div>
                        </div>
                        <div class="sa-theme-name">{{ $label }}</div>
                        <div class="sa-theme-foot">
                            <i class="far fa-square mr-1"></i><i class="fas fa-check-square mr-1"></i>Allowed
                        </div>
                    </div>
                </label>
            @endforeach
        </div>
    </div>

    <div class="form-group mt-4">
        <label>Default Theme for New Schools</label>
        <select name="default_dashboard_theme" id="saDefaultTheme" class="form-control">
            @foreach($allThemes as $key => $label)
                <option value="{{ $key }}" {{ $currentDefault == $key ? 'selected' : '' }}>{{ $label }}</option>
            @endforeach
        </select>
        <small class="form-text text-muted">
            Applied automatically when a new school is created. Choosing a theme here also marks it Allowed —
            a default that schools aren't allowed to use would leave them unable to switch back to it.
        </small>
    </div>

    <div class="tab-save-bar text-right">
        <button type="submit" class="btn btn-primary"><i class="fas fa-save mr-1"></i> Save Dashboard Settings</button>
    </div>
</form>

<script>
(function () {
    var select = document.getElementById('saDefaultTheme');
    var grid   = document.getElementById('saThemeGrid');
    if (!select || !grid) return;

    function markDefault() {
        var chosen = select.value;
        grid.querySelectorAll('.sa-theme-card').forEach(function (card) {
            card.classList.toggle('is-default', card.dataset.theme === chosen);
        });
        // A default the schools can't select would be unreachable — keep it allowed.
        var box = grid.querySelector('.sa-theme-check[value="' + chosen + '"]');
        if (box && !box.checked) box.checked = true;
    }

    select.addEventListener('change', markDefault);

    // Unticking the current default is contradictory; re-tick and explain.
    grid.addEventListener('change', function (e) {
        if (!e.target.classList.contains('sa-theme-check')) return;
        if (!e.target.checked && e.target.value === select.value) {
            e.target.checked = true;
            if (window.toastr) {
                toastr.info('This is the default theme for new schools. Pick a different default first.');
            }
        }
    });

    markDefault();
})();
</script>
