<!DOCTYPE html>
<html>
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>Student List Report</title>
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
    <h4>Student List Report</h4>
    <p>
        <strong>@term('class'):</strong> {{ $className }} |
        <strong>@term('section'):</strong> {{ $sectionName }} |
        <strong>Category:</strong> {{ $filters['student_category_id'] ? \App\Models\StudentCategory::find($filters['student_category_id'])->name : 'All' }} |
        <strong>Gender:</strong> {{ $filters['gender'] ?? 'All' }}
    </p>

    <table class="table">
        <thead>
            <tr>
                <th>Adm No.</th>
                <th>Student Name</th>
                <th>@term('class') (@term('section'))</th>
                <th>Outcome</th>
                <th>Gender</th>
                <th>Birth Date</th>
                <th>Age</th>
                <th>Father's Phone</th>
            </tr>
        </thead>
        <tbody>
            @foreach($students as $student)
            <tr>
                <td>{{ $student->admission_no }}</td>
                <td>{{ $student->fullName }}</td>
                <td>{{ $student->sessions->first()->schoolClass->name ?? '' }} ({{ $student->sessions->first()->section->name ?? '' }})</td>
                <td>{{ \App\Models\StudentSession::outcomeLabel($student->enrollment_status) }}</td>
                <td>{{ $student->gender }}</td>
                <td>{{ optional($student->date_of_birth)->format('d-M-Y') ?? '—' }}</td>
                <td>{{ $student->date_of_birth ? \Carbon\Carbon::parse($student->date_of_birth)->age : '—' }}</td>
                <td>{{ $student->father_phone }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>
