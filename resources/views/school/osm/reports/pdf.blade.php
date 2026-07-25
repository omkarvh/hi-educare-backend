<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        * { font-family: DejaVu Sans, sans-serif; }
        body { font-size: 11px; color: #1f2937; }
        h2 { margin: 0 0 2px; font-size: 16px; }
        .muted { color: #6b7280; font-size: 10px; }
        .summary { width: 100%; margin: 12px 0; border-collapse: collapse; }
        .summary td { border: 1px solid #e5e7eb; padding: 6px 8px; }
        .summary .lbl { color: #6b7280; font-size: 9px; text-transform: uppercase; }
        .summary .val { font-size: 14px; font-weight: bold; }
        table.rows { width: 100%; border-collapse: collapse; margin-top: 8px; }
        table.rows th { background: #f3f4f6; text-align: left; padding: 6px; font-size: 9px; text-transform: uppercase; border-bottom: 2px solid #d1d5db; }
        table.rows td { padding: 5px 6px; border-bottom: 1px solid #eee; }
        .text-center { text-align: center; }
        .text-right { text-align: right; }
    </style>
</head>
<body>
    <table style="width:100%"><tr>
        <td><h2>{{ $school->name ?? 'School' }}</h2><div class="muted">Digital Evaluation Report</div></td>
        <td class="text-right muted">Generated {{ now()->format('d M Y, h:i A') }}</td>
    </tr></table>

    <div style="margin-top:8px;font-weight:bold;font-size:13px;">{{ $session->title }}</div>
    <div class="muted">
        {{ $session->subject->name ?? '—' }} ·
        {{ $session->schoolClass->name ?? '—' }}@if($session->section) / {{ $session->section->name }}@endif ·
        Max {{ rtrim(rtrim(number_format($session->total_marks,2),'0'),'.') }} marks
    </div>

    <table class="summary">
        <tr>
            <td><div class="lbl">Total Sheets</div><div class="val">{{ $summary['total'] }}</div></td>
            <td><div class="lbl">Evaluated</div><div class="val">{{ $summary['evaluated'] }} ({{ $summary['progress_pct'] }}%)</div></td>
            <td><div class="lbl">Average</div><div class="val">{{ $summary['avg_score'] ?? '—' }}</div></td>
            <td><div class="lbl">Highest / Lowest</div><div class="val">{{ $summary['highest'] ?? '—' }} / {{ $summary['lowest'] ?? '—' }}</div></td>
        </tr>
    </table>

    <table class="rows">
        <thead>
            <tr>
                @if($session->anonymous_mode)<th>Code</th>@else<th>Student</th><th>Roll</th>@endif
                <th>Evaluator</th><th class="text-center">Score</th><th>Status</th>
            </tr>
        </thead>
        <tbody>
            @foreach($rows as $r)
                <tr>
                    @if($session->anonymous_mode)<td>{{ $r['code'] }}</td>@else<td>{{ $r['student'] }}</td><td>{{ $r['roll'] }}</td>@endif
                    <td>{{ $r['evaluator'] }}</td>
                    <td class="text-center">{{ $r['score'] !== null ? rtrim(rtrim(number_format($r['score'],2),'0'),'.') : '—' }}</td>
                    <td>{{ ucfirst($r['status']) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>
