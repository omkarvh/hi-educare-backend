@extends('adminlte::page')
@section('title', 'Edit Period')

@section('content_header')
<div class="tpl-page-head">
    <h3 class="mb-0">Edit Period / Time Slot</h3>
    <small class="text-muted">Update this period's timing or type</small>
</div>
@stop

@section('content')
@include('school.partials._alerts')

<div class="row">
<div class="col-lg-7 mb-3">
<div class="tpl-card no-hover tpl-form">
    <div class="tpl-card-head">
        <h5 class="tpl-card-title"><i class="fas fa-clock"></i> Edit Period: {{ $timeSlot->name }}</h5>
    </div>
    <form action="{{ route('school.time-slots.update', $timeSlot->id) }}" method="POST">
        @csrf
        @method('PUT')
        <div class="tpl-card-body">
            <div class="form-group">
                <label>Name / Label <span class="text-danger">*</span></label>
                <input type="text" name="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name', $timeSlot->name) }}" required>
                @error('name')<span class="invalid-feedback">{{ $message }}</span>@enderror
            </div>
            <div class="form-group">
                <label>Type <span class="text-danger">*</span></label>
                <select name="type" class="form-control @error('type') is-invalid @enderror">
                    <option value="teaching" {{ old('type', $timeSlot->type) == 'teaching' ? 'selected' : '' }}>Teaching period</option>
                    <option value="break" {{ old('type', $timeSlot->type) == 'break' ? 'selected' : '' }}>Break (recess / lunch — not assignable)</option>
                </select>
                @error('type')<span class="invalid-feedback">{{ $message }}</span>@enderror
            </div>
            <div class="row">
                <div class="form-group col-md-6 mb-md-0">
                    <label>Start Time <span class="text-danger">*</span></label>
                    <input type="time" name="start_time" class="form-control @error('start_time') is-invalid @enderror" value="{{ old('start_time', \Carbon\Carbon::parse($timeSlot->start_time)->format('H:i')) }}" required>
                    @error('start_time')<span class="invalid-feedback">{{ $message }}</span>@enderror
                </div>
                <div class="form-group col-md-6 mb-0">
                    <label>End Time <span class="text-danger">*</span></label>
                    <input type="time" name="end_time" class="form-control @error('end_time') is-invalid @enderror" value="{{ old('end_time', \Carbon\Carbon::parse($timeSlot->end_time)->format('H:i')) }}" required>
                    @error('end_time')<span class="invalid-feedback">{{ $message }}</span>@enderror
                </div>
            </div>
        </div>
        <div class="tpl-card-foot">
            <a href="{{ route('school.time-slots.index') }}" class="btn tpl-btn-ghost">Cancel</a>
            <button type="submit" class="btn tpl-btn-primary"><i class="fas fa-save mr-1"></i> Update Period</button>
        </div>
    </form>
</div>
</div>
<div class="col-lg-5 mb-3">
    <div class="tpl-card no-hover">
        <div class="tpl-card-body">
            <div class="tpl-aside-title"><div class="tpl-ico is-violet"><i class="fas fa-info-circle"></i></div> Editing a period</div>
            <ul class="tpl-tips">
                <li>Changing the <strong>time</strong> updates this period everywhere it appears in the timetable.</li>
                <li>Switching a teaching period to <strong>Break</strong> makes it non-assignable.</li>
                <li>Keep periods in chronological order for a readable daily schedule.</li>
            </ul>
        </div>
    </div>
</div>
</div>
@stop
