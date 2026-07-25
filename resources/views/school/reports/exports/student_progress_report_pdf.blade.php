<!DOCTYPE html>
<html>
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>Student Progress Report</title>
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
    <h4>Student Progress Report</h4>
    <p>
        <strong>Student:</strong> {{ $reportData['student']->fullName }}<br>
        <strong>Admission No:</strong> {{ $reportData['student']->admission_no }}<br>
        <strong>Session:</strong> {{ $reportData['session']->name }}
    </p>

    <table class="table">
        <thead>
            <tr>
                <th>Exam Name</th>
                <th class="text-right">Marks Obtained</th>
                <th class="text-right">Maximum Marks</th>
                <th class="text-right">Percentage</th>
            </tr>
        </thead>
        <tbody>
            @foreach($reportData['progress'] as $item)
            <tr>
                <td>{{ $item->exam_name }}</td>
                <td class="text-right">{{ $item->total_obtained }}</td>
                <td class="text-right">{{ $item->total_max }}</td>
                <td class="text-right font-weight-bold">{{ $item->percentage }}%</td>
            </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>
