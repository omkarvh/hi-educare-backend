@extends('adminlte::page')

@section('title', 'Edit Category')

@section('content_header')
<div class="tpl-page-head">
    <h3 class="mb-0">Edit Student Category</h3>
    <small class="text-muted">Update category details</small>
</div>
@stop

@section('content')
@include('school.partials._alerts')

<div class="row">
<div class="col-lg-7 mb-3">
<div class="tpl-card no-hover tpl-form">
    <div class="tpl-card-head">
        <h5 class="tpl-card-title"><i class="fas fa-tags"></i> Edit Category: {{ $studentCategory->name }}</h5>
    </div>
    <form action="{{ route('school.student-categories.update', $studentCategory->id) }}" method="POST">
        @csrf
        @method('PUT')
        @include('school.student.categories._form', ['category' => $studentCategory, 'buttonText' => 'Update Category'])
    </form>
</div>
</div>
<div class="col-lg-5 mb-3">
    <div class="tpl-card no-hover">
        <div class="tpl-card-body">
            <div class="tpl-aside-title"><div class="tpl-ico is-violet"><i class="fas fa-info-circle"></i></div> Renaming a category</div>
            <ul class="tpl-tips">
                <li>Renaming updates the category for <strong>all students</strong> already tagged with it.</li>
                <li>A category can't be deleted while students are assigned to it — reassign them first.</li>
                <li>Keep names consistent with your board's reporting labels.</li>
            </ul>
        </div>
    </div>
</div>
</div>
@stop
