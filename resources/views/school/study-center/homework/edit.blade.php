@extends('adminlte::page')
@section('title', 'Edit Homework')
@section('content_header')<h3>Edit Homework: {{ $homework->title }}</h3>@stop
@section('content')
    @include('school.partials._alerts')
    <div class="card">
        <form action="{{ route('school.study-center.homework.update', $homework) }}" method="POST" enctype="multipart/form-data">
            @csrf
            @method('PUT')
            <div class="card-body">
                {{-- Pass all necessary variables to the form --}}
                @include('school.study-center.homework._form', ['homework' => $homework, 'classes' => $classes, 'teachers' => $teachers])
            </div>
            <div class="card-footer"><button type="submit" class="btn btn-primary">Update Homework</button></div>
        </form>
    </div>
@stop