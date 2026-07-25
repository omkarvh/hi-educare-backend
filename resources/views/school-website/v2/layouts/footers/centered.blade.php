{{-- Footer style: CENTERED — stacked brand, inline nav, social. Serene/elegant. --}}
<footer class="sw-footer sw-footc">
    <div class="sw-container" style="text-align:center">
        <div class="sw-footc-brand">
            @if($brandLogo)<img src="{{ $brandLogo }}" alt="">@endif
            <div class="sw-serif" style="color:#fff;font-size:1.35rem;margin-top:10px">{{ $school->name }}</div>
            <div style="font-size:.78rem;letter-spacing:.06em;text-transform:uppercase;opacity:.75">{{ $affiliation }}</div>
        </div>
        @if(data_get($config->footer_config, 'about'))
            <p class="sw-footc-about">{{ data_get($config->footer_config, 'about') }}</p>
        @endif
        <nav class="sw-footc-nav">
            @foreach($nav as $item)
                <a href="{{ sw_url($item->target) }}">{{ $item->label }}</a>
            @endforeach
        </nav>
        <div class="sw-footc-contact">
            @if($school->phone)<span>{{ $school->phone }}</span>@endif
            @if($school->email)<a href="mailto:{{ $school->email }}">{{ $school->email }}</a>@endif
        </div>
        <div style="display:flex;justify-content:center">
            @include('school-website.v2.layouts.footers._social')
        </div>
    </div>
    <div class="sw-container sw-footer-bottom" style="justify-content:center;gap:18px;text-align:center">
        <span>&copy; {{ date('Y') }} {{ $school->name }}. All rights reserved.</span>
        <span>Powered by Projectworlds</span>
    </div>
</footer>

{{-- Inline (not @push): the layout's head stack is already rendered when this partial runs. --}}
<style>
    .sw-footc-brand img{height:54px;margin:0 auto}
    .sw-footc-about{max-width:52ch;margin:16px auto 0;font-size:.92rem}
    .sw-footc-nav{display:flex;justify-content:center;flex-wrap:wrap;gap:10px 26px;margin:24px 0 18px}
    .sw-footc-nav a{font-weight:600;font-size:.9rem}
    .sw-footc-contact{display:flex;justify-content:center;flex-wrap:wrap;gap:8px 26px;font-size:.9rem;margin-bottom:18px}
    .sw-footc .sw-footer-social{justify-content:center;margin-top:4px}
</style>
