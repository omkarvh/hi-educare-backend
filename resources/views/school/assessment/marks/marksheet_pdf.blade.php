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
        .meta { width: 100%; font-size: 11px; margin-bottom: 10px; }
        .meta td { padding: 2px 4px; }
        table.grid { width: 100%; border-collapse: collapse; }
        table.grid th, table.grid td { border: 1px solid #999; padding: 5px 6px; }
        table.grid th { background: #f0f0f0; text-align: left; }
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .absent { color: #b00; font-style: italic; }
        .stats { margin-top: 12px; font-size: 11px; }
        .stats td { padding: 3px 10px; }
    </style>
</head>
<body>
    <div class="head">
        <h2>{{ optional($occurrence->school)->name ?? 'Marksheet' }}</h2>
        <div class="sub">{{ $assessment->title }} — {{ $assessment->type->label() }}</div>
    </div>

    <table class="meta">
        <tr>
            <td><strong>@term('subject'):</strong> {{ optional($assessment->subject)->name ?? '—' }}</td>
            <td><strong>@term('class'):</strong> {{ optional($assessment->schoolClass)->name ?? '—' }}@if($assessment->section) / {{ $assessment->section->name }}@endif</td>
            <td><strong>Date:</strong> {{ $occurrence->scheduled_date->format('d M Y') }}</td>
            <td class="text-right"><strong>Max marks:</strong> {{ rtrim(rtrim(number_format($assessment->total_marks, 2), '0'), '.') }}</td>
        </tr>
    </table>

    <table class="grid">
        <thead>
            <tr>
                <th style="width:8%">#</th>
                <th>Student</th>
                <th class="text-center" style="width:14%">Roll</th>
                <th class="text-center" style="width:16%">Marks</th>
                <th class="text-center" style="width:14%">%</th>
            </tr>
        </thead>
        <tbody>
            @foreach($rows as $i => $row)
                <tr>
                    <td class="text-center">{{ $i + 1 }}</td>
                    <td>{{ $row['name'] }}</td>
                    <td class="text-center">{{ $row['roll_no'] ?? '—' }}</td>
                    <td class="text-center">
                        @if($row['absent'])<span class="absent">Absent</span>
                        @elseif($row['marks'] !== null){{ rtrim(rtrim(number_format($row['marks'], 2), '0'), '.') }}
                        @else—@endif
                    </td>
                    <td class="text-center">{{ $row['percentage'] !== null && !$row['absent'] ? $row['percentage'] . '%' : '—' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <table class="stats">
        <tr>
            <td><strong>Graded:</strong> {{ $stats['count'] }}</td>
            <td><strong>Average:</strong> {{ $stats['average'] ?? '—' }}</td>
            <td><strong>Highest:</strong> {{ $stats['highest'] ?? '—' }}</td>
            <td><strong>Lowest:</strong> {{ $stats['lowest'] ?? '—' }}</td>
        </tr>
    </table>
</body>
</html>
