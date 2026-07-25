{{-- Header style: INSTITUTIONAL — brand row with contact blocks, full-width colored nav bar. --}}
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
            @if(data_get($config->header_config, 'show_login', true))
                <a href="{{ route('login') }}">&#128274; {{ data_get($config->header_config, 'login_label') ?: 'Admin Login' }}</a>
            @endif
        </div>
    </div>
</div>

<header class="sw-header sw-headi">
    <div class="sw-container sw-headi-brandrow">
        <a class="sw-brand" href="{{ sw_url('/') }}">
            @if($brandLogo)<img src="{{ $brandLogo }}" alt="{{ $school->name }}">@endif
            <span>
                <span class="sw-brand-name">{{ $school->name }}</span>
                <span class="sw-brand-sub">{{ $affiliation }}</span>
            </span>
        </a>
        <div class="sw-headi-meta">
            @if($topPhone)
                <div class="sw-headi-chip">
                    <span class="sw-headi-ic">&#9742;</span>
                    <span><small>Call Us</small><strong>{{ $topPhone }}</strong></span>
                </div>
            @endif
            @if($topEmail)
                <div class="sw-headi-chip">
                    <span class="sw-headi-ic">&#9993;</span>
                    <span><small>Mail Us</small><strong>{{ $topEmail }}</strong></span>
                </div>
            @endif
        </div>
    </div>
    <div class="sw-headi-bar">
        <div class="sw-container sw-headi-barin">
            <button class="sw-nav-toggle" onclick="document.getElementById('swNav').classList.toggle('open')" aria-label="Menu">&#9776;</button>
            <nav class="sw-nav" id="swNav">
                @forelse($nav as $item)
                    <a href="{{ sw_url($item->target) }}">{{ $item->label }}</a>
                @empty
                    <a href="{{ sw_url('/') }}">Home</a>
                @endforelse
            </nav>
            @php $hcta = data_get($config->header_config, 'cta', []); @endphp
            @if(data_get($hcta, 'show', true))
                <a class="sw-btn sw-btn-accent sw-headi-cta" href="{{ sw_url(data_get($hcta, 'link') ?: '/admission') }}">{{ data_get($hcta, 'text') ?: 'Admission Open' }}</a>
            @endif
        </div>
    </div>
</header>

{{-- Inline (not @push): the layout's head stack is already rendered when this partial runs. --}}
<style>
    .sw-headi-brandrow{display:flex;align-items:center;justify-content:space-between;gap:20px;padding-top:16px;padding-bottom:16px}
    .sw-headi-meta{display:flex;gap:26px}
    .sw-headi-chip{display:flex;align-items:center;gap:12px}
    .sw-headi-ic{width:44px;height:44px;border-radius:12px;display:grid;place-items:center;font-size:1.2rem;background:color-mix(in srgb,var(--sw-primary) 10%,transparent);color:var(--sw-primary)}
    .sw-headi-chip small{display:block;color:var(--sw-muted);font-size:.72rem;text-transform:uppercase;letter-spacing:.06em}
    .sw-headi-chip strong{font-size:.92rem;color:var(--sw-fg)}
    .sw-headi-bar{background:var(--sw-primary)}
    .sw-headi-barin{position:relative;display:flex;align-items:center;justify-content:space-between;min-height:54px}
    .sw-headi .sw-nav a{color:#fff}
    .sw-headi .sw-nav a::after{background:var(--sw-accent)}
    .sw-headi .sw-nav a:hover{color:#fff;opacity:.9}
    .sw-headi .sw-nav-toggle{color:#fff}
    .sw-headi-cta{padding:8px 20px;margin:8px 0}
    @media(max-width:1150px){
        .sw-headi .sw-nav a{color:var(--sw-fg)}
        .sw-headi .sw-nav a:hover{color:var(--sw-primary)}
    }
    @media(max-width:860px){
        .sw-headi-meta{display:none}
    }
</style>
