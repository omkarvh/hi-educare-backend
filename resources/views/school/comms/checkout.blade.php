@extends('adminlte::page')
@section('title', 'Complete Top-up')

@section('content_header')
<div class="d-flex flex-wrap align-items-center justify-content-between" style="row-gap: 10px;">
    <div>
        <h3 class="mb-0">Complete Top-up</h3>
        <small class="text-muted">Communication Wallet</small>
    </div>
    <a href="{{ route('school.comms.index') }}" class="btn cwc-btn-ghost">
        <i class="fas fa-arrow-left mr-1"></i> Back to Wallet
    </a>
</div>
@stop

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-5 col-md-7">
        <div class="cwc-card">
            <div class="cwc-body">
                <div class="cwc-ico"><i class="fas fa-wallet"></i></div>
                <div class="cwc-title">Communication Wallet Top-up</div>
                <div class="cwc-amt-label">Amount to pay</div>
                <div class="cwc-amount">{{ $currencySymbol }}{{ number_format($amountInPaise / 100, 2) }}</div>
                <p class="cwc-sub">Click the button below to complete your payment securely.</p>
                <button id="rzp-button1" class="btn cwc-btn-primary btn-block">
                    <i class="fas fa-lock fa-sm mr-1"></i> Pay Now
                </button>
                <a href="{{ route('school.comms.index') }}" class="cwc-cancel">Cancel and return to wallet</a>
            </div>
            <div class="cwc-foot">
                <i class="fas fa-shield-alt mr-1"></i> Secured by Razorpay — the balance is credited automatically after payment.
            </div>
        </div>
    </div>
</div>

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
            document.getElementById('rzp-button1').disabled = true;
            document.getElementById('rzp-button1').innerText = 'Verifying...';

            fetch("{{ route('school.comms.verify') }}", {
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
                .then(function(res) { return res.json(); })
                .then(function(data) {
                    if (data.success) {
                        alert(data.message);
                        window.location.href = "{{ route('school.comms.index') }}";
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
        "theme": { "color": "#4f46e5" }
    };
    var rzp1 = new Razorpay(options);
    document.getElementById('rzp-button1').onclick = function(e) {
        rzp1.open();
        e.preventDefault();
    }
</script>
@stop

@section('css')
<style>
/* Checkout — shared tpl-* admin design language */
.cwc-card {
    background: #fff;
    border: 1px solid var(--tpl-border);
    border-radius: 10px;
    overflow: hidden;
    margin-top: 24px;
}
.cwc-body { padding: 32px 28px 24px; text-align: center; }
.cwc-ico {
    width: 56px; height: 56px;
    margin: 0 auto 14px;
    border-radius: 50%;
    background: var(--tpl-primary-soft); color: var(--tpl-primary);
    display: flex; align-items: center; justify-content: center;
    font-size: 22px;
}
.cwc-title { font-weight: 700; font-size: 17px; color: var(--tpl-text); margin-bottom: 18px; }
.cwc-amt-label {
    font-size: 11.5px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: .5px;
    color: var(--tpl-text-3);
}
.cwc-amount { font-size: 34px; font-weight: 700; color: var(--tpl-text); line-height: 1.2; margin-bottom: 10px; }
.cwc-sub { font-size: 13.5px; color: var(--tpl-text-3); margin-bottom: 20px; }
.cwc-btn-primary {
    background: var(--tpl-grad);
    color: #fff !important;
    border: none;
    font-weight: 600;
    border-radius: 8px;
    padding: 11px 18px;
    box-shadow: 0 2px 8px var(--tpl-primary-shadow);
    transition: box-shadow .15s ease, filter .15s ease;
}
.cwc-btn-primary:hover:not(:disabled) { filter: brightness(1.06); box-shadow: 0 4px 14px var(--tpl-primary-shadow-lg); }
.cwc-btn-primary:disabled { opacity: .7; }
.cwc-btn-ghost {
    background: #fff;
    color: var(--tpl-text-2) !important;
    border: 1px solid var(--tpl-border-strong);
    border-radius: 8px;
    padding: 8px 14px;
    transition: background-color .15s ease, border-color .15s ease;
}
.cwc-btn-ghost:hover { background: var(--tpl-bg-soft); border-color: var(--tpl-text-muted); }
.cwc-cancel {
    display: inline-block;
    margin-top: 12px;
    font-size: 13px;
    color: var(--tpl-text-3);
}
.cwc-cancel:hover { color: var(--tpl-primary); }
.cwc-foot {
    padding: 12px 16px;
    border-top: 1px solid var(--tpl-divider);
    background: var(--tpl-bg-soft);
    font-size: 12px;
    color: var(--tpl-text-3);
    text-align: center;
}
.cwc-foot i { color: var(--tpl-green-2); }
</style>
@stop
