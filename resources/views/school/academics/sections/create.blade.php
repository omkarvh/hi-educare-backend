@extends('adminlte::page')
@section('title', 'Add ' . term('section'))

@section('content_header')
<div class="tpl-page-head">
    <h3 class="mb-0">Add New @term('section')</h3>
    <small class="text-muted">Create one or many @terms('section', lower: true) for a @term('class', lower: true)</small>
</div>
@stop

@section('content')
@include('school.partials._alerts')

<div class="row">
    <div class="col-lg-7 mb-3">
        <div class="tpl-card no-hover tpl-form">
            <div class="tpl-card-head">
                <h5 class="tpl-card-title"><i class="fas fa-users"></i> New @term('section')</h5>
            </div>
            <form action="{{ route('school.sections.store') }}" method="POST">
                @csrf
                @include('school.academics.sections._form', ['buttonText' => 'Create ' . term('section')])
            </form>
        </div>
    </div>
    <div class="col-lg-5 mb-3">
        <div class="tpl-card no-hover">
            <div class="tpl-card-body">
                <div class="tpl-aside-title"><div class="tpl-ico is-violet"><i class="fas fa-magic"></i></div> Quick creation guide</div>
                <ul class="tpl-tips">
                    <li><strong>Single @term('section', lower: true)</strong> — just type the name (e.g. <strong>A</strong> or <strong>Rose</strong>).</li>
                    <li><strong>Batch creation</strong> — separate names with a comma. Typing <strong>A, B, C</strong> instantly generates three @terms('section', lower: true).</li>
                    <li><strong>Safe input</strong> — extra spaces are trimmed, formatting is fixed, and duplicates are blocked automatically.</li>
                </ul>
            </div>
        </div>
    </div>
</div>
@stop
