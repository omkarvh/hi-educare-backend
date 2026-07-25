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
        .meta { font-size: 11px; margin-bottom: 10px; }
        table.grid { width: 100%; border-collapse: collapse; }
        table.grid th, table.grid td { border: 1px solid #999; padding: 4px 6px; }
        table.grid th { background: #f0f0f0; text-align: left; }
        .tc { text-align: center; }
        .top { background: #fff7ed; }
        .foot { margin-top: 14px; font-size: 9px; color: #999; text-align: right; }
    </style>
</head>
<body>
    @php($mode = $result['mode'])
    <div class="head">
        <h2>{{ optional($school)->name ?? 'School' }}</h2>
        <div class="sub">{{ $mode === 'sitting' ? 'Sitting Rank List' : 'Cumulative Rank List' }} — {{ optional($class)->name ?? term('class') }}</div>
    </div>

    <div class="meta">
        @if($occurrenceTitle)<strong>Sitting:</strong> {{ $occurrenceTitle }} &nbsp;·&nbsp; @endif
        <strong>@term('class') average:</strong> {{ $result['class_avg'] !== null ? $result['class_avg'].'%' : '—' }} &nbsp;·&nbsp;
        <strong>Ranked:</strong> {{ count($result['ranked']) }}
    </div>

    <table class="grid">
        <thead>
            <tr>
                <th class="tc" style="width:50px;">Rank</th>
                <th>Student</th>
                <th class="tc">Roll</th>
                @if($mode === 'sitting')<th class="tc">Marks</th>
                @else<th class="tc">Tests</th><th class="tc">Best</th>@endif
                <th class="tc">{{ $mode === 'sitting' ? 'Score %' : 'Avg %' }}</th>
                <th class="tc">Grade</th>
            </tr>
        </thead>
        <tbody>
            @foreach($result['ranked'] as $row)
                <tr class="{{ $row['rank'] <= 3 ? 'top' : '' }}">
                    <td class="tc">{{ $row['rank'] }}</td>
                    <td>{{ $row['name'] }}</td>
                    <td class="tc">{{ $row['roll_no'] ?? '—' }}</td>
                    @if($mode === 'sitting')
                        <td class="tc">@if($row['absent'] ?? false)Absent @else {{ rtrim(rtrim(number_format((float)($row['marks'] ?? 0),2),'0'),'.') }}/{{ rtrim(rtrim(number_format((float)($row['max'] ?? 0),2),'0'),'.') }} @endif</td>
                    @else
                        <td class="tc">{{ $row['tests'] }}</td>
                        <td class="tc">{{ $row['best'] !== null ? $row['best'].'%' : '—' }}</td>
                    @endif
                    <td class="tc">{{ $row['percentage'] }}%</td>
                    <td class="tc">{{ $row['grade']['letter'] ?? '—' }}</td>
                </tr>
            @endforeach
            @foreach($result['unranked'] as $row)
                <tr>
                    <td class="tc">—</td>
                    <td>{{ $row['name'] }}</td>
                    <td class="tc">{{ $row['roll_no'] ?? '—' }}</td>
                    @if($mode === 'sitting')<td class="tc">{{ ($row['absent'] ?? false) ? 'Absent' : '—' }}</td>
                    @else<td class="tc">0</td><td class="tc">—</td>@endif
                    <td class="tc">—</td>
                    <td class="tc">—</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="foot">Generated {{ $generatedAt }}</div>
</body>
</html>
