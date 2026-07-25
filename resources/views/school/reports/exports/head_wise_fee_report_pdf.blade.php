<!DOCTYPE html>
<html>
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>Head-wise Fee Report</title>
    <style>
        body { font-family: sans-serif; font-size: 10px; }
        .table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        .table th, .table td { border: 1px solid #000; padding: 5px; text-align: left; }
        .table th { background-color: #e9ecef; }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .font-weight-bold { font-weight: bold; }
        h2, h4 { text-align: center; margin-bottom: 5px; }
        .school-name { font-size: 18px; font-weight: bold; }
        .footer { position: fixed; bottom: 0; width: 100%; text-align: right; font-size: 9px; }
    </style>
</head>
<body>
    <h2 class="school-name">{{ auth()->user()->school->name ?? 'School Report' }}</h2>
    <h4>Head-wise Fee Collection & Dues Report</h4>
    <p style="text-align: center;"><strong>Academic Session:</strong> {{ $sessionName }}</p>

    <table class="table">
        <thead>
            <tr>
                <th style="width: 5%;">#</th>
                <th style="width: 25%;">Fee Head</th>
                <th style="width: 14%; text-align: right;">Gross Due</th>
                <th style="width: 14%; text-align: right;">Concession</th>
                <th style="width: 14%; text-align: right;">Actual Due</th>
                <th style="width: 14%; text-align: right;">Received</th>
                <th style="width: 14%; text-align: right;">Balance</th>
            </tr>
        </thead>
        <tbody>
            @foreach($reportData['summary'] as $item)
                <tr>
                    <td class="text-center">{{ $loop->iteration }}</td>
                    <td class="font-weight-bold">{{ $item->head_name }}</td>
                    <td class="text-right">{{ number_format($item->gross_due, 2) }}</td>
                    <td class="text-right" style="color: green;">{{ number_format($item->concession, 2) }}</td>
                    <td class="text-right font-weight-bold">{{ number_format($item->actual_due, 2) }}</td>
                    <td class="text-right">{{ number_format($item->received, 2) }}</td>
                    <td class="text-right font-weight-bold" style="color: red;">{{ number_format($item->balance, 2) }}</td>
                </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr class="font-weight-bold" style="background-color: #f8f9fa;">
                <td colspan="2" class="text-right">TOTAL ({{ auth()->user()->school->currency_symbol }}):</td>
                <td class="text-right">{{ number_format($reportData['totals']->gross_due, 2) }}</td>
                <td class="text-right">{{ number_format($reportData['totals']->concession, 2) }}</td>
                <td class="text-right">{{ number_format($reportData['totals']->actual_due, 2) }}</td>
                <td class="text-right">{{ number_format($reportData['totals']->received, 2) }}</td>
                <td class="text-right">{{ number_format($reportData['totals']->balance, 2) }}</td>
            </tr>
        </tfoot>
    </table>

    <div class="footer">
        Generated on: {{ now()->format('d M Y, h:i A') }}
    </div>
</body>
</html>
