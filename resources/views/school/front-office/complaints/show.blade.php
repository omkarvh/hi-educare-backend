@extends('adminlte::page')
@section('title', 'Complaint Details')

@section('content_header')
<div class="tpl-page-head">
    <h3 class="mb-0">Complaint Details #{{ $complaint->id }}</h3>
    <small class="text-muted">Full complaint record</small>
</div>
@stop

@section('content')
<div class="tpl-card no-hover">
    <div class="tpl-card-body">
        <dl class="row mb-0">
            <dt class="col-sm-3">Complainant Name</dt><dd class="col-sm-9">{{ $complaint->complainant_name }} ({{ $complaint->phone }})</dd>
            <dt class="col-sm-3">Complaint Date</dt><dd class="col-sm-9">{{ \Carbon\Carbon::parse($complaint->complaint_date)->format('d F, Y') }}</dd>
            <dt class="col-sm-3">Type</dt><dd class="col-sm-9">{{ $complaint->type }}</dd>
            <dt class="col-sm-3">Status</dt><dd class="col-sm-9">{!! $complaint->status !!}</dd>
            <dt class="col-sm-3">Assigned To</dt><dd class="col-sm-9">{{ $complaint->assignedStaff?->user?->name ?? 'N/A' }}</dd>
            <dt class="col-12"><hr></dt>
            <dt class="col-sm-3">Description</dt><dd class="col-sm-9">{!! nl2br(e($complaint->description)) !!}</dd>
            <dt class="col-sm-3">Action Taken</dt><dd class="col-sm-9">{!! nl2br(e($complaint->action_taken ?? 'No action taken yet.')) !!}</dd>
        </dl>
    </div>
    <div class="tpl-card-foot" style="justify-content: flex-start;">
        <a href="{{ route('school.front-office.complaints.index') }}" class="btn tpl-btn-ghost"><i class="fas fa-arrow-left mr-1"></i> Back to List</a>
    </div>
</div>
@stop
