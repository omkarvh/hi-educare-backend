@extends('adminlte::page')
@section('title', $plan->name)

@section('content_header')
<div class="row mb-2">
    <div class="col-sm-6"><h1 class="m-0"><i class="fas fa-clipboard-list mr-2"></i>{{ $plan->name }}</h1></div>
    <div class="col-sm-6">
        <ol class="breadcrumb float-sm-right">
            <li class="breadcrumb-item"><a href="{{ route('school.apps.seating.index') }}">Seating Generator</a></li>
            <li class="breadcrumb-item"><a href="{{ route('school.apps.seating.plans.index') }}">Plans</a></li>
            <li class="breadcrumb-item active">{{ $plan->name }}</li>
        </ol>
    </div>
</div>
@stop

@section('content')

<a href="{{ route('school.apps.seating.plans.index') }}" class="btn btn-outline-secondary btn-sm mb-3"><i class="fas fa-arrow-left mr-1"></i> Back</a>

@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if(session('error'))<div class="alert alert-danger">{{ session('error') }}</div>@endif

@php
    $pool = $summary['total'];
    $cap  = (int) $plan->halls->sum('capacity');
    $over = $pool > $cap;
@endphp

<div class="row">
    <div class="col-md-4">
        <div class="info-box">
            <span class="info-box-icon bg-info"><i class="fas fa-user-graduate"></i></span>
            <div class="info-box-content"><span class="info-box-text">Students in pool</span><span class="info-box-number">{{ $pool }}</span></div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="info-box">
            <span class="info-box-icon bg-success"><i class="fas fa-chair"></i></span>
            <div class="info-box-content"><span class="info-box-text">Total seats</span><span class="info-box-number">{{ $cap }}</span></div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="info-box">
            <span class="info-box-icon {{ $over ? 'bg-danger' : 'bg-secondary' }}"><i class="fas fa-balance-scale"></i></span>
            <div class="info-box-content"><span class="info-box-text">Fit</span><span class="info-box-number">{{ $over ? 'Over by '.($pool-$cap) : ($cap-$pool).' spare' }}</span></div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-6">
        <div class="card">
            <div class="card-header"><h3 class="card-title">Details</h3></div>
            <div class="card-body p-0">
                <table class="table table-sm mb-0">
                    <tr><th class="pl-3">Exam</th><td>{{ optional($plan->exam)->name ?? '—' }}</td></tr>
                    <tr><th class="pl-3">Sitting date</th><td>{{ optional($plan->sitting_date)->format('d M Y') ?? '—' }}</td></tr>
                    <tr><th class="pl-3">Session</th><td>{{ optional($plan->academicSession)->name ?? '—' }}</td></tr>
                    <tr><th class="pl-3">Strategy</th><td>{{ ucfirst($plan->strategy) }} · {{ $plan->fill_order }}-major · gap {{ $plan->seat_gap }}</td></tr>
                    <tr><th class="pl-3">Status</th><td><span class="badge badge-{{ $plan->isFinalized() ? 'success' : 'secondary' }}">{{ ucfirst($plan->status) }}</span></td></tr>
                </table>
            </div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card">
            <div class="card-header"><h3 class="card-title">Classes in scope</h3></div>
            <div class="card-body">
                @foreach($plan->scope_json ?? [] as $entry)
                    <span class="badge badge-light border mr-1 mb-1">
                        {{ optional($classes->get($entry['class_id']))->name ?? ('Class #'.$entry['class_id']) }}
                        @if(!empty($entry['section_id']))· sec {{ $entry['section_id'] }}@else· all @endif
                    </span>
                @endforeach
            </div>
        </div>
        <div class="card">
            <div class="card-header"><h3 class="card-title">Halls</h3></div>
            <div class="card-body">
                @foreach($plan->halls as $hall)
                    <span class="badge badge-info mr-1 mb-1">{{ $hall->name }} ({{ $hall->capacity }})</span>
                @endforeach
            </div>
        </div>
    </div>
</div>

@php $seated = $plan->allocations()->count(); @endphp
<div class="card card-outline card-primary">
    <div class="card-body text-center">
        @if($over)
            <p class="text-danger mb-2"><i class="fas fa-exclamation-triangle mr-1"></i> The pool exceeds available seats. Add halls before generating.</p>
        @endif

        @if($seated > 0)
            <p class="mb-2"><span class="badge badge-success">{{ $seated }} students seated</span></p>
            <a href="{{ route('school.apps.seating.plans.editor', $plan) }}" class="btn btn-primary">
                <i class="fas fa-th mr-1"></i> View / Edit Seating
            </a>
            <a href="{{ route('school.apps.seating.plans.outputs', $plan) }}" class="btn btn-outline-primary">
                <i class="fas fa-print mr-1"></i> Print Outputs
            </a>
            <a href="{{ route('school.apps.seating.plans.invigilators.index', $plan) }}" class="btn btn-outline-secondary">
                <i class="fas fa-user-shield mr-1"></i> Invigilators
            </a>
        @endif

        @if($plan->isFinalized())
            <div class="alert alert-success d-inline-block mt-2 mb-2">
                <i class="fas fa-lock mr-1"></i> Finalized{{ $plan->finalized_at ? ' on '.$plan->finalized_at->format('d M Y H:i') : '' }} — locked against edits.
            </div>
            <div>
                <form action="{{ route('school.apps.seating.plans.unlock', $plan) }}" method="POST" class="d-inline" onsubmit="return confirm('Unlock for editing?');">
                    @csrf
                    <button class="btn btn-outline-warning"><i class="fas fa-unlock mr-1"></i> Unlock</button>
                </form>
            </div>
        @else
            <form action="{{ route('school.apps.seating.plans.generate', $plan) }}" method="POST" class="d-inline"
                  onsubmit="return {{ $seated > 0 ? "confirm('Regenerate? This discards the current arrangement, including manual edits.')" : 'true' }};">
                @csrf
                <button class="btn btn-success" {{ $pool === 0 ? 'disabled' : '' }}>
                    <i class="fas fa-magic mr-1"></i> {{ $seated > 0 ? 'Regenerate' : 'Generate Seating' }}
                </button>
            </form>
            @if($seated > 0)
                <form action="{{ route('school.apps.seating.plans.finalize', $plan) }}" method="POST" class="d-inline" onsubmit="return confirm('Finalize and lock this plan?');">
                    @csrf
                    <button class="btn btn-outline-success"><i class="fas fa-lock mr-1"></i> Finalize &amp; Lock</button>
                </form>
            @endif
        @endif

        <p class="text-muted mt-2 mb-0">Generation uses the <strong>{{ ucfirst($plan->strategy) }}</strong> strategy.</p>
    </div>
</div>
@stop
