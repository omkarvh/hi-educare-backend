<!DOCTYPE html>
<html>
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>Daily Collection Report</title>
    <style>
        body { font-family: sans-serif; }
        .table { width: 100%; border-collapse: collapse; }
        .table th, .table td { border: 1px solid #ddd; padding: 8px; }
        .table th { background-color: #f2f2f2; text-align: left; }
        .text-right { text-align: right; }
        h2, h4 { text-align: center; }
        .school-name { font-size: 24px; font-weight: bold; }
        .report-title { margin-bottom: 20px; }
    </style>
</head>
<body>
    <div class="header">
        <h2 class="school-name">{{ auth()->user()->school->name }}</h2>
        <h4>Daily Fee Collection Report</h4>
        <p><strong>Date:</strong> {{ \Carbon\Carbon::parse($reportData['date'])->format('d F, Y') }}</p>
    </div>

    <table class="table">
        <thead>
            <tr>
                <th>Receipt #</th>
                <th>Student Name</th>
                <th>@term('class')</th>
                <th>Payment Mode</th>
                <th class="text-right">Amount</th>
            </tr>
        </thead>
        <tbody>
            @foreach($reportData['collections'] as $deposit)
            <tr>
                <td>{{ $deposit->receipt_no }}</td>
                <td>{{ $deposit->studentFee->student->fullName ?? 'N/A' }}</td>
                <td>
                    @php $currentSession = $deposit->studentFee?->student?->sessions?->first(); @endphp
                    @if($currentSession)
                        {{ $currentSession->schoolClass->name ?? '' }} ({{ $currentSession->section->name ?? '' }})
                    @endif
                </td>
                <td>{{ $deposit->payment_mode }}</td>
                <td class="text-right">{{ config('school.currency_symbol') }}{{ number_format($deposit->amount, 2) }}</td>
            </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr style="background-color: #f2f2f2; font-weight: bold;">
                <td colspan="4" class="text-right">Total Collection:</td>
                <td class="text-right">{{ config('school.currency_symbol') }}{{ number_format($reportData['total_collection'], 2) }}</td>
            </tr>
        </tfoot>
    </table>
</body>
</html>
