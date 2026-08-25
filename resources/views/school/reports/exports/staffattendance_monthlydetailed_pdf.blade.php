<!DOCTYPE html><html><head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/><title>Monthly Detailed Staff Attendance</title>
    <style>
        body{font-family:sans-serif;font-size:9px;color:#222}
        .header{text-align:center;margin-bottom:12px}
        .school-name{font-size:16px;font-weight:bold}
        .report-title{font-size:13px}
        .staff-block{margin-bottom:14px;page-break-inside:avoid}
        .staff-head{background:#f2f2f2;padding:5px 8px;border:1px solid #ccc;font-weight:bold}
        .staff-head .sum{float:right;font-weight:normal}
        table{width:100%;border-collapse:collapse}
        th,td{border:1px solid #ccc;padding:3px 5px;text-align:left}
        th{background:#fafafa}
        .wknd{background:#fbfbfb;color:#888}
    </style>
</head><body>
<div class="header">
    <div class="school-name">{{ auth()->user()->school->name }}</div>
    <div class="report-title">Monthly Detailed Staff Attendance</div>
    <div><strong>Department:</strong> {{ $departmentName }} &nbsp; <strong>Month:</strong> {{ $reportData['monthName'] }} {{ $reportData['year'] }}</div>
</div>

@forelse($reportData['detailedData'] as $row)
    <div class="staff-block">
        <div class="staff-head">
            {{ $row->staff->user->name ?? '—' }} · {{ $row->staff->staff_id_card }} · {{ $row->staff->department }}
            <span class="sum">P {{ $row->summary['P'] }} · A {{ $row->summary['A'] }} · L {{ $row->summary['L'] }} · H {{ $row->summary['H'] }} · Worked {{ $row->worked_total }}</span>
        </div>
        <table>
            <thead><tr>
                <th>Date</th><th>Day</th><th>Status</th><th>In</th><th>Out</th><th>Worked</th><th>Source</th><th>Location</th>
            </tr></thead>
            <tbody>
                @foreach($row->days as $d)
                    <tr @if($d->is_weekend) class="wknd" @endif>
                        <td>{{ $d->date }}</td>
                        <td>{{ $d->weekday }}</td>
                        <td>{{ $d->has_record ? $d->status : '—' }}{{ $d->overridden ? ' (edited)' : '' }}</td>
                        <td>{{ $d->in ?? '—' }}</td>
                        <td>{{ $d->out ?? '—' }}</td>
                        <td>{{ $d->worked ?? '—' }}</td>
                        <td>{{ $d->source }}{{ $d->mocked ? ' [FAKE]' : '' }}</td>
                        <td>{{ $d->location_status ?: '—' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@empty
    <p>No data found.</p>
@endforelse
</body></html>
