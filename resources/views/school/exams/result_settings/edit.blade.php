@extends('adminlte::page')

@section('title', 'Result Release Settings')

@section('content_header')
    <div class="d-flex justify-content-between align-items-center">
        <h3 class="mb-0">Result Release Settings <small class="text-muted">| {{ $exam->name }}</small></h3>
        <a href="{{ route('school.exams.index') }}" class="btn tpl-btn-ghost btn-sm"><i class="fas fa-arrow-left"></i> Back to Exams</a>
    </div>
@stop

@section('content')

<div class="tpl-banner mb-3">
    <i class="fas fa-info-circle"></i> These controls are an <strong>overlay</strong>. A result becomes visible to a parent only when
    (a) the Report Card / Uploaded Marksheet is published <em>and</em> (b) it is not restricted here (withheld, scheduled, fee-locked, or on hold).
</div>

<form method="POST" action="{{ route('school.exams.result-settings.update', $exam) }}" class="tpl-form">
    @csrf @method('PUT')
    <div class="row">
        <div class="col-lg-7">
            {{-- RELEASE CONTROL --}}
            <div class="tpl-card no-hover mb-3">
                <div class="tpl-card-head"><h5 class="tpl-card-title"><i class="fas fa-unlock-alt"></i> Release Control</h5></div>
                <div class="tpl-card-body">
                    <div class="custom-control custom-switch mb-3">
                        <input type="checkbox" class="custom-control-input" id="is_published" name="is_published" value="1"
                            {{ !$publication || optional($publication)->is_published ? 'checked' : '' }}>
                        <label class="custom-control-label" for="is_published"><strong>Results released to parents</strong></label>
                        <small class="form-text text-muted">Turn OFF to withhold all results for this exam (overrides the report card / marksheet publish).</small>
                    </div>
                    <div class="form-group">
                        <label for="scheduled_release_at">Scheduled release <small class="text-muted">(optional — hide until this time)</small></label>
                        <input type="datetime-local" class="form-control" id="scheduled_release_at" name="scheduled_release_at"
                            value="{{ optional(optional($publication)->scheduled_release_at)->format('Y-m-d\TH:i') }}">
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
                                <option value="off"  {{ optional($publication)->fee_lock_mode === 'off' || !$publication ? 'selected' : '' }}>Off</option>
                                <option value="soft" {{ optional($publication)->fee_lock_mode === 'soft' ? 'selected' : '' }}>Soft — office can override</option>
                                <option value="hard" {{ optional($publication)->fee_lock_mode === 'hard' ? 'selected' : '' }}>Hard — no override</option>
                            </select>
                        </div>
                        <div class="col-md-6 form-group">
                            <label for="max_allowed_due">Max allowed due</label>
                            <div class="input-group">
                                <div class="input-group-prepend"><span class="input-group-text">{{ config('school.currency_symbol', '₹') }}</span></div>
                                <input type="number" step="0.01" min="0" class="form-control" id="max_allowed_due" name="max_allowed_due"
                                    value="{{ optional($publication)->max_allowed_due ?? 0 }}">
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            {{-- PUBLIC PORTAL --}}
            <div class="tpl-card no-hover mb-3">
                <div class="tpl-card-head"><h5 class="tpl-card-title"><i class="fas fa-globe" style="color:var(--tpl-green-2);"></i> Public Result Portal</h5></div>
                <div class="tpl-card-body">
                    <div class="custom-control custom-checkbox mb-2">
                        <input type="checkbox" class="custom-control-input" id="is_public" name="is_public" value="1" {{ optional($publication)->is_public ? 'checked' : '' }}>
                        <label class="custom-control-label" for="is_public">Enable public lookup (Admission No + DOB)</label>
                    </div>
                    <div class="custom-control custom-checkbox mb-3">
                        <input type="checkbox" class="custom-control-input" id="show_public_toppers" name="show_public_toppers" value="1" {{ optional($publication)->show_public_toppers ? 'checked' : '' }}>
                        <label class="custom-control-label" for="show_public_toppers">Show toppers / merit list publicly</label>
                    </div>
                    <div class="form-group">
                        <label for="display_rank">Rank to display</label>
                        <select class="form-control" id="display_rank" name="display_rank">
                            <option value="total"    {{ optional($publication)->display_rank === 'total' || !$publication ? 'selected' : '' }}>By total marks</option>
                            <option value="weighted" {{ optional($publication)->display_rank === 'weighted' ? 'selected' : '' }}>By percentage</option>
                        </select>
                    </div>
                    @php($schoolSlug = optional(auth()->user()->school)->slug)
                    @if(optional($publication)->is_public && $schoolSlug)
                        <div class="alert alert-success py-2 mb-2">
                            <small><i class="fas fa-link"></i> Public link:
                            <a href="{{ route('public.results.slug', $schoolSlug) }}" target="_blank">{{ route('public.results.slug', $schoolSlug) }}</a></small>
                        </div>
                    @endif
                    <p class="text-muted mb-0"><small>Public lookup uses <strong>Admission No + Date of Birth</strong>. Frozen snapshots: <strong>{{ $snapshotCount }}</strong>.</small></p>
                </div>
            </div>
        </div>
    </div>

    <div class="text-right mb-3">
        <button type="submit" class="btn tpl-btn-primary"><i class="fas fa-save"></i> Save Settings</button>
    </div>
