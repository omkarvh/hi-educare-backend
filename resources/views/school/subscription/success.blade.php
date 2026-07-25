@extends('adminlte::page')
@section('title', 'Payment Successful')
@section('content_header')<h3>Payment Successful</h3>@stop

@section('content')
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="tpl-card">
                <div class="tpl-card-body text-center py-5">
                    <div class="tpl-ico is-green mx-auto mb-3" style="width:64px; height:64px; font-size:1.8rem;"><i class="fas fa-check-circle"></i></div>
                    <h4 class="font-weight-bold" style="color: var(--tpl-text);">Thank You!</h4>
                    <p class="lead">{{ $message }}</p>
                    <p class="text-muted">You will be automatically redirected to your dashboard in 10 seconds.</p>
                    <a href="{{ route('school.dashboard') }}" class="btn tpl-btn-primary"><i class="fas fa-home mr-1"></i> Go to Dashboard Now</a>
                </div>
            </div>
        </div>
    </div>
@stop

@section('js')
<script>
    // Redirect the user to the dashboard after 10 seconds
    setTimeout(function () {
        window.location.href = "{{ route('school.dashboard') }}";
    }, 10000);
</script>
@stop
