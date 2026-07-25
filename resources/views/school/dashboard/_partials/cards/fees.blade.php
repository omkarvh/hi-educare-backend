@php $tone = fn($t) => 'epx-t-' . ($t ?? 'default'); @endphp
<div class="epx-kpis cols-3">
    @foreach($d['kpis'] as $k)
        <div class="epx-kpi"><div class="epx-kpi-v {{ $tone($k['tone'] ?? null) }}">{{ $k['value'] }}</div><div class="epx-kpi-l">{{ $k['label'] }}</div></div>
    @endforeach
</div>

<div class="epx-tabs">
    <button type="button" class="epx-tab active" data-pane="ov">Overview</button>
    <button type="button" class="epx-tab" data-pane="recent">Recent</button>
    <button type="button" class="epx-tab" data-pane="dues">Dues</button>
</div>

<div class="epx-pane active" data-pane="ov">
    <div class="epx-bar-wrap">
        <div class="epx-bar-head"><span>{{ $d['progress']['label'] }}</span><span class="epx-strong">{{ $d['progress']['pct'] }}%</span></div>
        <div class="epx-bar"><div class="epx-bar-fill epx-t-success" style="width: {{ $d['progress']['pct'] }}%"></div></div>
    </div>
    <div class="epx-split mt-3">
        <div class="epx-split-cell epx-t-success-bg"><div class="epx-strong">{{ $d['income'] }}</div><small>Income (this month)</small></div>
        <div class="epx-split-cell epx-t-danger-bg"><div class="epx-strong">{{ $d['expense'] }}</div><small>Expense (this month)</small></div>
    </div>
    @if(($d['todayCollection'] ?? 0) <= 0)
        <div class="epx-alert epx-a-warning"><i class="fas fa-exclamation-triangle mr-1"></i>Today's fee collection: {{ $d['todayCollectionText'] }} — no entries yet</div>
    @else
        <div class="epx-alert epx-a-success"><i class="fas fa-check-circle mr-1"></i>Today's collection: {{ $d['todayCollectionText'] }}</div>
    @endif
</div>

<div class="epx-pane" data-pane="recent">
    @if(!empty($d['recent']))
    <div class="epx-minitable">
        @foreach($d['recent'] as $r)
            <div class="epx-row">
                <span class="epx-row-name">{{ $r['name'] }}</span>
                <span class="epx-row-meta">{{ $r['meta'] }}</span>
                <span class="epx-badge {{ $tone($r['tone']) }}">{{ $r['badge'] }}</span>
                <span class="epx-row-amt">{{ $r['amount'] }}</span>
            </div>
        @endforeach
    </div>
    @else<div class="epx-empty">No recent payments.</div>@endif
</div>

<div class="epx-pane" data-pane="dues">
    @if(!empty($d['dues']))
    <div class="epx-minitable">
        @foreach($d['dues'] as $r)
            <div class="epx-row">
                <span class="epx-row-name">{{ $r['name'] }}</span>
                <span class="epx-row-meta">{{ $r['meta'] }}</span>
                <span class="epx-row-amt epx-t-danger">{{ $r['amount'] }}</span>
            </div>
        @endforeach
    </div>
    @else<div class="epx-empty">No outstanding dues. 🎉</div>@endif
</div>
