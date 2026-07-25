@extends('adminlte::page')

@section('title', 'Schedule New Class')

@section('content_header')
    <h3>Schedule New Class</h3>
@stop

@section('content')
    @include('school.partials._alerts')
    <div class="card">
        <form action="{{ route('school.study-center.live-classes.store') }}" method="POST">
            @csrf
            <div class="card-body">
                @include('school.study-center.live-classes._form')
            </div>
            <div class="card-footer">
                <button type="submit" class="btn btn-primary">Schedule Class</button>
            </div>
        </form>
    </div>
@stop
