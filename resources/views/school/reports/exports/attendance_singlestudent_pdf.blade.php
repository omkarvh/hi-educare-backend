<!DOCTYPE html>
<html>
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>Single Student Attendance Report</title>
    <style>
        body { font-family: sans-serif; font-size: 10px; color: #333; }
        .header { text-align: center; margin-bottom: 20px; border-bottom: 2px solid #primary; padding-bottom: 10px; }
        .school-name { font-size: 18px; font-weight: bold; color: #007bff; }
        .report-title { font-size: 14px; margin-top: 5px; text-transform: uppercase; }
        .student-info { margin-bottom: 20px; font-size: 11px; }
        .summary-box { width: 100%; margin-bottom: 20px; }
        .summary-item { display: inline-block; width: 18%; text-align: center; border: 1px solid #ccc; padding: 5px; margin-right: 1%; background: #f9f9f9; }
        .summary-label { display: block; font-weight: bold; margin-bottom: 3px; }
        .summary-value { font-size: 14px; color: #007bff; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #ccc; padding: 6px; text-align: left; }
        th { background-color: #f2f2f2; font-weight: bold; }
        .bg-success { color: #28a745; font-weight: bold; }
        .bg-danger { color: #dc3545; font-weight: bold; }
        .bg-warning { color: #ffc107; font-weight: bold; }
        .bg-info { color: #17a2b8; font-weight: bold; }
    </style>
</head>
<body>
    <div class="header">
        <div class="school-name">{{ auth()->user()->school->name }}</div>
        <div class="report-title">Monthly Attendance Report - {{ $reportData['monthName'] }} {{ $reportData['year'] }}</div>
    </div>

    <div class="student-info">
        <table style="border: none;">
            <tr style="border: none;">
                <td style="border: none; width: 50%;">
                    <strong>Student:</strong> {{ $reportData['student']->first_name }} {{ $reportData['student']->last_name }}<br>
                    <strong>Roll No:</strong> {{ $reportData['student']->roll_no }}
                </td>
                <td style="border: none; width: 50%; text-align: right;">
                    <strong>@term('class'):</strong> {{ $className }} ({{ $sectionName }})
                </td>
            </tr>
        </table>
    </div>

    <div class="summary-box">
        <div class="summary-item"><span class="summary-label">Present</span><span class="summary-value">{{ $reportData['summary']['Present'] }}</span></div>
        <div class="summary-item"><span class="summary-label">Absent</span><span class="summary-value">{{ $reportData['summary']['Absent'] }}</span></div>
        <div class="summary-item"><span class="summary-label">Late</span><span class="summary-value">{{ $reportData['summary']['Late'] }}</span></div>
        <div class="summary-item"><span class="summary-label">Half Day</span><span class="summary-value">{{ $reportData['summary']['Half Day'] }}</span></div>
        <div class="summary-item" style="margin-right: 0;"><span class="summary-label">Holiday</span><span class="summary-value">{{ $reportData['summary']['Holiday'] }}</span></div>
    </div>

    <table>
        <thead>
            <tr>
                <th style="width: 20%;">Date</th>
                <th style="width: 15%;">Status</th>
                <th style="width: 15%;">Punch In</th>
                <th style="width: 15%;">Punch Out</th>
                <th style="width: 15%;">Duration</th>
                <th>Remarks</th>
            </tr>
        </thead>
        <tbody>
            @foreach($reportData['dailyData'] as $data)
                <tr>
                    <td>{{ $data->date->format('d M, Y') }} ({{ $data->date->format('D') }})</td>
                    <td class="{{ $data->status == 'Present' ? 'bg-success' : ($data->status == 'Absent' ? 'bg-danger' : ($data->status == 'Late' ? 'bg-warning' : 'bg-info')) }}">
                        {{ $data->status }}
                    </td>
                    <td>{{ $data->punch_in ? $data->punch_in->format('h:i A') : '-' }}</td>
                    <td>{{ $data->punch_out ? $data->punch_out->format('h:i A') : '-' }}</td>
                    <td>{{ $data->duration ?? '-' }}</td>
                    <td>{{ $data->remarks }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>
