@extends('adminlte::page')
@section('title', 'Add Notification Type')
@section('content_header')<h1>Add New Notification Type</h1>@stop

@section('content')
<form action="{{ route('superadmin.notification-types.store') }}" method="POST">
    @csrf
    <div class="card card-outline card-primary">
        <div class="card-body">
            <div class="form-group">
                <label>Name (Technical Key) <span class="text-danger">*</span></label>
                <input type="text" name="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name') }}" placeholder="e.g., parent_fee_paid">
                <small class="form-text text-muted">Must be lowercase letters and underscores only. This is used by developers.</small>
                @error('name')<span class="invalid-feedback">{{ $message }}</span>@enderror
            </div>
            <div class="form-group">
                <label>Description <span class="text-danger">*</span></label>
                <input type="text" name="description" class="form-control @error('description') is-invalid @enderror" value="{{ old('description') }}" placeholder="A friendly description for the School Admin">
                 @error('description')<span class="invalid-feedback">{{ $message }}</span>@enderror
            </div>
            <div class="form-group">
                <label>Platform Status</label>
                <select name="is_active" class="form-control">
                    <option value="1">Active (Visible to School Admins)</option>
                    <option value="0">Inactive (Hidden from School Admins)</option>
                </select>
            </div>
        </div>
        <div class="card-footer text-right">
             <a href="{{ route('superadmin.notification-types.index') }}" class="btn btn-secondary">Cancel</a>
            <button type="submit" class="btn btn-primary">Create Notification Type</button>
        </div>
    </div>
</form>
@stop