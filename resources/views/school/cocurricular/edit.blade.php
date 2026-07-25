@extends('adminlte::page')

@section('title', 'Edit Cocurricular Area')

@section('content_header')
<h3>Edit Cocurricular Area: {{ $cocurricularArea->name }}</h3>
@stop

@section('content')
@if($errors->any())
<div class="alert alert-danger alert-dismissible fade show">
    <ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
    <button type="button" class="close" data-dismiss="alert"><span>&times;</span></button>
</div>
@endif

<div class="card">
    <form action="{{ route('school.cocurricular-areas.update', $cocurricularArea) }}" method="POST">
        @csrf
        @method('PUT')
        <div class="card-body">
            <div class="form-group">
                <label for="name">Area Name <span class="text-danger">*</span></label>
                <input type="text" name="name" class="form-control" id="name"
                    value="{{ old('name', $cocurricularArea->name) }}" required>
            </div>

            <div class="form-group">
                <label>Assign to @terms('class')
                    <small class="text-muted">(leave empty = available to all classes)</small>
                </label>
                <select name="class_ids[]" class="form-control select2" multiple id="class_ids">
                    @foreach($classes as $class)
                    <option value="{{ $class->id }}"
                        {{ in_array($class->id, old('class_ids', $assignedClassIds)) ? 'selected' : '' }}>
                        {{ $class->name }}
                    </option>
                    @endforeach
                </select>
            </div>
        </div>
        <div class="card-footer">
            <button type="submit" class="btn btn-primary">Update Area</button>
            <a href="{{ route('school.cocurricular-areas.index') }}" class="btn btn-secondary">Cancel</a>
        </div>
    </form>
</div>
@stop

@push('js')
<script>
    $(document).ready(function() {
        $('.select2').select2({
            placeholder: 'Select classes...',
            allowClear: true
        });
    });
</script>
@endpush