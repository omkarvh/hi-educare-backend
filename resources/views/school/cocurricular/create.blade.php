@extends('adminlte::page')

@section('title', 'Add Cocurricular Area')

@section('content_header')
<h3 class="m-0 text-dark font-weight-bold">Add New Cocurricular Area</h3>
@stop

@section('content')
@if($errors->any())
<div class="alert alert-danger alert-dismissible fade show shadow-sm">
    <ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
    <button type="button" class="close text-white" data-dismiss="alert"><span>&times;</span></button>
</div>
@endif

<div class="row">
    <!-- Form Column -->
    <div class="col-md-8">
        <div class="card card-outline card-primary shadow-sm">
            <div class="card-header border-bottom-0 pb-0">
                <h3 class="card-title text-primary font-weight-bold"><i class="fas fa-palette mr-2"></i> Area Details</h3>
            </div>
            <form action="{{ route('school.cocurricular-areas.store') }}" method="POST">
                @csrf
                <div class="card-body pt-3 pb-2">
                    <div class="form-group mb-4">
                        <label for="name">Area Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control form-control-lg" id="name"
                            placeholder="e.g., Art & Culture, Health & Physical Education"
                            value="{{ old('name') }}" required>
                    </div>

                    <div class="form-group mb-2">
                        <label class="d-flex align-items-center">
                            Assign to Specific @terms('class') <span class="badge badge-info ml-2 shadow-sm font-weight-normal">Optional</span>
                        </label>
                        <select name="class_ids[]" class="form-control select2" multiple id="class_ids" data-placeholder="Choose specific classes...">
                            @foreach($classes as $class)
                            <option value="{{ $class->id }}" {{ collect(old('class_ids', []))->contains($class->id) ? 'selected' : '' }}>
                                {{ $class->name }}
                            </option>
                            @endforeach
                        </select>
                        <small class="form-text text-muted mt-2"><i class="fas fa-info-circle text-info"></i> If you leave this box completely empty, the area will automatically become available to all classes across the school.</small>
                    </div>
                </div>
                <div class="card-footer bg-white border-top text-right">
                    <a href="{{ route('school.cocurricular-areas.index') }}" class="btn btn-secondary shadow-sm px-4 mr-2">Cancel</a>
                    <button type="submit" class="btn btn-primary shadow-sm px-5"><i class="fas fa-save mr-2"></i> Save Area</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Instructions Column -->
    <div class="col-md-4">
        <div class="card card-outline card-info shadow-sm h-100">
            <div class="card-header bg-light border-bottom-0 pb-2">
                <h3 class="card-title text-info font-weight-bold"><i class="fas fa-book-open mr-2"></i> Documentation</h3>
            </div>
            <div class="card-body bg-light pt-0">
                <div class="callout callout-info border-info shadow-none bg-white mb-3 mt-1">
                    <h6 class="font-weight-bold text-dark mb-1"><i class="fas fa-theater-masks text-info mr-1"></i> What are they?</h6>
                    <p class="text-sm text-muted mb-0">Cocurricular areas are non-scholastic domains where a student's personal growth is assessed. Common examples include <em>Discipline</em>, <em>Work Education</em>, and <em>Art & Culture</em>.</p>
                </div>

                <div class="callout callout-success border-success shadow-none bg-white mb-3">
                    <h6 class="font-weight-bold text-dark mb-1"><i class="fas fa-users text-success mr-1"></i> @term('class') Assignments</h6>
                    <p class="text-sm text-muted mb-0">Some areas are age-specific. For example, Nursery might be assessed on "Motor Skills", while Grade 10 is assessed on "Work Education". Select exactly which classes this applies to.</p>
                </div>

                <div class="callout callout-warning border-warning shadow-none bg-white mb-0">
                    <h6 class="font-weight-bold text-dark mb-1"><i class="fas fa-star-half-alt text-warning mr-1"></i> How are they graded?</h6>
                    <p class="text-sm text-muted mb-0">Unlike scholastic exams, cocurricular areas do not utilize numerical marks (e.g., 90/100). They are assessed strictly using Grade Scales (e.g., "A", "B", "C") or Descriptive Indicators.</p>
                </div>
            </div>
        </div>
    </div>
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