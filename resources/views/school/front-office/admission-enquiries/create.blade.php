@extends('adminlte::page')

@section('title', 'Log Admission Enquiry')

@section('content_header')
<div class="tpl-page-head">
    <h3 class="mb-0">Log Admission Enquiry</h3>
    <small class="text-muted">Capture a new admission enquiry at reception</small>
</div>
@stop

@section('content')
@include('school.partials._alerts')

<div class="tpl-card no-hover tpl-form">
    <div class="tpl-card-head">
        <h5 class="tpl-card-title"><i class="fas fa-user-tie"></i> New Enquiry</h5>
    </div>
    <form action="{{ route('school.front-office.admission-enquiries.store') }}" method="POST">
        @csrf
        <div class="tpl-card-body">
            <div class="row">
                <div class="col-md-6">
                    <div class="form-group">
                        <label for="student_name">Student Name <span class="text-danger">*</span></label>
                        <input type="text" name="student_name" class="form-control @error('student_name') is-invalid @enderror" value="{{ old('student_name') }}" required>
                        @error('student_name')<span class="invalid-feedback">{{ $message }}</span>@enderror
                    </div>
                    <div class="form-group">
                        <label for="school_class_id">@term('class') of Interest <span class="text-danger">*</span></label>
                        @if($classes->isNotEmpty())
                            <select name="school_class_id" class="form-control @error('school_class_id') is-invalid @enderror" required>
                                <option value="">Select @term('class')</option>
                                @foreach($classes as $class)
                                    <option value="{{ $class->id }}" {{ old('school_class_id') == $class->id ? 'selected' : '' }}>{{ $class->name }}</option>
                                @endforeach
                            </select>
                            @error('school_class_id')<span class="invalid-feedback">{{ $message }}</span>@enderror
                        @else
                            <input type="text" name="class_name" class="form-control @error('class_name') is-invalid @enderror" value="{{ old('class_name') }}" required>
                            @error('class_name')<span class="invalid-feedback">{{ $message }}</span>@enderror
                        @endif
                    </div>
                    <div class="form-group">
                        <label for="parent_name">Parent Name <span class="text-danger">*</span></label>
                        <input type="text" name="parent_name" class="form-control @error('parent_name') is-invalid @enderror" value="{{ old('parent_name') }}" required>
                        @error('parent_name')<span class="invalid-feedback">{{ $message }}</span>@enderror
                    </div>
                    <div class="form-group">
                        <label for="phone">Phone Number <span class="text-danger">*</span></label>
                        <input type="text" name="phone" class="form-control @error('phone') is-invalid @enderror" value="{{ old('phone') }}" required>
                        @error('phone')<span class="invalid-feedback">{{ $message }}</span>@enderror
                    </div>
                     <div class="form-group mb-0">
                        <label for="email">Email</label>
                        <input type="email" name="email" class="form-control @error('email') is-invalid @enderror" value="{{ old('email') }}">
                        @error('email')<span class="invalid-feedback">{{ $message }}</span>@enderror
                    </div>
                </div>

                <div class="col-md-6">
                    <div class="form-group">
                        <label for="enquiry_date">Enquiry Date <span class="text-danger">*</span></label>
                        <input type="date" name="enquiry_date" class="form-control @error('enquiry_date') is-invalid @enderror" value="{{ old('enquiry_date', now()->format('Y-m-d')) }}" required>
                        @error('enquiry_date')<span class="invalid-feedback">{{ $message }}</span>@enderror
                    </div>
                    <div class="form-group">
                        <label for="follow_up_date">Next Follow-up Date</label>
                        <input type="date" name="follow_up_date" class="form-control @error('follow_up_date') is-invalid @enderror" value="{{ old('follow_up_date') }}">
                        @error('follow_up_date')<span class="invalid-feedback">{{ $message }}</span>@enderror
                    </div>
                    <div class="form-group">
                        <label for="admission_source_id">Source</label>
                        <select name="admission_source_id" class="form-control @error('admission_source_id') is-invalid @enderror">
                            <option value="">Select Source</option>
                            @foreach($sources as $source)
                                <option value="{{ $source->id }}" {{ old('admission_source_id') == $source->id ? 'selected' : '' }}>{{ $source->name }}</option>
                            @endforeach
                        </select>
                        @error('admission_source_id')<span class="invalid-feedback">{{ $message }}</span>@enderror
                        <small class="text-muted">Manage sources under Lead Management → Sources &amp; Stages.</small>
                    </div>
                    <div class="form-group">
                        <label for="assigned_to">Assign To</label>
                        <select name="assigned_to" class="form-control @error('assigned_to') is-invalid @enderror">
                            <option value="">Select Staff</option>
                            @foreach($staff as $staff_member)
                                <option value="{{ $staff_member->id }}" {{ old('assigned_to') == $staff_member->id ? 'selected' : '' }}>{{ $staff_member->user->name }}</option>
                            @endforeach
                        </select>
                        @error('assigned_to')<span class="invalid-feedback">{{ $message }}</span>@enderror
                    </div>
                     <div class="form-group mb-0">
                        <label for="notes">Notes</label>
                        <textarea name="notes" class="form-control @error('notes') is-invalid @enderror" rows="3">{{ old('notes') }}</textarea>
                        @error('notes')<span class="invalid-feedback">{{ $message }}</span>@enderror
                    </div>
                </div>
            </div>
        </div>
        <div class="tpl-card-foot">
            <a href="{{ route('school.front-office.admission-enquiries.index') }}" class="btn tpl-btn-ghost">Cancel</a>
            <button type="submit" class="btn tpl-btn-primary"><i class="fas fa-save mr-1"></i> Save Enquiry</button>
        </div>
    </form>
</div>
@stop
