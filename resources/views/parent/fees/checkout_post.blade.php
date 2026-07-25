@extends('adminlte::page')
@section('title', 'Redirecting to Payment')
@section('content_header')
<h1>Redirecting to secure payment…</h1>
@stop

@section('content')
<div class="text-center py-5">
    <div class="spinner-border" role="status" aria-hidden="true"></div>
    <p class="mt-3">Please wait while we securely redirect you to complete your payment. Do not close this window.</p>

    {{-- Auto-submitting form-POST for gateways (e.g. PayU) that require it. --}}
    <form id="gateway_post_form" method="POST" action="{{ $action }}">
        @foreach($params as $key => $value)
            <input type="hidden" name="{{ $key }}" value="{{ $value }}">
        @endforeach
        <noscript><button type="submit" class="btn btn-primary">Continue to Payment</button></noscript>
    </form>
</div>
@stop

@section('js')
<script>
    document.getElementById('gateway_post_form').submit();
</script>
@stop
