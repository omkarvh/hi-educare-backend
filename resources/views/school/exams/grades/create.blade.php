@extends('adminlte::page')

@section('title', 'Add New Grade')

@section('content_header')
<div class="tpl-page-head">
    <h3 class="mb-0">Add New Grade</h3>
    <small class="text-muted">Map a percentage band to the grade printed on marksheets</small>
</div>
@stop

@section('content')
@include('school.partials._alerts')

<div class="row">
    <div class="col-lg-7 mb-3">
        <div class="tpl-card no-hover tpl-form">
            <div class="tpl-card-head">
                <h5 class="tpl-card-title"><i class="fas fa-award"></i> New Grade</h5>
            </div>
            <form action="{{ route('school.grades.store') }}" method="POST">
                @csrf
                @include('school.exams.grades._form', ['buttonText' => 'Save Grade'])
            </form>
        </div>
    </div>
    <div class="col-lg-5 mb-3">
        <div class="tpl-card no-hover">
            <div class="tpl-card-body">
                <div class="tpl-aside-title"><div class="tpl-ico is-violet"><i class="fas fa-lightbulb"></i></div> How grading bands work</div>
                <ul class="tpl-tips">
                    <li><strong>Cover the full range</strong> — the bands should run from <strong>0%</strong> all the way to <strong>100%</strong>, so every possible result lands on a grade.</li>
                    <li><strong>Overlaps are blocked</strong> — if the range you enter collides with an existing grade, the save is rejected and the clashing grade is named for you.</li>
                    <li><strong>Mind the gaps</strong> — a band ending at 90 and the next starting at 91 leaves 90.5 matching no grade. Whole boundaries like <strong>81&ndash;90</strong> and <strong>91&ndash;100</strong> are the usual convention.</li>
                </ul>
            </div>
        </div>
    </div>
</div>
@stop
