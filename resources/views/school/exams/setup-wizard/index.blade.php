@extends('adminlte::page')

@section('title', 'Quick Exam Setup')

@section('content_header')@stop

@section('content')
@include('school.exams.partials.header', ['activeTab' => 'setup-wizard'])

<div class="mx-auto" style="max-width:960px;">
    <div class="mb-3">
        <h3 class="mb-1" style="font-weight:700;color:#0f172a;">
            <i class="fas fa-magic text-primary mr-2"></i>Quick Exam Setup
        </h3>
        <p class="ew-muted mb-0">
            Create the exam, choose how marks are split, pick the classes, and we'll generate the
            whole mark setup for every subject. You can fine-tune anything afterwards from
            Schedule &amp; Marks Setup.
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

    @include('school.exams.setup-wizard._wizard_body')
</div>
@stop

@section('js')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        var form = document.getElementById('eswForm');
        if (window.eswWirePreview) window.eswWirePreview(form);
        // Native (full-page) submit: convert builder rows into components[] first.
        if (form) form.addEventListener('submit', function () {
            if (window.eswInjectComponents) window.eswInjectComponents(form);
        });
    });
</script>
@stop
