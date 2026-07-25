@extends('adminlte::page')

@section('title', 'Student Profile')

@section('content_header')
<h1>Student Profile</h1>
@stop

@section('css')
<style>
    /* Barcode & QR Code block */
    .sp-codes {
        margin-top: 16px;
        padding-top: 14px;
        border-top: 1px dashed #e2e8f0;
    }
    .sp-code-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        padding: 8px 4px;
    }
    .sp-code-row + .sp-code-row {
        border-top: 1px solid #f1f5f9;
    }
    .sp-code-label {
        font-size: 0.8rem;
        font-weight: 700;
        color: #475569;
        text-transform: uppercase;
        letter-spacing: 0.4px;
        white-space: nowrap;
    }
    .sp-code-label i { margin-right: 5px; color: #94a3b8; }
    .sp-code-img {
        height: 48px;
        width: auto;
        max-width: 60%;
        object-fit: contain;
    }
    .sp-qr-img { height: 64px; }

    /* Basic Calendar Styling */
    .calendar-grid {
        display: grid;
        grid-template-columns: repeat(7, 1fr);
        gap: 5px;
    }

    .calendar-day {
        text-align: center;
        padding: 10px 5px;
        border: 1px solid #eee;
        border-radius: 4px;
    }

    .calendar-day.header {
        font-weight: bold;
        background-color: #f8f9fa;
    }

    .calendar-day.empty {
        background-color: #fdfdfd;
    }

    .attendance-status {
        display: block;
        margin-top: 5px;
        font-size: 0.8em;
        font-weight: bold;
    }

    .status-Present {
        background-color: #d4edda;
        color: #155724;
    }

    .status-Absent {
        background-color: #f8d7da;
        color: #721c24;
    }

    .status-Late {
        background-color: #fff3cd;
        color: #856404;
    }

    .status-Half.Day {
        background-color: #d1ecf1;
        color: #0c5460;
    }
</style>
<link rel="stylesheet" href="{{ asset('css/student-profile.css') }}">
@stop

@section('content')
<div class="sp-page">
{{-- Session Messages for password regeneration --}}
@if(session('success'))<div class="alert alert-success alert-dismissible"><button type="button" class="close" data-dismiss="alert" aria-hidden="true">×</button>{!! session('success') !!}</div>@endif
@if(session('error'))<div class="alert alert-danger alert-dismissible"><button type="button" class="close" data-dismiss="alert" aria-hidden="true">×</button>{!! session('error') !!}</div>@endif

{{-- S2 FIX: Display generated credentials securely --}}
@if(session('generated_credentials'))
<div class="alert alert-warning alert-dismissible bg-warning border-0">
    <button type="button" class="close" data-dismiss="alert" aria-hidden="true">×</button>
    <h5><i class="icon fas fa-key"></i> New Credentials Generated!</h5>
    <p>Please copy these now. For security, these are not stored in the database.</p>
    <ul>
        @foreach(session('generated_credentials') as $type => $creds)
        @php
            // Manual send only — fully separate from the gateway notification
            // above (email/SMS/API-WhatsApp), which already fired regardless.
            // This just hands the admin a wa.me link for the very credentials
            // shown on this line, for whatever WhatsApp they're signed into.
            $waPhone = $type === 'student' ? ($student->student_phone ?: $student->parent_phone) : $student->parent_phone;
            $waMessage = "Hi, here are the {$type} login details for {$student->full_name} ({$student->admission_no}):\n\nUsername: {$creds['username']}\nPassword: {$creds['password']}\n\nPlease keep this information safe.";
            $waLink = \App\Support\WhatsApp::link($waPhone, $waMessage);
        @endphp
        <li>
            <strong>{{ ucfirst($type) }} Login:</strong> User: <code>{{ $creds['username'] }}</code> | Pass: <code>{{ $creds['password'] }}</code>
            @if($waLink)
            <a href="{{ $waLink }}" target="_blank" rel="noopener" class="btn btn-xs tpl-btn-wa ml-2"><i class="fab fa-whatsapp"></i> Send via WhatsApp</a>
            @endif
        </li>
        @endforeach
    </ul>
</div>
@endif

@php
    $spTotalAssigned = $student->studentFees->sum('total_amount');
    $spTotalPaid = $student->studentFees->sum('paid_amount');
    $spTotalDue = $student->studentFees->sum('due_amount');
    // Progress must be measured against the NET payable (paid + still due),
    // not the gross assigned total — otherwise a concession makes the graph
    // contradict the balance (e.g. ₹300 due shown as only 69% collected).
    $spNetPayable = $spTotalPaid + $spTotalDue;
    $spPaidPct = $spNetPayable > 0
        ? round(($spTotalPaid / $spNetPayable) * 100)
        : ($spTotalAssigned > 0 ? 100 : 0);
    $spCurr = school_currency_symbol(Auth::user()->school);
@endphp

{{-- Quick Stats Banner --}}
<div class="sp-stats-banner">
    <div class="sp-mini-stat stat-fees">
        <div class="ms-icon"><i class="fas fa-file-invoice-dollar"></i></div>
        <div class="ms-data">
            <div class="ms-value">{{ $spCurr }}{{ number_format($spTotalAssigned, 0) }}</div>
            <div class="ms-label">Total Fees</div>
        </div>
    </div>
    <div class="sp-mini-stat stat-paid">
        <div class="ms-icon"><i class="fas fa-check-double"></i></div>
        <div class="ms-data">
            <div class="ms-value">{{ $spCurr }}{{ number_format($spTotalPaid, 0) }}</div>
            <div class="ms-label">Amount Paid</div>
        </div>
    </div>
    <div class="sp-mini-stat stat-due">
        <div class="ms-icon"><i class="fas fa-exclamation-circle"></i></div>
        <div class="ms-data">
            <div class="ms-value">{{ $spCurr }}{{ number_format($spTotalDue, 0) }}</div>
            <div class="ms-label">Balance Due</div>
        </div>
    </div>
    <div class="sp-mini-stat stat-attend">
        <div class="ms-icon"><i class="fas fa-star-half-alt"></i></div>
        <div class="ms-data">
            <div class="ms-value">{{ $behaviorScore >= 0 ? '+' : '' }}{{ $behaviorScore }}</div>
            <div class="ms-label">Behavior Score</div>
        </div>
    </div>
</div>

<div class="row">
    {{-- Left Column: Student Quick Info --}}
    <div class="col-md-3">
        <div class="card sp-left-card">
            <div class="card-body">
                {{-- Hero Section --}}
                <div class="sp-hero-wrap">
                    <img class="sp-avatar"
                        src="{{ $student->photo ? \App\Support\Media::url($student->photo) : '' }}"
                        alt="{{ $student->full_name }}"
                        style="{{ $student->photo ? '' : 'display:none' }}">
                    @if(!$student->photo)
                    <div class="css-avatar av-lg av-c{{ (ord(substr($student->first_name, 0, 1)) % 7) + 1 }}">{{ strtoupper(substr($student->first_name, 0, 1)) }}</div>
                    @endif
                    <span class="sp-status-dot {{ $student->status == 'active' ? 'active' : 'inactive' }}"></span>
                    <div class="sp-name">{{ $student->full_name }}</div>
                    <span class="sp-class-badge">
                        {{ $student->currentSession->schoolClass->name ?? 'N/A' }} — {{ $student->currentSession->section->name ?? 'N/A' }}
                    </span>
                </div>

                {{-- Fee Payment Donut --}}
                <div class="sp-donut-wrap">
                    <div class="sp-donut" style="background: conic-gradient(#22c55e {{ $spPaidPct * 3.6 }}deg, #fee2e2 {{ $spPaidPct * 3.6 }}deg);">
                        <div class="donut-center">
                            <span class="donut-pct">{{ $spPaidPct }}%</span>
                            <span class="donut-lbl">Fees Paid</span>
                        </div>
                    </div>
                    <div class="sp-donut-title">Payment Overview</div>
                    <div class="sp-donut-legend">
                        <span class="leg-paid">Paid</span>
                        <span class="leg-due">Due</span>
                    </div>
                </div>

                {{-- Quick Info --}}
                <ul class="sp-info-list">
                    <li>
                        <span class="il-label"><i class="fas fa-id-badge"></i> Admission</span>
                        <span class="il-value">{{ $student->admission_no }}</span>
                    </li>
                    <li>
                        <span class="il-label"><i class="fas fa-sort-numeric-up"></i> Roll No</span>
                        <span class="il-value">{{ $student->roll_no }}</span>
                    </li>
                    <li>
                        <span class="il-label"><i class="fas fa-venus-mars"></i> Gender</span>
                        <span class="il-value">{{ $student->gender }}</span>
                    </li>
                    <li>
                        <span class="il-label"><i class="fas fa-home"></i> House</span>
                        <span class="il-value">{{ $student->studentHouse->name ?? 'N/A' }}</span>
                    </li>
                    <li>
                        <span class="il-label"><i class="fas fa-tint"></i> Blood</span>
                        <span class="il-value"><span class="badge badge-danger">{{ $student->blood_group ?? 'N/A' }}</span></span>
                    </li>
                </ul>

                {{-- Action Buttons --}}
                <div class="sp-actions">
                    <a href="{{ route('school.students.edit', $student->id) }}" class="sp-btn sp-btn-primary"><i class="fas fa-pen"></i> Edit Profile</a>
                    <a href="{{ route('school.students.print', $student->id) }}" target="_blank" class="sp-btn sp-btn-outline"><i class="fas fa-print"></i> Print Profile</a>
                    <a href="{{ route('school.students.print-admission-form', $student->id) }}" target="_blank" class="sp-btn sp-btn-outline" style="margin-top: 10px;"><i class="fas fa-file-alt"></i> Print Admission Form</a>
                </div>

                {{-- Credential Send (Admin Only) --}}
                @if(Auth::user()->hasRole('school_admin'))
                <div class="sp-cred-actions">
                    <button type="button" class="btn btn-warning btn-block send-creds-btn" data-url="{{ route('school.students.send-credentials', $student->id) }}" data-type="student">
                        <i class="fas fa-key mr-1"></i> <b>Send Student Pass</b>
                    </button>
                    <button type="button" class="btn btn-info btn-block send-creds-btn" data-url="{{ route('school.students.send-credentials', $student->id) }}" data-type="parent">
                        <i class="fas fa-envelope mr-1"></i> <b>Send Parent Pass</b>
                    </button>
                    <a href="{{ route('school.collect-fees.index', ['admission_no' => $student->admission_no]) }}" class="btn btn-success btn-block mt-2" style="border-radius:8px;font-weight:700;background:linear-gradient(135deg,#065f46,#10b981);border:none;box-shadow:0 2px 8px rgba(16,185,129,0.3);">
                        <i class="fas fa-rupee-sign mr-1"></i> <b>Collect Fees</b>
                    </a>
                </div>
                @endif

                {{-- Barcode & QR Code --}}
                <div class="sp-codes">
                    <div class="sp-code-row">
                        <span class="sp-code-label"><i class="fas fa-barcode"></i> Barcode</span>
                        <img class="sp-code-img" src="https://barcode.tec-it.com/barcode.ashx?data={{ urlencode($student->admission_no ?? 'NA') }}&code=Code128&dpi=96&imagetype=Png" alt="Barcode">
                    </div>
                    <div class="sp-code-row">
                        <span class="sp-code-label"><i class="fas fa-qrcode"></i> QR Code</span>
                        <img class="sp-code-img sp-qr-img" src="https://api.qrserver.com/v1/create-qr-code/?size=120x120&data={{ urlencode($student->admission_no ?? 'NA') }}" alt="QR Code">
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Right Column: Detailed Info Tabs --}}
    <div class="col-md-9">
        <div class="card sp-tabs-card">
            <div class="card-header p-0 pt-1 border-bottom-0">
                <ul class="nav nav-tabs" id="student-tabs" role="tablist">
                    <li class="nav-item"><a class="nav-link active" id="profile-tab" data-toggle="pill" href="#profile" role="tab"><i class="fas fa-user"></i> Profile</a></li>
                    <li class="nav-item"><a class="nav-link" id="siblings-tab" data-toggle="pill" href="#siblings" role="tab"><i class="fas fa-users"></i> Siblings</a></li>
                    <li class="nav-item"><a class="nav-link" id="fees-tab" data-toggle="pill" href="#fees" role="tab"><i class="fas fa-wallet"></i> Fees</a></li>
                    <li class="nav-item"><a class="nav-link" id="documents-tab" data-toggle="pill" href="#documents" role="tab"><i class="fas fa-folder-open"></i> Documents</a></li>
                    @if(Auth::user()->hasRole('school_admin'))
                    <li class="nav-item"><a class="nav-link" id="logins-tab" data-toggle="pill" href="#logins" role="tab"><i class="fas fa-key"></i> Credentials</a></li>
                    @endif
                    <li class="nav-item"><a class="nav-link" id="exams-tab" data-toggle="pill" href="#exams" role="tab"><i class="fas fa-file-alt"></i> Exams</a></li>
                    <li class="nav-item"><a class="nav-link" id="attendance-tab" data-toggle="pill" href="#attendance" role="tab"><i class="fas fa-calendar-check"></i> Attendance</a></li>
                    <li class="nav-item"><a class="nav-link" data-toggle="pill" href="#behavior" role="tab"><i class="fas fa-star"></i> Behavior</a></li>
                    <li class="nav-item"><a class="nav-link" data-toggle="pill" href="#transport_hostel" role="tab"><i class="fas fa-bus"></i> Transport</a></li>
                </ul>
            </div>
            <div class="card-body">
                <div class="tab-content" id="student-tabs-content">
                    {{-- Profile Tab --}}
                    <div class="tab-pane fade show active" id="profile" role="tabpanel">
                        {{-- Academic Information Section --}}
                        <div class="profile-section ps-academic">
                            <div class="profile-section-title"><i class="fas fa-graduation-cap"></i> Academic Information</div>
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="info-row"><span class="info-label">Admission No</span><span class="info-value"><span class="badge badge-info">{{ $student->admission_no }}</span></span></div>
                                    <div class="info-row"><span class="info-label">Admission Date</span><span class="info-value">{{ $student->admission_date ? $student->admission_date->format('d F, Y') : 'N/A' }}</span></div>
                                    <div class="info-row"><span class="info-label">Biometric ID</span><span class="info-value"><span class="badge badge-warning">{{ $student->biometric_id ?? 'Not Assigned' }}</span></span></div>
                                </div>
                                <div class="col-md-6">
                                    <div class="info-row"><span class="info-label">Roll Number</span><span class="info-value">{{ $student->roll_no }}</span></div>
                                    <div class="info-row"><span class="info-label">House</span><span class="info-value">{{ $student->studentHouse->name ?? 'N/A' }}</span></div>
                                    <div class="info-row"><span class="info-label">Category</span><span class="info-value">{{ $student->category->name ?? 'N/A' }}</span></div>
                                </div>
                            </div>
                        </div>

                        {{-- Personal Details Section --}}
                        <div class="profile-section ps-personal">
                            <div class="profile-section-title"><i class="fas fa-id-card"></i> Personal Details</div>
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="info-row"><span class="info-label">Date of Birth</span><span class="info-value">{{ \Carbon\Carbon::parse($student->date_of_birth)->format('d F, Y') }}</span></div>
                                    <div class="info-row"><span class="info-label">Place of Birth</span><span class="info-value">{{ $student->place_of_birth ?? 'N/A' }}</span></div>
                                    <div class="info-row"><span class="info-label">Gender</span><span class="info-value">{{ $student->gender }}</span></div>
                                    <div class="info-row"><span class="info-label">Nationality</span><span class="info-value">{{ $student->nationality ?? 'N/A' }}</span></div>
                                    <div class="info-row"><span class="info-label">Religion</span><span class="info-value">{{ $student->religion ?? 'N/A' }}</span></div>
                                </div>
                                <div class="col-md-6">
                                    <div class="info-row"><span class="info-label">Caste</span><span class="info-value">{{ $student->caste ?? 'N/A' }}</span></div>
                                    <div class="info-row"><span class="info-label">Sub-Caste</span><span class="info-value">{{ $student->sub_caste ?? 'N/A' }}</span></div>
                                    <div class="info-row"><span class="info-label">Mother Tongue</span><span class="info-value">{{ $student->mother_tongue ?? 'N/A' }}</span></div>
                                    <div class="info-row"><span class="info-label">Blood Group</span><span class="info-value"><span class="badge badge-danger">{{ $student->blood_group ?? 'N/A' }}</span></span></div>
                                    <div class="info-row"><span class="info-label">Quotas</span><span class="info-value">
                                        @if($student->is_bpl)<span class="badge badge-warning mr-1">BPL</span>@endif
                                        @if($student->is_rte)<span class="badge badge-success mr-1">RTE</span>@endif
                                        @if(!$student->is_bpl && !$student->is_rte)<span class="text-muted">N/A</span>@endif
                                    </span></div>
                                </div>
                            </div>
                        </div>

                        {{-- Contact & Identity Section --}}
                        <div class="profile-section ps-contact">
                            <div class="profile-section-title"><i class="fas fa-phone-alt"></i> Contact & Identity</div>
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="info-row"><span class="info-label">Student Email</span><span class="info-value">{{ $student->student_email ?? 'N/A' }}</span></div>
                                    <div class="info-row"><span class="info-label">Student Phone</span><span class="info-value">{{ $student->student_phone ?? 'N/A' }}</span></div>
                                </div>
                                <div class="col-md-6">
                                    <div class="info-row"><span class="info-label">Aadhaar / NID</span><span class="info-value">{{ $student->national_id_number ?? 'N/A' }}</span></div>
                                    <div class="info-row"><span class="info-label">PEN / SSSM ID</span><span class="info-value">{{ $student->pen_number ?? 'N/A' }}</span></div>
                                </div>
                            </div>
                            @if($student->status !== 'active')
                            <div class="info-row mt-2"><span class="info-label text-danger">Leaving Reason</span><span class="info-value text-danger">{{ $student->reason_for_leaving ?? 'N/A' }}</span></div>
                            @endif
                        </div>

                        {{-- Parent & Guardian Details --}}
                        <div class="profile-section ps-parents">
                            <div class="profile-section-title"><i class="fas fa-user-friends"></i> Parent & Guardian Details</div>
                            <div class="row mb-3">
                                <div class="col-md-6 mb-3 mb-md-0">
                                    <div class="parent-card">
                                        <div class="parent-card-header father">
                                            @if($student->father_photo)
                                            <img src="{{ \App\Support\Media::url($student->father_photo) }}" alt="Father">
                                            @else
                                            <div class="parent-avatar">{{ strtoupper(substr($student->father_name ?? 'F', 0, 1)) }}</div>
                                            @endif
                                            Father Details
                                        </div>
                                        <div class="parent-card-body">
                                            <div class="info-row"><span class="info-label">Name</span><span class="info-value">{{ implode(' ', array_filter([$student->father_name, $student->father_middle_name])) ?: 'N/A' }}</span></div>
                                            <div class="info-row"><span class="info-label">Phone</span><span class="info-value">{{ $student->father_phone ?? 'N/A' }}</span></div>
                                            <div class="info-row"><span class="info-label">Occupation</span><span class="info-value">{{ $student->father_occupation ?? 'N/A' }}</span></div>
                                            <div class="info-row"><span class="info-label">Qualification</span><span class="info-value">{{ $student->father_qualification ?? 'N/A' }}</span></div>
                                            <div class="info-row"><span class="info-label">Income</span><span class="info-value">{{ $student->father_annual_income ?? 'N/A' }}</span></div>
                                            <div class="info-row"><span class="info-label">Aadhaar</span><span class="info-value">{{ $student->father_aadhaar ?? 'N/A' }}</span></div>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="parent-card">
                                        <div class="parent-card-header mother">
                                            @if($student->mother_photo)
                                            <img src="{{ \App\Support\Media::url($student->mother_photo) }}" alt="Mother">
                                            @else
                                            <div class="parent-avatar">{{ strtoupper(substr($student->mother_name ?? 'M', 0, 1)) }}</div>
                                            @endif
                                            Mother Details
                                        </div>
                                        <div class="parent-card-body">
                                            <div class="info-row"><span class="info-label">Name</span><span class="info-value">{{ implode(' ', array_filter([$student->mother_name, $student->mother_middle_name])) ?: 'N/A' }}</span></div>
                                            <div class="info-row"><span class="info-label">Phone</span><span class="info-value">{{ $student->mother_phone ?? 'N/A' }}</span></div>
                                            <div class="info-row"><span class="info-label">Occupation</span><span class="info-value">{{ $student->mother_occupation ?? 'N/A' }}</span></div>
                                            <div class="info-row"><span class="info-label">Qualification</span><span class="info-value">{{ $student->mother_qualification ?? 'N/A' }}</span></div>
                                            <div class="info-row"><span class="info-label">Aadhaar</span><span class="info-value">{{ $student->mother_aadhaar ?? 'N/A' }}</span></div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            {{-- Guardian & Emergency --}}
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="info-row"><span class="info-label" style="width:140px;min-width:140px;">Guardian</span><span class="info-value">{{ $student->guardian_name }} ({{ $student->guardian_relation }})</span></div>
                                    <div class="info-row"><span class="info-label" style="width:140px;min-width:140px;">Login Username</span><span class="info-value"><code>{{ $student->guardian_email ?? 'N/A' }}</code></span></div>
                                </div>
                                <div class="col-md-6">
                                    <div class="info-row"><span class="info-label text-info" style="width:140px;min-width:140px;">Emergency</span><span class="info-value text-info">{{ $student->emergency_contact_name ?? 'N/A' }} ({{ $student->emergency_contact_phone ?? 'N/A' }})</span></div>
                                </div>
                            </div>
                        </div>

                        {{-- Health & Medical --}}
                        <div class="row">
                            <div class="col-md-6">
                                <div class="profile-section ps-health">
                                    <div class="profile-section-title"><i class="fas fa-heartbeat"></i> Health & Medical</div>
                                    <div class="info-row"><span class="info-label">Height</span><span class="info-value">{{ $student->height ? $student->height . ' cm' : 'N/A' }}</span></div>
                                    <div class="info-row"><span class="info-label">Weight</span><span class="info-value">{{ $student->weight ? $student->weight . ' kg' : 'N/A' }}</span></div>
                                    <div class="info-row"><span class="info-label">Medical History</span><span class="info-value">{{ $student->medical_history ?? 'None' }}</span></div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="profile-section ps-bank">
                                    <div class="profile-section-title"><i class="fas fa-university"></i> Bank Details</div>
                                    <div class="info-row"><span class="info-label">Bank Name</span><span class="info-value">{{ $student->bank_name ?? 'N/A' }}</span></div>
                                    <div class="info-row"><span class="info-label">Account No</span><span class="info-value">{{ $student->bank_account_no ?? 'N/A' }}</span></div>
                                    <div class="info-row"><span class="info-label">IFSC Code</span><span class="info-value">{{ $student->ifsc_code ?? 'N/A' }}</span></div>
                                </div>
                            </div>
                        </div>

                        {{-- Address --}}
                        <div class="profile-section ps-address">
                            <div class="profile-section-title"><i class="fas fa-map-marker-alt"></i> Address</div>
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="info-row"><span class="info-label">Current</span><span class="info-value">{{ $student->current_address ?? 'N/A' }}</span></div>
                                </div>
                                <div class="col-md-6">
                                    <div class="info-row"><span class="info-label">Permanent</span><span class="info-value">{{ $student->permanent_address ?? 'N/A' }}</span></div>
                                </div>
                            </div>
                        </div>

                        {{-- Previous School --}}
                        <div class="profile-section ps-prev-school">
                            <div class="profile-section-title"><i class="fas fa-school"></i> Previous School</div>
                            <div class="info-row"><span class="info-label">Details</span><span class="info-value">{{ $student->previous_school_details ?? 'N/A' }}</span></div>
                        </div>

                        {{-- Custom Fields --}}
                        @if($customFields->count() > 0)
                        <div class="profile-section ps-custom">
                            <div class="profile-section-title"><i class="fas fa-sliders-h"></i> Additional Information</div>
                            @foreach($customFields as $field)
                            <div class="info-row">
                                <span class="info-label">{{ $field->name }}</span>
                                <span class="info-value">
                                    @php $val = $customFieldValues[$field->id] ?? null; @endphp
                                    @if($val && $field->type == 'file')
                                        <a href="{{ \App\Support\Media::url($val) }}" target="_blank" class="badge badge-info"><i class="fas fa-file-download mr-1"></i> View File</a>
                                    @else
                                        {{ $val ?? 'N/A' }}
                                    @endif
                                </span>
                            </div>
                            @endforeach
                        </div>
                        @endif
                    </div>

                    {{-- Siblings Tab --}}
                    <div class="tab-pane fade" id="siblings" role="tabpanel">
                        @php $actualSiblings = $student->siblings->where('id', '!=', $student->id)->where('school_id', $student->school_id); @endphp

                        <div class="sib-header">
                            <i class="fas fa-users"></i> Sibling Information
                            @if($actualSiblings->isNotEmpty())
                            <span class="sib-count">{{ $actualSiblings->count() }}</span>
                            @endif
                        </div>

                        @if($actualSiblings->isNotEmpty())
                        <div class="sib-grid">
                            @foreach($actualSiblings as $sibling)
                            <div class="sib-card">
                                <div class="sib-card-top">
                                    @if($sibling->photo)
                                    <img src="{{ \App\Support\Media::url($sibling->photo) }}" alt="{{ $sibling->full_name }}">
                                    @else
                                    <div class="css-avatar av-md av-c{{ (ord(substr($sibling->first_name, 0, 1)) % 7) + 1 }}">{{ strtoupper(substr($sibling->first_name, 0, 1)) }}</div>
                                    @endif
                                    <div class="sib-card-info">
                                        <div class="sib-name">{{ $sibling->full_name }}</div>
                                        <div class="sib-class">{{ $sibling->currentSession->schoolClass->name ?? 'N/A' }} ({{ $sibling->currentSession->section->name ?? 'N/A' }})</div>
                                    </div>
                                </div>
                                <div class="sib-card-body">
                                    <div class="sib-detail">
                                        <span class="sd-label">Admission No</span>
                                        <span class="sd-value"><span class="badge badge-info">{{ $sibling->admission_no }}</span></span>
                                    </div>
                                    <div class="sib-detail">
                                        <span class="sd-label">Roll No</span>
                                        <span class="sd-value">{{ $sibling->roll_no }}</span>
                                    </div>
                                    <div class="sib-detail">
                                        <span class="sd-label">Gender</span>
                                        <span class="sd-value">{{ $sibling->gender }}</span>
                                    </div>
                                    <div class="sib-detail">
                                        <span class="sd-label">Status</span>
                                        <span class="sd-value"><span class="badge badge-{{ $sibling->status == 'active' ? 'success' : 'danger' }}">{{ ucfirst($sibling->status) }}</span></span>
                                    </div>
                                </div>
                                <div class="sib-card-footer">
                                    <a href="{{ route('school.students.show', $sibling->id) }}" class="sib-btn"><i class="fas fa-external-link-alt mr-1"></i> View Profile</a>
                                </div>
                            </div>
                            @endforeach
                        </div>
                        @else
                        <div class="sib-empty">
                            <i class="fas fa-user-friends"></i>
                            <p>No siblings registered under the same parent/guardian account.</p>
                        </div>
                        @endif
                    </div>

                    {{-- Fees Tab --}}
                    <div class="tab-pane fade" id="fees" role="tabpanel">
                        @php
                            $totalAssigned = $student->studentFees->sum('total_amount');
                            $totalPaid = $student->studentFees->sum('paid_amount');
                            $totalDiscount = $student->studentFees->sum('discount_amount');
                            $totalFine = $student->studentFees->flatMap->items->sum('fine_amount');
                            $totalDue = $student->studentFees->sum('due_amount');
                            // Progress vs NET payable (paid + due), not gross assigned —
                            // concession is not "uncollected" money.
                            $netPayable = $totalPaid + $totalDue;
                            $paidPercent = $netPayable > 0
                                ? round(($totalPaid / $netPayable) * 100)
                                : ($totalAssigned > 0 ? 100 : 0);
                            $currSym = school_currency_symbol(Auth::user()->school);
                        @endphp

                        @if($student->studentFees->count() > 0)
                        {{-- Fee Overview: Donut + Stats --}}
                        <div class="fee-overview-grid">
                            <div class="text-center">
                                <div class="sp-donut" style="background: conic-gradient(#22c55e {{ $paidPercent * 3.6 }}deg, #fee2e2 {{ $paidPercent * 3.6 }}deg);">
                                    <div class="donut-center">
                                        <span class="donut-pct">{{ $paidPercent }}%</span>
                                        <span class="donut-lbl">Collected</span>
                                    </div>
                                </div>
                                <div class="sp-donut-legend mt-2">
                                    <span class="leg-paid">Paid</span>
                                    <span class="leg-due">Due</span>
                                </div>
                            </div>
                            <div>
                                <div class="fee-stat-row">
                                    <div class="fee-stat-pill fsp-total">
                                        <div class="fsp-val">{{ $currSym }}{{ number_format($totalAssigned, 0) }}</div>
                                        <div class="fsp-lbl">Assigned</div>
                                    </div>
                                    <div class="fee-stat-pill fsp-paid">
                                        <div class="fsp-val">{{ $currSym }}{{ number_format($totalPaid, 0) }}</div>
                                        <div class="fsp-lbl">Collected</div>
                                    </div>
                                    <div class="fee-stat-pill fsp-concession">
                                        <div class="fsp-val">{{ $currSym }}{{ number_format($totalDiscount, 0) }}</div>
                                        <div class="fsp-lbl">Concession</div>
                                    </div>
                                    <div class="fee-stat-pill fsp-fine">
                                        <div class="fsp-val">{{ $currSym }}{{ number_format($totalFine, 0) }}</div>
                                        <div class="fsp-lbl">Fine</div>
                                    </div>
                                    <div class="fee-stat-pill fsp-due">
                                        <div class="fsp-val">{{ $currSym }}{{ number_format($totalDue, 0) }}</div>
                                        <div class="fsp-lbl">Balance</div>
                                    </div>
                                </div>
                                <div class="fee-progress-inline">
                                    <div class="fpi-labels">
                                        <span>Payment Progress</span>
                                        <span>{{ $paidPercent }}% Complete</span>
                                    </div>
                                    <div class="progress">
                                        <div class="progress-bar" role="progressbar" style="width: {{ $paidPercent }}%"></div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- Fee Groups Accordion --}}
                        @foreach($student->studentFees as $studentFee)
                            @php
                                $gIdx = $loop->index;
                                $gItems = $studentFee->items;
                                $gPaidCount = $gItems->where('status', 'paid')->count();
                                $gTotal = $gItems->count();
                                $isFullyPaid = ($gPaidCount === $gTotal && $gTotal > 0);
                                $gTotalAmt = $studentFee->total_amount;
                                $gPaidAmt = $studentFee->paid_amount;
                                $gDueAmt = $studentFee->due_amount;
                            @endphp
                            <div class="sp-fee-group {{ $isFullyPaid ? 'fully-paid' : 'has-due' }}">
                                <div class="sp-fee-group-header" data-toggle="collapse" data-target="#spFeeGroup{{ $gIdx }}" aria-expanded="{{ $isFullyPaid ? 'false' : 'true' }}">
                                    <div class="d-flex align-items-center">
                                        <i class="fas fa-chevron-right group-chevron mr-2"></i>
                                        @if($isFullyPaid)
                                            <i class="fas fa-check-circle text-success mr-2"></i>
                                        @else
                                            <i class="fas fa-folder-open text-warning mr-2"></i>
                                        @endif
                                        <span class="group-name">{{ $studentFee->feeGroup->name ?? 'Unknown Fee Group' }}</span>
                                        @if($isFullyPaid)
                                            <span class="badge badge-success ml-2"><i class="fas fa-check mr-1"></i>Fully Paid</span>
                                        @elseif($gPaidCount > 0)
                                            <span class="badge badge-warning ml-2">{{ $gPaidCount }}/{{ $gTotal }} Paid</span>
                                        @else
                                            <span class="badge badge-danger ml-2">{{ $gTotal }} Unpaid</span>
                                        @endif
                                    </div>
                                    <div class="text-right d-none d-md-block">
                                        <small class="text-muted mr-3">Total: <strong>{{ $currSym }}{{ number_format($gTotalAmt, 2) }}</strong></small>
                                        @if($gDueAmt > 0)
                                        <small class="text-danger">Due: <strong>{{ $currSym }}{{ number_format($gDueAmt, 2) }}</strong></small>
                                        @endif
                                    </div>
                                </div>
                                <div class="collapse {{ $isFullyPaid ? '' : 'show' }}" id="spFeeGroup{{ $gIdx }}">
                                    <div class="table-responsive">
                                        <table class="table table-hover table-sm">
                                            <thead>
                                                <tr>
                                                    <th>Fee Type</th>
                                                    <th>Due Date</th>
                                                    <th class="text-right">Amount</th>
                                                    <th class="text-right">Paid</th>
                                                    <th class="text-right">Due</th>
                                                    <th class="text-center">Status</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach($gItems as $item)
                                                <tr>
                                                    <td>{{ $item->feeType->name ?? 'Unknown Fee Type' }}</td>
                                                    <td>{{ \Carbon\Carbon::parse($item->due_date)->format('d M, Y') }}</td>
                                                    <td class="text-right">{{ number_format($item->amount, 2) }}</td>
                                                    <td class="text-right text-success">{{ number_format($item->paid_amount, 2) }}</td>
                                                    <td class="text-right {{ $item->due_amount > 0 ? 'text-danger font-weight-bold' : '' }}">{{ number_format($item->due_amount, 2) }}</td>
                                                    <td class="text-center">
                                                        @if($item->status == 'paid')
                                                            <span class="badge badge-success"><i class="fas fa-check-circle mr-1"></i>Paid</span>
                                                        @elseif($item->status == 'partial')
                                                            <span class="badge badge-warning"><i class="fas fa-clock mr-1"></i>Partial</span>
                                                        @else
                                                            <span class="badge badge-danger"><i class="fas fa-times-circle mr-1"></i>Unpaid</span>
                                                        @endif
                                                    </td>
                                                </tr>
                                                @endforeach
                                            </tbody>
                                            <tfoot>
                                                <tr class="{{ $isFullyPaid ? 'table-success' : 'table-warning' }}">
                                                    <td colspan="2"><strong>Sub-Total ({{ $gTotal }} items)</strong></td>
                                                    <td class="text-right"><strong>{{ number_format($gTotalAmt, 2) }}</strong></td>
                                                    <td class="text-right"><strong class="text-success">{{ number_format($gPaidAmt, 2) }}</strong></td>
                                                    <td class="text-right"><strong class="{{ $gDueAmt > 0 ? 'text-danger' : '' }}">{{ number_format($gDueAmt, 2) }}</strong></td>
                                                    <td></td>
                                                </tr>
                                            </tfoot>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                        @else
                        <div class="empty-state">
                            <i class="fas fa-wallet"></i>
                            <p>No fees have been assigned to this student yet.</p>
                        </div>
                        @endif
                    </div>

                    {{-- Documents Tab --}}
                    <div class="tab-pane fade" id="documents" role="tabpanel">
                        @if($student->documents->isNotEmpty())
                        @php
                            $documentsData = $student->documents->map(function($doc) {
                                return [
                                    'name' => $doc->name,
                                    'url' => \App\Support\Media::url($doc->file_path),
                                    'ext' => pathinfo($doc->file_path, PATHINFO_EXTENSION),
                                ];
                            })->toJson();
                        @endphp
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Document Name</th>
                                    <th class="text-right">Action</th>
                                </tr>
                            </thead>
                            <tbody x-data>
                                @foreach($student->documents as $document)
                                <tr>
                                    <td>{{ $document->name }}</td>
                                    <td class="text-right">
                                        <button type="button" @click="$dispatch('open-document-viewer', { documents: {{ $documentsData }}, index: {{ $loop->index }} })" class="btn btn-sm btn-info">
                                            <i class="fas fa-eye"></i> View
                                        </button>
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                        @else<p>No documents have been uploaded for this student.</p>@endif
                    </div>

                    {{-- Logins Tab --}}
                    @if(Auth::user()->hasRole('school_admin'))
                    <div class="tab-pane fade" id="logins" role="tabpanel">
                        <h4>Portal Login Credentials</h4>
                        <p class="text-muted">These are the auto-generated credentials. Admins can provide these to users and regenerate them if lost.</p>
                        @if($student->user)<div class="callout callout-info">
                            <div class="d-flex justify-content-between align-items-center">
                                <h5 class="mb-0">Student Login</h5>
                                <form action="{{ route('school.students.regenerate-password', $student->user) }}" method="POST" onsubmit="return confirm('Generate a new password for this student? The old one will stop working.');">@csrf<button type="submit" class="btn btn-sm btn-warning"><i class="fas fa-sync-alt"></i> Regenerate Password</button></form>
                            </div>
                            <hr class="mt-2 mb-2">
                            <p class="mb-0"><strong>Username:</strong> {{ $student->user->email }}</p>
                            <p class="text-danger small"><i class="fas fa-info-circle"></i> Password is not stored for security. Click 'Regenerate' above to set a new one.</p>
                        </div>
                        @else<div class="callout callout-secondary">
                            <h5>Student Login</h5>
                            <p>No login account has been created for this student.</p>
                        </div>@endif
                        @if($parentUser)<div class="callout callout-success">
                            <div class="d-flex justify-content-between align-items-center">
                                <h5 class="mb-0">Parent Login</h5>
                                <form action="{{ route('school.students.regenerate-password', $parentUser) }}" method="POST" onsubmit="return confirm('Generate a new password for this parent? The old one will stop working.');">@csrf<button type="submit" class="btn btn-sm btn-warning"><i class="fas fa-sync-alt"></i> Regenerate Password</button></form>
                            </div>
                            <hr class="mt-2 mb-2">
                            <p class="mb-0"><strong>Username:</strong> {{ $parentUser->email }}</p>
                            <p class="text-danger small"><i class="fas fa-info-circle"></i> Password is not stored for security. Click 'Regenerate' above to set a new one.</p>
                        </div>
                        @else<div class="callout callout-secondary">
                            <h5>Parent Login</h5>
                            <p>No parent login account is associated with this student's guardian details.</p>
                        </div>@endif
                    </div>
                    @endif

                    {{-- Exams Tab --}}
                    <div class="tab-pane fade" id="exams" role="tabpanel">
                        @if($reportCardSetups->isEmpty() && $uploadedMarksheets->isEmpty())
                        <div class="sp-exam-empty">
                            <i class="fas fa-file-alt"></i>
                            <p>No published report cards or marksheets are available for this student.</p>
                        </div>
                        @else
                        <div class="sp-exam-section">
                            <div class="sp-section-header">
                                <i class="fas fa-file-alt"></i> Report Cards & Marksheets
                            </div>
                            <table class="table sp-exam-table">
                                <thead>
                                    <tr>
                                        <th>Title</th>
                                        <th>Type</th>
                                        <th class="text-right">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($reportCardSetups as $setup)
                                    <tr>
                                        <td class="exam-title">{{ $setup->name }}</td>
                                        <td><span class="badge badge-primary"><i class="fas fa-cog mr-1"></i>System</span></td>
                                        <td class="text-right">
                                            <form action="{{ route('school.marksheet.generate') }}" method="GET" target="_blank" style="display:inline;">
                                                <input type="hidden" name="report_card_setup_id" value="{{ $setup->id }}">
                                                <input type="hidden" name="student_id" value="{{ $student->id }}">
                                                <button type="submit" class="btn btn-sm btn-success"><i class="fas fa-download mr-1"></i>Generate</button>
                                            </form>
                                        </td>
                                    </tr>
                                    @endforeach
                                    @foreach($uploadedMarksheets as $marksheet)
                                    <tr>
                                        <td class="exam-title">{{ $marksheet->title }} <small class="text-muted">({{ $marksheet->exam->name }})</small></td>
                                        <td><span class="badge badge-info"><i class="fas fa-upload mr-1"></i>Uploaded</span></td>
                                        <td class="text-right"><a href="{{ \App\Support\Media::url($marksheet->file_path) }}" class="btn btn-sm btn-outline-secondary" target="_blank"><i class="fas fa-eye mr-1"></i>View</a></td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        @endif
                    </div>

                    {{-- Attendance Tab --}}
                    <div class="tab-pane fade" id="attendance" role="tabpanel">
                        @php
                            $attPresent = $attendances->where('status', 'Present')->count();
                            $attAbsent = $attendances->where('status', 'Absent')->count();
                            $attLate = $attendances->where('status', 'Late')->count();
                            $attHalf = $attendances->filter(fn($a) => $a->status === 'Half Day')->count();
                            $attTotal = $attendances->count();
                            $attPresentPct = $attTotal > 0 ? round(($attPresent / $attTotal) * 100) : 0;
                        @endphp

                        {{-- Attendance Stats Dashboard --}}
                        <div class="att-stats-row">
                            <div class="text-center">
                                <div class="sp-donut" style="background: conic-gradient(#22c55e {{ $attPresentPct * 3.6 }}deg, #fecaca {{ $attPresentPct * 3.6 }}deg);">
                                    <div class="donut-center">
                                        <span class="donut-pct">{{ $attPresentPct }}%</span>
                                        <span class="donut-lbl">Present</span>
                                    </div>
                                </div>
                                <div class="sp-donut-legend mt-2">
                                    <span class="leg-present">Present</span>
                                    <span class="leg-absent">Absent</span>
                                </div>
                            </div>
                            <div class="att-mini-cards">
                                <div class="att-mc mc-present">
                                    <div class="mc-count">{{ $attPresent }}</div>
                                    <div class="mc-label">Present</div>
                                </div>
                                <div class="att-mc mc-absent">
                                    <div class="mc-count">{{ $attAbsent }}</div>
                                    <div class="mc-label">Absent</div>
                                </div>
                                <div class="att-mc mc-late">
                                    <div class="mc-count">{{ $attLate }}</div>
                                    <div class="mc-label">Late</div>
                                </div>
                                <div class="att-mc mc-half">
                                    <div class="mc-count">{{ $attHalf }}</div>
                                    <div class="mc-label">Half Day</div>
                                </div>
                            </div>
                        </div>

                        {{-- Month Navigation --}}
                        <div class="att-month-nav">
                            <a href="{{ route('school.students.show', ['student' => $student->id, 'month' => $prevMonth->month, 'year' => $prevMonth->year]) }}#attendance" class="att-nav-btn"><i class="fas fa-chevron-left mr-1"></i> {{ $prevMonth->format('M') }}</a>
                            <span class="att-month-title"><i class="far fa-calendar-alt mr-2" style="color:#f37021"></i>{{ $date->format('F Y') }}</span>
                            <a href="{{ route('school.students.show', ['student' => $student->id, 'month' => $nextMonth->month, 'year' => $nextMonth->year]) }}#attendance" class="att-nav-btn">{{ $nextMonth->format('M') }} <i class="fas fa-chevron-right ml-1"></i></a>
                        </div>

                        {{-- Calendar Grid --}}
                        <div class="sp-cal-grid">
                            {{-- Day Headers --}}
                            <div class="sp-cal-cell cal-header">Sun</div>
                            <div class="sp-cal-cell cal-header">Mon</div>
                            <div class="sp-cal-cell cal-header">Tue</div>
                            <div class="sp-cal-cell cal-header">Wed</div>
                            <div class="sp-cal-cell cal-header">Thu</div>
                            <div class="sp-cal-cell cal-header">Fri</div>
                            <div class="sp-cal-cell cal-header">Sat</div>

                            {{-- Empty cells before first day --}}
                            @for ($i = 0; $i < $startOfMonth; $i++)
                                <div class="sp-cal-cell cal-empty"></div>
                            @endfor

                            {{-- Day cells --}}
                            @for ($day = 1; $day <= $daysInMonth; $day++)
                                @php
                                    $attForDay = $attendances->get($day);
                                    $cellClass = 'cal-unmarked';
                                    $statusLabel = '';
                                    if ($attForDay) {
                                        $rawStatus = $attForDay->status;
                                        if ($rawStatus === 'Present') { $cellClass = 'cal-present'; $statusLabel = 'Present'; }
                                        elseif ($rawStatus === 'Absent') { $cellClass = 'cal-absent'; $statusLabel = 'Absent'; }
                                        elseif ($rawStatus === 'Late') { $cellClass = 'cal-late'; $statusLabel = 'Late'; }
                                        elseif ($rawStatus === 'Half Day') { $cellClass = 'cal-half'; $statusLabel = 'Half'; }
                                        else { $cellClass = 'cal-unmarked'; $statusLabel = ''; }
                                    }
                                    $isToday = ($day == now()->day && $date->month == now()->month && $date->year == now()->year);
                                @endphp
                                <div class="sp-cal-cell {{ $cellClass }}{{ $isToday ? ' cal-today' : '' }}">
                                    <span class="cal-day-num">{{ $day }}</span>
                                    @if($attForDay && $statusLabel)
                                        <span class="cal-status-text">{{ $statusLabel }}</span>
                                    @endif
                                </div>
                            @endfor
                        </div>

                        {{-- Legend --}}
                        <div class="att-legend">
                            <span class="leg-item"><span class="leg-dot dot-present"></span> Present</span>
                            <span class="leg-item"><span class="leg-dot dot-absent"></span> Absent</span>
                            <span class="leg-item"><span class="leg-dot dot-late"></span> Late</span>
                            <span class="leg-item"><span class="leg-dot dot-half"></span> Half Day</span>
                            <span class="leg-item"><span class="leg-dot dot-unmarked"></span> No Record</span>
                        </div>
                    </div>




                {{-- Behavior Tab --}}
                <div class="tab-pane fade" id="behavior" role="tabpanel">
                    @php
                        $behScoreClass = $behaviorScore > 0 ? 'score-pos' : ($behaviorScore < 0 ? 'score-neg' : 'score-zero');
                    @endphp
                    {{-- Score Overview --}}
                    <div class="beh-overview">
                        <div class="beh-score-ring">
                            <div class="beh-score-display {{ $behScoreClass }}">
                                <div class="bsd-inner">
                                    <span class="bsd-num">{{ $behaviorScore >= 0 ? '+' : '' }}{{ $behaviorScore }}</span>
                                    <span class="bsd-lbl">Score</span>
                                </div>
                            </div>
                        </div>
                        <div class="beh-stat-cards">
                            <div class="beh-sc bsc-positive">
                                <div class="bsc-icon"><i class="fas fa-thumbs-up"></i></div>
                                <div>
                                    <div class="bsc-count">{{ $positiveCount }}</div>
                                    <div class="bsc-label">Positive</div>
                                </div>
                            </div>
                            <div class="beh-sc bsc-negative">
                                <div class="bsc-icon"><i class="fas fa-thumbs-down"></i></div>
                                <div>
                                    <div class="bsc-count">{{ $negativeCount }}</div>
                                    <div class="bsc-label">Negative</div>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Incident Log --}}
                    <div class="beh-log-section">
                        <div class="sp-section-header">
                            <i class="fas fa-clipboard-list"></i> Incident Log — Current Session
                        </div>
                        @if($behaviorRecords->count() > 0)
                        <ul class="beh-timeline">
                            @foreach($behaviorRecords as $record)
                            <li>
                                <span class="bt-dot {{ $record->type == 'positive' ? 'dot-pos' : 'dot-neg' }}"></span>
                                <div class="bt-body">
                                    <span class="bt-title">{{ $record->title }}</span>
                                    <div class="bt-meta">
                                        {{ $record->record_date->format('d M, Y') }} · {{ $record->staff->user->name }}
                                        · <span class="badge badge-{{ $record->type == 'positive' ? 'success' : 'danger' }}" style="font-size:0.62rem">{{ ucfirst($record->type) }}</span>
                                    </div>
                                </div>
                            </li>
                            @endforeach
                        </ul>
                        @else
                        <div class="beh-empty"><i class="far fa-smile"></i> No behavior incidents recorded this session.</div>
                        @endif
                    </div>
                </div>

                {{-- Transport & Hostel Tab --}}
                <div class="tab-pane fade" id="transport_hostel" role="tabpanel">
                    <div class="th-grid">
                        {{-- Transport Card --}}
                        <div class="th-card">
                            <div class="th-card-header th-transport"><i class="fas fa-bus"></i> Transport Details</div>
                            <div class="th-card-body">
                                @if($student->transportAssignment)
                                <div class="th-info-row">
                                    <span class="thr-label"><i class="fas fa-route"></i> Route</span>
                                    <span class="thr-value">{{ $student->transportAssignment->route->name ?? 'N/A' }}</span>
                                </div>
                                <div class="th-info-row">
                                    <span class="thr-label"><i class="fas fa-map-pin"></i> Stop</span>
                                    <span class="thr-value">{{ $student->transportAssignment->stop->name ?? 'N/A' }}</span>
                                </div>
                                <div class="th-info-row">
                                    <span class="thr-label"><i class="fas fa-truck"></i> Vehicle</span>
                                    <span class="thr-value">{{ $student->transportAssignment->route->vehicle->vehicle_number ?? 'N/A' }}</span>
                                </div>
                                <div class="th-info-row">
                                    <span class="thr-label"><i class="fas fa-user"></i> Driver</span>
                                    <span class="thr-value">{{ $student->transportAssignment->route->vehicle->driver_name ?? 'N/A' }}</span>
                                </div>
                                <div class="th-info-row">
                                    <span class="thr-label"><i class="fas fa-rupee-sign"></i> Fare</span>
                                    <span class="thr-value">{{ isset($student->transportAssignment->route->fare) ? number_format($student->transportAssignment->route->fare, 2) : 'N/A' }}</span>
                                </div>
                                @else
                                <div class="th-empty"><i class="fas fa-bus"></i> No transport assigned.</div>
                                @endif
                            </div>
                        </div>

                        {{-- Hostel Card --}}
                        <div class="th-card">
                            <div class="th-card-header th-hostel"><i class="fas fa-bed"></i> Hostel Details</div>
                            <div class="th-card-body">
                                @if($student->hostelAllocation)
                                <div class="th-info-row">
                                    <span class="thr-label"><i class="fas fa-building"></i> Hostel</span>
                                    <span class="thr-value">{{ $student->hostelAllocation->hostelRoom->hostel->name ?? 'N/A' }}</span>
                                </div>
                                <div class="th-info-row">
                                    <span class="thr-label"><i class="fas fa-door-open"></i> Room No</span>
                                    <span class="thr-value">{{ $student->hostelAllocation->hostelRoom->room_number ?? 'N/A' }}</span>
                                </div>
                                <div class="th-info-row">
                                    <span class="thr-label"><i class="fas fa-th-large"></i> Type</span>
                                    <span class="thr-value">{{ $student->hostelAllocation->hostelRoom->roomType->name ?? 'N/A' }}</span>
                                </div>
                                <div class="th-info-row">
                                    <span class="thr-label"><i class="fas fa-rupee-sign"></i> Cost/Bed</span>
                                    <span class="thr-value">{{ number_format($student->hostelAllocation->hostelRoom->cost_per_bed ?? 0, 2) }}</span>
                                </div>
                                @else
                                <div class="th-empty"><i class="fas fa-bed"></i> No hostel room allocated.</div>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>





            </div>
        </div>
