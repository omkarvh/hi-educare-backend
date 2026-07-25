{{--
    Dashboard design switcher — lives in the TOP NAVBAR beside the school name
    (via the layout's content_top_nav_left yield), so it blends into the UI
    instead of floating over the page.

    Session-only preview: picking a design overrides the rendered dashboard for
    THIS browser session only (nothing is saved), so demo visitors can explore
    every layout freely. Admins with settings.school.manage additionally get a
    "Set as Default" action while previewing (hidden in demo mode).

    Include this at the TOP LEVEL of every school/dashboard/*.blade.php theme
    view (outside any @section) — it registers the navbar section itself.
--}}
@section('content_top_nav_left')
@php
    $tsUser = auth()->user();
    $tsCanManage = $tsUser && $tsUser->can('settings.school.manage');
    $tsVisible = config('app.demo_mode') || $tsCanManage;
@endphp
@if($tsVisible)
@php
    $tsSchool = $school ?? $tsUser->school;
    $tsThemes = \App\Support\DashboardThemes::allowed();
    $tsActive = \App\Support\DashboardThemes::activeStyle($tsSchool);
    $tsPreviewing = \App\Support\DashboardThemes::isPreviewing($tsSchool);
    $tsDefault = $tsSchool->dashboard_style ?? 'classic';
    $tsCanSetDefault = $tsCanManage && !config('app.demo_mode');
    // Compact pill label: "Action V3 (Smart Auto-Arrange) ✨" -> "Action V3"
    $tsActiveLabel = trim(\Illuminate\Support\Str::before(\App\Support\DashboardThemes::ALL[$tsActive] ?? ucfirst($tsActive), '('));
@endphp
<li class="nav-item pw-ts-nav">
    <a class="nav-link pw-ts-toggle {{ $tsPreviewing ? 'is-previewing' : '' }}" href="#" role="button"
       aria-haspopup="true" aria-controls="pwTsMenu"
       onclick="event.preventDefault(); pwTsToggle();">
        <i class="fas fa-palette"></i>
        <span class="pw-ts-toggle-label d-none d-md-inline">{{ $tsActiveLabel }}</span>
        @if($tsPreviewing)
        <span class="pw-ts-preview-badge">Preview</span>
        @endif
        <i class="fas fa-angle-down pw-ts-caret"></i>
    </a>

    <div class="pw-ts-menu" id="pwTsMenu" role="dialog" aria-label="Dashboard designs">
        <div class="pw-ts-menu-head">
            <div>
                <div class="pw-ts-menu-title">Dashboard Designs</div>
                <div class="pw-ts-menu-sub">Click any design to try it instantly &mdash; preview only, nothing is saved.</div>
            </div>
        </div>

        @if($tsPreviewing)
        <div class="pw-ts-preview-bar">
            <span class="pw-ts-preview-bar-text"><i class="fas fa-eye mr-1"></i>Temporary preview &mdash; your saved design is unchanged.</span>
            <span class="pw-ts-preview-bar-actions">
                @if($tsCanSetDefault)
                <form method="POST" action="{{ route('school.dashboard.preview-theme.apply') }}" class="d-inline m-0">
                    @csrf
                    <button type="submit" class="pw-ts-btn pw-ts-btn-primary"><i class="fas fa-save mr-1"></i>Set as Default</button>
                </form>
                @endif
                <a href="{{ route('school.dashboard.preview-theme', 'reset') }}" class="pw-ts-btn"><i class="fas fa-undo mr-1"></i>Exit</a>
            </span>
        </div>
        @endif

        <div class="pw-ts-grid">
            @foreach($tsThemes as $tsKey => $tsLabel)
            <a href="{{ route('school.dashboard.preview-theme', $tsKey) }}"
               class="pw-ts-card {{ $tsKey === $tsActive ? 'is-active' : '' }}"
               title="{{ $tsLabel }}">
                <span class="pw-ts-thumb">
                    <img src="{{ asset('assets/images/themes/' . $tsKey . '.png') }}" alt="{{ $tsLabel }}" loading="lazy"
                         onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                    <span class="pw-ts-thumb-fallback" style="display:none;"><i class="fas fa-th-large"></i></span>
                    @if($tsKey === $tsActive)
                    <span class="pw-ts-check"><i class="fas fa-check"></i></span>
                    @endif
                </span>
                <span class="pw-ts-card-name">{{ $tsLabel }}</span>
                @if($tsKey === $tsDefault)
                <span class="pw-ts-default-tag">Default</span>
                @endif
            </a>
            @endforeach
        </div>
    </div>

    <style>
        .pw-ts-nav { position: relative; }

        .pw-ts-toggle {
            display: inline-flex; align-items: center; gap: 6px;
            font-size: 13px; font-weight: 600; color: #6b7280 !important;
            border: 1px solid #e5e7eb; border-radius: 50px;
            padding: 4px 12px !important; margin: 4px 0 0 6px;
            line-height: 1.4; transition: color .12s ease, border-color .12s ease, background .12s ease;
        }
        .pw-ts-toggle:hover { color: var(--tpl-primary) !important; border-color: var(--tpl-primary-border); background: var(--tpl-primary-soft); }
        .pw-ts-toggle .fa-palette { font-size: 13px; }
        .pw-ts-caret { font-size: 11px; opacity: .6; }
        .pw-ts-toggle.is-previewing { color: #92400e !important; border-color: #fcd34d; background: #fffbeb; }
        .pw-ts-preview-badge {
            background: #f59e0b; color: #fff; font-size: 9.5px; font-weight: 700;
            letter-spacing: .4px; text-transform: uppercase;
            padding: 1px 7px; border-radius: 20px;
        }

        .pw-ts-menu {
            display: none; position: absolute; top: calc(100% + 6px); left: 6px;
            width: 560px; max-width: calc(100vw - 24px);
            max-height: min(70vh, 600px); overflow-y: auto;
            background: #fff; color: #1f2937;
            border-radius: 14px; border: 1px solid rgba(0,0,0,.08);
            box-shadow: 0 18px 50px rgba(0, 0, 0, .22);
            padding: 14px; z-index: 1060;
        }
        .pw-ts-menu.is-open { display: block; animation: pwTsPop .16s ease; }
        @keyframes pwTsPop { from { opacity: 0; transform: translateY(-6px); } to { opacity: 1; transform: translateY(0); } }

        .pw-ts-menu-head { margin-bottom: 12px; }
        .pw-ts-menu-title { font-weight: 700; font-size: 14.5px; color: #111827; }
        .pw-ts-menu-sub { font-size: 12px; color: #6b7280; margin-top: 2px; }

        .pw-ts-preview-bar {
            display: flex; align-items: center; justify-content: space-between; gap: 8px; flex-wrap: wrap;
            background: #fffbeb; border: 1px solid #fde68a; color: #92400e;
            border-radius: 10px; padding: 7px 10px; margin-bottom: 12px; font-size: 12px;
        }
        .pw-ts-preview-bar-actions { display: inline-flex; align-items: center; gap: 6px; }
        .pw-ts-btn {
            display: inline-flex; align-items: center; cursor: pointer;
            border: 1px solid #d1d5db; background: #fff; color: #374151;
            font-size: 11.5px; font-weight: 600; padding: 3px 10px; border-radius: 50px;
            text-decoration: none; transition: background .12s ease;
        }
        .pw-ts-btn:hover { background: #f3f4f6; color: #111827; text-decoration: none; }
        .pw-ts-btn-primary { background: var(--tpl-primary-2); border-color: var(--tpl-primary-2); color: #fff; }
        .pw-ts-btn-primary:hover { background: var(--tpl-primary); color: #fff; }

        .pw-ts-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 10px; }
        @media (max-width: 575px) { .pw-ts-grid { grid-template-columns: repeat(2, 1fr); } }

        .pw-ts-card {
            position: relative; display: block; text-decoration: none;
            border: 2px solid #e5e7eb; border-radius: 10px; overflow: hidden;
            background: #fff; transition: border-color .12s ease, transform .12s ease;
        }
        .pw-ts-card:hover { border-color: #8b5cf6; transform: translateY(-2px); text-decoration: none; }
        .pw-ts-card.is-active { border-color: var(--tpl-primary-2); box-shadow: 0 0 0 3px color-mix(in srgb, var(--tpl-primary-2) 18%, transparent); }

        .pw-ts-thumb { position: relative; display: block; width: 100%; aspect-ratio: 16 / 10; background: #f3f4f6; }
        .pw-ts-thumb img { width: 100%; height: 100%; object-fit: cover; display: block; }
        .pw-ts-thumb-fallback { width: 100%; height: 100%; align-items: center; justify-content: center; color: #c4b5fd; font-size: 26px; background: linear-gradient(135deg, var(--tpl-primary-soft), #f5f3ff); }
        .pw-ts-check {
            position: absolute; top: 6px; right: 6px; width: 22px; height: 22px;
            display: flex; align-items: center; justify-content: center;
            background: var(--tpl-primary-2); color: #fff; border-radius: 50%; font-size: 11px;
            box-shadow: 0 2px 6px rgba(0,0,0,.25);
        }
        .pw-ts-card-name { display: block; padding: 7px 8px; font-size: 11.5px; font-weight: 600; color: #374151; line-height: 1.3; }
        .pw-ts-default-tag {
            position: absolute; top: 6px; left: 6px;
            background: rgba(17, 24, 39, .75); color: #fff;
            font-size: 9.5px; font-weight: 700; letter-spacing: .4px; text-transform: uppercase;
            padding: 2px 7px; border-radius: 20px;
        }
    </style>

    <script>
        function pwTsToggle(force) {
            var menu = document.getElementById('pwTsMenu');
            var open = (typeof force === 'boolean') ? force : !menu.classList.contains('is-open');
            menu.classList.toggle('is-open', open);
        }
        document.addEventListener('click', function (e) {
            var root = document.querySelector('.pw-ts-nav');
            if (root && !root.contains(e.target)) { pwTsToggle(false); }
        });
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') { pwTsToggle(false); }
        });
    </script>
</li>
@endif
@endsection
