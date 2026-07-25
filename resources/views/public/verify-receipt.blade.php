<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Receipt Verification</title>
    <link rel="stylesheet" href="{{ asset('local-cdn-cache/stackpath-bootstrapcdn-com-bootstrap.min.css') }}">
    <style>
        body { background-color: #f4f6f9; }
        .receipt-card { max-width: 600px; margin: 40px auto; }
    </style>
</head>
<body>
    <div class="container">
        <div class="card receipt-card">
            @if ($deposit)
                {{-- If the deposit was found, show a success header --}}
                <div class="card-header bg-success text-white text-center">
                    <h4 class="mb-0">✓ Receipt Verified</h4>
                </div>
                <div class="card-body">
                    <div class="text-center mb-4">
                        <h5 class="mb-1">{{ $deposit->school->name }}</h5>
                        <p class="text-muted">{{ $deposit->school->address }}</p>
                    </div>
                    <h5 class="card-title">Payment Details</h5>
                    <table class="table table-sm table-bordered">
                        <tbody>
                            <tr>
                                <th style="width: 40%;">Receipt No</th>
                                <td>{{ $deposit->receipt_no }}</td>
                            </tr>
                            <tr>
                                <th>Payment Date</th>
                                <td>{{ \Carbon\Carbon::parse($deposit->payment_date)->format('d F, Y') }}</td>
                            </tr>
                            <tr>
                                <th>Student Name</th>
                                <td>{{ $deposit->studentFee->student->full_name ?? 'N/A' }}</td>
                            </tr>
                            <tr>
                                <th>Amount Paid</th>
                                <td><strong>{{ $deposit->school->currency_symbol }}{{ number_format($deposit->amount, 2) }}</strong></td>
                            </tr>
                            <tr>
                                <th>Payment Mode</th>
                                <td>{{ $deposit->payment_mode }}</td>
                            </tr>
                        </tbody>
                    </table>
                    <p class="text-center text-muted mt-3 small">This is a valid transaction recorded in our system.</p>
                </div>
            @else
                {{-- If the deposit was NOT found, show a failure header --}}
                <div class="card-header bg-danger text-white text-center">
                    <h4 class="mb-0">✗ Invalid Receipt</h4>
                </div>
                <div class="card-body text-center">
                    <p>The receipt number you are trying to verify could not be found in our system.</p>
                    <p>Please check the receipt number or contact the school for assistance.</p>
                </div>
            @endif
        </div>
    </div>
</body>
</html>