</div>
</div>
</div>
</div>{{-- /.sp-page --}}

<x-document-viewer />

@stop

@push('js')
<script>
    $(document).ready(function() {
        // --- Credential Send (single-button AJAX) ---
        $('.send-creds-btn').on('click', function() {
            var btn = $(this);
            var url = btn.data('url');
            var type = btn.data('type');
            var originalHtml = btn.html();

            if (!confirm('This will reset the ' + type + ' password and send it via all configured channels. Continue?')) {
                return;
            }

            btn.html('<i class="fas fa-spinner fa-spin mr-2"></i> Sending...').attr('disabled', true);

            $.ajax({
                url: url,
                type: 'POST',
                data: {
                    _token: '{{ csrf_token() }}',
                    type: type,
                    channel: 'all'
                },
                success: function(response) {
                    if (response.success) {
                        // Reload to show flashed credentials in the alert banner
                        window.location.reload();
                        return;
                    }
                    alert(response.error || 'Failed to send credentials.');
                },
                error: function(xhr) {
                    var errorMsg = (xhr.responseJSON && xhr.responseJSON.error) ? xhr.responseJSON.error : 'An error occurred while sending credentials.';
                    alert(errorMsg);
                },
                complete: function() {
                    btn.html(originalHtml).attr('disabled', false);
                }
            });
        });

        // --- Fee Group Accordion: Chevron Sync ---
        $('.sp-fee-group-header').each(function() {
            var $header = $(this);
            var target = $header.data('target');
            $(target).on('show.bs.collapse', function() {
                $header.attr('aria-expanded', 'true');
            }).on('hide.bs.collapse', function() {
                $header.attr('aria-expanded', 'false');
            });
        });

        // --- Tab Hash Persistence ---
        var hash = window.location.hash;
        if (hash) {
            $('#student-tabs a[href="' + hash + '"]').tab('show');
        }
        $('#student-tabs a').on('shown.bs.tab', function(e) {
            history.replaceState(null, null, e.target.hash);
        });
    });
</script>
@endpush