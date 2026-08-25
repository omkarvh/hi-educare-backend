{{-- The module's one progress meter.
     Expects: $percent (0-100, or null for "unknown").
     Optional: $caption (text right of the bar), $size ('sm'|'lg'), $bare (no row wrapper).
     Colour comes from ComplianceTone so every screen uses the same thresholds. --}}
@php($cmpPct = $percent === null ? 0 : max(0, min(100, (int) round($percent))))
@php($cmpTone = \App\Support\ComplianceTone::for($percent))
@php($cmpSize = isset($size) ? 'is-' . $size : '')

@if(!empty($bare))
    <div class="cmp-meter {{ $cmpSize }} is-{{ $cmpTone }}"><span style="width: {{ $cmpPct }}%"></span></div>
@else
    <div class="cmp-meter-row">
        <div class="cmp-meter {{ $cmpSize }} is-{{ $cmpTone }}"><span style="width: {{ $cmpPct }}%"></span></div>
        @isset($caption)<span class="cmp-meter-val">{{ $caption }}</span>@endisset
    </div>
@endif
