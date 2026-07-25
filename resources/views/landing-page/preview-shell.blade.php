<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Preview</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family={{ \App\Landing\FontPairs::get(\App\Models\Setting::where('key', 'front_font_pair')->value('value'))['query'] }}&display=swap" rel="stylesheet" />
    <link href="{{ asset('local-cdn-cache/cdn-jsdelivr-net-bootstrap.min.css') }}" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('local-cdn-cache/cdnjs-cloudflare-com-all.min.css') }}" />
    <link rel="stylesheet" href="{{ asset('local-cdn-cache/cdnjs-cloudflare-com-animate.min.css') }}" />
    {{-- The SAME tokens + shared classes the live site uses — the preview cannot lie --}}
    @include('public.partials._design-tokens')
    <link href="{{ asset('css/landing.css') }}?v={{ @filemtime(public_path('css/landing.css')) ?: '1' }}" rel="stylesheet">
</head>
<body class="antialiased">
    {!! $sectionHtml !!}
    <script src="{{ asset('local-cdn-cache/cdn-jsdelivr-net-bootstrap.bundle.min.js') }}"></script>
</body>
</html>
