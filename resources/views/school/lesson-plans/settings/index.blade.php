@extends('adminlte::page')

@section('title', 'Lesson Planner Settings')

@section('content_header')@stop

@php
    $val = fn($field, $default = null) => old($field, $settings->$field ?? $default);
    $timeVal = fn($field, $default) => substr((string) old($field, $settings->$field ?? $default), 0, 5);
@endphp

@section('content')
@include('school.lesson-plans.partials.header', ['activeTab' => 'settings'])

@if(session('success'))
    <div class="alert alert-success alert-dismissible"><button type="button" class="close" data-dismiss="alert">×</button>{{ session('success') }}</div>
@endif
@if($errors->any())
    <div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
@endif

<div class="row">
    <div class="col-lg-7 mb-3">
        <div class="card shadow-sm">
            <div class="card-header bg-white"><strong>Workflow &amp; reminders</strong></div>
            <div class="card-body">
                <form action="{{ route('school.lesson-plans.settings.update') }}" method="POST">
                    @csrf @method('PUT')

                    <div class="custom-control custom-switch mb-3">
                        <input type="checkbox" class="custom-control-input" id="hod_step_enabled" name="hod_step_enabled" value="1" @checked($val('hod_step_enabled', false))>
                        <label class="custom-control-label" for="hod_step_enabled"><strong>Enable HOD review step</strong></label>
                        <div class="text-muted small">When on, a submitted plan goes to the teacher's department head first (if mapped below), then the principal. When off, it goes straight to the principal.</div>
                    </div>

                    <div class="custom-control custom-switch mb-3">
                        <input type="checkbox" class="custom-control-input" id="allow_edit_after_submit" name="allow_edit_after_submit" value="1" @checked($val('allow_edit_after_submit', false))>
                        <label class="custom-control-label" for="allow_edit_after_submit"><strong>Allow teachers to edit after submitting</strong></label>
                        <div class="text-muted small">Off by default — a submitted plan is locked until it's approved or returned.</div>
                    </div>

                    <hr>

                    <div class="custom-control custom-switch mb-3">
                        <input type="checkbox" class="custom-control-input" id="reminder_enabled" name="reminder_enabled" value="1" @checked($val('reminder_enabled', true))>
                        <label class="custom-control-label" for="reminder_enabled"><strong>Send weekly submission reminder</strong></label>
                        <div class="text-muted small">Reminds teachers who haven't submitted for the coming week. Channels are configured in <em>Settings → Notifications</em>.</div>
                    </div>

                    <div class="form-row">
                        <div class="col-md-6 form-group">
                            <label class="small text-muted mb-1">Reminder day</label>
                            <select name="reminder_day" class="form-control">
                                @foreach($days as $d)<option value="{{ $d }}" @selected($val('reminder_day','friday')===$d)>{{ ucfirst($d) }}</option>@endforeach
                            </select>
                        </div>
                        <div class="col-md-6 form-group">
                            <label class="small text-muted mb-1">Reminder time</label>
                            <input type="time" name="reminder_time" class="form-control" value="{{ $timeVal('reminder_time', '15:00') }}">
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="col-md-6 form-group">
                            <label class="small text-muted mb-1">Submission deadline day</label>
                            <select name="submission_deadline_day" class="form-control">
                                @foreach($days as $d)<option value="{{ $d }}" @selected($val('submission_deadline_day','sunday')===$d)>{{ ucfirst($d) }}</option>@endforeach
                            </select>
                        </div>
                        <div class="col-md-6 form-group">
                            <label class="small text-muted mb-1">Submission deadline time</label>
                            <input type="time" name="submission_deadline_time" class="form-control" value="{{ $timeVal('submission_deadline_time', '22:00') }}">
                        </div>
                    </div>
                    <div class="text-muted small mb-3">The deadline is shown in the reminder text; the reminder itself is sent at the day/time above.</div>

                    <button type="submit" class="btn btn-primary"><i class="fas fa-save mr-1"></i> Save settings</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-5 mb-3">
        <div class="card shadow-sm">
            <div class="card-header bg-white"><strong>Department heads (HOD routing)</strong></div>
            <div class="card-body">
                <p class="text-muted small">Maps a department (as written on staff records) to the head who reviews its plans. Only used when the HOD step is enabled.</p>

                <table class="table table-sm">
                    <thead class="text-muted" style="font-size:0.72rem;text-transform:uppercase;"><tr><th>Department</th><th>Head</th><th></th></tr></thead>
                    <tbody>
                        @forelse($departmentHeads as $dh)
                            <tr>
                                <td>{{ $dh->department }}</td>
                                <td>{{ $dh->head->user->name ?? ('Staff #'.$dh->head_staff_id) }}</td>
                                <td class="text-right">
                                    <form action="{{ route('school.lesson-plans.settings.department-heads.destroy', $dh) }}" method="POST" onsubmit="return confirm('Remove this mapping?');" class="d-inline">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-xs btn-outline-danger"><i class="fas fa-trash"></i></button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="text-muted text-center py-2 small">No department heads mapped yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>

                <hr>
                <form action="{{ route('school.lesson-plans.settings.department-heads.store') }}" method="POST">
                    @csrf
                    <div class="form-group">
                        <label class="small text-muted mb-1">Department</label>
                        <input type="text" name="department" class="form-control form-control-sm" list="lp-departments" placeholder="e.g. Science" value="{{ old('department') }}" required>
                        <datalist id="lp-departments">
                            @foreach($departments as $d)<option value="{{ $d }}">@endforeach
                        </datalist>
                    </div>
                    <div class="form-group">
                        <label class="small text-muted mb-1">Head of department</label>
                        <select name="head_staff_id" class="form-control form-control-sm" required>
                            <option value="">-- Select staff --</option>
                            @foreach($staff as $s)<option value="{{ $s->id }}" @selected((string)old('head_staff_id')===(string)$s->id)>{{ $s->user->name ?? ('Staff #'.$s->id) }}@if($s->department) — {{ $s->department }}@endif</option>@endforeach
                        </select>
                    </div>
                    <button type="submit" class="btn btn-sm btn-outline-primary"><i class="fas fa-plus mr-1"></i> Assign head</button>
                </form>
            </div>
        </div>
    </div>
</div>
@stop
