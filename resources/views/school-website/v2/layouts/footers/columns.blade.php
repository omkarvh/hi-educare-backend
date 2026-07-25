{{-- Footer style: COLUMNS — brand + about, navigation, contact. --}}
<footer class="sw-footer">
    <div class="sw-container sw-footer-grid">
        <div>
            <div class="sw-footer-brand">
                @if($brandLogo)<img src="{{ $brandLogo }}" alt="">@endif
                <div><div class="sw-serif" style="color:#fff;font-size:1.1rem">{{ $school->name }}</div><div style="font-size:.75rem">{{ $affiliation }}</div></div>
            </div>
            @if(data_get($config->footer_config, 'about'))
                <p style="max-width:38ch;font-size:.9rem">{{ data_get($config->footer_config, 'about') }}</p>
            @endif
            @include('school-website.v2.layouts.footers._social')
        </div>
        <div>
            <h4>Navigation</h4>
            @foreach($nav as $item)
                <p style="margin:0 0 10px"><a href="{{ sw_url($item->target) }}">{{ $item->label }}</a></p>
            @endforeach
        </div>
        <div>
            <h4>Get In Touch</h4>
            @if($school->address)<p style="margin:0 0 10px">{{ $school->address }}</p>@endif
            @if($school->phone)<p style="margin:0 0 10px">{{ $school->phone }}</p>@endif
            @if($school->email)<p style="margin:0 0 10px"><a href="mailto:{{ $school->email }}">{{ $school->email }}</a></p>@endif
        </div>
    </div>
    <div class="sw-container sw-footer-bottom">
        <span>&copy; {{ date('Y') }} {{ $school->name }}. All rights reserved.</span>
        <span>Powered by Projectworlds</span>
    </div>
</footer>
