<!DOCTYPE html>
<html>
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>Exam Marks Report</title>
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
    <h4>Exam Marks Report (Tabulation Register)</h4>
    <p>
        <strong>Exam:</strong> {{ $examName }} <br>
        <strong>@term('class'):</strong> {{ $className }} ({{ $sectionName }})
    </p>

    <table class="table">
        <thead>
            <tr>
                <th>Roll</th>
                <th>Student Name</th>
                @foreach($reportData['subjects'] as $subject)
                    <th class="text-center">{{ $subject->name }}</th>
                @endforeach
                <th>Total</th>
                <th>%</th>
                <th>Rank</th>
            </tr>
        </thead>
        <tbody>
            @foreach($reportData['results'] as $result)
            <tr>
                <td>{{ $result->student->roll_no }}</td>
                <td>{{ $result->student->fullName }}</td>
                @foreach($reportData['subjects'] as $subject)
                    <td class="text-center">{{ $result->marks[$subject->id] }}</td>
                @endforeach
                <td class="text-center">{{ $result->total_obtained }}</td>
                <td class="text-center">{{ $result->percentage }}%</td>
                <td class="text-center">{{ $result->rank }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>
