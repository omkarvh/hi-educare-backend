@extends('adminlte::page')

@section('title', 'Schedule PTM')

@section('content_header')
    <h3 class="mt-3"><i class="fas fa-handshake text-primary mr-2"></i>Schedule a Parent–Teacher Meeting</h3>
@stop

@section('content')
<div class="card card-primary shadow-sm">
    <div class="card-body">
        <form action="{{ route('school.ptm.meetings.store') }}" method="POST">
            @csrf
            @include('school.ptm.meetings._form')
            <hr>
            <button type="submit" class="btn btn-primary"><i class="fas fa-check mr-1"></i> Create Meeting</button>
            <a href="{{ route('school.ptm.meetings.index') }}" class="btn btn-default">Cancel</a>
        </form>
    </div>
</div>
@stop
