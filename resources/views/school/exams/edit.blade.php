@extends('adminlte::page')
@section('title', 'Edit Exam')
@section('content_header')<h3>Edit Exam</h3>@stop
@section('content')
    <div class="card card-primary">
        <form action="{{ route('school.exams.update', $exam->id) }}" method="POST">
            @csrf
            @method('PUT')
            <div class="card-body">
                <div class="form-group"><label>Exam Name <span class="text-danger">*</span></label><input type="text" name="name" class="form-control" value="{{ $exam->name }}" required></div>
                <div class="form-group"><label>Academic Session <span class="text-danger">*</span></label><select name="academic_session_id" class="form-control" required><option value="">-- Select Session --</option>@foreach($sessions as $session)<option value="{{ $session->id }}" {{ $exam->academic_session_id == $session->id ? 'selected' : '' }}>{{ $session->name }}</option>@endforeach</select></div>
                <div class="row">
                    <div class="form-group col-md-6"><label>Start Date <span class="text-danger">*</span></label><input type="date" name="start_date" class="form-control" value="{{ optional($exam->start_date)->format('Y-m-d') }}" required></div>
                    <div class="form-group col-md-6"><label>End Date <span class="text-danger">*</span></label><input type="date" name="end_date" class="form-control" value="{{ optional($exam->end_date)->format('Y-m-d') }}" required></div>
                </div>
                <div class="form-group"><label>Description</label><textarea name="description" class="form-control" rows="3">{{ $exam->description }}</textarea></div>
                @include('school.exams._class_scope')
            </div>
            <div class="card-footer"><button type="submit" class="btn btn-primary">Update Exam</button></div>
        </form>
    </div>
@stop