<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    @php
        // SEO defaults for the whole public site; individual pages override via @section.
        $appName = $navSettings['app_name'] ?? config('app.name', 'School ERP');
        $seoTitle = ($navSettings['front_seo_title'] ?? $appName) . ' - ' . ($navSettings['front_seo_title_suffix'] ?? 'The All-in-One School Management Solution');
        $seoDesc = $navSettings['front_seo_description'] ?? 'Complete school management ERP with student management, fee collection, attendance tracking, online exams, mobile apps for parents & staff, and 50+ modules.';
        $seoKeywords = $navSettings['front_seo_keywords'] ?? 'school ERP, school management software, student management system, fee collection, attendance, online exam, parent app, school app, multi-school';
        $seoImage = isset($navSettings['front_seo_image'])
            ? \App\Support\Media::url($navSettings['front_seo_image'])
            : (isset($navSettings['app_logo']) ? \App\Support\Media::url($navSettings['app_logo']) : asset('images/og-default.png'));
    @endphp

    <title>@hasSection('title')@yield('title') - {{ $appName }}@else{{ $seoTitle }}@endif</title>
    <meta name="description" content="@yield('meta_description', $seoDesc)">
    <meta name="keywords" content="@yield('meta_keywords', $seoKeywords)">
    <meta name="author" content="{{ $appName }}">
    <meta name="robots" content="index, follow">
    <link rel="canonical" href="@yield('canonical', url()->current())">

    @if(isset($navSettings['favicon']))
        <link rel="icon" type="image/png" href="{{ \App\Support\Media::url($navSettings['favicon']) }}">
    @endif

    <!-- Open Graph -->
    <meta property="og:type" content="@yield('og_type', 'website')">
    <meta property="og:title" content="@hasSection('og_title')@yield('og_title')@elseif(trim($__env->yieldContent('title')) !== '')@yield('title')@else{{ $seoTitle }}@endif">
    <meta property="og:description" content="@yield('og_description', trim($__env->yieldContent('meta_description')) ?: $seoDesc)">
    <meta property="og:image" content="@yield('og_image', $seoImage)">
    <meta property="og:url" content="@yield('canonical', url()->current())">
    <meta property="og:site_name" content="{{ $appName }}">
    <meta property="og:locale" content="{{ str_replace('_', '-', app()->getLocale()) }}">

    <!-- Twitter Card -->
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="@hasSection('og_title')@yield('og_title')@elseif(trim($__env->yieldContent('title')) !== '')@yield('title')@else{{ $seoTitle }}@endif">
    <meta name="twitter:description" content="@yield('og_description', trim($__env->yieldContent('meta_description')) ?: $seoDesc)">
    <meta name="twitter:image" content="@yield('og_image', $seoImage)">

    <!-- RSS Feed -->
    <link rel="alternate" type="application/rss+xml" title="{{ $appName }} Blog" href="{{ url('/blog/feed') }}">

    <!-- Structured Data -->
    @yield('structured_data')

    <!-- Fonts: ONE curated pair for the whole public site (Appearance → Font Pair) -->
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family={{ \App\Landing\FontPairs::get($navSettings['front_font_pair'] ?? null)['query'] }}&display=swap" rel="stylesheet" />

    <!-- Bootstrap 5 CSS -->
    <link href="{{ asset('local-cdn-cache/cdn-jsdelivr-net-bootstrap.min.css') }}" rel="stylesheet">

    <!-- Font Awesome Icons -->
    <link rel="stylesheet" href="{{ asset('local-cdn-cache/cdnjs-cloudflare-com-all.min.css') }}" />

    <!-- Animate.css -->
    <link rel="stylesheet" href="{{ asset('local-cdn-cache/cdnjs-cloudflare-com-animate.min.css') }}" />

    <!-- Design tokens — brand values come from settings; everything static lives in landing.css -->
    @include('public.partials._design-tokens')
    <link href="{{ asset('css/landing.css') }}?v={{ @filemtime(public_path('css/landing.css')) ?: '1' }}" rel="stylesheet">
</head>
<body class="antialiased">
    @include('public.partials._public-header')

    <main>
        @yield('content')
    </main>

    @include('public.partials._public-footer')

    <script src="{{ asset('local-cdn-cache/cdn-jsdelivr-net-bootstrap.bundle.min.js') }}"></script>
    <script>
        window.lpFx = {
            progress: {{ ($navSettings['front_fx_progress'] ?? false) ? 'true' : 'false' }},
            reveal: {{ ($navSettings['front_fx_reveal'] ?? false) ? 'true' : 'false' }}
        };
    </script>
    <script src="{{ asset('js/landing-effects.js') }}?v={{ @filemtime(public_path('js/landing-effects.js')) ?: '1' }}" defer></script>
    <script>
        // Navbar scroll shadow; transparent style becomes solid via class (see landing.css)
        window.addEventListener('scroll', function () {
            const navbar = document.querySelector('.navbar');
            if (!navbar) return;
            navbar.classList.toggle('shadow-sm', window.scrollY > 50);
            navbar.classList.toggle('navbar-scrolled', window.scrollY > 50);
        });
    </script>
    @stack('scripts')
</body>
</html>
