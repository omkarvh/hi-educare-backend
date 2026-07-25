@extends('adminlte::page')
@section('title', 'Exam Halls')

@section('content_header')
<div class="row mb-2">
    <div class="col-sm-6"><h1 class="m-0"><i class="fas fa-door-open mr-2"></i>Exam Hall Registry</h1></div>
    <div class="col-sm-6">
        <ol class="breadcrumb float-sm-right">
            <li class="breadcrumb-item"><a href="{{ route('school.apps.index') }}">Apps Center</a></li>
            <li class="breadcrumb-item"><a href="{{ route('school.apps.seating.index') }}">Seating Generator</a></li>
            <li class="breadcrumb-item active">Halls</li>
        </ol>
    </div>
</div>
@stop

@section('content')

<div class="mb-3">
    <a href="{{ route('school.apps.seating.index') }}" class="btn btn-outline-secondary btn-sm">
        <i class="fas fa-arrow-left mr-1"></i> Back
    </a>
    <a href="{{ route('school.apps.seating.halls.create') }}" class="btn btn-primary btn-sm float-right">
        <i class="fas fa-plus mr-1"></i> Add Hall
    </a>
</div>

@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if(session('error'))<div class="alert alert-danger">{{ session('error') }}</div>@endif

<div class="card">
    <div class="card-body p-0">
        <table class="table table-hover mb-0">
            <thead>
                <tr>
                    <th>Hall</th>
                    <th>Location</th>
                    <th class="text-center">Layout</th>
                    <th class="text-center">Capacity</th>
                    <th class="text-center">Status</th>
                    <th class="text-right">Actions</th>
                </tr>
            </thead>
            <tbody>
            @forelse($halls as $hall)
                <tr>
                    <td>
                        <strong>{{ $hall->name }}</strong>
                        @if($hall->code)<span class="text-muted">({{ $hall->code }})</span>@endif
                    </td>
                    <td>{{ collect([$hall->building, $hall->floor])->filter()->implode(' · ') ?: '—' }}</td>
                    <td class="text-center">{{ $hall->rows }} × {{ $hall->columns }}@if($hall->seats_per_position > 1) × {{ $hall->seats_per_position }}/bench @endif</td>
                    <td class="text-center"><span class="badge badge-info">{{ $hall->capacity }} seats</span></td>
                    <td class="text-center">
                        <form action="{{ route('school.apps.seating.halls.toggle', $hall) }}" method="POST" class="d-inline">
                            @csrf
                            <button class="btn btn-xs btn-{{ $hall->is_active ? 'success' : 'secondary' }}">
                                {{ $hall->is_active ? 'Active' : 'Inactive' }}
                            </button>
                        </form>
                    </td>
                    <td class="text-right">
                        <a href="{{ route('school.apps.seating.halls.edit', $hall) }}" class="btn btn-xs btn-outline-primary"><i class="fas fa-edit"></i></a>
                        <form action="{{ route('school.apps.seating.halls.destroy', $hall) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete this hall?');">
                            @csrf @method('DELETE')
                            <button class="btn btn-xs btn-outline-danger"><i class="fas fa-trash"></i></button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="text-center text-muted p-4">No halls registered yet. <a href="{{ route('school.apps.seating.halls.create') }}">Add your first hall</a>.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@stop
