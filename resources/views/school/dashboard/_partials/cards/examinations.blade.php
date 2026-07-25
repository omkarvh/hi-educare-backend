@php $tone = fn($t) => 'epx-t-' . ($t ?? 'default'); @endphp
<div class="epx-kpis cols-3">
    @foreach($d['kpis'] as $k)
        <div class="epx-kpi"><div class="epx-kpi-v {{ $tone($k['tone'] ?? null) }}">{{ $k['value'] }}</div><div class="epx-kpi-l">{{ $k['label'] }}</div></div>
    @endforeach
</div>

<div class="epx-tabs">
    <button type="button" class="epx-tab active" data-pane="ov">Overview</button>
    <button type="button" class="epx-tab" data-pane="perf">@term('class') pass %</button>
</div>

<div class="epx-pane active" data-pane="ov">
    <div class="epx-bar-wrap">
        <div class="epx-bar-head"><span>{{ $d['progress']['label'] }}</span><span class="epx-strong">{{ $d['progress']['pct'] }}%</span></div>
        <div class="epx-bar"><div class="epx-bar-fill epx-t-info" style="width: {{ $d['progress']['pct'] }}%"></div></div>
    </div>
    <small class="epx-muted">Marks entered across all exam distributions.</small>
</div>

<div class="epx-pane" data-pane="perf">
    @if(!empty($d['passRows']))
    <div class="epx-tbl t-pass">
        <div class="epx-tbl-h"><span>@term('class')</span><span>Pass %</span><span>Fail</span></div>
        @foreach($d['passRows'] as $r)
            <div class="epx-tbl-r"><span class="epx-row-name">{{ $r['label'] }}</span><span class="epx-strong {{ $r['pass'] >= 60 ? 'epx-t-success' : ($r['pass'] >= 40 ? 'epx-t-warning' : 'epx-t-danger') }}">{{ $r['pass'] }}%</span><span>{{ $r['fail'] }}</span></div>
        @endforeach
    </div>
    @else<div class="epx-empty">No results entered yet.</div>@endif
</div>
