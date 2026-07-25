<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $student->full_name }} - Admission Form</title>
    <style>
        @media print {
            .no-print { display: none !important; }
            body { background: white !important; margin: 0; padding: 0; }
            .print-container { padding: 0; border: none; box-shadow: none; }
        }
        
        body {
            font-family: Arial, sans-serif;
            background: #f4f6f9;
            padding: 20px;
            font-size: 12px;
            line-height: 1.4;
        }

        .print-container {
            max-width: 800px;
            margin: 0 auto;
            background: white;
            padding: 20px 30px;
            box-shadow: 0 0 10px rgba(0,0,0,0.1);
            position: relative;
        }

        /* Watermark */
        .watermark {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            opacity: 0.1;
            z-index: 0;
            pointer-events: none;
            width: 400px;
        }

        .content-wrapper {
            position: relative;
            z-index: 1;
        }

        /* Header */
        .header {
            display: flex;
            align-items: flex-start;
            border-bottom: 2px solid #ccc;
            padding-bottom: 10px;
            margin-bottom: 15px;
        }
        
        .header-logo {
            width: 100px;
            text-align: center;
        }
        
        .header-logo img {
            max-width: 90px;
            max-height: 90px;
        }

        .header-info {
            flex-grow: 1;
            text-align: center;
            padding: 0 15px;
        }

        .school-name {
            font-size: 24px;
            font-weight: bold;
            margin: 0 0 5px 0;
            text-transform: uppercase;
        }

        .school-details {
            font-size: 11px;
            margin-bottom: 2px;
        }

        .form-title {
            text-align: center;
            font-size: 16px;
            font-weight: bold;
            margin: 15px 0;
            text-transform: uppercase;
        }

        /* Sections */
        .section {
            margin-bottom: 15px;
        }

        @php
            $primaryColor = \App\Models\Setting::where('key', 'front_primary_color')->value('value') ?: '#00a8ff';
        @endphp
        .section-title {
            background-color: {{ $primaryColor }};
            color: white;
            padding: 4px 10px;
            font-weight: bold;
            font-size: 13px;
            text-align: center;
            margin-bottom: 8px;
            text-transform: uppercase;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        /* Form Fields */
        .field-row {
            display: flex;
            margin-bottom: 6px;
            flex-wrap: wrap;
        }

        .field-group {
            display: flex;
            flex-grow: 1;
            align-items: baseline;
            margin-right: 15px;
        }

        .field-group:last-child {
            margin-right: 0;
        }

        .label {
            font-weight: bold;
            white-space: nowrap;
            margin-right: 5px;
            font-size: 11px;
        }

        .value {
            flex-grow: 1;
            border-bottom: 1px dashed #666;
            min-width: 50px;
            font-family: monospace;
            font-size: 12px;
            padding-left: 2px;
        }

        /* specific widths for layout control */
        .w-50 { width: 48%; }
        .w-33 { width: 31%; }
        
        /* Photos */
        .photo-box-large {
            width: 90px;
            height: 115px;
            border: 1px solid #000;
            display: flex;
            align-items: center;
            justify-content: center;
            text-align: center;
            font-size: 9px;
            padding: 4px;
            color: #666;
            margin-left: 15px;
            float: right;
            background-color: white;
            box-sizing: border-box;
        }

        .photo-box-large img {
            width: 100%;
            height: 100%;
            object-fit: contain;
        }

        .parents-photos {
            display: flex;
            justify-content: space-around;
            margin-top: 10px;
        }

        .photo-box-small {
            width: 80px;
            height: 100px;
            border: 1px solid #000;
            display: flex;
            align-items: center;
            justify-content: center;
            text-align: center;
            font-size: 9px;
            padding: 4px;
            color: #666;
            background-color: white;
            box-sizing: border-box;
        }
        
        .photo-box-small img {
            width: 100%;
            height: 100%;
            object-fit: contain;
        }

        .family-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 11px;
        }
        .family-table th {
            text-align: left;
            padding: 2px 5px;
        }
        .family-table td {
            padding: 2px 5px;
        }
        
        .signature-row {
            display: flex;
            justify-content: space-between;
            margin-top: 40px;
            padding: 0 20px;
        }
        .sig-box {
            text-align: center;
            width: 200px;
            border-top: 1px dashed #000;
            padding-top: 5px;
            font-weight: bold;
            font-size: 11px;
        }

        /* Buttons */
        .action-buttons {
            text-align: right;
            margin-bottom: 20px;
        }
        .btn {
            padding: 6px 12px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-weight: bold;
            color: white;
            font-size: 14px;
        }
        .btn-primary { background: #007bff; }
        .btn-secondary { background: #6c757d; }
    </style>
</head>
<body>

<div class="action-buttons no-print">
    <button onclick="window.print()" class="btn btn-primary">Print Form</button>
    <button onclick="window.close()" class="btn btn-secondary">Close</button>
</div>

<div class="print-container">
    @if(auth()->user()->school->logo)
    <img src="{{ \App\Support\Media::url(auth()->user()->school->logo) }}" class="watermark" alt="Watermark">
    @endif

    <div class="content-wrapper">
        <!-- Header -->
        <div class="header">
            <div class="header-logo">
                @if(auth()->user()->school->logo)
                <img src="{{ \App\Support\Media::url(auth()->user()->school->logo) }}" alt="School Logo">
                @endif
            </div>
            <div class="header-info">
                <h1 class="school-name">{{ auth()->user()->school->name }}</h1>
                <div class="school-details">{{ auth()->user()->school->address ?? 'School Address' }}</div>
                <div class="school-details">
                    <strong>Email:</strong> {{ auth()->user()->school->email ?? 'N/A' }} | 
                    <strong>Phone No:</strong> {{ auth()->user()->school->phone ?? 'N/A' }}
                </div>
            </div>
            <div style="width: 100px;"></div> <!-- Spacer for balance -->
        </div>

        @php
            $currentYear = date('Y');
            $nextYear = $currentYear + 1;
        @endphp
        <div class="form-title">ADMISSION FORM - ({{ $currentYear }} - {{ $nextYear }})</div>

        <!-- Admission Details -->
        <div class="section">
            <div class="section-title">Admission Details</div>
            
            <div class="photo-box-large">
                @if($student->photo)
                    <img src="{{ \App\Support\Media::url($student->photo) }}" alt="Student">
                @else
                    Please affix a recent Photograph of the Child
                @endif
            </div>

            <div style="padding-right: 130px;">
                <div class="field-row">
                    <div class="field-group w-50"><span class="label">Admission No.</span><span class="value">{{ $student->admission_no }}</span></div>
                    <div class="field-group w-50"><span class="label">Admission Date</span><span class="value">{{ $student->admission_date ? $student->admission_date->format('d M, Y') : '' }}</span></div>
                </div>
                <div class="field-row">
                    <div class="field-group w-50"><span class="label">SR No.</span><span class="value">{{ $student->roll_no }}</span></div>
                    <div class="field-group w-50"><span class="label">@term('class')</span><span class="value">{{ $student->currentSession->schoolClass->name ?? '' }} - {{ $student->currentSession->section->name ?? '' }}</span></div>
                </div>
                <div class="field-row">
                    <div class="field-group"><span class="label">RTE</span><span class="value">{{ $student->is_rte ? 'Yes' : 'No' }}</span></div>
                </div>
            </div>
            <div style="clear: both;"></div>
        </div>

        <!-- Personal Details -->
        <div class="section">
            <div class="section-title">Personal Details</div>
            
            <div class="field-row">
                <div class="field-group w-50"><span class="label">Student Name</span><span class="value">{{ $student->full_name }}</span></div>
                <div class="field-group w-50"><span class="label">Gender</span><span class="value">{{ $student->gender }}</span></div>
            </div>
            <div class="field-row">
                <div class="field-group w-50"><span class="label">DOB</span><span class="value">{{ \Carbon\Carbon::parse($student->date_of_birth)->format('d M, Y') }}</span></div>
                <div class="field-group w-50"><span class="label">Current Age</span><span class="value">{{ \Carbon\Carbon::parse($student->date_of_birth)->age }} Years</span></div>
            </div>
            <div class="field-row">
                <div class="field-group w-50"><span class="label">Nationality</span><span class="value">{{ $student->nationality }}</span></div>
                <div class="field-group w-50"><span class="label">Religion</span><span class="value">{{ $student->religion }}</span></div>
            </div>
            <div class="field-row">
                <div class="field-group w-50"><span class="label">Category</span><span class="value">{{ $student->category->name ?? '' }}</span></div>
                <div class="field-group w-50"><span class="label">Caste</span><span class="value">{{ $student->caste }}</span></div>
            </div>
            <div class="field-row">
                <div class="field-group w-50"><span class="label">Aadhar No.</span><span class="value">{{ $student->national_id_number }}</span></div>
                <div class="field-group w-50"><span class="label">PEN</span><span class="value">{{ $student->pen_number }}</span></div>
            </div>
            <div class="field-row">
                <div class="field-group"><span class="label">Address</span><span class="value">{{ $student->current_address }}</span></div>
            </div>
            <div class="field-row">
                <div class="field-group w-50"><span class="label">Mobile No.</span><span class="value">{{ $student->student_phone }}</span></div>
                <div class="field-group w-50"><span class="label">Email</span><span class="value">{{ $student->student_email }}</span></div>
            </div>
            <div class="field-row">
                <div class="field-group w-50"><span class="label">Blood Group</span><span class="value">{{ $student->blood_group }}</span></div>
                <div class="field-group w-50"><span class="label">BPL Student</span><span class="value">{{ $student->is_bpl ? 'Yes' : 'No' }}</span></div>
            </div>
            <div class="field-row">
                <div class="field-group w-50"><span class="label">Height</span><span class="value">{{ $student->height }}</span></div>
                <div class="field-group w-50"><span class="label">Weight</span><span class="value">{{ $student->weight }}</span></div>
            </div>
            <div class="field-row">
                <div class="field-group"><span class="label">Biometric Code</span><span class="value">{{ $student->biometric_id }}</span></div>
            </div>
        </div>

        <!-- Family Details -->
        <div class="section">
            <div class="section-title">Family Details</div>
            <table class="family-table">
                <tr>
                    <th width="33%">Father</th>
                    <th width="33%">Mother</th>
                    <th width="34%">Guardian</th>
                </tr>
                <tr>
                    <td>
                        <div class="field-row"><span class="label">Name</span><span class="value">{{ implode(' ', array_filter([$student->father_name, $student->father_middle_name])) }}</span></div>
                        <div class="field-row"><span class="label">Qualification</span><span class="value">{{ $student->father_qualification }}</span></div>
                        <div class="field-row"><span class="label">Occupation</span><span class="value">{{ $student->father_occupation }}</span></div>
                        <div class="field-row"><span class="label">Mobile</span><span class="value">{{ $student->father_phone }}</span></div>
                        <div class="field-row"><span class="label">Aadhar</span><span class="value">{{ $student->father_aadhaar }}</span></div>
                    </td>
                    <td>
                        <div class="field-row"><span class="label">Name</span><span class="value">{{ implode(' ', array_filter([$student->mother_name, $student->mother_middle_name])) }}</span></div>
                        <div class="field-row"><span class="label">Qualification</span><span class="value">{{ $student->mother_qualification }}</span></div>
                        <div class="field-row"><span class="label">Occupation</span><span class="value">{{ $student->mother_occupation }}</span></div>
                        <div class="field-row"><span class="label">Mobile</span><span class="value">{{ $student->mother_phone }}</span></div>
                        <div class="field-row"><span class="label">Aadhar</span><span class="value">{{ $student->mother_aadhaar }}</span></div>
                    </td>
                    <td>
                        <div class="field-row"><span class="label">Name</span><span class="value">{{ $student->guardian_name }}</span></div>
                        <div class="field-row"><span class="label">Relation</span><span class="value">{{ $student->guardian_relation }}</span></div>
                        <div class="field-row"><span class="label">Occupation</span><span class="value">{{ $student->guardian_occupation ?? '' }}</span></div>
                        <div class="field-row"><span class="label">Mobile</span><span class="value">{{ $student->guardian_phone ?? '' }}</span></div>
                        <div class="field-row"><span class="label">Email</span><span class="value">{{ $student->guardian_email }}</span></div>
                    </td>
                </tr>
            </table>

            <div class="parents-photos">
                <div class="photo-box-small">
                    @if($student->father_photo)
                        <img src="{{ \App\Support\Media::url($student->father_photo) }}" alt="Father">
                    @else
                        Please affix a recent<br>Photograph of the Father
                    @endif
                </div>
                <div class="photo-box-small">
                    @if($student->mother_photo)
                        <img src="{{ \App\Support\Media::url($student->mother_photo) }}" alt="Mother">
                    @else
                        Please affix a recent<br>Photograph of the Mother
                    @endif
                </div>
                <div class="photo-box-small">
                    Please affix a recent<br>Photograph of the Guardian
                </div>
            </div>
        </div>

        <!-- Previous Academic Details -->
        <div class="section">
            <div class="section-title">Previous Academic Details</div>
            <div class="field-row">
                <div class="field-group"><span class="label">Attended School</span><span class="value">{{ $student->previous_school_details }}</span></div>
            </div>
        </div>

        <!-- Bank Account Details -->
        <div class="section">
            <div class="section-title">Bank Account Details</div>
            <div class="field-row">
                <div class="field-group w-33"><span class="label">Bank Branch</span><span class="value">{{ $student->bank_name }}</span></div>
                <div class="field-group w-33"><span class="label">Account No.</span><span class="value">{{ $student->bank_account_no }}</span></div>
                <div class="field-group w-33"><span class="label">IFSC Code</span><span class="value">{{ $student->ifsc_code }}</span></div>
            </div>
        </div>

        <!-- Declaration & Signature -->
        <div class="section" style="margin-top: 30px;">
            <div class="section-title">Declaration & Signature</div>
            <p style="font-size: 11px; margin-bottom: 50px;">I hereby certify that the above information is true and correct.</p>
            
            <div class="signature-row">
                <div class="sig-box">Father's Name & Sign.</div>
                <div class="sig-box">Mother's Name & Sign.</div>
            </div>
        </div>
    </div>
</div>

<script>
    window.onload = function() {
        setTimeout(function() {
            // window.print();
        }, 500);
    }
</script>

</body>
</html>