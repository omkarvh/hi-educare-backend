{{-- ================================================================
     CUSTOM USER MENU DROPDOWN — Role-Aware Profile & Password Links
     ================================================================ --}}
@php
    $__user = Auth::user();
    $__profileUrl = $__user->getProfileUrl();
    $__passwordUrl = $__user->getPasswordUrl();
    $__showPasswordLink = $__user->hasSeperatePasswordPage();
    $__logout_url = View::getSection('logout_url') ?? config('adminlte.logout_url', 'logout');
    if (config('adminlte.use_route_url', false)) {
        $__logout_url = $__logout_url ? route($__logout_url) : '';
    } else {
        $__logout_url = $__logout_url ? url($__logout_url) : '';
    }
@endphp

<li class="nav-item dropdown user-menu pw-user-menu" id="topbar-user-menu">

    {{-- Trigger: Avatar + Name --}}
    <a href="#" class="nav-link dropdown-toggle pw-user-trigger" data-toggle="dropdown" aria-expanded="false">
        <img src="{{ $__user->adminlte_image() }}"
             class="user-image img-circle elevation-2 pw-avatar-sm"
             alt="{{ $__user->name }}">
    </a>

    {{-- Dropdown --}}
    <ul class="dropdown-menu dropdown-menu-lg dropdown-menu-right pw-user-dropdown">

        {{-- Header: Avatar + Name + Role --}}
        <li class="pw-user-header">
            <img src="{{ $__user->adminlte_image() }}"
                 class="img-circle elevation-3 pw-avatar-lg"
                 alt="{{ $__user->name }}">
            <p class="pw-user-header-name">
                {{ $__user->name }}
                <small class="pw-user-header-role">{{ $__user->adminlte_desc() }}</small>
            </p>
        </li>

        {{-- Menu Items --}}
        <li class="pw-user-body">
            <a href="{{ $__profileUrl }}" class="dropdown-item pw-user-item">
                <i class="fas fa-user-circle pw-item-icon text-info"></i>
                My Profile
            </a>

            @if($__showPasswordLink)
                <a href="{{ $__passwordUrl }}" class="dropdown-item pw-user-item">
                    <i class="fas fa-key pw-item-icon text-warning"></i>
                    Change Password
                </a>
            @endif

            <div class="dropdown-divider"></div>

            <a href="#" class="dropdown-item pw-user-item pw-logout-item"
               onclick="event.preventDefault(); document.getElementById('pw-logout-form').submit();">
                <i class="fas fa-sign-out-alt pw-item-icon text-danger"></i>
                Logout
            </a>
        </li>

    </ul>

    {{-- Logout Form --}}
    <form id="pw-logout-form" action="{{ $__logout_url }}" method="POST" style="display:none;">
        @if(config('adminlte.logout_method'))
            {{ method_field(config('adminlte.logout_method')) }}
        @endif
        @csrf
    </form>

</li>
