@extends('adminlte::page')

@section('title', 'Settings Center')

@section('content_header')
    <h1 class="text-muted"><i class="fas fa-cogs"></i> Settings Center</h1>
@stop

@section('content')
    <div class="callout callout-info d-flex align-items-center" style="gap:14px;">
        <i class="fas fa-sliders-h fa-2x text-info"></i>
        <div>
            <h5 class="mb-1">Opening the Settings Command Center…</h5>
            <p class="mb-0 text-muted">
                If the panel didn't slide in,
                <a href="#settings" data-hub-open>click here to open it</a>.
            </p>
        </div>
    </div>
@stop

@section('js')
<script>
    // The command-center shell (injected site-wide by the layout) opens itself
    // from the URL hash. Ensure a hash is present so a bare visit opens it.
    (function () {
        if (!location.hash || location.hash === '#') {
            location.hash = '#settings';
        }
        window.dispatchEvent(new HashChangeEvent('hashchange'));
    })();
</script>
@stop
