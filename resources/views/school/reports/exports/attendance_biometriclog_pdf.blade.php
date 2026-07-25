<!DOCTYPE html>
<html>
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>Biometric Attendance Log</title>
    <style>
        body { font-family: sans-serif; font-size: 10px; }
        .header { text-align: center; margin-bottom: 20px; }
        .school-name { font-size: 18px; font-weight: bold; }
        .report-title { font-size: 16px; }
        .date-info { font-size: 12px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #ccc; padding: 6px; text-align: left; }
        th { background-color: #f2f2f2; font-weight: bold; }
    </style>
</head>
<body>
    <div class="header">
        <div class="school-name">{{ auth()->user()->school->name }}</div>
        <div class="report-title">Biometric Attendance Log</div>
        <div class="date-info">
            <strong>@term('class'):</strong> {{ $className }} ({{ $sectionName }}) <br>
            <strong>Date Range:</strong> {{ $request->input('date_range') }}
        </div>
    </div>
    
    @if($reportData['logData']->isNotEmpty())
    <table>
        <thead>
            <tr>
                <th style="width: 10%;">#</th>
                <th style="width: 40%;">Student Name</th>
                <th style="width: 20%;">Admission No</th>
                <th style="width: 20%;">Date</th>
                <th style="width: 10%;">Status</th>
            </tr>
        </thead>
        <tbody>
            @foreach($reportData['logData'] as $index => $attendance)
            <tr>
                <td>{{ $index + 1 }}</td>
                <td>{{ $attendance->student->first_name }} {{ $attendance->student->last_name }}</td>
                <td>{{ $attendance->student->admission_no }}</td>
                <td>{{ $attendance->attendance_date->format('d M, Y') }}</td>
                <td>{{ $attendance->status }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>
    @else
    <p>No biometric attendance logs found for the selected criteria.</p>
    @endif
</body>
</html>
