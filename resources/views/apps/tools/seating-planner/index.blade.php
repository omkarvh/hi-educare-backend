@extends('adminlte::page')
@section('title', 'Seating Arrangement Generator')

@section('content_header')
<div class="row mb-2">
    <div class="col-sm-6"><h1 class="m-0"><i class="fas fa-th mr-2"></i>Seating Arrangement Generator</h1></div>
    <div class="col-sm-6">
        <ol class="breadcrumb float-sm-right">
            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
            <li class="breadcrumb-item"><a href="{{ route('school.apps.index') }}">Apps Center</a></li>
            <li class="breadcrumb-item active">Seating Generator</li>
        </ol>
    </div>
</div>
@stop

@section('content')

<a href="{{ route('school.apps.index') }}" class="btn btn-outline-secondary btn-sm mb-3">
    <i class="fas fa-arrow-left mr-1"></i> Back to Apps Center
</a>

@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if(session('error'))<div class="alert alert-danger">{{ session('error') }}</div>@endif

<div class="row">
    <div class="col-lg-3 col-6">
        <div class="small-box bg-info">
            <div class="inner"><h3>{{ $stats['active_halls'] }}</h3><p>Active Halls</p></div>
            <div class="icon"><i class="fas fa-door-open"></i></div>
            <a href="{{ route('school.apps.seating.halls.index') }}" class="small-box-footer">Manage Halls <i class="fas fa-arrow-circle-right"></i></a>
        </div>
    </div>
    <div class="col-lg-3 col-6">
        <div class="small-box bg-success">
            <div class="inner"><h3>{{ number_format($stats['total_capacity']) }}</h3><p>Total Seats</p></div>
            <div class="icon"><i class="fas fa-chair"></i></div>
            <a href="{{ route('school.apps.seating.halls.index') }}" class="small-box-footer">View <i class="fas fa-arrow-circle-right"></i></a>
        </div>
    </div>
    <div class="col-lg-3 col-6">
        <div class="small-box bg-warning">
            <div class="inner"><h3>{{ $stats['total_plans'] }}</h3><p>Seating Plans</p></div>
            <div class="icon"><i class="fas fa-clipboard-list"></i></div>
            <a href="{{ route('school.apps.seating.plans.index') }}" class="small-box-footer">View Plans <i class="fas fa-arrow-circle-right"></i></a>
        </div>
    </div>
    <div class="col-lg-3 col-6">
        <div class="small-box bg-secondary">
            <div class="inner"><h3>{{ $stats['total_halls'] }}</h3><p>Halls Registered</p></div>
            <div class="icon"><i class="fas fa-building"></i></div>
            <a href="{{ route('school.apps.seating.halls.create') }}" class="small-box-footer">Add Hall <i class="fas fa-arrow-circle-right"></i></a>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-6">
        <div class="card">
            <div class="card-header"><h3 class="card-title"><i class="fas fa-bolt mr-1"></i> Quick Actions</h3></div>
            <div class="card-body">
                <div class="row">
                    <div class="col-6 mb-2"><a href="{{ route('school.apps.seating.plans.create') }}" class="btn btn-primary btn-block"><i class="fas fa-magic mr-1"></i> New Plan</a></div>
                    <div class="col-6 mb-2"><a href="{{ route('school.apps.seating.plans.index') }}" class="btn btn-outline-primary btn-block"><i class="fas fa-clipboard-list mr-1"></i> All Plans</a></div>
                    <div class="col-6 mb-2"><a href="{{ route('school.apps.seating.halls.create') }}" class="btn btn-outline-secondary btn-block"><i class="fas fa-plus mr-1"></i> Add Hall</a></div>
                    <div class="col-6 mb-2"><a href="{{ route('school.apps.seating.halls.index') }}" class="btn btn-outline-secondary btn-block"><i class="fas fa-th-large mr-1"></i> Hall Registry</a></div>
                </div>
                <hr>
                <p class="text-muted mb-0">
                    <i class="fas fa-info-circle mr-1"></i>
                    Start by registering your exam halls (rows × columns). The plan builder, generator,
                    and printable seat slips are built on top of this registry.
                </p>
            </div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card">
            <div class="card-header"><h3 class="card-title"><i class="fas fa-history mr-1"></i> Recent Plans</h3></div>
            <div class="card-body p-0">
                @if($recentPlans->isEmpty())
                    <p class="text-muted p-3 mb-0">No seating plans yet.</p>
                @else
                    <table class="table table-sm mb-0">
                        <thead><tr><th>Plan</th><th>Exam</th><th>Date</th><th>Status</th></tr></thead>
                        <tbody>
                        @foreach($recentPlans as $plan)
                            <tr>
                                <td>{{ $plan->name }}</td>
                                <td>{{ optional($plan->exam)->name ?? '—' }}</td>
                                <td>{{ optional($plan->sitting_date)->format('d M Y') ?? '—' }}</td>
                                <td><span class="badge badge-{{ $plan->status === 'finalized' ? 'success' : 'secondary' }}">{{ ucfirst($plan->status) }}</span></td>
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
