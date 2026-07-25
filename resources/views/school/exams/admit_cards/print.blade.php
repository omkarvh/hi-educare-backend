<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admit Card - {{ $exam->name }}</title>
    <!-- Embedded pure CSS, no CDN dependencies to ensure stable printing -->
    <style>
        body {
            font-family: Arial, sans-serif;
            background-color: #f4f4f4;
            margin: 0;
            padding: 20px;
        }
        .no-print {
            text-align: center;
            margin-bottom: 20px;
        }
        .print-btn {
            background: #007bff;
            color: white;
            border: none;
            padding: 10px 20px;
            font-size: 16px;
            cursor: pointer;
            border-radius: 5px;
        }
        .print-btn:hover {
            background: #0056b3;
        }
        .admit-card-container {
            position: relative;
            width: 800px;
            margin: 0 auto 30px auto;
            background: #fff;
            border: 2px solid #000;
            padding: 30px;
            box-sizing: border-box;
            overflow: hidden;
        }
        .watermark {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            opacity: 0.08;
            z-index: 1;
            pointer-events: none;
        }
        .watermark img {
            width: 400px;
            height: auto;
            filter: grayscale(100%);
        }
        .content-wrapper {
            position: relative;
            z-index: 2;
        }
        .header-table {
            width: 100%;
            border-bottom: 2px solid #000;
            padding-bottom: 10px;
            margin-bottom: 15px;
        }
        .header-table td {
            vertical-align: middle;
        }
        .school-logo {
            width: 90px;
            height: auto;
        }
        .school-info {
            text-align: center;
        }
        .school-name {
            font-size: 26px;
            font-weight: bold;
            margin: 0;
            text-transform: uppercase;
            color: #000;
        }
        .school-address {
            font-size: 14px;
            margin: 5px 0 0 0;
            color: #333;
        }
        .exam-title {
            text-align: center;
            font-size: 18px;
            font-weight: bold;
            margin: 15px 0 20px 0;
            text-transform: uppercase;
            letter-spacing: 1px;
            color: #000;
        }
        .details-table {
            width: 100%;
            margin-bottom: 20px;
        }
        .details-table td {
            vertical-align: top;
        }
        .student-info-table {
            width: 100%;
            border-collapse: collapse;
        }
        .student-info-table td {
            padding: 6px 0;
            font-size: 15px;
        }
        .student-info-table .label {
            font-weight: bold;
            width: 160px;
        }
        .student-info-table .value {
            color: #000;
        }
        .photo-cell {
            width: 150px;
            text-align: right;
        }
        .student-photo {
            width: 110px;
            height: 140px;
            object-fit: cover;
            border: 1px solid #000;
            padding: 3px;
            background: #fff;
        }
        .schedule-table-wrapper {
            margin-bottom: 30px;
        }
        .schedule-title {
            font-size: 15px;
            font-weight: bold;
            margin-bottom: 5px;
            text-transform: uppercase;
        }
        .schedule-table {
            width: 100%;
            border-collapse: collapse;
            border: 2px solid #000;
        }
        .schedule-table th, .schedule-table td {
            border: 1px solid #000;
            padding: 8px;
            text-align: left;
            font-size: 14px;
        }
        .schedule-table th {
            background-color: #f8f9fa;
            font-weight: bold;
            color: #000;
        }
        .signature-section {
            width: 100%;
            margin-top: 50px;
            margin-bottom: 25px;
            display: table;
        }
        .signature-block {
            display: table-cell;
            width: 50%;
            text-align: center;
            vertical-align: bottom;
        }
        .signature-hr {
            width: 200px;
            margin: 0 auto 5px auto;
            border: none;
            border-top: 1px solid #000;
        }
        .signature-label {
            font-weight: bold;
            font-size: 14px;
        }
        .instructions {
            border-top: 1px dashed #000;
            padding-top: 15px;
            font-size: 12px;
            color: #000;
        }
        .instructions-title {
            font-weight: bold;
            text-align: center;
            margin-bottom: 10px;
            font-size: 13px;
        }
        .instructions ol {
            margin: 0;
            padding-left: 20px;
        }
        .instructions li {
            margin-bottom: 4px;
        }
        .page-break {
            page-break-after: always;
        }
        .page-break:last-child {
            page-break-after: auto;
        }
        @media print {
            body {
                background-color: #fff;
                padding: 0;
            }
            .no-print {
                display: none;
            }
            .admit-card-container {
                margin: 0;
                border: 2px solid #000 !important;
                box-shadow: none;
                width: 100%;
                height: 100%;
                max-width: none;
                page-break-inside: avoid;
            }
            /* Force print background colors and images */
            * {
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
                color-adjust: exact !important;
            }
        }
    </style>
