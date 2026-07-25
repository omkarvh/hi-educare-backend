<!DOCTYPE html>
<html>
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>Fee Type Wise Collection Report</title>
    <style>
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 12px; }
        .table { width: 100%; border-collapse: collapse; }
        .table th, .table td { border: 1px solid #ddd; padding: 8px; }
        .table th { background-color: #f2f2f2; text-align: left; font-weight: normal; }
        .text-right { text-align: right; }
        h2, h4 { text-align: center; font-weight: normal; margin-bottom: 5px; }
        .school-name { font-size: 24px; font-weight: normal; }
        .report-title { margin-bottom: 20px; }
        strong, b { font-weight: normal; }
    </style>
</head>
<body>
    <div class="header">
        <h2 class="school-name">{{ auth()->user()->school->name ?? 'Demo School' }}</h2>
        <h4>Fee Type Wise Collection Report</h4>
        <p>Date Range: {{ $reportData['date_range'] }}</p>
    </div>

    <table class="table">
        <thead>
            <tr>
                <th>Fee Type</th>
                <th class="text-right">Total Amount Collected</th>
            </tr>
        </thead>
        <tbody>
            @foreach($reportData['collections'] as $item)
            <tr>
                <td>{{ $item->feeType->name ?? 'N/A' }}</td>
                <td class="text-right">{{ config('school.currency_symbol') }}{{ number_format($item->total_amount, 2) }}</td>
            </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr style="background-color: #f2f2f2;">
                <td class="text-right">Grand Total:</td>
                <td class="text-right">{{ config('school.currency_symbol') }}{{ number_format($reportData['total_collection'], 2) }}</td>
            </tr>
        </tfoot>
    </table>
</body>
</html>
