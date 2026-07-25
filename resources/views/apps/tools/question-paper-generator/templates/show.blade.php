@extends('adminlte::page')
@section('title', $template->name)
@section('content_header')
<div class="row mb-2"><div class="col-sm-6"><h1 class="m-0">{{ $template->name }}</h1></div></div>
@stop
@section('content')
<a href="{{ route('school.apps.qpg.templates.index') }}" class="btn btn-outline-secondary btn-sm mb-3"><i class="fas fa-arrow-left mr-1"></i> Back</a>
{{-- Redirect to preview which is the full-featured view --}}
<script>window.location.href = "{{ route('school.apps.qpg.templates.preview', $template) }}";</script>
@stop
