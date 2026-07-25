@php $tone = fn($t) => 'epx-t-' . ($t ?? 'default'); @endphp
<div class="epx-kpis cols-4">
    @foreach($d['kpis'] as $k)
        <div class="epx-kpi"><div class="epx-kpi-v {{ $tone($k['tone'] ?? null) }}">{{ $k['value'] }}</div><div class="epx-kpi-l">{{ $k['label'] }}</div></div>
    @endforeach
</div>

<div class="epx-tabs">
    <button type="button" class="epx-tab active" data-pane="gender">Gender</button>
    <button type="button" class="epx-tab" data-pane="classes">@term('class') groups</button>
</div>

<div class="epx-pane active" data-pane="gender">
    @php $g = $d['gender']; @endphp
    <div class="epx-gline"><span>Male <b>{{ $g['male']['count'] }}</b></span><span class="epx-strong">{{ $g['male']['pct'] }}%</span></div>
    <div class="epx-bar"><div class="epx-bar-fill epx-t-info" style="width: {{ $g['male']['pct'] }}%"></div></div>
    <div class="epx-gline mt-2"><span>Female <b>{{ $g['female']['count'] }}</b></span><span class="epx-strong">{{ $g['female']['pct'] }}%</span></div>
    <div class="epx-bar"><div class="epx-bar-fill epx-t-rose" style="width: {{ $g['female']['pct'] }}%"></div></div>
    @if($g['other']['count'] > 0)
    <div class="epx-gline mt-2"><span>Other <b>{{ $g['other']['count'] }}</b></span><span class="epx-strong">{{ $g['other']['pct'] }}%</span></div>
    <div class="epx-bar"><div class="epx-bar-fill epx-t-default" style="width: {{ $g['other']['pct'] }}%"></div></div>
    @endif
</div>

<div class="epx-pane" data-pane="classes">
    @if(!empty($d['classRows']))
    <div class="epx-tbl t-cls">
        <div class="epx-tbl-h"><span>@term('class')</span><span>Boys</span><span>Girls</span><span>Total</span></div>
        @foreach(array_slice($d['classRows'], 0, 6) as $r)
            <div class="epx-tbl-r"><span class="epx-row-name">{{ $r['label'] }}</span><span>{{ $r['boys'] }}</span><span>{{ $r['girls'] }}</span><span class="epx-strong">{{ $r['total'] }}</span></div>
        @endforeach
    </div>
    @else
    <div class="epx-empty">No class mapping yet.</div>
    @endif
</div>

@if(($d['unmapped'] ?? 0) > 0)
    <div class="epx-alert epx-a-info"><i class="fas fa-info-circle mr-1"></i>{{ $d['unmapped'] }} student(s) not yet mapped to a class section</div>
@endif
