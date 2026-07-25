<!DOCTYPE html>
<html>
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>Attendance Percentage Report</title>
    <style>
        /* Same style as previous PDF views */
        body { font-family: sans-serif; font-size: 12px; }
        .table { width: 100%; border-collapse: collapse; }
        .table th, .table td { border: 1px solid #ddd; padding: 6px; }
        .table th { background-color: #f2f2f2; text-align: left; }
        .text-right { text-align: right; }
        h2, h4 { text-align: center; }
        .school-name { font-size: 22px; font-weight: bold; }
    </style>
</head>
<body>
    <h2 class="school-name">{{ auth()->user()->school->name }}</h2>
    <h4>Student Attendance Percentage Report</h4>
    <p>
        <strong>@term('class'):</strong> {{ $className }} ({{ $sectionName }}) <br>
        <strong>Total Working Days:</strong> {{ $reportData['total_working_days'] }}
    </p>

    <table class="table">
        <thead>
            <tr>
                <th>Roll No</th>
                <th>Student Name</th>
                <th class="text-center">Days Present</th>
                <th class="text-center">Attendance (%)</th>
            </tr>
        </thead>
        <tbody>
            @foreach($reportData['results'] as $item)
            <tr>
                <td>{{ $item->student->roll_no }}</td>
                <td>{{ $item->student->fullName }}</td>
                <td class="text-center">{{ $item->present_days }}</td>
                <td class="text-center">{{ $item->percentage }}%</td>
            </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>
