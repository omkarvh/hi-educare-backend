<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Complete Payment - {{ $school->name }}</title>
    <link href="{{ asset('local-cdn-cache/cdn-jsdelivr-net-bootstrap.min.css') }}" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('local-cdn-cache/cdnjs-cloudflare-com-all.min.css') }}">
    <style>
        body { background:#f4f7f6; font-family:'Segoe UI', sans-serif; }
        .pay-card { border:none; border-radius:15px; box-shadow:0 10px 30px rgba(0,0,0,.08); background:#fff; overflow:hidden; }
        .pay-head { background:linear-gradient(135deg,#4f46e5 0%,#6366f1 100%); padding:26px; text-align:center; color:#fff; }
    </style>
</head>
<body>
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-5 col-md-7">
            <div class="pay-card">
                <div class="pay-head">
                    <h5 class="mb-1" style="font-weight:700">{{ $school->name }}</h5>
                    <p class="mb-0" style="opacity:.9">Admission Fee Payment</p>
                </div>
                <div class="p-4 text-center">
                    <p class="text-muted mb-1">Applicant</p>
                    <h6 style="font-weight:700">{{ $enquiry->student_name }}</h6>
                    <p class="text-muted mb-1 mt-3">Amount payable</p>
                    <h3 style="font-weight:700;color:#4f46e5">{{ $school->currency_symbol ?? $currency }} {{ number_format($amount, 2) }}</h3>

                    @if($gatewayName === 'Razorpay' && $keyId && $orderId)
                        <button id="pay-button" class="btn btn-lg btn-block mt-3" style="background:#4f46e5;color:#fff;border:none;font-weight:600">
                            <i class="fas fa-lock mr-1"></i> Pay Securely
                        </button>
                    @else
                        <div class="alert alert-warning mt-3" style="font-size:.85rem">Online payment for this gateway must be completed manually. Please contact the school.</div>
                    @endif

                    <a href="{{ route('public.admission.success', $enquiry->id) }}" class="btn btn-link btn-sm text-muted mt-2">Pay later</a>
                </div>
            </div>
            <p class="text-center text-muted mt-3" style="font-size:.78rem"><i class="fas fa-shield-alt mr-1"></i> Payments are verified securely on our server.</p>
        </div>
    </div>
</div>

{{-- Hidden form used to hand the gateway response to the server for verification. --}}
<form id="verify-form" action="{{ route('public.admission.pay.verify', [$school->slug, $enquiry->id]) }}" method="POST" class="d-none">
    @csrf
    <input type="hidden" name="order_id" id="v_order_id">
    <input type="hidden" name="payment_id" id="v_payment_id">
    <input type="hidden" name="razorpay_signature" id="v_signature">
    <input type="hidden" name="provider" value="razorpay">
</form>

@if($gatewayName === 'Razorpay' && $keyId && $orderId)
<script src="https://checkout.razorpay.com/v1/checkout.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    var options = {
        key: "{{ $keyId }}",
        amount: "{{ $amountInPaise }}",
        currency: "{{ $currency }}",
        name: {!! json_encode($school->name) !!},
        description: "Admission Fee",
        order_id: "{{ $orderId }}",
        handler: function (response) {
            // Never trust the client — POST the response to the server, which
            // verifies the signature with Razorpay before marking it paid.
            document.getElementById('v_order_id').value = response.razorpay_order_id;
            document.getElementById('v_payment_id').value = response.razorpay_payment_id;
            document.getElementById('v_signature').value = response.razorpay_signature;
            document.getElementById('verify-form').submit();
        },
        prefill: {
            name: {!! json_encode($enquiry->parent_name ?? $enquiry->student_name) !!},
            email: {!! json_encode($enquiry->email) !!},
            contact: {!! json_encode($enquiry->phone) !!}
        },
        theme: { color: "#4f46e5" }
    };
    var rzp = new Razorpay(options);
    var btn = document.getElementById('pay-button');
    if (btn) { btn.onclick = function (e) { e.preventDefault(); rzp.open(); }; }
});
</script>
@endif
</body>
</html>
