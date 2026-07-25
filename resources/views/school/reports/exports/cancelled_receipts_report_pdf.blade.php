<!DOCTYPE html>
<html>
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>Cancelled Receipts Report</title>
    <style>
        body { font-family: sans-serif; font-size: 11px; }
        .table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        .table th, .table td { border: 1px solid #000; padding: 6px; text-align: left; }
        .table th { background-color: #e9ecef; }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .font-weight-bold { font-weight: bold; }
        h2, h4 { text-align: center; margin-bottom: 5px; }
        .school-name { font-size: 20px; font-weight: bold; }
        .summary { margin-bottom: 15px; border-bottom: 2px solid #333; padding-bottom: 10px; }
    </style>
</head>
<body>
    <h2 class="school-name">{{ auth()->user()->school->name ?? 'School Report' }}</h2>
    <h4>Cancelled Receipts Audit Report</h4>
    <p style="text-align: center;"><strong>Date Range:</strong> {{ $reportData['date_range'] }}</p>

    <div class="summary">
        <strong>Total Cancelled Receipts:</strong> {{ count($reportData['receipts']) }} | 
        <strong>Total Amount:</strong> {{ auth()->user()->school->currency_symbol }}{{ number_format($reportData['total_amount'], 2) }}
    </div>

    <table class="table">
        <thead>
            <tr>
                <th style="width: 5%;">#</th>
                <th style="width: 15%;">Receipt No</th>
                <th style="width: 20%;">Cancelled On</th>
                <th style="width: 30%;">Student Details</th>
                <th style="width: 12%;">Payment Mode</th>
                <th style="width: 13%;" class="text-right">Amount</th>
                <th style="width: 15%;">Cancelled By</th>
            </tr>
        </thead>
        <tbody>
            @foreach($reportData['receipts'] as $receipt)
                @php $student = $receipt->studentFee->student ?? null; @endphp
                <tr>
                    <td class="text-center">{{ $loop->iteration }}.</td>
                    <td class="font-weight-bold">{{ $receipt->receipt_no }}</td>
                    <td>{{ $receipt->deleted_at->format('d M Y, h:i A') }}</td>
                    <td>
                        @if($student)
                            <div>{{ $student->first_name }} {{ $student->last_name }}</div>
                            <div style="font-size: 9px; color: #555;">Adm: {{ $student->admission_no }} | @term('class'): {{ $student->sessions->first()?->schoolClass?->name ?? 'N/A' }}</div>
                        @else
                            Unknown Student
                        @endif
                    </td>
                    <td>{{ ucfirst($receipt->payment_mode) }}</td>
                    <td class="text-right font-weight-bold">{{ number_format($receipt->amount, 2) }}</td>
                    <td>{{ $receipt->audits->first()?->user?->name ?? 'N/A' }}</td>
                </tr>
            @endforeach
            @if(count($reportData['receipts']) == 0)
                <tr>
                    <td colspan="7" class="text-center">No cancelled receipts found.</td>
                </tr>
            @endif
        </tbody>
        @if(count($reportData['receipts']) > 0)
            <tfoot>
                <tr>
                    <th colspan="5" class="text-right">Total:</th>
                    <th class="text-right">{{ number_format($reportData['total_amount'], 2) }}</th>
                </tr>
            </tfoot>
        @endif
    </table>
</body>
</html>
