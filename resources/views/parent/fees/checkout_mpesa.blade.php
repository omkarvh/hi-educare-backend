@extends('layouts.parent')
@section('title', 'M-Pesa Payment')

@section('content')
<div class="row justify-content-center">
    <div class="col-md-6">
        <div class="card card-outline card-success mt-4">
            <div class="card-header text-center">
                <h3 class="card-title w-100">M-Pesa Payment</h3>
            </div>
            <div class="card-body text-center">
                <img src="https://upload.wikimedia.org/wikipedia/commons/thumb/1/15/M-PESA_LOGO-01.svg/512px-M-PESA_LOGO-01.svg.png" alt="M-Pesa Logo" style="height: 60px; margin-bottom: 20px;">
                
                <h4 class="mb-3">Payment Request Sent!</h4>
                
                <p class="text-muted">
                    We have sent a payment prompt to your phone.<br>
                    Please enter your <strong>M-Pesa PIN</strong> on your phone to complete the payment of <strong>{{ $currencySymbol }} {{ number_format($amount, 2) }}</strong>.
                </p>

                <div id="mpesa-loader" class="my-4">
                    <div class="spinner-border text-success" role="status" style="width: 3rem; height: 3rem;">
                        <span class="sr-only">Loading...</span>
                    </div>
                    <p class="mt-2 text-success font-weight-bold" id="mpesa-status-text">Waiting for M-Pesa confirmation...</p>
                </div>

                <div id="mpesa-error-container" class="alert alert-danger" style="display: none;">
                    <i class="fas fa-exclamation-circle"></i> <span id="mpesa-error-message"></span>
                </div>

                <div id="mpesa-actions" style="display: none;" class="mt-4">
                    <a href="{{ route('parent.fees.index') }}" class="btn btn-outline-secondary"><i class="fas fa-arrow-left"></i> Back to Fees</a>
                    <button onclick="window.location.reload();" class="btn btn-success"><i class="fas fa-redo"></i> Try Again</button>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const orderId = "{{ $orderId }}";
        const statusText = document.getElementById('mpesa-status-text');
        const loader = document.getElementById('mpesa-loader');
        const errorContainer = document.getElementById('mpesa-error-container');
        const errorMessage = document.getElementById('mpesa-error-message');
        const actions = document.getElementById('mpesa-actions');
        
        let pollCount = 0;
        const maxPolls = 12; // 60 seconds total
        let consecutiveErrors = 0;

        function showError(message) {
            loader.style.display = 'none';
            errorContainer.style.display = 'block';
            errorMessage.textContent = message;
            actions.style.display = 'block';
        }

        function checkStatus() {
            pollCount++;

            fetch("{{ route('parent.fees.mpesa-status') }}", {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Accept': 'application/json'
                },
                body: JSON.stringify({ order_id: orderId })
            })
            .then(response => response.json())
            .then(data => {
                consecutiveErrors = 0; // reset
                
                if (data.status === 'successful') {
                    window.location.href = "{{ route('parent.fees.success') }}";
                    return;
                }
                
                if (data.status === 'failed' || data.status === 'expired') {
                    showError(data.message || 'Payment was not completed.');
                    return;
                }

                if (pollCount >= maxPolls) {
                    showError("Payment confirmation timed out. If money was deducted, it will be updated shortly.");
                    return;
                }

                // Still pending, poll again
                setTimeout(checkStatus, 5000);
            })
            .catch(error => {
                console.error("M-Pesa polling error:", error);
                consecutiveErrors++;
                
                if (consecutiveErrors >= 3) {
                    showError("Network connection lost. Please check your payment history later.");
                    return;
                }
                
                // Keep trying despite network error
                if (pollCount < maxPolls) {
                    setTimeout(checkStatus, 5000);
                } else {
                    showError("Payment confirmation timed out.");
                }
            });
        }

        // Start polling
        setTimeout(checkStatus, 5000);
    });
</script>
@endsection
