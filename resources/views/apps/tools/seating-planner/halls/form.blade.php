@extends('adminlte::page')
@section('title', $hall->exists ? 'Edit Hall' : 'Add Hall')

@section('content_header')
<div class="row mb-2">
    <div class="col-sm-6"><h1 class="m-0"><i class="fas fa-door-open mr-2"></i>{{ $hall->exists ? 'Edit Hall' : 'Add Hall' }}</h1></div>
    <div class="col-sm-6">
        <ol class="breadcrumb float-sm-right">
            <li class="breadcrumb-item"><a href="{{ route('school.apps.seating.index') }}">Seating Generator</a></li>
            <li class="breadcrumb-item"><a href="{{ route('school.apps.seating.halls.index') }}">Halls</a></li>
            <li class="breadcrumb-item active">{{ $hall->exists ? 'Edit' : 'Add' }}</li>
        </ol>
    </div>
</div>
@stop

@section('content')

@if($errors->any())
    <div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
@endif

<form action="{{ $action }}" method="POST">
    @csrf
    @if($method === 'PUT') @method('PUT') @endif

    <div class="row">
        <div class="col-md-8">
            <div class="card">
                <div class="card-header"><h3 class="card-title">Hall Details</h3></div>
                <div class="card-body">
                    <div class="form-group">
                        <label>Hall Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control" value="{{ old('name', $hall->name) }}" required placeholder="e.g. Room 101 / Main Hall">
                    </div>
                    <div class="row">
                        <div class="col-md-4 form-group">
                            <label>Code</label>
                            <input type="text" name="code" class="form-control" value="{{ old('code', $hall->code) }}" placeholder="R101">
                        </div>
                        <div class="col-md-4 form-group">
                            <label>Building</label>
                            <input type="text" name="building" class="form-control" value="{{ old('building', $hall->building) }}">
                        </div>
                        <div class="col-md-4 form-group">
                            <label>Floor</label>
                            <input type="text" name="floor" class="form-control" value="{{ old('floor', $hall->floor) }}">
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Notes</label>
                        <textarea name="notes" class="form-control" rows="2">{{ old('notes', $hall->notes) }}</textarea>
                    </div>
                    <div class="form-group mb-0">
                        <div class="custom-control custom-switch">
                            <input type="checkbox" name="is_active" value="1" class="custom-control-input" id="is_active" {{ old('is_active', $hall->is_active) ? 'checked' : '' }}>
                            <label class="custom-control-label" for="is_active">Active (available for seating plans)</label>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card">
                <div class="card-header"><h3 class="card-title">Layout &amp; Capacity</h3></div>
                <div class="card-body">
                    <div class="form-group">
                        <label>Rows <span class="text-danger">*</span></label>
                        <input type="number" name="rows" id="rows" class="form-control cap-input" min="1" max="100" value="{{ old('rows', $hall->rows) }}" required>
                    </div>
                    <div class="form-group">
                        <label>Columns <span class="text-danger">*</span></label>
                        <input type="number" name="columns" id="columns" class="form-control cap-input" min="1" max="100" value="{{ old('columns', $hall->columns) }}" required>
                    </div>
                    <div class="form-group">
                        <label>Seats per position <span class="text-danger">*</span></label>
                        <input type="number" name="seats_per_position" id="spp" class="form-control cap-input" min="1" max="5" value="{{ old('seats_per_position', $hall->seats_per_position) }}" required>
                        <small class="text-muted">Use 2–3 for shared benches.</small>
                    </div>
                    <div class="alert alert-info mb-0 text-center">
                        Capacity: <strong id="capPreview">0</strong> seats
                    </div>
                </div>
            </div>
            <button type="submit" class="btn btn-primary btn-block"><i class="fas fa-save mr-1"></i> Save Hall</button>
            <a href="{{ route('school.apps.seating.halls.index') }}" class="btn btn-link btn-block">Cancel</a>
        </div>
    </div>
</form>

@stop

@section('js')
<script>
    function recalcCap() {
        var r = parseInt(document.getElementById('rows').value) || 0;
        var c = parseInt(document.getElementById('columns').value) || 0;
        var s = parseInt(document.getElementById('spp').value) || 1;
        document.getElementById('capPreview').textContent = Math.max(0, r * c * Math.max(1, s));
    }
    document.querySelectorAll('.cap-input').forEach(function (el) { el.addEventListener('input', recalcCap); });
    recalcCap();
</script>
@stop
