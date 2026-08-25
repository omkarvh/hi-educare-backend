@extends('adminlte::master')

@inject('layoutHelper', 'JeroenNoten\LaravelAdminLte\Helpers\LayoutHelper')
@inject('preloaderHelper', 'JeroenNoten\LaravelAdminLte\Helpers\PreloaderHelper')

@section('meta_tags')
    @php
        // $dynamicFaviconUrl is View::share'd by BuildMenuListener (per-school/per-platform).
        // Fallback: read from platform settings directly if not authenticated yet.
        $__favicon = $dynamicFaviconUrl ?? null;
        if (!$__favicon) {
            try {
                $__fv = \App\Models\Setting::where('key', 'favicon')->value('value');
                $__favicon = $__fv ? asset('storage/' . $__fv) : asset('favicon.ico');
            } catch (\Exception $e) {
                $__favicon = asset('favicon.ico');
            }
        }
    @endphp
    <link rel="icon" type="image/png" href="{{ $__favicon }}">
@stop

@section('adminlte_css')
{{-- TPL design system — central tokens + shared components (tpl-card, tpl-btn-*, tpl-chip, ...).
     Re-theme the whole panel by editing --tpl-primary in public/css/tpl-theme.css. --}}
<link rel="stylesheet" href="{{ asset('css/tpl-theme.css') }}?v={{ @filemtime(public_path('css/tpl-theme.css')) ?: 1 }}">
@stack('css')
@yield('css')

{{-- DYNAMIC THEME INJECTION --}}
@php
// Admin theme settings — reuse the cached `admin_%` bag (no extra query).
$settings = \App\Support\AdminUiSettings::all();
$adminTheme = $settings['admin_theme'] ?? 'default';
$customPrimary = $settings['admin_custom_primary'] ?? '#f37021';
$customSidebar = $settings['admin_custom_sidebar'] ?? '#2c2f33';

// Resolve the chosen "Sidebar Accent Color" to a hex so the active-item marker
// (border-left / active submenu text) actually follows the dropdown instead of
// the hard-coded brand orange in custom_v3.css. For the Custom theme the accent
// deliberately tracks the custom primary so both stay in sync.
$sidebarAccentMap = [
    'primary' => '#007bff', 'info' => '#17a2b8', 'success' => '#28a745',
    'danger' => '#dc3545', 'warning' => '#ffc107', 'indigo' => '#6610f2',
    'navy' => '#001f3f', 'purple' => '#6f42c1', 'fuchsia' => '#f012be',
    'pink' => '#e83e8c', 'maroon' => '#d81b60', 'orange' => '#fd7e14',
    'lime' => '#01ff70', 'teal' => '#20c997', 'olive' => '#3d9970',
];
$sidebarAccentKey = $settings['admin_sidebar_accent'] ?? 'primary';
$sidebarAccentHex = $adminTheme === 'custom'
    ? $customPrimary
    : ($sidebarAccentMap[$sidebarAccentKey] ?? '#f37021');
@endphp

{{-- Sidebar accent marker color — read by custom_v3.css via var(--pw-sidebar-accent). --}}
<style>:root { --pw-sidebar-accent: {{ $sidebarAccentHex }}; }</style>


@if($adminTheme === 'custom')
<style>
    /* Propagate the panel's custom primary into the TPL design tokens so
       every tpl-* component follows it (soft shades derive automatically). */
    :root {
        --tpl-primary: {{ $customPrimary }};
        --tpl-primary-2: {{ $customPrimary }};
    }

    /* Custom Primary Color Injection */
    a {
        color: {
                {
                $customPrimary
            }
        }

        ;
    }

    a:hover {
        color: {
                {
                $customPrimary
            }
        }

        ;
        opacity: 0.8;
    }

    .card-primary.card-outline {
        border-top: 3px solid {
                {
                $customPrimary
            }
        }

        ;
    }

    /* Sidebar Active State */
    body .main-sidebar .nav-sidebar>.nav-item.menu-open>.nav-link,
    body .main-sidebar .nav-sidebar>.nav-item>.nav-link.active {
        background-color: transparent !important;

        border-left: 3px solid {
                {
                $customPrimary
            }
        }

        !important;
    }

    .nav-treeview>.nav-item>.nav-link.active {
        color: {
                {
                $customPrimary
            }
        }

        !important;
    }

    /* Buttons & Forms */
    .btn-primary {
        background-color: {
                {
                $customPrimary
            }
        }

        ;

        border-color: {
                {
                $customPrimary
            }
        }

        ;
    }

    .btn-primary:hover {
        background-color: {
                {
                $customPrimary
            }
        }

        ;
        opacity: 0.9;

        border-color: {
                {
                $customPrimary
            }
        }

        ;
    }

    .form-control:focus {
        border-color: {
                {
                $customPrimary
            }
        }

        ;

        box-shadow: 0 0 0 2px {
                {
                $customPrimary
            }
        }

        40 !important;
    }

    /* Custom Sidebar Background */
    body .main-sidebar {
        background-color: {
                {
                $customSidebar
            }
        }

        !important;
    }

    /* Sidebar Headers */
    .nav-header {
        color: {
                {
                $customPrimary
            }
        }

        !important;
        opacity: 0.9;
        font-weight: bold;
    }
</style>
@elseif($adminTheme !== 'default' && file_exists(public_path('css/themes/' . $adminTheme . '.css')))
<link rel="stylesheet" href="{{ asset('css/themes/' . $adminTheme . '.css') }}">
@endif

