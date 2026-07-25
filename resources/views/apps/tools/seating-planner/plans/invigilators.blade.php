@extends('adminlte::page')
@section('title', 'Invigilators — ' . $plan->name)

@section('content_header')
<div class="row mb-2">
    <div class="col-sm-6"><h1 class="m-0"><i class="fas fa-user-shield mr-2"></i>Invigilator Duty</h1></div>
    <div class="col-sm-6">
        <ol class="breadcrumb float-sm-right">
            <li class="breadcrumb-item"><a href="{{ route('school.apps.seating.plans.index') }}">Plans</a></li>
            <li class="breadcrumb-item"><a href="{{ route('school.apps.seating.plans.show', $plan) }}">{{ $plan->name }}</a></li>
            <li class="breadcrumb-item active">Invigilators</li>
        </ol>
    </div>
</div>
@stop

@section('content')

<a href="{{ route('school.apps.seating.plans.show', $plan) }}" class="btn btn-outline-secondary btn-sm mb-3"><i class="fas fa-arrow-left mr-1"></i> Back to Plan</a>

@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if(session('error'))<div class="alert alert-danger">{{ session('error') }}</div>@endif

<div class="row">
    @foreach($plan->halls as $hall)
        @php $assigned = $byHall->get($hall->id, collect()); @endphp
        <div class="col-md-6 mb-3">
            <div class="card h-100">
                <div class="card-header py-2">
                    <h3 class="card-title"><i class="fas fa-door-open mr-1"></i> {{ $hall->name }}</h3>
                    <span class="float-right badge badge-info">{{ $assigned->count() }} assigned</span>
                </div>
                <div class="card-body">
                    @forelse($assigned->sortByDesc(fn($i) => $i->role === 'chief') as $inv)
                        <div class="d-flex justify-content-between align-items-center border-bottom py-1">
                            <span>
                                <span class="badge badge-{{ $inv->role === 'chief' ? 'warning' : 'secondary' }} mr-1">{{ ucfirst($inv->role) }}</span>
                                {{ optional(optional($inv->staff)->user)->name ?? 'Staff #'.$inv->staff_id }}
                                @if(optional($inv->staff)->designation)<small class="text-muted">· {{ $inv->staff->designation }}</small>@endif
                            </span>
                            <form action="{{ route('school.apps.seating.plans.invigilators.destroy', [$plan, $inv->id]) }}" method="POST" onsubmit="return confirm('Remove?');">
                                @csrf @method('DELETE')
                                <button class="btn btn-xs btn-outline-danger"><i class="fas fa-times"></i></button>
                            </form>
                        </div>
                    @empty
                        <p class="text-muted mb-2">No invigilators yet.</p>
                    @endforelse

                    <form action="{{ route('school.apps.seating.plans.invigilators.store', $plan) }}" method="POST" class="form-inline mt-2">
                        @csrf
                        <input type="hidden" name="hall_id" value="{{ $hall->id }}">
                        <select name="staff_id" class="form-control form-control-sm mr-1 mb-1" required style="max-width:170px;">
                            <option value="">— Staff —</option>
                            @foreach($staff as $s)
                                <option value="{{ $s->id }}">{{ optional($s->user)->name }}</option>
                            @endforeach
                        </select>
                        <select name="role" class="form-control form-control-sm mr-1 mb-1">
                            <option value="assistant">Assistant</option>
                            <option value="chief">Chief</option>
                        </select>
                        <button class="btn btn-sm btn-primary mb-1"><i class="fas fa-plus"></i></button>
                    </form>
                </div>
            </div>
        </div>
    @endforeach
</div>
@stop
