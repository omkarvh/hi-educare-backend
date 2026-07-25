@extends('adminlte::page')

@section('title', 'Add New Book')
@section('plugins.Toastr', true)

@section('content_header')
<div class="tpl-page-head">
    <h3 class="mb-0">Add New Book</h3>
    <small class="text-muted">Search by ISBN to fill the details automatically, or enter them by hand</small>
</div>
@stop

@section('content')
@include('school.partials._alerts')

<div class="tpl-card no-hover tpl-form">
    <div class="tpl-card-head">
        <h5 class="tpl-card-title"><i class="fas fa-book-medical"></i> Book Details</h5>
    </div>
    <form action="{{ route('school.library.books.store') }}" method="POST" enctype="multipart/form-data">
        @include('school.library.books._form', ['buttonText' => 'Add Book'])
    </form>
</div>
@stop
