@extends('adminlte::page')
@section('title', 'Edit ' . term('section'))

@section('content_header')
<div class="tpl-page-head">
    <h3 class="mb-0">Edit @term('section')</h3>
    <small class="text-muted">Update @term('section', lower: true) name, @term('class', lower: true) &amp; in-charge</small>
</div>
@stop

@section('content')
@include('school.partials._alerts')

<div class="row">
    <div class="col-lg-7 mb-3">
        <div class="tpl-card no-hover tpl-form">
            <div class="tpl-card-head">
                <h5 class="tpl-card-title"><i class="fas fa-users"></i> Edit @term('section'): {{ $section->name }}</h5>
            </div>
            <form action="{{ route('school.sections.update', $section->id) }}" method="POST">
                @csrf
                @method('PUT')
                @include('school.academics.sections._form', ['buttonText' => 'Update ' . term('section')])
            </form>
        </div>
    </div>
    <div class="col-lg-5 mb-3">
        <div class="tpl-card no-hover">
            <div class="tpl-card-body">
                <div class="tpl-aside-title"><div class="tpl-ico is-violet"><i class="fas fa-info-circle"></i></div> Editing a @term('section')</div>
                <ul class="tpl-tips">
                    <li>Moving a @term('section', lower: true) to another <strong>@term('class', lower: true)</strong> keeps its students and history.</li>
                    <li>The <strong>in-charge</strong> is the teacher responsible for this @term('section', lower: true).</li>
                    <li>Batch creation is only for new @terms('section', lower: true) — here you edit one at a time.</li>
                </ul>
            </div>
        </div>
    </div>
</div>
@stop
