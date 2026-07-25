@extends('adminlte::page')

@section('title', 'Add New Category')

@section('content_header')
<div class="tpl-page-head">
    <h3 class="mb-0">Add New Student Category</h3>
    <small class="text-muted">Tag students by category</small>
</div>
@stop

@section('content')
@include('school.partials._alerts')

<div class="row">
<div class="col-lg-7 mb-3">
<div class="tpl-card no-hover tpl-form">
    <div class="tpl-card-head">
        <h5 class="tpl-card-title"><i class="fas fa-tags"></i> New Category</h5>
    </div>
    <form action="{{ route('school.student-categories.store') }}" method="POST">
        @csrf
        @include('school.student.categories._form', ['buttonText' => 'Create Category'])
    </form>
</div>
</div>
<div class="col-lg-5 mb-3">
    <div class="tpl-card no-hover">
        <div class="tpl-card-body">
            <div class="tpl-aside-title"><div class="tpl-ico is-violet"><i class="fas fa-lightbulb"></i></div> About categories</div>
            <ul class="tpl-tips">
                <li>Categories tag students for <strong>reports, quotas and concessions</strong>.</li>
                <li>Typical values: <strong>General, OBC, SC, ST, EWS</strong> — match what your board expects.</li>
                <li>Once created, pick a category on the student's admission form.</li>
            </ul>
        </div>
    </div>
</div>
</div>
@stop
