{{--
    Razorpay JS-modal checkout for a Communication Wallet top-up.

    One partial per gateway: the shell (checkout.blade.php) knows nothing about
    any specific provider, and CommsWalletController::checkoutPartialFor() only
    offers a gateway once a partial named after it exists here.

    Expects: $keyId, $amountInPaise, $currencyCode, $orderId, $user, $school
--}}
<script src="https://checkout.razorpay.com/v1/checkout.js"></script>
<script>
    var options = {
        "key": "{{ $keyId }}",
        "amount": "{{ $amountInPaise }}",
        "currency": "{{ $currencyCode }}",
        "name": "{{ config('app.name') }}",
        "description": "Communication Wallet Top-up",
        "order_id": "{{ $orderId }}",
        "handler": function(response) {
            var btn = document.getElementById('cw-pay-button');
            btn.disabled = true;
            btn.innerText = 'Verifying...';

            fetch("{{ route('school.comms.verify') }}", {
                    method: "POST",
                    headers: {
                        "Content-Type": "application/json",
                        "X-CSRF-TOKEN": "{{ csrf_token() }}"
                    },
                    body: JSON.stringify({
                        provider: 'Razorpay',
                        order_id: response.razorpay_order_id,
                        payment_data: response
                    })
                })
                .then(function(res) { return res.json(); })
                .then(function(data) {
                    if (data.success) {
                        window.location.href = "{{ route('school.comms.index') }}";
                        return;
                    }
                    alert("Verification Failed: " + data.message);
                    btn.disabled = false;
                    btn.innerText = 'Pay Now';
                })
                .catch(function(err) {
                    console.error(err);
                    alert("A network error occurred during verification.");
                    btn.disabled = false;
                    btn.innerText = 'Pay Now';
                });
        },
        "prefill": {
            "name": "{{ $user->name }}",
            "email": "{{ $user->email }}",
            "contact": "{{ $school->phone ?? '' }}"
        },
        "theme": { "color": "#4f46e5" }
    };
    var rzp1 = new Razorpay(options);
    document.getElementById('cw-pay-button').onclick = function(e) {
        rzp1.open();
        e.preventDefault();
    }
</script>
