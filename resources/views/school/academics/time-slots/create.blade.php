@extends('adminlte::page')
@section('title', 'Add Period')

@section('content_header')
<div class="tpl-page-head">
    <h3 class="mb-0">Add New Period / Time Slot</h3>
    <small class="text-muted">Define the periods your timetable is built from</small>
</div>
@stop

@section('content')
@include('school.partials._alerts')

<div class="row">
<div class="col-lg-7 mb-3">
<div class="tpl-card no-hover tpl-form">
    <div class="tpl-card-head">
        <h5 class="tpl-card-title"><i class="fas fa-clock"></i> New Period</h5>
    </div>
    <form action="{{ route('school.time-slots.store') }}" method="POST">
        @csrf
        <div class="tpl-card-body">
            <div class="form-group">
                <label>Name / Label <span class="text-danger">*</span></label>
                <input type="text" name="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name') }}" placeholder="e.g., Period 1, Lunch Break" required>
                @error('name')<span class="invalid-feedback">{{ $message }}</span>@enderror
            </div>
            <div class="form-group">
                <label>Type <span class="text-danger">*</span></label>
                <select name="type" class="form-control @error('type') is-invalid @enderror">
                    <option value="teaching" {{ old('type', 'teaching') == 'teaching' ? 'selected' : '' }}>Teaching period</option>
                    <option value="break" {{ old('type') == 'break' ? 'selected' : '' }}>Break (recess / lunch — not assignable)</option>
                </select>
                @error('type')<span class="invalid-feedback">{{ $message }}</span>@enderror
            </div>
            <div class="row">
                <div class="form-group col-md-6 mb-md-0">
                    <label>Start Time <span class="text-danger">*</span></label>
                    <input type="time" name="start_time" class="form-control @error('start_time') is-invalid @enderror" value="{{ old('start_time') }}" required>
                    @error('start_time')<span class="invalid-feedback">{{ $message }}</span>@enderror
                </div>
                <div class="form-group col-md-6 mb-0">
                    <label>End Time <span class="text-danger">*</span></label>
                    <input type="time" name="end_time" class="form-control @error('end_time') is-invalid @enderror" value="{{ old('end_time') }}" required>
                    @error('end_time')<span class="invalid-feedback">{{ $message }}</span>@enderror
                </div>
            </div>
        </div>
        <div class="tpl-card-foot">
            <a href="{{ route('school.time-slots.index') }}" class="btn tpl-btn-ghost">Cancel</a>
            <button type="submit" class="btn tpl-btn-primary"><i class="fas fa-save mr-1"></i> Save Period</button>
        </div>
    </form>
</div>
</div>
<div class="col-lg-5 mb-3">
    <div class="tpl-card no-hover">
        <div class="tpl-card-body">
            <div class="tpl-aside-title"><div class="tpl-ico is-violet"><i class="fas fa-lightbulb"></i></div> About periods</div>
            <ul class="tpl-tips">
                <li>Periods are the <strong>time rows</strong> your class timetable is built on.</li>
                <li><strong>Teaching periods</strong> can have a @term('subject', lower: true) &amp; teacher assigned.</li>
                <li><strong>Break</strong> periods (recess / lunch) show on the timetable but aren't assignable.</li>
                <li>Add them in order — you can create as many as your daily schedule needs.</li>
            </ul>
        </div>
    </div>
</div>
</div>
@stop
