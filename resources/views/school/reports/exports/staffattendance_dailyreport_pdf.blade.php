<!DOCTYPE html><html><head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/><title>Daily Staff Attendance</title><style>
    body{font-family:sans-serif;font-size:10px}.header{text-align:center;margin-bottom:20px}.school-name{font-size:18px;font-weight:bold}.report-title{font-size:16px}.date-info{font-size:12px}table{width:100%;border-collapse:collapse}th,td{border:1px solid #ccc;padding:6px;text-align:left}th{background-color:#f2f2f2;font-weight:bold}
</style></head><body>
<div class="header">
    <div class="school-name">{{ auth()->user()->school->name }}</div>
    <div class="report-title">Daily Staff Attendance Report</div>
    <div class="date-info">
        <strong>Department:</strong> {{ $departmentName }}<br>
        <strong>Date:</strong> {{ \Carbon\Carbon::createFromFormat('m/d/Y', $request->input('date'))->format('d F, Y') }}
    </div>
</div>
@if($reportData['dailyData']->isNotEmpty())
<table>
    <thead><tr>
        <th>Staff ID</th><th>Staff Name</th><th>Dept</th><th>Status</th>
        <th>In</th><th>Out</th><th>Worked</th><th>Source</th><th>Remarks</th>
    </tr></thead>
    <tbody>
        @foreach($reportData['dailyData'] as $data)
        <tr>
            <td>{{$data->staff->staff_id_card}}</td>
            <td>{{$data->staff->user->name ?? '—'}}</td>
            <td>{{$data->staff->department}}</td>
            <td>{{$data->status}}{{ ($data->record && $data->record->is_overridden) ? ' (edited)' : '' }}</td>
            <td>{{$data->in ?? '—'}}</td>
            <td>{{$data->out ?? '—'}}</td>
            <td>{{$data->worked ?? '—'}}</td>
            <td>{{$data->source}}{{ $data->mocked ? ' [FAKE GPS]' : '' }}</td>
            <td>{{$data->remarks}}</td>
        </tr>
        @endforeach
    </tbody>
</table>
@else<p>No data found.</p>@endif</body></html>
