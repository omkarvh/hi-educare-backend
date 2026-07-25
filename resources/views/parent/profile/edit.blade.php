@extends('adminlte::page')

@section('title', 'My Profile')

@section('content_header')
<div class="d-flex flex-wrap justify-content-between align-items-center tpl-page-head">
    <h1 class="m-0">My Profile</h1>
</div>
@stop

@section('css')
<style>
    /* ── Parent profile (pp-*) — built on the tpl design language ── */
    .pp-hero {
        display: flex;
        align-items: center;
        gap: 18px;
        padding: 18px 16px;
        border-bottom: 1px solid var(--tpl-border-strong);
        background: var(--tpl-bg-soft);
    }
    .pp-avatar {
        width: 92px;
        height: 92px;
        border-radius: 50%;
        object-fit: cover;
        flex-shrink: 0;
        border: 3px solid #fff;
        box-shadow: 0 0 0 2px var(--tpl-primary-border), var(--tpl-card-shadow);
    }
    .pp-hero-name {
        font-size: 1.15rem;
        font-weight: 700;
        color: var(--tpl-text);
        margin: 0 0 2px;
    }
    .pp-hero-sub {
        font-size: 13px;
        color: var(--tpl-text-3);
        margin: 0 0 8px;
    }

    /* Section blocks */
    /* Sections are the main structure of this page — the split must read
       clearly, so use the strong border, not the pale hairline. */
    .pp-section + .pp-section { border-top: 1px solid var(--tpl-border-strong); }
    .pp-section { padding: 16px; }
    .pp-sec-head {
        display: flex;
        align-items: center;
        gap: 9px;
        font-size: 12px;
        font-weight: 700;
        letter-spacing: .5px;
        text-transform: uppercase;
        color: var(--tpl-text-2);
        margin-bottom: 14px;
    }

    /* Key/value grid */
    .pp-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
        gap: 12px 22px;
    }
    .pp-item { min-width: 0; }
    .pp-k {
        display: block;
        font-size: 11px;
        font-weight: 600;
        letter-spacing: .4px;
        text-transform: uppercase;
        color: var(--tpl-text-muted);
        margin-bottom: 2px;
    }
    .pp-v {
        display: block;
        font-size: 13.5px;
        color: var(--tpl-text);
        word-break: break-word;
    }
    .pp-v.is-empty { color: var(--tpl-text-muted); }
    .pp-item.is-wide { grid-column: 1 / -1; }

    .pp-photo {
        width: 84px;
        height: 84px;
        object-fit: cover;
        border-radius: var(--tpl-radius-sm);
        border: 1px solid var(--tpl-border);
    }

    .pp-login-line { font-size: 13.5px; color: var(--tpl-text-2); margin: 0; }
    .pp-login-line + .pp-login-line { margin-top: 10px; padding-top: 10px; border-top: 1px solid var(--tpl-line); }
    .pp-login-line strong { color: var(--tpl-text); }

    @media (max-width: 575.98px) {
        .pp-hero { flex-direction: column; text-align: center; }
    }
</style>
@stop

@php
    /** Small helper so empty values render consistently. */
    $val = fn ($v) => filled($v) ? e($v) : '<span class="pp-v is-empty">N/A</span>';
@endphp

