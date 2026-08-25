{{--
    Razorpay JS-modal checkout for a parent fee payment.

    Crediting is done by the signed Razorpay webhook, not by this page — the
    handler only forwards to the success screen.

    Expects: $keyId, $amountInPaise, $currencyCode, $orderId, $student, $studentFee
--}}
<script src="https://checkout.razorpay.com/v1/checkout.js"></script>
<script>
document.addEventListener("DOMContentLoaded", function(event) {
    var options = {
        "key": "{{ $keyId }}",
        "amount": "{{ $amountInPaise }}",
        "currency": "{{ $currencyCode }}",
        "name": "{{ $student->school->name }}",
        "description": "Fee Payment for {{ $studentFee->feeGroup->name ?? 'Fee' }}",
        "order_id": "{{ $orderId }}",
        "handler": function (response){
            window.location.href = "{{ route('parent.fees.success') }}";
        },
        "prefill": {
            "name": "{{ $student->guardian_name }}",
            "email": "{{ $student->guardian_email }}",
            "contact": "{{ $student->guardian_phone }}"
        },
        "theme": {
            "color": "#3399cc"
        }
    };
    var rzp1 = new Razorpay(options);

    var payButton = document.getElementById('pay-button');
    if (payButton) {
        payButton.onclick = function(e){
            rzp1.open();
            e.preventDefault();
        }
    }
});
</script>
