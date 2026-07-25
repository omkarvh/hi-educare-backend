{{-- Header style: CLASSIC — ticker topbar, logo left, nav + CTA right. --}}
<div class="sw-topbar">
    <div class="sw-container sw-topbar-in">
        <div class="sw-ticker">
            @if($tickerItems->count())
                <span class="sw-ticker-label">Updates</span>
                <div style="overflow:hidden;flex:1">
                    <div class="sw-ticker-track">
                        @foreach($tickerItems as $t)<a href="{{ sw_url('/notices') }}">&#128276; {{ $t->title }}</a>@endforeach
                        @foreach($tickerItems as $t)<a href="{{ sw_url('/notices') }}">&#128276; {{ $t->title }}</a>@endforeach
                    </div>
                </div>
            @endif
        </div>
        <div class="sw-topbar-meta">
            @if($topPhone)<span>&#9742; {{ $topPhone }}</span>@endif
            @if($topEmail)<a href="mailto:{{ $topEmail }}">&#9993; {{ $topEmail }}</a>@endif
            @if(data_get($config->header_config, 'show_login', true))
                <a href="{{ route('login') }}">&#128274; {{ data_get($config->header_config, 'login_label') ?: 'Admin Login' }}</a>
            @endif
        </div>
    </div>
</div>

<header class="sw-header">
    <div class="sw-container sw-header-in">
        <a class="sw-brand" href="{{ sw_url('/') }}">
            @if($brandLogo)<img src="{{ $brandLogo }}" alt="{{ $school->name }}">@endif
            <span>
                <span class="sw-brand-name d-block">{{ $school->name }}</span>
                <span class="sw-brand-sub">{{ $affiliation }}</span>
            </span>
        </a>
        <button class="sw-nav-toggle" onclick="document.getElementById('swNav').classList.toggle('open')" aria-label="Menu">&#9776;</button>
        <nav class="sw-nav" id="swNav">
            @forelse($nav as $item)
                <a href="{{ sw_url($item->target) }}">{{ $item->label }}</a>
            @empty
                <a href="{{ sw_url('/') }}">Home</a>
            @endforelse
            @php $hcta = data_get($config->header_config, 'cta', []); @endphp
            @if(data_get($hcta, 'show', true))
                <a class="sw-btn" style="padding:9px 22px" href="{{ sw_url(data_get($hcta, 'link') ?: '/admission') }}">{{ data_get($hcta, 'text') ?: 'Admission Open' }}</a>
            @endif
        </nav>
    </div>
</header>
