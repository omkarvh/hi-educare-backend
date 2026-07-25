<!DOCTYPE html>
<html>
<head>
    <title>Student Attendance Report</title>
    <style>
        body { font-family: sans-serif; font-size: 8px; }
        .header { text-align: center; margin-bottom: 20px; }
        .school-name { font-size: 16px; font-weight: bold; }
        .report-title { font-size: 14px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #ccc; padding: 4px; text-align: center; }
        th { background-color: #f2f2f2; font-weight: bold; }
        .student-name { text-align: left; }
        .summary { font-weight: bold; }
    </style>
</head>
<body>
    <div class="header">
        <div class="school-name">{{ auth()->user()->school->name }}</div>
        <div class="report-title">Student Attendance Register</div>
        @if($attendanceData->isNotEmpty())
            <div><strong>@term('class'):</strong> {{ $attendanceData->first()->student->sessions->first()->class->name }} ({{ $attendanceData->first()->student->sessions->first()->section->name }})</div>
        @endif
        <div><strong>Month:</strong> {{ $monthName }}, {{ $year }}</div>
    </div>
    
    @if($attendanceData->isNotEmpty())
    <table>
        <thead>
            <tr>
                <th>Roll</th>
                <th class="student-name">Student Name</th>
                @foreach($dateHeaders as $date)
                    <th>{{ $date->format('d') }}</th>
                @endforeach
                <th class="summary">P</th>
                <th class="summary">A</th>
                <th class="summary">L</th>
                <th class="summary">H</th>
            </tr>
        </thead>
        <tbody>
            @foreach($attendanceData as $data)
            <tr>
                <td>{{ $data->student->roll_no }}</td>
                <td class="student-name">{{ $data->student->first_name }} {{ $data->student->last_name }}</td>
                @foreach($data->daily_records as $status)
                    <td>{{ $status }}</td>
                @endforeach
                <td class="summary">{{ $data->summary['P'] }}</td>
                <td class="summary">{{ $data->summary['A'] }}</td>
                <td class="summary">{{ $data->summary['L'] }}</td>
                <td class="summary">{{ $data->summary['H'] }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>
    @else
    <p>No attendance data found for the selected criteria.</p>
    @endif
</body>
</html>