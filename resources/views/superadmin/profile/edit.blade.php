@extends('adminlte::page')

@section('title', 'My Profile')

@section('content_header')
<div class="d-flex flex-wrap align-items-center justify-content-between">
    <div>
        <h3 class="mb-0">My Profile</h3>
        <small class="text-muted">Manage your account credentials and details</small>
    </div>
</div>
@stop

@section('content')

{{-- Flash / validation messages --}}
@if(session('success'))
    <div class="tpl-banner is-success mb-3">
        <i class="fas fa-check-circle"></i> {{ session('success') }}
    </div>
@endif

@if($errors->any())
    <div class="tpl-banner is-danger mb-3">
        <i class="fas fa-exclamation-triangle"></i> Please fix the following:
        <ul class="mb-0 mt-1 pl-3">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<div class="row tpl-form">
    {{-- ── Change Password ── --}}
    <div class="col-lg-6 mb-3">
        <div class="tpl-card no-hover h-100 d-flex flex-column">
            <div class="tpl-card-head">
                <h3 class="tpl-card-title"><i class="fas fa-key"></i> Change Password</h3>
            </div>
            <form action="{{ route('superadmin.profile.update-password') }}" method="POST" class="d-flex flex-column flex-grow-1">
                @csrf
                <div class="tpl-card-body flex-grow-1">
                    {{-- Current Password --}}
                    <div class="form-group">
                        <label for="current_password">Current Password</label>
                        <div class="input-group">
                            <div class="input-group-prepend">
                                <span class="input-group-text"><i class="fas fa-lock"></i></span>
                            </div>
                            <input type="password" name="current_password" id="current_password" class="form-control @error('current_password') is-invalid @enderror" placeholder="Enter your current password" required>
                        </div>
                        @error('current_password')
                            <small class="text-danger">{{ $message }}</small>
                        @enderror
                    </div>

                    {{-- New Password --}}
                    <div class="form-group">
                        <label for="password">New Password</label>
                        <div class="input-group">
                            <div class="input-group-prepend">
                                <span class="input-group-text"><i class="fas fa-key"></i></span>
                            </div>
                            <input type="password" name="password" id="password" class="form-control @error('password') is-invalid @enderror" placeholder="Enter a new, strong password" required>
                        </div>
                        @error('password')
                            <small class="text-danger">{{ $message }}</small>
                        @enderror
                    </div>

                    {{-- Confirm New Password --}}
                    <div class="form-group mb-0">
                        <label for="password_confirmation">Confirm New Password</label>
                        <div class="input-group">
                            <div class="input-group-prepend">
                                <span class="input-group-text"><i class="fas fa-key"></i></span>
                            </div>
                            <input type="password" name="password_confirmation" id="password_confirmation" class="form-control" placeholder="Confirm the new password" required>
                        </div>
                    </div>
                </div>
                <div class="tpl-card-foot">
                    @if(config('app.demo_mode'))
                        <button type="button" class="btn tpl-btn-ghost" disabled title="Disabled in demo mode for security"><i class="fas fa-lock mr-1"></i> Update disabled in demo</button>
                    @else
                        <button type="submit" class="btn tpl-btn-primary"><i class="fas fa-save mr-1"></i> Update Password</button>
                    @endif
                </div>
            </form>
        </div>
    </div>

    {{-- ── Account Information ── --}}
    <div class="col-lg-6 mb-3">
        <div class="tpl-card no-hover h-100 d-flex flex-column">
            <div class="tpl-card-head">
                <h3 class="tpl-card-title"><i class="fas fa-user-shield"></i> Account Information</h3>
            </div>
            <form action="{{ route('superadmin.profile.update-profile') }}" method="POST" class="d-flex flex-column flex-grow-1">
                @csrf
                <div class="tpl-card-body flex-grow-1">
                    {{-- Name --}}
                    <div class="form-group">
                        <label for="name">Name</label>
                        <div class="input-group">
                            <div class="input-group-prepend">
                                <span class="input-group-text"><i class="fas fa-user"></i></span>
                            </div>
                            <input type="text" name="name" id="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name', $user->name) }}" placeholder="Enter your full name" required>
                        </div>
                        @error('name')
                            <small class="text-danger">{{ $message }}</small>
                        @enderror
                    </div>

                    {{-- Email --}}
                    <div class="form-group">
                        <label for="email">Email Address</label>
                        <div class="input-group">
                            <div class="input-group-prepend">
                                <span class="input-group-text"><i class="fas fa-envelope"></i></span>
                            </div>
                            <input type="email" name="email" id="email" class="form-control @error('email') is-invalid @enderror" value="{{ old('email', $user->email) }}" placeholder="Enter your email address" required>
                        </div>
                        @error('email')
                            <small class="text-danger">{{ $message }}</small>
                        @enderror
                    </div>

                    {{-- Role (Static Display) --}}
                    <div class="form-group mb-0">
                        <label>Role</label>
                        <div class="d-flex align-items-center" style="gap:12px; padding:10px 12px; border:1px solid var(--tpl-border); border-radius: var(--tpl-radius-sm); background: var(--tpl-bg-soft);">
                            <span class="tpl-ico is-violet" style="width:34px; height:34px;"><i class="fas fa-user-tag"></i></span>
                            <div>
                                <strong style="color: var(--tpl-text);">Super Admin</strong>
                                <small class="d-block text-muted">Roles are managed by the system administrator.</small>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="tpl-card-foot">
                    @if(config('app.demo_mode'))
                        <button type="button" class="btn tpl-btn-ghost" disabled title="Disabled in demo mode for security"><i class="fas fa-lock mr-1"></i> Update disabled in demo</button>
                    @else
                        <button type="submit" class="btn tpl-btn-primary"><i class="fas fa-save mr-1"></i> Update Profile</button>
                    @endif
                </div>
            </form>
        </div>
    </div>
</div>
@stop
