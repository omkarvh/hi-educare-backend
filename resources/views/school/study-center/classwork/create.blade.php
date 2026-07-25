@extends('adminlte::page')

@section('title', 'Create Entry')

@section('plugins.Summernote', true)
@section('plugins.BsCustomFileInput', true)

@section('content_header')
    <h3>Create Classwork / Logbook Entry</h3>
@stop

@section('content')
    @include('school.partials._alerts')
    <div class="card">
        <form action="{{ route('school.study-center.classwork.store') }}" method="POST" enctype="multipart/form-data">
            @csrf
            <div class="card-body">
                @include('school.study-center.classwork._form')
            </div>
            <div class="card-footer">
                <button type="submit" class="btn btn-primary">Create Entry</button>
            </div>
        </form>
    </div>
@stop
