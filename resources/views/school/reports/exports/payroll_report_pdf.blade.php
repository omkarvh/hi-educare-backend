<!DOCTYPE html>
<html>
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>Payroll Report</title>
    <style>
        /* Same style as previous PDF views */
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
    <h4>Payroll Report</h4>
    <p><strong>Period:</strong> {{ $reportData['month'] }}, {{ $reportData['year'] }}</p>

    <table class="table">
        <thead>
            <tr>
                <th>Staff ID</th>
                <th>Staff Name</th>
                <th>Designation</th>
                <th class="text-right">Earnings</th>
                <th class="text-right">Deductions</th>
                <th class="text-right">Net Salary</th>
            </tr>
        </thead>
        <tbody>
            @foreach($reportData['items'] as $item)
            <tr>
                <td>{{ $item->staff->staff_id_card }}</td>
                <td>{{ $item->staff->user->name }}</td>
                <td>{{ $item->staff->designation }}</td>
                <td class="text-right">{{ number_format($item->total_earnings, 2) }}</td>
                <td class="text-right">{{ number_format($item->total_deductions, 2) }}</td>
                <td class="text-right">{{ number_format($item->net_salary, 2) }}</td>
            </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr style="background-color: #f2f2f2; font-weight: bold;">
                <td colspan="3" class="text-right">Grand Totals:</td>
                <td class="text-right">{{ config('school.currency_symbol') }}{{ number_format($reportData['total_earnings'], 2) }}</td>
                <td class="text-right">{{ config('school.currency_symbol') }}{{ number_format($reportData['total_deductions'], 2) }}</td>
                <td class="text-right">{{ config('school.currency_symbol') }}{{ number_format($reportData['total_net_salary'], 2) }}</td>
            </tr>
        </tfoot>
    </table>
</body>
</html>
