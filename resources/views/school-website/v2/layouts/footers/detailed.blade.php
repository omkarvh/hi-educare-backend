{{-- Footer style: DETAILED — 4 columns with an embedded map. Institutional. --}}
<footer class="sw-footer sw-footd">
    <div class="sw-container sw-footd-grid">
        <div>
            <div class="sw-footer-brand">
                @if($brandLogo)<img src="{{ $brandLogo }}" alt="">@endif
                <div><div class="sw-serif" style="color:#fff;font-size:1.05rem">{{ $school->name }}</div><div style="font-size:.73rem">{{ $affiliation }}</div></div>
            </div>
            @if(data_get($config->footer_config, 'about'))
                <p style="font-size:.88rem">{{ data_get($config->footer_config, 'about') }}</p>
            @endif
            @include('school-website.v2.layouts.footers._social')
        </div>
        <div>
            <h4>Quick Links</h4>
            @foreach($nav as $item)
                <p style="margin:0 0 9px"><a href="{{ sw_url($item->target) }}">{{ $item->label }}</a></p>
            @endforeach
        </div>
        <div>
            <h4>Contact Us</h4>
            @if($school->address)<p style="margin:0 0 10px;font-size:.9rem">{{ $school->address }}</p>@endif
            @if($school->phone)<p style="margin:0 0 10px">{{ $school->phone }}</p>@endif
            @if($school->email)<p style="margin:0 0 10px"><a href="mailto:{{ $school->email }}">{{ $school->email }}</a></p>@endif
            <p style="margin:14px 0 0"><a class="sw-btn sw-btn-glass" style="padding:9px 20px;font-size:.85rem" href="{{ sw_url('/admission') }}">Admission Enquiry &#8594;</a></p>
        </div>
        <div>
            <h4>Find Us</h4>
            @if($school->address)
                <iframe class="sw-footd-map" src="https://maps.google.com/maps?q={{ urlencode($school->name.', '.$school->address) }}&z=15&output=embed" loading="lazy" referrerpolicy="no-referrer-when-downgrade" title="School location map"></iframe>
            @else
                <p style="font-size:.88rem">Visit us on campus — we would love to show you around.</p>
            @endif
        </div>
    </div>
    <div class="sw-container sw-footer-bottom">
        <span>&copy; {{ date('Y') }} {{ $school->name }}. All rights reserved.</span>
        <span>Powered by Projectworlds</span>
    </div>
</footer>

{{-- Inline (not @push): the layout's head stack is already rendered when this partial runs. --}}
<style>
    .sw-footd-grid{display:grid;grid-template-columns:1.4fr 1fr 1.1fr 1.3fr;gap:36px}
    .sw-footd-map{width:100%;height:170px;border:0;border-radius:12px;filter:grayscale(.25)}
    @media(max-width:1000px){.sw-footd-grid{grid-template-columns:1fr 1fr}}
    @media(max-width:640px){.sw-footd-grid{grid-template-columns:1fr}}
</style>
