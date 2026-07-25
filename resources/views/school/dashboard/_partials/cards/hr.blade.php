@php $tone = fn($t) => 'epx-t-' . ($t ?? 'default'); @endphp
<div class="epx-kpis cols-4">
    @foreach($d['kpis'] as $k)
        <div class="epx-kpi"><div class="epx-kpi-v {{ $tone($k['tone'] ?? null) }}">{{ $k['value'] }}</div><div class="epx-kpi-l">{{ $k['label'] }}</div></div>
    @endforeach
</div>

<div class="epx-tabs">
    <button type="button" class="epx-tab active" data-pane="att">Attendance</button>
    <button type="button" class="epx-tab" data-pane="dept">Departments</button>
</div>

<div class="epx-pane active" data-pane="att">
    <div class="epx-bar-wrap">
        <div class="epx-bar-head"><span>{{ $d['attendance']['label'] }}</span><span class="epx-strong">{{ $d['attendance']['pct'] }}%</span></div>
        <div class="epx-bar"><div class="epx-bar-fill epx-t-purple" style="width: {{ $d['attendance']['pct'] }}%"></div></div>
        <small class="epx-muted">{{ $d['attendance']['present'] }} present · {{ max(0, $d['attendance']['marked'] - $d['attendance']['present']) }} absent (marked {{ $d['attendance']['marked'] }})</small>
    </div>
    @if(($d['unpaidPayslips'] ?? 0) > 0 || ($d['pendingLeaves'] ?? 0) > 0)
        <div class="epx-alert epx-a-warning"><i class="fas fa-clock mr-1"></i>{{ $d['unpaidPayslips'] }} unpaid payslip(s) · {{ $d['pendingLeaves'] }} leave(s) pending approval</div>
    @endif
</div>

<div class="epx-pane" data-pane="dept">
    @if(!empty($d['deptRows']))
    <div class="epx-tbl t-dept">
        <div class="epx-tbl-h"><span>Department</span><span>Staff</span><span>Present</span><span>Leave</span></div>
        @foreach(array_slice($d['deptRows'], 0, 6) as $r)
            <div class="epx-tbl-r"><span class="epx-row-name">{{ $r['label'] }}</span><span>{{ $r['staff'] }}</span><span class="epx-t-success">{{ $r['present'] }}</span><span>@if($r['leave'] > 0)<span class="epx-badge epx-t-warning">{{ $r['leave'] }}</span>@else — @endif</span></div>
        @endforeach
    </div>
    @else<div class="epx-empty">No departments configured.</div>@endif
</div>
