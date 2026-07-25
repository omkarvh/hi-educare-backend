{{-- The ONE public site header (landing + blog + custom pages).
     Colors come from the :root vars set in layouts/app_public.blade.php;
     structural styles live in public/css/landing.css. --}}
@php
    $navStyle = $navSettings['front_nav_style'] ?? 'glass';
    $isSticky = (bool) ($navSettings['front_nav_sticky'] ?? false);
    $logoType = $navSettings['front_nav_logo_type'] ?? 'both';
    // app_logo is the brand mark; favicon is only a last-resort fallback.
    $logoUrl = isset($navSettings['app_logo'])
        ? \App\Support\Media::url($navSettings['app_logo'])
        : (isset($navSettings['favicon']) ? \App\Support\Media::url($navSettings['favicon']) : null);
    $headerAppName = $navSettings['app_name'] ?? config('app.name', 'School ERP');
@endphp

<header>
    <nav class="navbar navbar-expand-lg navbar-style-{{ $navStyle }} {{ $isSticky ? 'sticky-top' : '' }}">
        <div class="container-xl">
            <a class="navbar-brand animate__animated animate__fadeInLeft text-nowrap d-flex align-items-center" href="{{ url('/') }}">
                @if($logoType !== 'name')
                    @if($logoUrl)
                        <img src="{{ $logoUrl }}" alt="{{ $headerAppName }} logo" class="me-2" style="height: 40px; width: auto; object-fit: contain;">
                    @else
                        <i class="fas fa-graduation-cap theme-text-primary me-2"></i>
                    @endif
                @endif
                @if($logoType !== 'logo')
                    {{ $headerAppName }}
                @endif
            </a>
            <button class="navbar-toggler border-0 shadow-none" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-label="{{ __('Toggle navigation') }}">
                <i class="fas fa-bars"></i>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav mx-auto align-items-center">
                    @if(isset($menuItems))
                        @foreach($menuItems->whereNull('parent_id')->where('is_button', false) as $item)
                            @php $children = $menuItems->where('parent_id', $item->id); @endphp
                            @if($children->isNotEmpty())
                                <li class="nav-item dropdown">
                                    <a class="nav-link dropdown-toggle text-nowrap" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">{{ $item->title }}</a>
                                    <ul class="dropdown-menu">
                                        @foreach($children as $child)
                                            <li><a class="dropdown-item" href="{{ url($child->url) }}" @if($child->target) target="{{ $child->target }}" rel="noopener" @endif>{{ $child->title }}</a></li>
                                        @endforeach
                                    </ul>
                                </li>
                            @else
                                <li class="nav-item">
                                    <a class="nav-link text-nowrap" href="{{ url($item->url) }}" @if($item->target) target="{{ $item->target }}" rel="noopener" @endif>{{ $item->title }}</a>
                                </li>
                            @endif
                        @endforeach
                    @endif
                </ul>
                <div class="d-grid gap-2 d-lg-flex align-items-center mt-3 mt-lg-0">
                    @if(isset($menuItems))
                        @foreach($menuItems->whereNull('parent_id')->where('is_button', true) as $item)
                            <a href="{{ url($item->url) }}" class="btn btn-primary rounded-pill shadow-sm text-nowrap text-center" @if($item->target) target="{{ $item->target }}" rel="noopener" @endif>{{ $item->title }}</a>
                        @endforeach
                    @endif
                    @auth
                        <a href="{{ url('/dashboard') }}" class="btn btn-outline-primary rounded-pill px-4 text-center">{{ __('Dashboard') }}</a>
                    @else
                        <a href="{{ route('login') }}" class="fw-bold text-decoration-none text-center" style="color: var(--nav-text)">{{ __('Log in') }}</a>
                    @endauth
                </div>
            </div>
        </div>
    </nav>
</header>
