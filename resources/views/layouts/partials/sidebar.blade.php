<!-- Main Sidebar Container -->
<aside class="main-sidebar sidebar-dark-primary elevation-4">
    <!-- Brand Logo -->
    <a href="{{ route('dashboard') }}" class="brand-link">
        <img src="{{ config('adminlte.logo_img', asset('vendor/adminlte/dist/img/AdminLTELogo.png')) }}"
             alt="{{ config('adminlte.logo_img_alt', 'AdminLTE Logo') }}"
             class="brand-image img-circle elevation-3"
             style="opacity: .8">
        <span class="brand-text font-weight-light">{!! config('adminlte.logo', '<b>Admin</b>LTE') !!}</span>
    </a>

    <!-- Sidebar -->
    <div class="sidebar">

        @php
        // THIS IS THE FIX:
        // We are manually getting the AdminLTE service object directly in the view.
        // This makes the sidebar self-sufficient and removes the need for a BaseController.
        $adminlte = app(\JeroenNoten\LaravelAdminLte\AdminLte::class);
        @endphp

        <!-- Sidebar Menu -->
        <nav class="mt-2">
            <ul class="nav nav-pills nav-sidebar flex-column" data-widget="treeview" role="menu" data-accordion="false">
                {{-- This line will now work because $adminlte is defined above --}}
                @each('adminlte::partials.sidebar.menu-item', $adminlte->menu(), 'item')
            </ul>
        </nav>
        <!-- /.sidebar-menu -->
    </div>
    <!-- /.sidebar -->
</aside>