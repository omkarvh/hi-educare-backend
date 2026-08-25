@extends('adminlte::page')

@section('title', 'Add New Question')

@section('content_header')
<div class="tpl-page-head">
    <h3 class="mb-0">Add New Question</h3>
    <small class="text-muted">Nine question types — the form adapts to the one you pick</small>
</div>
@stop

@section('content')
@include('school.partials._alerts')

<div class="tpl-card no-hover tpl-form">
    <div class="tpl-card-head">
        <h5 class="tpl-card-title"><i class="fas fa-question-circle"></i> New Question</h5>
    </div>
    {{-- enctype matters: the form now carries attachments. --}}
    <form action="{{ route('school.online-exam.question-bank.store') }}" method="POST" enctype="multipart/form-data">
        @include('school.exam.question_bank._form', ['buttonText' => 'Save & publish'])
    </form>
</div>
@stop

@section('css')
<link href="{{ asset('local-cdn-cache/cdn-jsdelivr-net-summernote-bs4.min.css') }}" rel="stylesheet">
<link href="{{ asset('local-cdn-cache/katex/katex.min.css') }}" rel="stylesheet">
@stop

@section('js')
<script src="{{ asset('local-cdn-cache/cdn-jsdelivr-net-summernote-bs4.min.js') }}"></script>
@include('school.exam.question_bank._form_scripts')
@stop
