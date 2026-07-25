@extends('adminlte::page')

@section('title', 'New Lesson Plan')

@section('content_header')
    <h3 class="mt-3"><i class="fas fa-clipboard-list text-primary mr-2"></i>New Lesson Plan</h3>
@stop

@section('content')
<div class="card card-primary shadow-sm">
    <div class="card-body">
        <form action="{{ route('school.lesson-plans.plans.store') }}" method="POST">
            @csrf
            @include('school.lesson-plans.plans._form')
            <hr>
            <button type="submit" name="action" value="save" class="btn btn-secondary"><i class="fas fa-save mr-1"></i> Save draft</button>
            <button type="submit" name="action" value="submit" class="btn btn-primary"><i class="fas fa-paper-plane mr-1"></i> Save &amp; submit for review</button>
            <a href="{{ route('school.lesson-plans.plans.index') }}" class="btn btn-default">Cancel</a>
        </form>
    </div>
</div>
@stop
