{{-- Score donut. Expects: $percent (0-100 or null), $title, $icon.
     Optional: $unavailableNote (shown under the ring when there is no score). --}}
@php($cmpC = 351.858) {{-- 2π·56, matches r=56 in compliance.css --}}
@php($cmpHas = $percent !== null)
@php($cmpPct = $cmpHas ? max(0, min(100, (int) round($percent))) : null)
@php($cmpTone = \App\Support\ComplianceTone::for($percent))

<div class="tpl-card no-hover h-100">
    <div class="tpl-card-body text-center">
        <div class="tpl-card-meta text-uppercase mb-1"><i class="fas {{ $icon }} mr-1"></i>{{ $title }}</div>
        <div class="cmp-ring-wrap">
            <svg class="cmp-ring" viewBox="0 0 128 128" role="img"
                 aria-label="{{ $title }}: {{ $cmpHas ? $cmpPct . '%' : 'not available' }}">
                <circle class="cmp-ring-track" cx="64" cy="64" r="56"></circle>
                @if($cmpHas)
                    <circle class="cmp-ring-fill is-{{ $cmpTone }}" cx="64" cy="64" r="56"
                            style="stroke-dasharray: {{ $cmpC }}; stroke-dashoffset: {{ $cmpC * (1 - $cmpPct / 100) }};"></circle>
                @endif
            </svg>
            <div class="cmp-ring-val">
                @if($cmpHas)
                    <span class="cmp-ring-num cmp-tone-{{ $cmpTone }}">{{ $cmpPct }}%</span>
                    <span class="cmp-ring-cap">Ready</span>
                @else
                    <span class="cmp-ring-num is-na">N/A</span>
                @endif
            </div>
        </div>
        @if(!$cmpHas && !empty($unavailableNote))
            <div class="tpl-card-meta">{{ $unavailableNote }}</div>
        @endif
    </div>
</div>