</head>
<body>
    <div class="no-print">
        <button onclick="window.print()" class="print-btn">Print Admit Cards</button>
    </div>

    @foreach($students as $student)
    <div class="page-break">
        <div class="admit-card-container">
            <!-- Watermark -->
            @if($student->school->logo)
            <div class="watermark">
                <img src="{{ \App\Support\Media::url($student->school->logo) }}" alt="">
            </div>
            @endif

            <div class="content-wrapper">
                <!-- Header -->
                <table class="header-table">
                    <tr>
                        <td style="width: 15%;">
                            @if($student->school->logo)
                                <img src="{{ \App\Support\Media::url($student->school->logo) }}" alt="Logo" class="school-logo">
                            @endif
                        </td>
                        <td style="width: 70%;" class="school-info">
                            <h2 class="school-name">{{ $student->school->name }}</h2>
                            <p class="school-address">{{ $student->school->address }}</p>
                        </td>
                        <td style="width: 15%; text-align: right;">
                            <!-- Placeholder for QR Code if needed -->
                        </td>
                    </tr>
                </table>

                <div class="exam-title">
                    ADMIT CARD OF {{ strtoupper($exam->name) }}
                </div>

                <!-- Student Details & Photo -->
                <table class="details-table">
                    <tr>
                        <td style="width: 75%;">
                            <table class="student-info-table">
                                <tr>
                                    <td class="label">Student Name</td>
                                    <td class="value">: <strong>{{ $student->full_name }}</strong></td>
                                </tr>
                                <tr>
                                    <td class="label">Mother's Name</td>
                                    <td class="value">: {{ $student->mother_name ?? 'N/A' }}</td>
                                </tr>
                                <tr>
                                    <td class="label">Father's Name</td>
                                    <td class="value">: {{ $student->father_name ?? 'N/A' }}</td>
                                </tr>
                                <tr>
                                    <td class="label">@term('class') & @term('section')</td>
                                    <td class="value">: {{ optional($student->sessions->first()->schoolClass)->name }} - {{ optional($student->sessions->first()->section)->name }}</td>
                                </tr>
                                <tr>
                                    <td class="label">Admission No.</td>
                                    <td class="value">: {{ $student->admission_no }}</td>
                                </tr>
                                <tr>
                                    <td class="label">Roll No.</td>
                                    <td class="value">: {{ $student->roll_no }}</td>
                                </tr>
                                <tr>
                                    <td class="label">Date of Birth</td>
                                    <td class="value">: {{ $student->date_of_birth ? \Carbon\Carbon::parse($student->date_of_birth)->format('d-m-Y') : 'N/A' }}</td>
                                </tr>
                                @if(optional($setting ?? null)->exam_centre)
                                <tr>
                                    <td class="label">Exam Centre</td>
                                    <td class="value">: {{ $setting->exam_centre }}</td>
                                </tr>
                                @endif
                                @if(optional($setting ?? null)->reporting_time)
                                <tr>
                                    <td class="label">Reporting Time</td>
                                    <td class="value">: {{ $setting->reporting_time }}</td>
                                </tr>
                                @endif
                            </table>
                        </td>
                        @if(!isset($setting) || !$setting || $setting->show_photo)
                        <td class="photo-cell">
                            <img src="{{ $student->photo_url }}" alt="Photo" class="student-photo">
                        </td>
                        @endif
                    </tr>
                </table>

                <!-- Schedule -->
                <div class="schedule-table-wrapper">
                    <div class="schedule-title">Exam Schedule</div>
                    <table class="schedule-table">
                        <thead>
                            <tr>
                                <th style="width: 15%;">Date</th>
                                <th style="width: 15%;">@term('subject') Code</th>
                                <th style="width: 35%;">@term('subject') Name</th>
                                <th style="width: 25%;">Time</th>
                                <th style="width: 10%;">Room</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($schedule as $item)
                            <tr>
                                <td>{{ \Carbon\Carbon::parse($item->exam_date)->format('d.m.Y') }}</td>
                                <td>{{ $item->subject->subject_code ?? 'N/A' }}</td>
                                <td>{{ $item->subject->name }}</td>
                                <td>{{ \Carbon\Carbon::parse($item->start_time)->format('h:i A') }} to {{ \Carbon\Carbon::parse($item->end_time)->format('h:i A') }}</td>
                                <td>{{ $item->room_number ?? 'N/A' }}</td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <!-- Signatures -->
                @if(!isset($setting) || !$setting || $setting->show_signature)
                <div class="signature-section">
                    <div class="signature-block">
                        <hr class="signature-hr">
                        <div class="signature-label">Signature of Student</div>
                    </div>
                    <div class="signature-block">
                        <hr class="signature-hr">
                        <div class="signature-label">
                            {{ optional($setting ?? null)->controller_name
                                ?? (optional($setting ?? null)->principal_name ?? 'Principal / Controller of Exam') }}
                        </div>
                    </div>
                </div>
                @endif

                <!-- Instructions -->
                <div class="instructions">
                    <div class="instructions-title">IMPORTANT INSTRUCTIONS FOR CANDIDATES</div>
                    @if(optional($setting ?? null)->instructions)
                        <div style="white-space: pre-line;">{{ $setting->instructions }}</div>
                    @else
                    <ol>
                        <li>Candidates must carry this Admit Card to the examination center. Without it, entry will be strictly prohibited.</li>
                        <li>Please arrive at the examination hall at least 30 minutes before the scheduled time.</li>
                        <li>No electronic devices, calculators, or mobile phones are allowed inside the examination hall.</li>
                        <li>Candidates must use only blue or black ballpoint pens for writing the exam.</li>
                        <li>Any student found indulging in malpractice will be immediately disqualified from the examination.</li>
                    </ol>
                    @endif
                </div>
            </div>
        </div>
    </div>
    @endforeach
</body>
</html>
