@php
    // Self-contained dot-grid world map. Continents are approximated by a set of
    // ellipses on a 60x28 grid (no external map library / asset needed). Covered
    // regions get an accent pin + count from $coverage.
    $cols = 60; $rows = 28; $cell = 10; $r = 2.1;

    // [cx, cy, rx, ry] continent blobs in grid space.
    $blobs = [
        [13, 8, 7, 5],    // North America
        [22, 4, 2.6, 1.8],// Greenland
        [20, 20, 4, 6],   // South America
        [31, 7, 4, 2.6],  // Europe
        [32, 16, 5.6, 6], // Africa
        [45, 7, 12, 3.6], // Russia / North Asia
        [37, 11, 3, 2.4], // Middle East
        [41, 12, 3, 2.6], // South Asia
        [48, 10, 4, 3],   // East Asia
        [47, 15, 4, 2],   // Southeast Asia
        [52, 21, 4, 2.4], // Australia
    ];

    $isLand = function ($c, $rw) use ($blobs) {
        foreach ($blobs as [$cx, $cy, $rx, $ry]) {
            $dx = ($c - $cx) / $rx; $dy = ($rw - $cy) / $ry;
            if ($dx * $dx + $dy * $dy <= 1) return true;
        }
        return false;
    };
@endphp

<div class="coverage-map">
    <svg viewBox="0 0 {{ $cols * $cell }} {{ $rows * $cell }}" width="100%" preserveAspectRatio="xMidYMid meet" role="img" aria-label="World map showing payment gateway coverage across regions">
        @for ($rw = 0; $rw < $rows; $rw++)
            @for ($c = 0; $c < $cols; $c++)
                @if ($isLand($c, $rw))
                    <circle cx="{{ $c * $cell + $cell / 2 }}" cy="{{ $rw * $cell + $cell / 2 }}" r="{{ $r }}" fill="#cbd5e1"></circle>
                @endif
            @endfor
        @endfor

        @foreach ($coverage as $z)
            @php $cx = $z['col'] * $cell + $cell / 2; $cy = $z['row'] * $cell + $cell / 2; @endphp
            <circle cx="{{ $cx }}" cy="{{ $cy }}" r="16" fill="#007bff" fill-opacity="0.12"></circle>
            <circle cx="{{ $cx }}" cy="{{ $cy }}" r="10" fill="#007bff"></circle>
            <text x="{{ $cx }}" y="{{ $cy + 3.5 }}" text-anchor="middle" font-size="10" font-weight="600" fill="#ffffff">{{ $z['count'] }}</text>
            <title>{{ $z['label'] }} — {{ $z['count'] }} gateways</title>
        @endforeach
    </svg>

    <div class="coverage-legend">
        @foreach ($coverage as $z)
            <span class="coverage-chip"><span class="dot"></span>{{ $z['label'] }} <strong>{{ $z['count'] }}</strong></span>
        @endforeach
    </div>
</div>
