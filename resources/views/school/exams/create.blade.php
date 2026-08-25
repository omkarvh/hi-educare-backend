@extends('adminlte::page')
@section('title', 'Add Exam')
@section('content_header')
    <div class="d-flex justify-content-between align-items-center">
        <h3 class="mb-0">Add New Exam</h3>
        <a href="{{ route('school.exams.index') }}" class="btn tpl-btn-ghost btn-sm"><i class="fas fa-arrow-left"></i> Back to Exams</a>
    </div>
@stop
@section('content')
    <div class="tpl-card no-hover">
        <div class="tpl-card-head"><h5 class="tpl-card-title"><i class="fas fa-calendar-plus"></i> Exam Details</h5></div>
        <form action="{{ route('school.exams.store') }}" method="POST" class="tpl-form">
            @csrf
            <div class="tpl-card-body">
                <div class="form-group"><label>Exam Name <span class="text-danger">*</span></label><input type="text" name="name" class="form-control" required></div>
                <div class="form-group"><label>Academic Session <span class="text-danger">*</span></label><select name="academic_session_id" class="form-control" required><option value="">-- Select Session --</option>@foreach($sessions as $session)<option value="{{ $session->id }}">{{ $session->name }}</option>@endforeach</select></div>
                <div class="row">
                    <div class="form-group col-md-6"><label>Start Date <span class="text-danger">*</span></label><input type="date" name="start_date" class="form-control" required></div>
                    <div class="form-group col-md-6"><label>End Date <span class="text-danger">*</span></label><input type="date" name="end_date" class="form-control" required></div>
                </div>
                <div class="form-group"><label>Description</label><textarea name="description" class="form-control" rows="3"></textarea></div>
                @include('school.exams._class_scope')
            </div>
            <div class="tpl-card-foot"><button type="submit" class="btn tpl-btn-primary"><i class="fas fa-save mr-1"></i> Save Exam</button></div>
        </form>
    </div>
@stop
