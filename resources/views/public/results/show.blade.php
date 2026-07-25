@php
    $school = $r['school']; $exam = $r['exam']; $student = $r['student'];
    $backUrl = $slug ? route('public.results.slug', $slug) : route('public.results');
    $logo = $school->logo ? \App\Support\Media::url($school->logo) : null;
    $statusColors = ['pass'=>'#16a34a','compartment'=>'#d97706','fail'=>'#dc2626','absent'=>'#64748b','withheld'=>'#334155'];
    $statusColor = $statusColors[$r['result_status']] ?? '#334155';
    $sess = optional($student->currentSession);
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex">
    <title>Result — {{ $student->first_name }} {{ $student->last_name }}</title>
    <style>
        :root { --brand:{{ $brand ?? 'var(--brand)' }}; --brand2:color-mix(in srgb, {{ $brand ?? 'var(--brand)' }} 72%, #000); }
        * { box-sizing:border-box; }
        body { font-family:'Segoe UI', Arial, sans-serif; margin:0; background:#eef2f4; color:#1e293b; padding:18px; }
        .sheet { max-width:760px; margin:0 auto; background:#fff; border-radius:14px; box-shadow:0 8px 30px rgba(0,0,0,.08); overflow:hidden; }
        .head { background:linear-gradient(135deg,var(--brand),var(--brand2)); color:#fff; padding:22px; display:flex; align-items:center; gap:16px; }
        .head img { height:58px; border-radius:8px; background:#fff; padding:4px; }
        .head h1 { margin:0; font-size:1.3rem; }
        .head p { margin:2px 0 0; opacity:.9; font-size:.9rem; }
        .body { padding:22px; }
        .info { display:flex; flex-wrap:wrap; gap:8px 26px; padding-bottom:14px; border-bottom:2px solid var(--brand); margin-bottom:16px; }
        .info div { font-size:.92rem; }
        .info b { color:#475569; font-weight:600; }
        table { width:100%; border-collapse:collapse; margin-bottom:16px; }
        th, td { border:1px solid #cbd5e1; padding:9px 10px; font-size:.92rem; }
        th { background:var(--brand); color:#fff; text-align:left; }
        td.num, th.num { text-align:right; }
        .totals { display:flex; flex-wrap:wrap; gap:12px; }
        .tile { flex:1; min-width:120px; background:#f8fafc; border:1px solid #e2e8f0; border-radius:10px; padding:12px; text-align:center; }
        .tile .v { font-size:1.3rem; font-weight:700; color:var(--brand); }
        .tile .l { font-size:.78rem; color:#64748b; text-transform:uppercase; letter-spacing:.4px; }
        .status { display:inline-block; padding:6px 16px; border-radius:30px; color:#fff; font-weight:700; background:{{ $statusColor }}; }
        .actions { text-align:center; margin-top:18px; }
        .actions a, .actions button { display:inline-block; margin:0 6px; padding:10px 20px; border-radius:9px; border:none; cursor:pointer; font-size:.95rem; text-decoration:none; }
        .print { background:var(--brand); color:#fff; }
        .back { background:#e2e8f0; color:#1e293b; }
        .foot { text-align:center; font-size:.78rem; color:#94a3b8; padding:14px; }
        @media print { body{background:#fff;padding:0;} .actions{display:none;} .sheet{box-shadow:none;} }
    </style>
</head>
<body>
    <div class="sheet">
        <div class="head">
            @if($logo)<img src="{{ $logo }}" alt="logo">@endif
            <div>
                <h1>{{ $school->name }}</h1>
                <p>{{ $exam->name }} — Statement of Marks</p>
            </div>
        </div>
        <div class="body">
            <div class="info">
                <div><b>Name:</b> {{ trim($student->first_name . ' ' . $student->last_name) }}</div>
                <div><b>Admission No:</b> {{ $student->admission_no }}</div>
                <div><b>Roll No:</b> {{ $student->roll_no ?? '—' }}</div>
                <div><b>@term('class'):</b> {{ optional($sess->schoolClass)->name ?? '—' }}{{ optional($sess->section) ? ' - ' . $sess->section->name : '' }}</div>
            </div>

            <table>
                <thead>
                    <tr><th>@term('subject')</th><th class="num">Marks Obtained</th><th class="num">Max</th><th>Grade</th></tr>
                </thead>
                <tbody>
                    @foreach($r['subjects'] as $sub)
                        <tr>
                            <td>{{ $sub['subject'] ?? term('subject') }}</td>
                            <td class="num">{{ !empty($sub['absent']) ? 'AB' : ($sub['obtained'] ?? 0) }}</td>
                            <td class="num">{{ $sub['max'] ?? 0 }}</td>
                            <td>{{ !empty($sub['absent']) ? 'AB' : ($sub['grade'] ?? '—') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            <div class="totals">
                <div class="tile"><div class="v">{{ $r['total_obtained'] }}/{{ $r['total_max'] }}</div><div class="l">Total</div></div>
                <div class="tile"><div class="v">{{ $r['percentage'] }}%</div><div class="l">Percentage</div></div>
                <div class="tile"><div class="v">{{ $r['overall_grade'] ?? '—' }}</div><div class="l">Grade</div></div>
                <div class="tile"><div class="v">{{ $r['division'] ?? '—' }}</div><div class="l">Division</div></div>
                @if($r['rank'])<div class="tile"><div class="v">{{ $r['rank'] }}</div><div class="l">{{ $r['rank_label'] }}</div></div>@endif
            </div>

            <p style="text-align:center;margin-top:18px;"><span class="status">Result: {{ ucfirst($r['result_status']) }}</span></p>

            <div class="actions">
                <button class="print" onclick="window.print()">🖨 Print</button>
                <a class="back" href="{{ $backUrl }}">Check another</a>
            </div>
        </div>
        <div class="foot">This is a computer-generated result{{ $r['version'] > 1 ? ' (Revised — v' . $r['version'] . ')' : '' }}. For discrepancies, contact the school office.</div>
    </div>
</body>
</html>
