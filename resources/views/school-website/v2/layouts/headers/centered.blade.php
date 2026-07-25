{{-- Header style: CENTERED — logo + name centered, nav row beneath. Prestige-school look. --}}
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

<header class="sw-header sw-headc">
    <div class="sw-container sw-headc-brandrow">
        <a class="sw-brand sw-headc-brand" href="{{ sw_url('/') }}">
            @if($brandLogo)<img src="{{ $brandLogo }}" alt="{{ $school->name }}">@endif
            <span>
                <span class="sw-brand-name">{{ $school->name }}</span>
                <span class="sw-brand-sub">{{ $affiliation }}</span>
            </span>
        </a>
    </div>
    <div class="sw-headc-navrow">
        <div class="sw-container sw-headc-navin">
            <button class="sw-nav-toggle" onclick="document.getElementById('swNav').classList.toggle('open')" aria-label="Menu">&#9776;</button>
            <nav class="sw-nav" id="swNav">
                @forelse($nav as $item)
                    <a href="{{ sw_url($item->target) }}">{{ $item->label }}</a>
                @empty
                    <a href="{{ sw_url('/') }}">Home</a>
                @endforelse
                @php $hcta = data_get($config->header_config, 'cta', []); @endphp
                @if(data_get($hcta, 'show', true))
                    <a class="sw-btn" style="padding:8px 20px" href="{{ sw_url(data_get($hcta, 'link') ?: '/admission') }}">{{ data_get($hcta, 'text') ?: 'Admission Open' }}</a>
                @endif
            </nav>
        </div>
    </div>
</header>

{{-- Inline (not @push): the layout's head stack is already rendered when this partial runs. --}}
<style>
    .sw-headc-brandrow{display:flex;justify-content:center;padding:20px 22px 14px}
    .sw-headc-brand{flex-direction:column;text-align:center;gap:8px}
    .sw-headc-brand img{height:58px}
    .sw-headc-brand .sw-brand-name{font-size:1.5rem}
    .sw-headc-navrow{border-top:1px solid var(--sw-border)}
    .sw-headc-navin{position:relative;display:flex;justify-content:center;align-items:center;min-height:52px}
    @media(max-width:1150px){
        .sw-headc-navin{justify-content:flex-end}
    }
</style>
