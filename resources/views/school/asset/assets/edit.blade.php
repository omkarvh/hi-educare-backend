@extends('adminlte::page')

@section('title', 'Edit Asset')

@section('content_header')@stop

@section('content')
@include('school.asset.partials.header', ['activeTab' => 'assets'])

<form action="{{ route('school.assets.assets.update', $asset) }}" method="POST" enctype="multipart/form-data">
    @csrf @method('PUT')
    @include('school.asset.assets._form')
    <div class="card">
        <div class="card-body d-flex justify-content-between">
            <a href="{{ route('school.assets.assets.show', $asset) }}" class="btn btn-secondary">Cancel</a>
            <button class="btn btn-ast-primary"><i class="fas fa-save mr-1"></i> Update Asset</button>
        </div>
    </div>
</form>
@stop
