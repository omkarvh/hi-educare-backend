@extends('adminlte::page')

@section('title', 'Add Parent')

@section('content_header')
<div class="tpl-page-head">
    <h3 class="mb-0">Add Parent / Guardian</h3>
    <small class="text-muted">Create a parent login account. You can link children to it afterwards.</small>
</div>
@stop

@section('content')
@include('school.partials._alerts')

<div class="row">
    <div class="col-lg-7 mb-3">
        <div class="tpl-card no-hover tpl-form">
            <div class="tpl-card-head">
                <h5 class="tpl-card-title"><i class="fas fa-user-friends"></i> New Parent Account</h5>
            </div>
            <form action="{{ route('school.parents.store') }}" method="POST">
                @csrf
                <div class="tpl-card-body">
                    <div class="form-group">
                        <label for="name">Parent / Guardian Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" id="name" class="form-control @error('name') is-invalid @enderror"
                               placeholder="e.g. Rajesh Singh" value="{{ old('name') }}" required>
                        @error('name') <span class="invalid-feedback">{{ $message }}</span> @enderror
                    </div>

                    <div class="form-group">
                        <label for="email">Login Username / Email <span class="text-danger">*</span></label>
                        <input type="text" name="email" id="email" class="form-control @error('email') is-invalid @enderror"
                               placeholder="e.g. parent@example.com or a mobile number" value="{{ old('email') }}" required>
                        @error('email') <span class="invalid-feedback">{{ $message }}</span> @enderror
                        <small class="form-text text-muted">This is what the parent uses to log in. It must be unique in your school.</small>
                    </div>

                    <div class="form-group mb-0">
                        <label for="phone">Mobile Number</label>
                        <input type="text" name="phone" id="phone" class="form-control @error('phone') is-invalid @enderror"
                               placeholder="Used to set the initial password" value="{{ old('phone') }}">
                        @error('phone') <span class="invalid-feedback">{{ $message }}</span> @enderror
                        <small class="form-text text-muted">If given, the initial password is the digits of this number; otherwise a random one is generated.</small>
                    </div>
                </div>
                <div class="tpl-card-foot">
                    <a href="{{ route('school.parents.index') }}" class="btn tpl-btn-ghost">Cancel</a>
                    <button type="submit" class="btn tpl-btn-primary"><i class="fas fa-save mr-1"></i> Create Parent</button>
                </div>
            </form>
        </div>
    </div>
    <div class="col-lg-5 mb-3">
        <div class="tpl-card no-hover">
            <div class="tpl-card-body">
                <div class="tpl-aside-title"><div class="tpl-ico is-violet"><i class="fas fa-lightbulb"></i></div> About parent accounts</div>
                <ul class="tpl-tips">
                    <li>A parent account is a <strong>login</strong> a family uses to see their children.</li>
                    <li>Children link to it by the <strong>guardian email</strong> on the student record.</li>
                    <li>Create the parent here, then pick this parent while <strong>admitting a student</strong> to link a child.</li>
                    <li>The generated password is shown <strong>once</strong> after creation — copy it then.</li>
                </ul>
            </div>
        </div>
    </div>
</div>
@stop
