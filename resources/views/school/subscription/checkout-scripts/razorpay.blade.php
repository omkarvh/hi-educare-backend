{{--
    Razorpay JS-modal checkout for a plan subscription.

    One partial per gateway — SubscriptionController::checkoutPartialFor() only
    offers a gateway once a partial named after it exists here.

    Expects: $keyId, $amountInPaise, $currencyCode, $orderId, $plan, $user, $school
--}}
<script src="https://checkout.razorpay.com/v1/checkout.js"></script>
<script>
    var options = {
        "key": "{{ $keyId }}",
        "amount": "{{ $amountInPaise }}",
        "currency": "{{ $currencyCode }}",
        "name": "{{ config('app.name') }}",
        "description": "Subscription for {{ $plan->name }}",
        "order_id": "{{ $orderId }}",
        "handler": function(response) {
            var btn = document.getElementById('sub-pay-button');
            btn.disabled = true;
            btn.innerText = 'Verifying...';

            fetch("{{ route('school.subscription.verify') }}", {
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
                        window.location.href = "{{ route('school.subscription.success') }}";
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
        "theme": {
            "color": "#4f46e5" {{-- Razorpay popup can't read CSS vars; keep in sync with --tpl-primary --}}
        }
    };
    var rzp1 = new Razorpay(options);
    document.getElementById('sub-pay-button').onclick = function(e) {
        rzp1.open();
        e.preventDefault();
    }
</script>
