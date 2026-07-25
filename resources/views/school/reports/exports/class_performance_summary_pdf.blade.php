<!DOCTYPE html>
<html>
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>@term('class') Performance Summary</title>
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
    <h4>@term('class') Performance Summary</h4>
    <p>
        <strong>Exam:</strong> {{ $examName }} <br>
        <strong>@term('class'):</strong> {{ $className }} ({{ $sectionName }})
    </p>

    <table class="table">
        <thead>
            <tr>
                <th>@term('subject')</th>
                <th class="text-center">Appeared</th>
                <th class="text-center">Passed</th>
                <th class="text-center">Failed</th>
                <th class="text-center">Pass %</th>
                <th class="text-center">Avg. Score %</th>
            </tr>
        </thead>
        <tbody>
            @foreach($reportData as $summary)
            <tr>
                <td>{{ $summary->subject_name }}</td>
                <td class="text-center">{{ $summary->students_appeared }}</td>
                <td class="text-center">{{ $summary->students_passed }}</td>
                <td class="text-center">{{ $summary->students_failed }}</td>
                <td class="text-center">{{ $summary->pass_percentage }}%</td>
                <td class="text-center">{{ $summary->average_score }}%</td>
            </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>
