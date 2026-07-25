@extends('adminlte::page')
@section('title', 'Edit Custom Field')
@section('content_header')<h3>Edit Custom Field</h3>@stop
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
        <div class="col-lg-8">
            <div class="tpl-card">
                <div class="tpl-card-head">
                    <div class="tpl-card-title"><i class="fas fa-pen"></i> Edit Custom Field</div>
                </div>
                <form action="{{ route('school.custom-fields.update', $customField->id) }}" method="POST">
                    @csrf
                    @method('PUT')
                    <div class="tpl-card-body tpl-form">
                        <div class="form-group">
                            <label>Field Name <span class="text-danger">*</span></label>
                            <input type="text" name="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name', $customField->name) }}" required>
                            @error('name')<span class="invalid-feedback">{{ $message }}</span>@enderror
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Belongs To <span class="text-danger">*</span></label>
                                    <select name="belongs_to" class="form-control @error('belongs_to') is-invalid @enderror" required>
                                        <option value="student" {{ old('belongs_to', $customField->belongs_to) == 'student' ? 'selected' : '' }}>Student Admission Form</option>
                                        <option value="staff" {{ old('belongs_to', $customField->belongs_to) == 'staff' ? 'selected' : '' }}>Staff Form</option>
                                    </select>
                                    @error('belongs_to')<span class="invalid-feedback">{{ $message }}</span>@enderror
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Field Type <span class="text-danger">*</span></label>
                                    <select name="type" id="type-select" class="form-control @error('type') is-invalid @enderror" required>
                                        <option value="text" {{ old('type', $customField->type) == 'text' ? 'selected' : '' }}>Short Text</option>
                                        <option value="number" {{ old('type', $customField->type) == 'number' ? 'selected' : '' }}>Number</option>
                                        <option value="date" {{ old('type', $customField->type) == 'date' ? 'selected' : '' }}>Date</option>
                                        <option value="textarea" {{ old('type', $customField->type) == 'textarea' ? 'selected' : '' }}>Text Area (Long)</option>
                                        <option value="dropdown" {{ old('type', $customField->type) == 'dropdown' ? 'selected' : '' }}>Dropdown</option>
                                        <option value="file" {{ old('type', $customField->type) == 'file' ? 'selected' : '' }}>File Upload</option>
                                    </select>
                                    @error('type')<span class="invalid-feedback">{{ $message }}</span>@enderror
                                </div>
                            </div>
                        </div>

                        @php
                            $optionsValue = old('options', is_array($customField->options) ? implode(', ', $customField->options) : '');
                        @endphp
                        <div class="form-group" id="options-group" style="{{ old('type', $customField->type) == 'dropdown' ? '' : 'display: none;' }}">
                            <label>Dropdown Options <span class="text-danger">*</span></label>
                            <input type="text" name="options" class="form-control @error('options') is-invalid @enderror" value="{{ $optionsValue }}" placeholder="Option 1, Option 2, Option 3">
                            <small class="form-text text-muted">Enter comma-separated values for the dropdown list.</small>
                            @error('options')<span class="invalid-feedback">{{ $message }}</span>@enderror
                        </div>

                        <div class="form-group mb-0 pt-3 mt-3" style="border-top: 1px solid var(--tpl-border);">
                            <div class="custom-control custom-switch">
                                <input type="checkbox" class="custom-control-input" name="is_required" id="is_required" value="1" {{ old('is_required', $customField->is_required) ? 'checked' : '' }}>
                                <label class="custom-control-label font-weight-bold" for="is_required">This field is required</label>
                            </div>
                        </div>
                    </div>
                    <div class="tpl-card-foot">
                        <a href="{{ route('school.custom-fields.index') }}" class="btn tpl-btn-ghost"><i class="fas fa-arrow-left mr-1"></i> Back</a>
                        <button type="submit" class="btn tpl-btn-primary"><i class="fas fa-save mr-1"></i> Update Field</button>
                    </div>
                </form>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="tpl-card">
                <div class="tpl-card-body">
                    <div class="tpl-aside-title"><i class="fas fa-lightbulb"></i> Tips</div>
                    <ul class="tpl-tips">
                        <li><strong>Changing the type</strong> does not convert data already saved for this field — existing values stay as they were entered.</li>
                        <li><strong>Dropdown options:</strong> removing an option won't erase it from records that already selected it; they keep the old value until edited.</li>
                        <li><strong>Belongs To:</strong> moving a field between Student and Staff hides it from the old form immediately.</li>
                        <li><strong>Required:</strong> only affects future data entry; existing blank records are not flagged.</li>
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
