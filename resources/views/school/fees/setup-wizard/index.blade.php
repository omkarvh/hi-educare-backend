@extends('adminlte::page')

@section('title', 'Quick Fee Setup')

@section('content_header')@stop

@section('content')
@include('school.fees.partials.header', ['activeTab' => 'setup-wizard'])

<div class="fw-wrap mx-auto" style="max-width:920px;">
    <div class="mb-3">
        <h3 class="mb-1" style="font-weight:700;color:#0f172a;">
            <i class="fas fa-magic text-primary mr-2"></i>Quick Fee Setup
        </h3>
        <p class="fw-muted mb-0">
            Pick how often you collect tuition, enter the yearly amount, and we'll build the whole
            installment schedule for you. You can fine-tune anything afterwards from Fee Groups.
        </p>
    </div>

    @if(session('error'))
        <div class="alert alert-danger">{{ session('error') }}</div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
        </div>
    @endif

    {{-- Same body the drawer loads; styles + wiring come from the drawer partial,
         which the header @includes on every fees page. --}}
    @include('school.fees.setup-wizard._wizard_body')
</div>
@stop

@section('js')
<script>
    // Full-page fallback: wire the same live preview the drawer uses. Submit here
    // is a normal POST (the controller flash-redirects for non-AJAX requests).
    document.addEventListener('DOMContentLoaded', function () {
        if (window.fswWirePreview) window.fswWirePreview(document.getElementById('fswForm'));
    });
</script>
@stop
