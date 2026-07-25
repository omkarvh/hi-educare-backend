@extends('adminlte::page')
@section('title', 'Outputs — ' . $plan->name)

@section('content_header')
<div class="row mb-2">
    <div class="col-sm-6"><h1 class="m-0"><i class="fas fa-print mr-2"></i>Print Outputs</h1></div>
    <div class="col-sm-6">
        <ol class="breadcrumb float-sm-right">
            <li class="breadcrumb-item"><a href="{{ route('school.apps.seating.plans.index') }}">Plans</a></li>
            <li class="breadcrumb-item"><a href="{{ route('school.apps.seating.plans.show', $plan) }}">{{ $plan->name }}</a></li>
            <li class="breadcrumb-item active">Outputs</li>
        </ol>
    </div>
</div>
@stop

@section('content')

<a href="{{ route('school.apps.seating.plans.editor', $plan) }}" class="btn btn-outline-secondary btn-sm mb-3"><i class="fas fa-arrow-left mr-1"></i> Back to Seating</a>

@if($seated === 0)
    <div class="alert alert-warning">No seating has been generated yet. Generate the plan first.</div>
@else
<div class="row">
    <div class="col-md-6 col-lg-4 mb-3">
        <div class="card h-100">
            <div class="card-body text-center">
                <i class="fas fa-th fa-2x text-primary mb-2"></i>
                <h5>Hall Seating Chart</h5>
                <p class="text-muted small">Visual grid per hall — seat → student.</p>
                <a href="{{ route('school.apps.seating.plans.print.chart', $plan) }}" target="_blank" class="btn btn-primary btn-sm"><i class="fas fa-file-pdf mr-1"></i> Open PDF</a>
            </div>
        </div>
    </div>
    <div class="col-md-6 col-lg-4 mb-3">
        <div class="card h-100">
            <div class="card-body text-center">
                <i class="fas fa-list-ol fa-2x text-info mb-2"></i>
                <h5>Door / Notice List</h5>
                <p class="text-muted small">Per-hall roll list to post on the door.</p>
                <a href="{{ route('school.apps.seating.plans.print.door-list', $plan) }}" target="_blank" class="btn btn-info btn-sm"><i class="fas fa-file-pdf mr-1"></i> Open PDF</a>
            </div>
        </div>
    </div>
    <div class="col-md-6 col-lg-4 mb-3">
        <div class="card h-100">
            <div class="card-body text-center">
                <i class="fas fa-clipboard-check fa-2x text-success mb-2"></i>
                <h5>Invigilator Attendance</h5>
                <p class="text-muted small">Signature &amp; absent columns per hall.</p>
                <a href="{{ route('school.apps.seating.plans.print.attendance', $plan) }}" target="_blank" class="btn btn-success btn-sm"><i class="fas fa-file-pdf mr-1"></i> Open PDF</a>
            </div>
        </div>
    </div>
    <div class="col-md-6 col-lg-4 mb-3">
        <div class="card h-100">
            <div class="card-body text-center">
                <i class="fas fa-search fa-2x text-secondary mb-2"></i>
                <h5>Consolidated Index</h5>
                <p class="text-muted small">Student → hall + seat lookup, by class.</p>
                <a href="{{ route('school.apps.seating.plans.print.index', $plan) }}" target="_blank" class="btn btn-secondary btn-sm"><i class="fas fa-file-pdf mr-1"></i> Open PDF</a>
            </div>
        </div>
    </div>
    <div class="col-md-6 col-lg-4 mb-3">
        <div class="card h-100 border-warning">
            <div class="card-body text-center">
                <i class="fas fa-ticket-alt fa-2x text-warning mb-2"></i>
                <h5>Seat Slips <span class="badge badge-warning">Day-of</span></h5>
                <p class="text-muted small">Bulk grid with cut lines — print, cut, hand out.</p>
                <form action="{{ route('school.apps.seating.plans.print.slips', $plan) }}" method="GET" target="_blank" class="form-inline justify-content-center">
                    <select name="per_row" class="form-control form-control-sm mr-2">
                        <option value="2" selected>2 per row</option>
                        <option value="1">1 per row</option>
                        <option value="3">3 per row</option>
                    </select>
                    <button class="btn btn-warning btn-sm"><i class="fas fa-file-pdf mr-1"></i> Open PDF</button>
                </form>
            </div>
        </div>
    </div>
</div>
@endif
@stop
