<!DOCTYPE html>
<html>
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>Fee Collection Report</title>
    <style>
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 12px; }
        .table { width: 100%; border-collapse: collapse;  margin: 2px;}
        .table th, .table td { border: 1px solid #000; padding: 6px; font-size: 11px;}
        .table th { background-color: #f2f2f2; text-align: left; font-weight: normal; }
        .text-right { text-align: right; }
        h2, h4 { text-align: center; font-weight: normal; margin: 5px 0; }
        .school-name { font-size: 20px; font-weight: normal; }
        .header p { text-align: center; margin: 2px 0; font-size: 14px; }
        strong, b { font-weight: normal; }
    </style>
</head>
<body>
    <div class="header">
        <h2 class="school-name">{{ auth()->user()->school->name ?? 'Demo School' }}</h2>
        <p>{{ $reportData['title'] }}</p>
    </div>

    <table class="table">
        <thead>
            <tr>
                <th>Receipt #</th>
                <th>Student Name</th>
                <th>@term('class')</th>
                <th>Fee Group</th>
                <th>Paid Date</th>
                <th>Mode</th>
                <th>Collected By</th>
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
                <td>{{ $deposit->studentFee->feeGroup->name ?? 'N/A' }}</td>
                <td>{{ \Carbon\Carbon::parse($deposit->payment_date)->format('d M, Y') }}</td>
                <td>{{ $deposit->payment_mode }}</td>
                <td>{{ $deposit->collectedBy?->name ?? 'System / Online' }}</td>
                <td class="text-right">{{ config('school.currency_symbol') }}{{ number_format($deposit->amount, 2) }}</td>
            </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr style="background-color: #f2f2f2;">
                <td colspan="7" class="text-right">Total Collection:</td>
                <td class="text-right">{{ config('school.currency_symbol') }}{{ number_format($reportData['total_collection'], 2) }}</td>
            </tr>
        </tfoot>
    </table>

    @if($reportData['collections']->isNotEmpty())
    <br>
    <table style="width: 100%; border: none; border-collapse: collapse; margin-top: 10px;">
        <tr>
            <!-- Collector Summary -->
            <td style="width: 32%; vertical-align: top; padding-right: 5px;">
                @php
                    $collectorGroups = $reportData['collections']->groupBy(function ($d) {
                        return $d->collected_by_user_id ?? 0;
                    });
                @endphp
                <table class="table">
                    <thead>
                        <tr>
                            <th colspan="2" style="background-color: #e0e0e0; text-align: center;">Collector Summary</th>
                        </tr>
                        <tr>
                            <th>Collector</th>
                            <th class="text-right">Amount</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($collectorGroups as $userId => $deposits)
                        <tr>
                            <td>{{ $deposits->first()->collectedBy?->name ?? 'System / Online' }}</td>
                            <td class="text-right">{{ config('school.currency_symbol') }}{{ number_format($deposits->sum('amount'), 2) }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr style="background-color: #f2f2f2;">
                            <td>Total</td>
                            <td class="text-right">{{ config('school.currency_symbol') }}{{ number_format($reportData['total_collection'], 2) }}</td>
                        </tr>
                    </tfoot>
                </table>
            </td>

            <!-- Account Summary -->
            <td style="width: 33%; vertical-align: top; padding: 0 5px;">
                @php
                    $accountGroups = $reportData['collections']->groupBy(function ($d) {
                        return $d->school_bank_account_id ?? 0;
                    });
                @endphp
                <table class="table">
                    <thead>
                        <tr>
                            <th colspan="2" style="background-color: #e0e0e0; text-align: center;">Account Summary</th>
                        </tr>
                        <tr>
                            <th>Account</th>
                            <th class="text-right">Amount</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($accountGroups as $accountId => $deposits)
                        <tr>
                            <td>{{ $deposits->first()->schoolBankAccount?->account_name ?? 'Wallet/Direct' }}</td>
                            <td class="text-right">{{ config('school.currency_symbol') }}{{ number_format($deposits->sum('amount'), 2) }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr style="background-color: #f2f2f2;">
                            <td>Total</td>
                            <td class="text-right">{{ config('school.currency_symbol') }}{{ number_format($reportData['total_collection'], 2) }}</td>
                        </tr>
                    </tfoot>
                </table>
            </td>

            <!-- Mode Summary -->
            <td style="width: 33%; vertical-align: top; padding-left: 5px;">
                @php
                    $modeGroups = $reportData['collections']->groupBy('payment_mode');
                @endphp
                <table class="table">
                    <thead>
                        <tr>
                            <th colspan="2" style="background-color: #e0e0e0; text-align: center;">Payment Mode Summary</th>
                        </tr>
                        <tr>
                            <th>Mode</th>
                            <th class="text-right">Amount</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($modeGroups as $mode => $deposits)
                        <tr>
                            <td>{{ $mode ?? 'Unknown' }}</td>
                            <td class="text-right">{{ config('school.currency_symbol') }}{{ number_format($deposits->sum('amount'), 2) }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr style="background-color: #f2f2f2;">
                            <td>Total</td>
                            <td class="text-right">{{ config('school.currency_symbol') }}{{ number_format($reportData['total_collection'], 2) }}</td>
                        </tr>
                    </tfoot>
                </table>
            </td>
        </tr>
    </table>
    @endif
</body>
</html>
