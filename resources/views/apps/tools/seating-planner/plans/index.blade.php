@extends('adminlte::page')
@section('title', 'Seating Plans')

@section('content_header')
<div class="row mb-2">
    <div class="col-sm-6"><h1 class="m-0"><i class="fas fa-clipboard-list mr-2"></i>Seating Plans</h1></div>
    <div class="col-sm-6">
        <ol class="breadcrumb float-sm-right">
            <li class="breadcrumb-item"><a href="{{ route('school.apps.index') }}">Apps Center</a></li>
            <li class="breadcrumb-item"><a href="{{ route('school.apps.seating.index') }}">Seating Generator</a></li>
            <li class="breadcrumb-item active">Plans</li>
        </ol>
    </div>
</div>
@stop

@section('content')

<div class="mb-3">
    <a href="{{ route('school.apps.seating.index') }}" class="btn btn-outline-secondary btn-sm">
        <i class="fas fa-arrow-left mr-1"></i> Back
    </a>
    <a href="{{ route('school.apps.seating.plans.create') }}" class="btn btn-primary btn-sm float-right">
        <i class="fas fa-plus mr-1"></i> New Plan
    </a>
</div>

@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if(session('error'))<div class="alert alert-danger">{{ session('error') }}</div>@endif

<div class="card">
    <div class="card-body p-0">
        <table class="table table-hover mb-0">
            <thead>
                <tr>
                    <th>Plan</th>
                    <th>Exam</th>
                    <th>Sitting Date</th>
                    <th class="text-center">Pool</th>
                    <th class="text-center">Seated</th>
                    <th class="text-center">Status</th>
                    <th class="text-right">Actions</th>
                </tr>
            </thead>
            <tbody>
            @forelse($plans as $plan)
                <tr>
                    <td><a href="{{ route('school.apps.seating.plans.show', $plan) }}"><strong>{{ $plan->name }}</strong></a></td>
                    <td>{{ optional($plan->exam)->name ?? '—' }}</td>
                    <td>{{ optional($plan->sitting_date)->format('d M Y') ?? '—' }}</td>
                    <td class="text-center">{{ $plan->total_students }}</td>
                    <td class="text-center">{{ $plan->allocations_count }}</td>
                    <td class="text-center"><span class="badge badge-{{ $plan->status === 'finalized' ? 'success' : 'secondary' }}">{{ ucfirst($plan->status) }}</span></td>
                    <td class="text-right">
                        <a href="{{ route('school.apps.seating.plans.show', $plan) }}" class="btn btn-xs btn-outline-primary"><i class="fas fa-eye"></i></a>
                        @if($plan->status !== 'finalized')
                        <form action="{{ route('school.apps.seating.plans.destroy', $plan) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete this plan?');">
                            @csrf @method('DELETE')
                            <button class="btn btn-xs btn-outline-danger"><i class="fas fa-trash"></i></button>
                        </form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="text-center text-muted p-4">No seating plans yet. <a href="{{ route('school.apps.seating.plans.create') }}">Create one</a>.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if($plans->hasPages())
        <div class="card-footer">{{ $plans->links() }}</div>
    @endif
</div>
@stop
