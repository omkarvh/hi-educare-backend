<!DOCTYPE html>
<html>
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>Defaulters List</title>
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
    <h4>Defaulters List</h4>
    <p>
        <strong>Fee Type:</strong> {{ $reportData['fee_type_name'] }}<br>
        <strong>As of Date:</strong> {{ $reportData['as_of_date'] }}
    </p>

    <table class="table">
        <thead>
            <tr>
                <th>Student Name</th>
                <th>Admission No.</th>
                <th>Father's Phone</th>
                <th>Due Date</th>
                <th class="text-right">Amount Due</th>
            </tr>
        </thead>
        <tbody>
            @foreach($reportData['defaulters'] as $item)
            <tr>
                <td>{{ $item->studentFee->student->fullName ?? 'N/A' }}</td>
                <td>{{ $item->studentFee->student->admission_no ?? 'N/A' }}</td>
                <td>{{ $item->studentFee->student->father_phone ?? 'N/A' }}</td>
                <td>{{ $item->due_date->format('d/m/Y') }}</td>
                <td class="text-right">{{ number_format($item->due_amount, 2) }}</td>
            </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr style="background-color: #f2f2f2; font-weight: bold;">
                <td colspan="4" class="text-right">Total Due Amount:</td>
                <td class="text-right">{{ config('school.currency_symbol') }}{{ number_format($reportData['total_due'], 2) }}</td>
            </tr>
        </tfoot>
    </table>
</body>
</html>
