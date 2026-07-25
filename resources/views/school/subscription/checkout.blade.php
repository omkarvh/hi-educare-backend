@extends('adminlte::page')
@section('title', 'Complete Payment')
@section('content_header')<h3>Complete Payment</h3>@stop

@section('content')
<div class="row justify-content-center">
    <div class="col-md-6">
        <div class="tpl-card">
            <div class="tpl-card-head">
                <div class="tpl-card-title"><i class="fas fa-credit-card"></i> Order Summary</div>
                <span class="tpl-chip is-blue">Razorpay</span>
            </div>
            <div class="tpl-card-body text-center">
                <div class="tpl-ico mx-auto mb-3" style="width:56px; height:56px; font-size:1.5rem;"><i class="fas fa-file-invoice-dollar"></i></div>
                <h4 class="font-weight-bold mb-1" style="color: var(--tpl-text);">{{ $plan->name }}</h4>
                {{-- Use dynamic symbol and amount --}}
                <div class="h2 font-weight-bold mb-3" style="color: var(--tpl-primary);">{{ $currencySymbol }}{{ number_format($amountInPaise / 100, 2) }}</div>
                <p class="text-muted">Click the button below to complete your payment securely with Razorpay.</p>
                <button id="rzp-button1" class="btn tpl-btn-primary btn-lg px-5"><i class="fas fa-lock mr-2"></i>Pay Now</button>
                <p class="text-muted small mt-3 mb-0"><i class="fas fa-shield-alt mr-1"></i> Payments are processed securely by Razorpay.</p>
            </div>
        </div>
        <div class="text-center mt-3">
            <a href="{{ route('school.subscription.index') }}" class="text-muted">Cancel and go back</a>
        </div>
    </div>
</div>

<script src="https://checkout.razorpay.com/v1/checkout.js"></script>
<script>
    var options = {
        "key": "{{ $keyId }}", // Use variable from controller
        "amount": "{{ $amountInPaise }}",
        "currency": "{{ $currencyCode }}", // Use variable from controller
        "name": "{{ config('app.name') }}",
        "description": "Subscription for {{ $plan->name }}",
        "order_id": "{{ $orderId }}",
        "handler": function(response) {
            // Instant Verification: Call backend to confirm payment and activate subscription
            document.getElementById('rzp-button1').disabled = true;
            document.getElementById('rzp-button1').innerText = 'Verifying...';

            fetch("{{ route('school.subscription.verify') }}", {
                    method: "POST",
                    headers: {
                        "Content-Type": "application/json",
                        "X-CSRF-TOKEN": "{{ csrf_token() }}"
                    },
                    body: JSON.stringify({
                        provider: 'razorpay',
                        order_id: response.razorpay_order_id,
                        payment_data: response
                    })
                })
                .then(function(res) {
                    return res.json();
                })
                .then(function(data) {
                    if (data.success) {
                        alert(data.message);
                        window.location.href = "{{ route('school.subscription.success') }}";
                    } else {
                        alert("Verification Failed: " + data.message);
                        document.getElementById('rzp-button1').disabled = false;
                        document.getElementById('rzp-button1').innerText = 'Pay Now';
                    }
                })
                .catch(function(err) {
                    console.error(err);
                    alert("A network error occurred during verification.");
                    document.getElementById('rzp-button1').disabled = false;
                    document.getElementById('rzp-button1').innerText = 'Pay Now';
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
    document.getElementById('rzp-button1').onclick = function(e) {
        rzp1.open();
        e.preventDefault();
    }
</script>
@stop
