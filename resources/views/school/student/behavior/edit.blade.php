@extends('adminlte::page')
@section('title', 'Edit Behavior Record')

@section('content_header')
<div class="tpl-page-head">
    <h3 class="mb-0">Edit Behavior Record</h3>
    <small class="text-muted">Update this behavior note</small>
</div>
@stop

@section('content')
@include('school.partials._alerts')

<div class="row">
<div class="col-lg-8 mb-3">
<div class="tpl-card no-hover tpl-form">
    <div class="tpl-card-head">
        <h5 class="tpl-card-title"><i class="fas fa-clipboard-list"></i> Edit Behavior Record</h5>
    </div>
    <form action="{{ route('school.student-behavior.update', $record) }}" method="POST">
        @csrf
        @method('PUT')
        <div class="tpl-card-body">
            {{-- Display static student info since it cannot be changed --}}
            <div class="form-group">
                <label>Student</label>
                <input type="text" class="form-control" value="{{ $record->student->full_name }} (@term('class'): {{ $record->student->currentSession?->schoolClass?->name ?? 'N/A' }}, @term('section'): {{ $record->student->currentSession?->section?->name ?? 'N/A' }})" disabled>
            </div>
            <hr>
            @include('school.student.behavior._form')
        </div>
        <div class="tpl-card-foot">
            <a href="{{ route('school.student-behavior.index') }}" class="btn tpl-btn-ghost">Cancel</a>
            <button type="submit" class="btn tpl-btn-primary"><i class="fas fa-save mr-1"></i> Update Record</button>
        </div>
    </form>
</div>
</div>
<div class="col-lg-4 mb-3">
    <div class="tpl-card no-hover">
        <div class="tpl-card-body">
            <div class="tpl-aside-title"><div class="tpl-ico is-violet"><i class="fas fa-info-circle"></i></div> About this record</div>
            <ul class="tpl-tips">
                <li>The <strong>student</strong> can't be changed here — delete and re-add if it's on the wrong student.</li>
                <li>Switch the <strong>Incident Type</strong> if it was logged as the wrong kind.</li>
                <li>Edits update the note everywhere it appears, including the student's profile.</li>
            </ul>
        </div>
    </div>
</div>
</div>
@stop
