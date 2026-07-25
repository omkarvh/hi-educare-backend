<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $student->full_name }} - Profile</title>
    <link rel="stylesheet" href="{{ asset('vendor/adminlte/dist/css/adminlte.min.css') }}">
    <style>
        @media print {
            .no-print {
                display: none !important;
            }

            .card {
                border: none !important;
                box-shadow: none !important;
            }

            body {
                background: white;
            }
        }

        body {
            background: #f4f6f9;
            padding: 20px;
        }

        .profile-user-img {
            width: 100px;
            height: 100px;
            object-fit: cover;
            border: 3px solid #adb5bd;
        }

        .table-borderless td,
        .table-borderless th {
            border: none;
            padding: 5px 0;
        }

        h4,
        h5 {
            border-bottom: 2px solid #eee;
            padding-bottom: 5px;
            margin-bottom: 15px;
            margin-top: 20px;
        }
    </style>
</head>

<body>

    <div class="container">
        <div class="row no-print mb-3">
            <div class="col-12 text-right">
                <button onclick="window.print()" class="btn btn-primary"><i class="fas fa-print"></i> Print</button>
                <button onclick="window.close()" class="btn btn-secondary">Close</button>
            </div>
        </div>

        <div class="card">
            <div class="card-body">
                {{-- Header Section --}}
                @php
                    $primaryColor = \App\Models\Setting::where('key', 'front_primary_color')->value('value') ?: '#00a8ff';
                @endphp
                <div class="row mb-4 align-items-center" style="border-bottom: 2px solid #eee; padding-bottom: 20px;">
                    <div class="col-sm-2 text-center">
                        <img class="profile-user-img img-fluid img-circle"
                            src="{{ $student->photo ? \App\Support\Media::url($student->photo) : 'https://placehold.co/128x128/EBF2FA/7F92B4?text=' . substr($student->first_name, 0, 1) }}"
                            alt="Student Photo" style="border: 3px solid {{ $primaryColor }}; padding: 2px;">
                    </div>
                    <div class="col-sm-7">
                        <h2 class="mb-1" style="font-weight: 700;">{{ $student->full_name }}</h2>
                        <h5 class="text-primary mb-2" style="font-size: 1.1rem;">
                            {{ $student->currentSession->schoolClass->name ?? 'N/A' }}
                            ({{ $student->currentSession->section->name ?? 'N/A' }})
                        </h5>
                        <p class="mb-0 text-muted"><strong>Admission No:</strong> {{ $student->admission_no }} | <strong>Roll No:</strong> {{ $student->roll_no }}</p>
                    </div>
                    <div class="col-sm-3 text-right">
                        @if(auth()->user()->school->logo)
                        <img src="{{ \App\Support\Media::url(auth()->user()->school->logo) }}" alt="Logo" style="max-width: 100%; max-height: 90px; object-fit: contain;">
                        @endif
                    </div>
                </div>

                {{-- Personal & Academic Information --}}
                <table class="table table-bordered table-sm mb-4">
                    <tr class="bg-light">
                        <th colspan="4" class="text-uppercase small font-weight-bold">Personal & Academic Information</th>
                    </tr>
                    <tr>
                        <th width="20%">Admission Date</th>
                        <td width="30%">{{ $student->admission_date ? $student->admission_date->format('d M, Y') : 'N/A' }}</td>
                        <th width="20%">Date of Birth</th>
                        <td width="30%">{{ \Carbon\Carbon::parse($student->date_of_birth)->format('d M, Y') }}</td>
                    </tr>
                    <tr>
                        <th>Gender</th>
                        <td>{{ $student->gender }}</td>
                        <th>Blood Group</th>
                        <td>{{ $student->blood_group ?? 'N/A' }}</td>
                    </tr>
                    <tr>
                        <th>Religion</th>
                        <td>{{ $student->religion ?? 'N/A' }}</td>
                        <th>Category</th>
                        <td>{{ $student->category->name ?? 'N/A' }}</td>
                    </tr>
                    <tr>
                        <th>Caste</th>
                        <td>{{ $student->caste ?? 'N/A' }}</td>
                        <th>Sub-Caste</th>
                        <td>{{ $student->sub_caste ?? 'N/A' }}</td>
                    </tr>
                    <tr>
                        <th>Mother Tongue</th>
                        <td>{{ $student->mother_tongue ?? 'N/A' }}</td>
                        <th>Place of Birth</th>
                        <td>{{ $student->place_of_birth ?? 'N/A' }}</td>
                    </tr>
                    <tr>
                        <th>Nationality</th>
                        <td>{{ $student->nationality ?? 'N/A' }}</td>
                        <th>PEN / SSSM ID</th>
                        <td>{{ $student->pen_number ?? 'N/A' }}</td>
                    </tr>
                    <tr>
                        <th>National ID</th>
                        <td>{{ $student->national_id_number ?? 'N/A' }}</td>
                        <th>Biometric ID</th>
                        <td>{{ $student->biometric_id ?? 'N/A' }}</td>
                    </tr>
                    <tr>
                        <th>Student House</th>
                        <td>{{ $student->studentHouse->name ?? 'N/A' }}</td>
                        <th>Profile Status</th>
                        <td><span class="text-{{ $student->status == 'active' ? 'success' : 'danger' }} font-weight-bold">{{ strtoupper($student->status) }}</span></td>
                    </tr>
                    <tr>
                        <th>Quotas</th>
                        <td colspan="3">
                            @if($student->is_bpl) <strong>BPL</strong> @endif
                            @if($student->is_rte) <strong>RTE</strong> @endif
                            @if(!$student->is_bpl && !$student->is_rte) N/A @endif
                        </td>
                    </tr>
                </table>

                {{-- Contact & Emergency Information --}}
                <table class="table table-bordered table-sm mb-4">
                    <tr class="bg-light">
                        <th colspan="4" class="text-uppercase small font-weight-bold">Contact & Emergency Details</th>
                    </tr>
                    <tr>
                        <th width="20%">Student Phone</th>
                        <td width="30%">{{ $student->student_phone ?? 'N/A' }}</td>
                        <th width="20%">Student Email</th>
                        <td width="30%">{{ $student->student_email ?? 'N/A' }}</td>
                    </tr>
                    <tr>
                        <th>Current Address</th>
                        <td>{{ $student->current_address ?? 'N/A' }}</td>
                        <th>Permanent Address</th>
                        <td>{{ $student->permanent_address ?? 'N/A' }}</td>
                    </tr>
                    <tr>
                        <th>Emergency Contact</th>
                        <td colspan="3"><strong>{{ $student->emergency_contact_name ?? 'N/A' }}</strong> ({{ $student->emergency_contact_phone ?? 'N/A' }})</td>
                    </tr>
                </table>

                {{-- Parent & Guardian Information --}}
                <table class="table table-bordered table-sm mb-4">
                    <tr class="bg-light">
                        <th colspan="4" class="text-uppercase small font-weight-bold">Parent & Guardian Information</th>
                    </tr>
                    <tr>
                        <th width="20%">Father's Name</th>
                        <td width="30%">{{ implode(' ', array_filter([$student->father_name, $student->father_middle_name])) }}</td>
                        <th width="20%">Father's Phone</th>
                        <td width="30%">{{ $student->father_phone }}</td>
                    </tr>
                    <tr>
                        <th>Father Occupation</th>
                        <td>{{ $student->father_occupation ?? 'N/A' }}</td>
                        <th>Father Qualification</th>
                        <td>{{ $student->father_qualification ?? 'N/A' }}</td>
                    </tr>
                    <tr>
                        <th>Father Aadhaar</th>
                        <td>{{ $student->father_aadhaar ?? 'N/A' }}</td>
                        <th>Annual Income</th>
                        <td>{{ $student->father_annual_income ?? 'N/A' }}</td>
                    </tr>
                    <tr>
                        <th>Mother's Name</th>
                        <td>{{ implode(' ', array_filter([$student->mother_name, $student->mother_middle_name])) ?: 'N/A' }}</td>
                        <th>Mother's Phone</th>
                        <td>{{ $student->mother_phone ?? 'N/A' }}</td>
                    </tr>
                    <tr>
                        <th>Mother Occupation</th>
                        <td>{{ $student->mother_occupation ?? 'N/A' }}</td>
                        <th>Mother Qualification</th>
                        <td>{{ $student->mother_qualification ?? 'N/A' }}</td>
                    </tr>
                    <tr>
                        <th>Mother Aadhaar</th>
                        <td>{{ $student->mother_aadhaar ?? 'N/A' }}</td>
                        <th>Guardian</th>
                        <td>{{ $student->guardian_name }} ({{ $student->guardian_relation }})</td>
                    </tr>
                    <tr>
                        <th>Guardian Email</th>
                        <td colspan="3">{{ $student->guardian_email ?? 'N/A' }}</td>
                    </tr>
                </table>

                <div class="row">
                    <div class="col-md-6">
                        {{-- Health Information --}}
                        <table class="table table-bordered table-sm mb-4">
                            <tr class="bg-light">
                                <th colspan="2" class="text-uppercase small font-weight-bold">Health & Medical</th>
                            </tr>
                            <tr>
                                <th width="40%">Height</th>
                                <td>{{ $student->height ? $student->height . ' cm' : 'N/A' }}</td>
                            </tr>
                            <tr>
                                <th>Weight</th>
                                <td>{{ $student->weight ? $student->weight . ' kg' : 'N/A' }}</td>
                            </tr>
                            <tr>
                                <th>Medical History</th>
                                <td>{{ $student->medical_history ?? 'None' }}</td>
                            </tr>
                        </table>
                    </div>
                    <div class="col-md-6">
                        {{-- Bank Information --}}
                        <table class="table table-bordered table-sm mb-4">
                            <tr class="bg-light">
                                <th colspan="2" class="text-uppercase small font-weight-bold">Bank Details</th>
                            </tr>
                            <tr>
                                <th width="40%">Bank Name</th>
                                <td>{{ $student->bank_name ?? 'N/A' }}</td>
                            </tr>
                            <tr>
                                <th>Account Number</th>
                                <td>{{ $student->bank_account_no ?? 'N/A' }}</td>
                            </tr>
                            <tr>
                                <th>IFSC Code</th>
                                <td>{{ $student->ifsc_code ?? 'N/A' }}</td>
                            </tr>
                        </table>
                    </div>
                </div>

                {{-- Academic Extras: Transport, Hostel, Previous School --}}
                <table class="table table-bordered table-sm mb-4">
                    <tr class="bg-light">
                        <th colspan="4" class="text-uppercase small font-weight-bold">School Services & History</th>
                    </tr>
                    <tr>
                        <th width="20%">Transport</th>
                        <td width="30%">
                            @if($student->transportAssignment)
                            Route: {{ $student->transportAssignment->route->name ?? 'N/A' }}<br>
                            Vehicle: {{ $student->transportAssignment->route->vehicle->vehicle_number ?? 'N/A' }}
                            @else
                            Not Assigned
                            @endif
                        </td>
                        <th width="20%">Hostel</th>
                        <td width="30%">
                            @if($student->hostelAllocation)
                            {{ $student->hostelAllocation->hostelRoom->hostel->name ?? 'N/A' }} (Room: {{ $student->hostelAllocation->hostelRoom->room_number ?? 'N/A' }})
                            @else
                            Not Allocated
                            @endif
                        </td>
                    </tr>
                    <tr>
                        <th>Previous School</th>
                        <td colspan="3">{{ $student->previous_school_details ?? 'N/A' }}</td>
                    </tr>
                </table>

                {{-- Performance Summary --}}
                <table class="table table-bordered table-sm mb-0">
                    <tr class="bg-light">
                        <th colspan="4" class="text-uppercase small font-weight-bold">Performance & Fees Summary</th>
                    </tr>
                    <tr>
                        <th width="25%">Total Fees Assigned</th>
                        <td width="25%">{{ number_format($feeStats['total_amount'], 2) }}</td>
                        <th width="25%">Attendance Percentage</th>
                        <td width="25%"><strong>{{ $attendanceStats['percentage'] }}%</strong></td>
                    </tr>
                    <tr>
                        <th>Fees Paid</th>
                        <td>{{ number_format($feeStats['paid_amount'], 2) }}</td>
                        <th>Balance Due</th>
                        <td class="text-{{ $feeStats['due_amount'] > 0 ? 'danger' : 'success' }}"><strong>{{ number_format($feeStats['due_amount'], 2) }}</strong></td>
                    </tr>
                </table>

                {{-- Custom Fields --}}
                @if($customFields->count() > 0)
                <h4>Additional Info</h4>
                <div class="row">
                    @foreach($customFields as $field)
                    <div class="col-sm-6">
                        <strong>{{ $field->name }}:</strong> {{ $customFieldValues[$field->id] ?? 'N/A' }}
                    </div>
                    @endforeach
                </div>
                @endif

            </div>
        </div>

        <div class="text-center no-print mt-4 text-muted">
            <small>Generated on {{ now()->format('d M, Y h:i A') }}</small>
        </div>
    </div>

    <script>
        // Auto-print when loaded via new tab/window
        window.onload = function() {
            setTimeout(function() {
                // window.print();
            }, 500);
        }
    </script>
</body>

</html>