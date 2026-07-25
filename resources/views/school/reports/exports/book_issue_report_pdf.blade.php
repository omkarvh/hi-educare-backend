<!DOCTYPE html>
<html>
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>Book Issue Report</title>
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
    <h2 class="school-name">{{ auth()->user()->school->name }}</h2>
    <h4>Library Book Issue Report</h4>
    <p><strong>Status:</strong> {{ ucfirst($status) }} Issued Books</p>
    <table class="table">
        <thead>
            <tr>
                <th>Book Title</th>
                <th>Member Name</th>
                <th>Member Type</th>
                <th>Issue Date</th>
                <th>Due Date</th>
            </tr>
        </thead>
        <tbody>
            @foreach($issues as $issue)
            <tr>
                <td>{{ $issue->libraryBook->title }}</td>
                <td>{{ $issue->member->user->name ?? $issue->member->fullName }}</td>
                <td>{{ Str::afterLast($issue->member_type, '\\') }}</td>
                <td>{{ $issue->issue_date->format('d/m/Y') }}</td>
                <td>{{ $issue->due_date->format('d/m/Y') }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>
