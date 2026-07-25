<!DOCTYPE html><html><head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/><title>Staff Attendance Register</title><style>
    body{font-family:sans-serif;font-size:8px}.header{text-align:center;margin-bottom:20px}.school-name{font-size:16px;font-weight:bold}.report-title{font-size:14px}table{width:100%;border-collapse:collapse}th,td{border:1px solid #ccc;padding:4px;text-align:center}th{background-color:#f2f2f2;font-weight:bold}.staff-name{text-align:left}.summary{font-weight:bold}
</style></head><body>
<div class="header">
    <div class="school-name">{{ auth()->user()->school->name }}</div>
    <div class="report-title">Staff Attendance Register</div>
    <div><strong>Department:</strong> {{ $departmentName }}</div>
    <div><strong>Month:</strong> {{ $monthName }}, {{ $year }}</div>
</div>
@if($reportData['attendanceData']->isNotEmpty())
<table>
    <thead><tr><th>ID</th><th class="staff-name">Staff Name</th>@foreach($reportData['dateHeaders'] as $date)<th>{{$date->format('d')}}</th>@endforeach<th class="summary">P</th><th class="summary">A</th><th class="summary">L</th><th class="summary">H</th></tr></thead>
    <tbody>
        @foreach($reportData['attendanceData'] as $data)
        <tr><td>{{$data->staff->staff_id_card}}</td><td class="staff-name">{{$data->staff->user->name}}</td>@foreach($data->daily_records as $status)<td>{{$status}}</td>@endforeach<td class="summary">{{$data->summary['P']}}</td><td class="summary">{{$data->summary['A']}}</td><td class="summary">{{$data->summary['L']}}</td><td class="summary">{{$data->summary['H']}}</td></tr>
        @endforeach
    </tbody>
</table>
@else<p>No data found.</p>@endif</body></html>
