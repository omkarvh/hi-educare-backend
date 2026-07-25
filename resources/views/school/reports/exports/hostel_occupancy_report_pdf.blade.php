<!DOCTYPE html>
<html>
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>Hostel Occupancy Report</title>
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
    <h4>Hostel Occupancy Report</h4>
    <p><strong>Hostel:</strong> {{ $hostelName }}</p>
    <table class="table">
        <thead>
            <tr>
                <th>Room No.</th>
                <th>Room Type</th>
                <th>Student Name</th>
                <th>@term('class')</th>
            </tr>
        </thead>
        <tbody>
            @foreach($allocations as $item)
            <tr>
                <td>{{ $item->hostelRoom->room_number }}</td>
                <td>{{ $item->hostelRoom->roomType->name }}</td>
                <td>{{ $item->student->fullName }}</td>
                <td>{{ $item->student->currentSession->schoolClass->name ?? '' }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>
