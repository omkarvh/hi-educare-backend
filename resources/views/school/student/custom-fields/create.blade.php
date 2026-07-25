@extends('adminlte::page')
@section('title', 'Add Custom Field')
@section('content_header')<h3>Add New Custom Field</h3>@stop
@section('content')

    @if($errors->any())
        <div class="alert alert-danger alert-dismissible fade show">
            <button type="button" class="close" data-dismiss="alert">&times;</button>
            <h5><i class="icon fas fa-exclamation-triangle"></i> Please fix the following errors:</h5>
            <ul class="mb-0">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="row">
        <!-- Input Form Column -->
        <div class="col-lg-8">
            <div class="tpl-card">
                <div class="tpl-card-head">
                    <div class="tpl-card-title"><i class="fas fa-plus"></i> Field Configuration</div>
                </div>
                <form action="{{ route('school.custom-fields.store') }}" method="POST">
                    @csrf
                    <div class="tpl-card-body tpl-form">
                        <div class="form-group">
                            <label>Field Name <span class="text-danger">*</span></label>
                            <input type="text" name="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name') }}" placeholder="e.g., Aadhaar Number, Blood Group" required>
                            @error('name')<span class="invalid-feedback">{{ $message }}</span>@enderror
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Belongs To <span class="text-danger">*</span></label>
                                    <select name="belongs_to" class="form-control @error('belongs_to') is-invalid @enderror" required>
                                        <option value="student" {{ old('belongs_to') == 'student' ? 'selected' : '' }}>Student Admission Form</option>
                                        <option value="staff" {{ old('belongs_to') == 'staff' ? 'selected' : '' }}>Staff Form</option>
                                    </select>
                                    @error('belongs_to')<span class="invalid-feedback">{{ $message }}</span>@enderror
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Field Type <span class="text-danger">*</span></label>
                                    <select name="type" id="type-select" class="form-control @error('type') is-invalid @enderror" required>
                                        <option value="text" {{ old('type') == 'text' ? 'selected' : '' }}>Short Text</option>
                                        <option value="number" {{ old('type') == 'number' ? 'selected' : '' }}>Number</option>
                                        <option value="date" {{ old('type') == 'date' ? 'selected' : '' }}>Date</option>
                                        <option value="textarea" {{ old('type') == 'textarea' ? 'selected' : '' }}>Text Area (Long)</option>
                                        <option value="dropdown" {{ old('type') == 'dropdown' ? 'selected' : '' }}>Dropdown</option>
                                        <option value="file" {{ old('type') == 'file' ? 'selected' : '' }}>File Upload</option>
                                    </select>
                                    @error('type')<span class="invalid-feedback">{{ $message }}</span>@enderror
                                </div>
                            </div>
                        </div>

                        <div class="form-group" id="options-group" style="{{ old('type') == 'dropdown' ? '' : 'display: none;' }}">
                            <label>Dropdown Options <span class="text-danger">*</span></label>
                            <input type="text" name="options" class="form-control @error('options') is-invalid @enderror" value="{{ old('options') }}" placeholder="Option 1, Option 2, Option 3">
                            <small class="form-text text-muted">Enter comma-separated values for the dropdown list.</small>
                            @error('options')<span class="invalid-feedback">{{ $message }}</span>@enderror
                        </div>

                        <div class="form-group mb-0 pt-3 mt-3" style="border-top: 1px solid var(--tpl-border);">
                            <div class="custom-control custom-switch">
                                <input type="checkbox" class="custom-control-input" id="is_required" name="is_required" value="1" {{ old('is_required') ? 'checked' : '' }}>
                                <label class="custom-control-label font-weight-bold" for="is_required">This field is absolutely required during data entry</label>
                            </div>
                        </div>
                    </div>
                    <div class="tpl-card-foot">
                        <a href="{{ route('school.custom-fields.index') }}" class="btn tpl-btn-ghost"><i class="fas fa-arrow-left mr-1"></i> Cancel</a>
                        <button type="submit" class="btn tpl-btn-primary"><i class="fas fa-save mr-1"></i> Save Custom Field</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Documentation Column -->
        <div class="col-lg-4">
            <div class="tpl-card">
                <div class="tpl-card-body">
                    <div class="tpl-aside-title"><i class="fas fa-book-open"></i> Understanding Custom Fields</div>
                    <ul class="tpl-tips">
                        <li><strong>What are they?</strong> Custom fields dynamically stretch your database, allowing you to collect specialized data beyond standard forms (e.g., <strong>Aadhaar Number</strong>, <strong>Bus Route</strong>, <strong>Caste</strong>).</li>
                        <li><strong>Belongs To (Scope):</strong> a <strong>Students</strong> field instantly appears on all online and offline Admission Forms; a <strong>Staff</strong> field only asks HR during onboarding.</li>
                        <li><strong>Short Text:</strong> general details (e.g. Religion). <strong>Number:</strong> forces strict numeric input. <strong>Date:</strong> spawns a calendar UI.</li>
                        <li><strong>Text Area:</strong> multiline box (e.g. Medical History). <strong>Dropdown:</strong> select from fixed choices. <strong>File:</strong> upload a document.</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
@stop

@section('js')
<script>
    $(function() {
        $('#type-select').on('change', function() {
            if ($(this).val() === 'dropdown') {
                $('#options-group').show();
            } else {
                $('#options-group').hide();
            }
        });
    });
</script>
@stop
