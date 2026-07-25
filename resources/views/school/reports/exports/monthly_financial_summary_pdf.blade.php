<!DOCTYPE html>
<html>
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>Monthly Financial Summary</title>
    <style>
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 11px; }
        .table { width: 100%; border-collapse: collapse; }
        .table th, .table td { border: 1px solid #ddd; padding: 5px 8px; }
        .table th { background-color: #343a40; color: white; text-align: left; }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        h2, h4 { text-align: center; margin: 0; }
        .school-name { font-size: 22px; font-weight: bold; }
        .subtitle { font-size: 14px; color: #555; margin-bottom: 5px; }
        .summary-row td { background-color: #f2f2f2; font-weight: bold; }
        .positive { color: #28a745; }
        .negative { color: #dc3545; }
        .info-table { width: 100%; margin-top: 15px; }
        .info-table td { padding: 8px; border: 1px solid #ddd; }
        .info-label { font-weight: bold; background-color: #f8f9fa; width: 40%; }
    </style>
</head>
<body>
    <h2 class="school-name">{{ auth()->user()->school->name }}</h2>
    <h4 class="subtitle">Monthly Financial Summary</h4>
    <p style="text-align:center;"><strong>Academic Session:</strong> {{ $sessionName }}</p>

    <table class="table">
        <thead>
            <tr>
                <th>Month</th>
                <th class="text-right">Fee Collection</th>
                <th class="text-right">Other Income</th>
                <th class="text-right">Total Credit</th>
                <th class="text-right">Expenses</th>
                <th class="text-right">Net Balance</th>
            </tr>
        </thead>
        <tbody>
            @foreach($reportData['months'] as $row)
            <tr>
                <td><strong>{{ $row->month_name }}</strong></td>
                <td class="text-right">{{ number_format($row->fee_collection, 2) }}</td>
                <td class="text-right">{{ number_format($row->other_income, 2) }}</td>
                <td class="text-right">{{ number_format($row->total_credit, 2) }}</td>
                <td class="text-right">{{ number_format($row->expenses, 2) }}</td>
                <td class="text-right {{ $row->net_balance >= 0 ? 'positive' : 'negative' }}">
                    {{ number_format($row->net_balance, 2) }}
                </td>
            </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr class="summary-row">
                <td class="text-right">Grand Totals:</td>
                <td class="text-right">{{ number_format($reportData['totals']->fee_collection, 2) }}</td>
                <td class="text-right">{{ number_format($reportData['totals']->other_income, 2) }}</td>
                <td class="text-right">{{ number_format($reportData['totals']->total_credit, 2) }}</td>
                <td class="text-right">{{ number_format($reportData['totals']->expenses, 2) }}</td>
                <td class="text-right {{ $reportData['totals']->net_balance >= 0 ? 'positive' : 'negative' }}">
                    {{ number_format($reportData['totals']->net_balance, 2) }}
                </td>
            </tr>
        </tfoot>
    </table>

    <table class="info-table">
        <tr>
            <td class="info-label">Total Outstanding Fee Dues</td>
            <td class="text-right negative">{{ number_format($reportData['total_fee_dues'], 2) }}</td>
        </tr>
        <tr>
            <td class="info-label">Total Credits (Full Year)</td>
            <td class="text-right positive">{{ number_format($reportData['totals']->total_credit, 2) }}</td>
        </tr>
        <tr>
            <td class="info-label">Total Expenses (Full Year)</td>
            <td class="text-right negative">{{ number_format($reportData['totals']->expenses, 2) }}</td>
        </tr>
        <tr>
            <td class="info-label">Net Surplus / Deficit</td>
            <td class="text-right {{ $reportData['totals']->net_balance >= 0 ? 'positive' : 'negative' }}">
                <strong>{{ number_format($reportData['totals']->net_balance, 2) }}</strong>
            </td>
        </tr>
    </table>

    <p style="text-align:right; margin-top: 15px; font-size: 10px; color: #999;">Generated on {{ now()->format('d M, Y h:i A') }}</p>
</body>
</html>
