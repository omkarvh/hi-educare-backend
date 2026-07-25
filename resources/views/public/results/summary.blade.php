@php
    $exam = $data['exam']; $s = $data['summary'];
    $backUrl = $slug ? route('public.results.slug', $slug) : route('public.results');
    $logo = $school->logo ? \App\Support\Media::url($school->logo) : null;
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex">
    <title>Result Statistics — {{ $exam->name }}</title>
    <style>
        :root { --brand:{{ $brand ?? 'var(--brand)' }}; --brand2:color-mix(in srgb, {{ $brand ?? 'var(--brand)' }} 72%, #000); }
        * { box-sizing:border-box; }
        body { font-family:'Segoe UI', Arial, sans-serif; margin:0; background:#eef2f4; color:#1e293b; }
        .topbar { background:linear-gradient(135deg,var(--brand),var(--brand2)); color:#fff; padding:34px 16px 64px; text-align:center; }
        .topbar img { height:56px; border-radius:8px; background:#fff; padding:4px; }
        .topbar h1 { margin:12px 0 2px; font-size:1.4rem; }
        .topbar p { margin:0; opacity:.9; }
        .wrap { max-width:840px; margin:-40px auto 48px; padding:0 16px; }
        .card { background:#fff; border-radius:14px; box-shadow:0 8px 30px rgba(0,0,0,.08); padding:22px; margin-bottom:18px; }
        .tiles { display:flex; flex-wrap:wrap; gap:12px; }
        .tile { flex:1; min-width:130px; background:#f8fafc; border:1px solid #e2e8f0; border-radius:10px; padding:14px; text-align:center; }
        .tile .v { font-size:1.5rem; font-weight:700; color:var(--brand); }
        .tile .l { font-size:.78rem; color:#64748b; text-transform:uppercase; letter-spacing:.4px; }
        h2 { font-size:1.1rem; color:var(--brand); margin:0 0 14px; }
        table { width:100%; border-collapse:collapse; }
        th, td { border:1px solid #cbd5e1; padding:8px 10px; font-size:.9rem; }
        th { background:var(--brand); color:#fff; text-align:left; }
        td.num, th.num { text-align:right; }
        .bar { height:10px; background:#e2e8f0; border-radius:6px; overflow:hidden; }
        .bar > span { display:block; height:100%; background:#059669; }
        .back { display:inline-block; margin-top:6px; color:var(--brand); text-decoration:none; font-weight:600; }
        .badge { display:inline-block; padding:3px 10px; border-radius:20px; background:#fef3c7; color:#92400e; font-weight:700; }
    </style>
</head>
<body>
    <div class="topbar">
        @if($logo)<img src="{{ $logo }}" alt="logo">@endif
        <h1>{{ $school->name }}</h1>
        <p>{{ $exam->name }} — Result Statistics</p>
    </div>

    <div class="wrap">
        <div class="card">
            <div class="tiles">
                <div class="tile"><div class="v">{{ $s['pass_pct'] }}%</div><div class="l">Pass Rate</div></div>
                <div class="tile"><div class="v">{{ $s['appeared'] }}</div><div class="l">Appeared</div></div>
                <div class="tile"><div class="v">{{ $s['highest_pct'] }}%</div><div class="l">Highest</div></div>
                <div class="tile"><div class="v">{{ $s['average_pct'] }}%</div><div class="l">Average</div></div>
            </div>
        </div>

        <div class="card">
            <h2>Division Distribution</h2>
            <table>
                <tr><th>Division</th><th class="num">Students</th></tr>
                @foreach($data['division'] as $div => $count)
                    <tr><td>{{ $div }}</td><td class="num">{{ $count }}</td></tr>
                @endforeach
            </table>
        </div>

        @if(!empty($data['subjects']))
        <div class="card">
            <h2>@term('subject') Performance</h2>
            <table>
                <thead><tr><th>@term('subject')</th><th class="num">Avg %</th><th style="width:35%">Performance</th><th class="num">Highest</th></tr></thead>
                <tbody>
                @foreach($data['subjects'] as $sub)
                    <tr>
                        <td>{{ $sub['subject'] }}</td>
                        <td class="num">{{ $sub['average_pct'] }}%</td>
                        <td><div class="bar"><span style="width: {{ min(100, $sub['average_pct']) }}%"></span></div></td>
                        <td class="num">{{ $sub['highest'] }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        @endif

        @if($data['show_toppers'] && !empty($data['toppers']))
        <div class="card">
            <h2>🏅 Toppers</h2>
            <table>
                <thead><tr><th style="width:12%">Rank</th><th>Student</th><th class="num">%</th><th>Grade</th></tr></thead>
                <tbody>
                @foreach($data['toppers'] as $t)
                    <tr>
                        <td><span class="badge">{{ $t['rank'] }}</span></td>
                        <td>{{ $t['student']['name'] }}</td>
                        <td class="num">{{ $t['percentage'] }}%</td>
                        <td>{{ $t['grade'] }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        @endif

        <a class="back" href="{{ $backUrl }}">← Back to results</a>
    </div>
</body>
</html>
