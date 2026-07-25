<!DOCTYPE html>
<html>
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>Expense Report</title>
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
    <h4>Expense Report</h4>
    <p><strong>Date Range:</strong> {{ $reportData['date_range'] }}</p>

    <table class="table">
        <thead>
            <tr>
                <th>Date</th>
                <th>Expense Head</th>
                <th>Details</th>
                <th class="text-right">Amount</th>
            </tr>
        </thead>
        <tbody>
            @foreach($reportData['expenses'] as $item)
            <tr>
                <td>{{ $item->date->format('d/m/Y') }}</td>
                <td>{{ $item->expenseHead->name }}</td>
                <td>{{ $item->name }}</td>
                <td class="text-right">{{ number_format($item->amount, 2) }}</td>
            </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr style="background-color: #f2f2f2; font-weight: bold;">
                <td colspan="3" class="text-right">Total Expense:</td>
                <td class="text-right">{{ config('school.currency_symbol') }}{{ number_format($reportData['total_expense'], 2) }}</td>
            </tr>
        </tfoot>
    </table>
</body>
</html>