@section('content')
<div class="row">

    {{-- ───────── Left: account management ───────── --}}
    <div class="col-lg-4">

        @if(session('success'))
        <div class="tpl-banner is-success mb-3">
            <i class="fas fa-check-circle"></i> {{ session('success') }}
        </div>
        @endif

        @if($errors->any())
        <div class="tpl-banner is-danger mb-3">
            <i class="fas fa-exclamation-triangle"></i>
            <strong>Please fix the following:</strong>
            <ul class="mb-0 mt-1 pl-3">
                @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
        @endif

        {{-- Login information --}}
        <div class="tpl-card no-hover mb-3">
            <div class="tpl-card-head">
                <div class="tpl-card-title"><i class="fas fa-user-circle"></i> Login Information</div>
            </div>
            <div class="tpl-card-body">
                <p class="pp-login-line">
                    <span class="pp-k">Login Username</span>
                    <strong>{{ $user->email }}</strong>
                </p>
                <p class="pp-login-line">
                    You are signed in as a <strong>{{ ucfirst($user->user_type) }}</strong> and viewing the profile for
                    <strong>{{ $student->full_name }}</strong>.
                </p>
            </div>
        </div>

        {{-- Change password --}}
        <div class="tpl-card no-hover tpl-form">
            <div class="tpl-card-head">
                <div class="tpl-card-title"><i class="fas fa-key"></i> Change Login Password</div>
            </div>
            <form action="{{ route('parent.profile.update-password') }}" method="POST">
                @csrf
                <div class="tpl-card-body">
                    <div class="form-group">
                        <label for="current_password">Current Password</label>
                        <input type="password" name="current_password" id="current_password" class="form-control" placeholder="Enter your current password" required>
                    </div>

                    <div class="form-group">
                        <label for="password">New Password</label>
                        <input type="password" name="password" id="password" class="form-control" placeholder="Enter a new password" required>
                        <small class="form-text text-muted">Must be at least 8 characters long, with numbers and mixed-case letters.</small>
                    </div>

                    <div class="form-group mb-0">
                        <label for="password_confirmation">Confirm New Password</label>
                        <input type="password" name="password_confirmation" id="password_confirmation" class="form-control" placeholder="Confirm the new password" required>
                    </div>
                </div>
                <div class="tpl-card-foot">
                    <button type="submit" class="tpl-btn-primary"><i class="fas fa-save mr-1"></i> Update Password</button>
                </div>
            </form>
        </div>
    </div>

    {{-- ───────── Right: student details ───────── --}}
    <div class="col-lg-8">
        <div class="tpl-card no-hover">
            <div class="tpl-card-head">
                <div class="tpl-card-title"><i class="fas fa-user-graduate"></i> Student Details</div>
            </div>

            {{-- Hero --}}
            <div class="pp-hero">
                <img class="pp-avatar"
                     src="{{ $student->photo ? \App\Support\Media::url($student->photo) : 'https://placehold.co/128x128/EBF2FA/7F92B4?text=' . substr($student->first_name, 0, 1) }}"
                     alt="Student profile picture">
                <div style="min-width:0">
                    <p class="pp-hero-name">{{ $student->full_name }}</p>
                    <p class="pp-hero-sub">
                        {{ $student->currentSession?->schoolClass?->name ?? 'N/A' }}
                        ({{ $student->currentSession?->section?->name ?? 'N/A' }})
                    </p>
                    <div class="tpl-card-chips">
                        <span class="tpl-chip {{ $student->status == 'active' ? 'is-green' : 'is-red' }}">{{ ucfirst($student->status) }}</span>
                        <span class="tpl-chip is-indigo">{{ $student->admission_no }}</span>
                        @if($student->roll_no)
                        <span class="tpl-chip is-muted">Roll {{ $student->roll_no }}</span>
                        @endif
                    </div>
                </div>
            </div>

            {{-- Academic & personal --}}
            <div class="pp-section">
                <div class="pp-sec-head"><span class="tpl-ico is-blue"><i class="fas fa-graduation-cap"></i></span> Academic &amp; Personal Details</div>
                <div class="pp-grid">
                    <div class="pp-item"><span class="pp-k">Admission No</span><span class="pp-v">{!! $val($student->admission_no) !!}</span></div>
                    <div class="pp-item"><span class="pp-k">Roll Number</span><span class="pp-v">{!! $val($student->roll_no) !!}</span></div>
                    <div class="pp-item"><span class="pp-k">Admission Date</span><span class="pp-v">{!! $val($student->admission_date?->format('d F, Y')) !!}</span></div>
                    <div class="pp-item"><span class="pp-k">Gender</span><span class="pp-v">{!! $val($student->gender) !!}</span></div>
                    <div class="pp-item"><span class="pp-k">Date of Birth</span><span class="pp-v">{!! $val($student->date_of_birth ? \Carbon\Carbon::parse($student->date_of_birth)->format('d F, Y') : null) !!}</span></div>
                    <div class="pp-item"><span class="pp-k">Place of Birth</span><span class="pp-v">{!! $val($student->place_of_birth) !!}</span></div>
                    <div class="pp-item"><span class="pp-k">Nationality</span><span class="pp-v">{!! $val($student->nationality) !!}</span></div>
                    <div class="pp-item"><span class="pp-k">Biometric ID</span><span class="pp-v">{!! $val($student->biometric_id) !!}</span></div>
                    <div class="pp-item"><span class="pp-k">PEN Number</span><span class="pp-v">{!! $val($student->pen_number) !!}</span></div>
                    <div class="pp-item"><span class="pp-k">House</span><span class="pp-v">{!! $val($student->studentHouse->name ?? null) !!}</span></div>
                    <div class="pp-item"><span class="pp-k">Category</span><span class="pp-v">{!! $val($student->category->name ?? null) !!}</span></div>
                    <div class="pp-item"><span class="pp-k">Blood Group</span><span class="pp-v">{!! $val($student->blood_group) !!}</span></div>
                    <div class="pp-item">
                        <span class="pp-k">Religion &amp; Caste</span>
                        <span class="pp-v">
                            {{ $student->religion ?? 'N/A' }}@if($student->caste) (Caste: {{ $student->caste }})@endif @if($student->sub_caste) (Sub-Caste: {{ $student->sub_caste }})@endif
                        </span>
                    </div>
                    <div class="pp-item"><span class="pp-k">Mother Tongue</span><span class="pp-v">{!! $val($student->mother_tongue) !!}</span></div>
                    <div class="pp-item"><span class="pp-k">National ID</span><span class="pp-v">{!! $val($student->national_id_number) !!}</span></div>
                    <div class="pp-item">
                        <span class="pp-k">BPL Status</span>
                        <span class="pp-v"><span class="tpl-chip {{ $student->is_bpl ? 'is-red' : 'is-muted' }}">{{ $student->is_bpl ? 'Yes' : 'No' }}</span></span>
                    </div>
                    <div class="pp-item">
                        <span class="pp-k">RTE Status</span>
                        <span class="pp-v"><span class="tpl-chip {{ $student->is_rte ? 'is-green' : 'is-muted' }}">{{ $student->is_rte ? 'Yes' : 'No' }}</span></span>
                    </div>
                </div>
            </div>

            {{-- Contact --}}
            <div class="pp-section">
                <div class="pp-sec-head"><span class="tpl-ico is-violet"><i class="fas fa-address-book"></i></span> Contact Details</div>
                <div class="pp-grid">
                    <div class="pp-item"><span class="pp-k">Student Mobile Number</span><span class="pp-v">{!! $val($student->student_phone) !!}</span></div>
                    <div class="pp-item"><span class="pp-k">Student Email</span><span class="pp-v">{!! $val($student->student_email) !!}</span></div>
                    <div class="pp-item"><span class="pp-k">Parent Email</span><span class="pp-v">{!! $val($student->parent_email) !!}</span></div>
                </div>
            </div>

            {{-- Father --}}
            <div class="pp-section">
                <div class="pp-sec-head"><span class="tpl-ico is-blue"><i class="fas fa-user-tie"></i></span> Father's Information</div>
                <div class="pp-grid">
                    <div class="pp-item">
                        <span class="pp-k">Photo</span>
                        <span class="pp-v">
                            <img class="pp-photo"
                                 src="{{ $student->father_photo ? \App\Support\Media::url($student->father_photo) : 'https://ui-avatars.com/api/?name=' . urlencode($student->father_name ?? 'Father') . '&background=E1F5FE&color=0288D1&size=100&bold=true&format=svg' }}"
                                 alt="Father's photo">
                        </span>
                    </div>
                    <div class="pp-item"><span class="pp-k">Name</span><span class="pp-v">{!! $val(trim(($student->father_name ?? '') . ' ' . ($student->father_middle_name ?? '') . ' ' . ($student->last_name ?? ''))) !!}</span></div>
                    <div class="pp-item"><span class="pp-k">Mobile Number</span><span class="pp-v">{!! $val($student->father_phone) !!}</span></div>
                    <div class="pp-item"><span class="pp-k">Occupation</span><span class="pp-v">{!! $val($student->father_occupation) !!}</span></div>
                    <div class="pp-item"><span class="pp-k">Qualification</span><span class="pp-v">{!! $val($student->father_qualification) !!}</span></div>
                    <div class="pp-item"><span class="pp-k">Annual Income</span><span class="pp-v">{!! $val($student->father_annual_income ? $student->school->currency_symbol . ' ' . number_format($student->father_annual_income, 2) : null) !!}</span></div>
                    <div class="pp-item"><span class="pp-k">Aadhaar</span><span class="pp-v">{!! $val($student->father_aadhaar) !!}</span></div>
                </div>
            </div>

            {{-- Mother --}}
            <div class="pp-section">
                <div class="pp-sec-head"><span class="tpl-ico is-red"><i class="fas fa-female"></i></span> Mother's Information</div>
                <div class="pp-grid">
                    <div class="pp-item">
                        <span class="pp-k">Photo</span>
                        <span class="pp-v">
                            <img class="pp-photo"
                                 src="{{ $student->mother_photo ? \App\Support\Media::url($student->mother_photo) : 'https://ui-avatars.com/api/?name=' . urlencode($student->mother_name ?? 'Mother') . '&background=FCE4EC&color=C2185B&size=100&bold=true&format=svg' }}"
                                 alt="Mother's photo">
                        </span>
                    </div>
                    <div class="pp-item"><span class="pp-k">Name</span><span class="pp-v">{!! $val(trim(($student->mother_name ?? '') . ' ' . ($student->mother_middle_name ?? '') . ' ' . ($student->last_name ?? ''))) !!}</span></div>
                    <div class="pp-item"><span class="pp-k">Mobile Number</span><span class="pp-v">{!! $val($student->mother_phone) !!}</span></div>
                    <div class="pp-item"><span class="pp-k">Occupation</span><span class="pp-v">{!! $val($student->mother_occupation) !!}</span></div>
                    <div class="pp-item"><span class="pp-k">Qualification</span><span class="pp-v">{!! $val($student->mother_qualification) !!}</span></div>
                    <div class="pp-item"><span class="pp-k">Aadhaar</span><span class="pp-v">{!! $val($student->mother_aadhaar) !!}</span></div>
                </div>
            </div>

            {{-- Guardian --}}
            <div class="pp-section">
                <div class="pp-sec-head"><span class="tpl-ico is-amber"><i class="fas fa-user-shield"></i></span> Guardian Information</div>
                <div class="pp-grid">
                    <div class="pp-item"><span class="pp-k">Name</span><span class="pp-v">{!! $val($student->guardian_name ? $student->guardian_name . ($student->guardian_relation ? ' (' . $student->guardian_relation . ')' : '') : null) !!}</span></div>
                    <div class="pp-item"><span class="pp-k">Mobile Number</span><span class="pp-v">{!! $val($student->guardian_phone) !!}</span></div>
                    <div class="pp-item"><span class="pp-k">Email</span><span class="pp-v">{!! $val($student->guardian_email) !!}</span></div>
                    <div class="pp-item"><span class="pp-k">Occupation</span><span class="pp-v">{!! $val($student->guardian_occupation) !!}</span></div>
                    <div class="pp-item is-wide"><span class="pp-k">Address</span><span class="pp-v">{!! $val($student->guardian_address) !!}</span></div>
                </div>
            </div>

            {{-- Address & emergency --}}
            <div class="pp-section">
                <div class="pp-sec-head"><span class="tpl-ico is-green"><i class="fas fa-map-marker-alt"></i></span> Address &amp; Emergency</div>
                <div class="pp-grid">
                    <div class="pp-item"><span class="pp-k">Emergency Contact</span><span class="pp-v">{!! $val($student->emergency_contact_name ? $student->emergency_contact_name . ' (' . ($student->emergency_contact_phone ?? 'N/A') . ')' : null) !!}</span></div>
                    <div class="pp-item is-wide"><span class="pp-k">Current Address</span><span class="pp-v">{!! $val($student->current_address) !!}</span></div>
                    <div class="pp-item is-wide"><span class="pp-k">Permanent Address</span><span class="pp-v">{!! $val($student->permanent_address) !!}</span></div>
                </div>
            </div>

            {{-- Health --}}
            <div class="pp-section">
                <div class="pp-sec-head"><span class="tpl-ico is-red"><i class="fas fa-heartbeat"></i></span> Health &amp; Medical Details</div>
                <div class="pp-grid">
                    <div class="pp-item"><span class="pp-k">Height</span><span class="pp-v">{!! $val($student->height ? $student->height . ' cm' : null) !!}</span></div>
                    <div class="pp-item"><span class="pp-k">Weight</span><span class="pp-v">{!! $val($student->weight ? $student->weight . ' kg' : null) !!}</span></div>
                    <div class="pp-item is-wide"><span class="pp-k">Medical History</span><span class="pp-v">{{ $student->medical_history ?? 'None' }}</span></div>
                </div>
            </div>

            {{-- Bank --}}
            <div class="pp-section">
                <div class="pp-sec-head"><span class="tpl-ico is-gray"><i class="fas fa-university"></i></span> Bank Details</div>
                <div class="pp-grid">
                    <div class="pp-item"><span class="pp-k">Bank Name</span><span class="pp-v">{!! $val($student->bank_name) !!}</span></div>
                    <div class="pp-item"><span class="pp-k">Account No</span><span class="pp-v">{!! $val($student->bank_account_no) !!}</span></div>
                    <div class="pp-item"><span class="pp-k">IFSC Code</span><span class="pp-v">{!! $val($student->ifsc_code) !!}</span></div>
                </div>
            </div>

            {{-- Previous school --}}
            <div class="pp-section">
                <div class="pp-sec-head"><span class="tpl-ico is-gray"><i class="fas fa-school"></i></span> Previous School Details</div>
                <div class="pp-grid">
                    <div class="pp-item is-wide"><span class="pp-k">Details</span><span class="pp-v">{!! $val($student->previous_school_details) !!}</span></div>
                </div>
            </div>
        </div>
    </div>
</div>
@stop
