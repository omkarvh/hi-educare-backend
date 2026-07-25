@extends('adminlte::page')
@section('title', 'Update Complaint')

@section('content_header')
<div class="tpl-page-head">
    <h3 class="mb-0">Update Complaint #{{ $complaint->id }}</h3>
    <small class="text-muted">Update complaint details and resolution</small>
</div>
@stop

@section('content')
@include('school.partials._alerts')

<div class="tpl-card no-hover tpl-form">
    <div class="tpl-card-head">
        <h5 class="tpl-card-title"><i class="fas fa-exclamation-circle"></i> Complaint #{{ $complaint->id }}</h5>
    </div>
    <form action="{{ route('school.front-office.complaints.update', $complaint) }}" method="POST">
        @csrf
        @method('PUT')
        <div class="tpl-card-body">
            <div class="row">
                <div class="col-md-4 form-group"><label>Complainant Name</label><input type="text" name="complainant_name" class="form-control" value="{{ old('complainant_name', $complaint->complainant_name) }}" required></div>
                <div class="col-md-4 form-group"><label>Phone</label><input type="text" name="phone" class="form-control" value="{{ old('phone', $complaint->phone) }}" required></div>
                <div class="col-md-4 form-group"><label>Complaint Type</label><input type="text" name="type" class="form-control" value="{{ old('type', $complaint->type) }}" required></div>
                <div class="col-md-12 form-group"><label>Description</label><textarea name="description" class="form-control" rows="3" required>{{ old('description', $complaint->description) }}</textarea></div>
                <div class="col-md-12 form-group"><label>Action Taken</label><textarea name="action_taken" class="form-control" rows="3">{{ old('action_taken', $complaint->action_taken) }}</textarea></div>
                <div class="col-md-4 form-group"><label>Complaint Date</label><input type="date" name="complaint_date" class="form-control" value="{{ old('complaint_date', $complaint->complaint_date) }}" required></div>
                <div class="col-md-4 form-group"><label>Assign To</label>
                    <select name="assigned_to" class="form-control">
                        <option value="">Select Staff</option>
                        @foreach($staff as $staff_member)
                            <option value="{{ $staff_member->id }}" {{ $complaint->assigned_to == $staff_member->id ? 'selected' : '' }}>{{ $staff_member->user->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4 form-group mb-0"><label>Status</label>
                    <select name="status" class="form-control" required>
                        <option value="Open" {{ $complaint->status == 'Open' ? 'selected' : '' }}>Open</option>
                        <option value="In Progress" {{ $complaint->status == 'In Progress' ? 'selected' : '' }}>In Progress</option>
                        <option value="Resolved" {{ $complaint->status == 'Resolved' ? 'selected' : '' }}>Resolved</option>
                        <option value="Closed" {{ $complaint->status == 'Closed' ? 'selected' : '' }}>Closed</option>
                    </select>
                </div>
            </div>
        </div>
        <div class="tpl-card-foot">
            <a href="{{ route('school.front-office.complaints.index') }}" class="btn tpl-btn-ghost">Cancel</a>
            <button type="submit" class="btn tpl-btn-primary"><i class="fas fa-save mr-1"></i> Update Complaint</button>
        </div>
    </form>
</div>
@stop
