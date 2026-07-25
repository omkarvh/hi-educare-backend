<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Merit List</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 12px; color: #000; margin: 0; padding: 18px; }
        .head { text-align: center; border-bottom: 2px solid #000; padding-bottom: 8px; margin-bottom: 12px; }
        .head h2 { margin: 0; font-size: 18px; text-transform: uppercase; }
        .head .sub { font-size: 13px; margin-top: 3px; }
        .meta { font-size: 11px; color: #333; margin-bottom: 10px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #777; padding: 5px 6px; }
        th { background: #1a5c1a; color: #fff; text-align: left; }
        td.num, th.num { text-align: right; }
        .summary { margin: 10px 0; font-size: 11px; }
        .summary span { display: inline-block; margin-right: 16px; }
    </style>
</head>
<body>
    <div class="head">
        <h2>{{ $school->name ?? 'School' }}</h2>
        <div class="sub">Merit List — {{ $exam->name }}</div>
        <div class="sub">@term('class'): {{ $class->name }}{{ $section ? ' - ' . $section->name : ' (All ' . terms('section') . ')' }}</div>
    </div>

    @php($s = $data['summary'])
    <div class="summary">
        <span><strong>Appeared:</strong> {{ $s['appeared'] }}</span>
        <span><strong>Pass:</strong> {{ $s['pass_pct'] }}%</span>
        <span><strong>Highest:</strong> {{ $s['highest_pct'] }}%</span>
        <span><strong>Average:</strong> {{ $s['average_pct'] }}%</span>
        <span><strong>Ranked by:</strong> {{ $data['rank_by'] === 'weighted' ? 'Percentage' : 'Total marks' }}</span>
    </div>

    <table>
        <thead>
            <tr>
                <th style="width:8%">Rank</th>
                <th>Student</th>
                <th style="width:14%">Roll</th>
                <th class="num" style="width:16%">Total</th>
                <th class="num" style="width:12%">%</th>
                <th style="width:10%">Grade</th>
            </tr>
        </thead>
        <tbody>
            @foreach($data['rows'] as $r)
                <tr>
                    <td>{{ $r['rank'] ?? '—' }}</td>
                    <td>{{ $r['student']['name'] }}</td>
                    <td>{{ $r['student']['roll_no'] }}</td>
                    <td class="num">{{ $r['total_obtained'] }} / {{ $r['total_max'] }}</td>
                    <td class="num">{{ $r['percentage'] }}</td>
                    <td>{{ $r['grade'] }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>
