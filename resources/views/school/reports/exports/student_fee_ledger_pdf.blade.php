<!DOCTYPE html>
<html>
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>Student Fee Ledger</title>
    <style>
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 12px; }
        .table { width: 100%; border-collapse: collapse; }
        .table th, .table td { border: 1px solid #ddd; padding: 6px; }
        .table th { background-color: #f2f2f2; text-align: left; }
        .text-right { text-align: right; }
        h2, h4 { text-align: center; margin: 4px 0; }
        .school-name { font-size: 22px; font-weight: bold; }
        .student-info { margin-bottom: 10px; }
        .student-info td { border: none; padding: 3px 12px 3px 0; }
        .total-row { background-color: #f0f0f0; font-weight: bold; border-top: 2px solid #333; }
    </style>
</head>
<body>
    @php
        $student = $reportData['student'];
        $session = $student->sessions->first();
        $totalCharges = $reportData['ledger']->sum('charge');
        $totalPayments = $reportData['ledger']->sum('payment');
        $finalBalance = $reportData['ledger']->last()->balance ?? 0;
    @endphp

    <h2 class="school-name">{{ auth()->user()->school->name }}</h2>
    <h4>Student Fee Statement</h4>

    <table class="student-info">
        <tr>
            <td><strong>Student:</strong> {{ $student->fullName }}</td>
            <td><strong>Admission No:</strong> {{ $student->admission_no }}</td>
        </tr>
        <tr>
            <td><strong>@term('class'):</strong> {{ $session->schoolClass->name ?? '' }} ({{ $session->section->name ?? '' }})</td>
            <td><strong>Father:</strong> {{ $student->father_name ?? '-' }}</td>
        </tr>
        <tr>
            <td><strong>Phone:</strong> {{ $student->father_phone ?? $student->student_phone ?? '-' }}</td>
            <td><strong>Date:</strong> {{ now()->format('d/m/Y') }}</td>
        </tr>
    </table>

    <table class="table">
        <thead>
            <tr>
                <th>Date</th>
                <th>Particulars</th>
                <th>Mode</th>
                <th class="text-right">Charges (Dr.)</th>
                <th class="text-right">Payments (Cr.)</th>
                <th class="text-right">Balance</th>
            </tr>
        </thead>
        <tbody>
            @foreach($reportData['ledger'] as $item)
            <tr>
                <td>{{ \Carbon\Carbon::parse($item->date)->format('d/m/Y') }}</td>
                <td>{{ $item->particulars }}</td>
                <td>{{ $item->payment_mode ?? '' }}</td>
                <td class="text-right">{{ $item->charge > 0 ? number_format($item->charge, 2) : '-' }}</td>
                <td class="text-right">{{ $item->payment > 0 ? number_format($item->payment, 2) : '-' }}</td>
                <td class="text-right">{{ number_format($item->balance, 2) }}</td>
            </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr class="total-row">
                <td colspan="3" class="text-right"><strong>Total</strong></td>
                <td class="text-right">{{ number_format($totalCharges, 2) }}</td>
                <td class="text-right">{{ number_format($totalPayments, 2) }}</td>
                <td class="text-right">{{ number_format($finalBalance, 2) }}</td>
            </tr>
        </tfoot>
    </table>
</body>
</html>
