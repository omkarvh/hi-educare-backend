<!DOCTYPE html>
<html>
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>Concession List (Head-wise)</title>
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
    <h4>Concession List (Head-wise)</h4>
    <p style="text-align: center;"><strong>Date Range:</strong> {{ $reportData['date_range'] }}</p>

    <div class="summary">
        <strong>Total Concessions:</strong> {{ count($reportData['concessions']) }} | 
        <strong>Total Concession Amount:</strong> {{ auth()->user()->school->currency_symbol }}{{ number_format($reportData['total_concession'], 2) }}
    </div>

    <table class="table">
        <thead>
            <tr>
                <th style="width: 5%;">#</th>
                <th style="width: 15%;">Date</th>
                <th style="width: 30%;">Student Details</th>
                <th style="width: 20%;">Fee Head</th>
                <th style="width: 15%; text-align: right;">Original Amt</th>
                <th style="width: 15%; text-align: right;">Concession</th>
            </tr>
        </thead>
        <tbody>
            @foreach($reportData['concessions'] as $item)
                @php 
                    $student = $item->feeDeposit->studentFee->student ?? null;
                    $feeType = $item->studentFeeItem->feeType ?? null;
                @endphp
                <tr>
                    <td class="text-center">{{ $loop->iteration }}.</td>
                    <td>{{ $item->feeDeposit->payment_date->format('d M Y') }}</td>
                    <td>
                        @if($student)
                            <div>{{ $student->first_name }} {{ $student->last_name }}</div>
                            <div style="font-size: 9px; color: #555;">Adm: {{ $student->admission_no }} | @term('class'): {{ $student->sessions->first()?->schoolClass?->name ?? 'N/A' }}</div>
                        @else
                            Unknown Student
                        @endif
                    </td>
                    <td>{{ $feeType->name ?? 'N/A' }}</td>
                    <td class="text-right">{{ number_format($item->studentFeeItem->amount ?? 0, 2) }}</td>
                    <td class="text-right font-weight-bold" style="color: green;">{{ number_format($item->discount_amount, 2) }}</td>
                </tr>
            @endforeach
            @if(count($reportData['concessions']) == 0)
                <tr>
                    <td colspan="6" class="text-center">No concessions found.</td>
                </tr>
            @endif
        </tbody>
        @if(count($reportData['concessions']) > 0)
            <tfoot>
                <tr>
                    <th colspan="5" class="text-right">Total Concession:</th>
                    <th class="text-right">{{ number_format($reportData['total_concession'], 2) }}</th>
                </tr>
            </tfoot>
        @endif
    </table>
</body>
</html>
