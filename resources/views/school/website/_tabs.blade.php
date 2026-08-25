{{--
    School Website module tab bar — included by every screen in the module so the
    ten pages read as one product rather than ten unrelated forms reachable only
    by going back to the dashboard.

    Expects $activeTab: overview | pages | slides | facilities | testimonials
                        | nav | disclosure | templates | settings | fullhtml

    Styles live in school.website._styles (.swb-tabs / .swb-tab).
--}}
@php
    $swbTabs = [
        'overview'     => ['Overview',        'fas fa-tachometer-alt',  'school.website.dashboard'],
        'pages'        => ['Pages',           'fas fa-file-alt',        'school.website.pages.index'],
        'slides'       => ['Hero Slides',     'fas fa-images',          'school.website.slides.index'],
        'facilities'   => ['Facilities',      'fas fa-swimmer',         'school.website.facilities.index'],
        'testimonials' => ['Testimonials',    'fas fa-quote-left',      'school.website.testimonials.index'],
        'nav'          => ['Navigation',      'fas fa-bars',            'school.website.nav.index'],
        'disclosure'   => ['CBSE Disclosure', 'fas fa-clipboard-check', 'school.website.disclosure.edit'],
        'templates'    => ['Templates',       'fas fa-magic',           'school.website.templates.index'],
        'settings'     => ['Design & Settings','fas fa-paint-brush',    'school.website.settings.edit'],
        'fullhtml'     => ['Full HTML',       'fas fa-code',            'school.landing-page.index'],
    ];
    $swbActive = $activeTab ?? '';
@endphp

<div class="swb-tabs">
    @foreach($swbTabs as $key => [$label, $icon, $routeName])
        <a href="{{ route($routeName) }}" class="swb-tab {{ $swbActive === $key ? 'active' : '' }}">
            <i class="{{ $icon }}"></i>{{ $label }}
        </a>
    @endforeach
</div>
