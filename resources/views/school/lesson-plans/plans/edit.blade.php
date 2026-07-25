@extends('adminlte::page')

@section('title', 'Edit Lesson Plan')

@section('content_header')
    <h3 class="mt-3"><i class="fas fa-edit text-primary mr-2"></i>Edit Lesson Plan</h3>
@stop

@section('content')
<div class="card card-primary shadow-sm">
    <div class="card-body">
        @if($plan->status === 'rejected')
            <div class="alert alert-warning"><i class="fas fa-undo mr-1"></i> This plan was returned for revision. Address the reviewer's comments (shown on the plan page), then resubmit.</div>
        @endif
        <form action="{{ route('school.lesson-plans.plans.update', $plan) }}" method="POST">
            @csrf
            @method('PUT')
            @include('school.lesson-plans.plans._form')
            <hr>
            <button type="submit" name="action" value="save" class="btn btn-secondary"><i class="fas fa-save mr-1"></i> Save draft</button>
            <button type="submit" name="action" value="submit" class="btn btn-primary"><i class="fas fa-paper-plane mr-1"></i> Save &amp; submit for review</button>
            <a href="{{ route('school.lesson-plans.plans.show', $plan) }}" class="btn btn-default">Cancel</a>
        </form>
    </div>
</div>
@stop