{{-- Ultimate Sidebar Arrow Fix: Placed AFTER themes to ensure nothing overrides it --}}
<style>
    /* Prevent the nav-link from stretching beyond 220px if custom fonts (like Inter) make text wider */
    .main-sidebar .nav-sidebar .nav-item {
        max-width: 100% !important;
        overflow: hidden !important;
    }
    .main-sidebar .nav-sidebar .nav-item.has-treeview > .nav-link {
        position: relative !important;
        padding-right: 30px !important;
        width: 100% !important;
        max-width: 100% !important;
    }
    .main-sidebar .nav-sidebar .nav-link > p {
        display: inline-block !important;
        max-width: calc(100% - 35px) !important; /* Leave exactly enough room for the icon */
        overflow: hidden !important;
        text-overflow: ellipsis !important;
        white-space: nowrap !important;
        position: static !important; /* Prevent arrow from attaching to the text */
        vertical-align: middle !important;
    }
    /* Lock the arrow exactly 12px from the RIGHT edge of the constrained nav-link */
    .main-sidebar .nav-sidebar .nav-link > p > .right,
    .main-sidebar .nav-sidebar .nav-link > p > .float-right,
    .main-sidebar .nav-sidebar .nav-link > p > .fa-angle-left {
        position: absolute !important;
        right: 12px !important;
        top: 50% !important;
        transform: translateY(-50%) !important;
        display: block !important;
        width: auto !important;
        height: auto !important;
        z-index: 100 !important;
        visibility: visible !important;
        opacity: 1 !important;
    }
    .main-sidebar .nav-sidebar .nav-item.has-treeview.menu-open > .nav-link > p > .right,
    .main-sidebar .nav-sidebar .nav-item.has-treeview.menu-open > .nav-link > p > .float-right,
    .main-sidebar .nav-sidebar .nav-item.has-treeview.menu-open > .nav-link > p > .fa-angle-left,
    .main-sidebar .nav-sidebar .nav-item.has-treeview.menu-is-opening > .nav-link > p > .right,
    .main-sidebar .nav-sidebar .nav-item.has-treeview.menu-is-opening > .nav-link > p > .float-right,
    .main-sidebar .nav-sidebar .nav-item.has-treeview.menu-is-opening > .nav-link > p > .fa-angle-left {
        transform: translateY(-50%) rotate(-90deg) !important;
    }
</style>
@stop

@section('classes_body', $layoutHelper->makeBodyClasses())

@section('body_data', $layoutHelper->makeBodyData())

@section('body')
@include('partials.impersonation_bar')
<div class="wrapper">

    {{-- Preloader Animation (fullscreen mode) --}}
    @if($preloaderHelper->isPreloaderEnabled())
    @include('adminlte::partials.common.preloader')
    @endif

    {{-- Top Navbar --}}
    @if($layoutHelper->isLayoutTopnavEnabled())
    @include('adminlte::partials.navbar.navbar-layout-topnav')
    @else
    @include('adminlte::partials.navbar.navbar')
    @endif

    {{-- Left Main Sidebar --}}
    @if(!$layoutHelper->isLayoutTopnavEnabled())
    @include('adminlte::partials.sidebar.left-sidebar')
    @endif

    {{-- Content Wrapper --}}
    @empty($iFrameEnabled)
    @include('adminlte::partials.cwrapper.cwrapper-default')
    @else
    @include('adminlte::partials.cwrapper.cwrapper-iframe')
    @endempty

    {{-- Footer --}}
    @hasSection('footer')
    @include('adminlte::partials.footer.footer')
    @endif

    {{-- Right Control Sidebar --}}
    @if($layoutHelper->isRightSidebarEnabled())
    @include('adminlte::partials.sidebar.right-sidebar')
    @endif

    {{-- Global Floating Chatbot Button --}}
    @include('partials.chatbot-fab')

    {{-- Settings Command Center — available on every ROOT superadmin page.
         Every route behind this drawer sits in a 'root_admin' group, so for a
         Group/Branch admin the gear was a dead end that only led to
         access-denied redirects. --}}
    @if(auth()->check() && auth()->user()->user_type === 'superadmin' && ! auth()->user()->is_restricted_admin)
        @include('superadmin.settings-hub._shell')
    @endif

    {{-- School Settings Command Center — available on every school-admin page --}}
    @if(auth()->check() && auth()->user()->user_type === 'school_admin')
        @include('school.settings-hub._shell')
    @endif

    {{-- "Get the Apps" drawer — every panel audience (superadmin, school
         admin/staff, parent portal), only when the superadmin enabled at
         least one app for that audience. --}}
    @if(auth()->check()
        && \App\Support\AppDistribution::anyAppFor(\App\Support\AppDistribution::currentAudience()))
        @include('partials.get-apps-drawer')
    @endif

</div>
@stop

@section('adminlte_js')
{{-- TPL design system — shared DataTables initializer (window.tplDataTable).
     Loads after the DataTables plugin scripts, before page scripts. --}}
<script src="{{ asset('js/tpl-datatable.js') }}?v={{ @filemtime(public_path('js/tpl-datatable.js')) ?: 1 }}"></script>
@stack('js')
@yield('js')
<script>
    // Universal Sidebar Logout Button Handler
    document.addEventListener('DOMContentLoaded', function() {
        const logoutBtns = document.querySelectorAll('.ep-sidebar-logout-btn');
        if (logoutBtns.length > 0) {
            logoutBtns.forEach(btn => {
                btn.addEventListener('click', function(e) {
                    e.preventDefault();
                    const form = document.getElementById('pw-logout-form') || document.getElementById('logout-form');
                    if (form) {
                        form.submit();
                    } else {
                        console.error('Logout form not found in the DOM.');
                    }
                });
            });
        }
    });
</script>
@stop