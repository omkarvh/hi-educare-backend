<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    @php
        $__guestFavicon = null;
        try { $__guestFavicon = \App\Models\Setting::where('key', 'favicon')->value('value'); } catch (\Exception $e) {}
    @endphp
    <link rel="icon" type="image/png" href="{{ $__guestFavicon ? \App\Support\Media::url($__guestFavicon) : asset('favicon.ico') }}">

    <title>{{ config('app.current_school')->name ?? config('settings.app_name', 'School ERP') }}</title>

    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />

    <!-- Font Awesome -->
    <link rel="stylesheet" href="{{ asset('local-cdn-cache/cdnjs-cloudflare-com-all.min.css') }}">

    <!-- Scripts -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <?php
    // Direct fetch to bypass any composer/cache issues
    try {
        $primaryColor = \App\Models\Setting::where('key', 'front_primary_color')->value('value') ?: '#ff8040';
        $secondaryColor = \App\Models\Setting::where('key', 'front_secondary_color')->value('value') ?: '#ffffff';
    } catch (\Exception $e) {
        $primaryColor = '#ff8040';
        $secondaryColor = '#ffffff';
    }
    // Ensure it starts with #
    $pColor = str_starts_with($primaryColor, '#') ? $primaryColor : '#ff8040';
    $sColor = str_starts_with($secondaryColor, '#') ? $secondaryColor : '#ffffff';
    ?>

    <style>
        :root {
            --brand-primary: <?php echo $pColor; ?> !important;
            --brand-secondary: <?php echo $sColor; ?> !important;
            --brand-primary-light: <?php echo $pColor; ?>15 !important;
            --brand-primary-ring: <?php echo $pColor; ?>30 !important;
        }

        .bg-brand-primary {
            background-color: var(--brand-primary) !important;
        }

        .bg-brand-primary-light {
            background-color: var(--brand-primary-light) !important;
        }

        .text-brand-primary {
            color: var(--brand-primary) !important;
        }

        .border-brand-primary {
            border-color: var(--brand-primary) !important;
        }

        .ring-brand-primary {
            --tw-ring-color: var(--brand-primary-ring) !important;
        }

        .btn-brand-primary {
            background-color: var(--brand-primary) !important;
            color: white !important;
            transition: all 0.3s ease;
            border: none !important;
        }

        .btn-brand-primary:hover {
            filter: brightness(90%) !important;
            box-shadow: 0 10px 15px -3px var(--brand-primary-ring) !important;
        }

        .focus-ring-brand:focus {
            outline: none !important;
            background-color: white !important;
            border-color: var(--brand-primary) !important;
            box-shadow: 0 0 0 4px var(--brand-primary-ring) !important;
        }
    </style>
</head>

<body class="font-sans text-gray-900 antialiased bg-gray-50/50">
    <div class="min-h-screen flex flex-col sm:justify-center items-center pt-6 sm:pt-0">
        <div class="mb-4 flex justify-center w-full">
            @php $school = config('app.current_school'); @endphp
            @if($school && $school->logo)
            <img src="{{ \App\Support\Media::url($school->logo) }}" alt="{{ $school->name }}" class="max-h-24 max-w-[280px] object-contain">
            @else
            <x-platform-logo class="max-h-24 max-w-[280px] object-contain" />
            @endif
        </div>

        <div class="w-full {{ $maxWidth ?? 'sm:max-w-md' }} mt-6 px-10 py-8 bg-white shadow-xl shadow-blue-950/5 border border-gray-100 overflow-hidden sm:rounded-2xl transition-all duration-300">
            {{ $slot }}
        </div>
    </div>
</body>

</html>