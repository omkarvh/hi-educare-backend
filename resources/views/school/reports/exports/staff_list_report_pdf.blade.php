<!DOCTYPE html>
<html>
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>Staff List Report</title>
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
    <h4>Staff List Report</h4>
    <p>
        <strong>Department:</strong> {{ $filters['department_id'] ? \App\Models\Department::find($filters['department_id'])->name : 'All' }} |
        <strong>Designation:</strong> {{ $filters['designation_id'] ? \App\Models\Designation::find($filters['designation_id'])->name : 'All' }}
    </p>

    <table class="table">
        <thead>
            <tr>
                <th>Staff ID</th>
                <th>Name</th>
                <th>Designation</th>
                <th>Department</th>
                <th>Phone</th>
            </tr>
        </thead>
        <tbody>
            @foreach($staff as $member)
            <tr>
                <td>{{ $member->staff_id_card }}</td>
                <td>{{ $member->user->name }}</td>
                <td>{{ $member->designation }}</td>
                <td>{{ $member->department }}</td>
                <td>{{ $member->phone }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>
