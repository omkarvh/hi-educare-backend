@extends('adminlte::page')
@section('title', 'Staff Profile')
@section('plugins.Toastr', true)
@section('content_header')<h3>Staff Profile</h3>@stop

@section('content_header')
{{-- This header can be dynamic based on who is viewing --}}
@if(Auth::id() == $staff->user_id)
<h1>My Profile</h1>
@else
<h1>Staff Profile: {{ $staff->user->name }}</h1>
@endif
@stop

@push('css')
<style>
    /* Custom styles for the profile page to match the reference image */
    .profile-summary .list-group-item {
        border-right: 0;
        border-left: 0;
        border-radius: 0;
        padding: .75rem 0;
    }

    .profile-tabs-card .nav-pills .nav-link {
        color: var(--tpl-text-3);
        font-weight: 600;
        border-radius: var(--tpl-radius-sm);
    }
    .profile-tabs-card .nav-pills .nav-link:hover { color: var(--tpl-primary); background: var(--tpl-primary-soft); }
    .profile-tabs-card .nav-pills .nav-link.active { background: var(--tpl-primary); color: #fff; }

    .profile-details th,
    .profile-details td {
        padding: .5rem .75rem;
        vertical-align: middle;
    }

    .profile-details th {
        width: 30%;
    }
</style>
@endpush

@section('content')
@include('school.partials._alerts')

{{-- S2 FIX: Display generated credentials securely --}}
@if(session('generated_credentials'))
<div class="alert alert-warning alert-dismissible bg-warning border-0 p-3">
    <button type="button" class="close" data-dismiss="alert" aria-hidden="true">×</button>
    <h5><i class="icon fas fa-key"></i> New Credentials Generated!</h5>
    <p>Please copy these now. For security, these are not stored in the database.</p>
    <ul>
        @foreach(session('generated_credentials') as $type => $creds)
        <li><strong>{{ ucfirst($type) }} Login:</strong> User: <code>{{ $creds['username'] }}</code> | Pass: <code>{{ $creds['password'] }}</code></li>
        @endforeach
    </ul>
</div>
@endif
<div class="row">
    {{-- Left Column - Profile Summary --}}
    <div class="col-md-3">
        <div class="tpl-card profile-summary mb-3">
            <div class="tpl-card-body box-profile text-center">
                <img class="profile-user-img img-fluid img-circle"
                    src="{{ $staff->photo ? \App\Support\Media::url($staff->photo) : 'https://placehold.co/128x128/EBF2FA/7F92B4?text=' . substr($staff->user->name, 0, 1) }}"
                    alt="User profile picture"
                    style="height:100px; width:100px; object-fit: cover;">
                <h3 class="profile-username">{{ $staff->user->name }}</h3>
                <p class="text-muted">{{ $staff->designation }}</p>

                @if(Auth::id() == $staff->user_id)
                {{-- Button for the user viewing their own profile --}}
                <a href="{{ route('school.my-settings.edit') }}" class="btn tpl-btn-primary btn-block"><b>Profile Settings</b></a>
                @else
                {{-- Button for the admin viewing another staff's profile --}}
                @can('hr.staff.manage')
                <a href="{{ route('school.staff.edit', $staff) }}" class="btn tpl-btn-primary btn-block mb-2"><b>Edit Profile</b></a>
                @endcan
                @can('hr.promotion.manage')
                <button type="button" class="btn tpl-btn-ghost btn-block mb-2" data-toggle="modal" data-target="#promoteModal"><i class="fas fa-arrow-trend-up mr-1"></i> <b>Promote / Change Role</b></button>
                @endcan
                @can('hr.staff.manage')

                <form action="{{ route('school.staff.send-credentials', $staff) }}" method="POST" class="send-credentials-form">
                    @csrf
                    <input type="hidden" name="channel" value="all">
                    <button type="submit" class="btn tpl-btn-ghost btn-block"
                        title="Sends via the channels enabled for Login Credential in the Notification Center">
                        <i class="fas fa-paper-plane mr-1"></i> <b>Send Credentials</b>
                    </button>
                </form>
                @endcan
                @endif
            </div>
            <div class="tpl-card-body pt-0">
                <ul class="list-group list-group-unbordered text-left">
                    <li class="list-group-item"><b>Staff ID</b> <span class="float-right text-primary">{{ $staff->staff_id_card ?? 'N/A' }}</span></li>
                    <li class="list-group-item"><b>Biometric ID</b> <span class="float-right text-info">{{ $staff->biometric_id ?? 'Not Assigned' }} <i class="fas fa-fingerprint shadow-icon ml-1" title="For attendance devices"></i></span></li>
                    <li class="list-group-item"><b>Role</b> <span class="float-right text-primary">{{ Str::title(str_replace('_', ' ', optional($staff->user->roles->first())->name ?? 'N/A')) }}</span></li>
                    <li class="list-group-item"><b>Designation</b> <span class="float-right text-primary">{{ $staff->designation ?? 'N/A' }}</span></li>
                    <li class="list-group-item"><b>Department</b> <span class="float-right text-primary">{{ $staff->department ?? 'N/A' }}</span></li>
                    <li class="list-group-item"><b>Basic Salary</b> <span class="float-right text-primary">{{ optional($staff->school)->currency_symbol }}{{ number_format(optional($staff->salary)->basic_salary ?? 0, 2) }}</span></li>
                    <li class="list-group-item"><b>Date Of Joining</b> <span class="float-right text-primary">{{ $staff->date_of_joining ? $staff->date_of_joining->format('d/m/Y') : 'N/A' }}</span></li>
                </ul>
                <div class="mt-3" style="border-top:1px dashed #e2e8f0; padding-top:14px;">
                    <div style="display:flex; align-items:center; justify-content:space-between; gap:10px; padding:8px 4px;">
                        <span style="font-size:0.8rem; font-weight:700; color:#475569; text-transform:uppercase; letter-spacing:0.4px; white-space:nowrap;"><i class="fas fa-barcode mr-1 text-muted"></i> Barcode</span>
                        <img src="https://barcode.tec-it.com/barcode.ashx?data={{ urlencode($staff->staff_id_card ?? 'NA') }}&code=Code128&dpi=96&imagetype=Png" alt="Barcode" style="height:48px; width:auto; max-width:60%; object-fit:contain;">
                    </div>
                    <div style="display:flex; align-items:center; justify-content:space-between; gap:10px; padding:8px 4px; border-top:1px solid #f1f5f9;">
                        <span style="font-size:0.8rem; font-weight:700; color:#475569; text-transform:uppercase; letter-spacing:0.4px; white-space:nowrap;"><i class="fas fa-qrcode mr-1 text-muted"></i> QR Code</span>
                        <img src="https://api.qrserver.com/v1/create-qr-code/?size=120x120&data={{ urlencode($staff->staff_id_card ?? 'NA') }}" alt="QR Code" style="height:64px; width:auto; object-fit:contain;">
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Right Column - Detailed Info Tabs --}}
    <div class="col-md-9">
        <div class="tpl-card profile-tabs-card">
            <div class="p-2" style="border-bottom: 1px solid var(--tpl-border);">
                <ul class="nav nav-pills">
                    <li class="nav-item"><a class="nav-link active" href="#profile" data-toggle="tab">Profile</a></li>
                    <li class="nav-item"><a class="nav-link" href="#payroll" data-toggle="tab">Payroll</a></li>
                    <li class="nav-item"><a class="nav-link" href="#leave" data-toggle="tab">Leaves</a></li>
                    <li class="nav-item"><a class="nav-link" href="#attendance" data-toggle="tab">Attendance</a></li>
                    <li class="nav-item"><a class="nav-link" href="#documents" data-toggle="tab">Documents</a></li>
                    <li class="nav-item"><a class="nav-link" href="#career" data-toggle="tab">Career</a></li>
                    <li class="nav-item"><a class="nav-link" href="#appraisals" data-toggle="tab">Appraisals</a></li>
                    @can('hr.staff.manage')
                    <li class="nav-item"><a class="nav-link" href="#auditTrail" data-toggle="tab">Audit Trail</a></li>
                    @endcan
                </ul>
            </div>
            <div class="tpl-card-body">
                <div class="tab-content">
                    {{-- Profile Tab Pane --}}
                    <div class="active tab-pane" id="profile">
                        <table class="table table-hover profile-details">
                            <tbody>
                                <tr>
                                    <th>Phone</th>
                                    <td>{{ $staff->phone ?? 'N/A' }}</td>
                                </tr>
                                <tr>
                                    <th>Email</th>
                                    <td>{{ $staff->user->email ?? 'N/A' }}</td>
                                </tr>
                                <tr>
                                    <th>Gender</th>
                                    <td>{{ $staff->gender ?? 'N/A' }}</td>
                                </tr>
                                <tr>
                                    <th>Date of Birth</th>
                                    <td>{{ $staff->date_of_birth ? $staff->date_of_birth->format('d/m/Y') : 'N/A' }}</td>
                                </tr>
                                <tr>
                                    <th>Marital Status</th>
                                    <td>{{ $staff->marital_status ?? 'N/A' }}</td>
                                </tr>
                                <tr>
                                    <th>Father Name</th>
                                    <td>{{ $staff->father_name ?? 'N/A' }}</td>
                                </tr>
                                <tr>
                                    <th>Mother Name</th>
                                    <td>{{ $staff->mother_name ?? 'N/A' }}</td>
                                </tr>
                                <tr>
                                    <th>Qualification</th>
                                    <td>{{ $staff->qualification ?? 'N/A' }}</td>
                                </tr>
                                <tr>
                                    <th>Work Experience</th>
                                    <td>{{ $staff->work_experience ?? 'N/A' }}</td>
                                </tr>
                                <tr>
                                    <th>Note</th>
                                    <td>{{ $staff->note ?? 'N/A' }}</td>
                                </tr>
                            </tbody>
                        </table>

                        <h5 class="mt-4 text-muted">Employment Details</h5>
                        <hr class="mt-0">
                        @php
                            $employmentTypeLabels = ['full_time' => 'Full Time', 'part_time' => 'Part Time', 'contract' => 'Contract', 'probation' => 'Probation'];
                            $statusLabels = ['active' => 'Active', 'on_leave' => 'On Leave', 'suspended' => 'Suspended', 'resigned' => 'Resigned', 'terminated' => 'Terminated'];
                            $statusBadge = ['active' => 'is-green', 'on_leave' => 'is-blue', 'suspended' => 'is-amber', 'resigned' => 'is-muted', 'terminated' => 'is-red'];
                        @endphp
                        <table class="table table-hover profile-details">
                            <tbody>
                                <tr><th>Employee Code</th><td>{{ $staff->employee_code ?? 'N/A' }}</td></tr>
                                <tr><th>Employment Type</th><td>{{ $employmentTypeLabels[$staff->employment_type] ?? 'N/A' }}</td></tr>
                                <tr><th>Status</th><td><span class="tpl-chip {{ $statusBadge[$staff->status] ?? 'is-muted' }}">{{ $statusLabels[$staff->status] ?? 'N/A' }}</span></td></tr>
                                <tr><th>Confirmation Date</th><td>{{ $staff->confirmation_date ? $staff->confirmation_date->format('d/m/Y') : 'N/A' }}</td></tr>
                                <tr><th>Reporting Manager</th><td>{{ optional(optional($staff->reportingManager)->user)->name ?? 'N/A' }}</td></tr>
                                @if($staff->exit_date)
                                <tr><th>Exit Date</th><td>{{ $staff->exit_date->format('d/m/Y') }}</td></tr>
                                <tr><th>Exit Reason</th><td>{{ $staff->exit_reason ?? 'N/A' }}</td></tr>
                                @endif
                            </tbody>
                        </table>

                        <h5 class="mt-4 text-muted">Emergency Contact</h5>
                        <hr class="mt-0">
                        <table class="table table-hover profile-details">
                            <tbody>
                                <tr><th>Contact Name</th><td>{{ $staff->emergency_contact_name ?? 'N/A' }}</td></tr>
                                <tr><th>Contact Phone</th><td>{{ $staff->emergency_contact_phone ?? 'N/A' }}</td></tr>
                                <tr><th>Blood Group</th><td>{{ $staff->blood_group ?? 'N/A' }}</td></tr>
                            </tbody>
                        </table>

                        @can('hr.staff.manage')
                        <h5 class="mt-4 text-muted">Statutory IDs</h5>
                        <hr class="mt-0">
                        <table class="table table-hover profile-details">
                            <tbody>
                                <tr><th>PAN Number</th><td>{{ $staff->pan_number ?? 'N/A' }}</td></tr>
                                <tr><th>Aadhaar Number</th><td>{{ $staff->aadhaar_number ?? 'N/A' }}</td></tr>
                                <tr><th>PF Number</th><td>{{ $staff->pf_number ?? 'N/A' }}</td></tr>
                                <tr><th>ESI Number</th><td>{{ $staff->esi_number ?? 'N/A' }}</td></tr>
                                <tr><th>UAN</th><td>{{ $staff->uan_number ?? 'N/A' }}</td></tr>
                                <tr><th>Tax Regime</th><td>{{ $staff->tax_regime ?? 'N/A' }}</td></tr>
                            </tbody>
                        </table>
                        @endcan

                        <h5 class="mt-4 text-muted">Address Details</h5>
                        <hr class="mt-0">
                        <table class="table table-hover profile-details">
                            <tbody>
                                <tr>
                                    <th>Current Address</th>
                                    <td>{{ $staff->address ?? 'N/A' }}</td>
                                </tr>
                                <tr>
                                    <th>Permanent Address</th>
                                    <td>{{ $staff->address ?? 'N/A' }}</td>
                                </tr>
                            </tbody>
                        </table>

                        <h5 class="mt-4 text-muted">Bank Account Details</h5>
                        <hr class="mt-0">
                        <table class="table table-hover profile-details">
                            <tbody>
                                <tr>
                                    <th>Account Title</th>
                                    <td>{{ $staff->bank_account_title ?? 'N/A' }}</td>
                                </tr>
                                <tr>
                                    <th>Bank Name</th>
                                    <td>{{ $staff->bank_name ?? 'N/A' }}</td>
                                </tr>
                                <tr>
                                    <th>Bank Branch Name</th>
                                    <td>{{ $staff->bank_branch_name ?? 'N/A' }}</td>
                                </tr>
                                <tr>
                                    <th>Bank Account Number</th>
                                    <td>{{ $staff->bank_account_number ?? 'N/A' }}</td>
                                </tr>
                                <tr>
                                    <th>IFSC Code</th>
                                    <td>{{ $staff->bank_ifsc_code ?? 'N/A' }}</td>
                                </tr>
                            </tbody>
                        </table>

                        <h5 class="mt-4 text-muted">Social Media Links</h5>
                        <hr class="mt-0">
                        <table class="table table-hover profile-details">
                            <tbody>
                                <tr>
                                    <th>Facebook</th>
                                    <td><a href="{{ $staff->facebook_url }}" target="_blank">{{ $staff->facebook_url }}</a></td>
                                </tr>
                                <tr>
                                    <th>Twitter</th>
                                    <td><a href="{{ $staff->twitter_url }}" target="_blank">{{ $staff->twitter_url }}</a></td>
                                </tr>
                                <tr>
                                    <th>LinkedIn</th>
                                    <td><a href="{{ $staff->linkedin_url }}" target="_blank">{{ $staff->linkedin_url }}</a></td>
                                </tr>
                                <tr>
                                    <th>Instagram</th>
                                    <td><a href="{{ $staff->instagram_url }}" target="_blank">{{ $staff->instagram_url }}</a></td>
                                </tr>
                            </tbody>
                        </table>

                        @if($staff->customFieldValues->count() > 0)
                        <h5 class="mt-4 text-muted">Additional Information</h5>
                        <hr class="mt-0">
                        <table class="table table-hover profile-details">
                            <tbody>
                                @foreach($staff->customFieldValues as $cfv)
                                <tr>
                                    <th>{{ $cfv->customField->name ?? 'N/A' }}</th>
                                    <td>
                                        @if(optional($cfv->customField)->type == 'file')
                                            <a href="{{ \App\Support\Media::url($cfv->value) }}" target="_blank" class="badge badge-info"><i class="fas fa-file-download mr-1"></i> View File</a>
                                        @else
                                            {{ $cfv->value }}
                                        @endif
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                        @endif
                    </div>

                    {{-- Other Tabs --}}
                    <div class="tab-pane" id="payroll">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Month & Year</th>
                                    <th>Net Salary</th>
                                    <th>Status</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @php
                                // Determine which payroll items to show based on the viewer
                                $payslipsToShow = (Auth::user()->can('hr.payroll.manage'))
                                ? $staff->payrolls
                                : $staff->payrolls->where('status', 'paid');
                                @endphp

                                @forelse($payslipsToShow as $item)
                                <tr>
                                    <td>{{ $item->payroll->month }}, {{ $item->payroll->year }}</td>
                                    <td>{{ config('school.currency_symbol') }}{{ number_format($item->net_salary, 2) }}</td>
                                    <td>
                                        <span class="tpl-chip {{ $item->status == 'paid' ? 'is-green' : 'is-amber' }}">
                                            {{ ucfirst($item->status) }}
                                        </span>
                                    </td>
                                    <td>
                                        <a href="{{ route('school.payslip.show', $item) }}" class="btn btn-xs btn-info" target="_blank">View Payslip</a>
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="4" class="text-center">No payroll records found.</td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>


                    <div class="tab-pane" id="leave">
                        <table class="table table-sm table-bordered">
                            <thead>
                                <tr>
                                    <th>Leave Type</th>
                                    <th>Dates</th>
                                    <th>Reason</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>@forelse($staff->leaveRequests as $leave)<tr>
                                    <td>{{ optional($leave->leaveType)->name ?? 'Deleted' }}</td>
                                    <td>{{ $leave->start_date->format('d M, Y') }} to {{ $leave->end_date->format('d M, Y') }}</td>
                                    <td>{{ Str::limit($leave->reason, 50) }}</td>
                                    <td><span class="tpl-chip {{ $leave->status === 'approved' ? 'is-green' : ($leave->status === 'rejected' ? 'is-red' : 'is-amber') }}">{{ ucfirst($leave->status) }}</span></td>
                                </tr>@empty<tr>
                                    <td colspan="4" class="text-center">No leave records found.</td>
                                </tr>@endforelse</tbody>
                        </table>
                    </div>
                    <div class="tab-pane" id="attendance">
                        <table class="table table-sm table-bordered">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Status</th>
                                    <th>Note</th>
                                </tr>
                            </thead>
                            <tbody>@forelse($staff->attendances->sortByDesc('attendance_date') as $att)<tr>
                                    <td>{{ $att->attendance_date->format('d M, Y') }}</td>
                                    <td>{{$att->status}}</td>
                                    <td>{{$att->note ?? 'N/A'}}</td>
                                </tr>@empty<tr>
                                    <td colspan="3" class="text-center">No attendance records found.</td>
                                </tr>@endforelse</tbody>
                        </table>
                    </div>
                    <div class="tab-pane" id="documents" x-data>
                        @can('hr.staff.manage')
                        <h5>Upload New Document</h5>
                        <form action="{{ route('school.staff.documents.store', $staff) }}" method="POST" enctype="multipart/form-data" class="form-inline mb-4">
                            @csrf
                            <div class="form-group mr-2"><input type="text" name="name" class="form-control" placeholder="Document Name" required></div>
                            <x-adminlte-input-file name="document" igroup-size="sm" placeholder="Choose a file..." required />
                            <button type="submit" class="btn tpl-btn-primary ml-2">Upload</button>
                        </form>
                        <hr>
                        @endcan
                        <h5>Uploaded Documents</h5>
                        <table class="table table-sm table-hover">
                            <tbody>
                                @forelse($staff->documents as $doc)
                                <tr>
                                    <td>{{ $doc->name }}</td>
                                    <td class="text-right">
                                        @php
                                            $docData = json_encode([['name' => $doc->name, 'url' => route('school.staff.documents.download', [$staff->id, $doc->id]), 'ext' => pathinfo($doc->file_path, PATHINFO_EXTENSION)]]);
                                        @endphp
                                        <button type="button" class="btn btn-xs btn-info font-weight-bold" @click="$dispatch('open-document-viewer', { documents: {{ $docData }} })">
                                            <i class="fas fa-eye mr-1"></i> View
                                        </button>
                                        @can('hr.staff.manage')
                                        <form action="{{ route('school.staff.documents.destroy', [$staff, $doc]) }}" method="POST" class="d-inline ml-1">
                                            @csrf @method('DELETE')
                                            <button class="btn btn-xs btn-danger" onclick="return confirm('Are you sure?')">Delete</button>
                                        </form>
                                        @endcan
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td class="text-center">No documents uploaded.</td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    <div class="tab-pane" id="career">
                        <div class="d-flex justify-content-between align-items-center">
                            <h5 class="text-muted mb-0">Employment History</h5>
                            @can('hr.promotion.manage')
                            <button type="button" class="btn btn-sm btn-success" data-toggle="modal" data-target="#promoteModal"><i class="fas fa-plus mr-1"></i> Record Change</button>
                            @endcan
                        </div>
                        <hr class="mt-2">
                        @php $cur = config('school.currency_symbol', '₹'); @endphp
                        @forelse($staff->employmentEvents->sortByDesc('effective_date') as $event)
                        <div class="mb-3 pb-2 border-bottom">
                            <div class="d-flex justify-content-between">
                                <strong>
                                    <span class="tpl-chip is-indigo">{{ $event->type_label }}</span>
                                    @if($event->to_designation)
                                        {{ $event->from_designation ?? '—' }} <i class="fas fa-arrow-right mx-1 text-muted"></i> {{ $event->to_designation }}
                                    @endif
                                </strong>
                                <span class="text-muted small">{{ $event->effective_date->format('d M, Y') }}</span>
                            </div>
                            <div class="small text-muted mt-1">
                                @if($event->to_department)
                                    <span class="mr-3"><i class="fas fa-sitemap mr-1"></i> {{ $event->from_department ?? '—' }} → {{ $event->to_department }}</span>
                                @endif
                                @if(!is_null($event->to_salary))
                                    <span class="mr-3"><i class="fas fa-coins mr-1"></i> {{ $cur }}{{ number_format((float) $event->from_salary, 0) }} → {{ $cur }}{{ number_format((float) $event->to_salary, 0) }}</span>
                                @endif
                                @if($event->order_reference)
                                    <span class="mr-3"><i class="fas fa-hashtag mr-1"></i> {{ $event->order_reference }}</span>
                                @endif
                            </div>
                            @if($event->reason)
                            <div class="small mt-1">{{ $event->reason }}</div>
                            @endif
                            <div class="small text-muted mt-1">
                                Recorded by {{ optional($event->createdBy)->name ?? 'System' }} · {{ $event->created_at->diffForHumans() }}
                                @if($event->document_path)
                                    · <a href="{{ \App\Support\Media::url($event->document_path) }}" target="_blank"><i class="fas fa-paperclip"></i> Order / Letter</a>
                                @endif
                                @can('hr.promotion.manage')
                                <form action="{{ route('school.staff.employment-events.destroy', [$staff, $event]) }}" method="POST" class="d-inline ml-2" onsubmit="return confirm('Remove this history entry? The current staff record will not be reverted.');">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-link btn-sm text-danger p-0"><i class="fas fa-trash"></i></button>
                                </form>
                                @endcan
                            </div>
                        </div>
                        @empty
                        <p class="text-center text-muted">No promotions or role changes recorded yet.</p>
                        @endforelse
                    </div>

                    <div class="tab-pane" id="appraisals">
                        <h5 class="text-muted">Performance Appraisals</h5>
                        <hr class="mt-0">
                        <table class="table table-sm table-bordered">
                            <thead>
                                <tr><th>Cycle</th><th class="text-center">Status</th><th class="text-center">Score</th><th class="text-center">Grade</th><th class="text-right">Action</th></tr>
                            </thead>
                            <tbody>
                                @forelse($staff->appraisals->sortByDesc('created_at') as $appraisal)
                                <tr>
                                    <td>{{ optional($appraisal->cycle)->name ?? '—' }}</td>
                                    <td class="text-center"><span class="tpl-chip is-blue">{{ $appraisal->status_label }}</span></td>
                                    <td class="text-center">{{ !is_null($appraisal->overall_score) ? $appraisal->overall_score . '%' : '—' }}</td>
                                    <td class="text-center"><strong>{{ $appraisal->grade ?? '—' }}</strong></td>
                                    <td class="text-right">
                                        @canany(['hr.appraisal.manage', 'hr.appraisal.review', 'hr.appraisal.view'])
                                        <a href="{{ route('school.appraisals.show', $appraisal) }}" class="btn btn-xs btn-info">View</a>
                                        @endcanany
                                    </td>
                                </tr>
                                @empty
                                <tr><td colspan="5" class="text-center text-muted">No appraisals recorded.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    @can('hr.staff.manage')
                    <div class="tab-pane" id="auditTrail">
                        <h5 class="text-muted">Change History</h5>
                        <p class="text-muted small">Who changed what, and when. Showing the 50 most recent changes.</p>
                        <hr class="mt-0">
                        @forelse($audits as $audit)
                        <div class="mb-3 pb-2 border-bottom">
                            <div class="d-flex justify-content-between">
                                <strong>
                                    <span class="tpl-chip {{ $audit->event == 'created' ? 'is-green' : ($audit->event == 'deleted' ? 'is-red' : 'is-indigo') }}">{{ ucfirst($audit->event) }}</span>
                                    {{ optional($audit->user)->name ?? 'System' }}
                                </strong>
                                <span class="text-muted small" title="{{ $audit->created_at }}">{{ $audit->created_at->diffForHumans() }}</span>
                            </div>
                            @php
                                $changedKeys = array_keys((array) $audit->new_values);
                            @endphp
                            @if(in_array($audit->event, ['updated']) && count($changedKeys))
                            <table class="table table-sm table-bordered mt-2 mb-0">
                                <thead><tr><th>Field</th><th>From</th><th>To</th></tr></thead>
                                <tbody>
                                    @foreach($changedKeys as $key)
                                    <tr>
                                        <td>{{ ucwords(str_replace('_', ' ', $key)) }}</td>
                                        <td class="text-muted">{{ \Illuminate\Support\Str::limit((string) data_get($audit->old_values, $key, '—'), 60) ?: '—' }}</td>
                                        <td>{{ \Illuminate\Support\Str::limit((string) data_get($audit->new_values, $key, '—'), 60) ?: '—' }}</td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                            @endif
                        </div>
                        @empty
                        <p class="text-center text-muted">No change history recorded yet.</p>
                        @endforelse
                    </div>
                    @endcan
                </div>
            </div>
        </div>
    </div>
</div>

@can('hr.promotion.manage')
<div class="modal fade" id="promoteModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <form action="{{ route('school.staff.employment-events.store', $staff) }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="modal-header tpl-modal-head">
                    <h5 class="modal-title"><i class="fas fa-arrow-trend-up mr-1"></i> Record Employment Change — {{ $staff->user->name }}</h5>
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                </div>
                <div class="modal-body tpl-form">
                    <div class="row">
                        <div class="form-group col-md-6"><label>Change Type <span class="text-danger">*</span></label>
                            <select name="event_type" class="form-control" required>
                                @foreach(\App\Models\StaffEmploymentEvent::TYPES as $val => $label)
                                <option value="{{ $val }}">{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-group col-md-6"><label>Effective Date <span class="text-danger">*</span></label>
                            <input type="date" name="effective_date" class="form-control" value="{{ now()->format('Y-m-d') }}" required>
                        </div>
                    </div>
                    <div class="row">
                        <div class="form-group col-md-6"><label>New Designation <small class="text-muted">(current: {{ $staff->designation ?? '—' }})</small></label>
                            <select name="to_designation" class="form-control">
                                <option value="">— No change —</option>
                                @foreach($designations as $designation)
                                <option value="{{ $designation }}">{{ $designation }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-group col-md-6"><label>New Department <small class="text-muted">(current: {{ $staff->department ?? '—' }})</small></label>
                            <select name="to_department" class="form-control">
                                <option value="">— No change —</option>
                                @foreach($departments as $department)
                                <option value="{{ $department }}">{{ $department }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="row">
                        <div class="form-group col-md-6"><label>New Basic Salary <small class="text-muted">(current: {{ config('school.currency_symbol', '₹') }}{{ number_format((float) optional($staff->salary)->basic_salary, 0) }})</small></label>
                            <input type="number" step="0.01" min="0" name="to_salary" class="form-control" placeholder="Leave blank for no change">
                        </div>
                        <div class="form-group col-md-6"><label>Apply Salary Template <small class="text-muted">(optional)</small></label>
                            <select name="salary_template_id" class="form-control">
                                <option value="">— None —</option>
                                @foreach($salaryTemplates as $id => $name)
                                <option value="{{ $id }}">{{ $name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="row">
                        <div class="form-group col-md-6"><label>Order / Letter Reference</label>
                            <input type="text" name="order_reference" class="form-control" placeholder="e.g. HR/2026/PROMO/014">
                        </div>
                        <div class="form-group col-md-6"><label>Order / Letter Document</label>
                            <input type="file" name="document" class="form-control-file" accept=".pdf,.jpg,.jpeg,.png,.doc,.docx">
                        </div>
                    </div>
                    <div class="form-group"><label>Reason / Notes</label>
                        <textarea name="reason" class="form-control" rows="2" placeholder="Why this change?"></textarea>
                    </div>
                    <p class="small text-muted mb-0"><i class="fas fa-info-circle mr-1"></i> This records a history entry <strong>and</strong> updates the live staff record (designation, department, salary). The change is captured in the Audit Trail.</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn tpl-btn-ghost" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn tpl-btn-primary">Save Change</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endcan

<x-document-viewer />
@stop

@push('js')
<script>
    $(document).ready(function() {
        $('.send-credentials-form').on('submit', function(e) {
            e.preventDefault();

            var form = $(this);
            var url = form.attr('action');
            var channel = form.find('input[name="channel"]').val();
            var btn = form.find('button[type="submit"]');
            var originalHtml = btn.html();

            btn.html('<i class="fas fa-spinner fa-spin mr-2"></i> Sending...').attr('disabled', true);

            $.ajax({
                url: url,
                type: 'POST',
                data: {
                    _token: '{{ csrf_token() }}',
                    channel: channel
                },
                success: function(response) {
                    var msg = response.message || 'Credentials sent successfully!';
                    if (typeof toastr !== 'undefined') { toastr.success(msg); } else { alert(msg); }
                },
                error: function(xhr) {
                    var errorMsg = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Failed to send credentials.';
                    if (typeof toastr !== 'undefined') { toastr.error(errorMsg); } else { alert(errorMsg); }
                },
                complete: function() {
                    btn.html(originalHtml).attr('disabled', false);
                }
            });
        });
    });
</script>
@endpush