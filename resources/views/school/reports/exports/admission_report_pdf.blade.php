<!DOCTYPE html>
<html>
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>Admission Report</title>
    <style>
        body { font-family: sans-serif; font-size: 12px; }
        .table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        .table th, .table td { border: 1px solid #ddd; padding: 8px; }
        .table th { background-color: #f2f2f2; text-align: left; }
        .text-right { text-align: right; }
        h2, h4 { text-align: center; margin-bottom: 5px; }
        p { text-align: center; color: #555; }
        .school-name { font-size: 22px; font-weight: bold; }
    </style>
</head>
<body>
    <h2 class="school-name">{{ auth()->user()->school->name ?? 'School Report' }}</h2>
    <h4>Admission Report</h4>
    <p>
        <strong>Period:</strong> {{ $filters['start_date'] ?? 'N/A' }} to {{ $filters['end_date'] ?? 'N/A' }} |
        <strong>@term('class'):</strong> {{ $className }} |
        <strong>@term('section'):</strong> {{ $sectionName }} |
        <strong>Gender:</strong> {{ $filters['gender'] ?? 'All' }}
    </p>

    <table class="table">
        <thead>
            <tr>
                <th>Adm Date</th>
                <th>Adm No.</th>
                <th>Student Name</th>
                <th>@term('class') (@term('section'))</th>
                <th>Gender</th>
                <th>Category</th>
                <th>Guardian Phone</th>
            </tr>
        </thead>
        <tbody>
            @forelse($students as $student)
            <tr>
                <td>{{ $student->admission_date ? $student->admission_date->format('d M, Y') : 'N/A' }}</td>
                <td>{{ $student->admission_no }}</td>
                <td>{{ $student->first_name }} {{ $student->last_name }}</td>
                <td>{{ $student->sessions->first()?->schoolClass?->name ?? 'N/A' }} ({{ $student->sessions->first()?->section?->name ?? 'N/A' }})</td>
                <td>{{ $student->gender }}</td>
                <td>{{ $student->studentCategory->name ?? 'N/A' }}</td>
                <td>{{ $student->guardian_phone ?? $student->father_phone ?? 'N/A' }}</td>
            </tr>
            @empty
            <tr>
                <td colspan="7" style="text-align: center;">No admissions found for the selected criteria.</td>
            </tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
