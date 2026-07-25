<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<style>
    * { font-family: DejaVu Sans, sans-serif; }
    body { font-size: 11px; color: #1e293b; margin: 0; }
    h1 { font-size: 18px; margin: 0 0 2px; }
    h2 { font-size: 13px; margin: 16px 0 6px; border-bottom: 1px solid #cbd5e1; padding-bottom: 3px; }
    .muted { color: #64748b; }
    table { width: 100%; border-collapse: collapse; margin-bottom: 6px; }
    th, td { border: 1px solid #e2e8f0; padding: 4px 6px; text-align: left; }
    th { background: #f1f5f9; font-size: 10px; text-transform: uppercase; letter-spacing: .3px; }
    .text-center { text-align: center; }
    .text-right { text-align: right; }
    .big { font-size: 30px; font-weight: bold; }
    .pill { padding: 1px 6px; border-radius: 8px; font-size: 10px; color: #fff; }
    .g { background: #16a34a; } .y { background: #d97706; } .r { background: #dc2626; }
    .chronic { border: 1px solid #dc2626; background: #fef2f2; padding: 6px 8px; margin-bottom: 8px; }
</style>
</head>
<body>
@php
    $cls = fn($pct) => $pct >= 80 ? 'g' : ($pct >= 60 ? 'y' : 'r');
@endphp

<h1>Syllabus Completion Report</h1>
<div class="muted">{{ $school->name ?? '' }} &middot; Generated {{ now()->format('d M Y, h:i A') }}</div>

<table style="margin-top:10px;border:none;">
    <tr style="border:none;">
        <td style="border:none;width:30%;vertical-align:top;">
            <div class="muted">Overall completion</div>
            <div class="big">{{ $overall['pct'] }}%</div>
            <div class="muted">{{ $overall['total'] }} planned topics</div>
        </td>
        <td style="border:none;vertical-align:top;">
            <table>
                <tr><th>Covered</th><th>Partial</th><th>Not covered</th><th>Pending</th></tr>
                <tr class="text-center">
                    <td>{{ $overall['covered'] }}</td>
                    <td>{{ $overall['partial'] }}</td>
                    <td>{{ $overall['not'] }}</td>
                    <td>{{ $overall['pending'] }}</td>
                </tr>
            </table>
        </td>
    </tr>
</table>

@if($chronic->isNotEmpty())
    <div class="chronic">
        <strong>Chronic non-coverage (below {{ $threshold }}%):</strong>
        @foreach($chronic as $name => $s){{ $name }} ({{ $s['pct'] }}%){{ !$loop->last ? '; ' : '' }}@endforeach
    </div>
@endif

<h2>By @term('class')</h2>
<table>
    <tr><th>@term('class')</th><th class="text-center">Topics</th><th class="text-center">Covered</th><th class="text-center">Partial</th><th class="text-center">Not</th><th class="text-right">Completion</th></tr>
    @foreach($byClass as $name => $s)
        <tr><td>{{ $name }}</td><td class="text-center">{{ $s['total'] }}</td><td class="text-center">{{ $s['covered'] }}</td><td class="text-center">{{ $s['partial'] }}</td><td class="text-center">{{ $s['not'] }}</td><td class="text-right"><span class="pill {{ $cls($s['pct']) }}">{{ $s['pct'] }}%</span></td></tr>
    @endforeach
</table>

<h2>By @term('subject')</h2>
<table>
    <tr><th>@term('subject')</th><th class="text-center">Topics</th><th class="text-center">Covered</th><th class="text-center">Partial</th><th class="text-center">Not</th><th class="text-right">Completion</th></tr>
    @foreach($bySubject as $name => $s)
        <tr><td>{{ $name }}</td><td class="text-center">{{ $s['total'] }}</td><td class="text-center">{{ $s['covered'] }}</td><td class="text-center">{{ $s['partial'] }}</td><td class="text-center">{{ $s['not'] }}</td><td class="text-right"><span class="pill {{ $cls($s['pct']) }}">{{ $s['pct'] }}%</span></td></tr>
    @endforeach
</table>

@unless($isTeacher)
<h2>By Teacher</h2>
<table>
    <tr><th>Teacher</th><th class="text-center">Topics</th><th class="text-center">Covered</th><th class="text-center">Partial</th><th class="text-center">Not</th><th class="text-right">Completion</th></tr>
    @foreach($byTeacher as $name => $s)
        <tr><td>{{ $name }}</td><td class="text-center">{{ $s['total'] }}</td><td class="text-center">{{ $s['covered'] }}</td><td class="text-center">{{ $s['partial'] }}</td><td class="text-center">{{ $s['not'] }}</td><td class="text-right"><span class="pill {{ $cls($s['pct']) }}">{{ $s['pct'] }}%</span></td></tr>
    @endforeach
</table>
@endunless

<h2>Per-Plan Completion</h2>
<table>
    <tr><th>Plan</th><th>@term('class')</th><th>@term('subject')</th>@unless($isTeacher)<th>Teacher</th>@endunless<th>Week</th><th class="text-center">Topics</th><th class="text-right">%</th></tr>
    @foreach($planRows as $r)
        <tr>
            <td>{{ $r['title'] }}</td>
            <td>{{ $r['class'] }}</td>
            <td>{{ $r['subject'] }}</td>
            @unless($isTeacher)<td>{{ $r['teacher'] }}</td>@endunless
            <td>{{ $r['week'] }}</td>
            <td class="text-center">{{ $r['stats']['total'] }}</td>
            <td class="text-right"><span class="pill {{ $cls($r['stats']['pct']) }}">{{ $r['stats']['pct'] }}%</span></td>
        </tr>
    @endforeach
</table>
</body>
</html>
