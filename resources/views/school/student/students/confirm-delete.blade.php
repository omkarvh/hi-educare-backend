@extends('adminlte::page')

@section('title', 'Confirm Deletion')

@section('content_header')
    <h1><i class="fas fa-exclamation-triangle text-danger"></i> Confirm Permanent Deletion</h1>
@stop

@section('content')
<div class="card card-danger card-outline">
    <div class="card-header">
        <h3 class="card-title">Delete Student: <strong>{{ $student->full_name }}</strong> (Adm No: {{ $student->admission_no }})</h3>
    </div>
    <div class="card-body">
        <p class="lead text-danger font-weight-bold">You are about to permanently delete this student and all of their associated data. This action is irreversible and cannot be undone.</p>
        
        <div class="row">
            <div class="col-md-3 text-center">
                <img src="{{ $student->photo_url }}" alt="{{ $student->full_name }}" class="img-circle img-fluid mb-2" style="max-width: 150px; border: 3px solid #dc3545;">
                <h4>{{ $student->full_name }}</h4>
                <p class="text-muted">{{ $student->currentSession->schoolClass->name ?? '' }} ({{ $student->currentSession->section->name ?? '' }})</p>
            </div>
            <div class="col-md-9">
                <h5>The following associated data records will also be permanently deleted:</h5>
                
                @if(empty($deletionSummary))
                    <div class="alert alert-success mt-3">
                        <i class="fas fa-info-circle"></i> This student has no linked data records. Only the main student profile will be deleted.
                    </div>
                @else
                    <div class="alert alert-warning mt-3">
                        <ul class="list-unstyled mb-0">
                            @foreach($deletionSummary as $item => $count)
                                <li><i class="fas fa-check-circle text-success"></i> <strong>{{ $count }}</strong> {{ \Illuminate\Support\Str::plural($item, $count) }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif
                
                <p>Please be absolutely sure you want to proceed.</p>

                <form action="{{ route('school.students.destroy', $student->id) }}" method="POST" class="mt-4">
                    @csrf
                    @method('DELETE')
                    
                    <a href="{{ route('school.students.index') }}" class="btn btn-secondary btn-lg">
                        <i class="fas fa-times"></i> Cancel
                    </a>
                    
                    <button type="submit" class="btn btn-danger btn-lg float-right">
                        <i class="fas fa-trash"></i> Yes, Permanently Delete This Student
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>
@stop