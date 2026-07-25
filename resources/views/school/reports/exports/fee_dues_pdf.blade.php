<!DOCTYPE html>
<html>
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>Fee Dues Report</title>
    <style>
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 12px; }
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
    <h4>Fee Dues Report</h4>
    <p><strong>@term('class'):</strong> {{ $reportData['className'] }} ({{ $reportData['sectionName'] }})</p>

    <table class="table">
        <thead>
            <tr>
                <th>Student Name</th>
                <th>Roll No</th>
                <th>Fee Group</th>
                <th class="text-right">Total</th>
                <th class="text-right">Discount</th>
                <th class="text-right">Paid</th>
                <th class="text-right">Due</th>
            </tr>
        </thead>
        <tbody>
            @foreach($reportData['dues'] as $due)
            <tr>
                <td>{{ $due->student->fullName }}</td>
                <td>{{ $due->student->roll_no }}</td>
                <td>{{ $due->feeGroup->name ?? 'N/A' }}</td>
                <td class="text-right">{{ number_format($due->total_amount, 2) }}</td>
                <td class="text-right">{{ number_format($due->discount_amount, 2) }}</td>
                <td class="text-right">{{ number_format($due->paid_amount, 2) }}</td>
                <td class="text-right">{{ number_format($due->due_amount, 2) }}</td>
            </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr style="background-color: #f2f2f2; font-weight: bold;">
                <td colspan="6" class="text-right">Total Due:</td>
                <td class="text-right">{{ config('school.currency_symbol') }}{{ number_format($reportData['total_due'], 2) }}</td>
            </tr>
        </tfoot>
    </table>
</body>
</html>