<!DOCTYPE html>
<html>
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>Income Vs. Expense Report</title>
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
    <h4>Income Vs. Expense Report</h4>
    <p><strong>Date Range:</strong> {{ $reportData['date_range'] }}</p>

    <table class="table">
        <tbody>
            <tr>
                <th>Total Income</th>
                <td>{{ config('school.currency_symbol') }}{{ number_format($reportData['total_income'], 2) }}</td>
            </tr>
            <tr>
                <th>Total Expense</th>
                <td>{{ config('school.currency_symbol') }}{{ number_format($reportData['total_expense'], 2) }}</td>
            </tr>
            <tr>
                @php
                    $isProfit = $reportData['profit_or_loss'] >= 0;
                    $label = $isProfit ? 'Profit' : 'Loss';
                @endphp
                <th>{{ $label }}</th>
                <td>{{ config('school.currency_symbol') }}{{ number_format(abs($reportData['profit_or_loss']), 2) }}</td>
            </tr>
        </tbody>
    </table>
</body>
</html>
