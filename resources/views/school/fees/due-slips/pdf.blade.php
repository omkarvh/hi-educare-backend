<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Due Slips - {{ $className }} {{ $sectionName }} - {{ $month->format('F Y') }}</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 13px;
            color: #333;
        }

        .slip-page {
            page-break-after: always;
            padding: 20px 30px;
            max-width: 800px;
            margin: 0 auto;
        }

        .slip-page:last-child {
            page-break-after: auto;
        }

        /* Header */
        .school-header {
            text-align: center;
            border-bottom: 3px double #333;
            padding-bottom: 10px;
            margin-bottom: 15px;
        }

        .school-header h1 {
            font-size: 20px;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-bottom: 3px;
        }

        .school-header p {
            font-size: 12px;
            color: #555;
        }

        .slip-title {
            text-align: center;
            font-size: 16px;
            font-weight: bold;
            text-transform: uppercase;
            background: #f0f0f0;
            padding: 6px;
            margin-bottom: 12px;
            border: 1px solid #ccc;
            letter-spacing: 2px;
        }

        /* Info Table */
        .info-table {
            width: 100%;
            margin-bottom: 12px;
            border-collapse: collapse;
        }

        .info-table td {
            padding: 4px 8px;
            vertical-align: top;
        }

        .info-table .label {
            font-weight: bold;
            width: 130px;
            color: #555;
        }

        /* Fee Table */
        .fee-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 12px;
        }

        .fee-table th,
        .fee-table td {
            border: 1px solid #999;
            padding: 6px 10px;
            text-align: left;
        }

        .fee-table thead th {
            background: #2c3e50;
            color: #fff;
            font-size: 12px;
            text-transform: uppercase;
        }

        .fee-table tbody tr:nth-child(even) {
            background: #f9f9f9;
        }

        .fee-table .text-right {
            text-align: right;
        }

        .fee-table .total-row {
            font-weight: bold;
            background: #ecf0f1 !important;
            font-size: 14px;
        }

        .fee-table .previous-due-row {
            background: #fff3cd !important;
            font-style: italic;
        }

        /* Amount in Words */
        .amount-words {
            border: 1px solid #999;
            padding: 8px 12px;
            margin-bottom: 12px;
            font-style: italic;
            background: #f8f9fa;
        }

        .amount-words strong {
            font-style: normal;
        }

        /* Notes & Footer */
        .notes {
            border: 1px solid #ddd;
            padding: 8px 12px;
            margin-bottom: 20px;
            font-size: 11px;
            color: #666;
            min-height: 40px;
        }

        .notes strong {
            color: #333;
        }

        .footer-section {
            overflow: hidden;
            margin-top: 30px;
            padding-top: 10px;
        }

        .signature-line {
            text-align: center;
            width: 180px;
        }

        .signature-line.left {
            float: left;
        }

        .signature-line.right {
            float: right;
        }

        .signature-line .line {
            border-top: 1px solid #333;
            margin-bottom: 4px;
        }

        .signature-line span {
            font-size: 11px;
            font-weight: bold;
        }
    </style>
</head>

