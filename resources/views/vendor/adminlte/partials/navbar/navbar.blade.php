@inject('layoutHelper', 'JeroenNoten\LaravelAdminLte\Helpers\LayoutHelper')

<nav class="main-header navbar
    {{ config('adminlte.classes_topnav_nav', 'navbar-expand') }}
    {{ config('adminlte.classes_topnav', 'navbar-white navbar-light') }}">

    {{-- Navbar left links --}}
    <ul class="navbar-nav">
        {{-- Left sidebar toggler link --}}
        @include('adminlte::partials.navbar.menu-item-left-sidebar-toggler')

        {{-- Configured left links --}}
        @each('adminlte::partials.navbar.menu-item', $adminlte->menu('navbar-left'), 'item')

        {{-- Custom left links --}}
        @yield('content_top_nav_left')
    </ul>

    {{-- Navbar right links --}}
    <ul class="navbar-nav ml-auto">
        {{-- Custom right links --}}
        @yield('content_top_nav_right')
        {{-- Academic session indicator / switcher (school panel; feature-flagged) --}}
        @include('partials.academic-context-switcher')
        @include('layouts.partials.language_switcher')

        {{-- Configured right links --}}
        @each('adminlte::partials.navbar.menu-item', $adminlte->menu('navbar-right'), 'item')

        {{-- Quick Nav Mega Menu Button — skipped for Group/Branch admins, whose
             sidebar is short enough that the mega menu only duplicates it. --}}
        @if(Auth::check() && ! (Auth::user()->user_type === 'superadmin' && Auth::user()->is_restricted_admin))
            @include('adminlte::partials.navbar.menu-item-quick-nav')
        @endif

        {{-- User menu link --}}
        @if(Auth::user())
            @if(config('adminlte.usermenu_enabled'))
                @include('adminlte::partials.navbar.menu-item-dropdown-user-menu')
            @else
                @include('adminlte::partials.navbar.menu-item-logout-link')
            @endif
        @endif

        {{-- Right sidebar toggler link --}}
        @if($layoutHelper->isRightSidebarEnabled())
            @include('adminlte::partials.navbar.menu-item-right-sidebar-toggler')
        @endif
    </ul>

</nav>

{{-- Responsive topbar declutter ─────────────────────────────────────────
     The header carries a lot: brand, theme/"Command Center" pill, session +
     language switchers, search, quick-add, notifications, settings gear, apps
     grid and the user menu. On 13–14" laptops — or ANY screen at high browser
     zoom (e.g. 150–170%, which shrinks the effective CSS width well below the
     physical resolution) — that overflows and wraps, which looks broken.

     So we progressively drop the OPTIONAL controls as the viewport shrinks.
     Every item hidden here is still reachable from the sidebar or user menu.
     Essentials always stay: hamburger, brand, notifications, apps grid, avatar.

     Tier 1 (< 1367px)  — compact laptops & zoomed screens: drop the chrome.
     Tier 2 (< 768px)   — phones: also drop the search box. --}}
<style>
    /* ── Tier 1: compact laptops / zoomed screens ── */
    @media (max-width: 1366.98px) {
        /* Dashboard theme / "Command Center" pill */
        .main-header .pw-ts-nav { display: none !important; }

        /* Language switcher (globe + English) */
        .main-header li.nav-item:has(#current-lang) { display: none !important; }

        /* Quick Add (+) dropdown */
        .main-header a.nav-link[title="Quick Add Shortcuts"] { display: none !important; }
        .main-header li:has(> a.nav-link[title="Quick Add Shortcuts"]) { display: none !important; }

        /* Settings Command Center gear (school + superadmin) */
        .main-header .nav-link.sch-hub-navicon,
        .main-header .nav-link.pw-hub-navicon { display: none !important; }

        /* Platform support life-ring — sidebar "Contact Support" still covers it */
        .main-header a.nav-link[title="Contact platform support"] { display: none !important; }
        .main-header li:has(> a.nav-link[title="Contact platform support"]) { display: none !important; }

        /* Academic session switcher — hidden unless a non-current session is
           pinned, in which case the amber "viewing" warning must stay visible. */
        #ac-session-switcher { display: none !important; }
        #ac-session-switcher:has(.ac-pinned-link) { display: list-item !important; }
    }

    /* ── Tier 2: phones (also hide the search box) ── */
    @media (max-width: 767.98px) {
        /* Topnav search form (Search Students...) */
        .main-header .navbar-nav form.form-inline { display: none !important; }
        .main-header li.nav-item:has(> form.form-inline) { display: none !important; }
    }
</style>
