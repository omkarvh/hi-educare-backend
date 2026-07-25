@extends('adminlte::page')
@section('title', 'Edit Academic Session')

@section('content_header')
<div class="tpl-page-head">
    <h3 class="mb-0">Edit Academic Session</h3>
    <small class="text-muted">{{ $academicSession->name }}</small>
</div>
@stop

@section('content')
@include('school.partials._alerts')

<div class="row">
    <div class="col-lg-8 mb-3">
        <div class="tpl-card no-hover tpl-form">
            <div class="tpl-card-head">
                <h5 class="tpl-card-title"><i class="fas fa-calendar-alt"></i> Edit Session: {{ $academicSession->name }}</h5>
            </div>
            <form action="{{ route('school.academic-sessions.update', $academicSession->id) }}" method="POST">
                @csrf
                @method('PUT')
                <div class="tpl-card-body">
                    <div class="form-group">
                        <label for="name">Session Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control" id="name" value="{{ old('name', $academicSession->name) }}" required>
                    </div>
                    <div class="form-row">
                        <div class="form-group col-md-4">
                            <label for="start_date">Start Date</label>
                            <input type="date" name="start_date" class="form-control" id="start_date" value="{{ old('start_date', optional($academicSession->start_date)->toDateString()) }}">
                        </div>
                        <div class="form-group col-md-4">
                            <label for="end_date">End Date</label>
                            <input type="date" name="end_date" class="form-control" id="end_date" value="{{ old('end_date', optional($academicSession->end_date)->toDateString()) }}">
                        </div>
                        <div class="form-group col-md-4">
                            <label for="status">Status</label>
                            <select name="status" id="status" class="form-control" {{ $academicSession->is_current ? 'disabled' : '' }}>
                                @foreach(['draft' => 'Draft', 'upcoming' => 'Upcoming', 'active' => 'Active', 'archived' => 'Archived'] as $val => $label)
                                    <option value="{{ $val }}" {{ old('status', $academicSession->status) === $val ? 'selected' : '' }}>{{ $label }}</option>
                                @endforeach
                            </select>
                            @if($academicSession->is_current)
                                <small class="text-muted">The current session is always Active.</small>
                            @endif
                        </div>
                    </div>
                    <hr>
                    <div class="d-flex align-items-start" style="gap: 12px;">
                        <label class="tpl-switch mb-0 mt-1"><input type="checkbox" name="is_current" id="is_current" {{ old('is_current', $academicSession->is_current) ? 'checked' : '' }}><span class="slider"></span></label>
                        <div>
                            <label for="is_current" class="mb-0" style="cursor: pointer; font-weight: 600;">Set as Current Session</label>
                            <small class="text-danger d-block"><i class="fas fa-exclamation-triangle mr-1"></i> Switching the current session transitions the whole school into this year. Prefer the "Set Current" button on the list, which makes the switch in one safe step.</small>
                        </div>
                    </div>
                </div>
                <div class="tpl-card-foot">
                    <a href="{{ route('school.academic-sessions.index') }}" class="btn tpl-btn-ghost">Cancel</a>
                    <button type="submit" class="btn tpl-btn-primary"><i class="fas fa-save mr-1"></i> Update</button>
                </div>
            </form>
        </div>
    </div>

    <div class="col-lg-4 mb-3">
        <div class="tpl-card no-hover">
            <div class="tpl-card-body">
                <div class="tpl-aside-title"><div class="tpl-ico is-violet"><i class="fas fa-info-circle"></i></div> Editing a session</div>
                <ul class="tpl-tips">
                    <li>Adding <strong>start/end dates</strong> powers "this year" reports and current-session detection.</li>
                    <li><strong>Status</strong> is locked to Active while this is the current session.</li>
                    <li>To switch which year the school runs in, use <strong>Set Current</strong> on the list — it's the safe one-step path.</li>
                </ul>
            </div>
        </div>
    </div>
</div>
@stop
