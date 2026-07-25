<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        * { font-family: DejaVu Sans, sans-serif; }
        body { font-size: 11px; color: #222; }
        h2 { margin: 0 0 2px; }
        .muted { color: #666; font-size: 10px; }
        .cards { width: 100%; margin: 10px 0; border-collapse: collapse; }
        .cards td { padding: 8px; border: 1px solid #ddd; text-align: center; }
        .cards .k { font-size: 9px; color: #888; text-transform: uppercase; }
        .cards .v { font-size: 14px; font-weight: bold; }
        table.list { width: 100%; border-collapse: collapse; margin-top: 6px; }
        table.list th, table.list td { border: 1px solid #ccc; padding: 5px 6px; }
        table.list th { background: #f3f4f6; text-align: left; font-size: 10px; }
        .right { text-align: right; }
        .due { color: #c0392b; font-weight: bold; }
    </style>
</head>
<body>
    <h2>{{ $school->name ?? 'School' }}</h2>
    <div class="muted">@term('class') Due Fees — {{ $filterLabel }} · generated {{ $generatedAt }}</div>

    <table class="cards">
        <tr>
            <td><div class="k">Students (Due)</div><div class="v">{{ number_format($summary['students']) }}</div></td>
            <td><div class="k">Total Demand</div><div class="v">{{ $sym }}{{ number_format($summary['total'], 2) }}</div></td>
            <td><div class="k">Collected</div><div class="v">{{ $sym }}{{ number_format($summary['paid'], 2) }}</div></td>
            <td><div class="k">Outstanding</div><div class="v due">{{ $sym }}{{ number_format($summary['due'], 2) }}</div></td>
        </tr>
    </table>

    <table class="list">
        <thead>
            <tr>
                <th>#</th>
                <th>Admission</th>
                <th>Student</th>
                <th>@term('class')</th>
                <th>Parent</th>
                <th>Phone</th>
                <th class="right">Total</th>
                <th class="right">Paid</th>
                <th class="right">Due</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($rows as $i => $r)
                <tr>
                    <td>{{ $i + 1 }}</td>
                    <td>{{ $r['admission_no'] }}</td>
                    <td>{{ $r['name'] }}</td>
                    <td>{{ trim(($r['class'] ?? '') . ' ' . ($r['section'] ?? '')) ?: '—' }}</td>
                    <td>{{ $r['parent_name'] }}</td>
                    <td>{{ optional($r['contacts']['phones']->first())['number'] ?? '—' }}</td>
                    <td class="right">{{ $sym }}{{ number_format($r['total'], 2) }}</td>
                    <td class="right">{{ $sym }}{{ number_format($r['paid'], 2) }}</td>
                    <td class="right due">{{ $sym }}{{ number_format($r['due'], 2) }}</td>
                </tr>
            @empty
                <tr><td colspan="9" style="text-align:center;padding:16px;">No outstanding dues for this filter.</td></tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
