@php
    $primary = $brand['primary'] ?? '#1A365D';
    $accent  = $brand['accent'] ?? '#F37021';
    $qrSvg = preg_replace(
        '/<\?xml.*?\?>\s*/',
        '',
        (string) \SimpleSoftwareIO\QrCode\Facades\QrCode::format('svg')->size(120)->margin(0)->generate($worker->verify_token)
    );
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Badge {{ $worker->worker_code }}</title>
    <style>
        :root { --primary: {{ $primary }}; --accent: {{ $accent }}; --line: #d9dee5; --muted: #6b7480; }
        * { box-sizing: border-box; }
        body {
            font-family: "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            margin: 0; background: #e9edf1; color: #14181f;
            -webkit-print-color-adjust: exact; print-color-adjust: exact;
        }
        @page { size: A6 landscape; margin: 6mm; }

        .toolbar { text-align: center; padding: 14px; }
        .toolbar button {
            font: inherit; font-weight: 600; cursor: pointer; border: 0;
            background: var(--primary); color: #fff; padding: 8px 18px; border-radius: 6px;
        }

        .badge-card {
            width: 128mm; margin: 0 auto 16px; background: #fff;
            border: 1px solid var(--line); border-radius: 8px; overflow: hidden;
            box-shadow: 0 4px 18px rgba(20,24,31,.14);
        }
        .strip { height: 6px; background: linear-gradient(90deg, var(--primary), var(--accent)); }

        .head { display: flex; align-items: center; gap: 10px; padding: 8px 12px 6px; border-bottom: 1px solid var(--line); }
        .head .crest { width: 34px; height: 34px; flex: 0 0 34px; border-radius: 50%; border: 1.5px solid var(--primary); overflow: hidden; display: flex; align-items: center; justify-content: center; }
        .head .crest img { width: 100%; height: 100%; object-fit: contain; padding: 2px; }
        .head .crest span { font-size: 12px; font-weight: 800; color: var(--primary); }
        .head h1 { margin: 0; font-size: 13px; color: var(--primary); line-height: 1.2; }
        .head .kind { margin-left: auto; font-size: 9px; letter-spacing: 1.6px; text-transform: uppercase; color: #fff; background: var(--accent); padding: 3px 9px; border-radius: 999px; }

        .body { display: flex; gap: 11px; padding: 10px 12px; }
        .portrait { width: 27mm; height: 33mm; flex: 0 0 27mm; border: 1px solid var(--line); border-radius: 4px; overflow: hidden; background: #f6f8fa; display: flex; align-items: center; justify-content: center; color: #a7b0ba; font-size: 9px; }
        .portrait img { width: 100%; height: 100%; object-fit: cover; }
        .who { flex: 1; min-width: 0; }
        .who .name { font-size: 16px; font-weight: 700; line-height: 1.2; }
        .who .cat { color: var(--muted); font-size: 10.5px; margin-top: 1px; }
        .rows { margin-top: 7px; font-size: 10px; line-height: 1.6; }
        .rows b { display: inline-block; width: 56px; color: var(--muted); font-weight: 600; }
        .qr { width: 26mm; flex: 0 0 26mm; text-align: center; }
        .qr svg { width: 100%; height: auto; }
        .qr .code { font-family: Consolas, Menlo, monospace; font-size: 9px; margin-top: 3px; font-weight: 700; }

        .foot { display: flex; justify-content: space-between; align-items: center; gap: 8px; padding: 5px 12px; border-top: 1px solid var(--line); font-size: 8.5px; color: var(--muted); }
        .flag { color: #9a6a00; font-weight: 700; }

        @media print {
            body { background: #fff; }
            .toolbar { display: none; }
            .badge-card { width: auto; margin: 0; box-shadow: none; border: 1px solid #999; }
        }
    </style>
</head>
<body>

<div class="toolbar"><button onclick="window.print()">Print badge</button></div>

<div class="badge-card">
    <div class="strip"></div>

    <div class="head">
        <div class="crest">
            @if($school?->logo)
                <img src="{{ \App\Support\Media::url($school->logo) }}" alt="">
            @else
                <span>{{ strtoupper(mb_substr($school?->short_name ?: ($school?->name ?? 'S'), 0, 2)) }}</span>
            @endif
        </div>
        <h1>{{ $school?->name ?? 'School' }}</h1>
        <span class="kind">{{ $worker->isSingleDay() ? 'Day Worker' : 'Contract Worker' }}</span>
    </div>

    <div class="body">
        <div class="portrait">
            @if($worker->photo)
                <img src="{{ \App\Support\Media::url($worker->photo) }}" alt="">
            @else
                Photo
            @endif
        </div>

        <div class="who">
            <div class="name">{{ $worker->name }}</div>
            <div class="cat">{{ $worker->categoryLabel() }}{{ $worker->agency_name ? ' · ' . $worker->agency_name : '' }}</div>
            <div class="rows">
                <b>Valid</b>
                {{ $worker->isSingleDay()
                    ? $worker->valid_from->format('d M Y') . ' only'
                    : $worker->valid_from->format('d M Y') . ' – ' . $worker->valid_to->format('d M Y') }}<br>
                @if($worker->phone)<b>Mobile</b> {{ $worker->phone }}<br>@endif
                @if($worker->agency_contact)<b>Agency</b> {{ $worker->agency_contact }}@endif
            </div>
        </div>

        <div class="qr">
            {!! $qrSvg !!}
            <div class="code">{{ $worker->worker_code }}</div>
        </div>
    </div>

    <div class="foot">
        <span>Property of {{ $school?->short_name ?: ($school?->name ?? 'the school') }}. Wear visibly on campus. Return on your last day.</span>
        @unless($worker->police_verified)
            <span class="flag">Police check pending</span>
        @endunless
    </div>
</div>

<script>window.onload = function () { window.print(); };</script>

</body>
</html>
