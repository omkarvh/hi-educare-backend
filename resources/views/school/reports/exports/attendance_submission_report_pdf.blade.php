<!DOCTYPE html>
<html>
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>Attendance Submission Report</title>
    <style>
        body { font-family: sans-serif; font-size: 12px; }
        .table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        .table th, .table td { border: 1px solid #000; padding: 6px; text-align: left; }
        .table th { background-color: #e9ecef; }
        h2, h4 { text-align: center; margin-bottom: 5px; }
        .school-name { font-size: 20px; font-weight: bold; }
        .summary { margin-bottom: 15px; }
    </style>
</head>
<body>
    <h2 class="school-name">{{ auth()->user()->school->name ?? 'School Report' }}</h2>
    <h4>Attendance Submission Report</h4>
    <p style="text-align: center;"><strong>Date:</strong> {{ $reportData['date'] }}</p>

    @php
        $total = count($reportData['submissions']);
        $submitted = $reportData['submissions']->where('status', 'Submitted')->count();
        $pending = $reportData['submissions']->where('status', 'Pending')->count();
        $percentage = $total > 0 ? round(($submitted / $total) * 100) : 0;
    @endphp

    <div class="summary">
        <strong>Total @terms('class'):</strong> {{ $total }} | 
        <strong>Submitted:</strong> {{ $submitted }} | 
        <strong>Pending:</strong> {{ $pending }} | 
        <strong>Completion:</strong> {{ $percentage }}%
    </div>

    <table class="table">
        <thead>
            <tr>
                <th style="width: 10%;">#</th>
                <th style="width: 30%;">@term('class') (@term('section'))</th>
                <th style="width: 40%;">@term('class') Teacher</th>
                <th style="width: 20%;">Status</th>
            </tr>
        </thead>
        <tbody>
            @foreach($reportData['submissions'] as $item)
                <tr>
                    <td>{{ $loop->iteration }}.</td>
                    <td><strong>{{ $item->class_name }}</strong> ({{ $item->section_name }})</td>
                    <td>{{ $item->teacher_name }}</td>
                    <td style="color: {{ $item->status == 'Submitted' ? 'green' : 'red' }}; font-weight: bold;">
                        {{ $item->status }}
                    </td>
                </tr>
            @endforeach
            @if(count($reportData['submissions']) == 0)
                <tr>
                    <td colspan="4" style="text-align: center;">No sections found.</td>
                </tr>
            @endif
        </tbody>
    </table>
</body>
</html>
