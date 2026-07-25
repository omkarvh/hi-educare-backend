@extends('adminlte::page')
@section('title', 'Edit Notification Type')
@section('content_header')<h1>Edit Notification Type</h1>@stop

@section('content')
<form action="{{ route('superadmin.notification-types.update', $notificationType) }}" method="POST">
    @csrf
    @method('PUT')
    <div class="card card-outline card-primary">
        <div class="card-body">
            <div class="form-group">
                <label>Name (Technical Key) <span class="text-danger">*</span></label>
                <input type="text" name="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name', $notificationType->name) }}">
                <small class="form-text text-muted">Must be lowercase letters and underscores only. This is used by developers.</small>
                @error('name')<span class="invalid-feedback">{{ $message }}</span>@enderror
            </div>
            <div class="form-group">
                <label>Description <span class="text-danger">*</span></label>
                <input type="text" name="description" class="form-control @error('description') is-invalid @enderror" value="{{ old('description', $notificationType->description) }}">
                 @error('description')<span class="invalid-feedback">{{ $message }}</span>@enderror
            </div>
            <div class="form-group">
                <label>Platform Status</label>
                <select name="is_active" class="form-control">
                    <option value="1" {{ old('is_active', $notificationType->is_active) ? 'selected' : '' }}>Active (Visible to School Admins)</option>
                    <option value="0" {{ !old('is_active', $notificationType->is_active) ? 'selected' : '' }}>Inactive (Hidden from School Admins)</option>
                </select>
            </div>
        </div>
        <div class="card-footer text-right">
             <a href="{{ route('superadmin.notification-types.index') }}" class="btn btn-secondary">Cancel</a>
            <button type="submit" class="btn btn-primary">Update Notification Type</button>
        </div>
    </div>
</form>
@stop