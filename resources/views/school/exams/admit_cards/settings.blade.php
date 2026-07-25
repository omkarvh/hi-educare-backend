@extends('adminlte::page')

@section('title', 'Admit Card Settings')

@section('content_header')
    <div class="d-flex justify-content-between align-items-center">
        <h3 class="mb-0">Admit Card Settings <small class="text-muted">| {{ $exam->name }}</small></h3>
        <a href="{{ route('school.admit-cards.index', ['exam_id' => $exam->id]) }}" class="btn tpl-btn-ghost btn-sm">
            <i class="fas fa-arrow-left"></i> Back to Admit Cards
        </a>
    </div>
@stop

@section('content')
<form method="POST" action="{{ route('school.exams.admit-card-settings.update', $exam) }}" class="tpl-form">
    @csrf
    @method('PUT')

    <div class="row">
        <div class="col-lg-7">
            {{-- RELEASE CONTROL --}}
            <div class="tpl-card no-hover mb-3">
                <div class="tpl-card-head"><h5 class="tpl-card-title"><i class="fas fa-unlock-alt"></i> Release Control</h5></div>
                <div class="tpl-card-body">
                    <div class="custom-control custom-switch mb-3">
                        <input type="checkbox" class="custom-control-input" id="is_released" name="is_released" value="1"
                            {{ optional($setting)->is_released ? 'checked' : '' }}>
                        <label class="custom-control-label" for="is_released">
                            <strong>Release admit cards to parents / students</strong>
                        </label>
                        <small class="form-text text-muted">
                            When OFF, parents cannot download admit cards from their portal (school office can still print).
                        </small>
                    </div>

                    <div class="row">
                        <div class="col-md-6 form-group">
                            <label for="release_from">Available from <small class="text-muted">(optional)</small></label>
                            <input type="datetime-local" class="form-control" id="release_from" name="release_from"
                                value="{{ optional(optional($setting)->release_from)->format('Y-m-d\TH:i') }}">
                        </div>
                        <div class="col-md-6 form-group">
                            <label for="available_until">Available until <small class="text-muted">(optional)</small></label>
                            <input type="datetime-local" class="form-control" id="available_until" name="available_until"
                                value="{{ optional(optional($setting)->available_until)->format('Y-m-d\TH:i') }}">
                        </div>
                    </div>
                </div>
            </div>

            {{-- FEE LOCK --}}
            <div class="tpl-card no-hover mb-3">
                <div class="tpl-card-head"><h5 class="tpl-card-title"><i class="fas fa-rupee-sign" style="color:var(--tpl-amber);"></i> Fee-Defaulter Lock</h5></div>
                <div class="tpl-card-body">
                    <div class="row">
                        <div class="col-md-6 form-group">
                            <label for="fee_lock_mode">Lock mode</label>
                            <select class="form-control" id="fee_lock_mode" name="fee_lock_mode">
                                <option value="off"  {{ optional($setting)->fee_lock_mode === 'off'  || !$setting ? 'selected' : '' }}>Off — no fee check</option>
                                <option value="soft" {{ optional($setting)->fee_lock_mode === 'soft' ? 'selected' : '' }}>Soft — block defaulters, office can override</option>
                                <option value="hard" {{ optional($setting)->fee_lock_mode === 'hard' ? 'selected' : '' }}>Hard — block defaulters, no override</option>
                            </select>
                        </div>
                        <div class="col-md-6 form-group">
                            <label for="max_allowed_due">Max allowed due</label>
                            <div class="input-group">
                                <div class="input-group-prepend"><span class="input-group-text">{{ config('school.currency_symbol', '₹') }}</span></div>
                                <input type="number" step="0.01" min="0" class="form-control" id="max_allowed_due"
                                    name="max_allowed_due" value="{{ optional($setting)->max_allowed_due ?? 0 }}">
                            </div>
                            <small class="form-text text-muted">Students owing more than this are locked.</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            {{-- PRINT CONTENT --}}
            <div class="tpl-card no-hover mb-3">
                <div class="tpl-card-head"><h5 class="tpl-card-title"><i class="fas fa-id-card" style="color:var(--tpl-blue);"></i> Admit Card Content</h5></div>
                <div class="tpl-card-body">
                    <div class="form-group">
                        <label for="instructions">Instructions for candidates</label>
                        <textarea class="form-control" id="instructions" name="instructions" rows="3"
                            placeholder="e.g. Carry this admit card and a valid ID. Reach the centre 30 minutes early.">{{ optional($setting)->instructions }}</textarea>
                    </div>
                    <div class="row">
                        <div class="col-md-6 form-group">
                            <label for="reporting_time">Reporting time</label>
                            <input type="text" class="form-control" id="reporting_time" name="reporting_time"
                                value="{{ optional($setting)->reporting_time }}" placeholder="09:30 AM">
                        </div>
                        <div class="col-md-6 form-group">
                            <label for="exam_centre">Exam centre</label>
                            <input type="text" class="form-control" id="exam_centre" name="exam_centre"
                                value="{{ optional($setting)->exam_centre }}" placeholder="Main Campus">
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 form-group">
                            <label for="principal_name">Principal name</label>
                            <input type="text" class="form-control" id="principal_name" name="principal_name"
                                value="{{ optional($setting)->principal_name }}">
                        </div>
                        <div class="col-md-6 form-group">
                            <label for="controller_name">Controller of Exams</label>
                            <input type="text" class="form-control" id="controller_name" name="controller_name"
                                value="{{ optional($setting)->controller_name }}">
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="hall_ticket_prefix">Hall-ticket prefix <small class="text-muted">(optional)</small></label>
                        <input type="text" class="form-control" id="hall_ticket_prefix" name="hall_ticket_prefix"
                            value="{{ optional($setting)->hall_ticket_prefix }}" placeholder="e.g. YIS2026/">
                    </div>
                    <div class="custom-control custom-checkbox mb-2">
                        <input type="checkbox" class="custom-control-input" id="show_photo" name="show_photo" value="1"
                            {{ !$setting || optional($setting)->show_photo ? 'checked' : '' }}>
                        <label class="custom-control-label" for="show_photo">Show student photo</label>
                    </div>
                    <div class="custom-control custom-checkbox">
                        <input type="checkbox" class="custom-control-input" id="show_signature" name="show_signature" value="1"
                            {{ !$setting || optional($setting)->show_signature ? 'checked' : '' }}>
                        <label class="custom-control-label" for="show_signature">Show signature lines</label>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="text-right mb-4">
        <button type="submit" class="btn tpl-btn-primary"><i class="fas fa-save"></i> Save Settings</button>
    </div>
</form>
@stop
