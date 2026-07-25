<!DOCTYPE html>
<html>
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>Punch In/Out Attendance Log</title>
    <style>
        body { font-family: sans-serif; font-size: 10px; }
        .header { text-align: center; margin-bottom: 20px; }
        .school-name { font-size: 18px; font-weight: bold; }
        .report-title { font-size: 16px; margin-top: 5px; }
        .date-info { font-size: 12px; margin-top: 10px; }
        table { width: 100%; border-collapse: collapse; margin-top: 15px; }
        th, td { border: 1px solid #ccc; padding: 6px; text-align: left; }
        th { background-color: #f2f2f2; font-weight: bold; }
        .badge { padding: 2px 5px; border-radius: 3px; font-size: 9px; color: #fff; }
        .badge-success { background-color: #28a745; }
        .badge-danger { background-color: #dc3545; }
        .badge-warning { background-color: #ffc107; color: #212529; }
        .badge-info { background-color: #17a2b8; }
        .badge-primary { background-color: #007bff; }
        .badge-secondary { background-color: #6c757d; }
    </style>
</head>
<body>
    <div class="header">
        <div class="school-name">{{ auth()->user()->school->name }}</div>
        <div class="report-title">Student Punch In/Out Log</div>
        <div class="date-info">
            <strong>@term('class'):</strong> {{ $className }} ({{ $sectionName }}) <br>
            <strong>Date:</strong> {{ \Carbon\Carbon::createFromFormat('m/d/Y', $request->input('date'))->format('d F, Y') }}
        </div>
    </div>
    
    @if($reportData['logData']->isNotEmpty())
    <table>
        <thead>
            <tr>
                <th style="width: 8%;">Roll #</th>
                <th style="width: 25%;">Student Name</th>
                <th style="width: 12%;">Type</th>
                <th style="width: 12%;">Status</th>
                <th style="width: 12%;">Punch In</th>
                <th style="width: 12%;">Punch Out</th>
                <th style="width: 10%;">Duration</th>
            </tr>
        </thead>
        <tbody>
            @foreach($reportData['logData'] as $data)
            <tr>
                <td>{{ $data->student->roll_no }}</td>
                <td>{{ $data->student->first_name }} {{ $data->student->last_name }}</td>
                <td>{{ strtoupper($data->method) }}</td>
                <td>{{ $data->status }}</td>
                <td>{{ $data->punch_in ? $data->punch_in->format('h:i A') : '-' }}</td>
                <td>{{ $data->punch_out ? $data->punch_out->format('h:i A') : '-' }}</td>
                <td>{{ $data->duration ?? '-' }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>
    @else
    <p>No attendance data found for the selected criteria.</p>
    @endif
</body>
</html>
