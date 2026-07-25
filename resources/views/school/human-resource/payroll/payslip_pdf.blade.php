<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Payslip - {{ $payrollItem->payroll->month }}, {{ $payrollItem->payroll->year }}</title>
    <style>
        body {
            font-family: 'Helvetica Neue', 'Helvetica', Helvetica, Arial, sans-serif;
            font-size: 12px;
            line-height: 1.4;
            color: #333;
            margin: 0;
            padding: 10px;
        }
        .invoice-box {
            border: 1px solid #000;
            padding: 20px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        td {
            padding: 5px;
            vertical-align: top;
        }
        .header-table td {
            padding: 0;
        }
        .header-title {
            font-size: 20px;
            font-weight: bold;
            margin: 0;
        }
        .section-title {
            background-color: #f5f5f5;
            font-weight: bold;
            padding: 6px 10px;
            border: 1px solid #ddd;
            text-transform: uppercase;
        }
        .details-table td {
            border: 1px solid #ddd;
            padding: 6px;
        }
        .details-table th {
            border: 1px solid #ddd;
            background-color: #f9f9f9;
            padding: 6px;
            text-align: left;
        }
        .text-right {
            text-align: right;
        }
        .font-weight-bold {
            font-weight: bold;
        }
        .alert-success {
            background-color: #d4edda;
            border-color: #c3e6cb;
            color: #155724;
            padding: 12px;
            border-radius: 4px;
            margin-top: 15px;
        }
        .footer-note {
            font-size: 10px;
            color: #777;
            border: 1px solid #ddd;
            padding: 6px;
            margin-top: 20px;
        }
    </style>
</head>
<body>
<div class="invoice-box">
    <table class="header-table" style="margin-bottom: 20px; border-bottom: 2px solid #000; padding-bottom: 10px;">
        <tr>
            <td style="width: 70%;">
                <h2 class="header-title">{{ $payrollItem->staff->school->name }}</h2>
                <p style="margin: 5px 0 0 0; color: #555;">
                    {{ $payrollItem->staff->school->address }}<br>
                    @if($payrollItem->staff->school->school_code)
                        <strong>School Code:</strong> {{ $payrollItem->staff->school->school_code }}
                    @endif
                    @if($payrollItem->staff->school->affiliated_by)
                        <span style="margin: 0 10px;">|</span><strong>Affiliation:</strong> {{ $payrollItem->staff->school->affiliated_by }}
                    @endif
                </p>
            </td>
            <td style="width: 30%; text-align: right;">
                <h3 style="margin: 0; font-size: 18px; font-weight: bold; color: #333;">PAYSLIP</h3>
                <div style="margin-top: 5px; font-size: 13px;">{{ $payrollItem->payroll->month }}, {{ $payrollItem->payroll->year }}</div>
            </td>
        </tr>
    </table>

    <table style="margin-bottom: 20px;">
        <tr>
            <td style="width: 50%; padding: 0;">
                <table>
                    <tr><td style="width: 40%; font-weight: bold; padding: 3px 0;">Employee Name:</td><td style="padding: 3px 0;">{{ $payrollItem->staff->user->name }}</td></tr>
                    <tr><td style="font-weight: bold; padding: 3px 0;">Designation:</td><td style="padding: 3px 0;">{{ $payrollItem->staff->designation }}</td></tr>
                    <tr><td style="font-weight: bold; padding: 3px 0;">Staff ID:</td><td style="padding: 3px 0;">{{ $payrollItem->staff->staff_id_card ?? 'N/A' }}</td></tr>
                    <tr><td style="font-weight: bold; padding: 3px 0;">Bank Name:</td><td style="padding: 3px 0;">{{ $payrollItem->staff->bank_name ?? 'N/A' }}</td></tr>
                    <tr><td style="font-weight: bold; padding: 3px 0;">Bank Account #:</td><td style="padding: 3px 0;">{{ $payrollItem->staff->bank_account_number ?? 'N/A' }}</td></tr>
                </table>
            </td>
            <td style="width: 50%; padding: 0;">
                <table>
                    <tr><td style="width: 55%; font-weight: bold; padding: 3px 0;">Calendar Days:</td><td style="padding: 3px 0;">{{ $attendanceSummary['calendar_days'] ?? $attendanceSummary['total_days'] }}</td></tr>
                    <tr><td style="font-weight: bold; padding: 3px 0;">Holidays:</td><td style="padding: 3px 0;">{{ $attendanceSummary['holidays'] ?? 0 }}</td></tr>
                    <tr><td style="font-weight: bold; padding: 3px 0;">Weekly Offs:</td><td style="padding: 3px 0;">{{ $attendanceSummary['weekly_offs'] ?? 0 }}</td></tr>
                    <tr><td style="font-weight: bold; padding: 3px 0;">Working Days:</td><td style="padding: 3px 0;">{{ $attendanceSummary['total_days'] }}</td></tr>
                    <tr><td style="font-weight: bold; padding: 3px 0;">Present Days:</td><td style="padding: 3px 0;">{{ $attendanceSummary['present'] }}</td></tr>
                </table>
            </td>
        </tr>
    </table>

    <table style="width: 100%; margin-bottom: 20px;">
        <tr>
            <td style="width: 48%; padding: 0 10px 0 0;">
                <div class="section-title">Earnings</div>
                <table class="details-table" style="margin-top: 5px;">
                    <thead>
                        <tr>
                            <th>Description</th>
                            <th class="text-right" style="width: 35%;">Amount (A)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr><td>Basic Salary</td><td class="text-right">{{ number_format($payrollItem->basic_salary, 2) }}</td></tr>
                        @foreach((array)$payrollItem->earnings as $name => $amount)
                        <tr><td>{{ strtoupper($name) }}</td><td class="text-right">{{ number_format($amount, 2) }}</td></tr>
                        @endforeach
                        <tr class="font-weight-bold">
                            <td>Total Earnings</td>
                            <td class="text-right">{{ number_format($payrollItem->total_earnings, 2) }}</td>
                        </tr>
                    </tbody>
                </table>
            </td>
            <td style="width: 48%; padding: 0 0 0 10px;">
                <div class="section-title">Deductions</div>
                <table class="details-table" style="margin-top: 5px;">
                    <thead>
                        <tr>
                            <th>Description</th>
                            <th class="text-right" style="width: 35%;">Amount (B)</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach((array)$payrollItem->deductions as $name => $amount)
                        <tr><td>{{ strtoupper($name) }}</td><td class="text-right">{{ number_format($amount, 2) }}</td></tr>
                        @endforeach
                        @if($payrollItem->pf_deduction > 0.00)
                        <tr><td>PROVIDENT FUND (PF)</td><td class="text-right text-danger">{{ number_format($payrollItem->pf_deduction, 2) }}</td></tr>
                        @endif
                        @if($payrollItem->esi_deduction > 0.00)
                        <tr><td>EMPLOYEE STATE INSURANCE (ESI)</td><td class="text-right text-danger">{{ number_format($payrollItem->esi_deduction, 2) }}</td></tr>
                        @endif
                        @if($payrollItem->pt_deduction > 0.00)
                        <tr><td>PROFESSIONAL TAX (PT)</td><td class="text-right text-danger">{{ number_format($payrollItem->pt_deduction, 2) }}</td></tr>
                        @endif
                        @if($payrollItem->tds_deduction > 0.00)
                        <tr><td>INCOME TAX (TDS)</td><td class="text-right text-danger">{{ number_format($payrollItem->tds_deduction, 2) }}</td></tr>
                        @endif
                        @if($payrollItem->loan_emi_deduction > 0.00)
                        <tr><td>LOAN EMI DEDUCTION</td><td class="text-right text-danger">{{ number_format($payrollItem->loan_emi_deduction, 2) }}</td></tr>
                        @endif
                        <tr><td>Attendance Deduction</td><td class="text-right text-danger">{{ number_format($payrollItem->attendance_deduction, 2) }}</td></tr>
                        <tr class="font-weight-bold">
                            <td>Total Deductions</td>
                            <td class="text-right">{{ number_format($payrollItem->total_deductions, 2) }}</td>
                        </tr>
                    </tbody>
                </table>
            </td>
        </tr>
    </table>

    <div class="alert-success">
        <table style="width: 100%;">
            <tr>
                <td>
                    <strong style="font-size: 14px;">Net Salary Payable</strong><br>
                    <span style="font-size: 11px; color: #555;">Amount in words: {{ $amountInWords }}</span>
                </td>
                <td class="text-right font-weight-bold" style="font-size: 16px;">
                    {{ optional($payrollItem->staff->school)->currency_symbol }} {{ number_format($payrollItem->net_salary, 2) }}
                </td>
            </tr>
        </table>
    </div>

    <table style="margin-top: 40px;">
        <tr>
            <td style="width: 50%;">
                <div class="footer-note">
                    This is a computer-generated payslip and does not require a physical signature.
                </div>
            </td>
            <td style="width: 50%; text-align: center; vertical-align: bottom;">
                <div style="border-top: 1px solid #333; width: 80%; margin: 0 auto; padding-top: 5px;">
                    <strong>Authorized Signatory</strong>
                </div>
            </td>
        </tr>
    </table>
</div>
</body>
</html>
