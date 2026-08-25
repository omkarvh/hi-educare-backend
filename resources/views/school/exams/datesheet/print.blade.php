{{--
    The datesheet as a document: A4 portrait, school letterhead, one grid per
    class. This is what gets rendered to PDF at publish time and what a parent
    downloads, so it must stay self-contained — embedded CSS only, no CDN and no
    web fonts, because Browsershot renders it offline and DomPDF (the fallback)
    supports very little CSS.

    Keep the markup table-driven for the same reason: DomPDF has no flexbox/grid.
--}}
@php
    // Accent from the school's branding when it is a valid hex, otherwise a
    // neutral ink. Never trust the stored value — a bad string here would end up
    // inside a style attribute.
    $accent = collect([data_get($school?->branding, 'colors.primary'), data_get($school?->branding, 'primary')])
        ->first(fn ($c) => is_string($c) && preg_match('/^#[0-9A-Fa-f]{6}$/', $c)) ?? '#1f3c88';
    $logo = $school?->logo ? \App\Support\Media::url($school->logo) : null;
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Datesheet - {{ $exam->name }}</title>
    <style>
        @page { size: A4 portrait; margin: 14mm 12mm; }
        body { font-family: DejaVu Sans, Arial, sans-serif; color: #1a1a1a; margin: 0; font-size: 12px; }
        .sheet { width: 100%; }
        .letterhead { width: 100%; border-bottom: 3px solid {{ $accent }}; padding-bottom: 8px; margin-bottom: 14px; }
        .letterhead td { vertical-align: middle; }
        .logo { width: 74px; height: auto; }
        .school-name { font-size: 21px; font-weight: bold; text-transform: uppercase; margin: 0; color: {{ $accent }}; }
        .school-meta { font-size: 11px; color: #444; margin: 3px 0 0 0; }
        .doc-title { text-align: center; font-size: 15px; font-weight: bold; text-transform: uppercase; letter-spacing: 1px; margin: 0 0 4px 0; }
        .doc-sub { text-align: center; font-size: 11px; color: #555; margin: 0 0 14px 0; }
        .class-block { margin-bottom: 20px; page-break-inside: avoid; }
        .class-head { background: {{ $accent }}; color: #fff; font-size: 13px; font-weight: bold; padding: 6px 10px; }
        table.grid { width: 100%; border-collapse: collapse; }
        table.grid th, table.grid td { border: 1px solid #bbb; padding: 6px 8px; text-align: left; }
        table.grid th { background: #f1f3f7; font-size: 11px; text-transform: uppercase; letter-spacing: .3px; }
        table.grid td.day { color: #555; white-space: nowrap; }
        .muted { color: #888; }
        .notes { border: 1px solid #ddd; border-left: 4px solid {{ $accent }}; padding: 8px 10px; margin-top: 6px; font-size: 11px; }
        .foot { margin-top: 22px; font-size: 10px; color: #666; }
        .foot td { vertical-align: bottom; }
        .sign { border-top: 1px solid #666; padding-top: 4px; width: 170px; text-align: center; }
        .revised { display: inline-block; border: 1px solid #b00; color: #b00; font-size: 10px; padding: 1px 6px; margin-left: 6px; }
        @media print { .no-print { display: none; } }
    </style>
</head>
<body>
<div class="no-print" style="text-align:center;margin-bottom:12px;">
    <button onclick="window.print()" style="padding:8px 18px;font-size:14px;cursor:pointer;">Print</button>
</div>

<div class="sheet">
    <table class="letterhead">
        <tr>
            @if($logo)
                <td style="width:80px;"><img src="{{ $logo }}" class="logo" alt=""></td>
            @endif
            <td>
                <p class="school-name">{{ $school->name ?? '' }}</p>
                <p class="school-meta">
                    {{ $school->address ?? '' }}
                    @if($school?->phone) · {{ $school->phone }} @endif
                    @if($school?->email) · {{ $school->email }} @endif
                </p>
                @if($school?->affiliated_by)
                    <p class="school-meta">{{ $school->affiliated_by }}</p>
                @endif
            </td>
        </tr>
    </table>

    <p class="doc-title">
        Datesheet — {{ $exam->name }}
        @if(($publication->revision ?? 1) > 1)
            <span class="revised">REVISED · R{{ $publication->revision }}</span>
        @endif
    </p>
    <p class="doc-sub">
        {{ optional($exam->start_date)->format('d M, Y') }} to {{ optional($exam->end_date)->format('d M, Y') }}
        @if($publication?->published_at)
            · Published {{ $publication->published_at->format('d M, Y') }}
        @endif
    </p>

    @forelse($grids as $grid)
        <div class="class-block">
            <div class="class-head">{{ $grid['class']->name }}</div>
            <table class="grid">
                <thead>
                    <tr>
                        <th style="width:16%;">Date</th>
                        <th style="width:12%;">Day</th>
                        <th>@term('subject')</th>
                        <th style="width:22%;">Time</th>
                        <th style="width:14%;">Room</th>
                    </tr>
                </thead>
                <tbody>
                @foreach($grid['rows'] as $row)
                    <tr>
                        <td>{{ $row->exam_date ? $row->exam_date->format('d M, Y') : '—' }}</td>
                        <td class="day">{{ $row->exam_date ? $row->exam_date->format('D') : '—' }}</td>
                        <td>
                            {{ $row->subject->name ?? '—' }}
                            @if($row->subject?->subject_code)
                                <span class="muted">({{ $row->subject->subject_code }})</span>
                            @endif
                        </td>
                        <td>
                            @if($row->start_time)
                                {{ \Carbon\Carbon::parse($row->start_time)->format('h:i A') }}
                                @if($row->end_time) – {{ \Carbon\Carbon::parse($row->end_time)->format('h:i A') }} @endif
                            @else
                                <span class="muted">—</span>
                            @endif
                        </td>
                        <td>{{ $row->room_number ?: '—' }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    @empty
        <p class="muted">Nothing has been scheduled for this exam yet.</p>
    @endforelse

    @if($notes)
        <div class="notes"><strong>Note:</strong> {{ $notes }}</div>
    @endif

    <table class="foot" width="100%">
        <tr>
            <td>Generated on {{ now()->format('d M, Y') }}</td>
            <td align="right"><div class="sign">{{ $school?->principal_name ?: 'Principal' }}</div></td>
        </tr>
    </table>
</div>
</body>
</html>
