@extends('adminlte::page')

@section('title', 'Register Asset')

@section('content_header')@stop

@section('content')
@include('school.asset.partials.header', ['activeTab' => 'assets'])

<form action="{{ route('school.assets.assets.store') }}" method="POST" enctype="multipart/form-data">
    @csrf
    @include('school.asset.assets._form')
    <div class="card">
        <div class="card-body d-flex justify-content-end">
            <a href="{{ route('school.assets.assets.index') }}" class="btn btn-secondary mr-2">Cancel</a>
            <button class="btn btn-ast-primary"><i class="fas fa-save mr-1"></i> Register Asset</button>
        </div>
    </div>
</form>
@stop
