@extends('adminlte::page')
@section('title', 'Edit Staff')
@section('content_header')
    <h1>Edit Staff: {{ $staff->user->name }}</h1>
@stop

@section('css')
<style>
    .hrx-tabs { border-bottom: 1px solid var(--tpl-border); padding: 6px 16px 0; }
    .hrx-tabs .nav-link {
        border: none;
        color: var(--tpl-text-3);
        font-weight: 600;
        padding: 10px 14px;
        border-bottom: 2px solid transparent;
        border-radius: 0;
        background: transparent;
    }
    .hrx-tabs .nav-link:hover { color: var(--tpl-primary); }
    .hrx-tabs .nav-link.active { color: var(--tpl-primary); border-bottom-color: var(--tpl-primary); background: transparent; }
</style>
@stop

@php
    $employmentTypes = ['full_time' => 'Full Time', 'part_time' => 'Part Time', 'contract' => 'Contract', 'probation' => 'Probation'];
    $statuses = ['active' => 'Active', 'on_leave' => 'On Leave', 'suspended' => 'Suspended', 'resigned' => 'Resigned', 'terminated' => 'Terminated'];
@endphp

@section('content')
@include('school.partials._alerts')
<div class="row">
    {{-- Main Form Column --}}
    <div class="col-md-8">
        {{-- Main Profile Update Form --}}
        <form action="{{ route('school.staff.update', $staff) }}" method="POST" enctype="multipart/form-data">
            @csrf
            @method('PUT')
            <div class="tpl-card mb-3">
                <div>
                    <ul class="nav hrx-tabs" id="edit-staff-tabs" role="tablist">
                        <li class="nav-item"><a class="nav-link active" data-toggle="pill" href="#basicInfoTab">Employment</a></li>
                        <li class="nav-item"><a class="nav-link" data-toggle="pill" href="#personalTab">Personal</a></li>
                        <li class="nav-item"><a class="nav-link" data-toggle="pill" href="#statutoryTab">Statutory &amp; Bank</a></li>
                        <li class="nav-item"><a class="nav-link" data-toggle="pill" href="#socialTab">Social Media</a></li>
                        @if($customFields->count() > 0)
                            <li class="nav-item"><a class="nav-link" data-toggle="pill" href="#customTab">Additional Info</a></li>
                        @endif
                    </ul>
                </div>
                <div class="tpl-card-body tpl-form">
                    <div class="tab-content" id="edit-staff-tabs-content">
                        {{-- Employment / Login Tab --}}
                        <div class="tab-pane fade show active" id="basicInfoTab">
                            <h5>Login &amp; Role Information</h5><hr class="mt-0">
                            <div class="row">
                                <div class="form-group col-md-6"><label>Full Name*</label><input type="text" name="name" class="form-control" value="{{ old('name', $staff->user->name) }}" required></div>
                                <div class="form-group col-md-6"><label>Email*</label><input type="email" name="email" class="form-control" value="{{ old('email', $staff->user->email) }}" required></div>
                            </div>
                            <div class="row">
                                <div class="form-group col-md-4"><label>Role*</label><select name="role" class="form-control" required>@foreach($roles as $role)<option value="{{ $role }}" {{ $staff->user->roles->pluck('name')->first() == $role ? 'selected' : '' }}>{{ ucfirst(str_replace('_', ' ', $role)) }}</option>@endforeach</select></div>
                                <div class="form-group col-md-4"><label>Staff ID*</label><input type="text" name="staff_id_card" class="form-control" value="{{ old('staff_id_card', $staff->staff_id_card) }}" required></div>
                                <div class="form-group col-md-4"><label>Employee Code</label><input type="text" name="employee_code" class="form-control @error('employee_code') is-invalid @enderror" value="{{ old('employee_code', $staff->employee_code) }}" placeholder="Internal payroll/HR code">@error('employee_code')<span class="invalid-feedback">{{ $message }}</span>@enderror</div>
                            </div>

                            <h5 class="mt-4">Employment Details</h5><hr class="mt-0">
                            <div class="row">
                                <div class="form-group col-md-4"><label>Designation*</label><select name="designation" class="form-control" required><option value="">Select...</option>@foreach($designations as $designation)<option value="{{ $designation }}" {{ old('designation', $staff->designation) == $designation ? 'selected' : '' }}>{{ $designation }}</option>@endforeach</select></div>
                                <div class="form-group col-md-4"><label>Department</label><select name="department" class="form-control"><option value="">Select...</option>@foreach($departments as $department)<option value="{{ $department }}" {{ old('department', $staff->department) == $department ? 'selected' : '' }}>{{ $department }}</option>@endforeach</select></div>
                                <div class="form-group col-md-4"><label>Employment Type</label><select name="employment_type" class="form-control"><option value="">Select...</option>@foreach($employmentTypes as $val => $label)<option value="{{ $val }}" {{ old('employment_type', $staff->employment_type) == $val ? 'selected' : '' }}>{{ $label }}</option>@endforeach</select></div>
                            </div>
                            <div class="row">
                                <div class="form-group col-md-4"><label>Date of Joining</label><input type="date" name="date_of_joining" class="form-control" value="{{ old('date_of_joining', optional($staff->date_of_joining)->format('Y-m-d')) }}"></div>
                                <div class="form-group col-md-4"><label>Confirmation Date</label><input type="date" name="confirmation_date" class="form-control" value="{{ old('confirmation_date', optional($staff->confirmation_date)->format('Y-m-d')) }}"></div>
                                <div class="form-group col-md-4"><label>Reporting Manager</label><select name="reporting_manager_id" class="form-control @error('reporting_manager_id') is-invalid @enderror"><option value="">— None —</option>@foreach($reportingManagers as $id => $label)<option value="{{ $id }}" {{ (string) old('reporting_manager_id', $staff->reporting_manager_id) === (string) $id ? 'selected' : '' }}>{{ $label }}</option>@endforeach</select>@error('reporting_manager_id')<span class="invalid-feedback">{{ $message }}</span>@enderror</div>
                            </div>
                            <div class="row">
                                <div class="form-group col-md-4"><label>Biometric ID <i class="fas fa-fingerprint text-muted" title="For attendance devices"></i></label><input type="text" name="biometric_id" class="form-control @error('biometric_id') is-invalid @enderror" value="{{ old('biometric_id', $staff->biometric_id) }}" placeholder="Device Mapping ID">@error('biometric_id')<span class="invalid-feedback">{{ $message }}</span>@enderror</div>
                                <div class="form-group col-md-4"><label>Employment Status</label><select name="status" class="form-control">@foreach($statuses as $val => $label)<option value="{{ $val }}" {{ old('status', $staff->status ?? 'active') == $val ? 'selected' : '' }}>{{ $label }}</option>@endforeach</select></div>
                                <div class="form-group col-md-4"><label>Exit Date</label><input type="date" name="exit_date" class="form-control" value="{{ old('exit_date', optional($staff->exit_date)->format('Y-m-d')) }}"></div>
                            </div>
                            <div class="form-group"><label>Exit / Separation Reason</label><textarea name="exit_reason" class="form-control" rows="2" placeholder="Only relevant when the member is resigned/terminated">{{ old('exit_reason', $staff->exit_reason) }}</textarea></div>
                            <div class="form-group"><label>Change Photo</label><x-adminlte-input-file name="photo" igroup-size="sm" placeholder="Choose a file to replace existing photo..."/></div>
                        </div>

                        {{-- Personal Tab --}}
                        <div class="tab-pane fade" id="personalTab" role="tabpanel">
                            <div class="row">
                                <div class="form-group col-md-4"><label>Gender*</label><select name="gender" class="form-control" required><option value="Male" {{ old('gender', $staff->gender) == 'Male' ? 'selected' : '' }}>Male</option><option value="Female" {{ old('gender', $staff->gender) == 'Female' ? 'selected' : '' }}>Female</option><option value="Other" {{ old('gender', $staff->gender) == 'Other' ? 'selected' : '' }}>Other</option></select></div>
                                <div class="form-group col-md-4"><label>Date of Birth</label><input type="date" name="date_of_birth" class="form-control" value="{{ old('date_of_birth', optional($staff->date_of_birth)->format('Y-m-d')) }}"></div>
                                <div class="form-group col-md-4"><label>Blood Group</label><input type="text" name="blood_group" class="form-control" value="{{ old('blood_group', $staff->blood_group) }}" placeholder="e.g. O+"></div>
                            </div>
                            <div class="row">
                                <div class="form-group col-md-6"><label>Phone</label><input type="text" name="phone" class="form-control" value="{{ old('phone', $staff->phone) }}"></div>
                                <div class="form-group col-md-6"><label>Marital Status</label><input type="text" name="marital_status" class="form-control" value="{{ old('marital_status', $staff->marital_status) }}"></div>
                            </div>
                            <div class="row">
                                <div class="form-group col-md-6"><label>Father's Name</label><input type="text" name="father_name" class="form-control" value="{{ old('father_name', $staff->father_name) }}"></div>
                                <div class="form-group col-md-6"><label>Mother's Name</label><input type="text" name="mother_name" class="form-control" value="{{ old('mother_name', $staff->mother_name) }}"></div>
                            </div>
                            <div class="row">
                                <div class="form-group col-md-6"><label>Emergency Contact Name</label><input type="text" name="emergency_contact_name" class="form-control" value="{{ old('emergency_contact_name', $staff->emergency_contact_name) }}"></div>
                                <div class="form-group col-md-6"><label>Emergency Contact Phone</label><input type="text" name="emergency_contact_phone" class="form-control" value="{{ old('emergency_contact_phone', $staff->emergency_contact_phone) }}"></div>
                            </div>
                            <div class="row">
                                <div class="form-group col-md-6"><label>Qualification</label><input type="text" name="qualification" class="form-control" value="{{ old('qualification', $staff->qualification) }}"></div>
                                <div class="form-group col-md-6"><label>Work Experience</label><textarea name="work_experience" class="form-control">{{ old('work_experience', $staff->work_experience) }}</textarea></div>
                            </div>
                            <div class="form-group"><label>Current Address</label><textarea name="address" class="form-control">{{ old('address', $staff->address) }}</textarea></div>
                            <div class="form-group"><label>Note</label><textarea name="note" class="form-control">{{ old('note', $staff->note) }}</textarea></div>
                        </div>

                        {{-- Statutory & Bank Tab --}}
                        <div class="tab-pane fade" id="statutoryTab" role="tabpanel">
                            <h5>Statutory IDs</h5><hr class="mt-0">
                            <div class="row">
                                <div class="form-group col-md-4"><label>PAN Number</label><input type="text" name="pan_number" class="form-control" value="{{ old('pan_number', $staff->pan_number) }}"></div>
                                <div class="form-group col-md-4"><label>Aadhaar Number</label><input type="text" name="aadhaar_number" class="form-control" value="{{ old('aadhaar_number', $staff->aadhaar_number) }}"></div>
                                <div class="form-group col-md-4"><label>Tax Regime</label><input type="text" name="tax_regime" class="form-control" value="{{ old('tax_regime', $staff->tax_regime) }}" placeholder="e.g. Old / New"></div>
                            </div>
                            <div class="row">
                                <div class="form-group col-md-4"><label>PF Number</label><input type="text" name="pf_number" class="form-control" value="{{ old('pf_number', $staff->pf_number) }}"></div>
                                <div class="form-group col-md-4"><label>ESI Number</label><input type="text" name="esi_number" class="form-control" value="{{ old('esi_number', $staff->esi_number) }}"></div>
                                <div class="form-group col-md-4"><label>UAN</label><input type="text" name="uan_number" class="form-control" value="{{ old('uan_number', $staff->uan_number) }}"></div>
                            </div>

                            <h5 class="mt-4">Bank Account</h5><hr class="mt-0">
                            <div class="row">
                                <div class="form-group col-md-4"><label>Account Title</label><input type="text" name="bank_account_title" class="form-control" value="{{ old('bank_account_title', $staff->bank_account_title) }}"></div>
                                <div class="form-group col-md-4"><label>Bank Name</label><input type="text" name="bank_name" class="form-control" value="{{ old('bank_name', $staff->bank_name) }}"></div>
                                <div class="form-group col-md-4"><label>Account Number</label><input type="text" name="bank_account_number" class="form-control" value="{{ old('bank_account_number', $staff->bank_account_number) }}"></div>
                                <div class="form-group col-md-4"><label>Branch Name</label><input type="text" name="bank_branch_name" class="form-control" value="{{ old('bank_branch_name', $staff->bank_branch_name) }}"></div>
                                <div class="form-group col-md-4"><label>IFSC Code</label><input type="text" name="bank_ifsc_code" class="form-control" value="{{ old('bank_ifsc_code', $staff->bank_ifsc_code) }}"></div>
                            </div>
                        </div>

                        {{-- Social Tab --}}
                        <div class="tab-pane fade" id="socialTab" role="tabpanel">
                            <div class="row">
                                <div class="form-group col-md-6"><label>Facebook URL</label><input type="url" name="facebook_url" class="form-control" value="{{ old('facebook_url', $staff->facebook_url) }}" placeholder="https://facebook.com/username"></div>
                                <div class="form-group col-md-6"><label>Twitter URL</label><input type="url" name="twitter_url" class="form-control" value="{{ old('twitter_url', $staff->twitter_url) }}" placeholder="https://twitter.com/username"></div>
                                <div class="form-group col-md-6"><label>LinkedIn URL</label><input type="url" name="linkedin_url" class="form-control" value="{{ old('linkedin_url', $staff->linkedin_url) }}" placeholder="https://linkedin.com/in/username"></div>
                                <div class="form-group col-md-6"><label>Instagram URL</label><input type="url" name="instagram_url" class="form-control" value="{{ old('instagram_url', $staff->instagram_url) }}" placeholder="https://instagram.com/username"></div>
                            </div>
                        </div>

                        {{-- Custom Fields Tab --}}
                        @if($customFields->count() > 0)
                        <div class="tab-pane fade" id="customTab" role="tabpanel">
                            <div class="row">
                                @foreach($customFields as $field)
                                    <div class="form-group col-md-6">
                                        <label>{{ $field->name }} @if($field->is_required)<span class="text-danger">*</span>@endif</label>
                                        @php
                                            $fieldName = 'custom_fields[' . $field->id . ']';
                                            $fieldValue = old('custom_fields.' . $field->id, $existingValues[$field->id] ?? '');
                                        @endphp
                                        @if($field->type == 'textarea')
                                            <textarea name="{{ $fieldName }}" class="form-control" {{ $field->is_required ? 'required' : '' }}>{{ $fieldValue }}</textarea>
                                        @elseif($field->type == 'dropdown')
                                            <select name="{{ $fieldName }}" class="form-control" {{ $field->is_required ? 'required' : '' }}>
                                                <option value="">Select {{ $field->name }}</option>
                                                @if(is_array($field->options))
                                                    @foreach($field->options as $option)
                                                        <option value="{{ $option }}" {{ $fieldValue == $option ? 'selected' : '' }}>{{ $option }}</option>
                                                    @endforeach
                                                @endif
                                            </select>
                                        @elseif($field->type == 'file')
                                            <input type="file" name="{{ $fieldName }}" class="form-control-file" {{ $field->is_required && !$fieldValue ? 'required' : '' }}>
                                            @if($fieldValue)
                                                <small class="form-text text-muted mt-1">
                                                    Current: <a href="{{ \App\Support\Media::url($fieldValue) }}" target="_blank">View File</a>
                                                </small>
                                            @endif
                                        @else
                                            <input type="{{ $field->type }}" name="{{ $fieldName }}" class="form-control" value="{{ $fieldValue }}" {{ $field->is_required ? 'required' : '' }}>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        </div>
                        @endif
                    </div>
                </div>
                <div class="tpl-card-foot">
                    <a href="{{ route('school.staff.show', $staff) }}" class="btn tpl-btn-ghost">Cancel</a>
                    <button type="submit" class="btn tpl-btn-primary"><i class="fas fa-save mr-1"></i> Update Staff Information</button>
                </div>
            </div>
        </form>

        {{-- Password Update Form in a Separate Card --}}
        <form action="{{ route('school.staff.update-password', $staff) }}" method="POST">
            @csrf
            <div class="tpl-card mb-3">
                <div class="tpl-card-head"><div class="tpl-card-title"><i class="fas fa-key"></i> Change Password</div></div>
                <div class="tpl-card-body tpl-form">
                    <div class="row">
                        <div class="form-group col-md-6"><label for="password">New Password*</label><input type="password" id="password" name="password" class="form-control @error('password') is-invalid @enderror" required>@error('password')<span class="invalid-feedback">{{ $message }}</span>@enderror</div>
                        <div class="form-group col-md-6"><label for="password_confirmation">Confirm New Password*</label><input type="password" id="password_confirmation" name="password_confirmation" class="form-control" required></div>
                    </div>
                </div>
                <div class="tpl-card-foot">
                    <button type="submit" class="btn btn-danger">Update Password</button>
                </div>
            </div>
        </form>

        {{-- Device Binding Card --}}
        <div class="tpl-card mb-3">
            <div class="tpl-card-head"><div class="tpl-card-title"><i class="fas fa-mobile-alt"></i> Device Binding</div></div>
            <div class="tpl-card-body">
                @if($staff->user->bound_device_uuid)
                    <p class="mb-2">This account is locked to a registered device, so the staff member can only mark attendance from their own phone. Reset it only when they have genuinely changed or replaced their device.</p>
                    <p class="text-muted small mb-0"><b>Bound device:</b> <code>{{ \Illuminate\Support\Str::limit($staff->user->bound_device_uuid, 12) }}…</code></p>
                @else
                    <p class="text-muted mb-0">No device is bound yet. This account will lock to the next device it logs in from.</p>
                @endif
            </div>
            @if($staff->user->bound_device_uuid)
            <div class="tpl-card-foot">
                <form action="{{ route('school.staff.reset-device', $staff) }}" method="POST" class="d-inline" onsubmit="return confirm('Reset device binding? This logs the staff member out of their current device and lets them register a new one.');">
                    @csrf
                    <button type="submit" class="btn btn-warning"><i class="fas fa-sync-alt"></i> Reset Device</button>
                </form>
            </div>
            @endif
        </div>
    </div>

    {{-- Instructions & Profile Sidebar Column --}}
    <div class="col-md-4">
        {{-- Profile Widget --}}
        <div class="tpl-card mb-3">
            <div class="tpl-card-body box-profile">
                <div class="text-center">
                    <img class="profile-user-img img-fluid img-circle" src="{{ $staff->photo ? \App\Support\Media::url($staff->photo) : '' }}" alt="User profile picture">
                </div>
                <h3 class="profile-username text-center">{{ $staff->user->name }}</h3>
                <p class="text-muted text-center">{{ $staff->designation }}</p>
                <ul class="list-group list-group-unbordered mb-3">
                    <li class="list-group-item"><b>Staff ID</b> <a class="float-right">{{ $staff->staff_id_card }}</a></li>
                    <li class="list-group-item"><b>Role</b> <a class="float-right">{{ ucfirst(str_replace('_', ' ', $staff->user->roles->pluck('name')->first() ?? '')) }}</a></li>
                    <li class="list-group-item"><b>Department</b> <a class="float-right">{{ $staff->department ?? 'N/A' }}</a></li>
                    <li class="list-group-item"><b>Manager</b> <a class="float-right">{{ optional(optional($staff->reportingManager)->user)->name ?? 'N/A' }}</a></li>
                </ul>
            </div>
        </div>

        {{-- Instructions Card --}}
        <div class="tpl-card">
            <div class="tpl-card-body">
                <div class="tpl-aside-title"><i class="fas fa-info-circle"></i> Instructions</div>
                <ul class="tpl-tips">
                    <li><strong>Editing Information:</strong> Use the tabs to maintain every facet of this employee's record — employment, personal, statutory &amp; bank, social, and any custom fields.</li>
                    <li><strong>Changing Password:</strong> To reset the staff member's password, use the separate "Change Password" form. For security, this is a distinct action from updating their profile.</li>
                    <li>Every change here is recorded in the <strong>Audit Trail</strong> visible on the profile page.</li>
                    <li>Fields marked with a red asterisk (<span class="text-danger">*</span>) are mandatory.</li>
                </ul>
            </div>
        </div>
    </div>
</div>
@stop

@section('js')
<script>
    // Add any specific JS needed for this page in the future
</script>
@stop
