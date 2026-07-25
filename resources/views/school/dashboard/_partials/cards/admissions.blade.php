@php $tone = fn($t) => 'epx-t-' . ($t ?? 'default'); @endphp
<div class="epx-kpis cols-3">
    @foreach($d['kpis'] as $k)
        <div class="epx-kpi"><div class="epx-kpi-v {{ $tone($k['tone'] ?? null) }}">{{ $k['value'] }}</div><div class="epx-kpi-l">{{ $k['label'] }}</div></div>
    @endforeach
</div>

<div class="epx-tabs">
    <button type="button" class="epx-tab active" data-pane="pipe">Pipeline</button>
    <button type="button" class="epx-tab" data-pane="recent">Recent</button>
</div>

<div class="epx-pane active" data-pane="pipe">
    @if(!empty($d['funnel']))
    <div class="epx-minitable">
        @foreach($d['funnel'] as $r)
            <div class="epx-row"><span class="epx-row-name"><span class="epx-dot {{ $tone($r['tone']) }}"></span>{{ $r['label'] }}</span><span class="epx-row-amt epx-strong">{{ $r['count'] }}</span></div>
        @endforeach
    </div>
    @else<div class="epx-empty">No enquiries yet.</div>@endif
</div>

<div class="epx-pane" data-pane="recent">
    @if(!empty($d['recent']))
    <div class="epx-minitable">
        @foreach($d['recent'] as $r)
            <div class="epx-row"><span class="epx-row-name">{{ $r['name'] }}</span><span class="epx-row-meta">{{ $r['meta'] }}</span><span class="epx-badge {{ $tone($r['tone']) }}">{{ $r['badge'] }}</span></div>
        @endforeach
    </div>
    @else<div class="epx-empty">No recent enquiries.</div>@endif
</div>
