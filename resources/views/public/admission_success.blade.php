<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Submission Successful - {{ $enquiry->school->name }}</title>
    <link href="{{ asset('local-cdn-cache/cdn-jsdelivr-net-bootstrap.min.css') }}" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('local-cdn-cache/cdnjs-cloudflare-com-all.min.css') }}">
    <style>
        body {
            background-color: #f4f7f6;
            font-family: 'Segoe UI', sans-serif;
        }

        .success-card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.08);
            overflow: hidden;
            background: #fff;
        }

        .header-bg {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
            padding: 40px;
            text-align: center;
            color: white;
        }

        .icon-circle {
            width: 80px;
            height: 80px;
            background: rgba(255, 255, 255, 0.2);
            border-radius: 50%;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 20px;
            animation: popIn 0.6s cubic-bezier(0.68, -0.55, 0.265, 1.55);
        }

        @keyframes popIn {
            0% {
                transform: scale(0);
            }

            100% {
                transform: scale(1);
            }
        }

        .timeline-item {
            position: relative;
            padding-left: 40px;
            margin-bottom: 25px;
        }

        .timeline-item::before {
            content: '';
            position: absolute;
            left: 0;
            top: 5px;
            width: 25px;
            height: 25px;
            border-radius: 50%;
            background: #e9ecef;
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 1;
        }

        .timeline-item.active::before {
            background: #28a745;
            border: 4px solid #d4edda;
        }

        .timeline-item::after {
            content: '';
            position: absolute;
            left: 11px;
            top: 30px;
            bottom: -20px;
            width: 2px;
            background: #e9ecef;
        }

        .timeline-item:last-child::after {
            display: none;
        }

        .info-box {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 20px;
            margin-top: 20px;
            border: 1px dashed #ced4da;
        }
    </style>
</head>

<body>

    <div class="container mt-5 mb-5">
        <div class="row justify-content-center">
            <div class="col-md-8">
                <div class="success-card">

                    <!-- Header -->
                    <div class="header-bg">
                        <div class="icon-circle">
                            <i class="fas fa-check fa-3x"></i>
                        </div>
                        <h2 class="fw-bold">Submission Successful!</h2>
                        <p class="mb-0 op-8">Ref ID: #{{ $enquiry->id }}</p>
                    </div>

                    <!-- Body -->
                    <div class="card-body p-5">

                        <h5 class="mb-4 text-center text-secondary">Thank you, <span class="text-dark fw-bold">{{ $enquiry->parent_name }}</span>!</h5>
                        <p class="text-center text-muted mb-4">Your admission enquiry for <strong>{{ $enquiry->student_name }}</strong> has been securely received by the school administration.</p>

                        @if($enquiry->application_no)
                        <div class="text-center mb-5">
                            <div class="d-inline-block px-4 py-2" style="background:#eef2ff;border:1px dashed #6366f1;border-radius:10px">
                                <small class="text-uppercase text-muted fw-bold d-block" style="letter-spacing:.5px">Your Application Number</small>
                                <span style="font-size:1.4rem;font-weight:700;color:#4f46e5;letter-spacing:1px">{{ $enquiry->application_no }}</span>
                            </div>
                            <p class="small text-muted mt-2 mb-0">Save this number — you can track your application status any time with it and your phone number.</p>
                        </div>
                        @endif

                        <!-- Status Timeline -->
                        <div class="row justify-content-center">
                            <div class="col-md-10">
                                <div class="timeline-item active">
                                    <h6 class="fw-bold text-success">Form Submitted</h6>
                                    <p class="small text-muted">Your details have been recorded in our system.</p>
                                </div>

                                @if($enquiry->admission_fee > 0)
                                <div class="timeline-item">
                                    <h6 class="fw-bold text-primary">Payment Verification (Under 24 Hours)</h6>
                                    <p class="small text-muted">
                                        We are verifying your transaction
                                        <span class="badge bg-light text-dark border">{{ $enquiry->transaction_id }}</span>.
                                    </p>
                                    <div class="alert alert-warning py-2 small border-0 bg-warning-subtle text-warning-emphasis">
                                        <i class="fas fa-exclamation-triangle me-1"></i>
                                        <strong>Payment Note:</strong> If you have already paid, please <strong>do not repay</strong>. We will confirm your payment and send a confirmation email manually.
                                    </div>
                                </div>
                                @endif

                                <div class="timeline-item">
                                    <h6 class="fw-bold text-dark">School Contact (Under 24 Hours)</h6>
                                    <p class="small text-muted">Our admission counselor will review your application and contact you via WhatsApp/Call regarding the next steps.</p>
                                </div>
                            </div>
                        </div>

                        <!-- School Info Box -->
                        <div class="info-box text-center">
                            <small class="text-uppercase text-muted fw-bold mb-2 d-block">Contact Support</small>
                            <h6 class="mb-1"><i class="fas fa-phone-alt text-primary me-2"></i> {{ $enquiry->school->phone }}</h6>
                            <small><i class="fas fa-envelope text-primary me-2"></i> {{ $enquiry->school->email }}</small>
                        </div>

                        <!-- Action Buttons -->
                        <div class="d-grid gap-2 mt-5">
                            @if($enquiry->admission_fee > 0 && $enquiry->payment_status !== 'Verified')
                            <a href="{{ route('public.admission.pay', [$enquiry->school->slug, $enquiry->id]) }}" class="btn btn-success btn-lg shadow-sm">
                                <i class="fas fa-credit-card me-2"></i> Pay Admission Fee Online ({{ $enquiry->school->currency_symbol }}{{ number_format($enquiry->admission_fee, 2) }})
                            </a>
                            @endif
                            @if($enquiry->application_no)
                            {{-- The enquiry form stays short on purpose; the rest of
                                 the admission details are filled in here, whenever
                                 the family has them to hand. --}}
                            <a href="{{ route('public.admission.complete', $enquiry->school->slug) }}" class="btn btn-lg shadow-sm" style="background:#4f46e5;border:none;color:#fff">
                                <i class="fas fa-clipboard-list me-2"></i> Complete Your Application &amp; Upload Documents
                            </a>
                            @endif
                            <a href="{{ route('public.admission.status', $enquiry->school->slug) }}" class="btn btn-outline-primary btn-lg shadow-sm">
                                <i class="fas fa-search-location me-2"></i> Track Application Status
                            </a>
                            <a href="{{ route('public.admission.download', $enquiry->id) }}" class="btn btn-dark btn-lg shadow-sm">
                                <i class="fas fa-file-pdf me-2"></i> Download Application Form (PDF)
                            </a>
                            <a href="{{ url('/') }}" class="btn btn-outline-secondary btn-sm mt-2">
                                Return to Home
                            </a>
                        </div>

                    </div>
                </div>
            </div>
        </div>
    </div>

</body>

</html>