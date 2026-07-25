@php $tone = fn($t) => 'epx-t-' . ($t ?? 'default'); @endphp
<div class="epx-kpis cols-4">
    @foreach($d['kpis'] as $k)
        <div class="epx-kpi"><div class="epx-kpi-v {{ $tone($k['tone'] ?? null) }}">{{ $k['value'] }}</div><div class="epx-kpi-l">{{ $k['label'] }}</div></div>
    @endforeach
</div>

<div class="epx-tabs">
    <button type="button" class="epx-tab active" data-pane="cat">Categories</button>
    <button type="button" class="epx-tab" data-pane="cond">Condition</button>
</div>

<div class="epx-pane active" data-pane="cat">
    @if(!empty($d['catRows']))
    <div class="epx-minitable">
        @foreach($d['catRows'] as $r)
            <div class="epx-row"><span class="epx-row-name">{{ $r['label'] }}</span><span class="epx-row-amt epx-strong">{{ $r['count'] }}</span></div>
        @endforeach
    </div>
    @else<div class="epx-empty">No categories yet.</div>@endif
</div>

<div class="epx-pane" data-pane="cond">
    @if(!empty($d['condRows']))
    <div class="epx-minitable">
        @foreach($d['condRows'] as $r)
            <div class="epx-row"><span class="epx-row-name"><span class="epx-dot {{ $tone($r['tone']) }}"></span>{{ $r['label'] }}</span><span class="epx-row-amt epx-strong">{{ $r['count'] }}</span></div>
        @endforeach
    </div>
    @else<div class="epx-empty">No condition data.</div>@endif
</div>

@if(($d['maintOverdue'] ?? 0) > 0)
    <div class="epx-alert epx-a-warning"><i class="fas fa-tools mr-1"></i>{{ $d['maintOverdue'] }} maintenance schedule(s) overdue</div>
@endif
