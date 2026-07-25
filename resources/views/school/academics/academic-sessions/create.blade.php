@extends('adminlte::page')
@section('title', 'Add Academic Session')

@section('content_header')
<div class="tpl-page-head">
    <h3 class="mb-0">Add New Academic Session</h3>
    <small class="text-muted">Create a school year to scope attendance, fees &amp; exams</small>
</div>
@stop

@section('content')
@include('school.partials._alerts')

<div class="row">
    <div class="col-lg-8 mb-3">
        <div class="tpl-card no-hover tpl-form">
            <div class="tpl-card-head">
                <h5 class="tpl-card-title"><i class="fas fa-calendar-alt"></i> New Academic Session</h5>
            </div>
            <form action="{{ route('school.academic-sessions.store') }}" method="POST">
                @csrf
                <div class="tpl-card-body">
                    <div class="form-group">
                        <label for="name">Session Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control form-control-lg" id="name" value="{{ old('name') }}" placeholder="e.g., 2025-2026" required>
                        <small class="text-muted">The official title for this academic school year.</small>
                    </div>
                    <div class="form-row">
                        <div class="form-group col-md-6">
                            <label for="start_date"><i class="fas fa-play text-muted mr-1"></i> Start Date</label>
                            <input type="date" name="start_date" class="form-control" id="start_date" value="{{ old('start_date') }}">
                        </div>
                        <div class="form-group col-md-6">
                            <label for="end_date"><i class="fas fa-flag-checkered text-muted mr-1"></i> End Date</label>
                            <input type="date" name="end_date" class="form-control" id="end_date" value="{{ old('end_date') }}">
                        </div>
                        <div class="col-12">
                            <small class="text-muted"><i class="fas fa-info-circle mr-1"></i> Recommended. Dates let the system validate records, power "this year" reports, and detect the current session automatically. You can add them later.</small>
                        </div>
                    </div>
                    <hr>
                    <div class="d-flex align-items-start" style="gap: 12px;">
                        <label class="tpl-switch mb-0 mt-1"><input type="checkbox" name="is_current" id="is_current" {{ old('is_current') ? 'checked' : '' }}><span class="slider"></span></label>
                        <div>
                            <label for="is_current" class="mb-0" style="cursor: pointer; font-weight: 600;">Set as Current Active Session</label>
                            <small class="text-danger d-block"><i class="fas fa-exclamation-triangle mr-1"></i> Checking this immediately transitions the entire school software into this new academic year.</small>
                        </div>
                    </div>
                </div>
                <div class="tpl-card-foot">
                    <a href="{{ route('school.academic-sessions.index') }}" class="btn tpl-btn-ghost">Cancel</a>
                    <button type="submit" class="btn tpl-btn-primary"><i class="fas fa-save mr-1"></i> Save Session</button>
                </div>
            </form>
        </div>
    </div>

    <div class="col-lg-4 mb-3">
        <div class="tpl-card no-hover sticky-top" style="top: 20px;">
            <div class="tpl-card-body">
                <div class="tpl-aside-title"><div class="tpl-ico is-violet"><i class="fas fa-graduation-cap"></i></div> About academic sessions</div>
                <ul class="tpl-tips">
                    <li><strong>Data separation</strong> — attendance, fees and exam marks are all tied to the session they happened in.</li>
                    <li><strong>Naming standard</strong> — use <strong>YYYY-YYYY</strong> (e.g. 2024-2025) for consistency.</li>
                    <li><strong>Current session</strong> is a major system event — only switch it when the new school year officially begins.</li>
                </ul>
            </div>
        </div>
    </div>
</div>
@stop
