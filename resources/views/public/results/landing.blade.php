@php
    $lookupAction = $slug ? route('public.results.lookup.slug', $slug) : route('public.results.lookup');
    $summaryUrl = fn($examId) => $slug ? route('public.results.summary.slug', [$slug, $examId]) : route('public.results.summary', $examId);
    $logo = $school->logo ? \App\Support\Media::url($school->logo) : null;
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex">
    <title>Results — {{ $school->name }}</title>
    <style>
        :root { --brand:{{ $brand ?? '#1a5c1a' }}; --brand2:color-mix(in srgb, {{ $brand ?? '#1a5c1a' }} 72%, #000); }
        * { box-sizing: border-box; }
        body { font-family: 'Segoe UI', Arial, sans-serif; margin:0; background:#eef2f4; color:#1e293b; }
        .topbar { background:linear-gradient(135deg,var(--brand),var(--brand2)); color:#fff; padding:34px 16px 64px; text-align:center; }
        .topbar img { height:64px; border-radius:8px; background:#fff; padding:4px; }
        .topbar h1 { margin:12px 0 2px; font-size:1.6rem; letter-spacing:.3px; }
        .topbar p { margin:0; opacity:.9; font-size:.95rem; }
        .wrap { max-width:680px; margin:-40px auto 48px; padding:0 16px; }
        .card { background:#fff; border-radius:14px; box-shadow:0 8px 30px rgba(0,0,0,.08); padding:26px; margin-bottom:20px; }
        .card h2 { margin:0 0 16px; font-size:1.2rem; color:var(--brand); }
        label { display:block; font-weight:600; margin:12px 0 5px; font-size:.9rem; }
        select, input { width:100%; padding:11px 13px; border:1px solid #cbd5e1; border-radius:9px; font-size:1rem; }
        select:focus, input:focus { outline:none; border-color:var(--brand); box-shadow:0 0 0 3px color-mix(in srgb, var(--brand) 18%, transparent); }
        .btn { display:block; width:100%; margin-top:18px; background:var(--brand); color:#fff; border:none; padding:13px; border-radius:9px; font-size:1.05rem; font-weight:600; cursor:pointer; }
        .btn:hover { background:var(--brand2); }
        .alert { padding:12px 14px; border-radius:9px; margin-bottom:16px; font-size:.92rem; }
        .alert-danger { background:#fef2f2; color:#b91c1c; border:1px solid #fecaca; }
        .muted { color:#64748b; font-size:.85rem; margin-top:14px; text-align:center; }
        .stat-list { list-style:none; padding:0; margin:0; }
        .stat-list li { display:flex; justify-content:space-between; align-items:center; padding:11px 0; border-bottom:1px solid #eef2f4; }
        .stat-list li:last-child { border-bottom:none; }
        .stat-list a { color:var(--brand); text-decoration:none; font-weight:600; font-size:.88rem; }
        .empty { text-align:center; color:#94a3b8; padding:30px 18px; }
        .empty .ic { font-size:2.4rem; opacity:.35; margin-bottom:10px; }
    </style>
</head>
<body>
    <div class="topbar">
        @if($logo)<img src="{{ $logo }}" alt="logo">@endif
        <h1>{{ $school->name }}</h1>
        <p>Examination Results Portal</p>
    </div>

    <div class="wrap">
        <div class="card">
            <h2>Check Your Result</h2>
            @if(session('lookup_error'))
                <div class="alert alert-danger">{{ session('lookup_error') }}</div>
            @endif

            @if($exams->isEmpty())
                <div class="empty"><div class="ic">📋</div>No results have been published yet. Please check back later.</div>
            @else
                <form method="POST" action="{{ $lookupAction }}">
                    @csrf
                    <label for="exam_id">Examination</label>
                    <select name="exam_id" id="exam_id" required>
                        <option value="">Select examination</option>
                        @foreach($exams as $exam)
                            <option value="{{ $exam->id }}" {{ old('exam_id') == $exam->id ? 'selected' : '' }}>{{ $exam->name }}</option>
                        @endforeach
                    </select>

                    <label for="admission_no">Admission Number</label>
                    <input type="text" name="admission_no" id="admission_no" value="{{ old('admission_no') }}" placeholder="e.g. ADM-00123" required>

                    <label for="dob">Date of Birth</label>
                    <input type="date" name="dob" id="dob" value="{{ old('dob') }}" required>

                    <button type="submit" class="btn">View Result</button>
                </form>
                <p class="muted">Enter your admission number and date of birth exactly as recorded by the school.</p>
            @endif
        </div>

        @if($exams->isNotEmpty())
        <div class="card">
            <h2>Result Statistics</h2>
            <ul class="stat-list">
                @foreach($exams as $exam)
                    <li>
                        <span>{{ $exam->name }}</span>
                        <a href="{{ $summaryUrl($exam->id) }}">View statistics →</a>
                    </li>
                @endforeach
            </ul>
        </div>
        @endif
    </div>
</body>
</html>
