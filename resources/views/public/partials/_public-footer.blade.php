{{-- The ONE public site footer. Colors via --footer-bg / --footer-text vars
     from the layout; structure styles in public/css/landing.css.
     Link columns come from footer_columns (edited on the Navigation page). --}}
@php
    $footerSocialNetworks = [
        'facebook'  => ['icon' => 'fab fa-facebook',    'label' => 'Facebook'],
        'twitter'   => ['icon' => 'fab fa-twitter',     'label' => 'Twitter / X'],
        'linkedin'  => ['icon' => 'fab fa-linkedin-in', 'label' => 'LinkedIn'],
        'instagram' => ['icon' => 'fab fa-instagram',   'label' => 'Instagram'],
        'youtube'   => ['icon' => 'fab fa-youtube',     'label' => 'YouTube'],
        'github'    => ['icon' => 'fab fa-github',      'label' => 'GitHub'],
        'whatsapp'  => ['icon' => 'fab fa-whatsapp',    'label' => 'WhatsApp'],
    ];
@endphp
<footer class="footer">
    <div class="container">
        <div class="row gy-4">
            <div class="col-lg-4 col-md-6">
                <h5 class="mb-3">{{ $navSettings['front_footer_company_name'] ?? ($navSettings['app_name'] ?? config('app.name')) }}</h5>
                <p class="small">{{ $navSettings['front_footer_description'] ?? 'Empowering education through technology.' }}</p>
                <div class="mt-4 d-flex gap-3 footer-social">
                    @foreach($footerSocialNetworks as $network => $meta)
                        @if(!empty($navSettings['front_footer_social_' . $network]))
                            <a href="{{ $navSettings['front_footer_social_' . $network] }}" class="hover-lift" target="_blank" rel="noopener" aria-label="{{ $meta['label'] }}"><i class="{{ $meta['icon'] }}"></i></a>
                        @endif
                    @endforeach
                </div>
            </div>
            @foreach(($footerColumns ?? collect()) as $column)
                <div class="col-lg-2 col-6">
                    <h6 class="mb-3">{{ $column->title }}</h6>
                    <ul class="list-unstyled small">
                        @foreach($column->links ?? [] as $link)
                            <li><a href="{{ url($link['url'] ?? '/') }}" @if(!empty($link['target'])) target="{{ $link['target'] }}" rel="noopener" @endif>{{ $link['label'] ?? '' }}</a></li>
                        @endforeach
                    </ul>
                </div>
            @endforeach
            <div class="col-lg-4 col-md-6">
                <h6 class="mb-3">{{ __('Get Started') }}</h6>
                <p class="small mb-3">{{ __('Set up your school in minutes — free to try.') }}</p>
                <a href="{{ route('register') }}" class="btn btn-primary rounded-pill px-4">{{ __('Start Free Trial') }}</a>
            </div>
        </div>
        <div class="border-top mt-5 pt-4 text-center small" style="border-color: color-mix(in srgb, var(--footer-text) 25%, transparent) !important;">
            <p class="mb-0">{{ $navSettings['front_footer_copyright'] ?? '© '.date('Y').' '.($navSettings['app_name'] ?? config('app.name')).'. All Rights Reserved.' }}</p>
        </div>
    </div>
</footer>
