@extends('adminlte::page')

@section('title', 'New Assessment')

@section('content_header')@stop

@section('content')
    @include('school.assessment.partials.header', ['activeTab' => 'assessments'])
    @include('school.assessment.partials.flash')
    <div class="card">
        <div class="card-header"><h3 class="card-title"><i class="fas fa-plus mr-2 text-primary"></i>New Assessment</h3></div>
        <form method="POST" action="{{ route('school.assessment.assessments.store') }}">
            @csrf
            <div class="card-body">
                @include('school.assessment.assessments._form')
            </div>
            <div class="card-footer text-right">
                <a href="{{ route('school.assessment.assessments.index') }}" class="btn btn-default">Cancel</a>
                <button class="btn btn-primary"><i class="fas fa-save mr-1"></i> Create Assessment</button>
            </div>
        </form>
    </div>
@stop
