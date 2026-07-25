@extends('adminlte::page')

@section('title', 'Edit PTM')

@section('content_header')
    <h3 class="mt-3"><i class="fas fa-edit text-primary mr-2"></i>Edit Meeting</h3>
@stop

@section('content')
<div class="card card-primary shadow-sm">
    <div class="card-body">
        <form action="{{ route('school.ptm.meetings.update', $meeting) }}" method="POST">
            @csrf @method('PUT')
            @include('school.ptm.meetings._form')
            <hr>
            <button type="submit" class="btn btn-primary"><i class="fas fa-save mr-1"></i> Save Changes</button>
            <a href="{{ route('school.ptm.meetings.show', $meeting) }}" class="btn btn-default">Cancel</a>
        </form>
    </div>
</div>
@stop