<body>
    @foreach($slipData as $data)
    @php
    $student = $data['student'];
    $dueSlip = $data['due_slip'];
    $previousItems = $data['previous_items'];
    $previousDue = $data['previous_due'];
    $currentItems = $data['current_items'];
    $totalBalanceDue = $data['total_balance_due'];
    $session = $student->sessions->first();
    $earliestDueDate = $currentItems->min('due_date');
    @endphp

    <div class="slip-page">
        {{-- School Header --}}
        <div class="school-header">
            <h1>{{ $school->name }}</h1>
            <p>{{ $school->address }}</p>
            @if($school->phone)<p>Phone: {{ $school->phone }} | Email: {{ $school->email }}</p>@endif
        </div>

        <div class="slip-title">DUE SLIP</div>

        {{-- Slip Info --}}
        <table class="info-table">
            <tr>
                <td class="label">Due Slip No:</td>
                <td><strong>{{ $dueSlip->slip_code }}</strong></td>
                <td class="label">Issue Date:</td>
                <td>{{ now()->format('d F Y') }}</td>
            </tr>
            <tr>
                <td class="label">Student Name:</td>
                <td><strong>{{ $student->first_name }} {{ $student->last_name }}</strong></td>
                <td class="label">Due Date:</td>
                <td><strong style="color: #c0392b;">{{ $earliestDueDate ? \Carbon\Carbon::parse($earliestDueDate)->format('d F Y') : $month->endOfMonth()->format('d F Y') }}</strong></td>
            </tr>
            <tr>
                <td class="label">Admission No:</td>
                <td>{{ $student->admission_no }}</td>
                <td class="label">@term('class'):</td>
                <td>{{ $session?->schoolClass?->name ?? $className }} - {{ $session?->section?->name ?? $sectionName }}</td>
            </tr>
            <tr>
                <td class="label">Father Name:</td>
                <td>{{ $student->father_name }}</td>
                <td class="label">Session:</td>
                <td>{{ $session?->academicSession?->name ?? '' }}</td>
            </tr>
        </table>

        {{-- Due Details Table --}}
        <table class="fee-table">
            <thead>
                <tr>
                    <th width="40">#</th>
                    <th>Particulars</th>
                    <th width="110">Demand Date</th>
                    <th width="110">Due Date</th>
                    <th width="100" class="text-right">Amount ({{ school_currency_symbol($school ?? null) }})</th>
                </tr>
            </thead>
            <tbody>
                @php $sl = 1; @endphp
                @if(isset($previousItems) && $previousItems->isNotEmpty())
                @foreach($previousItems as $item)
                <tr class="previous-due-row" style="background-color: #fdf5f5;">
                    <td>{{ $sl++ }}</td>
                    <td>{{ $item->feeType->name ?? 'Past Due Fee' }}</td>
                    <td>{{ $item->demand_date ? \Carbon\Carbon::parse($item->demand_date)->format('d M, Y') : '-' }}</td>
                    <td style="color: #c0392b;">{{ $item->due_date ? \Carbon\Carbon::parse($item->due_date)->format('d M, Y') : '-' }}</td>
                    <td class="text-right">{{ number_format($item->due_amount, 2) }}</td>
                </tr>
                @endforeach
                @elseif($previousDue > 0)
                {{-- Fallback if previous_items is not passed but there is a balance (e.g. from opening balance alone) --}}
                <tr class="previous-due-row">
                    <td>{{ $sl++ }}</td>
                    <td colspan="3"><strong>Previous Due Balance</strong></td>
                    <td class="text-right">{{ number_format($previousDue, 2) }}</td>
                </tr>
                @endif

                @foreach($currentItems as $item)
                <tr>
                    <td>{{ $sl++ }}</td>
                    <td>{{ $item->feeType->name ?? 'Fee Item' }}</td>
                    <td>{{ $item->demand_date ? \Carbon\Carbon::parse($item->demand_date)->format('d M, Y') : '-' }}</td>
                    <td>{{ $item->due_date ? \Carbon\Carbon::parse($item->due_date)->format('d M, Y') : '-' }}</td>
                    <td class="text-right">{{ number_format($item->due_amount, 2) }}</td>
                </tr>
                @endforeach


                <tr class="total-row">
                    <td colspan="4" class="text-right"><strong>Total Balance Due:</strong></td>
                    <td class="text-right">{{ school_currency_symbol($school ?? null) }} {{ number_format($totalBalanceDue, 2) }}</td>
                </tr>
            </tbody>
        </table>

        {{-- Amount in Words --}}
        <div class="amount-words">
            <strong>Amount in Words:</strong> {{ \App\Services\DueSlipService::numberToWords($totalBalanceDue) }}
        </div>

        {{-- Notes --}}
        <div class="notes">
            <strong>Note:</strong> Please pay the above due amount before the due date to avoid any late fine charges.
            For queries, contact the school office.
        </div>

        {{-- Footer --}}
        <div class="footer-section">
            <div class="signature-line left">
                <div class="line"></div>
                <span>Parent/Guardian</span>
            </div>
            <div class="signature-line right">
                <div class="line"></div>
                <span>Authorised Signatory</span>
            </div>
        </div>
    </div>
    @endforeach
</body>

</html>