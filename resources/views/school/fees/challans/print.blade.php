<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Fee Challan - {{ $challan->challan_number }}</title>
    <style>
        @page {
            size: A4;
            margin: 10mm;
        }
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: 'Segoe UI', Arial, sans-serif;
            font-size: 13px;
            color: #222;
            background: #fff;
        }
        .challan-wrapper {
            max-width: 700px;
            margin: 0 auto;
            border: 2px solid #333;
            position: relative;
        }
        .challan-header {
            background: #1a237e;
            color: #fff;
            padding: 15px 20px;
            text-align: center;
        }
        .challan-header .school-name {
            font-size: 20px;
            font-weight: 700;
            letter-spacing: 1px;
            text-transform: uppercase;
        }
        .challan-header .school-address {
            font-size: 11px;
            opacity: 0.85;
            margin-top: 3px;
        }
        .challan-title {
            background: #e8eaf6;
            padding: 8px 20px;
            text-align: center;
            border-bottom: 2px solid #333;
            border-top: 1px solid #999;
        }
        .challan-title h2 {
            font-size: 18px;
            font-weight: 700;
            color: #1a237e;
            letter-spacing: 3px;
            text-transform: uppercase;
            margin: 0;
        }
        .challan-title .subtitle {
            font-size: 11px;
            color: #555;
            font-style: italic;
            margin-top: 2px;
        }
        .info-section {
            padding: 12px 20px;
            border-bottom: 1px solid #ccc;
        }
        .info-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 5px;
        }
        .info-row .label {
            color: #666;
            font-size: 12px;
        }
        .info-row .value {
            font-weight: 600;
        }
        .info-row .value.highlight {
            color: #c62828;
            font-weight: 700;
        }
        .student-section {
            padding: 10px 20px;
            background: #f5f5f5;
            border-bottom: 1px solid #ccc;
        }
        .student-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 4px 20px;
        }
        .student-grid .field {
            font-size: 12px;
        }
        .student-grid .field .label {
            color: #777;
            display: inline;
        }
        .student-grid .field .value {
            font-weight: 600;
            display: inline;
        }
        .fees-section {
            padding: 0 20px;
        }
        .fees-section h4 {
            font-size: 12px;
            font-weight: 700;
            color: #1a237e;
            text-transform: uppercase;
            letter-spacing: 1px;
            padding: 8px 0 4px;
            border-bottom: 1px solid #ddd;
            margin: 0;
        }
        .fees-table {
            width: 100%;
            border-collapse: collapse;
            margin: 0;
        }
        .fees-table th {
            background: #eeeeee;
            padding: 6px 10px;
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: #555;
            border-bottom: 2px solid #bbb;
            text-align: left;
        }
        .fees-table th.text-right {
            text-align: right;
        }
        .fees-table td {
            padding: 7px 10px;
            font-size: 13px;
            border-bottom: 1px solid #eee;
        }
        .fees-table td.text-right {
            text-align: right;
            font-family: 'Consolas', 'Courier New', monospace;
        }
        .fees-table .total-row {
            background: #1a237e;
            color: #fff;
        }
        .fees-table .total-row td {
            padding: 10px;
            font-size: 15px;
            font-weight: 700;
            border: none;
        }
        .amount-words {
            padding: 8px 20px;
            background: #f5f5f5;
            border-top: 1px solid #ccc;
            border-bottom: 1px solid #ccc;
            font-size: 12px;
        }
        .amount-words .label {
            color: #777;
            font-size: 10px;
            text-transform: uppercase;
        }
        .amount-words .words {
            font-weight: 600;
            font-style: italic;
        }
        .payment-instructions {
            padding: 12px 20px;
            border-bottom: 1px solid #ccc;
        }
        .payment-instructions h4 {
            font-size: 11px;
            font-weight: 700;
            color: #1a237e;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-bottom: 6px;
        }
        .payment-instructions ul {
            list-style: none;
            padding: 0;
        }
        .payment-instructions ul li {
            font-size: 12px;
            padding: 2px 0;
            padding-left: 18px;
            position: relative;
        }
        .payment-instructions ul li::before {
            content: '●';
            position: absolute;
            left: 0;
            color: #1a237e;
            font-size: 8px;
            top: 4px;
        }
        .disclaimer {
            background: #fff3e0;
            border: 1px solid #ffcc80;
            margin: 10px 20px;
            padding: 8px 12px;
            border-radius: 4px;
            text-align: center;
            font-size: 11px;
            color: #e65100;
            font-weight: 600;
        }
        .disclaimer .icon {
            font-size: 14px;
            margin-right: 4px;
        }
        .footer-section {
            padding: 15px 20px;
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
        }
        .footer-section .signature-block {
            text-align: center;
            min-width: 180px;
        }
        .footer-section .signature-line {
            border-top: 1px solid #999;
            margin-top: 40px;
            padding-top: 4px;
            font-size: 11px;
            color: #666;
        }
        .watermark-paid {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%) rotate(-30deg);
            font-size: 80px;
            font-weight: 900;
            color: rgba(76, 175, 80, 0.12);
            letter-spacing: 10px;
            text-transform: uppercase;
            pointer-events: none;
            z-index: 10;
        }
        .watermark-cancelled {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%) rotate(-30deg);
            font-size: 60px;
            font-weight: 900;
            color: rgba(198, 40, 40, 0.12);
            letter-spacing: 10px;
            text-transform: uppercase;
            pointer-events: none;
            z-index: 10;
        }

        @media print {
            body { background: #fff; }
            .no-print { display: none !important; }
            .challan-wrapper { border: 2px solid #000; }
        }
    </style>
</head>
<body>
    {{-- Print Button --}}
    <div class="no-print" style="text-align:center; padding:15px; background:#f5f5f5;">
        <button onclick="window.print()" style="padding:10px 30px; font-size:16px; cursor:pointer; background:#1a237e; color:#fff; border:none; border-radius:5px;">
            🖨️ Print Fee Challan
        </button>
        <a href="{{ route('school.fee-challans.show', $challan->id) }}" style="padding:10px 20px; font-size:14px; text-decoration:none; color:#333; margin-left:10px;">
            ← Back to Details
        </a>
    </div>

    @php
        $school = $challan->student->school;
        $student = $challan->student;

        // Amount in words — using existing DueSlipService helper (Indian numbering: Lakh/Crore)
        $amountInWords = \App\Services\DueSlipService::numberToWords((float) $challan->total_amount);
    @endphp

    <div class="challan-wrapper">
        {{-- Status Watermark --}}
        @if($challan->status === 'paid')
        <div class="watermark-paid">PAID</div>
        @elseif($challan->status === 'cancelled')
        <div class="watermark-cancelled">CANCELLED</div>
        @endif

        {{-- Header --}}
        <div class="challan-header">
            <div class="school-name">{{ $school->name }}</div>
            @if($school->address)
            <div class="school-address">{{ $school->address }}</div>
            @endif
            @if($school->phone || $school->email)
            <div class="school-address">
                {{ $school->phone ? 'Ph: ' . $school->phone : '' }}
                {{ ($school->phone && $school->email) ? ' | ' : '' }}
                {{ $school->email ? 'Email: ' . $school->email : '' }}
            </div>
            @endif
        </div>

        {{-- Title --}}
        <div class="challan-title">
            <h2>━━ Fee Challan ━━</h2>
            <div class="subtitle">Please deposit the following amount</div>
        </div>

        {{-- Challan Info --}}
        <div class="info-section">
            <div class="info-row">
                <div><span class="label">Challan No:</span> <span class="value">{{ $challan->challan_number }}</span></div>
                <div><span class="label">Issue Date:</span> <span class="value">{{ $challan->created_at->format('d M, Y') }}</span></div>
            </div>
            <div class="info-row">
                <div></div>
                <div><span class="label">⚠ Pay Before:</span> <span class="value highlight">{{ $challan->due_date->format('d M, Y') }}</span></div>
            </div>
        </div>

        {{-- Student Info --}}
        <div class="student-section">
            <div class="student-grid">
                <div class="field"><span class="label">Student:</span> <span class="value">{{ $student->full_name }}</span></div>
                <div class="field"><span class="label">Admission No:</span> <span class="value">{{ $student->admission_no }}</span></div>
                <div class="field"><span class="label">@term('class'):</span> <span class="value">{{ ($student->currentSession?->schoolClass?->name ?? 'N/A') . ' (' . ($student->currentSession?->section?->name ?? 'N/A') . ')' }}</span></div>
                <div class="field"><span class="label">Father/Guardian:</span> <span class="value">{{ $student->father_name ?? $student->guardian_name ?? 'N/A' }}</span></div>
            </div>
        </div>

        {{-- Fee Items --}}
        <div class="fees-section">
            <h4>Fees Due</h4>
            <table class="fees-table">
                <thead>
                    <tr>
                        <th>Particulars</th>
                        <th class="text-right" width="150">Amount</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($challan->items as $item)
                    <tr>
                        <td>{{ $item->description }}</td>
                        <td class="text-right">{{ $school->currency_symbol }}{{ number_format((float) $item->amount, 2) }}</td>
                    </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr class="total-row">
                        <td style="text-align: right;">★ TOTAL AMOUNT TO PAY</td>
                        <td class="text-right">{{ $school->currency_symbol }}{{ number_format((float) $challan->total_amount, 2) }}</td>
                    </tr>
                </tfoot>
            </table>
        </div>

        {{-- Amount in Words --}}
        <div class="amount-words">
            <span class="label">In Words:</span>
            <span class="words">{{ $amountInWords }}</span>
        </div>

        {{-- Payment Instructions --}}
        <div class="payment-instructions">
            <h4>How to Pay</h4>
            <ul>
                <li>School Fee Counter (Cash / Card / UPI)</li>
                @php
                    $bankAccounts = \App\Models\SchoolBankAccount::where('school_id', $school->id)
                        ->where('account_type', 'bank')
                        ->get();
                @endphp
                @foreach($bankAccounts as $ba)
                <li>Bank Deposit: {{ $ba->account_name }} — A/C: {{ $ba->account_number }}{{ $ba->bank_name ? ', ' . $ba->bank_name : '' }}{{ $ba->ifsc_code ? ', IFSC: ' . $ba->ifsc_code : '' }}</li>
                @endforeach
            </ul>
        </div>

        {{-- Disclaimer --}}
        <div class="disclaimer">
            <span class="icon">ⓘ</span> This is a demand slip, NOT a payment receipt. A receipt will be issued upon payment.
        </div>

        {{-- Footer --}}
        <div class="footer-section">
            <div class="signature-block">
                <div class="signature-line">Issued By</div>
            </div>
            <div class="signature-block">
                <div class="signature-line">School Stamp</div>
            </div>
            <div class="signature-block">
                <div class="signature-line">Parent/Guardian Signature</div>
            </div>
        </div>
    </div>

    @if($challan->notes)
    <div style="max-width:700px; margin:5px auto; font-size:11px; color:#666; padding:0 20px;">
        <strong>Note:</strong> {{ $challan->notes }}
    </div>
    @endif
</body>
</html>
