<!DOCTYPE html>
<html>
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>Daily Student Attendance</title>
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
        <div class="report-title">Daily Attendance Report</div>
        <div class="date-info">
            <strong>@term('class'):</strong> {{ $className }} ({{ $sectionName }}) <br>
            <strong>Date:</strong> {{ \Carbon\Carbon::createFromFormat('m/d/Y', $request->input('date'))->format('d F, Y') }}
        </div>
    </div>
    
    @if($reportData['dailyData']->isNotEmpty())
    <table>
        <thead>
            <tr>
                <th style="width: 10%;">Roll #</th>
                <th style="width: 50%;">Student Name</th>
                <th style="width: 15%;">Status</th>
                <th>Remarks</th>
            </tr>
        </thead>
        <tbody>
            @foreach($reportData['dailyData'] as $data)
            <tr>
                <td>{{ $data->student->roll_no }}</td>
                <td>{{ $data->student->first_name }} {{ $data->student->last_name }}</td>
                <td>{{ $data->status }}</td>
                <td>{{ $data->remarks }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>
    @else
    <p>No attendance data found for the selected criteria.</p>
    @endif
</body>
</html>
