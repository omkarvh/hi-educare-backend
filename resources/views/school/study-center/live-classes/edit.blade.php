@extends('adminlte::page')

@section('title', 'Edit Live Class')

@section('content_header')
    <h3>Edit Live Class</h3>
@stop

@section('content')
    @include('school.partials._alerts')

    @if($liveClass->isRecurring())
        <div class="alert alert-info border-0 shadow-sm d-flex align-items-start" role="alert">
            <i class="fas fa-redo-alt mr-2 mt-1"></i>
            <div>
                This class is part of a <strong>recurring series</strong>. Changes you save here apply to
                <strong>this occurrence only</strong> — other classes in the series are not affected.
            </div>
        </div>
    @endif

     <div class="card">
        <form action="{{ route('school.study-center.live-classes.update', $liveClass) }}" method="POST">
            @csrf
            @method('PUT')
            <div class="card-body">
                @include('school.study-center.live-classes._form', ['liveClass' => $liveClass])
            </div>
            <div class="card-footer">
                <button type="submit" class="btn btn-primary">Update Class</button>
            </div>
        </form>
    </div>
@stop
