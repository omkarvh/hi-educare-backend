@extends('adminlte::page')

@section('title', 'Edit Question')

@section('content_header')
<div class="tpl-page-head">
    <h3 class="mb-0">Edit Question</h3>
    <small class="text-muted">
        {{ $question->code }}
        @if($question->usage_count > 0)
            · used on {{ $question->usage_count }} {{ Str::plural('paper', $question->usage_count) }}
        @endif
    </small>
</div>
@stop

@section('content')
@include('school.partials._alerts')

@if($question->usage_count > 0)
    <div class="alert alert-warning">
        <i class="fas fa-exclamation-triangle mr-1"></i>
        This question is already on {{ $question->usage_count }} {{ Str::plural('paper', $question->usage_count) }}.
        Changing the answer will not re-score attempts that have already been submitted — use
        <strong>Re-grade</strong> on the exam's results page for that.
    </div>
@endif

<div class="tpl-card no-hover tpl-form">
    <div class="tpl-card-head">
        <h5 class="tpl-card-title"><i class="fas fa-question-circle"></i> Edit Question</h5>
    </div>
    <form action="{{ route('school.online-exam.question-bank.update', $question) }}" method="POST" enctype="multipart/form-data">
        @method('PUT')
        @include('school.exam.question_bank._form', ['buttonText' => 'Update & publish'])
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
