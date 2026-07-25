@extends('adminlte::page')
@section('title', 'Log New Complaint')

@section('content_header')
<div class="tpl-page-head">
    <h3 class="mb-0">Log New Complaint</h3>
    <small class="text-muted">Record a complaint received at reception</small>
</div>
@stop

@section('content')
@include('school.partials._alerts')

<div class="tpl-card no-hover tpl-form">
    <div class="tpl-card-head">
        <h5 class="tpl-card-title"><i class="fas fa-exclamation-circle"></i> New Complaint</h5>
    </div>
    <form action="{{ route('school.front-office.complaints.store') }}" method="POST">
        @csrf
        <div class="tpl-card-body">
            <div class="row">
                <div class="col-md-4 form-group">
                    <label>Complainant Name <span class="text-danger">*</span></label>
                    <input type="text" name="complainant_name" class="form-control" value="{{ old('complainant_name') }}" required>
                </div>
                <div class="col-md-4 form-group">
                    <label>Phone <span class="text-danger">*</span></label>
                    <input type="text" name="phone" class="form-control" value="{{ old('phone') }}" required>
                </div>
                <div class="col-md-4 form-group">
                    <label>Complaint Type <span class="text-danger">*</span></label>
                    <input type="text" name="type" class="form-control" placeholder="e.g. Academic, Transport" value="{{ old('type') }}" required>
                </div>
                <div class="col-md-12 form-group">
                    <label>Description <span class="text-danger">*</span></label>
                    <textarea name="description" class="form-control" rows="4" required>{{ old('description') }}</textarea>
                </div>
                <div class="col-md-6 form-group">
                    <label>Complaint Date <span class="text-danger">*</span></label>
                    <input type="date" name="complaint_date" class="form-control" value="{{ old('complaint_date', now()->format('Y-m-d')) }}" required>
                </div>
                <div class="col-md-6 form-group mb-0">
                    <label>Assign To</label>
                    <select name="assigned_to" class="form-control">
                        <option value="">Select Staff</option>
                        @foreach($staff as $staff_member)
                            <option value="{{ $staff_member->id }}" {{ old('assigned_to') == $staff_member->id ? 'selected' : '' }}>{{ $staff_member->user->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
        </div>
        <div class="tpl-card-foot">
            <a href="{{ route('school.front-office.complaints.index') }}" class="btn tpl-btn-ghost">Cancel</a>
            <button type="submit" class="btn tpl-btn-primary"><i class="fas fa-save mr-1"></i> Save Complaint</button>
        </div>
    </form>
</div>
@stop
