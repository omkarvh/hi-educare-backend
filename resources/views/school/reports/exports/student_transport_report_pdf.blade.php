<!DOCTYPE html>
<html>
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>Student Transport Report</title>
    <style>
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
    <h2 class="school-name">{{ auth()->user()->school->name ?? 'School Report' }}</h2>
    <h4>Student Transport List</h4>
    <p><strong>Route Name:</strong> {{ $reportData['routeName'] ?? 'All Routes' }}</p>
    <table class="table">
        <thead>
            <tr>
                <th>Adm No.</th>
                <th>Student Name</th>
                <th>@term('class') (@term('section'))</th>
                <th>Father Name</th>
                <th>Route</th>
                <th>Stop Name</th>
                <th>Contact No</th>
            </tr>
        </thead>
        <tbody>
            @forelse($reportData['assignments'] as $item)
                @php $student = $item->student; @endphp
                @if($student)
                <tr>
                    <td>{{ $student->admission_no }}</td>
                    <td>{{ $student->first_name }} {{ $student->last_name }}</td>
                    <td>{{ $student->sessions->first()?->schoolClass?->name ?? '' }} ({{ $student->sessions->first()?->section?->name ?? '' }})</td>
                    <td>{{ $student->father_name ?? 'N/A' }}</td>
                    <td>{{ $item->route->name ?? 'N/A' }}</td>
                    <td>{{ $item->routeStop->name ?? 'N/A' }}</td>
                    <td>{{ $student->father_phone ?? $student->guardian_phone ?? $student->student_phone ?? 'N/A' }}</td>
                </tr>
                @endif
            @empty
                <tr><td colspan="7" style="text-align: center;">No students found matching your criteria.</td></tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
