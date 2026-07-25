@extends('adminlte::page')

@section('title', 'Edit Grade')

@section('content_header')
<div class="tpl-page-head">
    <h3 class="mb-0">Edit Grade</h3>
    <small class="text-muted">{{ $grade->name }} &mdash; {{ $grade->min_percentage }}% to {{ $grade->max_percentage }}%</small>
</div>
@stop

@section('content')
@include('school.partials._alerts')

<div class="row">
    <div class="col-lg-7 mb-3">
        <div class="tpl-card no-hover tpl-form">
            <div class="tpl-card-head">
                <h5 class="tpl-card-title"><i class="fas fa-award"></i> Grade Details</h5>
            </div>
            <form action="{{ route('school.grades.update', $grade) }}" method="POST">
                @csrf
                @method('PUT')
                @include('school.exams.grades._form', ['buttonText' => 'Update Grade'])
            </form>
        </div>
    </div>
    <div class="col-lg-5 mb-3">
        <div class="tpl-card no-hover">
            <div class="tpl-card-body">
                <div class="tpl-aside-title"><div class="tpl-ico is-amber"><i class="fas fa-exclamation-triangle"></i></div> Before you change the band</div>
                <ul class="tpl-tips">
                    <li>Moving a boundary shifts the grade for every student sitting near it &mdash; check the neighbouring bands still line up with no overlap or gap.</li>
                    <li>Grades are not stored against marks &mdash; they are worked out from the percentage each time a marksheet is generated. Any marksheet you regenerate after this change will use the new band.</li>
                </ul>
            </div>
        </div>
    </div>
</div>
@stop
