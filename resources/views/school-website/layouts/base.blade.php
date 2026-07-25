{{-- resources/views/school-website/layouts/base.blade.php --}}
{{-- Shared base layout for all school website templates --}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">

    {{-- SEO Meta Tags --}}
    <title>{{ $config->meta_title ?? $school->name }} — @yield('page_title', 'Welcome')</title>
    <meta name="description" content="{{ $config->meta_description ?? 'Welcome to ' . $school->name . '. ' . ($school->address ?? '') }}">
    @if($config->meta_keywords)
    <meta name="keywords" content="{{ $config->meta_keywords }}">
    @endif
    <meta name="robots" content="index, follow">
    <link rel="canonical" href="{{ url()->current() }}">

    {{-- Open Graph --}}
    @php
        $ogImage = null;
        if ($config->og_image) $ogImage = \App\Support\Media::url($config->og_image);
        elseif ($config->hero_image) $ogImage = \App\Support\Media::url($config->hero_image);
        elseif ($school->logo) $ogImage = \App\Support\Media::url($school->logo);
    @endphp
    <meta property="og:type" content="website">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta property="og:title" content="{{ $config->meta_title ?? $school->name }}">
    <meta property="og:description" content="{{ $config->meta_description ?? 'Welcome to ' . $school->name }}">
    @if($ogImage)
    <meta property="og:image" content="{{ $ogImage }}">
    @endif
    <meta property="og:site_name" content="{{ $school->name }}">

    {{-- Twitter Card --}}
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $config->meta_title ?? $school->name }}">
    <meta name="twitter:description" content="{{ $config->meta_description ?? 'Welcome to ' . $school->name }}">
    @if($ogImage)
    <meta name="twitter:image" content="{{ $ogImage }}">
    @endif

    {{-- JSON-LD Structured Data --}}
    <script type="application/ld+json">
    {
        "{!! '@' !!}context": "https://schema.org",
        "{!! '@' !!}type": "EducationalOrganization",
        "name": "{{ $school->name }}",
        "description": "{{ $config->meta_description ?? 'Educational institution' }}",
        "url": "{{ url('/') }}",
        @if($school->logo)
        "logo": "{{ \App\Support\Media::url($school->logo) }}",
        @endif
        @if($school->phone)
        "telephone": "{{ $school->phone }}",
        @endif
        @if($school->email)
        "email": "{{ $school->email }}",
        @endif
        @if($school->address)
        "address": {
            "{!! '@' !!}type": "PostalAddress",
            "streetAddress": "{{ $school->address }}"
        },
        @endif
        "sameAs": [
            @if(!empty($config->social_links))
                @foreach(array_filter($config->social_links ?? []) as $platform => $url)
                    @if($platform !== 'whatsapp' && $url)
                    "{{ $url }}"{{ !$loop->last ? ',' : '' }}
                    @endif
                @endforeach
            @endif
        ]
    }
    </script>

    {{-- Favicon --}}
    @if($school->favicon)
    <link rel="icon" type="image/png" href="{{ \App\Support\Media::url($school->favicon) }}">
    @endif

    {{-- Google Fonts --}}
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter:300,400,500,600,700,800&display=swap" rel="stylesheet">

    {{-- Bootstrap 5 CSS --}}
    <link href="{{ asset('local-cdn-cache/cdn-jsdelivr-net-bootstrap.min.css') }}" rel="stylesheet">

    {{-- Font Awesome --}}
    <link rel="stylesheet" href="{{ asset('local-cdn-cache/cdnjs-cloudflare-com-all.min.css') }}">

    {{-- Animate.css --}}
    <link rel="stylesheet" href="{{ asset('local-cdn-cache/cdnjs-cloudflare-com-animate.min.css') }}">

    {{-- Dynamic CSS Variables --}}
    <style>
        :root {
            --sw-primary: {{ $colors['primary'] ?? '#1a56db' }};
            --sw-secondary: {{ $colors['secondary'] ?? '#6b7280' }};
            --sw-accent: {{ $colors['accent'] ?? '#f59e0b' }};
            --sw-bg-mode: {{ ($colors['bg_mode'] ?? 'light') === 'dark' ? '#0f172a' : '#ffffff' }};
            --sw-text-color: {{ ($colors['bg_mode'] ?? 'light') === 'dark' ? '#e2e8f0' : '#1e293b' }};
            --sw-text-muted: {{ ($colors['bg_mode'] ?? 'light') === 'dark' ? '#94a3b8' : '#64748b' }};
            --sw-card-bg: {{ ($colors['bg_mode'] ?? 'light') === 'dark' ? '#1e293b' : '#ffffff' }};
            --sw-section-alt: {{ ($colors['bg_mode'] ?? 'light') === 'dark' ? '#0f172a' : '#f8fafc' }};
        }

        body {
            font-family: 'Inter', sans-serif;
            color: var(--sw-text-color);
            background-color: var(--sw-bg-mode);
            overflow-x: hidden;
        }

        .sw-text-primary { color: var(--sw-primary) !important; }
        .sw-bg-primary { background-color: var(--sw-primary) !important; }
        .sw-text-accent { color: var(--sw-accent) !important; }
        .sw-bg-accent { background-color: var(--sw-accent) !important; }
        .sw-text-muted { color: var(--sw-text-muted) !important; }
        .sw-card-bg { background-color: var(--sw-card-bg) !important; }
        .sw-section-alt { background-color: var(--sw-section-alt) !important; }

        .btn-sw-primary {
            background-color: var(--sw-primary);
            border-color: var(--sw-primary);
            color: #fff;
        }
        .btn-sw-primary:hover {
            filter: brightness(1.1);
            color: #fff;
        }
        .btn-sw-accent {
            background-color: var(--sw-accent);
            border-color: var(--sw-accent);
            color: #fff;
        }
    </style>

    @yield('template_styles')

    {{-- Custom CSS --}}
    @if($config->custom_css)
    <style>{!! $config->custom_css !!}</style>
    @endif

    {{-- Header Scripts (Google Analytics, etc.) --}}
    @if($config->header_scripts)
    {!! $config->header_scripts !!}
    @endif
</head>
<body>
    @yield('content')

    {{-- Bootstrap JS --}}
    <script src="{{ asset('local-cdn-cache/cdn-jsdelivr-net-bootstrap.bundle.min.js') }}"></script>

    @yield('template_scripts')

    {{-- Footer Scripts (Chat widgets, etc.) --}}
    @if($config->footer_scripts)
    {!! $config->footer_scripts !!}
    @endif
</body>
</html>