</form>

{{-- SNAPSHOT + HOLDS --}}
<div class="row">
    <div class="col-lg-5">
        <div class="tpl-card no-hover mb-3">
            <div class="tpl-card-head">
                <h5 class="tpl-card-title"><i class="fas fa-camera"></i> Result Snapshot</h5>
                <form method="POST" action="{{ route('school.exams.result-settings.recompute', $exam) }}">
                    @csrf
                    <button type="submit" class="btn tpl-btn-ghost btn-sm"><i class="fas fa-sync"></i> Recompute</button>
                </form>
            </div>
            <div class="tpl-card-body">
                <p class="mb-0"><strong>{{ $snapshotCount }}</strong> current student result(s) frozen for this exam.</p>
                <small class="text-muted">Recompute after entering or correcting marks. Locked snapshots create a new "Revised Result" version.</small>
            </div>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="tpl-card no-hover mb-3">
            <div class="tpl-card-head"><h5 class="tpl-card-title"><i class="fas fa-ban" style="color:var(--tpl-red);"></i> Per-Student Result Holds</h5></div>
            <div class="tpl-card-body">
                <form method="POST" action="{{ route('school.exams.result-settings.toggle-hold', $exam) }}" class="form-inline mb-3">
                    @csrf
                    <input type="text" name="admission_no" class="form-control mr-2 mb-2" placeholder="Admission No" required>
                    <input type="text" name="reason" class="form-control mr-2 mb-2" placeholder="Reason (optional)">
                    <button type="submit" class="btn btn-danger mb-2"><i class="fas fa-ban"></i> Place Hold</button>
                </form>
                @if($holds->isEmpty())
                    <p class="text-muted mb-0">No active result holds.</p>
                @else
                    <table class="table table-sm">
                        <thead><tr><th>Student</th><th>Reason</th><th></th></tr></thead>
                        <tbody>
                        @foreach($holds as $hold)
                            <tr>
                                <td>{{ optional($hold->student)->first_name }} {{ optional($hold->student)->last_name }}<br><small class="text-muted">{{ optional($hold->student)->admission_no }}</small></td>
                                <td>{{ $hold->reason ?? '—' }}</td>
                                <td class="text-right">
                                    <form method="POST" action="{{ route('school.exams.result-settings.toggle-hold', $exam) }}">
                                        @csrf
                                        <input type="hidden" name="student_id" value="{{ $hold->student_id }}">
                                        <button type="submit" class="btn btn-sm btn-outline-success"><i class="fas fa-unlock"></i> Release</button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                @endif
            </div>
        </div>
    </div>
</div>
@stop
