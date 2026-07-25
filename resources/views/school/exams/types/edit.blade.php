@extends('adminlte::page')

@section('title', 'Edit Exam Type')

@section('content_header')
<div class="tpl-page-head">
    <h3 class="mb-0">Edit Exam Type</h3>
    <small class="text-muted">{{ $examType->name }}</small>
</div>
@stop

@section('content')
@include('school.partials._alerts')

<div class="row">
    <div class="col-lg-7 mb-3">
        <div class="tpl-card no-hover tpl-form">
            <div class="tpl-card-head">
                <h5 class="tpl-card-title"><i class="fas fa-tags"></i> Exam Type Details</h5>
            </div>
            <form action="{{ route('school.exam-types.update', $examType) }}" method="POST">
                @csrf
                @method('PUT')
                @include('school.exams.types._form', ['buttonText' => 'Update Exam Type'])
            </form>
        </div>
    </div>
    <div class="col-lg-5 mb-3">
        <div class="tpl-card no-hover">
            <div class="tpl-card-body">
                <div class="tpl-aside-title"><div class="tpl-ico is-amber"><i class="fas fa-exclamation-triangle"></i></div> Before you rename</div>
                <ul class="tpl-tips">
                    <li>This type may already be used in exam schedules and entered marks &mdash; renaming it changes how it appears on every marksheet that uses it.</li>
                    <li>Abbreviations show up on printed report cards, so keep them short and unambiguous.</li>
                </ul>
            </div>
        </div>
    </div>
</div>
@stop
