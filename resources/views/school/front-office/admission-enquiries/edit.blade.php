@extends('adminlte::page')

@section('title', 'Edit Enquiry')

@section('content_header')
<div class="tpl-page-head">
    <h3 class="mb-0">Edit Enquiry: {{ $enquiry->student_name }}</h3>
    <small class="text-muted">Update enquiry details and status</small>
</div>
@stop

@section('content')
@include('school.partials._alerts')

<form action="{{ route('school.front-office.admission-enquiries.update', $enquiry) }}" method="POST" class="tpl-form">
    @csrf
    @method('PUT')

    <div class="row">
        <!-- Standard Data -->
        <div class="col-lg-8 mb-3">
            <div class="tpl-card no-hover">
                <div class="tpl-card-head">
                    <h5 class="tpl-card-title"><i class="fas fa-user-tie"></i> Enquiry Details</h5>
                </div>
                <div class="tpl-card-body">
                    <div class="row">
                        <div class="col-md-6 form-group">
                            <label>Student Name</label>
                            <input type="text" name="student_name" class="form-control" value="{{ old('student_name', $enquiry->student_name) }}" required>
                        </div>
                        <div class="col-md-6 form-group">
                            <label>@term('class')</label>
                            @if($classes->isNotEmpty())
                                <select name="school_class_id" class="form-control" required>
                                    <option value="">Select @term('class')</option>
                                    @foreach($classes as $class)
                                        <option value="{{ $class->id }}" {{ old('school_class_id', $enquiry->school_class_id) == $class->id ? 'selected' : '' }}>{{ $class->name }}</option>
                                    @endforeach
                                </select>
                            @else
                                <input type="text" name="class_name" class="form-control" value="{{ old('class_name', $enquiry->class_name) }}" required>
                            @endif
                        </div>
                        <div class="col-md-6 form-group">
                            <label>Source</label>
                            <select name="admission_source_id" class="form-control">
                                <option value="">Select Source</option>
                                @foreach($sources as $source)
                                    <option value="{{ $source->id }}" {{ old('admission_source_id', $enquiry->admission_source_id) == $source->id ? 'selected' : '' }}>{{ $source->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6 form-group">
                            <label>Parent Name</label>
                            <input type="text" name="parent_name" class="form-control" value="{{ old('parent_name', $enquiry->parent_name) }}" required>
                        </div>
                        <div class="col-md-6 form-group">
                            <label>Phone</label>
                            <input type="text" name="phone" class="form-control" value="{{ old('phone', $enquiry->phone) }}" required>
                        </div>
                        <div class="col-md-6 form-group">
                            <label>Email</label>
                            <input type="email" name="email" class="form-control" value="{{ old('email', $enquiry->email) }}">
                        </div>
                        <div class="col-md-6 form-group">
                            <label>Enquiry Date</label>
                            <input type="date" name="enquiry_date" class="form-control" value="{{ old('enquiry_date', $enquiry->enquiry_date ? $enquiry->enquiry_date->format('Y-m-d') : '') }}" required>
                        </div>
                        <div class="col-md-12 form-group mb-0">
                            <label>Notes</label>
                            <textarea name="notes" class="form-control" rows="2">{{ old('notes', $enquiry->notes) }}</textarea>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Sidebar: Status & Payment -->
        <div class="col-lg-4 mb-3">
            <!-- CRM Status -->
            <div class="tpl-card no-hover mb-3">
                <div class="tpl-card-head">
                    <h5 class="tpl-card-title"><i class="fas fa-tasks"></i> Enquiry Status</h5>
                </div>
                <div class="tpl-card-body">
                    <div class="form-group">
                        <label>Status</label>
                        <select name="status" class="form-control">
                            <option value="Pending" {{ $enquiry->status == 'Pending' ? 'selected' : '' }}>Pending</option>
                            <option value="Followed-up" {{ $enquiry->status == 'Followed-up' ? 'selected' : '' }}>Followed-up</option>
                            <option value="Admitted" {{ $enquiry->status == 'Admitted' ? 'selected' : '' }}>Admitted</option>
                            <option value="Lost" {{ $enquiry->status == 'Lost' ? 'selected' : '' }}>Lost</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Follow-up Date</label>
                        <input type="date" name="follow_up_date" class="form-control" value="{{ old('follow_up_date', $enquiry->follow_up_date ? $enquiry->follow_up_date->format('Y-m-d') : '') }}">
                    </div>
                    <div class="form-group mb-0">
                        <label>Assign To</label>
                        <select name="assigned_to" class="form-control">
                            <option value="">Select Staff</option>
                            @foreach($staff as $member)
                                <option value="{{ $member->id }}" {{ $enquiry->assigned_to == $member->id ? 'selected' : '' }}>{{ $member->user->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </div>

            <!-- Payment Status (Only if fee enabled) -->
            @if($enquiry->admission_fee > 0)
            <div class="tpl-card no-hover mb-3">
                <div class="tpl-card-head">
                    <h5 class="tpl-card-title"><i class="fas fa-money-check-alt"></i> Payment Verification</h5>
                </div>
                <div class="tpl-card-body">
                    <div class="form-group">
                        <label>Transaction ID</label>
                        <input type="text" name="transaction_id" class="form-control" value="{{ $enquiry->transaction_id }}">
                    </div>
                    <div class="form-group mb-0">
                        <label>Payment Status</label>
                        <select name="payment_status" class="form-control">
                            <option value="Paid" {{ $enquiry->payment_status == 'Paid' ? 'selected' : '' }}>Paid (Pending Verification)</option>
                            <option value="Verified" {{ $enquiry->payment_status == 'Verified' ? 'selected' : '' }}>Verified (Approved)</option>
                            <option value="Rejected" {{ $enquiry->payment_status == 'Rejected' ? 'selected' : '' }}>Rejected</option>
                        </select>
                    </div>
                </div>
            </div>
            @endif

            <button type="submit" class="btn tpl-btn-primary btn-block btn-lg"><i class="fas fa-save mr-1"></i> Update Enquiry</button>
        </div>
    </div>
</form>
@stop
