@extends('adminlte::page')

@section('title', 'Add Exam Type')

@section('content_header')
<div class="tpl-page-head">
    <h3 class="mb-0">Add New Exam Type</h3>
    <small class="text-muted">Define the kinds of assessment your exams are made of</small>
</div>
@stop

@section('content')
@include('school.partials._alerts')

<div class="row">
    <div class="col-lg-7 mb-3">
        <div class="tpl-card no-hover tpl-form">
            <div class="tpl-card-head">
                <h5 class="tpl-card-title"><i class="fas fa-tags"></i> New Exam Type</h5>
            </div>
            <form action="{{ route('school.exam-types.store') }}" method="POST">
                @csrf
                @include('school.exams.types._form', ['buttonText' => 'Create Exam Type'])
            </form>
        </div>
    </div>
    <div class="col-lg-5 mb-3">
        <div class="tpl-card no-hover">
            <div class="tpl-card-body">
                <div class="tpl-aside-title"><div class="tpl-ico is-violet"><i class="fas fa-lightbulb"></i></div> What is an exam type?</div>
                <ul class="tpl-tips">
                    <li><strong>Components of an exam</strong> — a single exam can carry several types, such as <strong>Theory</strong>, <strong>Practical</strong> or <strong>Note Book</strong>, each with its own marks.</li>
                    <li><strong>Term names too</strong> — many schools also add types like <strong>Half Yearly</strong> or <strong>Annual Examination</strong> to structure the report card.</li>
                    <li><strong>Abbreviations</strong> — printed marksheets have narrow columns, so a short code like <strong>TH</strong> or <strong>PT1</strong> keeps them readable.</li>
                </ul>
            </div>
        </div>
    </div>
</div>
@stop
