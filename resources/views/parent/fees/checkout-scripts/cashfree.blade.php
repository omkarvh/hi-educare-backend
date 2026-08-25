{{--
    Cashfree JS SDK v3 checkout for a parent fee payment.

    Until now Cashfree only worked in the Flutter app (which runs the native SDK
    off payment_session_id); on the web the parent just saw "Please follow the
    payment instructions" and had no way to pay.

    Crediting is done by the signed Cashfree webhook, matching the Razorpay
    partial — this page only sends the parent to the success screen.

    Expects: $gatewayOrder['payment_session_id'], $gatewayOrder['is_production']
--}}
<script src="https://sdk.cashfree.com/js/v3/cashfree.js"></script>
<script>
document.addEventListener("DOMContentLoaded", function () {
    var sessionId = @json($gatewayOrder['payment_session_id'] ?? null);
    var payButton = document.getElementById('pay-button');

    if (!payButton) {
        return;
    }

    if (!sessionId) {
        payButton.disabled = true;
        console.error('Cashfree: no payment_session_id on this order.');
        return;
    }

    var cashfree = Cashfree({
        mode: @json(!empty($gatewayOrder['is_production'])) ? 'production' : 'sandbox'
    });

    payButton.onclick = function (e) {
        e.preventDefault();

        cashfree.checkout({
            paymentSessionId: sessionId,
            redirectTarget: '_modal'
        }).then(function (result) {
            if (result.error) {
                alert(result.error.message || 'Payment was cancelled.');
                return;
            }
            window.location.href = "{{ route('parent.fees.success') }}";
        });
    };
});
</script>
