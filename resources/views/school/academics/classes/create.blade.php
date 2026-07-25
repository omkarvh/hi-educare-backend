@extends('adminlte::page')
@section('title', 'Add ' . term('class'))

@section('content_header')
<div class="tpl-page-head">
    <h3 class="mb-0">Add New @term('class')</h3>
    <small class="text-muted">Create a @term('class', lower: true) and assign its coordinator</small>
</div>
@stop

@section('content')
@include('school.partials._alerts')

<div class="row">
<div class="col-lg-7 mb-3">
<div class="tpl-card no-hover tpl-form">
    <div class="tpl-card-head">
        <h5 class="tpl-card-title"><i class="fas fa-chalkboard"></i> New @term('class')</h5>
    </div>
    <form action="{{ route('school.classes.store') }}" method="POST">
        @csrf
        @include('school.academics.classes._form', ['buttonText' => 'Create ' . term('class')])
    </form>
</div>
</div>
<div class="col-lg-5 mb-3">
    <div class="tpl-card no-hover">
        <div class="tpl-card-body">
            <div class="tpl-aside-title"><div class="tpl-ico is-violet"><i class="fas fa-lightbulb"></i></div> About @terms('class')</div>
            <ul class="tpl-tips">
                <li>The <strong>name</strong> shows everywhere a @term('class', lower: true) is listed — keep it clear (e.g. "Grade 10").</li>
                <li>The <strong>coordinator</strong> oversees all @terms('section', lower: true) and @terms('subject', lower: true) for this @term('class', lower: true).</li>
                <li>After creating, add @terms('section', lower: true) and use <strong>Reorder</strong> on the list to set display order.</li>
            </ul>
        </div>
    </div>
</div>
</div>
@stop
