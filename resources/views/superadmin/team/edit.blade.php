@extends('adminlte::page')

@section('title', 'Edit Team Member')

@section('content_header')
<h1>Edit Superadmin Team Member</h1>
@stop

@section('content')
<div class="row">
    <div class="col-md-8">
        @if (session('error'))
        <div class="alert alert-danger alert-dismissible fade show">
            <button type="button" class="close" data-dismiss="alert">&times;</button>
            <i class="fas fa-ban"></i> {{ session('error') }}
        </div>
        @endif
        <div class="card card-info">
            <div class="card-header">
                <h3 class="card-title">Update Account: {{ $admin->name }}</h3>
            </div>
            
            <form action="{{ route('superadmin.team.update', $admin->id) }}" method="POST">
                @csrf
                @method('PUT')
                <div class="card-body">
                    <div class="form-group">
                        <label for="name">Full Name</label>
                        <input type="text" name="name" class="form-control @error('name') is-invalid @enderror" id="name" placeholder="Enter Full Name" value="{{ old('name', $admin->name) }}" required>
                        @error('name')
                            <span class="error invalid-feedback">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="form-group">
                        <label for="email">Email Address</label>
                        <input type="email" name="email" class="form-control @error('email') is-invalid @enderror" id="email" placeholder="Enter Email" value="{{ old('email', $admin->email) }}" required>
                        @error('email')
                            <span class="error invalid-feedback">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="form-group">
                        <label for="password">Password (Leave blank to keep current)</label>
                        <input type="password" name="password" class="form-control @error('password') is-invalid @enderror" id="password" placeholder="Enter New Password">
                        <small class="text-muted">Min 8 characters, must include uppercase and numbers.</small>
                        @error('password')
                            <span class="error invalid-feedback">{{ $message }}</span>
                        @enderror
                    </div>

                    <hr>

                    <div class="form-group">
                        <label>Admin Type</label>
                        <div class="custom-control custom-radio">
                            <input class="custom-control-input" type="radio" id="type_root" name="is_restricted_admin" value="0" {{ old('is_restricted_admin', $admin->is_restricted_admin) == '0' ? 'checked' : '' }}>
                            <label for="type_root" class="custom-control-label">Root Superadmin (Global Access)</label>
                        </div>
                        <div class="custom-control custom-radio">
                            <input class="custom-control-input" type="radio" id="type_restricted" name="is_restricted_admin" value="1" {{ old('is_restricted_admin', $admin->is_restricted_admin) == '1' ? 'checked' : '' }}>
                            <label for="type_restricted" class="custom-control-label text-warning">Group Admin (scoped to selected branches)</label>
                        </div>
                    </div>

                    <div id="school_assignment_box" class="{{ old('is_restricted_admin', $admin->is_restricted_admin) == '1' ? '' : 'd-none' }}">
                        <div class="form-group">
                            <label for="schools">Assign Branches to Manage</label>
                            <select name="schools[]" id="schools" class="form-control select2 @error('schools') is-invalid @enderror" multiple="multiple" data-placeholder="Select Schools" style="width: 100%;">
                                @foreach($schools as $school)
                                    <option value="{{ $school->id }}" {{ (is_array(old('schools', $assignedSchoolIds)) && in_array($school->id, old('schools', $assignedSchoolIds))) ? 'selected' : '' }}>
                                        {{ $school->name }} ({{ $school->email }})
                                    </option>
                                @endforeach
                            </select>
                            <small class="text-info">This admin will strictly only see data for these selected schools. Assign several to model a multi-branch institution under one login.</small>
                            @error('schools')
                                <span class="error invalid-feedback">{{ $message }}</span>
                            @enderror
                        </div>
                    </div>
                </div>

                <div class="card-footer text-right">
                    <a href="{{ route('superadmin.team.index') }}" class="btn btn-default">Cancel</a>
                    @if(config('app.demo_mode'))
                    <button type="button" class="btn btn-info" disabled title="Saving is disabled in demo mode for security"><i class="fas fa-lock mr-1"></i> Update disabled in demo mode</button>
                    @else
                    <button type="submit" class="btn btn-info">Update Account</button>
                    @endif
                </div>
            </form>
        </div>
    </div>

    <div class="col-md-4">
        <div class="card card-outline card-info">
            <div class="card-header">
                <h3 class="card-title">Permissions Guide</h3>
            </div>
            <div class="card-body">
                <p><strong>Root Superadmin:</strong> Full control over the entire ecosystem. Can manage billing, servers, and all global settings.</p>
                <p class="text-warning mb-1"><strong>Group Admin:</strong> for multi-branch owners, regional managers, franchise partners and support staff.</p>
                <ul>
                    <li>Access only to assigned schools.</li>
                    <li>Gets the Branch Overview dashboard comparing those schools.</li>
                    <li>Cannot create or delete schools.</li>
                    <li>Cannot access Platform Settings.</li>
                </ul>
                <hr>
                <p class="text-sm text-muted"><strong>Note:</strong> Downgrading a Root admin to Group Admin will detach them from global platform operations immediately.</p>
            </div>
        </div>
    </div>
</div>
@stop

@section('css')
<style>
    .select2-container--default .select2-selection--multiple .select2-selection__choice {
        background-color: #17a2b8;
        border-color: #117a8b;
        color: #fff;
        padding: 0 10px;
        margin-top: .31rem;
    }
</style>
@stop

@section('js')
<script>
    $(function () {
        // Initialize Select2
        $('.select2').select2();

        // Toggle School Box
        $('input[name="is_restricted_admin"]').change(function() {
            if ($(this).val() == '1') {
                $('#school_assignment_box').removeClass('d-none').hide().fadeIn();
                $('#schools').attr('required', true);
            } else {
                $('#school_assignment_box').fadeOut(function() {
                    $(this).addClass('d-none');
                });
                $('#schools').attr('required', false);
            }
        });
    });
</script>
@stop
