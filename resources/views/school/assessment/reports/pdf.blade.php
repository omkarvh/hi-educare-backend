<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        * { font-family: DejaVu Sans, sans-serif; }
        body { font-size: 12px; color: #222; margin: 0; }
        .head { text-align: center; border-bottom: 2px solid #333; padding-bottom: 8px; margin-bottom: 12px; }
        .head h2 { margin: 0; font-size: 18px; }
        .head .sub { font-size: 11px; color: #555; margin-top: 2px; }
        .cards { width: 100%; margin-bottom: 12px; }
        .cards td { width: 33%; border: 1px solid #ccc; padding: 8px; text-align: center; }
        .cards .num { font-size: 18px; font-weight: bold; }
        .cards .lbl { font-size: 10px; color: #666; text-transform: uppercase; }
        h4 { margin: 14px 0 6px; font-size: 13px; }
        table.grid { width: 100%; border-collapse: collapse; }
        table.grid th, table.grid td { border: 1px solid #999; padding: 4px 6px; }
        table.grid th { background: #f0f0f0; text-align: left; }
        .text-center { text-align: center; }
        .foot { margin-top: 14px; font-size: 9px; color: #999; text-align: right; }
    </style>
</head>
<body>
    <div class="head">
        <h2>{{ optional($school)->name ?? 'Assessment Report' }}</h2>
        <div class="sub">Assessment Analytics — {{ optional($class)->name ?? term('class') }}</div>
    </div>

    <table class="cards">
        <tr>
            <td><div class="num">{{ $summary['class_avg'] ?? '—' }}%</div><div class="lbl">@term('class') average</div></td>
            <td><div class="num">{{ $summary['best'] ?? '—' }}%</div><div class="lbl">Best sitting avg</div></td>
            <td><div class="num">{{ $summary['sittings'] }}</div><div class="lbl">Sittings</div></td>
        </tr>
    </table>

    <h4>Average by subject</h4>
    <table class="grid">
        <thead><tr><th>@term('subject')</th><th class="text-center">Results</th><th class="text-center">Avg %</th></tr></thead>
        <tbody>
            @forelse($subjectComparison as $s)
                <tr><td>{{ $s['subject'] }}</td><td class="text-center">{{ $s['count'] }}</td><td class="text-center">{{ $s['avg_pct'] }}</td></tr>
            @empty
                <tr><td colspan="3" class="text-center">No data</td></tr>
            @endforelse
        </tbody>
    </table>

    <h4>Per-sitting breakdown</h4>
    <table class="grid">
        <thead><tr>
            <th>Date</th><th>Assessment</th><th>@term('subject')</th><th class="text-center">Graded</th>
            <th class="text-center">Avg %</th><th class="text-center">High</th><th class="text-center">Low</th><th class="text-center">Pass %</th>
        </tr></thead>
        <tbody>
            @forelse($sittings as $s)
                <tr>
                    <td>{{ $s['date'] }}</td>
                    <td>{{ $s['assessment'] }}</td>
                    <td>{{ $s['subject'] }}</td>
                    <td class="text-center">{{ $s['graded'] }}</td>
                    <td class="text-center">{{ $s['avg_pct'] ?? '—' }}</td>
                    <td class="text-center">{{ $s['highest'] ?? '—' }}</td>
                    <td class="text-center">{{ $s['lowest'] ?? '—' }}</td>
                    <td class="text-center">{{ $s['pass_rate'] !== null ? $s['pass_rate'] . '%' : '—' }}</td>
                </tr>
            @empty
                <tr><td colspan="8" class="text-center">No graded sittings</td></tr>
            @endforelse
        </tbody>
    </table>

    <div class="foot">Generated {{ $generatedAt }}</div>
</body>
</html>
