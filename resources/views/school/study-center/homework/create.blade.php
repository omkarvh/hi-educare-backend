@extends('adminlte::page')
@section('title', 'Create Homework')
@section('content_header')<h3>Create New Homework</h3>@stop
@section('content')
    @include('school.partials._alerts')
    <div class="card">
        <form action="{{ route('school.study-center.homework.store') }}" method="POST" enctype="multipart/form-data">
            @csrf
            <div class="card-body">
                {{-- Pass the teachers variable to the form --}}
                @include('school.study-center.homework._form', ['classes' => $classes, 'teachers' => $teachers])
            </div>
            <div class="card-footer"><button type="submit" class="btn btn-primary">Create Homework</button></div>
        </form>
    </div>
@stop