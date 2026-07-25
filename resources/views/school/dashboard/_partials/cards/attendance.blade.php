@php
    $tone = fn($t) => 'epx-t-' . ($t ?? 'default');
    $rows = $d['rows'] ?? [];
    $pendingRows = array_values(array_filter($rows, fn($r) => $r['pending']));
    $markedRows = array_values(array_filter($rows, fn($r) => !$r['pending']));
@endphp
<div class="epx-kpis cols-4">
    @foreach($d['kpis'] as $k)
        <div class="epx-kpi"><div class="epx-kpi-v {{ $tone($k['tone'] ?? null) }}">{{ $k['value'] }}</div><div class="epx-kpi-l">{{ $k['label'] }}</div></div>
    @endforeach
</div>

<div class="epx-tabs">
    <button type="button" class="epx-tab active" data-pane="overview">Overview</button>
    <button type="button" class="epx-tab" data-pane="sections">@term('class') &amp; {{ term('section', lower: true) }}</button>
    <button type="button" class="epx-tab" data-pane="pending">Not marked</button>
</div>

<div class="epx-pane active" data-pane="overview">
    <div class="epx-bar-wrap">
        <div class="epx-bar-head"><span>{{ $d['progress']['label'] }} ({{ $d['date'] ?? '' }})</span><span class="epx-strong">{{ $d['progress']['pct'] }}%</span></div>
        <div class="epx-bar"><div class="epx-bar-fill epx-t-success" style="width: {{ $d['progress']['pct'] }}%"></div></div>
        <small class="epx-muted">{{ $d['marked'] ?? 0 }} of {{ $d['strength'] ?? 0 }} students marked · {{ count($markedRows) }} of {{ $d['sections'] ?? 0 }} sections done</small>
    </div>
</div>

<div class="epx-pane" data-pane="sections">
    @if(!empty($markedRows))
    <div class="epx-tbl t-cls">
        <div class="epx-tbl-h"><span>@term('class') · @term('section')</span><span>Present</span><span>Absent</span><span>%</span></div>
        @foreach(array_slice($markedRows, 0, 6) as $r)
            <div class="epx-tbl-r">
                <span class="epx-row-name">{{ $r['label'] }}</span>
                <span class="epx-t-success">{{ $r['present'] }}</span>
                <span class="{{ $r['absent'] > 0 ? 'epx-t-danger' : '' }}">{{ $r['absent'] }}</span>
                <span class="epx-strong {{ $r['pct'] < 75 ? 'epx-t-danger' : '' }}">{{ $r['pct'] }}%</span>
            </div>
        @endforeach
    </div>
    @else
    <div class="epx-empty">No attendance marked today yet.</div>
    @endif
</div>

<div class="epx-pane" data-pane="pending">
    @if(!empty($pendingRows))
    <div class="epx-tbl t-pass">
        <div class="epx-tbl-h"><span>@term('class') · @term('section')</span><span>Students</span><span>Status</span></div>
        @foreach(array_slice($pendingRows, 0, 6) as $r)
            <div class="epx-tbl-r">
                <span class="epx-row-name">{{ $r['label'] }}</span>
                <span>{{ $r['strength'] }}</span>
                <span><span class="epx-badge epx-t-warning">Pending</span></span>
            </div>
        @endforeach
    </div>
    @else
    <div class="epx-empty">Every section has been marked today.</div>
    @endif
</div>

@if(($d['pendingSections'] ?? 0) > 0)
    <div class="epx-alert epx-a-warning"><i class="fas fa-exclamation-circle mr-1"></i>{{ $d['pendingSections'] }} section(s) have not taken attendance today</div>
@endif
