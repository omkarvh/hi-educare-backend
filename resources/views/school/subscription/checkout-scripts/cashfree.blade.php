{{--
    Cashfree JS SDK v3 checkout for a plan subscription.

    Cashfree returns a payment_session_id rather than a checkout_url, so it needs
    its own SDK — this page previously rendered the Razorpay modal keyed with
    Cashfree credentials, which could never complete.

    Expects: $gatewayOrder['payment_session_id'], $gatewayOrder['is_production'], $orderId
--}}
<script src="https://sdk.cashfree.com/js/v3/cashfree.js"></script>
<script>
    (function () {
        var sessionId = @json($gatewayOrder['payment_session_id'] ?? null);
        var btn = document.getElementById('sub-pay-button');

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
            // order from Cashfree and activates only what Cashfree confirms.
            fetch("{{ route('school.subscription.verify') }}", {
                    method: "POST",
                    headers: {
                        "Content-Type": "application/json",
                        "X-CSRF-TOKEN": "{{ csrf_token() }}"
                    },
                    body: JSON.stringify({
                        provider: 'Cashfree',
                        order_id: "{{ $orderId }}",
                        payment_data: { order_id: "{{ $orderId }}" }
                    })
                })
                .then(function (res) { return res.json(); })
                .then(function (data) {
                    if (data.success) {
                        window.location.href = "{{ route('school.subscription.success') }}";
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
                confirmServerSide();
            });
        };
    })();
</script>
