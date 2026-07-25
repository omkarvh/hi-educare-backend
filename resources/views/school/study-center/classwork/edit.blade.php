@extends('adminlte::page')

@section('title', 'Edit Entry')

@section('plugins.Summernote', true)
@section('plugins.BsCustomFileInput', true)

@section('content_header')
    <h3>Edit Classwork / Logbook Entry</h3>
@stop

@section('content')
    @include('school.partials._alerts')
    <div class="card">
        <form action="{{ route('school.study-center.classwork.update', $classwork->id) }}" method="POST" enctype="multipart/form-data">
            @csrf
            @method('PUT')
            <div class="card-body">
                @include('school.study-center.classwork._form', ['classwork' => $classwork])
            </div>
            <div class="card-footer">
                <button type="submit" class="btn btn-primary">Update Entry</button>
            </div>
        </form>
    </div>
@stop
