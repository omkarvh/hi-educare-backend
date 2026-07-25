<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        * { font-family: DejaVu Sans, sans-serif; }
        body { font-size: 12px; color: #222; margin: 0; }
        .head { text-align: center; border-bottom: 2px solid #333; padding-bottom: 8px; margin-bottom: 10px; }
        .head h2 { margin: 0; font-size: 18px; }
        .head .sub { font-size: 11px; color: #555; margin-top: 2px; }
        .who { font-size: 12px; margin: 8px 0 12px; }
        .who strong { font-size: 13px; }
        .cards { width: 100%; margin-bottom: 12px; }
        .cards td { border: 1px solid #ccc; padding: 7px; text-align: center; }
        .cards .num { font-size: 15px; font-weight: bold; }
        .cards .lbl { font-size: 9px; color: #666; text-transform: uppercase; }
        h4 { margin: 12px 0 6px; font-size: 13px; }
        table.grid { width: 100%; border-collapse: collapse; }
        table.grid th, table.grid td { border: 1px solid #999; padding: 4px 6px; }
        table.grid th { background: #f0f0f0; text-align: left; }
        .tc { text-align: center; }
        .pass { color: #15803d; font-weight: bold; } .fail { color: #b91c1c; font-weight: bold; }
        .foot { margin-top: 14px; font-size: 9px; color: #999; text-align: right; }
    </style>
</head>
<body>
    @php($sum = $report['summary'])
    <div class="head">
        <h2>{{ optional($school)->name ?? 'School' }}</h2>
        <div class="sub">Student Progress Report — Assessment</div>
    </div>

    <div class="who">
        <strong>{{ trim($student->first_name . ' ' . $student->last_name) }}</strong>
        &nbsp;·&nbsp; Roll: {{ $student->roll_no ?? '—' }} &nbsp;·&nbsp; Admission: {{ $student->admission_no ?? '—' }}
    </div>

    <table class="cards">
        <tr>
            <td><div class="num">{{ $sum['avg_pct'] ?? '—' }}%</div><div class="lbl">Average</div></td>
            <td><div class="num">{{ $sum['best_pct'] ?? '—' }}%</div><div class="lbl">Best</div></td>
            <td><div class="num">{{ $sum['pass_rate'] ?? '—' }}%</div><div class="lbl">Pass rate</div></td>
            <td><div class="num">{{ $sum['graded'] }}/{{ $sum['tests'] }}</div><div class="lbl">Tests graded</div></td>
            <td><div class="num">{{ $sum['absent'] }}</div><div class="lbl">Absent</div></td>
            <td><div class="num">{{ $sum['trend'] ? (($sum['trend']['delta']>0?'+':'').$sum['trend']['delta'].'%') : '—' }}</div><div class="lbl">Trend</div></td>
        </tr>
    </table>

    <h4>@term('subject') breakdown</h4>
    <table class="grid">
        <thead><tr><th>@term('subject')</th><th class="tc">Tests</th><th class="tc">Average</th><th class="tc">Best</th><th class="tc">Latest</th></tr></thead>
        <tbody>
            @forelse($report['subjects'] as $s)
                <tr><td>{{ $s['subject'] }}</td><td class="tc">{{ $s['count'] }}</td><td class="tc">{{ $s['avg_pct'] }}%</td><td class="tc">{{ $s['best_pct'] }}%</td><td class="tc">{{ $s['last_pct'] }}%</td></tr>
            @empty
                <tr><td colspan="5" class="tc">No graded results</td></tr>
            @endforelse
        </tbody>
    </table>

    <h4>All results</h4>
    <table class="grid">
        <thead><tr><th>Date</th><th>Assessment</th><th>@term('subject')</th><th class="tc">Marks</th><th class="tc">%</th><th class="tc">Result</th></tr></thead>
        <tbody>
            @foreach(array_reverse($report['timeline']) as $t)
                <tr>
                    <td>{{ $t['date'] }}</td>
                    <td>{{ $t['assessment'] }} ({{ $t['type'] }})</td>
                    <td>{{ $t['subject'] }}</td>
                    <td class="tc">
                        @if($t['absent'])Absent
                        @else {{ rtrim(rtrim(number_format((float)$t['marks'],2),'0'),'.') }}/{{ rtrim(rtrim(number_format((float)$t['max'],2),'0'),'.') }} @endif
                    </td>
                    <td class="tc">{{ $t['percentage'] !== null ? $t['percentage'].'%' : '—' }}</td>
                    <td class="tc">
                        @if($t['absent'])—
                        @elseif($t['passed'] === true)<span class="pass">Pass</span>
                        @elseif($t['passed'] === false)<span class="fail">Fail</span>
                        @else—@endif
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="foot">Generated {{ $generatedAt }}</div>
</body>
</html>
