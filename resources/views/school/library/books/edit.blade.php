@extends('adminlte::page')

@section('title', 'Edit Book')
@section('plugins.Toastr', true)

@section('content_header')
<div class="tpl-page-head d-flex flex-wrap justify-content-between align-items-center">
    <div>
        <h3 class="mb-0">Edit Book</h3>
        <small class="text-muted">{{ $book->title }}</small>
    </div>
    <a href="{{ route('school.library.books.show', $book) }}" class="btn tpl-btn-ghost">
        <i class="fas fa-eye mr-1"></i> View Book
    </a>
</div>
@stop

@section('content')
@include('school.partials._alerts')

<div class="tpl-card no-hover tpl-form">
    <div class="tpl-card-head">
        <h5 class="tpl-card-title"><i class="fas fa-book"></i> Book Details</h5>
        <span class="tpl-chip is-indigo">{{ $book->available_quantity }} of {{ $book->quantity }} available</span>
    </div>
    <form action="{{ route('school.library.books.update', $book) }}" method="POST" enctype="multipart/form-data">
        @method('PUT')
        @include('school.library.books._form', ['buttonText' => 'Update Book'])
    </form>
</div>
@stop
