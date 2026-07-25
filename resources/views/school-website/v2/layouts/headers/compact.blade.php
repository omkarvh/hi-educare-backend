{{-- Header style: COMPACT — no topbar, slim single row. Modern/minimal look. --}}
<header class="sw-header sw-headk">
    <div class="sw-container sw-header-in" style="min-height:64px">
        <a class="sw-brand" href="{{ sw_url('/') }}">
            @if($brandLogo)<img src="{{ $brandLogo }}" alt="{{ $school->name }}">@endif
            <span>
                <span class="sw-brand-name">{{ $school->name }}</span>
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
                <a class="sw-btn" style="padding:8px 20px;font-size:.88rem" href="{{ sw_url(data_get($hcta, 'link') ?: '/admission') }}">{{ data_get($hcta, 'text') ?: 'Admission Open' }}</a>
            @endif
        </nav>
    </div>
</header>

{{-- Inline (not @push): the layout's head stack is already rendered when this partial runs. --}}
<style>
    .sw-headk .sw-brand img{height:40px}
    .sw-headk .sw-brand-name{font-size:1rem}
    .sw-headk .sw-brand-sub{font-size:.64rem}
    .sw-headk .sw-nav{gap:18px}
    .sw-headk .sw-nav a{font-size:.86rem}
</style>
