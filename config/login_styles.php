<?php

/*
|--------------------------------------------------------------------------
| Login Page Design Catalog
|--------------------------------------------------------------------------
| Single source of truth for every selectable login page design.
| Used by:
|  - Auth\AuthenticatedSessionController (view resolution)
|  - SuperAdmin\SettingController        (platform_login_style validation + preview)
|  - SuperAdmin\SchoolController         (per-school login_style validation)
|  - superadmin/partials/_login_style_picker.blade.php (gallery UI)
|
| Adding a new design = 1 Blade file in resources/views/auth/login_variants/
| + 1 entry here. Every key except 'default' must have a matching variant view.
|
| 'thumb' drives the pure-CSS mini mockup in the picker:
|   layout: default | split | centered
|   bg / panel / accent: colors for the mockup.
*/

return [

    'default' => [
        'label'       => 'System Default (Classic)',
        'tagline'     => 'Playful orange marketing page with quick-access role tiles.',
        'badge'       => 'Classic',
        'thumb'       => ['layout' => 'split', 'bg' => '#fcf9f7', 'panel' => '#ffffff', 'accent' => '#f26a0f', 'dark' => false],
    ],

    // Colour-aware: unlike the other designs, every colour here derives from BrandingService,
    // so a school that sets its own primary colour gets a login page in that colour (including
    // a contrast-picked text colour on the panel) rather than a hardcoded palette.
    'campus_pro' => [
        'label'       => 'Campus Pro (Institutional)',
        'tagline'     => 'Clean university-grade split screen. Adopts each school\'s brand colour, and is built mobile-first.',
        'badge'       => 'New',
        'thumb'       => ['layout' => 'split', 'bg' => '#1A365D', 'panel' => '#ffffff', 'accent' => '#1A365D', 'dark' => false],
    ],

    'modern_split' => [
        'label'       => 'Modern Split (Premium)',
        'tagline'     => 'Bold blue brand panel on the left, clean white form on the right.',
        'badge'       => 'Premium',
        'thumb'       => ['layout' => 'split', 'bg' => '#1d4ed8', 'panel' => '#ffffff', 'accent' => '#1d4ed8', 'dark' => false],
    ],

    'centered_glass' => [
        'label'       => 'Centered Glassmorphism (Modern)',
        'tagline'     => 'Dark slate backdrop with a frosted-glass centered card.',
        'badge'       => 'Modern',
        'thumb'       => ['layout' => 'centered', 'bg' => '#0f172a', 'panel' => 'rgba(255,255,255,.08)', 'accent' => '#3b82f6', 'dark' => true],
    ],

    'aurora_night' => [
        'label'       => 'Aurora Night (Immersive)',
        'tagline'     => 'Animated aurora gradients over a deep night sky with a glowing card.',
        'badge'       => 'New',
        'thumb'       => ['layout' => 'centered', 'bg' => '#0b1026', 'panel' => 'rgba(255,255,255,.07)', 'accent' => '#22d3ee', 'dark' => true],
    ],

    'minimal_luxe' => [
        'label'       => 'Minimal Luxe (Elegant)',
        'tagline'     => 'Ivory whitespace, serif headline and a gold accent — quiet luxury.',
        'badge'       => 'New',
        'thumb'       => ['layout' => 'centered', 'bg' => '#faf7f2', 'panel' => '#ffffff', 'accent' => '#b08d3f', 'dark' => false],
    ],

    'custom' => [
        'label'        => 'Custom Design (Your Own)',
        'tagline'      => 'Build your own login page — pick layout, colors, background and branding.',
        'badge'        => 'Custom',
        'thumb'        => ['layout' => 'custom', 'bg' => '#6366f1', 'panel' => '#ffffff', 'accent' => '#6366f1', 'dark' => false],
        'customizable' => true,
    ],

];
