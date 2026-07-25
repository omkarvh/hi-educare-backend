{{-- Shared social icon row. Expects $social (config->social_links). --}}
@php
    $socialIcons = array_filter([
        'facebook'  => $social['facebook'] ?? null,
        'instagram' => $social['instagram'] ?? null,
        'youtube'   => $social['youtube'] ?? null,
        'twitter-x' => $social['twitter'] ?? null,
    ]);
@endphp
@if(count($socialIcons))
    <div class="sw-footer-social">
        @foreach($socialIcons as $icon => $link)
            <a href="{{ $link }}" target="_blank" rel="noopener" aria-label="{{ $icon }}">{!! \App\Services\SchoolWebsite\SwIcons::svg($icon, 17) !!}</a>
        @endforeach
    </div>
@endif
