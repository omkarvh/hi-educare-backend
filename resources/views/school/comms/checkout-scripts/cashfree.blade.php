{{--
    Cashfree JS SDK v3 checkout for a Communication Wallet top-up.

    Cashfree has no `checkout_url` — it hands back a payment_session_id that the
    SDK opens. That is why this page used to render a Razorpay modal keyed with
    Cashfree credentials and simply fail.

    Opened as a modal so the browser stays on this page: the SDK resolves, and we
    confirm server-side via the same verify endpoint Razorpay uses. Methods that
    navigate away instead (UPI intent, net banking) come back to the return_url
    set in CommsWalletController::createOrder — handled by handleGatewayCallback().

    Expects: $gatewayOrder['payment_session_id'], $gatewayOrder['is_production'], $orderId
--}}
<script src="https://sdk.cashfree.com/js/v3/cashfree.js"></script>
<script>
    (function () {
        var sessionId = @json($gatewayOrder['payment_session_id'] ?? null);
        var btn = document.getElementById('cw-pay-button');

        if (!sessionId) {
            btn.disabled = true;
            btn.innerText = 'Unavailable';
            console.error('Cashfree: no payment_session_id on this order.');
            return;
        }

        var cashfree = Cashfree({
            mode: @json(!empty($gatewayOrder['is_production'])) ? 'production' : 'sandbox'
        });

        function confirmServerSide() {
            btn.disabled = true;
            btn.innerText = 'Verifying...';

            // The browser never states the amount — the server re-fetches the
            // order from Cashfree and credits only what Cashfree confirms.
            fetch("{{ route('school.comms.verify') }}", {
                    method: "POST",
                    headers: {
                        "Content-Type": "application/json",
                        "X-CSRF-TOKEN": "{{ csrf_token() }}"
                    },
                    body: JSON.stringify({
                        order_id: "{{ $orderId }}",
                        payment_data: { order_id: "{{ $orderId }}" }
                    })
                })
                .then(function (res) { return res.json(); })
                .then(function (data) {
                    if (data.success) {
                        window.location.href = "{{ route('school.comms.index') }}";
                        return;
                    }
                    alert("Verification Failed: " + data.message);
                    btn.disabled = false;
                    btn.innerText = 'Pay Now';
                })
                .catch(function (err) {
                    console.error(err);
                    alert("A network error occurred during verification.");
                    btn.disabled = false;
                    btn.innerText = 'Pay Now';
                });
        }

        btn.onclick = function (e) {
            e.preventDefault();

            cashfree.checkout({
                paymentSessionId: sessionId,
                redirectTarget: '_modal'
            }).then(function (result) {
                if (result.error) {
                    alert(result.error.message || 'Payment was cancelled.');
                    return;
                }
                // Both a completed payment and a closed modal land here; the
                // server decides whether anything is actually payable.
                confirmServerSide();
            });
        };
    })();
</script>
