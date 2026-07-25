@php $tone = fn($t) => 'epx-t-' . ($t ?? 'default'); @endphp
<div class="epx-kpis cols-4">
    @foreach($d['kpis'] as $k)
        <div class="epx-kpi"><div class="epx-kpi-v {{ $tone($k['tone'] ?? null) }}">{{ $k['value'] }}</div><div class="epx-kpi-l">{{ $k['label'] }}</div></div>
    @endforeach
</div>

<div class="epx-tabs">
    <button type="button" class="epx-tab active" data-pane="ov">Upcoming exams</button>
    <button type="button" class="epx-tab" data-pane="today">Today</button>
</div>

<div class="epx-pane active" data-pane="ov">
    @if(!empty($d['progress']))
    <div class="epx-bar-wrap">
        <div class="epx-bar-head"><span>{{ $d['progress']['label'] }}</span><span class="epx-strong">{{ $d['progress']['pct'] }}%</span></div>
        <div class="epx-bar"><div class="epx-bar-fill epx-t-info" style="width: {{ $d['progress']['pct'] }}%"></div></div>
    </div>
    @endif
    @if(!empty($d['examRows']))
    <div class="epx-minitable mt-2">
        @foreach($d['examRows'] as $r)
            <div class="epx-row"><span class="epx-row-name">{{ $r['name'] }}</span><span class="epx-row-meta">{{ $r['meta'] }}</span></div>
        @endforeach
    </div>
    @else<div class="epx-empty">No upcoming exams.</div>@endif
</div>

<div class="epx-pane" data-pane="today">
    @if(!empty($d['todayTimetable']))
    <div class="epx-minitable">
        @foreach($d['todayTimetable'] as $r)
            <div class="epx-row"><span class="epx-row-name">{{ $r['name'] }}</span><span class="epx-row-meta">{{ $r['meta'] }}</span><span class="epx-row-amt epx-muted">{{ $r['time'] }}</span></div>
        @endforeach
    </div>
    @else<div class="epx-empty">No classes scheduled today.</div>@endif
</div>
