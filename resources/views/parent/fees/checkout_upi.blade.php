@extends('adminlte::page')

@section('title', 'Scan & Pay')

@section('content_header')
    <h1>Complete Payment</h1>
@stop

@section('content')
<div class="container py-4">
    <div class="row justify-content-center">
        <div class="col-md-6">
            <div class="card card-primary card-outline">
                <div class="card-header text-center">
                    <h3><i class="fas fa-qrcode"></i> Scan to Pay</h3>
                </div>
                <div class="card-body text-center">
                    
                    {{-- Error Display Block --}}
                    @if(session('error'))
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <i class="fas fa-exclamation-circle"></i> {{ session('error') }}
                            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                                <span aria-hidden="true">&times;</span>
                            </button>
                        </div>
                    @endif

                    @if($errors->any())
                        <div class="alert alert-danger text-left">
                            <ul class="mb-0">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                    {{-- End Error Block --}}

                    <div class="alert alert-info">
                        <strong>Amount: {{ config('school.currency_symbol', '₹') }}{{ number_format($amount, 2) }}</strong><br>
                        Paying to: {{ $merchantName }} ({{ $upiId }})
                    </div>

                    {{-- QR Code Display --}}
                    <div class="mb-4 border p-3 d-inline-block bg-white rounded">
                        <img src="{{ $qrUrl }}" alt="UPI QR Code" style="width: 250px; height: 250px;">
                    </div>

                    <p class="text-muted text-left">
                        1. Open GPay, PhonePe, or Paytm.<br>
                        2. Scan this QR code.<br>
                        3. Complete the payment.<br>
                        4. <strong>Take a screenshot</strong> and copy the <strong>UTR/Ref No</strong>.
                    </p>

                    <hr>

                    {{-- Upload Form --}}
                    <form action="{{ route('parent.fees.upload-proof') }}" method="POST" enctype="multipart/form-data">
                        @csrf
                        <input type="hidden" name="order_id" value="{{ $orderId }}">
                        
                        <div class="text-left">
                            <div class="form-group">
                                <label>Enter UTR / Transaction Reference No <span class="text-danger">*</span></label>
                                <input type="text" name="transaction_ref" class="form-control @error('transaction_ref') is-invalid @enderror" required placeholder="e.g. 123456789012" value="{{ old('transaction_ref') }}">
                            </div>

                            <div class="form-group">
                                <label>Upload Payment Screenshot <span class="text-danger">*</span></label>
                                <div class="custom-file">
                                    <input type="file" class="custom-file-input @error('proof_file') is-invalid @enderror" id="proof_file" name="proof_file" required accept="image/*,application/pdf">
                                    <label class="custom-file-label" for="proof_file">Choose file...</label>
                                </div>
                                <small class="form-text text-muted">Max size: 5MB. Formats: JPG, PNG, PDF</small>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-success btn-lg btn-block mt-4">
                            <i class="fas fa-upload"></i> Submit Payment Proof
                        </button>
                    </form>

                </div>
            </div>
        </div>
    </div>
</div>
@stop

@section('js')
<script>
    // Name of file in input
    $(".custom-file-input").on("change", function() {
        var fileName = $(this).val().split("\\").pop();
        $(this).siblings(".custom-file-label").addClass("selected").html(fileName);
    });
</script>
@stop