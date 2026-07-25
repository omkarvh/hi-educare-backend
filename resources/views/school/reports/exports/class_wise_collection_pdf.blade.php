<!DOCTYPE html>
<html>
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>@term('class') Wise Collection Report</title>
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
    <h4>@term('class') Wise Fee Collection Summary</h4>
    <p><strong>Academic Session:</strong> {{ $reportData['session_name'] }}</p>

    <table class="table">
        <thead>
            <tr>
                <th>@term('class') (@term('section'))</th>
                <th class="text-right">Total Assigned</th>
                <th class="text-right">Total Collected</th>
                <th class="text-right">Total Dues</th>
            </tr>
        </thead>
        <tbody>
            @foreach($reportData['summary'] as $item)
            <tr>
                <td>{{ $item->class_name }} ({{ $item->section_name }})</td>
                <td class="text-right">{{ number_format($item->total_assigned, 2) }}</td>
                <td class="text-right">{{ number_format($item->total_collected, 2) }}</td>
                <td class="text-right">{{ number_format($item->total_due, 2) }}</td>
            </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr style="background-color: #f2f2f2; font-weight: bold;">
                <td class="text-right">Grand Totals:</td>
                <td class="text-right">{{ config('school.currency_symbol') }}{{ number_format($reportData['totals']['assigned'], 2) }}</td>
                <td class="text-right">{{ config('school.currency_symbol') }}{{ number_format($reportData['totals']['collected'], 2) }}</td>
                <td class="text-right">{{ config('school.currency_symbol') }}{{ number_format($reportData['totals']['due'], 2) }}</td>
            </tr>
        </tfoot>
    </table>
</body>
</html>
