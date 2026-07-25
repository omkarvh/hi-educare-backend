@php $tone = fn($t) => 'epx-t-' . ($t ?? 'default'); @endphp
<div class="epx-kpis cols-{{ min(count($d['kpis']), 4) }}">
    @foreach($d['kpis'] as $k)
        <div class="epx-kpi">
            <div class="epx-kpi-v {{ $tone($k['tone'] ?? null) }}">{{ $k['value'] }}</div>
            <div class="epx-kpi-l">{{ $k['label'] }}</div>
        </div>
    @endforeach
</div>

@if(!empty($d['progress']))
    <div class="epx-bar-wrap">
        <div class="epx-bar-head"><span>{{ $d['progress']['label'] }}</span><span class="epx-strong">{{ $d['progress']['pct'] }}%</span></div>
        <div class="epx-bar"><div class="epx-bar-fill {{ $tone($d['progress']['tone'] ?? 'info') }}" style="width: {{ $d['progress']['pct'] }}%"></div></div>
    </div>
@endif

@if(!empty($d['list']) && !empty($d['list']['rows']))
    <div class="epx-list-title">{{ $d['list']['title'] }}</div>
    <div class="epx-minitable">
        @foreach($d['list']['rows'] as $row)
            <div class="epx-row">
                <span class="epx-row-name" title="{{ $row['name'] }}">{{ $row['name'] }}</span>
                @if(!empty($row['meta']))<span class="epx-row-meta">{{ $row['meta'] }}</span>@endif
                @if(!empty($row['badge']))<span class="epx-badge {{ $tone($row['tone'] ?? null) }}">{{ $row['badge'] }}</span>@endif
                @if(isset($row['amount']))<span class="epx-row-amt">{{ $row['amount'] }}</span>@endif
            </div>
        @endforeach
    </div>
@endif

@if(!empty($d['alert']))
    <div class="epx-alert epx-a-{{ $d['alert']['tone'] }}"><i class="fas fa-exclamation-circle mr-1"></i>{{ $d['alert']['text'] }}</div>
@endif
