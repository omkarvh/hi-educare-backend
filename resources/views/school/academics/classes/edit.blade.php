@extends('adminlte::page')
@section('title', 'Edit ' . term('class'))

@section('content_header')
<div class="tpl-page-head">
    <h3 class="mb-0">Edit @term('class')</h3>
    <small class="text-muted">Update @term('class', lower: true) name &amp; coordinator</small>
</div>
@stop

@section('content')
@include('school.partials._alerts')

<div class="row">
<div class="col-lg-7 mb-3">
<div class="tpl-card no-hover tpl-form">
    <div class="tpl-card-head">
        <h5 class="tpl-card-title"><i class="fas fa-chalkboard"></i> Edit @term('class'): {{ $class->name }}</h5>
    </div>
    <form action="{{ route('school.classes.update', $class->id) }}" method="POST">
        @csrf
        @method('PUT')
        @include('school.academics.classes._form', ['buttonText' => 'Update ' . term('class')])
    </form>
</div>
</div>
<div class="col-lg-5 mb-3">
    <div class="tpl-card no-hover">
        <div class="tpl-card-body">
            <div class="tpl-aside-title"><div class="tpl-ico is-violet"><i class="fas fa-info-circle"></i></div> Editing a @term('class')</div>
            <ul class="tpl-tips">
                <li>Renaming updates the @term('class', lower: true) <strong>everywhere</strong> — enrolled students stay put.</li>
                <li>Changing the <strong>coordinator</strong> reassigns oversight of this @term('class', lower: true)'s @terms('section', lower: true) and @terms('subject', lower: true).</li>
                <li>Manage its @terms('section', lower: true) from the @terms('section') tab.</li>
            </ul>
        </div>
    </div>
</div>
</div>
@stop
