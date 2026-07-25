@extends('adminlte::page')
@section('title', 'Add New Staff')
@section('content_header')
    <h1>Add New Staff Member</h1>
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

@section('content')
@include('school.partials._alerts')
<form action="{{ route('school.staff.store') }}" method="POST" enctype="multipart/form-data">
    @csrf
    <div class="row">
        {{-- Main Form Column --}}
        <div class="col-md-8">
            {{-- Login & Role Card --}}
            <div class="tpl-card mb-3">
                <div class="tpl-card-head"><div class="tpl-card-title"><i class="fas fa-user-lock"></i> Login &amp; Role Information</div></div>
                <div class="tpl-card-body tpl-form">
                    <div class="row">
                        <div class="form-group col-md-6"><label>Full Name <span class="text-danger">*</span></label><input type="text" name="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name') }}" required>@error('name')<span class="invalid-feedback">{{ $message }}</span>@enderror</div>
                        <div class="form-group col-md-6"><label>Email <span class="text-danger">*</span></label><input type="email" name="email" class="form-control @error('email') is-invalid @enderror" value="{{ old('email') }}" required>@error('email')<span class="invalid-feedback">{{ $message }}</span>@enderror</div>
                    </div>
                    <div class="row">
                        <div class="form-group col-md-4"><label>Role <span class="text-danger">*</span></label><select name="role" class="form-control @error('role') is-invalid @enderror" required>@foreach($roles as $role)<option value="{{ $role }}">{{ ucfirst(str_replace('_', ' ', $role)) }}</option>@endforeach</select>@error('role')<span class="invalid-feedback">{{ $message }}</span>@enderror</div>
                        <div class="form-group col-md-4"><label>Staff ID <span class="text-danger">*</span></label><input type="text" name="staff_id_card" class="form-control @error('staff_id_card') is-invalid @enderror" value="{{ old('staff_id_card') }}" required>@error('staff_id_card')<span class="invalid-feedback">{{ $message }}</span>@enderror</div>
                        <div class="form-group col-md-4"><label>Biometric ID <i class="fas fa-fingerprint text-muted" title="For attendance devices"></i></label><input type="text" name="biometric_id" class="form-control @error('biometric_id') is-invalid @enderror" value="{{ old('biometric_id') }}" placeholder="Device Mapping ID">@error('biometric_id')<span class="invalid-feedback">{{ $message }}</span>@enderror</div>
                    </div>
                </div>
            </div>

            {{-- Personal & Work Details Card --}}
            <div class="tpl-card mb-3">
                <div class="tpl-card-head"><div class="tpl-card-title"><i class="fas fa-id-badge"></i> Personal &amp; Work Details</div></div>
                <div class="tpl-card-body tpl-form">
                    <div class="row">
                        <div class="form-group col-md-4"><label>Designation <span class="text-danger">*</span></label><select name="designation" class="form-control" required><option value="">Select...</option>@foreach($designations as $designation)<option value="{{ $designation }}" {{ old('designation') == $designation ? 'selected' : '' }}>{{ $designation }}</option>@endforeach</select></div>
                        <div class="form-group col-md-4"><label>Department</label><select name="department" class="form-control"><option value="">Select...</option>@foreach($departments as $department)<option value="{{ $department }}" {{ old('department') == $department ? 'selected' : '' }}>{{ $department }}</option>@endforeach</select></div>
                        <div class="form-group col-md-4"><label>Gender <span class="text-danger">*</span></label><select name="gender" class="form-control" required><option value="Male">Male</option><option value="Female">Female</option><option value="Other">Other</option></select></div>
                    </div>
                    <div class="row">
                        <div class="form-group col-md-4"><label>Date of Birth</label><input type="date" name="date_of_birth" class="form-control" value="{{ old('date_of_birth') }}"></div>
                        <div class="form-group col-md-4"><label>Date of Joining</label><input type="date" name="date_of_joining" class="form-control" value="{{ old('date_of_joining') }}"></div>
                        <div class="form-group col-md-4"><label>Confirmation Date</label><input type="date" name="confirmation_date" class="form-control" value="{{ old('confirmation_date') }}"></div>
                    </div>
                    <div class="row">
                        <div class="form-group col-md-4"><label>Employee Code</label><input type="text" name="employee_code" class="form-control @error('employee_code') is-invalid @enderror" value="{{ old('employee_code') }}" placeholder="Internal HR/payroll code">@error('employee_code')<span class="invalid-feedback">{{ $message }}</span>@enderror</div>
                        <div class="form-group col-md-4"><label>Employment Type</label><select name="employment_type" class="form-control"><option value="">Select...</option>@foreach(['full_time' => 'Full Time', 'part_time' => 'Part Time', 'contract' => 'Contract', 'probation' => 'Probation'] as $val => $label)<option value="{{ $val }}" {{ old('employment_type') == $val ? 'selected' : '' }}>{{ $label }}</option>@endforeach</select></div>
                        <div class="form-group col-md-4"><label>Reporting Manager</label><select name="reporting_manager_id" class="form-control @error('reporting_manager_id') is-invalid @enderror"><option value="">— None —</option>@foreach($reportingManagers as $id => $label)<option value="{{ $id }}" {{ (string) old('reporting_manager_id') === (string) $id ? 'selected' : '' }}>{{ $label }}</option>@endforeach</select>@error('reporting_manager_id')<span class="invalid-feedback">{{ $message }}</span>@enderror</div>
                    </div>
                    <div class="row">
                        <div class="form-group col-md-6"><label>Father's Name</label><input type="text" name="father_name" class="form-control" value="{{ old('father_name') }}"></div>
                        <div class="form-group col-md-6"><label>Mother's Name</label><input type="text" name="mother_name" class="form-control" value="{{ old('mother_name') }}"></div>
                    </div>
                    <div class="row">
                        <div class="form-group col-md-4"><label>Emergency Contact Name</label><input type="text" name="emergency_contact_name" class="form-control" value="{{ old('emergency_contact_name') }}"></div>
                        <div class="form-group col-md-4"><label>Emergency Contact Phone</label><input type="text" name="emergency_contact_phone" class="form-control" value="{{ old('emergency_contact_phone') }}"></div>
                        <div class="form-group col-md-4"><label>Blood Group</label><input type="text" name="blood_group" class="form-control" value="{{ old('blood_group') }}" placeholder="e.g. O+"></div>
                    </div>
                     <div class="row">
                        <div class="form-group col-md-6"><label>Phone</label><input type="text" name="phone" class="form-control" value="{{ old('phone') }}"></div>
                        <div class="form-group col-md-6"><label>Marital Status</label><input type="text" name="marital_status" class="form-control" value="{{ old('marital_status') }}"></div>
                    </div>
                    <div class="row">
                        <div class="form-group col-md-6"><label>Qualification</label><input type="text" name="qualification" class="form-control" value="{{ old('qualification') }}"></div>
                        <div class="form-group col-md-6"><label>Work Experience</label><textarea name="work_experience" class="form-control">{{ old('work_experience') }}</textarea></div>
                    </div>
                    <div class="form-group"><label>Current Address</label><textarea name="address" class="form-control">{{ old('address') }}</textarea></div>
                    <div class="form-group"><label>Note</label><textarea name="note" class="form-control">{{ old('note') }}</textarea></div>
                    <div class="form-group"><label>Photo</label><x-adminlte-input-file name="photo" igroup-size="sm" placeholder="Choose a file..."/></div>
                </div>
            </div>

            {{-- Bank, Social & Custom Fields Cards --}}
            <div class="tpl-card mb-3">
                 <div>
                    <ul class="nav hrx-tabs" role="tablist">
                        <li class="nav-item"><a class="nav-link active" data-toggle="pill" href="#bankTab">Bank Details</a></li>
                        <li class="nav-item"><a class="nav-link" data-toggle="pill" href="#statutoryTab">Statutory IDs</a></li>
                        <li class="nav-item"><a class="nav-link" data-toggle="pill" href="#socialTab">Social Media</a></li>
                        @if($customFields->count() > 0)
                            <li class="nav-item"><a class="nav-link" data-toggle="pill" href="#customTab">Additional Info</a></li>
                        @endif
                    </ul>
                </div>
                <div class="tpl-card-body tpl-form">
                     <div class="tab-content">
                        <div class="tab-pane fade show active" id="bankTab">
                            <div class="row">
                                <div class="form-group col-md-6"><label>Account Title</label><input type="text" name="bank_account_title" class="form-control" value="{{ old('bank_account_title') }}"></div>
                                <div class="form-group col-md-6"><label>Account Number</label><input type="text" name="bank_account_number" class="form-control" value="{{ old('bank_account_number') }}"></div>
                                <div class="form-group col-md-4"><label>Bank Name</label><input type="text" name="bank_name" class="form-control" value="{{ old('bank_name') }}"></div>
                                <div class="form-group col-md-4"><label>Branch Name</label><input type="text" name="bank_branch_name" class="form-control" value="{{ old('bank_branch_name') }}"></div>
                                <div class="form-group col-md-4"><label>IFSC Code</label><input type="text" name="bank_ifsc_code" class="form-control" value="{{ old('bank_ifsc_code') }}"></div>
                            </div>
                        </div>
                        <div class="tab-pane fade" id="statutoryTab">
                            <div class="row">
                                <div class="form-group col-md-4"><label>PAN Number</label><input type="text" name="pan_number" class="form-control" value="{{ old('pan_number') }}"></div>
                                <div class="form-group col-md-4"><label>Aadhaar Number</label><input type="text" name="aadhaar_number" class="form-control" value="{{ old('aadhaar_number') }}"></div>
                                <div class="form-group col-md-4"><label>Tax Regime</label><input type="text" name="tax_regime" class="form-control" value="{{ old('tax_regime') }}" placeholder="e.g. Old / New"></div>
                                <div class="form-group col-md-4"><label>PF Number</label><input type="text" name="pf_number" class="form-control" value="{{ old('pf_number') }}"></div>
                                <div class="form-group col-md-4"><label>ESI Number</label><input type="text" name="esi_number" class="form-control" value="{{ old('esi_number') }}"></div>
                                <div class="form-group col-md-4"><label>UAN</label><input type="text" name="uan_number" class="form-control" value="{{ old('uan_number') }}"></div>
                            </div>
                        </div>
                        <div class="tab-pane fade" id="socialTab">
                             <div class="row">
                                <div class="form-group col-md-6"><label>Facebook URL</label><input type="url" name="facebook_url" class="form-control" value="{{ old('facebook_url') }}"></div>
                                <div class="form-group col-md-6"><label>Twitter URL</label><input type="url" name="twitter_url" class="form-control" value="{{ old('twitter_url') }}"></div>
                                <div class="form-group col-md-6"><label>LinkedIn URL</label><input type="url" name="linkedin_url" class="form-control" value="{{ old('linkedin_url') }}"></div>
                                <div class="form-group col-md-6"><label>Instagram URL</label><input type="url" name="instagram_url" class="form-control" value="{{ old('instagram_url') }}"></div>
                            </div>
                        </div>
                        @if($customFields->count() > 0)
                        <div class="tab-pane fade" id="customTab">
                            <div class="row">
                                @foreach($customFields as $field)
                                    <div class="form-group col-md-6">
                                        <label>{{ $field->name }} @if($field->is_required)<span class="text-danger">*</span>@endif</label>
                                        @php
                                            $fieldName = 'custom_fields[' . $field->id . ']';
                                            $fieldValue = old('custom_fields.' . $field->id);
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
                                            <input type="file" name="{{ $fieldName }}" class="form-control-file" {{ $field->is_required ? 'required' : '' }}>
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
            </div>

            <div class="text-right mb-4">
                <button type="submit" class="btn tpl-btn-primary btn-lg"><i class="fas fa-save mr-1"></i> Save Staff Member</button>
            </div>
        </div>

        {{-- Instructions Column --}}
        <div class="col-md-4">
            <div class="tpl-card">
                <div class="tpl-card-body">
                    <div class="tpl-aside-title"><i class="fas fa-info-circle"></i> Instructions</div>
                    <ul class="tpl-tips">
                        <li><strong>Login &amp; Role:</strong> These are the most important fields. The email provided will be the staff member's username for logging into the system. The selected 'Role' will determine what permissions and menu items they can access.</li>
                        <li><strong>Personal Details:</strong> Fill in the staff's personal and employment information. 'Designation' is a required field.</li>
                        <li><strong>Other Information:</strong> Use the tabs in the final card to enter less frequently accessed information like bank details for payroll, social media links, and any custom fields your school has created.</li>
                        <li>Fields marked with a red asterisk (<span class="text-danger">*</span>) are mandatory.</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</form>
@stop

@section('js')
<script>
    // Add any specific JS needed for this page in the future
</script>
@stop